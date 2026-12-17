<?php

use App\Providers\AdminMenuServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\GeoMenuServiceProvider;
use App\Providers\HorizonServiceProvider;

return [
    AppServiceProvider::class,
    AdminMenuServiceProvider::class,
    GeoMenuServiceProvider::class,
    HorizonServiceProvider::class,
];
