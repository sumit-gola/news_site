import { Eye, Pencil } from 'lucide-react';
import { lazy, Suspense, useCallback, useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

const RichTextEditor = lazy(() => import('@/components/rich-text-editor'));

type Props = {
    value: string;
    onChange: (value: string) => void;
    error?: string;
    onUploadingChange: (uploading: boolean) => void;
    previewUrl?: string;
};

export default function ArticleBodyEditor({ value, onChange, error, onUploadingChange, previewUrl = '/articles/preview' }: Props) {
    const [showPreview, setShowPreview] = useState(false);
    const [uploading, setUploading] = useState(false);
    const [preview, setPreview] = useState<{ html: string } | { error: string } | null>(null);

    const onPendingChange = useCallback((pending: boolean) => {
        setUploading(pending);
        onUploadingChange(pending);
    }, [onUploadingChange]);

    useEffect(() => {
        if (!showPreview || !value.trim()) {
            return;
        }

        const controller = new AbortController();
        fetch(previewUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify({ content: value, content_format: 'html' }),
            signal: controller.signal,
        })
            .then(async (response) => {
                if (!response.ok) {
                    throw new Error('Preview request failed.');
                }

                const { html } = await response.json();

                if (!controller.signal.aborted) {
                    setPreview({ html });
                }
            })
            .catch(() => {
                if (!controller.signal.aborted) {
                    setPreview({ error: 'Could not load the preview. Select Edit and try again.' });
                }
            });

        return () => controller.abort();
    }, [showPreview, value, previewUrl]);

    return (
        <Card>
            <CardContent className="py-3">
                <div className="mb-2 flex justify-end">
                    <Button type="button" variant="outline" size="sm" className="h-8 gap-1.5" disabled={uploading} onClick={(event) => {
                        event.currentTarget.focus();
                        setPreview(null);
                        setShowPreview(!showPreview);
                    }}>
                        {showPreview ? <Pencil className="size-3.5" /> : <Eye className="size-3.5" />}
                        {showPreview ? 'Edit' : 'Preview'}
                    </Button>
                </div>

                <div hidden={showPreview}>
                    <Suspense fallback={<p role="status" className="min-h-96 p-4 text-sm text-muted-foreground">Loading article editor…</p>}>
                        <RichTextEditor article value={value} onChange={onChange} onPendingChange={onPendingChange} placeholder="Write your story…" />
                    </Suspense>
                </div>

                {showPreview && (
                    <div aria-label="Article preview" className="min-h-96 rounded-md border border-input px-5 py-4">
                        {preview && 'html' in preview && value.trim() ? (
                            <div className="article-content wrap-break-word" dangerouslySetInnerHTML={{ __html: preview.html }} />
                        ) : (
                            <p role="status" className="text-sm text-muted-foreground">
                                {value.trim() ? (preview && 'error' in preview ? preview.error : 'Loading preview…') : 'Write something to preview it.'}
                            </p>
                        )}
                    </div>
                )}

                {uploading && <p role="status" className="mt-1 text-xs text-muted-foreground">Uploading image…</p>}
                {error && <p role="alert" className="mt-1 text-xs text-destructive">{error}</p>}
            </CardContent>
        </Card>
    );
}
