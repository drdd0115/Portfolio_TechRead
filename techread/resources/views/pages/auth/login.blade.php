<x-layouts::auth :title="__('ログイン')">
    <div class="flex flex-col gap-6">
        {{-- 画面上部のブランド表示とは別に、フォーム自体の目的を示す --}}
        <x-auth-header :title="__('ログイン')" :description="__('メールアドレスとパスワードを入力してください')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <x-passkey-verify />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
            @csrf

            {{-- Fluxコンポーネントを使い、認証フォームの入力UIをLaravel標準の挙動に合わせる --}}
            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('メールアドレス')"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="email@example.com"
            />

            <!-- Password -->
            <div class="relative">
                <flux:input
                    name="password"
                    :label="__('パスワード')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Password')"
                    viewable
                />
            </div>

            <!-- Remember Me -->
            <flux:checkbox name="remember" :label="__('ログイン状態を保持する')" :checked="old('remember')" />

            <div class="flex items-center justify-end">
                <flux:button variant="primary" type="submit" class="w-full" data-test="login-button">
                    {{ __('ログイン') }}
                </flux:button>
            </div>
            @if (Route::has('password.request'))
                {{-- パスワード再設定が有効な環境だけ導線を表示する --}}
                <div class="mt-2 text-center">
                    <flux:link class="text-xs text-[#505081] hover:text-[#272757] hover:underline" :href="route('password.request')" wire:navigate>
                        {{ __('パスワードを忘れた場合') }}
                    </flux:link>
                </div>
            @endif
        </form>

        <div class="space-x-1 text-sm text-center rtl:space-x-reverse text-zinc-600 dark:text-zinc-400">
            <span>{{ __('アカウントをお持ちでない方は') }}</span>
            <flux:link :href="route('register')" wire:navigate>{{ __('新規登録') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
