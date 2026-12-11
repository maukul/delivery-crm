<?php

namespace Tests\Fixtures\Models;

use App\Models\Service;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A service whose active parts keep it out of the trash, the way records
 * that belong to services will.
 */
class ServiceWithParts extends Service
{
    protected $table = 'services';

    /**
     * @var list<string>
     */
    protected array $trashChildren = ['parts'];

    /**
     * @return HasMany<ServicePart, $this>
     */
    public function parts(): HasMany
    {
        return $this->hasMany(ServicePart::class, 'service_id');
    }
}
