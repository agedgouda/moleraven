@props(['center' => null, 'connections' => [], 'title' => null, 'centerless' => false, 'graph' => null])

@php
    $hasContent = $graph ? count($graph['nodes']) > 0 : count($connections) > 0;
@endphp

@if ($hasContent)
@php
    $colors = config('campaign.entity_colors');
    $networkId = 'ego-' . uniqid();

    if ($graph) {
        $egoConfig = json_encode(['colors' => $colors, 'mode' => 'graph', 'nodes' => $graph['nodes'], 'links' => $graph['links'], 'id' => $networkId]);
    } elseif ($centerless) {
        $connNodes = collect($connections)->map(fn($c, $i) => array_merge($c, ['id' => 'conn-' . $i, 'isCenter' => false]))->values()->all();

        $egoConfig = json_encode(['colors' => $colors, 'conns' => $connNodes, 'id' => $networkId, 'centerless' => true]);
    } else {
        $connNodes = collect($connections)->map(fn($c, $i) => array_merge($c, ['id' => 'conn-' . $i, 'isCenter' => false]))->values()->all();

        // When the center is a non-PC entity, relation belongs under the center (from the PC's POV),
        // not under the PC satellite nodes.
        $centerRelation = null;
        if ($center['type'] !== 'PC') {
            $centerRelation = collect($connNodes)->where('label', 'PC')->pluck('relation')->unique()->filter()->implode(', ') ?: null;
            $connNodes = collect($connNodes)->map(fn($c) => $c['label'] === 'PC' ? array_merge($c, ['relation' => null]) : $c)->values()->all();
        }

        $centerNode = ['id' => 'center', 'name' => $center['name'], 'label' => $center['type'], 'isCenter' => true, 'route' => $center['route'] ?? null, 'relation' => $centerRelation, 'imageUrl' => $center['imageUrl'] ?? null];
        $egoConfig = json_encode(['colors' => $colors, 'center' => $centerNode, 'conns' => $connNodes, 'id' => $networkId, 'centerless' => false]);
    }
@endphp

<div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700" x-ignore data-ego-network="{{ $egoConfig }}">
    @if ($title)
        <div class="border-b border-zinc-200 bg-zinc-50 px-4 py-2 dark:border-zinc-700 dark:bg-zinc-900">
            <span class="font-mono text-xs font-semibold uppercase tracking-widest text-zinc-500">{{ $title }}</span>
        </div>
    @else
        <div class="px-6 pt-6 pb-2">
            <flux:heading size="lg">Connections</flux:heading>
        </div>
    @endif
    <div style="position: relative; height: 400px;">
        <svg id="{{ $networkId }}" class="h-full w-full"></svg>

        {{-- Zoom slider (right-center) --}}
        <div style="position: absolute; right: 0.5rem; top: 50%; transform: translateY(-50%); display: flex; flex-direction: column; align-items: center; gap: 4px;">
            <span style="font-size: 10px; color: #71717a; user-select: none;">+</span>
            <input
                id="{{ $networkId }}-slider"
                type="range"
                min="0.2" max="3" step="0.01" value="1"
                style="writing-mode: vertical-lr; direction: rtl; height: 80px; cursor: pointer; accent-color: #b91c1c;"
            >
            <span style="font-size: 10px; color: #71717a; user-select: none;">−</span>
        </div>
    </div>
</div>
@endif
