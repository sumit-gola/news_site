import * as React from 'react';
import { Bold, Code, Eye, Heading2, Italic, LibraryBig, List, ListOrdered, Pencil, Quote, Image as ImageIcon, Link2, Upload } from 'lucide-react';
import MediaPickerModal from '@/components/media/MediaPickerModal';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Textarea } from '@/components/ui/textarea';

type Props = {
    value: string;
    onChange: (value: string) => void;
    error?: string;
    onUploadingChange: (uploading: boolean) => void;
    format?: 'markdown' | 'html';
    previewUrl?: string;
};

const htmlFormatting: Record<string, [string, string]> = {
    '## ': ['<h2>', '</h2>'],
    '**': ['<strong>', '</strong>'],
    '*': ['<em>', '</em>'],
    '- ': ['<ul><li>', '</li></ul>'],
    '1. ': ['<ol><li>', '</li></ol>'],
    '> ': ['<blockquote>', '</blockquote>'],
    '`': ['<code>', '</code>'],
    '[': ['<a href="https://example.com">', '</a>'],
};

function escapeAttribute(value: string) {
    return value.replaceAll('&', '&amp;').replaceAll('"', '&quot;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');
}

export default function ArticleBodyEditor({ value, onChange, error, onUploadingChange, format = 'markdown', previewUrl = '/articles/preview' }: Props) {
    const bodyRef = React.useRef<HTMLTextAreaElement>(null);
    const bodyImageInput = React.useRef<HTMLInputElement>(null);
    const [bodyMediaOpen, setBodyMediaOpen] = React.useState(false);
    const [bodyImageUrlOpen, setBodyImageUrlOpen] = React.useState(false);
    const [bodyImageUrl, setBodyImageUrl] = React.useState('');
    const [bodyImageAlt, setBodyImageAlt] = React.useState('');
    const [bodyImageError, setBodyImageError] = React.useState('');
    const [bodyImageUploading, setBodyImageUploading] = React.useState(false);
    const [showBodyPreview, setShowBodyPreview] = React.useState(false);
    const [bodyPreview, setBodyPreview] = React.useState<{ html: string } | { error: string } | null>(null);

    React.useEffect(() => {
        if (!showBodyPreview || !value.trim()) return;

        const controller = new AbortController();
        fetch(previewUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify({ content: value }),
            signal: controller.signal,
        })
            .then(async (response) => {
                if (!response.ok) throw new Error('Preview request failed.');
                const { html } = await response.json();
                if (!controller.signal.aborted) setBodyPreview({ html });
            })
            .catch(() => {
                if (!controller.signal.aborted) setBodyPreview({ error: 'Could not load the preview. Select Edit and try again.' });
            });

        return () => controller.abort();
    }, [showBodyPreview, value, previewUrl]);

    const formatBody = (prefix: string, suffix: string, placeholder: string, block = false) => {
        const input = bodyRef.current;
        if (!input) return;

        const { selectionStart, selectionEnd } = input;
        const selected = value.slice(selectionStart, selectionEnd) || placeholder;
        const before = value.slice(0, selectionStart);
        const after = value.slice(selectionEnd);
        const start = block && before && !before.endsWith('\n') ? '\n' : '';
        const end = block && after && !after.startsWith('\n') ? '\n' : '';
        const [open, close] = format === 'html' ? htmlFormatting[prefix] : [prefix, suffix];
        const replacement = format === 'html'
            ? (prefix === '- ' || prefix === '1. ' ? selected.split('\n').join('</li><li>') : selected)
            : (block ? selected.split('\n').join('\n' + prefix) : selected);

        onChange(before + start + open + replacement + close + end + after);
        requestAnimationFrame(() => {
            const offset = selectionStart + start.length + open.length;
            input.focus();
            input.setSelectionRange(offset, offset + replacement.length);
        });
    };

    const insertBodyImage = (url: string, altText: string) => {
        const input = bodyRef.current;
        if (!input) return false;

        let source: URL;
        try {
            const address = url.trim();
            if (!/^(https?:\/\/|\/)/i.test(address)) throw new Error();
            source = new URL(address, window.location.origin);
            if (!['http:', 'https:'].includes(source.protocol)) throw new Error();
        } catch {
            setBodyImageError('Enter a valid HTTP or HTTPS image URL.');
            return false;
        }

        const alt = altText.replace(/[\r\n]+/g, ' ');
        const position = input.selectionEnd;
        const before = input.value.slice(0, position);
        const after = input.value.slice(position);
        const markup = format === 'html'
            ? `<img src="${escapeAttribute(source.href)}" alt="${escapeAttribute(alt)}">`
            : `![${alt.replace(/[\\[\]]/g, '\\$&')}](<${source.href}>)`;
        const image = `${before ? '\n\n' : ''}${markup}\n\n`;
        onChange(before + image + after);
        setBodyImageError('');
        requestAnimationFrame(() => {
            input.focus();
            input.setSelectionRange(position + image.length, position + image.length);
        });
        return true;
    };

    const uploadBodyImage = async (file: File) => {
        setBodyImageError('');
        setBodyImageUploading(true);
        onUploadingChange(true);
        try {
            const body = new FormData();
            body.append('upload', file);
            const response = await fetch('/editor/images/upload', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                },
                body,
            });
            const result = await response.json();
            if (!response.ok || typeof result.url !== 'string') {
                throw new Error(result.error?.message ?? 'Could not upload the image.');
            }
            insertBodyImage(result.url, '');
        } catch (error) {
            setBodyImageError(error instanceof Error && !(error instanceof SyntaxError) ? error.message : 'Could not upload the image.');
        } finally {
            setBodyImageUploading(false);
            onUploadingChange(false);
        }
    };

    const countText = format === 'html'
        ? value.replace(/<\/(?:p|div|h[1-6]|li|td|th)>|<br\b[^>]*>/gi, ' ').replace(/<[^>]*>/g, '').trim()
        : value;
    const bodyWordCount = countText.match(/\S+/gu)?.length ?? 0;
    const bodyCharacterCount = Array.from(countText).length;

    return (
        <>
            <Card>
                <CardContent className="pt-3 pb-3">
                    <div className="overflow-hidden rounded-lg border border-input bg-background shadow-xs">
                        <div className="flex flex-wrap items-center justify-between gap-2 border-b border-input bg-muted/45 px-2 py-1.5">
                            <fieldset className="flex min-w-0 flex-wrap items-center gap-0.5" aria-label="Article formatting" disabled={showBodyPreview || bodyImageUploading}>
                                {[
                                    [
                                        { label: 'Heading', icon: Heading2, action: () => formatBody('## ', '', 'Heading', true) },
                                        { label: 'Bold', icon: Bold, action: () => formatBody('**', '**', 'bold text') },
                                        { label: 'Italic', icon: Italic, action: () => formatBody('*', '*', 'italic text') },
                                    ],
                                    [
                                        { label: 'Bullet list', icon: List, action: () => formatBody('- ', '', 'List item', true) },
                                        { label: 'Numbered list', icon: ListOrdered, action: () => formatBody('1. ', '', 'List item', true) },
                                        { label: 'Quote', icon: Quote, action: () => formatBody('> ', '', 'Quote', true) },
                                        { label: 'Inline code', icon: Code, action: () => formatBody('`', '`', 'code') },
                                        { label: 'Link', icon: Link2, action: () => formatBody('[', '](https://example.com)', 'Link text') },
                                    ],
                                    [
                                        { label: 'Media Library', icon: LibraryBig, action: () => setBodyMediaOpen(true) },
                                        { label: 'Upload image', icon: Upload, action: () => bodyImageInput.current?.click() },
                                    ],
                                ].map((group) => (
                                    <div key={group[0].label} className="mr-1 flex items-center gap-0.5 border-r border-input pr-1">
                                        {group.map(({ label, icon: Icon, action }) => (
                                            <Button key={label} type="button" variant="ghost" size="icon" className="size-8" aria-label={label} title={label} onClick={action}>
                                                <Icon className="size-4" aria-hidden="true" />
                                            </Button>
                                        ))}
                                    </div>
                                ))}
                                <Popover open={bodyImageUrlOpen} onOpenChange={(open) => {
                                    setBodyImageError('');
                                    setBodyImageUrlOpen(open);
                                }}>
                                    <PopoverTrigger asChild>
                                        <Button type="button" variant="ghost" size="icon" className="size-8" aria-label="Insert image URL" title="Insert image URL">
                                            <ImageIcon className="size-4" aria-hidden="true" />
                                        </Button>
                                    </PopoverTrigger>
                                    <PopoverContent align="start" className="space-y-3">
                                        <label className="block text-sm">
                                            Image URL
                                            <Input type="url" value={bodyImageUrl} onChange={(event) => setBodyImageUrl(event.target.value)} placeholder="https://…" />
                                        </label>
                                        <label className="block text-sm">
                                            Alt text
                                            <Input value={bodyImageAlt} onChange={(event) => setBodyImageAlt(event.target.value)} />
                                        </label>
                                        {bodyImageError && <p role="alert" className="text-xs text-destructive">{bodyImageError}</p>}
                                        <Button type="button" size="sm" onClick={() => {
                                            if (!insertBodyImage(bodyImageUrl, bodyImageAlt)) return;
                                            setBodyImageUrl('');
                                            setBodyImageAlt('');
                                            setBodyImageUrlOpen(false);
                                        }}>Insert image</Button>
                                    </PopoverContent>
                                </Popover>
                            </fieldset>
                            <Button type="button" variant="outline" size="sm" className="h-8 gap-1.5" disabled={bodyImageUploading} onClick={() => {
                                setBodyPreview(null);
                                setShowBodyPreview(!showBodyPreview);
                            }}>
                                {showBodyPreview ? <Pencil className="size-3.5" /> : <Eye className="size-3.5" />}
                                {showBodyPreview ? 'Edit' : 'Preview'}
                            </Button>
                        </div>
                        {showBodyPreview ? (
                            <div className="min-h-96 px-5 py-4" aria-label="Article preview">
                                {bodyPreview && 'html' in bodyPreview ? (
                                    <div className="article-content wrap-break-word" dangerouslySetInnerHTML={{ __html: bodyPreview.html }} />
                                ) : (
                                    <p role="status" className="text-sm text-muted-foreground">
                                        {bodyPreview?.error ?? (value.trim() ? 'Loading preview…' : 'Write something to preview it.')}
                                    </p>
                                )}
                            </div>
                        ) : (
                            <Textarea
                                ref={bodyRef}
                                aria-label="Article body"
                                aria-describedby="article-body-help"
                                value={value}
                                readOnly={bodyImageUploading}
                                onChange={(event) => onChange(event.target.value)}
                                placeholder="Write your story…"
                                className="block min-h-96 resize-y rounded-none border-0 px-5 py-4 leading-relaxed shadow-none md:text-base focus-visible:ring-inset"
                            />
                        )}
                        <div className="flex flex-wrap justify-between gap-2 border-t border-input bg-muted/20 px-3 py-2 text-xs text-muted-foreground">
                            <p id="article-body-help">{format === 'html' ? 'HTML' : 'Markdown'}</p>
                            <p className="tabular-nums">{bodyWordCount.toLocaleString()} words · {bodyCharacterCount.toLocaleString()} characters</p>
                        </div>
                    </div>
                    <input ref={bodyImageInput} type="file" accept="image/*" hidden onChange={(event) => {
                        const file = event.target.files?.[0];
                        event.target.value = '';
                        if (file) void uploadBodyImage(file);
                    }} />
                    {bodyImageUploading && <p role="status" className="mt-1 text-xs text-muted-foreground">Uploading image…</p>}
                    {bodyImageError && !bodyImageUrlOpen && <p role="alert" className="mt-1 text-xs text-destructive">{bodyImageError}</p>}
                    {error && <p className="text-destructive mt-1 text-xs">{error}</p>}
                </CardContent>
            </Card>

            <MediaPickerModal
                open={bodyMediaOpen}
                onClose={() => setBodyMediaOpen(false)}
                onSelect={insertBodyImage}
            />
        </>
    );
}
