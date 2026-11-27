<?php

use App\Modules\Agreements\Providers\AgreementsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    AgreementsServiceProvider::class,
    FortifyServiceProvider::class,
];
