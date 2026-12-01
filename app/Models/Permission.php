<?php

namespace App\Models;

use App\Models\Concerns\UsesTimestampTz;
use Spatie\Permission\Models\Permission as BasePermission;

class Permission extends BasePermission
{
    use UsesTimestampTz;
}
