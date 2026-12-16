<div>
    <!-- Alerts -->
    @if (session()->has('message'))
        <div class="mb-4 p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-xs font-medium flex items-center gap-2 shadow-2xs" role="alert">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ session('message') }}</span>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="mb-4 p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-xs font-medium flex items-center gap-2 shadow-2xs" role="alert">
            <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if ($viewMode === 'matrix')
        <!-- PERMISSION MATRIX VIEW (Read-Only) -->
        <div class="bg-white rounded-xl border border-zinc-200 shadow-2xs overflow-hidden">
            <div class="p-4 border-b border-zinc-200 bg-zinc-50/70 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                <div class="flex flex-wrap items-center gap-3 flex-1 w-full sm:w-auto">
                    <div class="relative w-full sm:w-64">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-3.5 w-3.5 text-zinc-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <input wire:model.live.debounce.300ms="matrixSearch" type="text"
                            placeholder="Filter permissions..."
                            class="w-full pl-9 bg-white border border-zinc-300 rounded-md px-3 py-1.5 text-xs text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-1 focus:ring-zinc-900 focus:border-zinc-900 transition shadow-2xs" />
                    </div>

                    <select wire:model.live="matrixGroupFilter"
                        class="bg-white border border-zinc-300 rounded-md px-3 py-1.5 text-xs font-semibold text-zinc-700 focus:outline-none focus:ring-1 focus:ring-zinc-900 focus:border-zinc-900 transition shadow-2xs">
                        <option value="">All Module Groups</option>
                        @foreach ($allGroupsList as $grp)
                            <option value="{{ $grp }}">{{ $grp }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="text-xs text-zinc-500 font-medium">
                    Read-only matrix ({{ $allGroups->count() }} groups)
                </div>
            </div>

            <div class="overflow-x-auto max-h-[70vh] relative">
                <table class="w-full text-left border-collapse text-xs">
                    <thead class="sticky top-0 z-20 bg-zinc-100 border-b border-zinc-200 shadow-2xs">
                        <tr>
                            <th class="sticky left-0 z-30 bg-zinc-100 px-4 py-3 font-bold text-zinc-700 min-w-[240px] border-r border-zinc-200">
                                Permission
                            </th>
                            @foreach ($allGroups as $g)
                                <th class="px-3 py-3 font-bold text-center text-zinc-700 min-w-[110px] border-r border-zinc-200 whitespace-nowrap">
                                    {{ $g->name }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200">
                        @forelse ($matrixGroupedPermissions as $groupName => $perms)
                            <tr class="bg-zinc-50/90 border-y border-zinc-200">
                                <td colspan="{{ $allGroups->count() + 1 }}" class="px-4 py-2 font-bold text-zinc-800 uppercase tracking-wider text-[11px]">
                                    {{ $groupName }} ({{ $perms->count() }})
                                </td>
                            </tr>
                            @foreach ($perms as $p)
                                <tr class="hover:bg-zinc-50 transition-colors">
                                    <td class="sticky left-0 z-10 bg-white px-4 py-2.5 border-r border-zinc-200">
                                        <div class="font-semibold text-zinc-900">{{ $p->label }}</div>
                                        <div class="font-mono text-[10px] text-zinc-400">{{ $p->name }}</div>
                                    </td>
                                    @foreach ($allGroups as $g)
                                        @php $has = $matrixState[$g->id][$p->id] ?? false; @endphp
                                        <td class="px-3 py-2.5 text-center border-r border-zinc-100">
                                            @if ($has)
                                                <span class="inline-flex items-center justify-center w-5 h-5 rounded bg-emerald-100 text-emerald-700 font-bold text-[11px]" title="Granted">✓</span>
                                            @else
                                                <span class="text-zinc-300">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="{{ $allGroups->count() + 1 }}" class="px-5 py-10 text-center text-zinc-400 text-xs">
                                    No permissions matched the filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <!-- PERMISSION GROUPS DIRECTORY VIEW -->
        <div class="bg-white rounded-xl border border-zinc-200 shadow-2xs overflow-hidden">
            <div class="p-4 border-b border-zinc-200 bg-zinc-50/50 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                <div class="relative w-full sm:w-72">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-3.5 w-3.5 text-zinc-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input wire:model.live.debounce.300ms="search" type="text"
                        placeholder="Search permission groups..."
                        class="w-full pl-9 bg-white border border-zinc-300 rounded-md px-3 py-1.5 text-xs text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-1 focus:ring-zinc-900 focus:border-zinc-900 transition shadow-2xs" />
                </div>

                <button x-on:click="$dispatch('open-modal', 'create-group-modal')"
                    class="bg-zinc-900 hover:bg-black text-white font-semibold text-xs py-2 px-3.5 rounded-md shadow-2xs transition flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Add Permission Group</span>
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-zinc-50 text-zinc-600 font-semibold border-b border-zinc-200">
                            <th class="px-5 py-3.5">Group Name</th>
                            <th class="px-5 py-3.5">Description</th>
                            <th class="px-5 py-3.5 text-center">Permissions</th>
                            <th class="px-5 py-3.5 text-center">Users</th>
                            <th class="px-5 py-3.5 text-center">Status</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200">
                        @forelse ($groups as $group)
                            <tr class="hover:bg-zinc-50/80 transition-colors">
                                <td class="px-5 py-3.5 font-bold text-zinc-900 text-sm">
                                    {{ $group->name }}
                                </td>
                                <td class="px-5 py-3.5 text-zinc-500">
                                    {{ $group->description ?: '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-zinc-100 text-zinc-800 border border-zinc-200">
                                        {{ $group->permissions_count }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-zinc-100 text-zinc-800 border border-zinc-200">
                                        {{ $group->users_count }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <button wire:click="toggleActive({{ $group->id }})" class="focus:outline-none">
                                        @if ($group->is_active)
                                            <span class="inline-block text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-2.5 py-1 rounded border border-emerald-300 transition shadow-2xs">
                                                Active
                                            </span>
                                        @else
                                            <span class="inline-block text-xs font-semibold text-zinc-600 bg-zinc-100 hover:bg-zinc-200 px-2.5 py-1 rounded border border-zinc-300 transition shadow-2xs">
                                                Inactive
                                            </span>
                                        @endif
                                    </button>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button wire:click="openPermissionsModal({{ $group->id }})"
                                            class="inline-flex items-center gap-1 text-xs font-semibold bg-zinc-900 text-white hover:bg-black px-2.5 py-1 rounded border border-zinc-800 transition shadow-2xs">
                                            <span>Manage Permissions</span>
                                        </button>
                                        <button wire:click="editGroup({{ $group->id }})"
                                            class="inline-flex items-center gap-1 text-xs font-semibold text-zinc-700 hover:text-zinc-900 bg-white hover:bg-zinc-100 px-2.5 py-1 rounded border border-zinc-300 transition shadow-2xs">
                                            <span>Edit</span>
                                        </button>
                                        @if ($group->users_count === 0)
                                            <button wire:click="deleteGroup({{ $group->id }})"
                                                onclick="confirm('Delete permission group \'{{ $group->name }}\'?') || event.stopImmediatePropagation()"
                                                class="inline-flex items-center text-xs font-semibold text-rose-700 hover:text-rose-900 bg-white hover:bg-rose-50 px-2 py-1 rounded border border-rose-300 transition shadow-2xs">
                                                <span>Delete</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-zinc-400 text-xs">
                                    No permission groups found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-zinc-200 bg-white">
                {{ $groups->links() }}
            </div>
        </div>

        <!-- Create Permission Group Modal -->
        <x-modal name="create-group-modal" :show="$errors->hasAny(['name', 'description'])" focusable maxWidth="2xl">
            <form wire:submit="createGroup" class="p-6 space-y-4">
                <div class="flex justify-between items-center pb-3 border-b border-zinc-200">
                    <div>
                        <h3 class="text-base font-bold text-zinc-900">Add Permission Group</h3>
                        <p class="text-xs text-zinc-500 mt-0.5">Define a reusable access & CRUD permission bundle for users.</p>
                    </div>
                    <button x-on:click="$dispatch('close')" type="button" class="text-zinc-400 hover:text-zinc-600 transition">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1.5">Group Name</label>
                    <input wire:model="name" type="text" placeholder="e.g. SP Report Viewer"
                        class="w-full border border-zinc-300 rounded-md px-3 py-2 text-xs text-zinc-900 focus:ring-1 focus:ring-zinc-900 focus:border-zinc-900 outline-none shadow-2xs" />
                    @error('name')
                        <span class="text-xs text-rose-600 mt-1 block font-medium">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1.5">Description <span class="text-zinc-400 font-normal">(Optional)</span></label>
                    <input wire:model="description" type="text" placeholder="Short description of what this group can access"
                        class="w-full border border-zinc-300 rounded-md px-3 py-2 text-xs text-zinc-900 focus:ring-1 focus:ring-zinc-900 focus:border-zinc-900 outline-none shadow-2xs" />
                    @error('description')
                        <span class="text-xs text-rose-600 mt-1 block font-medium">{{ $message }}</span>
                    @enderror
                </div>

                <div class="max-h-60 overflow-y-auto border border-zinc-200 rounded-lg p-3 space-y-3 bg-zinc-50/50">
                    @foreach ($allGroupedPermissions as $groupLabel => $perms)
                        <div>
                            <div class="text-[11px] font-bold text-zinc-600 uppercase tracking-wider mb-1.5">{{ $groupLabel }}</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                @foreach ($perms as $perm)
                                    <label class="flex items-center gap-2 text-xs text-zinc-700 cursor-pointer">
                                        <input type="checkbox" wire:model="newGroupPermissions" value="{{ $perm->id }}"
                                            class="rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900" />
                                        <span>{{ $perm->label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-zinc-200">
                    <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                    <button type="submit" class="bg-zinc-900 hover:bg-black text-white text-xs font-semibold px-4 py-2 rounded-md shadow-2xs">
                        Create Group
                    </button>
                </div>
            </form>
        </x-modal>

        <!-- Edit Permission Group Modal -->
        <x-modal name="edit-group-modal" :show="$errors->hasAny(['editingGroupName', 'editingGroupDescription'])" focusable>
            <form wire:submit="updateGroup" class="p-6 space-y-4">
                <h3 class="text-base font-bold text-zinc-900">Edit Permission Group</h3>

                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1.5">Group Name</label>
                    <input wire:model="editingGroupName" type="text"
                        class="w-full border border-zinc-300 rounded-md px-3 py-2 text-xs text-zinc-900 focus:ring-1 focus:ring-zinc-900 focus:border-zinc-900 outline-none shadow-2xs" />
                    @error('editingGroupName')
                        <span class="text-xs text-rose-600 mt-1 block font-medium">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1.5">Description</label>
                    <input wire:model="editingGroupDescription" type="text"
                        class="w-full border border-zinc-300 rounded-md px-3 py-2 text-xs text-zinc-900 focus:ring-1 focus:ring-zinc-900 focus:border-zinc-900 outline-none shadow-2xs" />
                    @error('editingGroupDescription')
                        <span class="text-xs text-rose-600 mt-1 block font-medium">{{ $message }}</span>
                    @enderror
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-zinc-200">
                    <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                    <button type="submit" class="bg-zinc-900 hover:bg-black text-white text-xs font-semibold px-4 py-2 rounded-md shadow-2xs">
                        Save Changes
                    </button>
                </div>
            </form>
        </x-modal>

        <!-- Manage Group Permissions Modal -->
        <x-modal name="manage-group-permissions-modal" focusable maxWidth="4xl">
            <form wire:submit="savePermissions" class="p-6 space-y-4">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 pb-3 border-b border-zinc-200">
                    <div>
                        <h3 class="text-base font-bold text-zinc-900">Manage Permissions: {{ $managingGroupName }}</h3>
                        <p class="text-xs text-zinc-500 mt-0.5">Select the permissions granted to users in this group ({{ count($selectedPermissions) }}/{{ $totalPermissionsCount }} selected).</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="selectAllPermissions" class="text-xs font-semibold text-zinc-700 hover:text-zinc-900 px-2.5 py-1 bg-zinc-100 rounded border border-zinc-200">
                            Select All
                        </button>
                        <button type="button" wire:click="deselectAllPermissions" class="text-xs font-semibold text-zinc-700 hover:text-zinc-900 px-2.5 py-1 bg-zinc-100 rounded border border-zinc-200">
                            Deselect All
                        </button>
                    </div>
                </div>

                <div>
                    <input wire:model.live.debounce.250ms="permissionSearch" type="text" placeholder="Search permissions..."
                        class="w-full border border-zinc-300 rounded-md px-3 py-1.5 text-xs text-zinc-900 focus:ring-1 focus:ring-zinc-900 focus:border-zinc-900 outline-none shadow-2xs" />
                </div>

                <div class="max-h-[55vh] overflow-y-auto space-y-4 pr-1">
                    @foreach ($groupedPermissions as $groupLabel => $perms)
                        <div class="border border-zinc-200 rounded-lg overflow-hidden">
                            <div class="px-4 py-2 bg-zinc-50 border-b border-zinc-200 flex items-center justify-between">
                                <span class="text-xs font-bold text-zinc-800">{{ $groupLabel }}</span>
                                <button type="button" wire:click="toggleGroupPermissions('{{ addslashes($groupLabel) }}')"
                                    class="text-[11px] font-semibold text-zinc-600 hover:text-zinc-900 underline">
                                    Toggle Group
                                </button>
                            </div>
                            <div class="p-3 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach ($perms as $perm)
                                    <label class="flex items-start gap-2.5 p-2 rounded hover:bg-zinc-50 cursor-pointer border border-transparent hover:border-zinc-200 transition">
                                        <input type="checkbox" wire:model="selectedPermissions" value="{{ $perm->id }}"
                                            class="mt-0.5 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900" />
                                        <div>
                                            <div class="text-xs font-semibold text-zinc-900">{{ $perm->label }}</div>
                                            <div class="font-mono text-[10px] text-zinc-400">{{ $perm->name }}</div>
                                            @if ($perm->description)
                                                <div class="text-[11px] text-zinc-500 mt-0.5">{{ $perm->description }}</div>
                                            @endif
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-zinc-200">
                    <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                    <button type="submit" class="bg-zinc-900 hover:bg-black text-white text-xs font-semibold px-4 py-2 rounded-md shadow-2xs">
                        Save Permissions
                    </button>
                </div>
            </form>
        </x-modal>
    @endif
</div>
