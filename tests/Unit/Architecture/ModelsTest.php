<?php

use App\Models\Concerns\UsesTimestampTz;

arch('application models store timestamps with offset')
    ->expect('App\Models')
    ->classes()
    ->toUseTrait(UsesTimestampTz::class);
