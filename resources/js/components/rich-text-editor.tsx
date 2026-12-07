import { CKEditor } from '@ckeditor/ckeditor5-react';
import {
    AccessibilityHelp,
    Alignment,
    Autoformat,
    AutoImage,
    AutoLink,
    BlockQuote,
    Bold,
    ButtonView,
    ClassicEditor,
    Code,
    CodeBlock,
    Essentials,
    FileRepository,
    FindAndReplace,
    FontBackgroundColor,
    FontColor,
    FontFamily,
    FontSize,
    Fullscreen,
    GeneralHtmlSupport,
    Heading,
    Highlight,
    HorizontalLine,
    HtmlEmbed,
    Image,
    ImageBlock,
    ImageCaption,
    ImageInline,
    ImageInsert,
    ImageInsertViaUrl,
    ImageResize,
    ImageResizeEditing,
    ImageStyle,
    ImageToolbar,
    ImageUpload,
    ImageUtils,
    Indent,
    IndentBlock,
    Italic,
    Link,
    LinkImage,
    List,       // handles both bulleted and numbered lists in v47+
    ListProperties,
    MediaEmbed,
    Mention,
    Notification,
    PageBreak,
    PendingActions,
    Paragraph,
    PasteFromOffice,
    Plugin,
    PictureEditing,
    RemoveFormat,
    SelectAll,
    ShowBlocks,
    SourceEditing,
    SpecialCharacters,
    SpecialCharactersArrows,
    SpecialCharactersCurrency,
    SpecialCharactersEssentials,
    SpecialCharactersLatin,
    SpecialCharactersMathematical,
    SpecialCharactersText,
    Strikethrough,
    Style,
    Subscript,
    Superscript,
    Table,
    TableCaption,
    TableCellProperties,
    TableColumnResize,
    TableProperties,
    TableToolbar,
    TextTransformation,
    TodoList,
    Underline,
    WordCount,
} from 'ckeditor5';
import type { EditorConfig, EventInfo } from 'ckeditor5';
import { LibraryBig } from 'lucide-react';
import * as React from 'react';
import MediaPickerModal from '@/components/media/MediaPickerModal';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import ArticleImageSizeControls from '@/features/articles/ArticleImageSizeControls';

import 'ckeditor5/ckeditor5.css';

type WordCountData = { words: number; characters: number };

class ArticleImageRatio extends Plugin {
    init() {
        this.editor.conversion.for('upcast').add((dispatcher) => {
            dispatcher.on('element:img', (_event, data, { writer }) => {
                const image = data.modelRange?.start.nodeAfter;
                const ratio = data.viewItem.getStyle('aspect-ratio');
                const dimensions = typeof ratio === 'string' && ratio.match(/^(\d+)\s*\/\s*(\d+)$/);

                if (!dimensions || !image?.is('element') || !['imageBlock', 'imageInline'].includes(image.name)) {
                    return;
                }

                const [, width, height] = dimensions;
                const naturalWidth = Number(data.viewItem.getAttribute('width'));
                const naturalHeight = Number(data.viewItem.getAttribute('height'));

                if (!naturalWidth || !naturalHeight || Number(width) * naturalHeight === Number(height) * naturalWidth) {
                    return;
                }

                // The natural-size converter consumes this style when the image also has width and height attributes.
                const markup = image.getAttribute('htmlImgAttributes') as { styles?: Record<string, string> } | undefined;
                writer.setAttribute('htmlImgAttributes', { ...markup, styles: { ...markup?.styles, 'aspect-ratio': ratio } }, image);
            }, { priority: 'lowest' });
        });

        this.editor.conversion.for('editingDowncast').add((dispatcher) => {
            // CKEditor's natural-size converter can replace the image's inline aspect ratio.
            // Keep the saved ratio on the widget so it also applies after a reload.
            for (const imageType of ['imageBlock', 'imageInline']) {
                dispatcher.on(`attribute:htmlImgAttributes:${imageType}`, (_event, data, { mapper, writer }) => {
                    const widget = mapper.toViewElement(data.item);
                    const ratio = data.attributeNewValue?.styles?.['aspect-ratio'];

                    if (widget && typeof ratio === 'string' && /^\d+\s*\/\s*\d+$/.test(ratio)) {
                        writer.setStyle('--article-image-ratio', ratio, widget);
                    } else if (widget) {
                        writer.removeStyle('--article-image-ratio', widget);
                    }
                });
            }
        });
    }
}

