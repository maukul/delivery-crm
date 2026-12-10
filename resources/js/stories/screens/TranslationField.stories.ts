import { useForm } from '@inertiajs/vue3';
import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { computed, watchEffect } from 'vue';
import { localized, narrow, screenViewports, wide } from '../../../../.storybook/helpers/screens';
import { useLongShellTexts } from '../../../../.storybook/helpers/shell';
import TranslationField from '../../components/form/TranslationField.vue';
import AdminLayout from '../../components/shell/AdminLayout.vue';
import FormTemplate from '../../components/templates/FormTemplate.vue';
import Panel from '../../components/ui/Panel.vue';
import type { Locale } from '../../types';

type Name = Partial<Record<Locale, string>>;

/**
 * Sample texts of the form: the page, the field and the server's errors for the missing languages.
 */
const texts = {
    uk: {
        title: 'Редагування: Кам’янець-Подільський',
        group: 'Основне',
        label: 'Назва',
        description: 'Опис',
        errors: { ru: 'Поле Назва (російська) є обов\'язковим для заповнення.', en: 'Поле Назва (англійська) є обов\'язковим для заповнення.' },
    },
    ru: {
        title: 'Редактирование: Каменец-Подольский',
        group: 'Основное',
        label: 'Название',
        description: 'Описание',
        errors: { ru: 'Поле Название (русский) обязательно.', en: 'Поле Название (английский) обязательно.' },
    },
    en: {
        title: 'Edit: Kamianets-Podilskyi',
        group: 'Main',
        label: 'Name',
        description: 'Description',
        errors: { ru: 'The Name (Russian) field is required.', en: 'The Name (English) field is required.' },
    },
};

/**
 * A form in the admin frame with a translated name and a translated multi-line description.
 */
function form(name: Name, withErrors: boolean) {
    return () => ({
        components: { AdminLayout, FormTemplate, Panel, TranslationField },
        setup: () => {
            useLongShellTexts();

            const page = localized(texts);
            const data = useForm({ name, description: { uk: 'Відділення приймає посилки до 30 кг.\nПрацює без вихідних.' } as Name });

            watchEffect(() => {
                data.errors = withErrors ? { 'name.ru': page.value.errors.ru, 'name.en': page.value.errors.en } : {};
            });

            return { page, form: data, breadcrumbs: computed(() => [{ label: page.value.title }]) };
        },
        template: `
            <AdminLayout>
                <FormTemplate :title="page.title" :breadcrumbs="breadcrumbs" :form="form" method="put" action="/admin/cities/1" list-url="/admin/cities">
                    <Panel :title="page.group">
                        <div class="flex flex-col gap-4">
                            <TranslationField v-model="form.name" name="name" :label="page.label" :required="['uk', 'ru', 'en']" :max-length="255" :errors="form.errors" />
                            <TranslationField v-model="form.description" name="description" :label="page.description" :required="['uk']" multiline :errors="form.errors" />
                        </div>
                    </Panel>
                </FormTemplate>
            </AdminLayout>
        `,
    });
}

const meta: Meta = {
    title: 'Screens/TranslationField',
    parameters: { layout: 'fullscreen', ...screenViewports },
    globals: wide,
};

export default meta;

type Story = StoryObj;

export const Filled: Story = { render: form({ uk: 'Кам’янець-Подільський', ru: 'Каменец-Подольский', en: 'Kamianets-Podilskyi' }, false) };

/**
 * The server refused two missing languages: their tabs are marked, the first one is open.
 */
export const WithErrors: Story = { render: form({ uk: 'Кам’янець-Подільський' }, true) };

export const Narrow: Story = { globals: narrow, render: form({ uk: 'Кам’янець-Подільський' }, true) };
