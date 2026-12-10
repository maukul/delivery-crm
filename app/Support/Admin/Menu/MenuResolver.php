<?php

namespace App\Support\Admin\Menu;

use App\Support\Admin\PermissionChecker;
use Illuminate\Http\Request;

/**
 * Works out which menu entries a staff member sees and which one is active.
 *
 * @phpstan-import-type ResolvedItem from ResolvedMenu
 * @phpstan-import-type ResolvedGroup from ResolvedMenu
 * @phpstan-import-type ResolvedSection from ResolvedMenu
 * @phpstan-import-type Breadcrumb from ResolvedMenu
 */
final readonly class MenuResolver
{
    private const string HOME_ROUTE = 'admin.home';

    public function __construct(private MenuRegistry $registry) {}

    public function resolve(Request $request, PermissionChecker $can): ResolvedMenu
    {
        $sections = $this->visibleSections($can);
        $active = $this->activeItem($sections, self::segments($request->path()));

        return new ResolvedMenu(
            array_map(fn (MenuSection $section) => $this->sectionPayload($section, $active), $sections),
            $this->breadcrumbs($sections, $active),
        );
    }

    /**
     * Sections without the items the staff member may not open, and without
     * the groups and sections left empty.
     *
     * @return list<MenuSection>
     */
    private function visibleSections(PermissionChecker $can): array
    {
        $isVisible = fn (MenuItem $item) => $item->permission === null || $can->allows($item->permission);
        $sections = [];

        foreach ($this->registry->sections() as $section) {
            $entries = [];

            foreach ($section->entries as $entry) {
                if ($entry instanceof MenuItem) {
                    if ($isVisible($entry)) {
                        $entries[] = $entry;
                    }

                    continue;
                }

                $items = array_values(array_filter($entry->items, $isVisible));

                if ($items !== []) {
                    $entries[] = new MenuGroup($entry->key, $entry->label, $entry->icon, $items);
                }
            }

            if ($entries !== []) {
                $sections[] = new MenuSection($section->key, $section->label, $entries);
            }
        }

        return $sections;
    }

    /**
     * The item whose address is the current address or contains it, compared
     * by whole segments; the longest address wins. Home matches only itself.
     *
     * @param  list<MenuSection>  $sections
     * @param  list<string>  $current
     */
    private function activeItem(array $sections, array $current): ?MenuItem
    {
        $active = null;
        $activeLength = 0;

        foreach ($sections as $section) {
            foreach ($section->entries as $entry) {
                foreach ($entry instanceof MenuGroup ? $entry->items : [$entry] as $item) {
                    $segments = self::segments(route($item->route, absolute: false));
                    $length = count($segments);

                    $matches = $item->route === self::HOME_ROUTE
                        ? $segments === $current
                        : array_slice($current, 0, $length) === $segments;

                    if ($matches && $length > $activeLength) {
                        $active = $item;
                        $activeLength = $length;
                    }
                }
            }
        }

        return $active;
    }

    /**
     * @return ResolvedSection
     */
    private function sectionPayload(MenuSection $section, ?MenuItem $active): array
    {
        return [
            'key' => $section->key,
            'label' => __($section->label),
            'entries' => array_map(
                fn (MenuItem|MenuGroup $entry) => $entry instanceof MenuGroup
                    ? $this->groupPayload($entry, $active)
                    : $this->itemPayload($entry, $active),
                $section->entries,
            ),
        ];
    }

    /**
     * @return ResolvedGroup
     */
    private function groupPayload(MenuGroup $group, ?MenuItem $active): array
    {
        $isActive = in_array($active, $group->items, true);

        return [
            'type' => 'group',
            'key' => $group->key,
            'label' => __($group->label),
            'icon' => $group->icon,
            'active' => $isActive,
            'expanded' => $isActive,
            'items' => array_map(fn (MenuItem $item) => $this->itemPayload($item, $active), $group->items),
        ];
    }

    /**
     * @return ResolvedItem
     */
    private function itemPayload(MenuItem $item, ?MenuItem $active): array
    {
        return [
            'type' => 'item',
            'key' => $item->key,
            'label' => __($item->label),
            'icon' => $item->icon,
            'url' => route($item->route, absolute: false),
            'active' => $item === $active,
        ];
    }

    /**
     * Home, then the section and the active item. A section has no page of
     * its own, so it has no address. Home itself has no breadcrumbs.
     *
     * @param  list<MenuSection>  $sections
     * @return list<Breadcrumb>
     */
    private function breadcrumbs(array $sections, ?MenuItem $active): array
    {
        if ($active?->route === self::HOME_ROUTE) {
            return [];
        }

        $breadcrumbs = [['label' => __('ui.home.title'), 'url' => route(self::HOME_ROUTE, absolute: false)]];

        if ($active === null) {
            return $breadcrumbs;
        }

        foreach ($sections as $section) {
            foreach ($section->entries as $entry) {
                if ($entry === $active || ($entry instanceof MenuGroup && in_array($active, $entry->items, true))) {
                    $breadcrumbs[] = ['label' => __($section->label), 'url' => null];
                    $breadcrumbs[] = ['label' => __($active->label), 'url' => route($active->route, absolute: false)];

                    return $breadcrumbs;
                }
            }
        }

        return $breadcrumbs;
    }

    /**
     * @return list<string>
     */
    private static function segments(string $path): array
    {
        $path = trim($path, '/');

        return $path === '' ? [] : explode('/', $path);
    }
}
