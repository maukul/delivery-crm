<?php

namespace App\Support\Geo;

/**
 * Permission names of the geography reference books: `geo.<resource>.<action>`.
 */
final class GeoAbilities
{
    /**
     * Resources, as they appear in addresses and permission names.
     */
    public const RESOURCES = ['countries', 'regions', 'districts', 'settlements', 'street-types', 'streets'];

    public const ACTIONS = ['view', 'create', 'update', 'delete', 'trash', 'restore', 'force-delete'];

    /**
     * Adding a settlement right from the form of another record.
     */
    public const QUICK_CREATE = 'geo.settlements.quick-create';

    /**
     * Permission names of every action on a resource, keyed by action.
     *
     * @return array{view: string, create: string, update: string, delete: string, trash: string, restore: string, force-delete: string}
     */
    public static function for(string $resource): array
    {
        /** @var array{view: string, create: string, update: string, delete: string, trash: string, restore: string, force-delete: string} */
        return array_combine(self::ACTIONS, array_map(fn (string $action): string => "geo.{$resource}.{$action}", self::ACTIONS));
    }

    /**
     * Every geography permission, for seeding roles.
     *
     * @return list<string>
     */
    public static function all(): array
    {
        $all = [];

        foreach (self::RESOURCES as $resource) {
            array_push($all, ...array_values(self::for($resource)));
        }

        return [...$all, self::QUICK_CREATE];
    }
}
