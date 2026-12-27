import { createI18n } from 'vue-i18n';
import es from '@/locales/es';

const i18n = createI18n({
    legacy: false,
    locale: 'es',
    messages: { es },
});

// 'auth.login.title' and so on: a missing text is a type error, not a blank in the page.
type KeysOf<T, Prefix extends string = ''> = {
    [K in keyof T & string]: T[K] extends string
        ? `${Prefix}${K}`
        : KeysOf<T[K], `${Prefix}${K}.`>;
}[keyof T & string];

export type MessageKey = KeysOf<typeof es>;

export function t(
    key: MessageKey,
    values: Record<string, string | number> = {},
): string {
    return i18n.global.t(key, values);
}
