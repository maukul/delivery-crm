import { useForm } from '@inertiajs/vue3';
import type { Meta, StoryObj } from '@storybook/vue3-vite';
import FormField from '../form/FormField.vue';
import NumberInput from '../form/NumberInput.vue';
import TextInput from '../form/TextInput.vue';
import TranslationField from '../form/TranslationField.vue';
import Panel from '../ui/Panel.vue';
import FormTemplate from './FormTemplate.vue';

type CityForm = {
    name: { uk?: string; ru?: string; en?: string };
    code: string;
    population: number | null;
};

/**
 * A city form with a translated name, a code and a number, in the given state.
 */
function story(state: { errors?: Record<string, string>; processing?: boolean; values?: Partial<CityForm>; transferCount?: number } = {}) {
    return () => ({
        components: { FormTemplate, FormField, TextInput, NumberInput, TranslationField, Panel },
        setup: () => {
            const form = useForm({ name: { uk: 'Київ', ru: 'Киев' }, code: 'KYV', population: 2_950_000, ...state.values });

            form.errors = state.errors ?? {};
            form.processing = state.processing ?? false;

            return { form, transferCount: state.transferCount };
        },
        template: `
            <FormTemplate
                title="Редагування: Київ"
                :breadcrumbs="[{ label: 'Редагування: Київ' }]"
                :form="form"
                method="put"
                action="/admin/cities/1"
                list-url="/admin/cities"
                :default-transfer-count="transferCount"
            >
                <Panel title="Основне">
                    <div class="flex flex-col gap-4">
                        <TranslationField v-model="form.name" name="name" label="Назва" :required="['uk', 'en']" :max-length="255" :errors="form.errors" />
                        <FormField id="field-code" label="Код" required :error="form.errors.code">
                            <TextInput v-model="form.code" />
                        </FormField>
                        <FormField id="field-population" label="Населення" :error="form.errors.population">
                            <NumberInput v-model="form.population" />
                        </FormField>
                    </div>
                </Panel>
            </FormTemplate>
        `,
    });
}

const meta: Meta<typeof FormTemplate> = {
    title: 'Templates/FormTemplate',
    component: FormTemplate,
};

export default meta;

type Story = StoryObj<typeof FormTemplate>;

export const Default: Story = { render: story() };

/**
 * A rejected save: the summary on top leads to each field, and the errors stay under the fields.
 */
export const WithErrors: Story = {
    render: story({
        values: { code: '' },
        errors: {
            'name.en': 'Поле «Назва (англійська)» обов’язкове.',
            code: 'Поле «Код» обов’язкове.',
        },
    }),
};

/**
 * Saving in progress: «Save» shows it and ignores more presses.
 */
export const Saving: Story = { render: story({ processing: true }) };

/**
 * A new parent moves the children along: the form asks first, names what and how many, and saves
 * only after the confirmation.
 */
export const TransferQuestion: Story = {
    render: story({
        errors: { transfer: 'Разом із записом буде перенесено: 40 населених пунктів. Перенести?' },
        transferCount: 40,
    }),
};
