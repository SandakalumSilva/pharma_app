<?php

namespace App\Providers;

use App\Interfaces\BranchInterface;
use App\Interfaces\BranchServiceInterface;
use App\Repositories\BranchRepository;
use App\Services\BranchService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(BranchInterface::class, BranchRepository::class);
        $this->app->bind(BranchServiceInterface::class, BranchService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
