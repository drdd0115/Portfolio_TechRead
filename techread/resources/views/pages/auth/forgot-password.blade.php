<x-layouts::auth :title="__('パスワード再設定')">
    <div class="flex flex-col gap-6">
        {{-- 登録済みメールアドレスへ再設定リンクを送る入口画面 --}}
        <x-auth-header :title="__('パスワード再設定')" :description="__('登録済みのメールアドレスを入力してください。')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-6">
            @csrf

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('メールアドレス')"
                type="email"
                required
                autofocus
                placeholder="email@example.com"
            />

            <flux:button variant="primary" type="submit" class="w-full" data-test="email-password-reset-link-button">
                {{ __('再設定リンクを送信') }}
            </flux:button>
        </form>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-zinc-400">
            <span>{{ __('ログイン画面に戻る場合は') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('こちら') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
