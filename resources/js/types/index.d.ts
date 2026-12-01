/**
 * A supported interface and content locale.
 */
export type Locale = 'uk' | 'ru' | 'en';

/**
 * A translatable value: Ukrainian is required, other locales are optional.
 */
export type Translations = {
    uk: string;
    ru?: string;
    en?: string;
};

/**
 * Props shared with every admin page.
 */
export type SharedProps = {
    app: {
        version: string;
    };
    locale: Locale;
    locales: Locale[];
};
