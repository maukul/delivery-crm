<?php

/**
 * Shared components and screens, and the states their showcase stories must show.
 *
 * Component keys are paths under `resources/js/components`; each state is a named export of
 * the `*.stories.ts` file next to the component, named after the state in the design system.
 * Screen keys start with `screens/`; their stories are in `resources/js/stories/screens`.
 *
 * @return array<string, list<string>>
 */
return [
    'form/Checkbox.vue' => ['Default', 'Checked', 'Hover', 'Focus', 'Pressed', 'Disabled', 'Error'],
    'form/ErrorSummary.vue' => ['Default', 'SingleError'],
    'form/FormField.vue' => ['Default', 'Required', 'WithHint', 'Error', 'Computed', 'LongLabel'],
    'form/LookupField.vue' => ['Default', 'TypeMore', 'Loading', 'Results', 'NothingFound', 'LoadError', 'Selected', 'Trashed', 'Disabled', 'Error'],
    'form/NumberInput.vue' => ['Default', 'Currency', 'Hover', 'Focus', 'Pressed', 'Disabled', 'Error', 'Computed'],
    'form/PostalCodesField.vue' => ['Empty', 'Filled', 'WithErrors', 'AtLimit', 'Disabled'],
    'form/RadioGroup.vue' => ['Default', 'Hover', 'Focus', 'Pressed', 'Disabled', 'DisabledOption', 'Error'],
    'form/SelectField.vue' => ['Default', 'Placeholder', 'Hover', 'Focus', 'Pressed', 'Disabled', 'Error'],
    'form/StringListField.vue' => ['Empty', 'Filled', 'WithErrors', 'AtLimit', 'Disabled'],
    'form/Switch.vue' => ['Off', 'On', 'Hover', 'Focus', 'Pressed', 'Disabled', 'Error'],
    'form/TextArea.vue' => ['Default', 'Hover', 'Focus', 'Pressed', 'Disabled', 'Error', 'Computed'],
    'form/TextInput.vue' => ['Default', 'Hover', 'Focus', 'Pressed', 'Disabled', 'Error', 'Computed'],
    'form/TranslationField.vue' => ['Empty', 'Filled', 'Hint', 'WithErrors', 'Counter', 'OverLimit', 'Multiline'],
    'shell/AdminLayout.vue' => ['Default', 'LongTexts', 'LongTextsCollapsed', 'Narrow'],
    'shell/AppFooter.vue' => ['Default'],
    'shell/LocaleSwitcher.vue' => ['Default', 'Open'],
    'shell/Sidebar.vue' => ['Default', 'ActiveInGroup', 'LongLabels', 'Collapsed'],
    'shell/SkipLink.vue' => ['Focus'],
    'shell/ThemeSwitcher.vue' => ['Default', 'Open'],
    'shell/ToastRegion.vue' => ['Stack'],
    'shell/Topbar.vue' => ['Default', 'LongName'],
    'shell/TopProgress.vue' => ['Loading'],
    'templates/AdminPage.vue' => ['Default', 'WithBreadcrumbs', 'WithActions'],
    'templates/ErrorTemplate.vue' => ['NotFound', 'SessionExpired'],
    'templates/FormTemplate.vue' => ['Default', 'WithErrors', 'Saving', 'TransferQuestion'],
    'templates/ListTemplate.vue' => ['Default', 'Sorted', 'WithFilters', 'Loading', 'Empty', 'NothingFound', 'EditOnly', 'ActionMenu', 'MoveToTrashDialog'],
    'templates/TrashTemplate.vue' => ['Default', 'Loading', 'Empty', 'NothingFound', 'OtherLocales', 'RestoreOnly', 'RestoreDialog', 'ForceDeleteDialog'],
    'ui/Accordion.vue' => ['Collapsed', 'Expanded', 'Hover', 'Focus', 'Pressed', 'Disabled'],
    'ui/ActionMenu.vue' => ['Default', 'Open', 'HighlightedItem', 'PressedItem', 'DisabledItem', 'DangerItem'],
    'ui/Banner.vue' => ['Warning', 'Error', 'Info', 'Dismissible'],
    'ui/Breadcrumbs.vue' => ['Default', 'Collapsed', 'LongLabels'],
    'ui/Button.vue' => ['Default', 'Hover', 'Focus', 'Pressed', 'Disabled', 'Loading', 'Compact', 'IconOnly'],
    'ui/ChangeHistory.vue' => ['Empty', 'SeveralEvents', 'LongValues'],
    'ui/Code.vue' => ['Default'],
    'ui/DataTable.vue' => ['Default', 'SortedAscending', 'SortedDescending', 'RowHover', 'RowSelected', 'Loading', 'Empty', 'NothingFound', 'WideScroll'],
    'ui/Dialog.vue' => ['Confirm', 'Irreversible', 'Discard', 'Processing', 'Form'],
    'ui/EmptyState.vue' => ['WithAction', 'WithoutAction'],
    'ui/FilterPanel.vue' => ['NoFilters', 'ActiveFilters', 'LookupFilters'],
    'ui/Formatted.vue' => ['Dates', 'Numbers', 'Money', 'Measures', 'Missing'],
    'ui/Icon.vue' => ['Default', 'Sizes', 'WithLabel', 'AllIcons'],
    'ui/LoadingIndicator.vue' => ['Inline', 'Skeleton'],
    'ui/PageHeader.vue' => ['Default', 'TwoActions', 'ThreeActions', 'LongTitle'],
    'ui/Pagination.vue' => ['Default', 'FirstPage', 'LastPage', 'SinglePage'],
    'ui/Panel.vue' => ['Default', 'WithActions', 'WithFooter', 'Flush'],
    'ui/SearchField.vue' => ['Default', 'WithQuery', 'Focus'],
    'ui/StatusBadge.vue' => ['Tones', 'LongText'],
    'ui/Tabs.vue' => ['Default', 'Hover', 'Focus', 'Pressed', 'WithError', 'Disabled'],
    'ui/Toast.vue' => ['Success', 'Info', 'Warning', 'Error', 'LongText'],
    'ui/Tooltip.vue' => ['Name', 'Explanation'],
    'screens/Dialogs' => ['MoveToTrash', 'ForceDelete', 'Discard', 'Narrow'],
    'screens/Errors' => ['Forbidden', 'NotFound', 'SessionExpired', 'ServerError', 'Maintenance', 'OtherCode', 'Narrow'],
    'screens/Home' => ['Wide', 'Narrow'],
    'screens/Shell' => ['Expanded', 'Collapsed', 'NarrowMenuOpen', 'NarrowMenuClosed'],
    'screens/Toasts' => ['Success', 'Info', 'Warning', 'Error', 'Stack', 'Narrow'],
    'screens/TranslationField' => ['Filled', 'WithErrors', 'Narrow'],
    'screens/Trash' => ['WithData', 'Empty', 'NothingFound', 'ActionRefused', 'Narrow'],
];
