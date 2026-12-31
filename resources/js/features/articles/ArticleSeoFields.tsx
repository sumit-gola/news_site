import { ChevronDown, Globe } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Separator } from '@/components/ui/separator';
import { Textarea } from '@/components/ui/textarea';
import type { ArticleFormData } from './article-form';

type Metadata = Pick<
    ArticleFormData,
    | 'meta_title'
    | 'meta_keywords'
    | 'meta_description'
    | 'og_image'
    | 'canonical_url'
    | 'image_alt'
    | 'noindex'
>;

interface Props {
    articleId?: number;
    data: Metadata & Pick<ArticleFormData, 'title' | 'slug'>;
    onChange: (field: keyof Metadata, value: string) => void;
}

export default function ArticleSeoFields({ data, onChange, articleId }: Props) {
    const [open, setOpen] = useState(false);
    const headline = data.meta_title.trim() || data.title;
    const link =
        data.canonical_url || 'https://tejyugnews.com/news/' + data.slug;

    const [duplicate, setDuplicate] = useState('');
    useEffect(() => {
        if (!open || !headline.trim()) {
            return;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(async () => {
            try {
                const response = await fetch('/articles/check-headline', {
                    method: 'POST',
                    signal: controller.signal,
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN':
                            document.querySelector<HTMLMetaElement>(
                                'meta[name="csrf-token"]',
                            )?.content ?? '',
                    },
                    body: JSON.stringify({ title: headline, id: articleId }),
                });

                if (response.ok) {
                    setDuplicate(
                        (await response.json()).duplicate ? headline : '',
                    );
                }
            } catch {
                // The optional check must never block saving a draft.
            }
        }, 800);

        return () => {
            controller.abort();
            window.clearTimeout(timer);
        };
    }, [articleId, headline, open]);

    return (
        <Card>
            <button
                type="button"
                onClick={() => setOpen((v) => !v)}
                className="flex w-full items-center justify-between px-4 py-3 text-left"
            >
                <div className="flex items-center gap-2">
                    <Globe className="size-3.5 text-muted-foreground" />
                    <span className="text-sm font-medium">
                        SEO &amp; Open Graph
                    </span>
                    {(data.meta_title || data.meta_description) && (
                        <Badge variant="outline" className="text-[10px]">
                            Filled
                        </Badge>
                    )}
                </div>
                <ChevronDown
                    className={`size-3.5 text-muted-foreground transition-transform ${open ? 'rotate-180' : ''}`}
                />
            </button>
            {open && (
                <>
                    <Separator />
                    <CardContent className="grid gap-2.5 pt-3 pb-4">
                        <div className="grid grid-cols-2 gap-2">
                            <div className="space-y-1">
                                <p className="text-[10px] font-medium text-muted-foreground">
                                    Meta Title{' '}
                                    <span className="font-normal">
                                        ({data.meta_title.length}/60)
                                    </span>
                                </p>
                                <Input
                                    value={data.meta_title}
                                    onChange={(e) =>
                                        onChange('meta_title', e.target.value)
                                    }
                                    placeholder="Defaults to title"
                                    className="h-7 text-xs"
                                />
                            </div>
                            <div className="space-y-1">
                                <p className="text-[10px] font-medium text-muted-foreground">
                                    Meta Keywords
                                </p>
                                <Input
                                    value={data.meta_keywords}
                                    onChange={(e) =>
                                        onChange(
                                            'meta_keywords',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="keyword1, keyword2"
                                    className="h-7 text-xs"
                                />
                            </div>
                        </div>
                        <div className="space-y-1">
                            <p className="text-[10px] font-medium text-muted-foreground">
                                Meta Description{' '}
                                <span className="font-normal">
                                    ({data.meta_description.length}/160)
                                </span>
                            </p>
                            <Textarea
                                value={data.meta_description}
                                onChange={(e) =>
                                    onChange('meta_description', e.target.value)
                                }
                                placeholder="Shown in Google search results…"
                                className="h-14 resize-none text-xs"
                                maxLength={160}
                            />
                        </div>
                        <div className="grid grid-cols-2 gap-2">
                            <div className="space-y-1">
                                <p className="text-[10px] font-medium text-muted-foreground">
                                    OG Image URL
                                </p>
                                <Input
                                    value={data.og_image}
                                    onChange={(e) =>
                                        onChange('og_image', e.target.value)
                                    }
                                    placeholder="https://…"
                                    className="h-7 text-xs"
                                />
                            </div>
                            <div className="space-y-1">
                                <p className="text-[10px] font-medium text-muted-foreground">
                                    Canonical URL
                                </p>
                                <Input
                                    value={data.canonical_url}
                                    onChange={(e) =>
                                        onChange(
                                            'canonical_url',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="https://…"
                                    className="h-7 text-xs"
                                />
                            </div>
                        </div>
                        <label className="text-xs">
                            Image alternative text
                            <Input
                                maxLength={255}
                                value={data.image_alt}
                                onChange={(e) =>
                                    onChange('image_alt', e.target.value)
                                }
                            />
                        </label>
                        <label className="text-sm">
                            <input
                                type="checkbox"
                                checked={data.noindex === '1'}
                                onChange={(e) =>
                                    onChange(
                                        'noindex',
                                        e.target.checked ? '1' : '0',
                                    )
                                }
                            />{' '}
                            Exclude from search results and sitemaps
                        </label>
                        <div className="space-y-2 rounded-lg border p-3 text-sm">
                            <strong>Search preview</strong>
                            {duplicate && duplicate === headline && (
                                <p role="status">
                                    Another published article uses this title.
                                </p>
                            )}
                            <p className="text-xs break-all">{link}</p>
                            <p className="text-blue-600 dark:text-blue-400">
                                {headline} | Tejyug News
                            </p>
                            <p>
                                {data.meta_description ||
                                    'The article summary will be used.'}
                            </p>
                            <strong>Facebook and WhatsApp preview</strong>
                            {/^https?:\/\//i.test(data.og_image) && (
                                <img
                                    className="aspect-video w-full rounded object-cover"
                                    referrerPolicy="no-referrer"
                                    alt={data.image_alt || headline}
                                    src={data.og_image}
                                />
                            )}
                            <p>{headline}</p>
                            {!data.meta_description && (
                                <p>
                                    Add a unique description for this article.
                                </p>
                            )}
                            {headline.length > 60 && (
                                <p>
                                    Long titles may be shortened in search
                                    results.
                                </p>
                            )}
                        </div>
                    </CardContent>
                </>
            )}
        </Card>
    );
}
