<?php

use App\Livewire\Forms\LoginForm;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\User;

new #[Layout('layouts.guest')] class extends Component {
    public LoginForm $form;
    public $users;

    /**
     * Load the users and initialize.
     */
    public function mount()
    {
        // Load users for the operator machine dropdown
        $this->users = User::whereHas('role', function ($query) {
            $query->where('name', 'Operator');
        })->get();
    }

    /**
     * Handle login form submission.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();
        $user = auth()->user();
        if ($user->role_id === 3) {
            // Redirect to the production.bom.index route if role_id is 3
            $this->redirect(route('production.bom.index'), navigate: true);
        } else {
            $this->redirectIntended(default: RouteServiceProvider::HOME, navigate: true);
        }
    }
}; ?>

<div x-data="{ isOperator: false, selectedUserEmail: '', selectedUserPassword: '' }">
    <h1 class="text-xl sm:text-2xl font-bold text-center mb-4 sm:mb-6">Daijo MES</h1>

    <form wire:submit.prevent="login">
        <!-- Operator Switch -->
        <div class="mb-4">
            <label for="isOperator" class="inline-flex items-center cursor-pointer">
                <span class="font-medium text-sm text-gray-700">{{ __('Are you an Operator?') }}</span>
                <input id="isOperator" type="checkbox" x-model="isOperator"
                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 ml-2 w-4 h-4">
                <span class="ms-2 text-sm text-gray-600">{{ __('Yes') }}</span>
            </label>
        </div>

        <hr>

        <!-- User Select (Shown when operator mode is active) -->
        <div x-show="isOperator" class="mt-4">
            <x-input-label for="user" :value="__('Select Machine')" />
            <select id="user"
                x-on:change="
                    const option = $event.target.options[$event.target.selectedIndex];
                    selectedUserEmail = option.dataset.email || '';
                    selectedUserPassword = option.dataset.name || '';
                    $wire.set('form.email', selectedUserEmail);
                    $wire.set('form.password', selectedUserPassword);"
                class="block mt-1 w-full text-base sm:text-sm border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                name="user">
                <option value="">-- Select a machine --</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" data-email="{{ $user->email }}"
                        data-name="{{ $user->name }}">
                        {{ $user->name }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
        </div>

        <!-- Email Address (Hidden when operator mode is active) -->
        <div class="mt-4" x-show="!isOperator">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input wire:model.defer="form.email" id="email" class="block mt-1 w-full text-base sm:text-sm" type="email"
                name="email" x-bind:required="!isOperator" autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
        </div>

        <!-- Password (Hidden when operator mode is active) -->
        <div class="mt-4" x-show="!isOperator">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input wire:model.defer="form.password" id="password" class="block mt-1 w-full text-base sm:text-sm" type="password"
                name="password" x-bind:required="!isOperator" autocomplete="current-password" />
            <x-input-error :messages="$errors->get('form.password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4" x-show="!isOperator">
            <label for="remember" class="inline-flex items-center cursor-pointer">
                <input wire:model="form.remember" id="remember" type="checkbox"
                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <!-- Pre-fill email and password if operator is selected -->
        <template x-if="isOperator">
            <div>
                <x-text-input wire:model.defer="form.email" type="hidden" name="email" />
                <x-text-input wire:model.defer="form.password" type="hidden" name="password" />
            </div>
        </template>

        <div class="flex items-center justify-end mt-6">
            <x-primary-button class="w-full sm:w-auto justify-center py-2.5 sm:py-2">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>
</div>
