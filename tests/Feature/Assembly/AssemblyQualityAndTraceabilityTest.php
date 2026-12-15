<?php

namespace Tests\Feature\Assembly;

use App\Livewire\Assembly\DailyReportForm;
use App\Models\AssemblyDailyReport;
use App\Models\AssemblyJobMaterial;
use App\Models\AssemblyJobSetupCheck;
use App\Models\AssemblyReportJob;
use App\Models\MasterBom;
use App\Models\Role;
use App\Models\SecondProcessDefectCatalog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssemblyQualityAndTraceabilityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $role = Role::firstOrCreate(['name' => 'SUPER-ADMIN']);
        $this->user = User::factory()->create(['role_id' => $role->id]);
    }

    public function test_ng_logger_supports_sub_part_and_reconciles_totals(): void
    {
        $defect = SecondProcessDefectCatalog::create(['name' => 'GAS MARK', 'is_active' => true]);

        $report = AssemblyDailyReport::create([
            'report_date' => '2026-11-28',
            'line_code' => 'A',
            'shift' => 1,
        ]);

        $job = AssemblyReportJob::create([
            'report_id' => $report->id,
            'seq_no' => 1,
            'part_no' => 'D0B33200',
            'output_qty' => 162,
            'ok_qty' => 162,
            'ng_qty' => 0,
        ]);

        // Seed hourly output matching 162
        $job->hourlyOutputs()->create(['hour_no' => 1, 'prod_qty' => 162]);

        Livewire::actingAs($this->user)
            ->test(DailyReportForm::class, ['report' => $report])
            ->set('activeTab', 'ng')
            ->set('ngPartNo', '401-200606/1')
            ->set('ngDefectId', $defect->id)
            ->set('ngQty', 2)
            ->set('ngRemark', 'Sub-part defect')
            ->call('addNgDetail')
            ->assertHasNoErrors();

        $fresh = $job->fresh();
        $this->assertSame(162, $fresh->output_qty);
        $this->assertSame(2, $fresh->ng_qty);
        $this->assertSame(160, $fresh->ok_qty);

        $this->assertDatabaseHas('assembly_job_ng_details', [
            'job_id' => $job->id,
            'part_no' => '401-200606/1',
            'defect_catalog_id' => $defect->id,
            'qty' => 2,
        ]);
    }

    public function test_ten_by_ten_bom_loader_and_string_lot_number_preservation(): void
    {
        MasterBom::create([
            'parent_item' => 'D0B33200',
            'parent_description' => 'TOP CASE SH33 2016',
            'component_item' => '351-200309',
            'component_description' => 'UPPER SPRING SH29',
            'quantity' => 1.0,
            'uom' => 'PCS',
            'is_active' => true,
        ]);

        $report = AssemblyDailyReport::create([
            'report_date' => '2026-11-28',
            'line_code' => 'A',
            'shift' => 1,
        ]);

        $job = AssemblyReportJob::create([
            'report_id' => $report->id,
            'seq_no' => 1,
            'part_no' => 'D0B33200',
            'plan_qty' => 200,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(DailyReportForm::class, ['report' => $report])
            ->set('activeTab', 'materials')
            ->call('loadMaterialsFromBom')
            ->assertHasNoErrors();

        $mat = AssemblyJobMaterial::where('job_id', $job->id)->first();
        $this->assertNotNull($mat);
        $this->assertSame('351-200309', $mat->component_part_no);
        $this->assertSame(200.0, (float) $mat->plan_qty);

        $component
            ->set("materialEdits.{$mat->id}.lot_number", '0015226051900')
            ->set("materialEdits.{$mat->id}.issued_qty", '200')
            ->set("materialEdits.{$mat->id}.actual_usage", '162')
            ->set("materialEdits.{$mat->id}.remark", 'Dikembalikan ke gudang material')
            ->call('saveMaterialRow', $mat->id)
            ->assertHasNoErrors();

        $fresh = $mat->fresh();
        $this->assertSame('0015226051900', $fresh->lot_number);
        $this->assertSame(38.0, $fresh->balance);
    }

    public function test_job_setup_check_sheet_set_all_ok_and_rejects_typo_status(): void
    {
        $report = AssemblyDailyReport::create([
            'report_date' => '2026-11-28',
            'line_code' => 'L',
            'shift' => 1,
        ]);

        $job = AssemblyReportJob::create([
            'report_id' => $report->id,
            'seq_no' => 1,
            'part_no' => 'Y0777397-MRS',
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(DailyReportForm::class, ['report' => $report])
            ->set('activeTab', 'setup')
            ->call('setSetupItemStatus', 'raw_material', 'ik')
            ->assertHasErrors(['setup']);

        $component
            ->call('setAllSetupOk')
            ->call('setSetupItemStatus', 'jig', 'ng');

        $this->assertSame(23, AssemblyJobSetupCheck::where('job_id', $job->id)->count());
        $this->assertSame(22, AssemblyJobSetupCheck::where('job_id', $job->id)->where('status', 'ok')->count());
        $this->assertSame(1, AssemblyJobSetupCheck::where('job_id', $job->id)->where('item_key', 'jig')->where('status', 'ng')->count());
    }
}
