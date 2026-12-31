import { ChevronDown, Globe } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Separator } from '@/components/ui/separator';
import { Textarea } from '@/components/ui/textarea';
import type { ArticleFormData } from './article-form';

type Metadata = Pick<ArticleFormData, 'meta_title' | 'meta_keywords' | 'meta_description' | 'og_image' | 'canonical_url'>;

interface Props {
    data: Metadata;
    onChange: (field: keyof Metadata, value: string) => void;
}

export default function ArticleSeoFields({ data, onChange }: Props) {
    const [open, setOpen] = useState(false);

    return (
        <Card>
            <button type="button" onClick={() => setOpen((v) => !v)}
                className="flex w-full items-center justify-between px-4 py-3 text-left">
                <div className="flex items-center gap-2">
                    <Globe className="text-muted-foreground size-3.5" />
                    <span className="text-sm font-medium">SEO &amp; Open Graph</span>
                    {(data.meta_title || data.meta_description) && (
                        <Badge variant="outline" className="text-[10px]">Filled</Badge>
                    )}
                </div>
                <ChevronDown className={`text-muted-foreground size-3.5 transition-transform ${open ? 'rotate-180' : ''}`} />
            </button>
            {open && (
                <>
                    <Separator />
                    <CardContent className="grid gap-2.5 pt-3 pb-4">
                        <div className="grid grid-cols-2 gap-2">
                            <div className="space-y-1">
                                <p className="text-[10px] font-medium text-muted-foreground">Meta Title <span className="font-normal">({data.meta_title.length}/60)</span></p>
                                <Input value={data.meta_title} onChange={(e) => onChange('meta_title', e.target.value)}
                                    placeholder="Defaults to title" className="h-7 text-xs" />
                            </div>
                            <div className="space-y-1">
                                <p className="text-[10px] font-medium text-muted-foreground">Meta Keywords</p>
                                <Input value={data.meta_keywords} onChange={(e) => onChange('meta_keywords', e.target.value)}
                                    placeholder="keyword1, keyword2" className="h-7 text-xs" />
                            </div>
                        </div>
                        <div className="space-y-1">
                            <p className="text-[10px] font-medium text-muted-foreground">Meta Description <span className="font-normal">({data.meta_description.length}/160)</span></p>
                            <Textarea value={data.meta_description} onChange={(e) => onChange('meta_description', e.target.value)}
                                placeholder="Shown in Google search results…" className="h-14 resize-none text-xs" maxLength={160} />
                        </div>
                        <div className="grid grid-cols-2 gap-2">
                            <div className="space-y-1">
                                <p className="text-[10px] font-medium text-muted-foreground">OG Image URL</p>
                                <Input value={data.og_image} onChange={(e) => onChange('og_image', e.target.value)}
                                    placeholder="https://…" className="h-7 text-xs" />
                            </div>
                            <div className="space-y-1">
                                <p className="text-[10px] font-medium text-muted-foreground">Canonical URL</p>
                                <Input value={data.canonical_url} onChange={(e) => onChange('canonical_url', e.target.value)}
                                    placeholder="https://…" className="h-7 text-xs" />
                            </div>
                        </div>
                    </CardContent>
                </>
            )}
        </Card>
    );
}
