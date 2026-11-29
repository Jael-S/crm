import '../css/app.css';
import { createInertiaApp, router } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { asset, getAppBasePath, toUrl } from './utils/asset';

if (typeof window !== 'undefined') {
    window.asset = asset;
    window.toUrl = toUrl;
}

// Interceptor global para que Inertia respete el subdirectorio (/inf513/grupo05sc/proyecto2)
if (typeof window !== 'undefined') {
    const basePath = getAppBasePath();
    if (basePath) {
        const originalVisit = router.visit.bind(router);

        const prefixSubdirectory = (url) => {
            if (!url) return url;
            if (typeof url === 'string') {
                if (url.startsWith('http://') || url.startsWith('https://')) {
                    try {
                        const parsed = new URL(url);
                        if (parsed.origin === window.location.origin && !parsed.pathname.startsWith(basePath)) {
                            parsed.pathname = basePath + (parsed.pathname.startsWith('/') ? parsed.pathname : '/' + parsed.pathname);
                            return parsed.toString();
                        }
                    } catch (e) {}
                    return url;
                }
                if (url.startsWith(basePath)) return url;
                const clean = url.startsWith('/') ? url : '/' + url;
                return basePath + clean;
            } else if (url && typeof url === 'object' && url.href) {
                try {
                    const parsed = new URL(url.href);
                    if (parsed.origin === window.location.origin && !parsed.pathname.startsWith(basePath)) {
                        parsed.pathname = basePath + (parsed.pathname.startsWith('/') ? parsed.pathname : '/' + parsed.pathname);
                        return parsed;
                    }
                } catch (e) {}
            }
            return url;
        };

        router.visit = function (href, options = {}) {
            return originalVisit(prefixSubdirectory(href), options);
        };

        router.on('before', (event) => {
            const visit = event?.detail?.visit;
            if (visit && visit.url) {
                const u = typeof visit.url === 'string' ? new URL(visit.url, window.location.origin) : visit.url;
                if (!u.pathname.startsWith(basePath)) {
                    u.pathname = basePath + (u.pathname.startsWith('/') ? u.pathname : '/' + u.pathname);
                    visit.url = u;
                }
            }
        });

        // Interceptar peticiones nativas fetch() para que respeten el subdirectorio de Tecnoweb
        const originalFetch = window.fetch;
        window.fetch = async function (input, init) {
            let originalUrl = typeof input === 'string' ? input : (input && input.url ? input.url : '');
            if (typeof input === 'string') {
                input = prefixSubdirectory(input);
            } else if (input && typeof input === 'object' && input.url) {
                try {
                    const newUrl = prefixSubdirectory(input.url);
                    input = new Request(newUrl, input);
                } catch (e) {}
            }
            try {
                const res = await originalFetch.call(this, input, init);
                if (!res.ok && res.status >= 400 && originalUrl && !originalUrl.includes('/api/telemetria')) {
                    try {
                        const reportUrl = toUrl('/api/telemetria/cliente');
                        const payload = JSON.stringify({
                            tipo: 'PETICION_FETCH_FALLIDA_' + res.status,
                            url: originalUrl,
                            mensaje: `Petición HTTP ${res.status} ${res.statusText || 'Error'}`,
                            vista: window.location.pathname,
                        });
                        if (navigator.sendBeacon) {
                            navigator.sendBeacon(reportUrl, new Blob([payload], { type: 'application/json' }));
                        }
                    } catch (err) {}
                }
                return res;
            } catch (err) {
                throw err;
            }
        };
    }

    // Capturar imágenes o scripts que no cargan (404) y notificarlos al log de Laravel
    window.addEventListener('error', (event) => {
        const target = event.target;
        if (target && (target.tagName === 'IMG' || target.tagName === 'SCRIPT' || target.tagName === 'LINK')) {
            const resourceUrl = target.src || target.href;
            if (resourceUrl && !resourceUrl.includes('/api/telemetria')) {
                const reportUrl = toUrl('/api/telemetria/cliente');
                try {
                    const payload = JSON.stringify({
                        tipo: target.tagName === 'IMG' ? 'IMAGEN_NO_CARGADA_404' : 'RECURSO_NO_CARGADO_404',
                        url: resourceUrl,
                        mensaje: `Elemento <${target.tagName.toLowerCase()}> fallo al cargar (HTTP 404 o desconectado)`,
                        vista: window.location.pathname,
                    });
                    if (navigator.sendBeacon) {
                        navigator.sendBeacon(reportUrl, new Blob([payload], { type: 'application/json' }));
                    }
                } catch (e) {}
            }
        }
    }, true);
}

const appName = import.meta.env.VITE_APP_NAME || 'CRM EDUCATIVO';

createInertiaApp({
    title: (title) => (title && title !== appName ? `${title} - ${appName}` : appName),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.jsx', { eager: true });
        const page = pages[`./Pages/${name}.jsx`];
        if (!page) {
            throw new Error(`Inertia page not found: ./Pages/${name}.jsx`);
        }
        return page;
    },
    setup({ el, App, props }) {
        const root = createRoot(el);
        root.render(<App {...props} />);
    },
    progress: {
        color: '#da3038',
    },
});
