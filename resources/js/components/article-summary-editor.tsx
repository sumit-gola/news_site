import { CKEditor } from '@ckeditor/ckeditor5-react';
import {
    BlockQuote,
    Bold,
    ClassicEditor,
    Essentials,
    Heading,
    Italic,
    Link,
    List,
    Paragraph,
    RemoveFormat,
    SpecialCharacters,
    SpecialCharactersEssentials,
    Strikethrough,
    Underline,
} from 'ckeditor5';

export const summaryLimit = 300;

const config = {
    licenseKey: 'GPL',
    plugins: [
        Essentials, Paragraph, Heading, Bold, Italic, Underline, Strikethrough,
        Link, List, BlockQuote, RemoveFormat, SpecialCharacters, SpecialCharactersEssentials,
    ],
    menuBar: { isVisible: true },
    toolbar: {
        items: [
            'undo', 'redo', '|', 'heading', '|', 'bold', 'italic', 'underline',
            'strikethrough', 'removeFormat', '|', 'link', 'specialCharacters', '|',
            'bulletedList', 'numberedList', 'blockQuote',
        ],
        shouldNotGroupWhenFull: true,
    },
    placeholder: 'Write a brief summary…',
};

export function summaryFromPlainText(text: string) {
    return text.split(/\r?\n/).map((line) =>
        `<p>${line.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;')}</p>`,
    ).join('');
}

type Props = {
    html: string;
    text: string;
    error?: string;
    onChange: (html: string, text: string) => void;
};

export function ArticleSummaryEditor({ html, text, error, onChange }: Props) {
    const length = Array.from(text).length;

    return (
        <>
            <div id="article-summary-label" className="mb-1 text-xs font-medium">Excerpt / Summary</div>
            <div className="ckeditor-shell overflow-hidden rounded-md border border-input bg-background [--editor-min-height:9rem] [--editor-padding:1rem]">
                <CKEditor
                    editor={ClassicEditor}
                    config={config}
                    data={html}
                    onReady={(editor) => {
                        const editable = editor.ui.getEditableElement();
                        editable?.setAttribute('aria-labelledby', 'article-summary-label');
                        editable?.setAttribute('aria-describedby', 'article-summary-feedback');
                    }}
                    onChange={(_event, editor) => {
                        const markup = editor.getData();
                        const { body } = new DOMParser().parseFromString(markup, 'text/html');
                        body.querySelectorAll('p, h1, h2, h3, h4, h5, h6, li, br').forEach((element) => element.after(' '));
                        onChange(markup, (body.textContent ?? '').replace(/\s+/gu, ' ').trim());
                    }}
                />
            </div>
            <div id="article-summary-feedback" className="mt-1 flex justify-between text-[11px]">
                <p className="text-destructive" aria-live="polite">
                    {length > summaryLimit ? `Keep the summary within ${summaryLimit} characters.` : error}
                </p>
                <span className="text-muted-foreground tabular-nums">{length}/{summaryLimit}</span>
            </div>
        </>
    );
}
