import type { Meta, StoryObj } from '@storybook/vue3-vite';
import Button from './Button.vue';

const meta: Meta<typeof Button> = {
    title: 'Components/Button',
    component: Button,
};

export default meta;

type Story = StoryObj<typeof Button>;

/**
 * Every variant side by side, with the same extra props.
 */
function variants(props: Record<string, unknown> = {}) {
    return () => ({
        components: { Button },
        setup: () => ({ props }),
        template: `
            <div class="flex flex-wrap items-center gap-3">
                <Button v-bind="props" variant="primary">Зберегти</Button>
                <Button v-bind="props" variant="secondary">Скасувати</Button>
                <Button v-bind="props" variant="quiet" icon="pencil">Редагувати</Button>
                <Button v-bind="props" variant="danger" icon="trash-2">Видалити остаточно</Button>
            </div>
        `,
    });
}

export const Default: Story = { render: variants() };

export const Hover: Story = { render: variants(), parameters: { pseudo: { hover: ['button'] } } };

export const Focus: Story = { render: variants(), parameters: { pseudo: { focusVisible: ['button'] } } };

export const Pressed: Story = { render: variants(), parameters: { pseudo: { active: ['button'] } } };

export const Disabled: Story = { render: variants({ disabled: true }) };

export const Loading: Story = { render: variants({ loading: true, loadingText: 'Збереження…' }) };

export const Compact: Story = { render: variants({ size: 'compact' }) };

export const IconOnly: Story = {
    render: () => ({
        components: { Button },
        template: `
            <div class="flex items-center gap-3">
                <Button variant="quiet" icon="pencil" label="Редагувати" />
                <Button variant="quiet" icon="trash-2" label="Перенести в кошик" />
                <Button variant="quiet" size="compact" icon="ellipsis" label="Ще" />
            </div>
        `,
    }),
};
