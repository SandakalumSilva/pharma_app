<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth/login');
})->middleware('guest');

Route::get('/dashboard', function () {
    return view('app/dashboard');
})->middleware(['auth', 'verified', 'can:dashboard.view'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('branch')
    ->middleware(['auth'])
    ->controller(BranchController::class)
    ->group(function () {
        Route::get('/', 'getAllBranch')
            ->middleware('can:branches.view')
            ->name('branch.all');
        Route::post('/add', 'addBranch')
            ->middleware('can:branches.create')
            ->name('branch.add');
        Route::get('/edit/{branch}', 'editBranch')
            ->middleware('can:branches.edit')
            ->name('branch.edit');
        Route::put('/update/{branch}', 'updateBranch')
            ->middleware('can:branches.edit')
            ->name('branch.update');
        Route::get('/delete/{branch}', 'deleteBranch')
            ->middleware('can:branches.delete')
            ->name('branch.delete');
    });

Route::prefix('roles')
    ->middleware(['auth'])
    ->controller(RoleController::class)
    ->group(function () {
        Route::get('/', 'index')
            ->middleware('can:roles.view')
            ->name('roles.index');
        Route::get('/data', 'data')
            ->middleware('can:roles.view')
            ->name('roles.data');
        Route::post('/', 'store')
            ->middleware('can:roles.create')
            ->name('roles.store');
        Route::get('/{role}/edit', 'edit')
            ->middleware('can:roles.edit')
            ->name('roles.edit');
        Route::put('/{role}', 'update')
            ->middleware('can:roles.edit')
            ->name('roles.update');
        Route::patch('/{role}', 'update')
            ->middleware('can:roles.edit');
        Route::delete('/{role}', 'destroy')
            ->middleware('can:roles.delete')
            ->name('roles.destroy');
        Route::get('/{role}', 'show')
            ->middleware('can:roles.view')
            ->name('roles.show');
    });

Route::prefix('user')->middleware(['auth'])->controller(UserController::class)->group(
    function () {
        Route::get('/', 'getAllUsers')->name('user.all');
        Route::post('/add', 'addUser')->name('user.add');
        Route::get('/edit/{user}', 'editUser')->name('user.edit');
        Route::put('/update/{user}', 'updateUser')->name('user.update');
        Route::delete('/delete/{user}', 'deleteUser')->name('user.delete');
    }
);

Route::prefix('activity-log')->middleware(['auth'])->controller(ActivityLogController::class)
    ->group(function () {
        Route::get('/', 'index')->name('activitylog.index');
        Route::get('/data', 'data')->name('activitylog.data');
    });

Route::prefix('settings')->middleware(['auth'])->controller(SettingController::class)
    ->group(function () {
        Route::get('/', 'index')
            ->middleware('can:settings.view')
            ->name('settings.index');
        Route::put('/', 'update')
            ->middleware('can:settings.edit')
            ->name('settings.update');
    });

Route::prefix('units')
    ->middleware(['auth'])
    ->controller(UnitController::class)
    ->group(function () {
        Route::get('/', 'index')
            ->middleware('can:units.view')
            ->name('unit.index');

        Route::get('/data', 'data')
            ->middleware('can:units.view')
            ->name('unit.data');

        Route::post('/', 'createUnit')
            ->middleware('can:units.create')
            ->name('unit.store');

        Route::get('/{unit}/edit', 'editUnit')
            ->middleware('can:units.edit')
            ->name('unit.edit');

        Route::put('/{unit}', 'updateUnit')
            ->middleware('can:units.edit')
            ->name('unit.update');

        Route::delete('/{unit}', 'deleteUnit')
            ->middleware('can:units.delete')
            ->name('unit.destroy');
    });

Route::prefix('categories')
    ->middleware(['auth'])
    ->controller(CategoryController::class)
    ->group(function () {
        Route::get('/', 'index')
            ->middleware('can:categories.view')
            ->name('category.index');

        Route::get('/data', 'data')
            ->middleware('can:categories.view')
            ->name('category.data');

        Route::post('/', 'createCategory')
            ->middleware('can:categories.create')
            ->name('category.store');

        Route::get('/{category}/edit', 'editCategory')
            ->middleware('can:categories.edit')
            ->name('category.edit');

        Route::put('/{category}', 'updateCategory')
            ->middleware('can:categories.edit')
            ->name('category.update');

        Route::delete('/{category}', 'deleteCategory')
            ->middleware('can:categories.delete')
            ->name('category.destroy');
    });

Route::prefix('products')
    ->middleware(['auth'])
    ->controller(ProductController::class)
    ->group(function () {
        Route::get('/', 'index')
            ->middleware('can:products.view')
            ->name('product.index');

        Route::get('/data', 'data')
            ->middleware('can:products.view')
            ->name('product.data');

        Route::post('/', 'createProduct')
            ->middleware('can:products.create')
            ->name('product.store');

        Route::get('/{product}/edit', 'editProduct')
            ->middleware('can:products.edit')
            ->name('product.edit');

        Route::get('/{product}', 'showProduct')
            ->middleware('can:products.view')
            ->name('product.show');

        Route::put('/{product}', 'updateProduct')
            ->middleware('can:products.edit')
            ->name('product.update');

        Route::delete('/{product}', 'deleteProduct')
            ->middleware('can:products.delete')
            ->name('product.destroy');
    });

Route::prefix('customers')
    ->middleware(['auth'])
    ->controller(CustomerController::class)
    ->group(function () {
        Route::get('/', 'index')
            ->middleware('can:customers.view')
            ->name('customer.index');

        Route::get('/data', 'data')
            ->middleware('can:customers.view')
            ->name('customer.data');

        Route::post('/', 'store')
            ->middleware('can:customers.create')
            ->name('customer.store');

        Route::get('/{customer}/edit', 'edit')
            ->middleware('can:customers.edit')
            ->name('customer.edit');

        Route::get('/{customer}', 'show')
            ->middleware('can:customers.view')
            ->name('customer.show');

        Route::put('/{customer}', 'update')
            ->middleware('can:customers.edit')
            ->name('customer.update');

        Route::delete('/{customer}', 'destroy')
            ->middleware('can:customers.delete')
            ->name('customer.destroy');
    });

require __DIR__.'/auth.php';
