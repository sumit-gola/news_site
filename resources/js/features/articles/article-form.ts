export type ArticleFormData = {
    title: string;
    slug: string;
    content: string;
    language: string;
    image_alt: string;
    noindex: string;
    thumbnail: File | null;
    featured_image: File | string;
    use_thumbnail_as_featured: boolean;
    published_at: string;
    category_ids: string[];
    tag_names: string[];
    meta_title: string;
    meta_description: string;
    meta_keywords: string;
    og_image: string;
    canonical_url: string;
};

const DEVANAGARI_MAP: Record<string, string> = {
    'अ': 'a', 'आ': 'aa', 'इ': 'i', 'ई': 'ee', 'उ': 'u', 'ऊ': 'oo',
    'ए': 'e', 'ऐ': 'ai', 'ओ': 'o', 'औ': 'au', 'ऋ': 'ri', 'ॠ': 'ri',
    'ा': 'a', 'ि': 'i', 'ी': 'ee', 'ु': 'u', 'ू': 'oo',
    'े': 'e', 'ै': 'ai', 'ो': 'o', 'ौ': 'au', 'ृ': 'ri',
    'ं': 'n', 'ः': 'h', '्': '', 'ँ': 'n', 'ॅ': 'e',
    'क': 'k', 'ख': 'kh', 'ग': 'g', 'घ': 'gh', 'ङ': 'n',
    'च': 'ch', 'छ': 'chh', 'ज': 'j', 'झ': 'jh', 'ञ': 'n',
    'ट': 't', 'ठ': 'th', 'ड': 'd', 'ढ': 'dh', 'ण': 'n',
    'त': 't', 'थ': 'th', 'द': 'd', 'ध': 'dh', 'न': 'n',
    'प': 'p', 'फ': 'f', 'ब': 'b', 'भ': 'bh', 'म': 'm',
    'य': 'y', 'र': 'r', 'ल': 'l', 'व': 'v', 'श': 'sh',
    'ष': 'sh', 'स': 's', 'ह': 'h', 'ळ': 'l',
    'क्ष': 'ksh', 'त्र': 'tr', 'ज्ञ': 'gya',
    '०': '0', '१': '1', '२': '2', '३': '3', '४': '4',
    '५': '5', '६': '6', '७': '7', '८': '8', '९': '9',
};

const CREATE_DEVANAGARI_MAP: Record<string, string> = {
    ...DEVANAGARI_MAP,
    'अं': 'an',
    'अः': 'ah',
};

function transliterate(text: string, map: Record<string, string>): string {
    let result = '';

    for (let i = 0; i < text.length;) {
        const sequence = text.slice(i, i + 3);

        if (sequence.length === 3 && map[sequence] !== undefined) {
            result += map[sequence];
            i += 3;
        } else {
            result += map[text[i]] ?? text[i];
            i++;
        }
    }

    return result;
}

export function articleSlug(value: string, mode: 'create' | 'edit'): string {
    const map = mode === 'create' ? CREATE_DEVANAGARI_MAP : DEVANAGARI_MAP;
    const processed = /[\u0900-\u097F]/.test(value) ? transliterate(value, map) : value;

    return processed.toLowerCase().trim().replace(/[^a-z0-9\s-]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-');
}
