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
    'ui/Code.vue' => ['Default'],
    'ui/Formatted.vue' => ['Dates', 'Numbers', 'Money', 'Measures', 'Missing'],
    'ui/Icon.vue' => ['Default', 'Sizes', 'WithLabel', 'AllIcons'],
];
