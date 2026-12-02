<?php

namespace App\Models;

use App\Models\Concerns\UsesTimestampTz;
use Spatie\Activitylog\Models\Activity as BaseActivity;

class Activity extends BaseActivity
{
    use UsesTimestampTz;
}
