<?php

namespace App\Support\Admin\Menu;

/**
 * The menu one staff member sees on one page, ready for the page props.
 *
 * @phpstan-type ResolvedItem array{type: 'item', key: string, label: string, icon: string, url: string, active: bool}
 * @phpstan-type ResolvedGroup array{type: 'group', key: string, label: string, icon: string, active: bool, expanded: bool, items: list<ResolvedItem>}
 * @phpstan-type ResolvedSection array{key: string, label: string, entries: list<ResolvedItem|ResolvedGroup>}
 * @phpstan-type Breadcrumb array{label: string, url: string|null}
 */
final readonly class ResolvedMenu
{
    /**
     * @param  list<ResolvedSection>  $sections  visible sections with translated labels
     * @param  list<Breadcrumb>  $breadcrumbs  home, the section and the active item; empty on home
     */
    public function __construct(
        public array $sections,
        public array $breadcrumbs,
    ) {}
}
