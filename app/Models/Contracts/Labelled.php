<?php

namespace App\Models\Contracts;

/**
 * A record with a text that tells it apart from records of the same name,
 * shown in suggestions and for a chosen value.
 */
interface Labelled
{
    /**
     * The text in the given language, or the interface one, also for a
     * record whose parents are in the trash.
     */
    public function label(?string $locale = null): string;
}
