<?php

namespace App\Models;

use App\Models\Concerns\UsesTimestampTz;
use Spatie\Permission\Models\Role as BaseRole;

class Role extends BaseRole
{
    use UsesTimestampTz;
}
