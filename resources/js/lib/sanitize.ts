import DOMPurify from 'dompurify';

const SAFE_URI_REGEX = /^(?:(?:https?|mailto|tel):|[/#])/i;

/**
 * Validate external/internal URLs before binding to href attributes.
 */
export function sanitizeUrl(
    url: string | null | undefined,
    fallback = '#',
): string {
    if (!url) {
        return fallback;
    }

    const trimmed = url.trim();
    if (!trimmed || !SAFE_URI_REGEX.test(trimmed)) {
        return fallback;
    }

    return trimmed;
}

/**
 * Sanitize rich HTML content from CMS/Quill before rendering with v-html.
 * SSR-safe fallback strips dangerous tags and inline event handlers when DOM is unavailable.
 */
export function sanitizeHtml(dirty: string | null | undefined): string {
    if (!dirty) {
        return '';
    }

    if (typeof window === 'undefined') {
        return dirty
            .replace(/<script[\s\S]*?>[\s\S]*?<\/script>/gi, '')
            .replace(/<style[\s\S]*?>[\s\S]*?<\/style>/gi, '')
            .replace(/<iframe[\s\S]*?>[\s\S]*?<\/iframe>/gi, '')
            .replace(/<object[\s\S]*?>[\s\S]*?<\/object>/gi, '')
            .replace(/<svg[\s\S]*?>[\s\S]*?<\/svg>/gi, '')
            .replace(/<math[\s\S]*?>[\s\S]*?<\/math>/gi, '')
            .replace(/<\/?(?:embed|form|input|base|meta)[\s\S]*?>/gi, '')
            .replace(/\son[a-z]+\s*=\s*("[^"]*"|'[^']*'|[^\s>]+)/gi, '')
            .replace(/(?:javascript|vbscript|data\s*:\s*text\/html)\s*:/gi, '');
    }

    return DOMPurify.sanitize(dirty, {
        USE_PROFILES: { html: true },
        ALLOWED_URI_REGEXP: SAFE_URI_REGEX,
        FORBID_TAGS: [
            'script',
            'style',
            'iframe',
            'object',
            'embed',
            'form',
            'input',
            'svg',
            'math',
            'base',
        ],
        FORBID_ATTR: [
            'onerror',
            'onload',
            'onclick',
            'onmouseover',
            'onfocus',
            'formaction',
        ],
    });
}
