<?php

namespace App\Livewire\Concerns;

trait ChecksSidebarWrites
{
    protected function authorizeSidebarWrite(string $feature): void
    {
        abort_unless($this->canWriteSidebarFeature($feature), 403, 'Fitur ini hanya untuk melihat data.');
    }

    protected function canWriteSidebarFeature(string $feature): bool
    {
        $user = auth()->user();

        return ! $user || (! $user->blocksSidebarRoute($feature) && ! $user->sidebarFeatureIsReadOnly($feature));
    }
}
