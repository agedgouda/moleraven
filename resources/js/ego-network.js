import { loadD3, initGraph } from './graph.js';

function initEgoNetwork(config) {
    const { colors, id } = config;

    const el = document.getElementById(id);
    if (!el) { return; }

    let nodes, links;
    if (config.mode === 'graph') {
        nodes = config.nodes;
        links = config.links;
    } else {
        const { center, conns, centerless } = config;
        nodes = centerless ? conns.map(d => ({ ...d })) : [center, ...conns];
        links = centerless ? [] : conns.map(c => ({ source: 'center', target: c.id }));
    }

    initGraph(el, {
        colors,
        nodes,
        links,
        options: { clampBounds: true, fullViewport: false, sliderId: id + '-slider' },
    });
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
