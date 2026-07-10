export function loadD3(callback) {
    if (typeof d3 !== 'undefined') { callback(); return; }
    const existing = document.querySelector('script[src*="d3@7"]');
    if (existing) { existing.addEventListener('load', callback); return; }
    const s = document.createElement('script');
    s.src = 'https://cdn.jsdelivr.net/npm/d3@7/dist/d3.min.js';
    s.onload = callback;
    document.head.appendChild(s);
}

export function trunc(s, n) { return s.length > n ? s.slice(0, n - 1) + '…' : s; }

/**
 * Renders a D3 force-directed graph into an SVG element.
 *
 * nodes: [{ id, name, label, relation, imageUrl, ringColor, isCenter, route }]
 * links: [{ source, target }]
 * options.clampBounds  — clamp nodes within SVG bounds on each tick
 * options.fullViewport — use window dimensions and start centered (for the full map)
 * options.sliderId     — ID of the zoom range input
 */
export function initGraph(el, { colors, nodes, links, options = {} }) {
    const { clampBounds = false, fullViewport = false, sliderId = null } = options;

    d3.select(el).selectAll('*').remove();

    let W, H;
    if (fullViewport) {
        const headerH = document.querySelector('header')?.offsetHeight ?? 0;
        W = window.innerWidth;
        H = window.innerHeight - headerH;
        el.setAttribute('width', W);
        el.setAttribute('height', H);
    } else {
        W = el.clientWidth;
        H = el.clientHeight;
    }

    const isDark = document.documentElement.classList.contains('dark');
    const textColor = isDark ? '#e4e4e7' : '#18181b';
    const subColor = isDark ? '#a1a1aa' : '#71717a';

    const r = d => d.isCenter ? 50 : 40;
    const colorFor = label => colors[label] ?? '#a1a1aa';

    const svg = d3.select(el);
    if (!fullViewport) { svg.attr('viewBox', `0 0 ${W} ${H}`); }

    const slider = sliderId ? document.getElementById(sliderId) : null;

    const defs = svg.append('defs');
    nodes.forEach(d => {
        defs.append('clipPath')
            .attr('id', el.id + '-clip-' + d.id)
            .append('circle').attr('r', r(d));
    });

    const root = svg.append('g');

    const zoom = d3.zoom()
        .scaleExtent([0.1, 4])
        .on('zoom', e => {
            root.attr('transform', e.transform);
            if (slider) { slider.value = e.transform.k; }
        });

    svg.call(zoom);
    if (fullViewport) { svg.call(zoom.transform, d3.zoomIdentity.translate(W / 2, H / 2)); }

    if (slider) {
        slider.min = 0.1; slider.max = 4; slider.step = 0.01; slider.value = 1;
        slider.addEventListener('input', () => svg.call(zoom.scaleTo, parseFloat(slider.value)));
    }

    const linkSel = links.length > 0
        ? root.append('g').selectAll('line').data(links).join('line')
            .attr('stroke', '#a1a1aa').attr('stroke-width', 2).attr('opacity', 0.4)
        : null;

    const nodeSel = root.append('g').selectAll('g').data(nodes).join('g');

    nodeSel.append('circle').attr('r', r).attr('fill', d => colorFor(d.label));

    nodeSel.filter(d => !!d.imageUrl)
        .append('image')
        .attr('href', d => d.imageUrl)
        .attr('x', d => -r(d)).attr('y', d => -r(d))
        .attr('width', d => r(d) * 2).attr('height', d => r(d) * 2)
        .attr('preserveAspectRatio', 'xMidYMid slice')
        .attr('clip-path', d => 'url(#' + el.id + '-clip-' + d.id + ')');

    nodeSel.append('text')
        .attr('text-anchor', 'middle').attr('fill', textColor)
        .attr('font-size', d => d.isCenter ? 13 : 11).attr('font-weight', '600')
        .attr('y', d => r(d) + 18)
        .text(d => trunc(d.name, 16));

    nodeSel.filter(d => !!d.relation)
        .append('text')
        .attr('text-anchor', 'middle').attr('fill', subColor)
        .attr('font-size', 9.5).attr('y', d => r(d) + 31)
        .text(d => d.relation);

    nodeSel.append('title').text(d => d.name);

    nodeSel.filter(d => !!d.ringColor)
        .append('circle')
        .attr('r', d => r(d) + 3).attr('fill', 'none')
        .attr('stroke', d => d.ringColor).attr('stroke-width', 4);

    let dragging = false;
    nodeSel.filter(d => !!d.route)
        .style('cursor', 'pointer')
        .on('click', (event, d) => { if (!dragging) { window.location = d.route; } });

    const sim = d3.forceSimulation(nodes)
        .force('link', links.length > 0 ? d3.forceLink(links).id(d => d.id).distance(180) : null)
        .force('charge', d3.forceManyBody().strength(-500))
        .force('center', d3.forceCenter(fullViewport ? 0 : W / 2, fullViewport ? 0 : H / 2))
        .force('collide', d3.forceCollide(d => r(d) + 38))
        .force('x', fullViewport ? d3.forceX(0).strength(0.05) : null)
        .force('y', fullViewport ? d3.forceY(0).strength(0.05) : null);

    sim.on('tick', () => {
        if (clampBounds) {
            nodes.forEach(d => {
                const rd = r(d);
                d.x = Math.max(rd, Math.min(W - rd, d.x));
                d.y = Math.max(rd, Math.min(H - rd - 35, d.y));
            });
        }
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
            if (!event.active) { sim.alphaTarget(0.3).restart(); }
            d.fx = d.x; d.fy = d.y;
        })
        .on('drag', (event, d) => {
            dragging = true;
            d.fx = event.x; d.fy = event.y;
        })
        .on('end', (event, d) => {
            if (!event.active) { sim.alphaTarget(0); }
            d.fx = null; d.fy = null;
        }));

    return { nodeSel, linkSel };
}
