import type { Meta, StoryObj } from '@storybook/vue3-vite';
import { ref } from 'vue';
import Accordion, { type AccordionSection } from './Accordion.vue';

const sections: AccordionSection[] = [
    { value: 'customs', title: 'Митні дані' },
    { value: 'services', title: 'Додаткові послуги' },
    { value: 'notes', title: 'Примітки' },
];

function story(items: AccordionSection[], open: string[] = []) {
    return () => ({
        components: { Accordion },
        setup: () => ({ items, open: ref(open) }),
        template: `
            <div class="w-(--layout-dialog-md)">
                <Accordion v-model="open" :sections="items">
                    <template #section="{ section }">Поля розділу «{{ section.title }}».</template>
                </Accordion>
            </div>
        `,
    });
}

const meta: Meta<typeof Accordion> = {
    title: 'Components/Accordion',
    component: Accordion,
};

export default meta;

type Story = StoryObj<typeof Accordion>;

export const Collapsed: Story = { render: story(sections) };

export const Expanded: Story = { render: story(sections, ['customs', 'notes']) };

export const Hover: Story = { render: story(sections), parameters: { pseudo: { hover: ['h3 button'] } } };

export const Focus: Story = { render: story(sections), parameters: { pseudo: { focusVisible: ['h3 button'] } } };

export const Pressed: Story = { render: story(sections), parameters: { pseudo: { active: ['h3 button'] } } };

export const Disabled: Story = { render: story([sections[0], { ...sections[1], disabled: true }, sections[2]]) };
