import { Head, usePage } from '@inertiajs/react';
import { useEffect } from 'react';

type Metadata = {
    title: string;
    url: string;
    lang: string;
    schema: object;
    meta: Record<string, string>;
    og: Record<string, string>;
};

// Blade supplies the initial head even if the SSR worker is offline.
export default function SeoHead() {
    const { seo } = usePage<{ seo: Metadata }>().props;

    useEffect(() => {
        const original = document.documentElement.lang;
        document.documentElement.lang = seo.lang;
        const script =
            document.getElementById('news-schema') ??
            document.createElement('script');
        script.id = 'news-schema';
        script.setAttribute('type', 'application/ld+json');
        script.textContent = JSON.stringify(seo.schema).replaceAll(
            '<',
            '\\u003c',
        );

        if (!script.isConnected) {
            document.head.append(script);
        }

        return () => {
            script.remove();
            document.documentElement.lang = original;
        };
    }, [seo]);

    if (typeof document === 'undefined') {
        return null;
    }

    return (
        <Head title={seo.title}>
            <link rel="canonical" href={seo.url} />
            {Object.entries(seo.meta).map(([name, content]) => (
                <meta key={name} name={name} content={content} />
            ))}
            {Object.entries(seo.og).map(([property, content]) => (
                <meta key={property} property={property} content={content} />
            ))}
        </Head>
    );
}
