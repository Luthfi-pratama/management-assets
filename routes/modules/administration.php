<?php

use App\Http\Controllers\MasterData\MasterDataController;
use App\Http\Controllers\Settings\SettingsController;
use App\Http\Controllers\Users\DelegationController;
use App\Http\Controllers\Users\UserController;
use Illuminate\Support\Facades\Route;

/*
 * Sprint 01 — Master data, user accounts, delegations, system configuration.
 * Loaded inside the `auth` middleware group in routes/web.php.
 */

Route::middleware('permission:master.view')->prefix('master-data')->name('master-data.')->group(function () {
    Route::get('/', [MasterDataController::class, 'home'])->name('home');
    Route::get('{resource}', [MasterDataController::class, 'index'])->name('index');
    Route::post('{resource}', [MasterDataController::class, 'store'])->middleware('permission:master.manage')->name('store');
    Route::put('{resource}/{id}', [MasterDataController::class, 'update'])->middleware('permission:master.manage')->whereNumber('id')->name('update');
});

Route::middleware('permission:user.manage')->prefix('users')->name('users.')->group(function () {
    Route::get('/', [UserController::class, 'index'])->name('index');
    Route::post('/', [UserController::class, 'store'])->name('store');
    Route::put('{user}', [UserController::class, 'update'])->name('update');
    Route::patch('{user}/status', [UserController::class, 'updateStatus'])->name('status');
    Route::post('{user}/reset-password', [UserController::class, 'resetPassword'])->name('reset-password');
});

Route::prefix('delegations')->name('delegations.')->group(function () {
    Route::get('/', [DelegationController::class, 'index'])->name('index');
    Route::post('/', [DelegationController::class, 'store'])->name('store');
    Route::patch('{delegation}/cancel', [DelegationController::class, 'cancel'])->name('cancel');
});

Route::middleware('permission:settings.manage')->prefix('settings')->name('settings.')->group(function () {
    Route::get('/', [SettingsController::class, 'edit'])->name('edit');
    Route::put('/', [SettingsController::class, 'update'])->name('update');
});
