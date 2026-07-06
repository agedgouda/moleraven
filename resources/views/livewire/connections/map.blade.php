@php
    $graph = $this->graphData;
    $colors = config('campaign.entity_colors');
@endphp

@push('scripts')
<script>
(function () {
    const COLORS = @js($colors);
    const NODES = @js($graph['nodes']);
    const LINKS = @js($graph['links']);

    const MIN_SCALE = 0.1;
    const MAX_SCALE = 4;

    function loadD3(callback) {
        if (typeof d3 !== 'undefined') { callback(); return; }
        const existing = document.querySelector('script[src*="d3@7"]');
        if (existing) { existing.addEventListener('load', callback); return; }
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/d3@7/dist/d3.min.js';
        s.onload = callback;
        document.head.appendChild(s);
    }

    function colorFor(type) { return COLORS[type] ?? '#a1a1aa'; }
    function trunc(s, n) { return s.length > n ? s.slice(0, n - 1) + '…' : s; }

    function init() {
        const el = document.getElementById('connection-map');
        if (!el) return;

        d3.select(el).selectAll('*').remove();

        const headerEl = document.querySelector('header');
        const headerH = headerEl ? headerEl.offsetHeight : 0;
        const W = window.innerWidth;
        const H = window.innerHeight - headerH;

        el.setAttribute('width', W);
        el.setAttribute('height', H);

        const isDark = document.documentElement.classList.contains('dark');
        const textColor = isDark ? '#e4e4e7' : '#18181b';
        const subColor  = isDark ? '#a1a1aa' : '#71717a';
        const R = 36;

        const nodes = NODES.map(d => ({ ...d }));
        const links = LINKS.map(d => ({ ...d }));

        const svg = d3.select(el);

        const defs = svg.append('defs');
        nodes.forEach(d => {
            defs.append('clipPath')
                .attr('id', 'cm-clip-' + d.id)
                .append('circle').attr('r', R);
        });

        const root = svg.append('g');

        const slider = document.getElementById('map-zoom-slider');

        const zoom = d3.zoom()
            .scaleExtent([MIN_SCALE, MAX_SCALE])
            .on('zoom', e => {
                root.attr('transform', e.transform);
                if (slider) slider.value = e.transform.k;
            });

        svg.call(zoom).call(zoom.transform, d3.zoomIdentity.translate(W / 2, H / 2));

        if (slider) {
            slider.min = MIN_SCALE;
            slider.max = MAX_SCALE;
            slider.step = 0.01;
            slider.value = 1;
            slider.addEventListener('input', () => {
                svg.call(zoom.scaleTo, parseFloat(slider.value));
            });
        }

        const linkSel = root.append('g')
            .selectAll('line').data(links).join('line')
            .attr('stroke', '#71717a').attr('stroke-width', 1.5).attr('opacity', 0.7);

        const nodeSel = root.append('g')
            .selectAll('g').data(nodes).join('g')
            .style('cursor', 'pointer');

        nodeSel.append('circle').attr('r', R).attr('fill', d => colorFor(d.type));

        nodeSel.filter(d => !!d.imageUrl)
            .append('image')
            .attr('href', d => d.imageUrl)
            .attr('x', -R).attr('y', -R)
            .attr('width', R * 2).attr('height', R * 2)
            .attr('preserveAspectRatio', 'xMidYMid slice')
            .attr('clip-path', d => 'url(#cm-clip-' + d.id + ')');

        nodeSel.append('text')
            .attr('text-anchor', 'middle').attr('fill', textColor)
            .attr('font-size', 11).attr('font-weight', '600')
            .attr('y', R + 16).text(d => trunc(d.name, 18));

        nodeSel.append('text')
            .attr('text-anchor', 'middle').attr('fill', subColor)
            .attr('font-size', 9).attr('y', R + 28).text(d => d.type);

        nodeSel.append('title').text(d => d.name);

        let dragging = false;
        nodeSel.on('click', (event, d) => { if (!dragging) window.location = d.route; });

        const sim = d3.forceSimulation(nodes)
            .force('link', d3.forceLink(links).id(d => d.id).distance(160))
            .force('charge', d3.forceManyBody().strength(-600))
            .force('center', d3.forceCenter(0, 0))
            .force('collide', d3.forceCollide(R + 36))
            .force('x', d3.forceX(0).strength(0.05))
            .force('y', d3.forceY(0).strength(0.05));

        sim.on('tick', () => {
            linkSel
                .attr('x1', d => d.source.x).attr('y1', d => d.source.y)
                .attr('x2', d => d.target.x).attr('y2', d => d.target.y);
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

        // Filter panel
        const hidden = new Set();

        function updateVisibility() {
            nodeSel.style('display', d => hidden.has(d.type) ? 'none' : null);
            linkSel.style('display', d => {
                return (hidden.has(d.source.type) || hidden.has(d.target.type)) ? 'none' : null;
            });
        }

        const panel = document.getElementById('map-filters');
        if (panel) panel.style.top = (headerH + 16) + 'px';

        const zoomPanel = document.getElementById('map-zoom');
        if (zoomPanel) zoomPanel.style.top = (headerH + 16) + 'px';

        document.querySelectorAll('[data-filter-type]').forEach(btn => {
            btn.addEventListener('click', () => {
                const type = btn.dataset.filterType;
                if (hidden.has(type)) {
                    hidden.delete(type);
                    btn.classList.remove('opacity-40', 'line-through');
                } else {
                    hidden.add(type);
                    btn.classList.add('opacity-40', 'line-through');
                }
                updateVisibility();
            });
        });
    }

    if (!window.__mapListenerAdded) {
        window.__mapListenerAdded = true;
        document.addEventListener('livewire:navigated', () => {
            if (document.getElementById('connection-map')) loadD3(init);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => loadD3(init));
    } else {
        loadD3(init);
    }
})();
</script>
@endpush

<div style="position: relative;">
    <svg id="connection-map" class="block cursor-grab active:cursor-grabbing"></svg>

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
