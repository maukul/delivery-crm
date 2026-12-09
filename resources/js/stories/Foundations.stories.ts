import type { Meta, StoryObj } from '@storybook/vue3-vite';

const surfaces = ['page', 'surface', 'surface-raised', 'surface-muted'];
const texts = ['text', 'text-muted', 'text-disabled'];

const meta: Meta = {
    title: 'Foundations/Colours',
};

export default meta;

export const Surfaces: StoryObj = {
    render: () => ({
        setup: () => ({ surfaces, texts }),
        template: `
            <div class="flex flex-col gap-4 bg-page p-6 text-text">
                <div v-for="surface in surfaces" :key="surface" class="rounded-md border border-border p-4" :style="{ background: 'var(--color-' + surface + ')' }">
                    <code class="font-mono text-mono">--color-{{ surface }}</code>
                    <p v-for="text in texts" :key="text" :style="{ color: 'var(--color-' + text + ')' }">--color-{{ text }}</p>
                </div>
            </div>
        `,
    }),
};
