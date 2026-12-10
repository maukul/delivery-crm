<?php

namespace App\Support\Admin\Menu;

use Illuminate\Support\Facades\Route;

/**
 * The admin menu as domain tasks declare it, before visibility and the active item.
 *
 * Service providers add sections, groups and items here, so the shell markup
 * never changes when a section of the admin appears.
 */
final class MenuRegistry
{
    /**
     * @var array<string, MenuSectionBuilder>
     */
    private array $sections = [];

    /**
     * The section with this key, created on first use.
     */
    public function section(string $key, string $label): MenuSectionBuilder
    {
        return $this->sections[$key] ??= new MenuSectionBuilder($key, $label);
    }

    /**
     * @return list<MenuSection>
     */
    public function sections(): array
    {
        return array_values(array_map(
            fn (MenuSectionBuilder $section) => $section->build(),
            $this->sections,
        ));
    }

    /**
     * Every item, the items of groups included, in menu order.
     *
     * @return list<MenuItem>
     */
    public function items(): array
    {
        $items = [];

        foreach ($this->sections() as $section) {
            foreach ($section->entries as $entry) {
                array_push($items, ...($entry instanceof MenuGroup ? $entry->items : [$entry]));
            }
        }

        return $items;
    }

    /**
     * Check that keys, icons and addresses are unique and every route exists.
     *
     * @throws InvalidMenu listing every problem found
     */
    public function assertValid(): void
    {
        $problems = [
            ...$this->duplicateKeys(),
            ...$this->sharedIcons(),
            ...$this->routeProblems(),
        ];

        if ($problems !== []) {
            throw InvalidMenu::because($problems);
        }
    }

    /**
     * @return list<MenuItem|MenuGroup>
     */
    private function entries(): array
    {
        $entries = [];

        foreach ($this->sections() as $section) {
            foreach ($section->entries as $entry) {
                $entries[] = $entry;

                if ($entry instanceof MenuGroup) {
                    array_push($entries, ...$entry->items);
                }
            }
        }

        return $entries;
    }

    /**
     * @return list<string>
     */
    private function duplicateKeys(): array
    {
        $counts = array_count_values(array_map(fn (MenuItem|MenuGroup $entry) => $entry->key, $this->entries()));
        $problems = [];

        foreach ($counts as $key => $count) {
            if ($count > 1) {
                $problems[] = sprintf('Key "%s" is used by more than one menu entry.', $key);
            }
        }

        return $problems;
    }

    /**
     * @return list<string>
     */
    private function sharedIcons(): array
    {
        $owners = [];
        $problems = [];

        foreach ($this->entries() as $entry) {
            if (isset($owners[$entry->icon])) {
                $problems[] = sprintf('Icon "%s" is used by "%s" and "%s".', $entry->icon, $owners[$entry->icon], $entry->key);

                continue;
            }

            $owners[$entry->icon] = $entry->key;
        }

        return $problems;
    }

    /**
     * @return list<string>
     */
    private function routeProblems(): array
    {
        $owners = [];
        $problems = [];

        foreach ($this->items() as $item) {
            if (! Route::has($item->route)) {
                $problems[] = sprintf('Item "%s" links to the unknown route "%s".', $item->key, $item->route);

                continue;
            }

            $url = route($item->route, absolute: false);

            if (isset($owners[$url])) {
                $problems[] = sprintf('Items "%s" and "%s" link to the same address %s.', $owners[$url], $item->key, $url);

                continue;
            }

            $owners[$url] = $item->key;
        }

        return $problems;
    }
}
