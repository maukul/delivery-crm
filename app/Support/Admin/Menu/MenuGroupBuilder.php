<?php

namespace App\Support\Admin\Menu;

/**
 * Collects the items of a menu group.
 */
final class MenuGroupBuilder
{
    /**
     * @var list<MenuItem>
     */
    private array $items = [];

    public function item(string $key, string $label, string $icon, string $route, ?string $permission = null): self
    {
        $this->items[] = new MenuItem($key, $label, $icon, $route, $permission);

        return $this;
    }

    /**
     * @return list<MenuItem>
     */
    public function items(): array
    {
        return $this->items;
    }
}
