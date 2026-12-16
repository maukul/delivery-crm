import type { Meta, StoryObj } from '@storybook/vue3-vite';
import ChangeHistory, { type HistoryEvent } from './ChangeHistory.vue';
import Panel from './Panel.vue';

const meta: Meta<typeof ChangeHistory> = {
    title: 'Components/ChangeHistory',
    component: ChangeHistory,
};

export default meta;

type Story = StoryObj<typeof ChangeHistory>;

function inPanel(events: HistoryEvent[]) {
    return () => ({
        components: { ChangeHistory, Panel },
        setup: () => ({ events }),
        template: `
            <div class='w-(--layout-dialog-md)'>
                <Panel title='Історія змін'>
                    <ChangeHistory :events='events' />
                </Panel>
            </div>
        `,
    });
}

export const Empty: Story = {
    render: inPanel([]),
};

export const SeveralEvents: Story = {
    render: inPanel([
        {
            id: 5,
            event: 'restored',
            at: '2026-12-16T09:40:00+02:00',
            author: 'Олена Коваль',
            changes: [],
        },
        {
            id: 4,
            event: 'deleted',
            at: '2026-12-15T18:05:00+02:00',
            author: 'Олена Коваль',
            changes: [],
        },
        {
            id: 3,
            event: 'updated',
            at: '2026-12-15T17:58:00+02:00',
            author: 'Олена Коваль',
            changes: [
                { field: 'Область', old: 'Київська', new: 'Чернігівська' },
                { field: 'Основний індекс', old: '07400', new: '07401' },
            ],
        },
        {
            id: 1,
            event: 'created',
            at: '2026-12-14T10:00:00+02:00',
            author: 'система',
            changes: [
                { field: 'Назва', old: null, new: 'Бровари' },
                { field: 'Країна', old: null, new: 'Україна (UA)' },
                { field: 'Альтернативні назви', old: null, new: null },
            ],
        },
    ]),
};

export const LongValues: Story = {
    render: inPanel([
        {
            id: 2,
            event: 'updated',
            at: '2026-12-16T11:20:00+02:00',
            author: 'Олександра-Вікторія Шевченко-Квітка-Основ’яненко',
            changes: [
                {
                    field: 'Альтернативні назви',
                    old: 'Бровари, Броварі, Бровари-місто',
                    new: 'Бровари, Броварі, Бровари-місто, Броварська міська територіальна громада, Бровари (Броварський район, Київська область)',
                },
                {
                    field: 'Поштові індекси',
                    old: '07400, 07401, 07402, 07403',
                    new: '07400, 07401, 07402, 07403, 07404, 07405, 07406, 07407, 07408, 07409, 07410',
                },
            ],
        },
    ]),
};
