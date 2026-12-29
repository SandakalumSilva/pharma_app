<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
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
        Route::get('/', 'index')->name('settings.index');
        Route::put('/', 'update')->name('settings.update');
    });

require __DIR__.'/auth.php';
