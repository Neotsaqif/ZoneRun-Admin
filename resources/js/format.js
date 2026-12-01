export const num = (n) => new Intl.NumberFormat('en-US').format(Math.round(n ?? 0));
export const area = (m) => ((m ?? 0) >= 1e6 ? (m / 1e6).toFixed(2) + ' km²' : num(m) + ' m²');
export const km = (m) => ((m ?? 0) / 1000).toFixed(2) + ' km';

export const dur = (s) => {
    s = Math.round(s ?? 0);
    const h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), x = s % 60;
    const p = (v) => String(v).padStart(2, '0');
    return h ? `${h}:${p(m)}:${p(x)}` : `${m}:${p(x)}`;
};

export const pace = (spk) => {
    if (!spk) return '–';
    return `${Math.floor(spk / 60)}:${String(spk % 60).padStart(2, '0')} /km`;
};

export const when = (d) =>
    d ? new Date(d).toLocaleString('en-GB', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : '–';

export const label = (s) => (s ? s.replace(/_/g, ' ').replace(/^./, (c) => c.toUpperCase()) : '');
