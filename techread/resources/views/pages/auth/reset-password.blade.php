<x-layouts::auth :title="__('パスワード再設定')">
    <div class="flex flex-col gap-6">
        {{-- メールで届いたtokenを使って新しいパスワードを設定する画面 --}}
        <x-auth-header :title="__('パスワード再設定')" :description="__('新しいパスワードを入力してください。')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-6">
            @csrf
            {{-- パスワード再設定リンクに含まれるtokenをLaravelの更新処理へ渡す --}}
            <!-- Token -->
            <input type="hidden" name="token" value="{{ request()->route('token') }}">

            <!-- Email Address -->
            <flux:input
                name="email"
                value="{{ request('email') }}"
                :label="__('メールアドレス')"
                type="email"
                required
                autocomplete="email"
            />

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('新しいパスワード')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('新しいパスワードを入力')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <!-- Confirm Password -->
            <flux:input
                name="password_confirmation"
                :label="__('新しいパスワード（確認）')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('確認のためもう一度入力')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <div class="flex items-center justify-end">
                <flux:button type="submit" variant="primary" class="w-full" data-test="reset-password-button">
                    {{ __('パスワードを再設定') }}
                </flux:button>
            </div>
        </form>
    </div>
</x-layouts::auth>
