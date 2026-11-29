/**
 * Generador de URLs de assets estáticos compatible con subdirectorios de despliegue
 * (ejemplo: /inf513/grupo05sc/proyecto2/ en Tecnoweb).
 */
export function asset(path = '') {
    if (!path) return '';
    if (path.startsWith('http://') || path.startsWith('https://')) return path;

    let base = typeof window !== 'undefined' ? window.__ASSET_BASE__ : '';
    if (!base && typeof window !== 'undefined') {
        const pathname = window.location.pathname;
        const match = pathname.match(/^(\/[^\/]+\/[^\/]+\/[^\/]+)/);
        if (match && pathname.includes('/proyecto2')) {
            base = `${window.location.origin}${match[1]}/`;
        } else {
            base = '/';
        }
    }

    const cleanPath = path.startsWith('/') ? path.slice(1) : path;
    const cleanBase = (base || '/').endsWith('/') ? (base || '/') : `${base}/`;
    return `${cleanBase}${cleanPath}`;
}
