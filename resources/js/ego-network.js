function loadD3(callback) {
    if (typeof d3 !== 'undefined') { callback(); return; }
    const existing = document.querySelector('script[src*="d3@7"]');
    if (existing) { existing.addEventListener('load', callback); return; }
    const s = document.createElement('script');
    s.src = 'https://cdn.jsdelivr.net/npm/d3@7/dist/d3.min.js';
    s.onload = callback;
    document.head.appendChild(s);
}

function trunc(s, n) { return s.length > n ? s.slice(0, n - 1) + '…' : s; }

function initEgoNetwork(config) {
    const { colors, center, conns, id, centerless } = config;

    const el = document.getElementById(id);
    if (!el) return;

    d3.select(el).selectAll('*').remove();

    const W = el.clientWidth, H = el.clientHeight;
    const isDark = document.documentElement.classList.contains('dark');
    const textColor = isDark ? '#e4e4e7' : '#18181b';
    const subColor = isDark ? '#a1a1aa' : '#71717a';

    function colorFor(label) { return colors[label] ?? '#a1a1aa'; }

    const nodes = centerless ? conns.map(d => ({ ...d })) : [center, ...conns];
    const links = centerless ? [] : conns.map(c => ({ source: 'center', target: c.id }));

    const svg = d3.select(el).attr('viewBox', `0 0 ${W} ${H}`);
    const slider = document.getElementById(id + '-slider');

    const zoom = d3.zoom()
        .scaleExtent([0.2, 3])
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

    const defs = svg.append('defs');
    nodes.forEach(d => {
        defs.append('clipPath')
            .attr('id', `${id}-clip-${d.id}`)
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

    nodeSel.append('circle')
        .attr('r', d => d.isCenter ? 50 : 40)
        .attr('fill', d => colorFor(d.label));

    nodeSel.filter(d => !!d.imageUrl)
        .append('image')
        .attr('href', d => d.imageUrl)
        .attr('x', d => d.isCenter ? -50 : -40)
        .attr('y', d => d.isCenter ? -50 : -40)
        .attr('width', d => d.isCenter ? 100 : 80)
        .attr('height', d => d.isCenter ? 100 : 80)
        .attr('preserveAspectRatio', 'xMidYMid slice')
        .attr('clip-path', d => 'url(#' + id + '-clip-' + d.id + ')');

    nodeSel.append('text')
        .attr('text-anchor', 'middle')
        .attr('fill', textColor)
        .attr('font-size', d => d.isCenter ? 13 : 11)
        .attr('font-weight', '600')
        .attr('y', d => (d.isCenter ? 50 : 40) + 18)
        .text(d => trunc(d.name, 16));

    nodeSel.append('text')
        .attr('text-anchor', 'middle')
        .attr('fill', subColor)
        .attr('font-size', 9.5)
        .attr('y', d => (d.isCenter ? 50 : 40) + 31)
        .text(d => d.displayLabel || d.label);

    nodeSel.append('title')
        .text(d => d.isCenter ? d.name : d.name + ' · ' + d.relation);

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
        .force('charge', d3.forceManyBody().strength(centerless ? -300 : -500))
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

function initAllEgoNetworks() {
    document.querySelectorAll('[data-ego-network]').forEach(el => {
        const config = JSON.parse(el.dataset.egoNetwork);
        loadD3(() => requestAnimationFrame(() => initEgoNetwork(config)));
    });
}

document.addEventListener('livewire:navigated', initAllEgoNetworks);

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAllEgoNetworks);
} else {
    initAllEgoNetworks();
}
