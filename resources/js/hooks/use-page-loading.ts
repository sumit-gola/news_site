import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

function destination(path: string) {
    if (path === '/') {
        return 'home';
    }

    if (/^\/news\/[^/]+$/.test(path)) {
        return 'article';
    }

    if (/^\/page\/[^/]+$/.test(path)) {
        return 'page';
    }

    if (/^\/author\/[^/]+$/.test(path)) {
        return 'author';
    }

    if (/^\/tag\/[^/]+$/.test(path)) {
        return 'tag';
    }

    if (/^\/category\/[^/]+$/.test(path) || path === '/news') {
        return 'listing';
    }

    if (path === '/search') {
        return 'search';
    }

    if (
        /^\/(about-us|contact-us|privacy-policy|terms-and-conditions)$/.test(
            path,
        )
    ) {
        return 'static';
    }

    return null;
}

export type Destination = NonNullable<ReturnType<typeof destination>>;

export function usePageLoading() {
    const [pending, setPending] = useState<Destination | null>(null);

    useEffect(() => {
        let active: object | null = null;
        let timer: number | undefined;

        function reset() {
            window.clearTimeout(timer);
            active = null;
            setPending(null);
        }

        const start = router.on('start', ({ detail: { visit } }) => {
            if (
                visit.method !== 'get' ||
                visit.async ||
                visit.prefetch ||
                visit.only.length ||
                visit.except.length ||
                visit.preserveState ||
                !visit.showProgress ||
                visit.url.origin !== location.origin
            ) {
                return;
            }

            reset();
            const next = destination(
                visit.url.pathname.replace(/\/$/, '') || '/',
            );

            if (next) {
                active = visit;
                timer = window.setTimeout(() => setPending(next), 200);
            }
        });

        const finish = router.on('finish', ({ detail: { visit } }) => {
            if (visit === active) {
                reset();
            }
        });

        window.addEventListener('popstate', reset);
        window.addEventListener('pageshow', reset);

        return () => {
            start();
            finish();
            window.clearTimeout(timer);
            window.removeEventListener('popstate', reset);
            window.removeEventListener('pageshow', reset);
        };
    }, []);

    return pending;
}
