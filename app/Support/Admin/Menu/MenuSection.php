<?php

namespace App\Support\Admin\Menu;

/**
 * A titled block of menu items and groups.
 */
final readonly class MenuSection
{
    /**
     * @param  string  $label  translation key
     * @param  list<MenuItem|MenuGroup>  $entries
     */
    public function __construct(
        public string $key,
        public string $label,
        public array $entries,
    ) {}
}
