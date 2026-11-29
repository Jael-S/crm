/**
 * Generador de URLs de assets estáticos compatible con subdirectorios de despliegue
 * (ejemplo: /inf513/grupo05sc/proyecto2/ en Tecnoweb).
 */

export function getAppBasePath() {
    if (typeof window === 'undefined') return '';
    if (window.__APP_PATH__) return window.__APP_PATH__.replace(/\/$/, '');
    const pathname = window.location.pathname;
    const match = pathname.match(/^(\/[^\/]+\/[^\/]+\/proyecto2)/);
    if (match) return match[1];
    return '';
}

export function asset(path = '') {
    if (!path) return '';
    if (path.startsWith('http://') || path.startsWith('https://')) return path;

    let base = typeof window !== 'undefined' ? window.__ASSET_BASE__ : '';
    if (!base && typeof window !== 'undefined') {
        const basePath = getAppBasePath();
        base = basePath ? `${window.location.origin}${basePath}/` : '/';
    }

    const cleanPath = path.startsWith('/') ? path.slice(1) : path;
    const cleanBase = (base || '/').endsWith('/') ? (base || '/') : `${base}/`;
    return `${cleanBase}${cleanPath}`;
}

export function toUrl(path = '') {
    if (!path) return '';
    if (path.startsWith('http://') || path.startsWith('https://')) return path;
    const basePath = getAppBasePath();
    const cleanPath = path.startsWith('/') ? path : '/' + path;
    return `${basePath}${cleanPath}`;
}
