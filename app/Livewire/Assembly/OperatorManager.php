<?php

namespace App\Livewire\Assembly;

use App\Livewire\Concerns\ChecksSidebarWrites;
use App\Models\AssemblyLineOperator;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class OperatorManager extends Component
{
    use ChecksSidebarWrites;

    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $nickname = '';

    public string $fullName = '';

    public string $gender = '';

    public string $defaultLine = '';

    public string $roleType = 'operator';

    public function openCreate(): void
    {
        $this->reset(['editingId', 'nickname', 'fullName', 'gender', 'defaultLine']);
        $this->roleType = 'operator';
        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $op = AssemblyLineOperator::findOrFail($id);
        $this->editingId = $op->id;
        $this->nickname = $op->nickname;
        $this->fullName = $op->full_name;
        $this->gender = (string) ($op->gender ?? '');
        $this->defaultLine = (string) ($op->default_line ?? '');
        $this->roleType = $op->role_type ?: 'operator';
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeSidebarWrite('assembly.operators.index');

        $validated = $this->validate([
            'nickname' => ['required', 'string', 'max:60'],
            'fullName' => ['required', 'string', 'max:120'],
            'gender' => ['nullable', 'in:M,F'],
            'defaultLine' => ['nullable', 'string', 'max:20'],
            'roleType' => ['required', 'in:operator,editor,qc'],
        ], [
            'nickname.required' => 'Nama panggilan wajib diisi.',
            'fullName.required' => 'Nama lengkap wajib diisi.',
        ]);

        $payload = [
            'nickname' => strtoupper(trim($validated['nickname'])),
            'full_name' => strtoupper(trim($validated['fullName'])),
            'gender' => $validated['gender'] ?: null,
            'default_line' => $validated['defaultLine'] ?: null,
            'role_type' => $validated['roleType'],
        ];

        if ($this->editingId) {
            AssemblyLineOperator::where('id', $this->editingId)->update($payload);
        } else {
            AssemblyLineOperator::create($payload + ['is_active' => true]);
        }

        $this->reset(['showForm', 'editingId', 'nickname', 'fullName', 'gender', 'defaultLine']);
        $this->roleType = 'operator';
    }

    public function toggleActive(int $id): void
    {
        $this->authorizeSidebarWrite('assembly.operators.index');

        $op = AssemblyLineOperator::findOrFail($id);
        $op->update(['is_active' => ! $op->is_active]);
    }

    public function render()
    {
        $q = trim($this->search);
        $operators = AssemblyLineOperator::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where('nickname', 'like', "%{$q}%")
                    ->orWhere('full_name', 'like', "%{$q}%");
            })
            ->orderByDesc('is_active')
            ->orderBy('nickname')
            ->get();

        return view('livewire.assembly.operator-manager', [
            'operators' => $operators,
            'lines' => config('assembly.lines', []),
        ]);
    }
}
