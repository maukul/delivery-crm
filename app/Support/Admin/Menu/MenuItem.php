<?php

namespace App\Support\Admin\Menu;

/**
 * A link to an admin page.
 */
final readonly class MenuItem
{
    /**
     * @param  string  $label  translation key
     * @param  string  $icon  name from the interface icon set
     * @param  string  $route  route name
     * @param  string|null  $permission  shown only to staff with this permission
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $icon,
        public string $route,
        public ?string $permission = null,
    ) {}
}
