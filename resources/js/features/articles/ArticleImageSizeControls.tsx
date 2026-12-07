import { ImageUtils, type ClassicEditor, type ModelElement } from 'ckeditor5';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type ImageMarkup = {
    styles?: Record<string, string>;
    attributes?: Record<string, string>;
    classes?: string[];
};

type SelectedImage = {
    element: ModelElement;
    width: number;
    height: number;
    maxWidth: number;
    alt: string;
    handleLeft: number;
    handleTop: number;
};

const MAX_DIMENSION = 4096;
type ModelBatch = ReturnType<ClassicEditor['model']['createBatch']>;

export default function ArticleImageSizeControls({ editor }: { editor: ClassicEditor }) {
    const [selected, setSelected] = useState<SelectedImage | null>(null);
    const [aspectLocked, setAspectLocked] = useState(true);
    const drag = useRef<{ x: number; y: number; width: number; height: number; batch: ModelBatch } | null>(null);

    useEffect(() => {
        const document = editor.model.document;
        const selection = document.selection;
        const imageUtils = editor.plugins.get(ImageUtils);
        const editable = editor.ui.getEditableElement();
        let frame = 0;
        let previousImage: ModelElement | null = null;

        function refresh() {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => {
                const element = imageUtils.getClosestSelectedImageElement(selection);
                const widget = element && editor.editing.mapper.toViewElement(element);
                const imageView = widget && imageUtils.findViewImgElement(widget);
                const image = imageView && editor.editing.view.domConverter.mapViewToDom(imageView);

                if (!element || !(image instanceof HTMLImageElement) || !editable) {
                    previousImage = null;
                    setSelected(null);
                    return;
                }

                if (previousImage !== element) {
                    previousImage = element;
                    setAspectLocked(true);
                }

                const box = image.getBoundingClientRect();
                const shell = editable.closest('.ckeditor-shell')?.getBoundingClientRect();
                const styles = getComputedStyle(editable);
                const contentWidth = editable.clientWidth - parseFloat(styles.paddingLeft) - parseFloat(styles.paddingRight);
                const maxWidth = Math.max(1, Math.min(MAX_DIMENSION, Math.floor(contentWidth)));
                setSelected({
                    element,
                    maxWidth,
                    width: Math.min(maxWidth, Math.max(1, Math.round(box.width || image.naturalWidth))),
                    height: Math.min(MAX_DIMENSION, Math.max(1, Math.round(box.height || image.naturalHeight))),
                    alt: String(element.getAttribute('alt') ?? ''),
                    handleLeft: box.right - (shell?.left ?? 0),
                    handleTop: box.bottom - (shell?.top ?? 0),
                });
            });
        }

        selection.on('change:range', refresh);
        document.on('change:data', refresh);
        editable?.addEventListener('load', refresh, true);
        window.addEventListener('resize', refresh);
        refresh();

        return () => {
            cancelAnimationFrame(frame);
            selection.off('change:range', refresh);
            document.off('change:data', refresh);
            editable?.removeEventListener('load', refresh, true);
            window.removeEventListener('resize', refresh);
        };
    }, [editor]);

    if (!selected) {
        return null;
    }

    const { element, width, height, maxWidth, alt, handleLeft, handleTop } = selected;

    function resize(nextWidth: number, nextHeight: number, batch?: ModelBatch) {
        if (!element.parent) {
            return;
        }

        const markup = element.getAttribute('htmlImgAttributes') as ImageMarkup | undefined;
        const fittedWidth = Math.min(maxWidth, Math.max(1, Math.round(nextWidth)));
        const fittedHeight = Math.min(MAX_DIMENSION, Math.max(1, Math.round(nextHeight)));
        const styles = { ...markup?.styles };

        if (!aspectLocked || styles['aspect-ratio']) {
            styles['aspect-ratio'] = `${fittedWidth} / ${fittedHeight}`;
        }

        editor.model.enqueueChange(batch ?? editor.model.createBatch(), (writer) => {
            writer.setAttribute('resizedWidth', `${fittedWidth}px`, element);
            writer.removeAttribute('resizedHeight', element);

            if (styles['aspect-ratio']) {
                writer.setAttribute('htmlImgAttributes', { ...markup, styles }, element);
            }
        });
        setSelected((current) => current?.element === element ? { ...current, width: fittedWidth, height: fittedHeight } : current);
    }

    function resizeWidth(value: number, originalWidth = width, originalHeight = height, batch?: ModelBatch) {
        const fittedWidth = Math.min(maxWidth, Math.max(1, value));
        resize(fittedWidth, aspectLocked ? fittedWidth * originalHeight / originalWidth : originalHeight, batch);
    }

    function resizeHeight(value: number) {
        if (aspectLocked) {
            resizeWidth(value * width / height);
        } else {
            resize(width, value);
        }
    }

    function resetSize() {
        const markup = element.getAttribute('htmlImgAttributes') as ImageMarkup | undefined;
        const styles = { ...markup?.styles };
        delete styles['aspect-ratio'];

        editor.model.change((writer) => {
            writer.removeAttribute('resizedWidth', element);
            writer.removeAttribute('resizedHeight', element);

            if (markup) {
                writer.setAttribute('htmlImgAttributes', { ...markup, styles }, element);
            }
        });
        setAspectLocked(true);
    }

    return (
        <>
            <button type="button" aria-label="Drag to resize image"
                className="absolute z-10 size-5 -translate-x-1/2 -translate-y-1/2 cursor-nwse-resize touch-none rounded-sm border-2 border-background bg-primary shadow"
                style={{ left: handleLeft, top: handleTop }}
                onPointerDown={(event) => {
                    event.preventDefault();
                    event.currentTarget.setPointerCapture(event.pointerId);
                    drag.current = { x: event.clientX, y: event.clientY, width, height, batch: editor.model.createBatch() };
                }}
                onPointerMove={(event) => {
                    const start = drag.current;

                    if (!start) {
                        return;
                    }

                    const nextWidth = start.width + event.clientX - start.x;

                    if (aspectLocked) {
                        resizeWidth(nextWidth, start.width, start.height, start.batch);
                    } else {
                        resize(nextWidth, start.height + event.clientY - start.y, start.batch);
                    }
                }}
                onLostPointerCapture={() => { drag.current = null; }}
            />
            <fieldset className="grid gap-3 border-t border-input bg-muted/25 px-3 py-3 text-sm sm:grid-cols-2">
            <legend className="sr-only">Selected image size</legend>
            <label className="grid gap-1">
                <span>Width: {width} px</span>
                <input aria-label="Image width" type="range" min={1} max={maxWidth} value={width}
                    onChange={(event) => resizeWidth(event.currentTarget.valueAsNumber)} />
            </label>
            <label className="grid gap-1">
                <span>Height: {height} px</span>
                <input aria-label="Image height" type="range" min={1} max={MAX_DIMENSION} value={height}
                    onChange={(event) => resizeHeight(event.currentTarget.valueAsNumber)} />
            </label>
            <label className="grid gap-1">
                <span>Alt text</span>
                <Input value={alt} onChange={(event) => {
                    const nextAlt = event.target.value;
                    editor.model.change((writer) => writer.setAttribute('alt', nextAlt, element));
                    setSelected({ ...selected, alt: nextAlt });
                }} />
            </label>
            <div className="flex flex-wrap items-end justify-between gap-2">
                <label className="flex min-h-8 items-center gap-2">
                    <input type="checkbox" checked={aspectLocked} onChange={(event) => setAspectLocked(event.target.checked)} />
                    Lock aspect ratio
                </label>
                <Button type="button" size="sm" variant="outline" onClick={resetSize}>Reset size</Button>
            </div>
            </fieldset>
        </>
    );
}
