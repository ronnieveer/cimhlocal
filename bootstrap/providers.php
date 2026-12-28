<?php

use App\Providers\AIServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\RedisResilienceServiceProvider;

return [
    AppServiceProvider::class,
    AIServiceProvider::class,
    RedisResilienceServiceProvider::class,
];
