<?php

use App\Concerns\ProfileValidationRules;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profile settings')] class extends Component {
    use ProfileValidationRules;

    public string $name = '';
    public string $email = '';
    public bool $hideFromLeaderboard = false;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
        $this->hideFromLeaderboard = (bool) Auth::user()->hide_from_leaderboard;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $validated = $this->validate($this->profileRules($user->id));

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /**
     * FR-52: siswa menyembunyikan namanya dari leaderboard.
     */
    public function updateLeaderboardVisibility(): void
    {
        $user = Auth::user();

        abort_unless($user->isStudent(), 403);

        $user->update(['hide_from_leaderboard' => $this->hideFromLeaderboard]);

        Flux::toast(variant: 'success', text: 'Pengaturan leaderboard disimpan.');
    }

}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

            <div>
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

            </div>

            <div class="flex items-center gap-4">
                <div class="flex items-center justify-end">
                    <flux:button variant="primary" type="submit" class="w-full" data-test="update-profile-button">
                        {{ __('Save') }}
                    </flux:button>
                </div>

            </div>
        </form>

        @if (auth()->user()->isStudent())
            <form wire:submit="updateLeaderboardVisibility" class="my-6 w-full space-y-4">
                <flux:checkbox wire:model="hideFromLeaderboard" label="Sembunyikan nama saya dari leaderboard"
                    description="Siswa lain melihat 'Siswa (disembunyikan)'. Guru dan admin tetap melihat nama lengkapmu." />

                <flux:button variant="primary" type="submit" data-test="update-leaderboard-button">Simpan</flux:button>
            </form>
        @endif

            <livewire:pages::settings.delete-user-form />
    </x-pages::settings.layout>
</section>
