<div>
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

    <div class="bg-white rounded-xl border border-zinc-200 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-zinc-200 bg-zinc-50/50 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
            <div class="relative w-full sm:w-72">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-3.5 w-3.5 text-zinc-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="text"
                    placeholder="Search roles..."
                    class="w-full pl-9 bg-white border border-zinc-300 rounded-md px-3 py-1.5 text-xs text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:ring-1 focus:ring-zinc-900 focus:border-zinc-900 transition shadow-2xs" />
            </div>

            <button x-on:click="$dispatch('open-modal', 'create-role-modal')"
                class="bg-zinc-900 hover:bg-black text-white font-semibold text-xs py-2 px-3.5 rounded-md shadow-2xs transition flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Add Role</span>
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-zinc-50 text-zinc-600 font-semibold border-b border-zinc-200">
                        <th class="px-5 py-3.5">Role Name</th>
                        <th class="px-5 py-3.5">Signing Eligibility</th>
                        <th class="px-5 py-3.5 text-center">Assigned Users</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @forelse ($roles as $role)
                        @php $signingCaps = $role->signingCapabilities(); @endphp
                        <tr class="hover:bg-zinc-50/80 transition-colors">
                            <td class="px-5 py-3.5 font-bold text-zinc-900 text-sm">
                                {{ $role->name }}
                            </td>
                            <td class="px-5 py-3.5">
                                @if (count($signingCaps) > 0)
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($signingCaps as $cap)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-mono bg-zinc-100 text-zinc-700 border border-zinc-200">
                                                {{ $cap }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-zinc-400">No signing slots</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-zinc-100 text-zinc-800 border border-zinc-200">
                                    {{ $role->users_count }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button wire:click="editRole({{ $role->id }})"
                                        class="inline-flex items-center gap-1 text-xs font-semibold text-zinc-700 hover:text-zinc-900 bg-white hover:bg-zinc-100 px-2.5 py-1 rounded border border-zinc-300 transition shadow-2xs">
                                        <span>Edit</span>
                                    </button>
                                    @if ($role->users_count === 0)
                                        <button wire:click="deleteRole({{ $role->id }})"
                                            onclick="confirm('Delete role \'{{ $role->name }}\'?') || event.stopImmediatePropagation()"
                                            class="inline-flex items-center text-xs font-semibold text-rose-700 hover:text-rose-900 bg-white hover:bg-rose-50 px-2 py-1 rounded border border-rose-300 transition shadow-2xs">
                                            <span>Delete</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-12 text-center text-zinc-400 text-xs">
                                No roles found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-zinc-200 bg-white">
            {{ $roles->links() }}
        </div>
    </div>

    <!-- Create Role Modal -->
    <x-modal name="create-role-modal" :show="$errors->has('name')" focusable>
        <form wire:submit="createRole" class="p-6 space-y-4">
            <h3 class="text-base font-bold text-zinc-900">Add Role</h3>

            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1.5">Role Name</label>
                <input wire:model="name" type="text" placeholder="e.g. CHECKER, LEADER"
                    class="w-full border border-zinc-300 rounded-md px-3 py-2 text-xs text-zinc-900 uppercase focus:ring-1 focus:ring-zinc-900 focus:border-zinc-900 outline-none shadow-2xs" />
                @error('name')
                    <span class="text-xs text-rose-600 mt-1 block font-medium">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-zinc-200">
                <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                <button type="submit" class="bg-zinc-900 hover:bg-black text-white text-xs font-semibold px-4 py-2 rounded-md shadow-2xs">
                    Create Role
                </button>
            </div>
        </form>
    </x-modal>

    <!-- Edit Role Modal -->
    <x-modal name="edit-role-modal" :show="$errors->has('editingRoleName')" focusable>
        <form wire:submit="updateRole" class="p-6 space-y-4">
            <h3 class="text-base font-bold text-zinc-900">Edit Role</h3>

            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1.5">Role Name</label>
                <input wire:model="editingRoleName" type="text"
                    class="w-full border border-zinc-300 rounded-md px-3 py-2 text-xs text-zinc-900 uppercase focus:ring-1 focus:ring-zinc-900 focus:border-zinc-900 outline-none shadow-2xs" />
                @error('editingRoleName')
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
</div>
