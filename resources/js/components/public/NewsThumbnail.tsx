import { useState, type ComponentPropsWithoutRef } from 'react';

type ThumbnailProps = Omit<ComponentPropsWithoutRef<'img'>, 'src'> & {
    src?: string | null;
};

export default function NewsThumbnail({ src, alt, ...props }: ThumbnailProps) {
    const [failed, setFailed] = useState<string>();
    const url = src?.trim();

    if (!url || url === failed) {
        return (
            <img
                {...props}
                src="/logo5.webp"
                alt=""
                style={{ objectFit: 'contain', backgroundColor: 'white', padding: '0.5rem' }}
            />
        );
    }

    return <img {...props} src={url} alt={alt} onError={() => setFailed(url)} />;
}
