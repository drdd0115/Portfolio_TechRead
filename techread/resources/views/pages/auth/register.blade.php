<x-layouts::auth :title="__('新規登録')">
    <div class="flex flex-col gap-6">
        {{-- 新規登録でもログイン画面と同じ認証レイアウトを使い、画面の一貫性を保つ --}}
        <x-auth-header :title="__('新規登録')" :description="__('アカウントを作成して技術記事の管理を始めましょう')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-6">
            @csrf
            {{-- Laravelの認証処理が期待するname/email/passwordの項目名に合わせる --}}
            <!-- Name -->
            <flux:input
                name="name"
                :label="__('ユーザ名')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('Full name')"
            />

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('メールアドレス')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="email@example.com"
            />

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('パスワード')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <!-- Confirm Password -->
            <flux:input
                name="password_confirmation"
                :label="__('パスワード（確認）')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Confirm password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <div class="flex items-center justify-end">
                <flux:button type="submit" variant="primary" class="w-full" data-test="register-user-button">
                    {{ __('アカウント作成') }}
                </flux:button>
            </div>
        </form>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-zinc-600 dark:text-zinc-400">
            <span>{{ __('すでにアカウントをお持ちの方は') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('ログイン') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