class ArticleTableTools extends Plugin {
    static get requires() {
        return [Table] as const;
    }

    init() {
        const editor = this.editor;
        const tools = [
            { name: 'selectTableRow', label: 'Select row', toggle: false },
            { name: 'selectTableColumn', label: 'Select column', toggle: false },
            { name: 'setTableRowHeader', label: 'Header row', toggle: true },
            { name: 'setTableColumnHeader', label: 'Header column', toggle: true },
        ];

        for (const { name, label, toggle } of tools) {
            editor.ui.componentFactory.add(name, (locale) => {
                const command = editor.commands.get(name)!;
                const button = new ButtonView(locale);
                button.set({ label, withText: true, isToggleable: toggle });
                button.bind('isEnabled').to(command);

                if (toggle) {
                    button.bind('isOn').to(command, 'value', Boolean);
                }

                this.listenTo(button, 'execute', () => {
                    editor.execute(name);
                    editor.editing.view.focus();
                });

                return button;
            });
        }
    }
}

type RichTextEditorProps = {
    value: string;
    onChange: (value: string) => void;
    /** Pass false to disable image uploads. Defaults to /editor/images/upload */
    uploadUrl?: string | false;
    placeholder?: string;
    /** Show the "Insert from Media Library" button. Default true. */
    showMediaPicker?: boolean;
    article?: boolean;
    onPendingChange?: (pending: boolean) => void;
};

const BASE_PLUGINS = [
    AccessibilityHelp,
    Essentials,
    Paragraph,
    Autoformat,
    AutoLink,
    AutoImage,
    PasteFromOffice,
    SelectAll,
    RemoveFormat,
    FindAndReplace,
    Fullscreen,
    TextTransformation,
    ShowBlocks,
    SourceEditing,
    WordCount,
    PageBreak,
    Bold,
    Italic,
    Underline,
    Strikethrough,
    Subscript,
    Superscript,
    Code,
    Highlight,
    Heading,
    FontFamily,
    FontSize,
    FontColor,
    FontBackgroundColor,
    Alignment,
    Indent,
    IndentBlock,
    List,
    TodoList,
    ListProperties,
    BlockQuote,
    CodeBlock,
    HorizontalLine,
    Link,
    LinkImage,
    Image,
    ImageBlock,
    ImageCaption,
    ImageInline,
    ImageInsert,
    ImageInsertViaUrl,
    ImageResize,
    ImageStyle,
    ImageToolbar,
    ImageUpload,
    PictureEditing,
    Table,
    TableToolbar,
    TableProperties,
    TableCellProperties,
    TableColumnResize,
    TableCaption,
    ArticleTableTools,
    MediaEmbed,
    SpecialCharacters,
    SpecialCharactersEssentials,
    SpecialCharactersMathematical,
    SpecialCharactersText,
    SpecialCharactersArrows,
    SpecialCharactersCurrency,
    SpecialCharactersLatin,
    GeneralHtmlSupport,
    HtmlEmbed,
    Mention,
    Style,
];

