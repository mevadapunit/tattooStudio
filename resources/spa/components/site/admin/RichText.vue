<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { uploadSiteMedia } from './media-api';

// TinyMCE (self-hosted GPL build in public/spa/site/tinymce), as in tattoome-next components/admin/site-pages/rich-text.tsx.
// "full": paragraphs, headings, lists, tables, images. "inline": one line of formatted text (the outer <p> is removed).
const props = defineProps({
    modelValue: { type: String, default: '' },
    variant: { type: String, default: 'full' },
    height: { type: Number, default: undefined },
    dark: Boolean,
    placeholder: { type: String, default: '' },
});
const emit = defineEmits(['update:modelValue']);
const FONTS =
    'Josefin Sans=Josefin Sans,sans-serif;Yeseva One=Yeseva One,serif;Mulish=Mulish,sans-serif;Open Sans=Open Sans,sans-serif;Roboto=Roboto,sans-serif;Poppins=Poppins,sans-serif;Syne=Syne,sans-serif;Syncopate=Syncopate,sans-serif;Urbanist=Urbanist,sans-serif;Playfair Display=Playfair Display,serif;Abril Fatface=Abril Fatface,serif;Carter One=Carter One,cursive;Orelega One=Orelega One,serif;Roboto Slab=Roboto Slab,serif';
const FONT_CSS =
    'https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@300;400;600;700&family=Yeseva+One&family=Mulish:wght@300;400;600;700&family=Open+Sans&family=Roboto:wght@300;400;700&family=Poppins:wght@300;400;600&family=Playfair+Display:wght@700&family=Roboto+Slab:wght@400;600&display=swap';
const BASE = '/spa/site/tinymce';
const unwrap = (html) => {
    const m = /^<p>([\s\S]*)<\/p>$/.exec(html.trim());
    return m && !/<\/p>/.test(m[1]) ? m[1] : html;
};

let scriptPromise = null;
function loadTiny() {
    if (window.tinymce) return Promise.resolve(window.tinymce);
    scriptPromise ??= new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = `${BASE}/tinymce.min.js`;
        s.referrerPolicy = 'origin';
        s.onload = () => resolve(window.tinymce);
        s.onerror = reject;
        document.head.appendChild(s);
    });
    return scriptPromise;
}

const el = ref(null);
let editor = null;
let last = props.modelValue;
let armed = false;
const inline = props.variant === 'inline';
onMounted(async () => {
    const tinymce = await loadTiny();
    if (!el.value) return;
    const [ed] = await tinymce.init({
        target: el.value,
        base_url: BASE,
        suffix: '.min',
        license_key: 'gpl',
        height: props.height ?? (inline ? 170 : 340),
        menubar: false,
        statusbar: !inline,
        branding: false,
        promotion: false,
        skin: 'oxide-dark',
        content_css: ['dark', FONT_CSS],
        content_style: `body{font-family:'Josefin Sans',sans-serif;font-weight:300;font-size:16px;line-height:1.45;margin:10px 12px;background:${props.dark ? '#141414' : '#1f2024'};color:#f2f2f2} p{margin:0 0 .8em} a{color:#8ab4ff;text-decoration:underline} .mce-content-body[data-mce-placeholder]:not(.mce-visualblocks)::before{color:#8a8a8a}`,
        placeholder: props.placeholder,
        plugins: inline ? 'link code charmap' : 'link lists advlist image table code autolink charmap searchreplace visualblocks wordcount media autoresize',
        toolbar: inline
            ? 'bold italic underline forecolor | fontsize | link removeformat code'
            : 'blocks | bold italic underline strikethrough | forecolor backcolor | fontfamily fontsize lineheight | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media table blockquote hr | removeformat code',
        toolbar_mode: inline ? 'sliding' : 'wrap',
        font_family_formats: FONTS,
        font_size_formats: '12px 13px 14px 15px 16px 18px 20px 22px 24px 28px 32px 36px 40px 48px 56px 64px',
        block_formats: 'Paragraph=p; Heading 2=h2; Heading 3=h3; Heading 4=h4; Heading 5=h5; Heading 1=h1; Preformatted=pre',
        link_default_target: '',
        link_assume_external_targets: 'https',
        convert_urls: false,
        relative_urls: false,
        extended_valid_elements: 'span[*],a[*],i[*],svg[*],path[*],img[*]',
        valid_children: '+a[div|h1|h2|h3|h4|p|span|img]',
        entity_encoding: 'raw',
        min_height: inline ? 140 : 260,
        max_height: inline ? 260 : 720,
        autoresize_bottom_margin: 20,
        image_caption: true,
        image_advtab: true,
        automatic_uploads: true,
        images_upload_handler: async (blob) => (await uploadSiteMedia(new File([blob.blob()], blob.filename(), { type: blob.blob().type }))).url,
        file_picker_types: 'image',
        file_picker_callback: (cb) => {
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/*';
            input.onchange = async () => {
                const f = input.files?.[0];
                if (!f) return;
                const m = await uploadSiteMedia(f);
                cb(m.url, { alt: f.name.replace(/\.[^.]+$/, '') });
            };
            input.click();
        },
        ...(inline ? { forced_root_block: 'p', newline_behavior: 'linebreak' } : {}),
        setup: (ed) => {
            ed.on('init', () => {
                ed.setContent(last ?? '');
                setTimeout(() => (armed = true), 0);
            });
            ed.on('input change undo redo keyup ExecCommand SetContent', () => {
                if (!armed) return;
                const html = ed.getContent();
                const out = inline ? unwrap(html) : html;
                if (out === last) return;
                last = out;
                emit('update:modelValue', out);
            });
        },
    });
    editor = ed;
});
// Outside changes (undo, revision restore) are pushed back in.
watch(
    () => props.modelValue,
    (v) => {
        if (editor && v !== last) {
            last = v;
            armed = false;
            editor.setContent(v ?? '');
            setTimeout(() => (armed = true), 0);
        }
    },
);
onBeforeUnmount(() => {
    editor?.remove();
    editor = null;
});
</script>

<template>
    <div class="overflow-hidden rounded-lg border border-[#3a3b40] bg-[#222f3e]">
        <textarea ref="el" :value="modelValue" class="h-40 w-full bg-transparent p-2 text-sm text-white" />
    </div>
</template>
