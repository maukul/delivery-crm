<?php

namespace App\Support\Admin\Menu;

use Closure;

/**
 * Collects the items and groups of a menu section.
 */
final class MenuSectionBuilder
{
    /**
     * @var list<MenuItem|MenuGroup>
     */
    private array $entries = [];

    public function __construct(
        private readonly string $key,
        private readonly string $label,
    ) {}

    public function item(string $key, string $label, string $icon, string $route, ?string $permission = null): self
    {
        $this->entries[] = new MenuItem($key, $label, $icon, $route, $permission);

        return $this;
    }

    /**
     * @param  Closure(MenuGroupBuilder): mixed  $items
     */
    public function group(string $key, string $label, string $icon, Closure $items): self
    {
        $builder = new MenuGroupBuilder;

        $items($builder);

        $this->entries[] = new MenuGroup($key, $label, $icon, $builder->items());

        return $this;
    }

    public function build(): MenuSection
    {
        return new MenuSection($this->key, $this->label, $this->entries);
    }
}
