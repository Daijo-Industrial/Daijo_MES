<x-dashboard-layout>
    <div class="min-h-screen bg-slate-50">
        @include('livewire.inspection.partials.show-content', [
            'report' => $report,
            'backUrl' => route('djoni.dashboard'),
            'backLabel' => 'Kembali ke Production Dashboard',
        ])
    </div>
</x-dashboard-layout>
