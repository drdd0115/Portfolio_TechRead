@props([
    'title',
    'description',
])

{{-- 認証フォーム内の見出し表示を共通化する --}}
<div class="flex w-full flex-col">
    <flux:heading size="xl" class="text-2xl font-semibold leading-snug text-[#1D1D1F]">{{ $title }}</flux:heading>
    @if ($description)
        <flux:subheading class="mt-3 text-base leading-7 text-[#6E6E73]">
            {{ $description }}
        </flux:subheading>
    @endif
</div>
