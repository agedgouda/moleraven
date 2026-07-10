import { loadD3, initGraph } from './graph.js';

function initConnectionMap(config) {
    const { colors, nodes, links } = config;

    const el = document.getElementById('connection-map');
    if (!el) { return; }

    const { nodeSel, linkSel } = initGraph(el, {
        colors,
        nodes,
        links,
        options: { clampBounds: false, fullViewport: true, sliderId: 'map-zoom-slider' },
    });

    const hidden = new Set();

    function updateVisibility() {
        nodeSel.style('display', d => hidden.has(d.label) ? 'none' : null);
        if (linkSel) {
            linkSel.style('display', d => (hidden.has(d.source.label) || hidden.has(d.target.label)) ? 'none' : null);
        }
    }

    const headerH = document.querySelector('header')?.offsetHeight ?? 0;
    const panel = document.getElementById('map-filters');
    if (panel) { panel.style.top = (headerH + 16) + 'px'; }
    const zoomPanel = document.getElementById('map-zoom');
    if (zoomPanel) { zoomPanel.style.top = (headerH + 16) + 'px'; }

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

document.addEventListener('livewire:navigated', () => {
    const el = document.getElementById('connection-map');
    if (!el) { return; }
    const config = JSON.parse(el.dataset.connectionMap);
    loadD3(() => initConnectionMap(config));
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        const el = document.getElementById('connection-map');
        if (el) {
            const config = JSON.parse(el.dataset.connectionMap);
            loadD3(() => initConnectionMap(config));
        }
    });
} else {
    const el = document.getElementById('connection-map');
    if (el) {
        const config = JSON.parse(el.dataset.connectionMap);
        loadD3(() => initConnectionMap(config));
    }
}
