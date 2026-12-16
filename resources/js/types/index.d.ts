import type { IconName } from '../components/ui/icons';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        flashDataType: {
            toasts?: Toast[];
            /**
             * How many records a change of the parent moves along: sent back as `transfer_confirmed`
             * once the staff member confirms.
             */
            transfer?: { count: number };
        };
    }
}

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
 * A one-time message about the result of an action, shown as a toast.
 */
export type Toast = {
    tone: 'success' | 'error' | 'warning' | 'info';
    message: string;
};

/**
 * A menu link as the server resolved it for the current page.
 */
export type MenuItem = {
    type: 'item';
    key: string;
    label: string;
    icon: IconName;
    url: string;
    active: boolean;
};

/**
 * A menu entry that expands into items of one level.
 */
export type MenuGroup = {
    type: 'group';
    key: string;
    label: string;
    icon: IconName;
    active: boolean;
    expanded: boolean;
    items: MenuItem[];
};

/**
 * A titled block of the menu.
 */
export type MenuSection = {
    key: string;
    label: string;
    entries: (MenuItem | MenuGroup)[];
};

/**
 * A level of the breadcrumbs. A menu section has no page, so it has no address.
 */
export type Breadcrumb = {
    label: string;
    url: string | null;
};

/**
 * Props shared with every admin page.
 */
export type SharedProps = {
    app: {
        name: string;
        version: string;
        /**
         * Where the language switcher sends the chosen language.
         */
        localeUrl: string;
    };
    menu: MenuSection[];
    breadcrumbs: Breadcrumb[];
    locale: Locale;
    locales: Locale[];
};
