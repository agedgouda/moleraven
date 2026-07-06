@props([
    'name',
    'upp' => null,
    'imagePath' => null,
    'imageAlt' => '',
    'headerLabel' => null,
    'editRoute' => null,
])

<div class="px-6 py-8 space-y-6">
    {{-- Identity card --}}
    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
        @if ($headerLabel)
            <div class="flex items-center border-b border-zinc-200 bg-zinc-100 px-6 py-1.5 dark:border-zinc-700 dark:bg-zinc-800">
                <span class="flex-1 font-mono text-[10px] font-semibold uppercase tracking-[0.2em] text-zinc-400">{{ $headerLabel }}</span>
                @if ($editRoute)
                    <flux:button href="{{ $editRoute }}" icon="pencil" variant="ghost" size="xs" wire:navigate />
                @endif
            </div>
        @endif
        <div class="flex items-start gap-6 bg-zinc-50 px-6 py-4 dark:bg-zinc-900">
            <img src="{{ $imagePath ? asset('storage/' . $imagePath) : asset('images/tas.svg') }}"
                 alt="{{ $imageAlt ?: $name }}" class="h-40 w-40 shrink-0 rounded-lg object-cover">
            <div class="flex-1 space-y-3">
                <div>
                    <flux:heading size="xl">{{ $name }}</flux:heading>
                    @isset($subtitle)
                        {{ $subtitle }}
                    @endisset
                    @if ($upp)
                        <div class="font-mono text-sm tracking-widest text-zinc-500 dark:text-zinc-400">{{ $upp }}</div>
                    @endif
                </div>
                @isset($identity)
                    {{ $identity }}
                @endisset
            </div>
        </div>
    </div>

    {{ $slot }}
</div>
