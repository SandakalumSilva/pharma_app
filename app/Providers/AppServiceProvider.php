<?php

namespace App\Providers;

use App\Interfaces\ActivityLogServiceInterface;
use App\Interfaces\BranchServiceInterface;
use App\Interfaces\CategoryServiceInterface;
use App\Interfaces\CustomerServiceInterface;
use App\Interfaces\UnitServiceInterface;
use App\Interfaces\UserServiceInterface;
use App\Services\ActivityLogService;
use App\Services\BranchService;
use App\Services\CategoryService;
use App\Services\CustomerService;
use App\Services\ProductService;
use App\Services\SettingService;
use App\Services\UnitService;
use App\Services\UserService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ActivityLogServiceInterface::class, ActivityLogService::class);
        $this->app->bind(BranchServiceInterface::class, BranchService::class);
        $this->app->bind(CategoryServiceInterface::class, CategoryService::class);
        $this->app->bind(CustomerServiceInterface::class, CustomerService::class);
        $this->app->bind(UnitServiceInterface::class, UnitService::class);
        $this->app->bind(UserServiceInterface::class, UserService::class);
        $this->app->bind(SettingService::class);
        $this->app->bind(ProductService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ViewFacade::composer('layouts.app', function (View $view): void {
            $view->with('pharmacySettings', app(SettingService::class)->getSettings());
        });
    }
}
