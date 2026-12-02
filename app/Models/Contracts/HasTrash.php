<?php

namespace App\Models\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A model with the shared trash behavior; the Trashable trait implements it.
 */
interface HasTrash
{
    /**
     * Records in the trash.
     *
     * @return Builder<Model&HasTrash>
     */
    public static function queryInTrash(): Builder;

    /**
     * @return array{delete: string, trash: string, restore: string, force-delete: string}
     */
    public static function trashAbilities(string $resource): array;

    public function trashTitle(): string;

    /**
     * @return bool
     */
    public function restore();

    /**
     * @return bool|null
     */
    public function forceDelete();

    /**
     * @return bool
     */
    public function trashed();
}
