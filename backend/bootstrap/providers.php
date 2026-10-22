<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use App\Providers\AssessmentServiceProvider;
use App\Providers\ExamServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\ImportServiceProvider;
use App\Providers\LearnerProfileServiceProvider;
use App\Providers\PracticeServiceProvider;

return [
    AppServiceProvider::class,
    AssessmentServiceProvider::class,
    ExamServiceProvider::class,
    FortifyServiceProvider::class,
    ImportServiceProvider::class,
    LearnerProfileServiceProvider::class,
    PracticeServiceProvider::class,
];
