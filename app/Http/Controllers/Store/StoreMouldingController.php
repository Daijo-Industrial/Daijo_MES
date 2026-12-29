<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\MasterListMaterial;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StoreMouldingController extends Controller
{
    // Quantities use thousandths to keep balance and return arithmetic exact.
    private const QTY = 'decimal:0,3|min:0|max:999999999';

    public function index(Request $request)
    {
        $filters = $request->validate(['search' => 'nullable|string|max:100', 'receipt_status' => 'nullable|in:pending']);
        $search = trim($filters['search'] ?? '');
        $pendingOnly = ($filters['receipt_status'] ?? null) === 'pending';
        $inStock = DB::table('store_moulding_packages as p')
            ->join('store_moulding_receipts as r', 'r.id', '=', 'p.receipt_id')
            ->where('p.balance_qty', '>', 0)
            ->when($search !== '', fn ($q) => $q->where('p.item_code', 'like', "%{$search}%"));
        $stock = (clone $inStock)->orderByDesc('p.id')
            ->paginate(25, ['p.*', 'r.grpo_number'], 'stock')->withQueryString();
        $balances = $inStock->select('p.item_code', 'p.uom', 'p.location')
            ->selectRaw('SUM(p.balance_qty) AS physical, SUM(CASE WHEN r.grpo_number IS NOT NULL THEN p.balance_qty ELSE 0 END) AS ready')
            ->groupBy('p.item_code', 'p.uom', 'p.location')->orderBy('p.item_code')->orderBy('p.location')
            ->paginate(15, ['*'], 'balances')->withQueryString();
        $receipts = DB::table('store_moulding_receipts')
            ->when($pendingOnly, fn ($query) => $query->whereNotNull('confirmed_at')->whereNull('grpo_number'))
            ->orderByDesc('id')->paginate(15, ['*'], 'receipts')->withQueryString();
        $outgoing = DB::table('store_moulding_movements as m')
            ->join('store_moulding_documents as d', 'd.id', '=', 'm.document_id')
            ->join('store_moulding_packages as p', 'p.id', '=', 'm.package_id')
            ->join('store_moulding_receipts as r', 'r.id', '=', 'p.receipt_id')
            ->select('m.id', 'm.document_id', 'm.quantity', 'm.balance_after', 'm.created_at',
                'd.type', 'd.destination', 'd.recipient', 'd.recorded_by', 'd.remark',
                'p.item_code', 'p.uom', 'p.receipt_id', 'r.delivery_note', 'm.outgoing_id');
        $incoming = DB::table('store_moulding_packages as p')
            ->join('store_moulding_receipts as r', 'r.id', '=', 'p.receipt_id')
            ->whereNotNull('r.confirmed_at')->where('p.received_qty', '>', 0)
            ->selectRaw("p.id, r.id AS document_id, p.received_qty AS quantity, p.received_qty AS balance_after,
                r.confirmed_at AS created_at, 'IN' AS type, p.location AS destination, r.supplier AS recipient,
                r.received_by AS recorded_by, p.discrepancy AS remark, p.item_code, p.uom, p.receipt_id, r.delivery_note, NULL AS outgoing_id");
        $moves = DB::query()->fromSub($outgoing->unionAll($incoming), 'ledger')
            ->when($search !== '', fn ($q) => $q->where('item_code', 'like', "%{$search}%"))
            ->orderByDesc('created_at')->orderByRaw("CASE WHEN type = 'IN' THEN 1 ELSE 0 END")
            ->orderByDesc('id')->paginate(25, ['*'], 'moves')->withQueryString();

        return view('store-moulding.index', compact('stock', 'balances', 'receipts', 'moves', 'search', 'pendingOnly'));
    }

    public function create(Request $request)
    {
        $id = $request->validate(['draft' => 'nullable|integer|min:1'])['draft'] ?? null;
        $draft = $id ? $this->receiptRecord((int) $id) : null;
        abort_if($draft?->confirmed_at, 404);
        $lines = $draft ? DB::table('store_moulding_packages')->where('receipt_id', $draft->id)
            ->orderBy('id')->get()->map(fn ($line) => array_merge((array) $line, [
                'document_qty' => $line->document_qty / 1000,
                'received_qty' => $line->received_qty / 1000,
            ]))->all() : [['label_mode' => 'package']];

        return view('store-moulding.receive', compact('draft', 'lines'));
    }

    public function items(Request $request)
    {
        $search = $request->validate(['q' => 'required|string|min:2|max:100'])['q'];

        return MasterListMaterial::selectable()->matchingCodeOrDescription($search)
            ->orderBy('item_code')->limit(15)->get(['item_code', 'item_description', 'item_group', 'purchasing_uom']);
    }

    public function receive(Request $request)
    {
        $data = $request->validate([
            'request_key' => 'required|uuid',
            'action' => 'required|in:draft,confirm',
            'supplier' => 'required|string|max:120',
            'delivery_note' => 'required|string|max:80',
            'arrival_date' => 'required|date_format:Y-m-d',
            'packages' => 'required|array|min:1|max:100',
            'packages.*.item_code' => 'required|string|max:100',
            'packages.*.uom' => 'nullable|string|max:50',
            'packages.*.po_number' => 'required|string|max:80',
            'packages.*.lot_number' => 'nullable|string|max:80',
            'packages.*.location' => 'required|string|max:80',
            'packages.*.label_mode' => 'required|in:unit,package',
            'packages.*.document_qty' => 'required|'.self::QTY,
            'packages.*.received_qty' => 'required_if:action,confirm|nullable|'.self::QTY,
            'packages.*.discrepancy' => 'nullable|string|max:255',
        ]);

        try {
            $id = DB::transaction(function () use ($data, $request) {
                $previous = DB::table('store_moulding_receipts')->where('request_key', $data['request_key'])
                    ->lockForUpdate()->first();
                if ($previous?->confirmed_at) {
                    return $previous->id;
                }

                if (DB::table('store_moulding_receipts')->where('supplier', $data['supplier'])
                    ->where('delivery_note', $data['delivery_note'])
                    ->when($previous, fn ($query) => $query->where('id', '!=', $previous->id))->exists()) {
                    throw ValidationException::withMessages(['delivery_note' => 'Surat jalan dari supplier ini sudah tercatat.']);
                }

                $confirm = $data['action'] === 'confirm';
                $header = [
                    'supplier' => $data['supplier'],
                    'delivery_note' => $data['delivery_note'],
                    'arrival_date' => $data['arrival_date'],
                    'received_by' => $request->user()->name,
                    'confirmed_at' => $confirm ? now() : null,
                    'updated_at' => now(),
                ];
                if ($previous) {
                    $id = $previous->id;
                    DB::table('store_moulding_receipts')->where('id', $id)->update($header);
                    DB::table('store_moulding_packages')->where('receipt_id', $id)->delete();
                } else {
                    $id = DB::table('store_moulding_receipts')->insertGetId($header + [
                        'request_key' => $data['request_key'],
                        'created_at' => now(),
                    ]);
                }

                $items = MasterListMaterial::query()->whereIn('item_code', array_column($data['packages'], 'item_code'))
                    ->get()->keyBy(fn (MasterListMaterial $item) => strtoupper($item->item_code));
                $unitLabels = 0;
                foreach ($data['packages'] as $index => $line) {
                    $item = $items->get(strtoupper($line['item_code']));
                    $document = self::units($line['document_qty']);
                    $received = self::units($line['received_qty'] ?? 0);
                    if (! $item || $item->is_hidden) {
                        throw ValidationException::withMessages(["packages.{$index}.item_code" => "Item {$line['item_code']} tidak tersedia di Master List Material."]);
                    }
                    $uom = $line['uom'] ?? $item->purchasing_uom;
                    if (blank($uom)) {
                        throw ValidationException::withMessages(["packages.{$index}.uom" => 'Isi satuan barang pada form penerimaan.']);
                    }
                    if ($document < 1 || $received > $document) {
                        throw ValidationException::withMessages(["packages.{$index}.received_qty" => 'Qty diterima harus dalam batas surat jalan.']);
                    }
                    $perUnit = $line['label_mode'] === 'unit';
                    if ($perUnit && ($document % 1000 !== 0 || $received % 1000 !== 0)) {
                        throw ValidationException::withMessages(["packages.{$index}.received_qty" => 'Qty surat jalan dan qty diterima harus bilangan bulat untuk label per unit.']);
                    }
                    if ($perUnit) {
                        $unitLabels += intdiv($received, 1000);
                        if ($unitLabels > 1000) {
                            throw ValidationException::withMessages(["packages.{$index}.received_qty" => 'Maksimal 1.000 label per unit dalam satu penerimaan.']);
                        }
                    }
                    if ($confirm && $document !== $received && ! filled($line['discrepancy'] ?? null)) {
                        throw ValidationException::withMessages(["packages.{$index}.discrepancy" => 'Isi alasan untuk barang kurang atau ditolak.']);
                    }
                    $package = [
                        'receipt_id' => $id,
                        'item_code' => $item->item_code,
                        'item_name' => $item->item_description,
                        'uom' => $uom,
                        'po_number' => $line['po_number'],
                        'lot_number' => $line['lot_number'] ?? null,
                        'location' => $line['location'],
                        'label_mode' => $line['label_mode'],
                        'document_qty' => $document,
                        'received_qty' => $received,
                        'balance_qty' => $confirm ? $received : 0,
                        'discrepancy' => $line['discrepancy'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    if (! $confirm || ! $perUnit) {
                        DB::table('store_moulding_packages')->insert($package + ['label_id' => (string) Str::uuid()]);
                        continue;
                    }

                    $labels = [];
                    for ($unit = 0; $unit < intdiv($received, 1000); $unit++) {
                        $labels[] = array_replace($package, [
                            'label_id' => (string) Str::uuid(),
                            'document_qty' => 1000,
                            'received_qty' => 1000,
                            'balance_qty' => 1000,
                            'discrepancy' => null,
                        ]);
                    }
                    if ($document > $received) {
                        $labels[] = array_replace($package, [
                            'label_id' => (string) Str::uuid(),
                            'document_qty' => $document - $received,
                            'received_qty' => 0,
                            'balance_qty' => 0,
                        ]);
                    }
                    foreach (array_chunk($labels, 50) as $batch) {
                        DB::table('store_moulding_packages')->insert($batch);
                    }
                }

                return $id;
            }, 3);
        } catch (UniqueConstraintViolationException $error) {
            $existing = DB::table('store_moulding_receipts')->where('request_key', $data['request_key'])->first();
            if ($existing && ($existing->confirmed_at || $data['action'] === 'draft')) {
                return redirect()->route('store-moulding.receipt', $existing->id);
            }

            if (DB::table('store_moulding_receipts')->where('supplier', $data['supplier'])
                ->where('delivery_note', $data['delivery_note'])->exists()) {
                throw ValidationException::withMessages(['delivery_note' => 'Surat jalan dari supplier ini sudah tercatat. Buka penerimaan yang sudah ada.']);
            }

            throw $error;
        }

        return redirect()->route('store-moulding.receipt', $id)->with('status', $data['action'] === 'confirm' ? 'Penerimaan tersimpan. Label bisa dicetak sekarang.' : 'Draft surat jalan disimpan.');
    }

    public function receipt(int $receipt)
    {
        $header = $this->receiptRecord($receipt);
        $packages = DB::table('store_moulding_packages')->where('receipt_id', $receipt)->orderBy('id')->get();

        return view('store-moulding.receipt', compact('header', 'packages'));
    }

    public function destroy(Request $request, int $receipt)
    {
        abort_unless($request->user()->isSuperuser(), 403);

        DB::transaction(function () use ($receipt) {
            $header = DB::table('store_moulding_receipts')->where('id', $receipt)->lockForUpdate()->first();
            abort_if(! $header, 404);

            $packages = DB::table('store_moulding_packages')->where('receipt_id', $receipt)
                ->orderBy('id')->lockForUpdate()->pluck('id');
            $moves = DB::table('store_moulding_movements')->whereIn('package_id', $packages);
            $documents = (clone $moves)->distinct()->pluck('document_id');

            // Return lines reference their original outgoing line.
            (clone $moves)->whereNotNull('outgoing_id')->delete();
            $moves->delete();
            DB::table('store_moulding_documents')->whereIn('id', $documents)
                ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('store_moulding_movements')
                    ->whereColumn('store_moulding_movements.document_id', 'store_moulding_documents.id'))
                ->delete();
            DB::table('store_moulding_packages')->where('receipt_id', $receipt)->delete();
            DB::table('store_moulding_receipts')->where('id', $receipt)->delete();
        }, 3);

        return redirect()->route('store-moulding.index', ['tab' => 'penerimaan'])
            ->with('status', 'Penerimaan beserta label dan transaksi terkait sudah dihapus.');
    }

    public function grpo(Request $request, int $receipt)
    {
        $number = $request->validate(['grpo_number' => 'required|string|max:80'])['grpo_number'];
        abort_unless($this->receiptRecord($receipt)->confirmed_at, 404);

        DB::table('store_moulding_receipts')->where('id', $receipt)->whereNull('grpo_number')->update([
            'grpo_number' => $number,
            'grpo_recorded_by' => $request->user()->name,
            'grpo_recorded_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('store-moulding.receipt', $receipt);
    }

    public function labels(Request $request, int $receipt)
    {
        $header = $this->receiptRecord($receipt);
        abort_unless($header->confirmed_at, 404);
        $packages = DB::table('store_moulding_packages')->where('receipt_id', $receipt)
            ->where('received_qty', '>', 0)
            ->when($request->filled('label'), fn ($query) => $query->where('label_id', $request->string('label')->toString()))
            ->orderBy('id')->get();
        abort_if($packages->isEmpty(), 404);

        return view('store-moulding.labels', compact('header', 'packages'));
    }

    public function outgoing()
    {
        return view('store-moulding.outgoing');
    }

    public function lookup(Request $request)
    {
        $label = $request->validate(['label' => 'required|string|max:39'])['label'];
        $package = DB::table('store_moulding_packages as p')->join('store_moulding_receipts as r', 'r.id', '=', 'p.receipt_id')
            ->where('p.label_id', $this->labelId($label))->where('p.received_qty', '>', 0)->whereNotNull('r.confirmed_at')
            ->first(['p.item_code', 'p.item_name', 'p.location', 'p.uom', 'p.balance_qty', 'p.label_mode', 'r.grpo_number']);
        abort_if(! $package, 404, 'Label Store Moulding tidak ditemukan.');

        return response()->json($package);
    }

    public function issue(Request $request)
    {
        $data = $request->validate([
            'request_key' => 'required|uuid',
            'destination' => 'required|string|max:120',
            'recipient' => 'required|string|max:120',
            'lines' => 'required|array|min:1|max:100',
            'lines.*.label' => 'required|string|max:39',
            'lines.*.qty' => 'required|'.self::QTY,
        ]);

        DB::transaction(function () use ($data, $request) {
            $ids = array_map(fn ($line) => $this->labelId($line['label']), $data['lines']);
            if (count(array_unique($ids)) !== count($ids)) {
                throw ValidationException::withMessages(['lines' => 'Setiap label hanya boleh muncul sekali dalam satu bon.']);
            }
            $packages = DB::table('store_moulding_packages')->whereIn('label_id', $ids)->orderBy('id')
                ->lockForUpdate()->get()->keyBy('label_id');
            if (DB::table('store_moulding_documents')->where('request_key', $data['request_key'])->exists()) {
                return;
            }

            $grpos = DB::table('store_moulding_receipts')->whereIn('id', $packages->pluck('receipt_id')->unique())
                ->pluck('grpo_number', 'id');
            $document = $this->movementDocument($data, 'OUT', $request->user()->name);
            foreach ($data['lines'] as $index => $line) {
                $package = $packages->get($ids[$index]);
                $quantity = self::units($line['qty']);
                if (! $package || ! filled($grpos->get($package->receipt_id))) {
                    throw ValidationException::withMessages(["lines.{$index}.label" => 'Label tidak ditemukan atau penerimaan belum memiliki No. GRPO SAP.']);
                }
                if ($quantity <= 0 || $quantity > $package->balance_qty || ($package->label_mode === 'unit' && $quantity !== 1000)) {
                    throw ValidationException::withMessages(["lines.{$index}.qty" => 'Qty keluar harus positif, dalam saldo label, dan utuh untuk label per unit.']);
                }
                $this->recordMovement($document, $package->id, $quantity, $package->balance_qty - $quantity);
            }
        }, 3);

        return redirect()->route('store-moulding.index')->with('status', 'Bon Keluar tersimpan.');
    }

    public function returnForm(int $movement)
    {
        $outgoing = $this->outgoingLine($movement);
        $returned = DB::table('store_moulding_movements')->where('outgoing_id', $movement)->sum('quantity');

        return view('store-moulding.return', compact('outgoing', 'returned'));
    }

    public function returnStock(Request $request, int $movement)
    {
        $data = $request->validate([
            'request_key' => 'required|uuid',
            'qty' => 'required|'.self::QTY,
            'recipient' => 'required|string|max:120',
            'remark' => 'nullable|string|max:255',
        ]);
        $outgoing = $this->outgoingLine($movement);
        DB::transaction(function () use ($data, $request, $movement, $outgoing) {
            $package = DB::table('store_moulding_packages')->where('id', $outgoing->package_id)->lockForUpdate()->first();
            if (DB::table('store_moulding_documents')->where('request_key', $data['request_key'])->exists()) {
                return;
            }
            $returned = DB::table('store_moulding_movements')->where('outgoing_id', $movement)->sum('quantity');
            $quantity = self::units($data['qty']);
            if ($quantity <= 0 || $quantity > $outgoing->quantity - $returned || ($package->label_mode === 'unit' && $quantity !== 1000)) {
                throw ValidationException::withMessages(['qty' => 'Qty retur melebihi sisa yang dapat dikembalikan atau bukan satu unit utuh.']);
            }
            $document = $this->movementDocument($data + ['destination' => $package->location], 'RETURN', $request->user()->name);
            $this->recordMovement($document, $package->id, $quantity, $package->balance_qty + $quantity, $movement);
        }, 3);

        return redirect()->route('store-moulding.index')->with('status', 'Retur tersimpan.');
    }

    private function outgoingLine(int $movement): object
    {
        $line = DB::table('store_moulding_movements as m')
            ->join('store_moulding_documents as d', 'd.id', '=', 'm.document_id')
            ->join('store_moulding_packages as p', 'p.id', '=', 'm.package_id')
            ->where('m.id', $movement)->where('d.type', 'OUT')->first(['m.*', 'p.item_code', 'p.uom', 'p.location']);
        abort_if(! $line, 404);

        return $line;
    }

    private function receiptRecord(int $id): object
    {
        $record = DB::table('store_moulding_receipts')->where('id', $id)->first();
        abort_if(! $record, 404);

        return $record;
    }

    private function movementDocument(array $data, string $type, string $actor): int
    {
        return DB::table('store_moulding_documents')->insertGetId([
            'request_key' => $data['request_key'], 'type' => $type, 'destination' => $data['destination'],
            'recipient' => $data['recipient'], 'recorded_by' => $actor, 'remark' => $data['remark'] ?? null, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function recordMovement(int $document, int $package, int $quantity, int $balance, ?int $outgoing = null): void
    {
        DB::table('store_moulding_packages')->where('id', $package)->update(['balance_qty' => $balance, 'updated_at' => now()]);
        DB::table('store_moulding_movements')->insert([
            'document_id' => $document, 'package_id' => $package, 'quantity' => $quantity, 'balance_after' => $balance,
            'outgoing_id' => $outgoing, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function labelId(string $label): string
    {
        return strtolower(Str::after(strtoupper(trim($label)), 'SM-'));
    }

    private static function units(string|int|float $quantity): int
    {
        return (int) round((float) $quantity * 1000);
    }
}
