<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-[#F5F5F7] antialiased">
        {{-- 認証画面は中央寄せのカードとして統一し、ログイン・登録・再設定で同じ見た目を使う --}}
        <div class="flex min-h-svh flex-col items-center justify-center px-4 py-12">
            <div class="w-full max-w-[480px]">
                <div class="mb-10 text-center">
                    <a href="{{ route('home') }}" class="inline-block" wire:navigate>
                        <h1 class="text-3xl font-semibold text-[#1D1D1F]">TechRead</h1>
                        <p class="mt-2 text-sm text-[#6E6E73]">技術情報を効率的に収集・管理</p>
                    </a>
                </div>

                {{-- 各認証ページ固有のフォームはslotで差し込む --}}
                <div class="rounded-xl border border-[#E5E7EB] bg-white p-8 shadow-sm sm:p-10">
                    {{ $slot }}
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
