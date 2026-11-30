<x-card class="gap-5 p-6">
    <h1 class="text-[1.65rem]">{{ __('admin.login.heading') }}</h1>

    <form wire:submit="login" class="flex flex-col gap-4" novalidate>
        <x-form.field name="email" type="email" :label="__('admin.login.email')" wire:model="email" autocomplete="username" autofocus required />
        <x-form.field name="password" type="password" :label="__('admin.login.password')" wire:model="password" autocomplete="current-password" required />

        <label class="flex min-h-12 cursor-pointer items-center gap-3 text-[0.94rem]">
            <input type="checkbox" wire:model="remember" class="size-5 accent-[var(--rsg-red)]">
            {{ __('admin.login.remember') }}
        </label>

        <x-button type="submit" full wire:loading.attr="disabled" wire:target="login">{{ __('admin.login.submit') }}</x-button>
    </form>
</x-card>
