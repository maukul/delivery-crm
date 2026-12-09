import type { Meta, StoryObj } from '@storybook/vue3-vite';
import Button from './Button.vue';
import Panel from './Panel.vue';

const meta: Meta<typeof Panel> = {
    title: 'Components/Panel',
    component: Panel,
};

export default meta;

type Story = StoryObj<typeof Panel>;

export const Default: Story = {
    render: () => ({
        components: { Panel },
        template: `
            <div class="w-(--layout-dialog-md)">
                <Panel title="Адреса">
                    <p class="text-body text-text">Київ, вул. Хрещатик, 1</p>
                </Panel>
            </div>
        `,
    }),
};

export const WithActions: Story = {
    render: () => ({
        components: { Panel, Button },
        template: `
            <div class="w-(--layout-dialog-md)">
                <Panel title="Контакти">
                    <template #actions><Button variant="quiet" size="compact" icon="pencil">Редагувати</Button></template>
                    <p class="text-body text-text">+380 44 000 00 00</p>
                </Panel>
            </div>
        `,
    }),
};

export const WithFooter: Story = {
    render: () => ({
        components: { Panel, Button },
        template: `
            <div class="w-(--layout-dialog-md)">
                <Panel title="Митні дані">
                    <p class="text-body text-text">Опис вмісту відправлення.</p>
                    <template #footer>
                        <Button>Скасувати</Button>
                        <Button variant="primary">Зберегти</Button>
                    </template>
                </Panel>
            </div>
        `,
    }),
};

export const Flush: Story = {
    render: () => ({
        components: { Panel },
        template: `
            <div class="w-(--layout-dialog-md)">
                <Panel title="Записи" flush>
                    <ul class="divide-y divide-border text-body text-text">
                        <li class="px-4 py-2">Україна</li>
                        <li class="px-4 py-2">Польща</li>
                    </ul>
                </Panel>
            </div>
        `,
    }),
};
