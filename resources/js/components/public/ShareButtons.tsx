import { Check, Ellipsis, Link2, Mail, Send, Share2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

const button =
    'inline-flex size-9 shrink-0 items-center justify-center rounded-full transition hover:opacity-80 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-500';
const neutral =
    button + ' bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-200';

export default function ShareButtons({
    title,
    url,
    whatsappUrl = url,
}: {
    title: string;
    url: string;
    whatsappUrl?: string;
}) {
    const [feedback, setFeedback] = useState<
        'copied' | 'manual' | 'failed' | null
    >(null);
    const [nativeShare, setNativeShare] = useState(false);

    useEffect(() => {
        setNativeShare(typeof navigator.share === 'function');
        setFeedback(null);
    }, [url]);

    useEffect(() => {
        if (feedback !== 'copied') return;
        const timer = window.setTimeout(() => setFeedback(null), 2000);
        return () => window.clearTimeout(timer);
    }, [feedback]);

    const link = encodeURIComponent(url);
    const headline = encodeURIComponent(title);
    const message = headline + '%0A' + link;
    const primary = [
        {
            name: 'WhatsApp',
            href: 'https://wa.me/?text=' + headline + '%0A' + encodeURIComponent(whatsappUrl),
            color: 'bg-[#128c50]',
            icon: (
                <svg className="size-5" viewBox="0 0 24 24" fill="none">
                    <path
                        d="M4 17a9.6 9.6 0 1 1 3.4 3.4L2 22z"
                        stroke="currentColor"
                        strokeWidth="1.8"
                        strokeLinejoin="round"
                    />
                    <path
                        d="M8 6.7q.8-.4 1.3.5l1.1 2.5q.2.5-.9 1.6 1.1 2.2 3.8 3.3l1.3-1.5 2.9 1.4q.6.3.1 1.6-1 2.1-3.8 1.2-4.5-1.6-6.6-5.8Q5.6 8.6 8 6.7"
                        fill="currentColor"
                    />
                </svg>
            ),
        },
        {
            name: 'Facebook',
            href: 'https://www.facebook.com/sharer/sharer.php?u=' + link,
            color: 'bg-[#1877f2]',
            icon: (
                <svg className="size-5 fill-current" viewBox="0 0 24 24">
                    <path d="M22 12a10 10 0 1 0-11.563 9.875v-6.988H7.9V12h2.537V9.797c0-2.506 1.493-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.887h-2.33V21.875A10.005 10.005 0 0 0 22 12z" />
                </svg>
            ),
        },
        {
            name: 'X',
            href:
                'https://twitter.com/intent/tweet?text=' +
                headline +
                '&url=' +
                link,
            color: 'bg-black dark:ring-1 dark:ring-gray-600',
            icon: (
                <svg className="size-4 fill-current" viewBox="0 0 24 24">
                    <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-4.714-6.231-5.401 6.231H2.744l7.737-8.835L1.254 2.25H8.08l4.253 5.622 5.912-5.622Zm-1.161 17.52h1.833L7.084 4.126H5.117z" />
                </svg>
            ),
        },
        {
            name: 'Telegram',
            href: 'https://t.me/share/url?url=' + link + '&text=' + headline,
            color: 'bg-[#0088cc]',
            icon: <Send className="size-4" />,
        },
    ];
    const more = [
        {
            name: 'LinkedIn',
            href: 'https://www.linkedin.com/sharing/share-offsite/?url=' + link,
        },
        {
            name: 'Reddit',
            href:
                'https://www.reddit.com/submit?url=' +
                link +
                '&title=' +
                headline,
        },
        {
            name: 'Bluesky',
            href: 'https://bsky.app/intent/compose?text=' + message,
        },
    ];

    async function copyLink() {
        try {
            await navigator.clipboard.writeText(url);
            setFeedback('copied');
        } catch {
            setFeedback('manual');
        }
    }

    async function shareOnDevice() {
        try {
            await navigator.share({ title, url });
        } catch (error) {
            if (error instanceof Error && error.name === 'AbortError') return;
            setFeedback('failed');
        }
    }

    return (
        <div
            role="group"
            aria-label="Share"
            className="flex flex-wrap items-center gap-2"
        >
            <span className="hidden items-center gap-1.5 text-sm font-medium text-gray-600 sm:flex dark:text-gray-400">
                <Share2 className="size-4" /> Share
            </span>
            {primary.map(({ name, href, color, icon }) => (
                <a
                    key={name}
                    href={href}
                    target="_blank"
                    rel="noopener noreferrer"
                    title={'Share on ' + name}
                    aria-label={'Share on ' + name}
                    className={button + ' text-white' + color}
                >
                    {icon}
                </a>
            ))}
            <button
                type="button"
                onClick={copyLink}
                className={neutral}
                title="Copy link"
                aria-label="Copy link"
            >
                {feedback === 'copied' ? (
                    <Check className="size-4 text-green-600" />
                ) : (
                    <Link2 className="size-4" />
                )}
            </button>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <button
                        type="button"
                        className={neutral}
                        title="More sharing options"
                        aria-label="More sharing options"
                    >
                        <Ellipsis className="size-5" />
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="min-w-44">
                    {more.map(({ name, href }) => (
                        <DropdownMenuItem key={name} asChild>
                            <a
                                href={href}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                {name}
                            </a>
                        </DropdownMenuItem>
                    ))}
                    <DropdownMenuItem asChild>
                        <a
                            href={
                                'mailto:?subject=' + headline + '&body=' + link
                            }
                        >
                            <Mail /> Email
                        </a>
                    </DropdownMenuItem>
                    {nativeShare && (
                        <DropdownMenuItem onSelect={shareOnDevice}>
                            <Share2 /> Share via device
                        </DropdownMenuItem>
                    )}
                </DropdownMenuContent>
            </DropdownMenu>
            <span
                role="status"
                className="text-xs text-gray-600 empty:hidden dark:text-gray-300"
            >
                {feedback === 'copied' && 'Link copied'}
                {feedback === 'manual' && 'Select and copy this link'}
                {feedback === 'failed' &&
                    'Unable to share. Try copying the link.'}
            </span>
            {feedback === 'manual' && (
                <input
                    aria-label="Link to copy"
                    readOnly
                    value={url}
                    onFocus={(event) => event.currentTarget.select()}
                    className="w-full rounded border bg-transparent p-2 text-sm"
                />
            )}
        </div>
    );
}
