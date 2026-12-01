<script setup>
import L from 'leaflet';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    polygons: { type: Array, default: () => [] }, // [{ id, geometry (GeoJSON Polygon), color, label }]
    route: { type: Array, default: () => [] },    // [[lat, lng], ...]
    height: { type: String, default: '420px' },
    selectedId: { default: null },
});
const emit = defineEmits(['select']);

const el = ref(null);
let map, layer, shapes = {};

const toLatLngs = (g) => g.coordinates[0].map(([lng, lat]) => [lat, lng]);

function highlight() {
    Object.entries(shapes).forEach(([id, s]) => {
        const on = String(id) === String(props.selectedId);
        s.setStyle({ weight: on ? 4 : 2, fillOpacity: on ? 0.6 : 0.35 });
        if (on) s.bringToFront();
    });
}

function draw() {
    layer.clearLayers();
    shapes = {};
    const bounds = [];

    props.polygons.forEach((p) => {
        const ll = toLatLngs(p.geometry);
        const poly = L.polygon(ll, { color: p.color, weight: 2, fillColor: p.color, fillOpacity: 0.35 }).addTo(layer);
        if (p.label) poly.bindTooltip(p.label, { sticky: true });
        poly.on('click', () => emit('select', p.id));
        shapes[p.id] = poly;
        bounds.push(...ll);
    });

    if (props.route.length > 1) {
        L.polyline(props.route, { color: '#12332A', weight: 3, dashArray: '6 6' }).addTo(layer);
        L.circleMarker(props.route[0], { radius: 6, color: '#12332A', fillColor: '#C5F04A', fillOpacity: 1 }).addTo(layer);
        bounds.push(...props.route);
    }

    if (bounds.length) map.fitBounds(bounds, { padding: [24, 24], maxZoom: 17 });
    highlight();
}

onMounted(() => {
    map = L.map(el.value, { zoomControl: true }).setView([-7.4244, 109.2302], 13);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);
    layer = L.layerGroup().addTo(map);
    draw();
    setTimeout(() => map.invalidateSize(), 50);
});

onBeforeUnmount(() => map && map.remove());

watch(() => [props.polygons, props.route], draw);
watch(() => props.selectedId, (id) => {
    highlight();
    if (id != null && shapes[id]) map.fitBounds(shapes[id].getBounds(), { padding: [60, 60], maxZoom: 17 });
});
</script>

<template>
    <div ref="el" class="zr-map" :style="{ height }"></div>
</template>
