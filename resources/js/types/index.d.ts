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
 * A one-time message about the result of the previous action.
 */
export type FlashMessage = {
    type: 'success' | 'error';
    message: string;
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
    flash: FlashMessage | null;
};
