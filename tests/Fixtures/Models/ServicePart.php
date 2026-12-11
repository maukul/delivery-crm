<?php

namespace Tests\Fixtures\Models;

use App\Models\Concerns\UsesTimestampTz;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A test-only record that belongs to a service, standing in for the zones,
 * weights and tariffs that later belong to services.
 *
 * @property int $id
 * @property int $service_id
 */
#[Table('fixture_service_parts')]
#[Fillable(['service_id'])]
class ServicePart extends Model
{
    use SoftDeletes, UsesTimestampTz;
}
