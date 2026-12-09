import type { Preview } from '@storybook/vue3-vite';
import { TooltipProvider } from 'reka-ui';
import '../resources/css/app.css';
import { applyTheme, type ThemeChoice } from '../resources/js/lib/theme';
import type { Locale } from '../resources/js/types';
import { page } from './mocks/inertia';

const preview: Preview = {
    globalTypes: {
        theme: {
            description: 'Theme',
            toolbar: {
                icon: 'mirror',
                items: [
                    { value: 'light', title: 'Light' },
                    { value: 'dark', title: 'Dark' },
                    { value: 'system', title: 'System' },
                ],
                dynamicTitle: true,
            },
        },
        locale: {
            description: 'Interface language',
            toolbar: {
                icon: 'globe',
                items: [
                    { value: 'uk', title: 'Українська' },
                    { value: 'ru', title: 'Русский' },
                    { value: 'en', title: 'English' },
                ],
                dynamicTitle: true,
            },
        },
    },
    initialGlobals: {
        theme: 'light',
        locale: 'uk',
    },
    decorators: [
        (story, context) => {
            const locale = context.globals.locale as Locale;

            applyTheme(context.globals.theme as ThemeChoice);
            document.documentElement.lang = locale;
            page.props.locale = locale;

            return {
                components: { story, TooltipProvider },
                template: '<TooltipProvider :delay-duration="300"><story /></TooltipProvider>',
            };
        },
    ],
};

export default preview;
