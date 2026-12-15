<div class="space-y-6">
    <!-- Feedback Alerts -->
    @if (session()->has('message'))
        <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 rounded-md text-sm shadow-sm" role="alert">
            {{ session('message') }}
        </div>
    @endif

    <!-- Header Bar -->
    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
        <div class="flex items-center gap-2 text-xs font-bold text-slate-800">
            <svg class="w-4 h-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
            </svg>
            Branches / Plants ({{ $branches->count() }})
        </div>

        <div>
            <button wire:click="openBranchModal()"
                class="bg-slate-900 text-white px-3 py-1.5 rounded-lg text-xs font-semibold shadow-sm hover:bg-slate-800 transition flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Add Branch
            </button>
        </div>
    </div>

    <!-- BRANCHES TABLE -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-100">
                        <th class="px-6 py-4">Branch Code</th>
                        <th class="px-6 py-4">Name</th>
                        <th class="px-6 py-4">Address</th>
                        <th class="px-6 py-4 text-center">Type</th>
                        <th class="px-6 py-4 text-center">Assigned Users</th>
                        <th class="px-6 py-4 text-center">Status</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($branches as $branch)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-6 py-4 font-mono font-bold text-slate-900">
                                {{ $branch->code }}
                            </td>
                            <td class="px-6 py-4 font-semibold text-slate-800">
                                {{ $branch->name }}
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-500">
                                {{ $branch->address ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if ($branch->is_main)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800 border border-blue-200">
                                        Main Plant
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium text-slate-600 bg-slate-100">
                                        Secondary Plant
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-slate-100 text-slate-700">
                                    {{ $branch->users_count }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <button wire:click="toggleBranchActive({{ $branch->id }})" class="focus:outline-none">
                                    @if ($branch->is_active)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100 hover:bg-emerald-100 transition">
                                            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span>
                                            Active
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500 border border-slate-200 hover:bg-slate-200 transition">
                                            <span class="w-1.5 h-1.5 bg-slate-400 rounded-full"></span>
                                            Inactive
                                        </span>
                                    @endif
                                </button>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <button wire:click="openBranchModal({{ $branch->id }})"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-slate-700 hover:text-slate-900 hover:bg-slate-100 px-2.5 py-1.5 rounded-md transition border border-slate-200 shadow-sm">
                                    Edit
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-slate-400 text-xs">
                                No branches configured.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Branch Modal -->
    <x-modal name="branch-modal" :show="$errors->hasAny(['branchCode', 'branchName', 'branchAddress', 'branchIsMain'])" focusable>
        <form wire:submit="saveBranch" class="p-6 space-y-4">
            <h3 class="text-lg font-bold text-slate-800">
                {{ $isEditingBranch ? 'Edit Branch / Plant' : 'Add New Branch / Plant' }}
            </h3>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Branch Code</label>
                <input wire:model="branchCode" type="text" placeholder="e.g. JKT, KRW"
                    class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm uppercase focus:ring-2 focus:ring-slate-900 focus:outline-none" />
                @error('branchCode')
                    <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Branch Name</label>
                <input wire:model="branchName" type="text" placeholder="e.g. Jakarta Plant"
                    class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-slate-900 focus:outline-none" />
                @error('branchName')
                    <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Address / Location</label>
                <input wire:model="branchAddress" type="text" placeholder="e.g. Kawasan Berikat Nusantara (KBN)"
                    class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-slate-900 focus:outline-none" />
                @error('branchAddress')
                    <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex items-center gap-6 pt-2">
                <label class="inline-flex items-center cursor-pointer">
                    <input type="checkbox" wire:model="branchIsMain" class="rounded border-gray-300 text-slate-900 shadow-sm focus:ring-slate-900" />
                    <span class="ml-2 text-xs font-semibold text-slate-700">Set as Main Plant</span>
                </label>

                <label class="inline-flex items-center cursor-pointer">
                    <input type="checkbox" wire:model="branchIsActive" class="rounded border-gray-300 text-slate-900 shadow-sm focus:ring-slate-900" />
                    <span class="ml-2 text-xs font-semibold text-slate-700">Active</span>
                </label>
            </div>

            <div class="mt-6 flex justify-end gap-3 pt-2">
                <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                <button type="submit"
                    class="bg-slate-900 hover:bg-slate-950 text-white font-semibold text-xs py-2 px-4 rounded-lg shadow-sm">
                    Save Branch
                </button>
            </div>
        </form>
    </x-modal>
</div>
