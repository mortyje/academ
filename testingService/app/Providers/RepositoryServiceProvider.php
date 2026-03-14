<?php

namespace App\Providers;

use App\Repositories\AnswerRepository;
use App\Repositories\AttemptRepository;
use App\Repositories\AttemptResultRepository;
use App\Repositories\Contracts\AnswerRepositoryInterface;
use App\Repositories\Contracts\AttemptRepositoryInterface;
use App\Repositories\Contracts\AttemptResultRepositoryInterface;
use App\Repositories\Contracts\IdempotencyRepositoryInterface;
use App\Repositories\Contracts\QuestionRepositoryInterface;
use App\Repositories\Contracts\QuestionRevisionRepositoryInterface;
use App\Repositories\Contracts\ReviewTaskRepositoryInterface;
use App\Repositories\Contracts\TestRepositoryInterface;
use App\Repositories\Contracts\TestVersionRepositoryInterface;
use App\Repositories\IdempotencyRepository;
use App\Repositories\QuestionRepository;
use App\Repositories\QuestionRevisionRepository;
use App\Repositories\ReviewTaskRepository;
use App\Repositories\TestRepository;
use App\Repositories\TestVersionRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(QuestionRepositoryInterface::class, QuestionRepository::class);
        $this->app->bind(QuestionRevisionRepositoryInterface::class, QuestionRevisionRepository::class);
        $this->app->bind(TestRepositoryInterface::class, TestRepository::class);
        $this->app->bind(TestVersionRepositoryInterface::class, TestVersionRepository::class);
        $this->app->bind(AttemptRepositoryInterface::class, AttemptRepository::class);
        $this->app->bind(AnswerRepositoryInterface::class, AnswerRepository::class);
        $this->app->bind(AttemptResultRepositoryInterface::class, AttemptResultRepository::class);
        $this->app->bind(ReviewTaskRepositoryInterface::class, ReviewTaskRepository::class);
        $this->app->bind(IdempotencyRepositoryInterface::class, IdempotencyRepository::class);
    }
}
