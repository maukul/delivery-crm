<?php

namespace App\Support\Admin\Menu;

/**
 * An entry that expands into items of one level.
 */
final readonly class MenuGroup
{
    /**
     * @param  string  $label  translation key
     * @param  string  $icon  name from the interface icon set
     * @param  list<MenuItem>  $items
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $icon,
        public array $items,
    ) {}
}
