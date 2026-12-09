import type { Meta, StoryObj } from '@storybook/vue3-vite';
import Button from './Button.vue';
import Tooltip from './Tooltip.vue';

const meta: Meta<typeof Tooltip> = {
    title: 'Components/Tooltip',
    component: Tooltip,
};

export default meta;

type Story = StoryObj<typeof Tooltip>;

export const Name: Story = {
    render: () => ({
        components: { Button, Tooltip },
        template: `
            <div class="p-12">
                <Tooltip text="Перенести в кошик" default-open>
                    <Button variant="quiet" icon="trash-2" aria-label="Перенести в кошик" />
                </Tooltip>
            </div>
        `,
    }),
};

export const Explanation: Story = {
    render: () => ({
        components: { Tooltip },
        template: `
            <div class="p-12 text-body text-text">
                <Tooltip text="Авіаційна вантажна накладна (Air Waybill): номер відправлення в перевізника" side="bottom" default-open>
                    <abbr tabindex="0" class="focus-ring rounded-xs underline decoration-dotted">AWB</abbr>
                </Tooltip>
            </div>
        `,
    }),
};
