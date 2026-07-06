@php
    $graph = $this->graphData;
    $colors = config('campaign.entity_colors');
    $mapConfig = json_encode(['colors' => $colors, 'nodes' => $graph['nodes'], 'links' => $graph['links']]);
@endphp

<div style="position: relative;">
    <svg id="connection-map" class="block cursor-grab active:cursor-grabbing" data-connection-map="{{ $mapConfig }}"></svg>

    {{-- Filter panel (left) --}}
    <div id="map-filters" class="fixed left-4 z-50 space-y-0.5 rounded-xl border border-zinc-200 bg-white/90 p-2 shadow-sm backdrop-blur dark:border-zinc-700 dark:bg-zinc-900/90" style="top: 80px;">
        @foreach(collect($colors)->except(['Animal', 'Planet']) as $type => $color)
            <button
                data-filter-type="{{ $type }}"
                class="flex w-full items-center gap-2 rounded-lg px-3 py-1.5 text-sm text-zinc-700 transition-opacity hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800"
            >
                <span class="h-3 w-3 shrink-0 rounded-full" style="background: {{ $color }};"></span>
                <span>{{ $type }}</span>
            </button>
        @endforeach
    </div>

    {{-- Zoom slider (right) --}}
    <div id="map-zoom" class="fixed z-50 flex flex-col items-center gap-2 rounded-xl border border-zinc-200 bg-white/90 px-3 py-3 shadow-sm backdrop-blur dark:border-zinc-700 dark:bg-zinc-900/90" style="top: 80px; right: 1rem;">
        <span class="text-xs text-zinc-400 select-none">+</span>
        <input
            id="map-zoom-slider"
            type="range"
            min="0.1" max="4" step="0.01" value="1"
            class="h-36 cursor-pointer"
            style="writing-mode: vertical-lr; direction: rtl; accent-color: #b91c1c;"
        >
        <span class="text-xs text-zinc-400 select-none">−</span>
    </div>
</div>
