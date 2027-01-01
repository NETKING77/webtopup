import { en } from './en';
import { id } from './id';

export type Locale = 'id' | 'en';

export const messages = {
    id,
    en,
} as const;

type DotNestedKeys<T, Prefix extends string = ''> = {
    [K in keyof T & string]: T[K] extends Record<string, unknown>
        ? DotNestedKeys<T[K], `${Prefix}${K}.`>
        : `${Prefix}${K}`;
}[keyof T & string];

export type TranslationKey = DotNestedKeys<typeof id>;

export function resolveTranslation(
    locale: Locale,
    key: TranslationKey,
    params?: Record<string, string | number>,
): string {
    const segments = key.split('.');
    let current: unknown = messages[locale];

    for (const segment of segments) {
        if (current && typeof current === 'object' && segment in current) {
            current = (current as Record<string, unknown>)[segment];
        } else {
            current = undefined;
            break;
        }
    }

    if (typeof current !== 'string') {
        let fallback: unknown = messages.id;
        for (const segment of segments) {
            if (
                fallback &&
                typeof fallback === 'object' &&
                segment in fallback
            ) {
                fallback = (fallback as Record<string, unknown>)[segment];
            } else {
                fallback = key;
                break;
            }
        }
        current = typeof fallback === 'string' ? fallback : key;
    }

    if (!params) {
        return current as string;
    }

    return (current as string).replace(/\{(\w+)\}/g, (match, token) =>
        token in params ? String(params[token]) : match,
    );
}
