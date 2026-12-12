/**
 * CKEditor 5 cho admin Filament (field App\Filament\Forms\Components\CkEditor).
 *
 * - Giấy phép: CKEditor 5 dùng miễn phí theo GPL (licenseKey: 'GPL'), tự host qua npm/Vite.
 * - Nút "Chèn ảnh từ thư viện": mở popup thư viện media dùng chung, ảnh không upload riêng.
 * - Script nạp kiểu module (có thể chạy sau Alpine), nên field gọi window.mountCkeditor()
 *   hoặc chờ sự kiện "ckeditor:ready".
 */
import {
    Alignment,
    Autoformat,
    AutoLink,
    BlockQuote,
    Bold,
    ButtonView,
    ClassicEditor,
    Essentials,
    FontBackgroundColor,
    FontColor,
    FontSize,
    Heading,
    HorizontalLine,
    ImageBlock,
    ImageCaption,
    ImageInline,
    ImageResize,
    ImageStyle,
    ImageTextAlternative,
    ImageToolbar,
    Indent,
    Italic,
    Link,
    LinkImage,
    List,
    MediaEmbed,
    Paragraph,
    PasteFromOffice,
    Plugin,
    RemoveFormat,
    SourceEditing,
    Strikethrough,
    Table,
    TableCellProperties,
    TableProperties,
    TableToolbar,
    Underline,
} from 'ckeditor5';
import translations from 'ckeditor5/translations/vi.js';
import 'ckeditor5/ckeditor5.css';
import '../css/ckeditor.css';

/** Bảng màu chữ / nền chữ (vẫn có ô chọn màu bất kỳ). */
const PALETTE = [
    { color: '#000000', label: 'Đen' },
    { color: '#4b5563', label: 'Xám đậm' },
    { color: '#9ca3af', label: 'Xám' },
    { color: '#e5e7eb', label: 'Xám nhạt' },
    { color: '#ffffff', label: 'Trắng', hasBorder: true },
    { color: '#7c2d12', label: 'Nâu' },
    { color: '#dc2626', label: 'Đỏ' },
    { color: '#ea580c', label: 'Cam' },
    { color: '#d97706', label: 'Vàng cam' },
    { color: '#facc15', label: 'Vàng' },
    { color: '#16a34a', label: 'Xanh lá' },
    { color: '#0d9488', label: 'Xanh ngọc' },
    { color: '#2563eb', label: 'Xanh dương' },
    { color: '#1e3a8a', label: 'Xanh navy' },
    { color: '#7c3aed', label: 'Tím' },
    { color: '#db2777', label: 'Hồng' },
    { color: '#fef3c7', label: 'Vàng nhạt' },
    { color: '#dcfce7', label: 'Xanh lá nhạt' },
];

const IMAGE_ICON =
    '<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M6.91 10.54c.26-.23.64-.21.88.03l3.36 3.14 2.23-2.06a.64.64 0 0 1 .87 0l2.52 2.97V4.5H3.2v10.12l3.71-4.08zm10.27-7.51c.6 0 1.09.47 1.09 1.05v11.84c0 .59-.49 1.06-1.09 1.06H2.79c-.6 0-1.09-.47-1.09-1.06V4.08c0-.58.49-1.05 1.1-1.05h14.38zm-5.22 5.56a1.96 1.96 0 1 1 3.4-1.96 1.96 1.96 0 0 1-3.4 1.96z"/></svg>';

/**
 * Nút thanh công cụ: chèn (nhiều) ảnh từ thư viện media.
 */
class MediaLibraryImage extends Plugin {
    static get pluginName() {
        return 'MediaLibraryImage';
    }

    init() {
        const editor = this.editor;

        editor.ui.componentFactory.add('mediaLibraryImage', (locale) => {
            const button = new ButtonView(locale);

            button.set({
                label: 'Chèn ảnh từ thư viện',
                icon: IMAGE_ICON,
                tooltip: true,
            });

            button.on('execute', () => {
                const options = editor.config.get('mediaLibrary') ?? {};

                window.Livewire?.dispatch('open-media-library', {
                    ownerId: options.ownerId,
                    statePath: options.statePath,
                    multiple: true,
                    accept: 'image',
                    selected: [],
                });
            });

            return button;
        });
    }
}

function insertImages(editor, items) {
    const images = items.filter((item) => item.is_image && item.insert_url);

    if (! images.length) {
        return;
    }

    editor.model.change((writer) => {
        images.forEach((item) => {
            const image = writer.createElement('imageBlock', {
                src: item.insert_url,
                alt: item.alt ?? '',
            });

            editor.model.insertContent(image, editor.model.document.selection);
            writer.setSelection(image, 'after');
        });
    });

    editor.editing.view.focus();
}

