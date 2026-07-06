@props(['center', 'connections', 'title' => null, 'centerless' => false])

@if (count($connections) > 0)
@php
    $colors = config('campaign.entity_colors');
    $networkId = 'ego-' . uniqid();
    $centerNode = ['id' => 'center', 'name' => $center['name'], 'label' => $center['type'], 'isCenter' => true, 'route' => $center['route'] ?? null, 'relation' => null, 'imageUrl' => $center['imageUrl'] ?? null];
    $connNodes = collect($connections)->map(fn($c, $i) => array_merge($c, ['id' => 'conn-' . $i, 'isCenter' => false]))->values()->all();
@endphp

<div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700" x-ignore>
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

<script>
(function () {
    const COLORS = @js($colors);
    const CENTER = @js($centerNode);
    const CONNS = @js($connNodes);
    const ID = @js($networkId);
    const CENTERLESS = @js($centerless);

    const MIN_SCALE = 0.2;
    const MAX_SCALE = 3;

    function loadD3(callback) {
        if (typeof d3 !== 'undefined') { callback(); return; }
        const existing = document.querySelector('script[src*="d3@7"]');
        if (existing) { existing.addEventListener('load', callback); return; }
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/d3@7/dist/d3.min.js';
        s.onload = callback;
        document.head.appendChild(s);
    }

    function colorFor(label) { return COLORS[label] ?? '#a1a1aa'; }
    function trunc(s, n) { return s.length > n ? s.slice(0, n - 1) + '…' : s; }

    function init() {
        const el = document.getElementById(ID);
        if (!el) return;

        d3.select(el).selectAll('*').remove();

        const W = el.clientWidth, H = el.clientHeight;
        const isDark = document.documentElement.classList.contains('dark');
        const textColor = isDark ? '#e4e4e7' : '#18181b';
        const subColor = isDark ? '#a1a1aa' : '#71717a';

        const nodes = CENTERLESS ? CONNS.map(d => ({ ...d })) : [CENTER, ...CONNS];
        const links = CENTERLESS ? [] : CONNS.map(c => ({ source: 'center', target: c.id }));

        const svg = d3.select(el).attr('viewBox', `0 0 ${W} ${H}`);
        const slider = document.getElementById(ID + '-slider');

        const zoom = d3.zoom()
            .scaleExtent([MIN_SCALE, MAX_SCALE])
            .on('zoom', e => {
                root.attr('transform', e.transform);
                if (slider) slider.value = e.transform.k;
            });

        svg.call(zoom);

        if (slider) {
            slider.addEventListener('input', () => {
                svg.call(zoom.scaleTo, parseFloat(slider.value));
            });
        }

        // Clip paths for circular images
        const defs = svg.append('defs');
        nodes.forEach(d => {
            defs.append('clipPath')
                .attr('id', `${ID}-clip-${d.id}`)
                .append('circle')
                .attr('r', d.isCenter ? 50 : 40);
        });

        const root = svg.append('g');

        const linkSel = links.length > 0
            ? root.append('g')
                .selectAll('line')
                .data(links)
                .join('line')
                .attr('stroke', '#a1a1aa')
                .attr('stroke-width', 2)
                .attr('opacity', 0.4)
            : null;

        const nodeSel = root.append('g')
            .selectAll('g')
            .data(nodes)
            .join('g');

        // Circle (color fill, or color ring behind image)
        nodeSel.append('circle')
            .attr('r', d => d.isCenter ? 50 : 40)
            .attr('fill', d => colorFor(d.label));

        // Image (clipped to circle), only when imageUrl is present
        nodeSel.filter(d => !!d.imageUrl)
            .append('image')
            .attr('href', d => d.imageUrl)
            .attr('x', d => d.isCenter ? -50 : -40)
            .attr('y', d => d.isCenter ? -50 : -40)
            .attr('width', d => d.isCenter ? 100 : 80)
            .attr('height', d => d.isCenter ? 100 : 80)
            .attr('preserveAspectRatio', 'xMidYMid slice')
            .attr('clip-path', d => 'url(#' + ID + '-clip-' + d.id + ')');

        // Name below circle
        nodeSel.append('text')
            .attr('text-anchor', 'middle')
            .attr('fill', textColor)
            .attr('font-size', d => d.isCenter ? 13 : 11)
            .attr('font-weight', '600')
            .attr('y', d => (d.isCenter ? 50 : 40) + 18)
            .text(d => trunc(d.name, 16));

        // Type label below name
        nodeSel.append('text')
            .attr('text-anchor', 'middle')
            .attr('fill', subColor)
            .attr('font-size', 9.5)
            .attr('y', d => (d.isCenter ? 50 : 40) + 31)
            .text(d => d.displayLabel || d.label);

        nodeSel.append('title')
            .text(d => d.isCenter ? d.name : d.name + ' · ' + d.relation);

        // Zone ring (for planet nodes in amber/red zones)
        nodeSel.filter(d => !!d.ringColor)
            .append('circle')
            .attr('r', d => (d.isCenter ? 50 : 40) + 3)
            .attr('fill', 'none')
            .attr('stroke', d => d.ringColor)
            .attr('stroke-width', 4);

        let dragging = false;

        nodeSel
            .filter(d => !!d.route)
            .style('cursor', 'pointer')
            .on('click', (event, d) => { if (!dragging) window.location = d.route; });

        const sim = d3.forceSimulation(nodes)
            .force('link', links.length > 0 ? d3.forceLink(links).id(d => d.id).distance(180) : null)
            .force('charge', d3.forceManyBody().strength(CENTERLESS ? -300 : -500))
            .force('center', d3.forceCenter(W / 2, H / 2))
            .force('collide', d3.forceCollide(d => (d.isCenter ? 50 : 40) + 38));

        sim.on('tick', () => {
            nodes.forEach(d => {
                const r = d.isCenter ? 50 : 40;
                d.x = Math.max(r, Math.min(W - r, d.x));
                d.y = Math.max(r, Math.min(H - r - 35, d.y));
            });
            if (linkSel) {
                linkSel
                    .attr('x1', d => d.source.x).attr('y1', d => d.source.y)
                    .attr('x2', d => d.target.x).attr('y2', d => d.target.y);
            }
            nodeSel.attr('transform', d => 'translate(' + d.x + ',' + d.y + ')');
        });

        nodeSel.call(d3.drag()
            .on('start', (event, d) => {
                dragging = false;
                if (!event.active) sim.alphaTarget(0.3).restart();
                d.fx = d.x; d.fy = d.y;
            })
            .on('drag', (event, d) => {
                dragging = true;
                d.fx = event.x; d.fy = event.y;
            })
            .on('end', (event, d) => {
                if (!event.active) sim.alphaTarget(0);
                d.fx = null; d.fy = null;
            }));
    }

    function tryInit() {
        loadD3(() => requestAnimationFrame(init));
    }

    document.addEventListener('livewire:navigated', function handler() {
        if (document.getElementById(ID)) {
            tryInit();
        } else {
            document.removeEventListener('livewire:navigated', handler);
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', tryInit);
    } else {
        tryInit();
    }
})();
</script>
@endif