function buildConfig(
    onWordCount: (data: WordCountData) => void,
    placeholder?: string,
    uploadUrl?: string | false,
    article = false,
): EditorConfig {
    return {
        licenseKey: 'GPL',
        plugins: article
            ? [...BASE_PLUGINS.map((plugin) => plugin === ImageResize ? ImageResizeEditing : plugin), ArticleImageRatio]
            : BASE_PLUGINS,
        placeholder,
        menuBar: { isVisible: !article },
        toolbar: {
            items: article ? [
                'undo', 'redo', '|', 'heading', 'bold', 'italic', '|',
                'bulletedList', 'numberedList', 'blockQuote', 'code', 'link', '|',
                'uploadImage', 'insertImage', 'insertTable',
            ] : [
                'undo', 'redo',
                '|', 'findAndReplace', 'selectAll', 'showBlocks', 'sourceEditing',
                '|', 'heading', 'style',
                '|', 'fontFamily', 'fontSize', 'fontColor', 'fontBackgroundColor', 'highlight',
                '|', 'bold', 'italic', 'underline',
                {
                    label: 'More text',
                    icon: 'threeVerticalDots',
                    items: ['strikethrough', 'subscript', 'superscript', 'code', 'removeFormat'],
                },
                '|', 'alignment',
                '|', 'bulletedList', 'numberedList', 'todoList', 'outdent', 'indent',
                '|', 'insertImage', 'link', 'insertTable', 'mediaEmbed', 'blockQuote', 'codeBlock', 'htmlEmbed',
                '|', 'specialCharacters', 'horizontalLine', 'pageBreak',
                '|', 'fullscreen', 'accessibilityHelp',
            ],
            shouldNotGroupWhenFull: true,
        },
        heading: {
            options: [
                { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
                { model: 'heading1', view: 'h1', title: 'Heading 1', class: 'ck-heading_heading1' },
                { model: 'heading2', view: 'h2', title: 'Heading 2', class: 'ck-heading_heading2' },
                { model: 'heading3', view: 'h3', title: 'Heading 3', class: 'ck-heading_heading3' },
                { model: 'heading4', view: 'h4', title: 'Heading 4', class: 'ck-heading_heading4' },
                { model: 'heading5', view: 'h5', title: 'Heading 5', class: 'ck-heading_heading5' },
                { model: 'heading6', view: 'h6', title: 'Heading 6', class: 'ck-heading_heading6' },
            ],
        },
        style: {
            definitions: [
                { name: 'Article category', element: 'h3', classes: ['category'] },
                { name: 'Lead paragraph', element: 'p', classes: ['lead'] },
                { name: 'Info box', element: 'p', classes: ['info-box'] },
                { name: 'Warning', element: 'p', classes: ['warning'] },
                { name: 'Code (dark)', element: 'pre', classes: ['fancy-code', 'fancy-code-dark'] },
                { name: 'Code (bright)', element: 'pre', classes: ['fancy-code', 'fancy-code-bright'] },
                { name: 'Marker', element: 'span', classes: ['marker'] },
                { name: 'Spoiler', element: 'span', classes: ['spoiler'] },
                { name: 'Badge', element: 'span', classes: ['badge'] },
            ],
        },
        fontFamily: { supportAllValues: true },
        fontSize: {
            options: [10, 11, 12, 13, 14, 15, 16, 17, 18, 20, 22, 24, 28, 32, 36, 48],
            supportAllValues: true,
        },
        highlight: {
            options: [
                { model: 'yellowMarker', class: 'marker-yellow', title: 'Yellow marker', color: 'var(--ck-highlight-marker-yellow)', type: 'marker' },
                { model: 'greenMarker', class: 'marker-green', title: 'Green marker', color: 'var(--ck-highlight-marker-green)', type: 'marker' },
                { model: 'pinkMarker', class: 'marker-pink', title: 'Pink marker', color: 'var(--ck-highlight-marker-pink)', type: 'marker' },
                { model: 'blueMarker', class: 'marker-blue', title: 'Blue marker', color: 'var(--ck-highlight-marker-blue)', type: 'marker' },
                { model: 'redPen', class: 'pen-red', title: 'Red pen', color: 'var(--ck-highlight-pen-red)', type: 'pen' },
                { model: 'greenPen', class: 'pen-green', title: 'Green pen', color: 'var(--ck-highlight-pen-green)', type: 'pen' },
            ],
        },
        image: {
            ...(article && { resizeUnit: 'px' }),
            toolbar: [
                'toggleImageCaption', 'imageTextAlternative',
                '|', 'imageStyle:inline', 'imageStyle:wrapText', 'imageStyle:breakText', 'imageStyle:side',
                ...(article ? [] : ['|', 'resizeImage:25', 'resizeImage:50', 'resizeImage:75', 'resizeImage:original']),
                '|', 'linkImage',
            ],
            resizeOptions: article ? [
                { name: 'resizeImage:original', value: null, label: 'Original' },
            ] : [
                { name: 'resizeImage:original', value: null, label: 'Original' },
                { name: 'resizeImage:25', value: '25', label: '25%' },
                { name: 'resizeImage:50', value: '50', label: '50%' },
                { name: 'resizeImage:75', value: '75', label: '75%' },
            ],
            insert: {
                integrations: uploadUrl ? ['upload', 'url'] : ['url'],
                ...(article && { type: 'block' }),
            },
        },
        link: {
            addTargetToExternalLinks: true,
            defaultProtocol: 'https://',
            decorators: {
                openInNewTab: {
                    mode: 'manual',
                    label: 'Open in a new tab',
                    attributes: { target: '_blank', rel: 'noopener noreferrer' },
                },
            },
        },
        list: {
            properties: { styles: true, startIndex: true, reversed: true },
        },
        table: {
            contentToolbar: [
                'tableColumn', 'tableRow', 'mergeTableCells',
                '|', 'selectTableRow', 'selectTableColumn', 'setTableRowHeader', 'setTableColumnHeader',
                '|', 'tableProperties', 'tableCellProperties',
                '|', 'toggleTableCaption',
            ],
        },
        codeBlock: {
            languages: [
                { language: 'plaintext', label: 'Plain text' },
                { language: 'c', label: 'C' },
                { language: 'cs', label: 'C#' },
                { language: 'cpp', label: 'C++' },
                { language: 'css', label: 'CSS' },
                { language: 'diff', label: 'Diff' },
                { language: 'html', label: 'HTML' },
                { language: 'java', label: 'Java' },
                { language: 'javascript', label: 'JavaScript' },
                { language: 'php', label: 'PHP' },
                { language: 'python', label: 'Python' },
                { language: 'ruby', label: 'Ruby' },
                { language: 'sql', label: 'SQL' },
                { language: 'typescript', label: 'TypeScript' },
                { language: 'xml', label: 'XML' },
            ],
        },
        htmlSupport: {
            allow: [{ name: /.*/, attributes: true, classes: true, styles: true }],
        },
        mediaEmbed: { previewsInData: true },
        mention: { feeds: [] },
        wordCount: {
            onUpdate: (stats: WordCountData) => onWordCount(stats),
        },
        ...(uploadUrl && {
            extraPlugins: [class LaravelImageUpload extends Plugin {
                static get requires() {
                    return [FileRepository] as const;
                }

                init() {
                    this.editor.plugins.get(FileRepository).createUploadAdapter = (loader) => {
                        const controller = new AbortController();

                        return {
                            upload: async () => {
                                const file = await loader.file;

                                if (!file) {
                                    throw new Error('No image was selected.');
                                }

                                const body = new FormData();
                                body.append('upload', file);
                                const response = await fetch(uploadUrl, {
                                    method: 'POST',
                                    credentials: 'include',
                                    headers: {
                                        Accept: 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
                                    },
                                    body,
                                    signal: controller.signal,
                                });
                                const result = await response.json().catch(() => null);

                                if (!response.ok || typeof result?.url !== 'string') {
                                    throw new Error(result?.error?.message ?? result?.errors?.upload?.[0] ?? 'Could not upload the image.');
                                }

                                return { default: result.url };
                            },
                            abort: () => controller.abort(),
                        };
                    };
                }
            }],
        }),
    };
}

export function RichTextEditor({
    value,
    onChange,
    uploadUrl = '/editor/images/upload',
    placeholder,
    showMediaPicker = true,
    article = false,
    onPendingChange,
}: RichTextEditorProps) {
    const [wordCount, setWordCount] = React.useState<WordCountData>({ words: 0, characters: 0 });
    const readingMinutes = Math.ceil(wordCount.words / 200);
    const [pickerOpen, setPickerOpen] = React.useState(false);
    const [uploadError, setUploadError] = React.useState<string | null>(null);
    const [editorStatus, setEditorStatus] = React.useState<'loading' | 'ready' | 'source' | 'failed'>('loading');
    const [editor, setEditor] = React.useState<ClassicEditor | null>(null);

    const config = React.useMemo(
        () => buildConfig(setWordCount, placeholder, uploadUrl, article),
        [placeholder, uploadUrl, article],
    );

    React.useEffect(() => {
        if (!editor || !onPendingChange) {
            return;
        }

        const pending = editor.plugins.get(PendingActions);
        const notification = editor.plugins.get(Notification);
        const update = () => {
            if (pending.hasAny) {
                setUploadError(null);
            }

            onPendingChange(pending.hasAny);
        };
        const showUploadError = (event: EventInfo, data: { message?: unknown }) => {
            event.stop();
            const message = data.message;
            setUploadError(message instanceof Error ? message.message : typeof message === 'string' ? message : 'Could not upload the image.');
        };
        pending.on('change:hasAny', update);
        notification.on('show:warning:upload', showUploadError);
        update();

        return () => {
            pending.off('change:hasAny', update);
            notification.off('show:warning:upload', showUploadError);
            onPendingChange(false);
        };
    }, [editor, onPendingChange]);

    const handleMediaSelect = React.useCallback((url: string, altText: string) => {
        if (!editor) {
            return;
        }

        editor.plugins.get(ImageUtils).insertImage({ src: url, alt: altText }, null, 'imageBlock');
        setPickerOpen(false);
    }, [editor]);

    return (
        <>
            <div className="ckeditor-shell relative overflow-hidden rounded-md border border-input bg-background shadow-sm">
                <div className="flex items-center justify-between gap-2 border-b border-input bg-muted/30 px-2 py-1.5">
                    {showMediaPicker && editorStatus === 'ready' && (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            className="h-7 gap-1.5 text-xs"
                            onClick={() => setPickerOpen(true)}
                        >
                            <LibraryBig className="size-3.5" />
                            Media Library
                        </Button>
                    )}
                    {editorStatus === 'loading' && <span role="status" className="text-xs text-muted-foreground">Loading editor…</span>}
                    {editorStatus === 'failed' && <span role="status" className="text-xs text-muted-foreground">The visual editor could not load. You can edit the article HTML below.</span>}
                    <Button type="button" variant="outline" size="sm" className="ml-auto h-7 text-xs" disabled={editor?.plugins.get(PendingActions).hasAny} onClick={() => {
                        setEditor(null);
                        setPickerOpen(false);
                        setEditorStatus(editorStatus === 'source' || editorStatus === 'failed' ? 'loading' : 'source');
                    }}>
                        {editorStatus === 'failed' ? 'Retry visual editor' : editorStatus === 'source' ? 'Visual editor' : 'Edit HTML'}
                    </Button>
                </div>
                {editorStatus === 'source' || editorStatus === 'failed' ? (
                    <Textarea
                        aria-label="Article HTML"
                        className="min-h-96 rounded-none border-0 px-5 py-4 font-mono text-sm"
                        value={value}
                        onChange={(event) => onChange(event.target.value)}
                    />
                ) : (
                    <CKEditor
                        editor={ClassicEditor}
                        config={config}
                        data={value}
                        onReady={(editor) => {
                            setEditor(editor);
                            editor.ui.getEditableElement()?.setAttribute('aria-label', 'Article body');
                            setEditorStatus('ready');
                        }}
                        onError={(error, details) => {
                            console.error('Article editor failed', error);
                            setEditor(null);
                            setPickerOpen(false);

                            if (details.phase === 'initialization' || !details.willEditorRestart) {
                                setEditorStatus('failed');
                            } else {
                                setEditorStatus('loading');
                            }
                        }}
                        onChange={(_event, editor) => onChange(editor.getData())}
                    />
                )}
                {article && editor && editorStatus === 'ready' && <ArticleImageSizeControls editor={editor} />}
                {article && uploadError && <p role="alert" className="px-3 py-2 text-sm text-destructive">{uploadError}</p>}
                {editorStatus === 'ready' && (
                    <div className="flex items-center justify-end gap-4 border-t border-input px-3 py-1.5 text-xs text-muted-foreground">
                        <span>{readingMinutes} min read</span>
                        <span>{wordCount.words.toLocaleString()} words</span>
                        <span>{wordCount.characters.toLocaleString()} characters</span>
                    </div>
                )}
            </div>

            {showMediaPicker && (
                <MediaPickerModal
                    open={pickerOpen}
                    onClose={() => setPickerOpen(false)}
                    onSelect={handleMediaSelect}
                />
            )}
        </>
    );
}

export default RichTextEditor;