/**
 * Gắn CKEditor vào phần tử, đồng bộ HTML với state Livewire.
 *
 * @param {HTMLElement} element
 * @param {{ initial: string, ownerId: string, statePath: string, placeholder?: string, onChange: (html: string) => void }} options
 */
async function mountCkeditor(element, options) {
    const editor = await ClassicEditor.create(element, {
        licenseKey: 'GPL',
        language: 'vi',
        translations: [translations],
        initialData: options.initial ?? '',
        placeholder: options.placeholder ?? '',
        plugins: [
            Essentials, Paragraph, Heading, Autoformat, PasteFromOffice, RemoveFormat,
            Bold, Italic, Underline, Strikethrough, FontColor, FontBackgroundColor, FontSize,
            Link, AutoLink, LinkImage,
            List, Indent, BlockQuote, Alignment, HorizontalLine,
            Table, TableToolbar, TableProperties, TableCellProperties,
            ImageBlock, ImageInline, ImageToolbar, ImageCaption, ImageStyle, ImageResize, ImageTextAlternative,
            MediaEmbed, SourceEditing, MediaLibraryImage,
        ],
        toolbar: {
            items: [
                'undo', 'redo', '|',
                'heading', '|',
                'bold', 'italic', 'underline', 'strikethrough', '|',
                'fontColor', 'fontBackgroundColor', 'fontSize', 'removeFormat', '|',
                'link', 'mediaLibraryImage', 'insertTable', 'mediaEmbed', 'blockQuote', 'horizontalLine', '|',
                'alignment', 'bulletedList', 'numberedList', 'outdent', 'indent', '|',
                'sourceEditing',
            ],
            shouldNotGroupWhenFull: false,
        },
        heading: {
            options: [
                { model: 'paragraph', title: 'Đoạn văn', class: 'ck-heading_paragraph' },
                { model: 'heading2', view: 'h2', title: 'Tiêu đề H2', class: 'ck-heading_heading2' },
                { model: 'heading3', view: 'h3', title: 'Tiêu đề H3', class: 'ck-heading_heading3' },
                { model: 'heading4', view: 'h4', title: 'Tiêu đề H4', class: 'ck-heading_heading4' },
            ],
        },
        image: {
            toolbar: [
                'imageTextAlternative', 'toggleImageCaption', '|',
                'imageStyle:inline', 'imageStyle:block', 'imageStyle:side', '|',
                'linkImage',
            ],
        },
        table: {
            contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells', 'tableProperties', 'tableCellProperties'],
        },
        fontColor: {
            colors: PALETTE,
            columns: 6,
            colorPicker: { format: 'hex' },
            documentColors: 6,
        },
        fontBackgroundColor: {
            colors: PALETTE,
            columns: 6,
            colorPicker: { format: 'hex' },
            documentColors: 6,
        },
        fontSize: {
            options: ['small', 'default', 'big', 'huge'],
        },
        link: {
            addTargetToExternalLinks: true,
            defaultProtocol: 'https://',
        },
        // Lưu luôn iframe (YouTube…) vào HTML để trang public hiển thị được ngay.
        mediaEmbed: {
            previewsInData: true,
        },
        mediaLibrary: {
            ownerId: options.ownerId,
            statePath: options.statePath,
        },
    });

    let timer = null;

    editor.model.document.on('change:data', () => {
        clearTimeout(timer);
        timer = setTimeout(() => options.onChange(editor.getData()), 300);
    });

    // Lưu ngay khi rời khỏi ô soạn thảo (tránh mất chữ nếu bấm Lưu thật nhanh).
    editor.ui.focusTracker.on('change:isFocused', (event, name, isFocused) => {
        if (! isFocused) {
            clearTimeout(timer);
            options.onChange(editor.getData());
        }
    });

    const onPicked = (event) => {
        const detail = event.detail ?? {};

        if (detail.ownerId === options.ownerId && detail.statePath === options.statePath) {
            insertImages(editor, detail.items ?? []);
        }
    };

    window.addEventListener('media-library-picked', onPicked);

    editor.on('destroy', () => window.removeEventListener('media-library-picked', onPicked));

    return editor;
}

window.mountCkeditor = mountCkeditor;
window.dispatchEvent(new CustomEvent('ckeditor:ready'));
