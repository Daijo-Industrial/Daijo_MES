<x-app-layout>
    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center border-b pb-4 mb-6 gap-4">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">Branches</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Manage company plant locations and active branches.</p>
                    </div>
                    <span class="text-xs text-slate-700 font-semibold bg-slate-100 py-1 px-3 rounded-full border border-slate-200">
                        Corporate Master Portal
                    </span>
                </div>

                <livewire:admin.branch-department-manager />
            </div>
        </div>
    </div>
</x-app-layout>
