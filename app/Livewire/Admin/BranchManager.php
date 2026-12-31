<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\ChecksSidebarWrites;
use App\Models\Branch;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class BranchManager extends Component
{
    use ChecksSidebarWrites;

    // Branch Form properties
    public $branchId = null;

    public $branchCode = '';

    public $branchName = '';

    public $branchAddress = '';

    public $branchIsMain = false;

    public $branchIsActive = true;

    public $isEditingBranch = false;

    private function authorizeAccess(): void
    {
        if (Gate::denies('manage-branches-departments') && Gate::denies('manage-users-roles')) {
            abort(403, 'Unauthorized Action.');
        }
    }

    public function mount()
    {
        $this->authorizeAccess();
    }

    public function openBranchModal($branchId = null)
    {
        $this->resetErrorBag();
        if ($branchId) {
            $branch = Branch::findOrFail($branchId);
            $this->branchId = $branch->id;
            $this->branchCode = $branch->code;
            $this->branchName = $branch->name;
            $this->branchAddress = $branch->address;
            $this->branchIsMain = (bool) $branch->is_main;
            $this->branchIsActive = (bool) $branch->is_active;
            $this->isEditingBranch = true;
        } else {
            $this->reset(['branchId', 'branchCode', 'branchName', 'branchAddress', 'branchIsMain']);
            $this->branchIsActive = true;
            $this->isEditingBranch = false;
        }

        $this->dispatch('open-modal', 'branch-modal');
    }

    public function saveBranch()
    {
        $this->authorizeAccess();
        $this->authorizeSidebarWrite('admin.branches');

        $rules = [
            'branchCode' => 'required|string|max:50|unique:branches,code,' . ($this->branchId ?: 'NULL') . ',id',
            'branchName' => 'required|string|max:255',
            'branchAddress' => 'nullable|string|max:255',
            'branchIsMain' => 'boolean',
            'branchIsActive' => 'boolean',
        ];

        $this->validate($rules);

        if ($this->branchIsMain) {
            // Only one main plant allowed
            Branch::where('is_main', true)->update(['is_main' => false]);
        }

        Branch::updateOrCreate(
            ['id' => $this->branchId],
            [
                'code' => strtoupper(trim($this->branchCode)),
                'name' => trim($this->branchName),
                'address' => trim($this->branchAddress) ?: null,
                'is_main' => $this->branchIsMain,
                'is_active' => $this->branchIsActive,
            ]
        );

        session()->flash('message', 'Branch saved successfully.');
        $this->dispatch('close-modal', 'branch-modal');
    }

    public function toggleBranchActive($branchId)
    {
        $this->authorizeAccess();
        $this->authorizeSidebarWrite('admin.branches');

        $branch = Branch::findOrFail($branchId);
        $branch->is_active = ! $branch->is_active;
        $branch->save();

        session()->flash('message', "Branch {$branch->name} status updated.");
    }

    public function render()
    {
        $branches = Branch::with(['users'])
            ->withCount('users')
            ->orderBy('is_main', 'desc')
            ->orderBy('name')
            ->get();

        return view('livewire.admin.branch-manager', compact('branches'));
    }
}
