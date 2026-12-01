<x-layouts::auth :title="__('Confirm password')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Confirm password')"
            :description="__('This is a secure area of the application. Please confirm your password before continuing.')"
        />

        <x-auth-session-status class="text-center" :status="session('status')" />

        @if (Route::has('passkey.confirm-options'))
            <x-passkey-verify
                options-route="passkey.confirm-options"
                submit-route="passkey.confirm"
                :label="__('Confirm with passkey')"
                :loading-label="__('Confirming...')"
                :separator="__('Or confirm with password')"
            />
        @endif

        <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-6">
            @csrf

            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="current-password"
                :placeholder="__('Password')"
                viewable
            />

            <flux:button variant="primary" type="submit" class="w-full max-md:h-13!" data-test="confirm-password-button">
                {{ __('Confirm') }}
            </flux:button>

            <flux:button variant="outline" :href="route('intranet.dashboard')" wire:navigate class="w-full max-md:h-13!" data-test="cancel-confirm-password-button">
                {{ __('Cancel') }}
            </flux:button>
        </form>
    </div>
</x-layouts::auth>
