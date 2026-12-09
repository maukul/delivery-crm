<?php

/**
 * Shared components and the states their showcase stories must show.
 *
 * Keys are paths under `resources/js/components`; each state is a named export of the
 * `*.stories.ts` file next to the component, named after the state in the design system.
 *
 * @return array<string, list<string>>
 */
return [
    'shell/TopProgress.vue' => ['Loading'],
    'ui/Accordion.vue' => ['Collapsed', 'Expanded', 'Hover', 'Focus', 'Pressed', 'Disabled'],
    'ui/ActionMenu.vue' => ['Default', 'Open', 'HighlightedItem'],
    'ui/Button.vue' => ['Default', 'Hover', 'Focus', 'Pressed', 'Disabled', 'Loading', 'Compact', 'IconOnly'],
    'ui/Code.vue' => ['Default'],
    'ui/Formatted.vue' => ['Dates', 'Numbers', 'Money', 'Measures', 'Missing'],
    'ui/Icon.vue' => ['Default', 'Sizes', 'WithLabel', 'AllIcons'],
    'ui/LoadingIndicator.vue' => ['Inline', 'Skeleton'],
    'ui/PageHeader.vue' => ['Default', 'TwoActions', 'ThreeActions', 'LongTitle'],
    'ui/Panel.vue' => ['Default', 'WithActions', 'WithFooter', 'Flush'],
    'ui/Tabs.vue' => ['Default', 'Hover', 'Focus', 'Pressed', 'WithError', 'Disabled'],
    'ui/Tooltip.vue' => ['Name', 'Explanation'],
];
