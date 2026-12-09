import type { Meta, StoryObj } from '@storybook/vue3-vite';
import Formatted from './Formatted.vue';

const meta: Meta<typeof Formatted> = {
    title: 'Components/Formatted',
    component: Formatted,
};

export default meta;

type Story = StoryObj<typeof Formatted>;

function list(template: string) {
    return () => ({
        components: { Formatted },
        template: `<dl class="grid grid-cols-2 gap-2 text-body text-text">${template}</dl>`,
    });
}

export const Dates: Story = {
    render: list(`
        <dt>2026-12-03</dt><dd><Formatted kind="date" value="2026-12-03" /></dd>
        <dt>2026-12-03T12:05:00Z</dt><dd><Formatted kind="datetime" value="2026-12-03T12:05:00Z" /></dd>
        <dt>2026-07-03T11:05:00Z</dt><dd><Formatted kind="datetime" value="2026-07-03T11:05:00Z" /></dd>
    `),
};

export const Numbers: Story = {
    render: list(`
        <dt>1234.56</dt><dd><Formatted kind="number" :value="1234.56" /></dd>
        <dt>-1234.5</dt><dd><Formatted kind="number" :value="-1234.5" /></dd>
        <dt>0</dt><dd><Formatted kind="number" :value="0" /></dd>
    `),
};

export const Money: Story = {
    render: list(`
        <dt>1234.56 UAH</dt><dd><Formatted kind="money" :value="1234.56" currency="UAH" /></dd>
        <dt>-1234.5 UAH</dt><dd><Formatted kind="money" :value="-1234.5" currency="UAH" /></dd>
        <dt>1234.56 USD</dt><dd><Formatted kind="money" :value="1234.56" currency="USD" /></dd>
    `),
};

export const Measures: Story = {
    render: list(`
        <dt>12.500 kg</dt><dd><Formatted kind="measure" value="12.500" unit="kg" /></dd>
        <dt>40 cm</dt><dd><Formatted kind="measure" :value="40" unit="cm" /></dd>
        <dt>0.125 m3</dt><dd><Formatted kind="measure" :value="0.125" unit="m3" /></dd>
    `),
};

export const Missing: Story = {
    render: list(`
        <dt>null</dt><dd><Formatted kind="datetime" :value="null" /></dd>
        <dt>''</dt><dd><Formatted kind="number" value="" /></dd>
    `),
};
