import type { ComponentProps } from 'react';

export type Variants = {
    base?: string;
    width: number;
    height: number;
    formats: Partial<Record<'avif' | 'webp', number[]>>;
};

export default function NewsImage({
    variants,
    alt,
    sizes = '(min-width: 1280px) 820px, (min-width: 1024px) 65vw, 100vw',
    ...props
}: ComponentProps<'img'> & { variants?: Variants | null }) {
    const image = (
        <img
            alt={alt}
            onError={(event) => {
                const image = event.currentTarget;

                if (image.dataset.fallback) {
                    return;
                }

                image.dataset.fallback = 'true';
                image.closest('picture')?.querySelectorAll('source').forEach((source) => source.removeAttribute('srcset'));
                image.src = '/logo5.webp';
            }}
            decoding="async"
            {...props}
            width={variants?.width}
            height={variants?.height}
        />
    );

    if (!variants?.base || (!variants.formats.webp && !variants.formats.avif)) {
        return image;
    }

    return (
        <picture className="contents">
            {(['avif', 'webp'] as const).map((format) => {
                const widths = variants.formats[format];

                return widths?.length ? (
                    <source
                        key={format}
                        type={'image/' + format}
                        sizes={sizes}
                        srcSet={widths
                            .map(
                                (width) =>
                                    variants.base +
                                    '/' +
                                    width +
                                    '.' +
                                    format +
                                    ' ' +
                                    width +
                                    'w',
                            )
                            .join(', ')}
                    />
                ) : null;
            })}
            {image}
        </picture>
    );
}
