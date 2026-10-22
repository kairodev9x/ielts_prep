<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use App\Providers\ExamServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    ExamServiceProvider::class,
    FortifyServiceProvider::class,
];
