<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ApiDocsController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HierarchyController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InsightsController;
use App\Http\Controllers\ReferenceController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VersionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');

    Route::get('/contacts', [ContactController::class, 'index'])->middleware('permission:contacts.view')->name('contacts.index');
    Route::get('/contacts/create', [ContactController::class, 'create'])->middleware('permission:contacts.create')->name('contacts.create');
    Route::post('/contacts', [ContactController::class, 'store'])->middleware('permission:contacts.create')->name('contacts.store');
    Route::get('/contacts/{contact}', [ContactController::class, 'show'])->middleware('permission:contacts.view')->name('contacts.show');
    Route::get('/contacts/{contact}/edit', [ContactController::class, 'edit'])->middleware('permission:contacts.edit')->name('contacts.edit');
    Route::put('/contacts/{contact}', [ContactController::class, 'update'])->middleware('permission:contacts.edit')->name('contacts.update');
    Route::delete('/contacts/{contact}', [ContactController::class, 'destroy'])->middleware('permission:contacts.delete')->name('contacts.destroy');

    Route::get('/import', [ImportController::class, 'index'])->middleware('permission:imports.view')->name('import.index');
    Route::get('/import/sample', [ImportController::class, 'sample'])->middleware('permission:imports.create')->name('import.sample');
    Route::post('/import', [ImportController::class, 'store'])->middleware('permission:imports.create')->name('import.store');
    Route::get('/import/{import}', [ImportController::class, 'show'])->middleware('permission:imports.view')->name('import.show');
    Route::delete('/import/{import}', [ImportController::class, 'destroy'])->middleware('permission:imports.manage')->name('import.destroy');

    Route::get('/references', [ReferenceController::class, 'index'])->middleware('permission:references.view')->name('references.index');
    Route::post('/references/reorder', [ReferenceController::class, 'reorder'])->middleware('permission:references.edit')->name('references.reorder');
    Route::post('/references', [ReferenceController::class, 'store'])->middleware('permission:references.edit')->name('references.store');
    Route::put('/references/{id}', [ReferenceController::class, 'update'])->middleware('permission:references.edit')->name('references.update');
    Route::delete('/references/{id}', [ReferenceController::class, 'destroy'])->middleware('permission:references.edit')->name('references.destroy');
    Route::get('/references/merge', [ReferenceController::class, 'mergeForm'])->middleware('permission:references.merge')->name('references.merge');
    Route::post('/references/merge', [ReferenceController::class, 'merge'])->middleware('permission:references.merge')->name('references.merge.store');

    Route::get('/hierarchy', [HierarchyController::class, 'index'])->middleware('permission:contacts.view')->name('hierarchy.index');
    Route::post('/hierarchy/rename', [HierarchyController::class, 'rename'])->middleware('permission:references.edit')->name('hierarchy.rename');
    Route::post('/hierarchy/reorder', [HierarchyController::class, 'reorder'])->middleware('permission:references.edit')->name('hierarchy.reorder');
    Route::post('/hierarchy/dnd', [HierarchyController::class, 'drag'])->name('hierarchy.dnd');

    Route::get('/insights', InsightsController::class)->middleware('permission:insights.view')->name('insights');
    Route::get('/api-docs', ApiDocsController::class)->middleware('permission:api.docs')->name('api.docs');

    Route::get('/versions', [VersionController::class, 'index'])->middleware('permission:versions.view')->name('versions.index');
    Route::post('/versions', [VersionController::class, 'store'])->middleware('permission:versions.create')->name('versions.store');
    Route::get('/versions/{version}', [VersionController::class, 'show'])->middleware('permission:versions.view')->name('versions.show');
    Route::get('/versions/{version}/restore', [VersionController::class, 'restoreForm'])->middleware('permission:versions.restore')->name('versions.restore');
    Route::post('/versions/{version}/restore', [VersionController::class, 'restore'])->middleware('permission:versions.restore')->name('versions.restore.store');
    Route::delete('/versions/{version}', [VersionController::class, 'destroy'])->middleware('permission:versions.delete')->name('versions.destroy');

    Route::get('/users', [UserController::class, 'index'])->middleware('permission:users.manage')->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->middleware('permission:users.manage')->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->middleware('permission:users.manage')->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->middleware('permission:users.manage')->name('users.destroy');

    Route::get('/api-tokens', [ApiTokenController::class, 'index'])->middleware('permission:users.manage')->name('api-tokens.index');
    Route::post('/api-tokens', [ApiTokenController::class, 'store'])->middleware('permission:users.manage')->name('api-tokens.store');
    Route::put('/api-tokens/{apiToken}', [ApiTokenController::class, 'update'])->middleware('permission:users.manage')->name('api-tokens.update');
    Route::post('/api-tokens/{apiToken}/rotate', [ApiTokenController::class, 'rotate'])->middleware('permission:users.manage')->name('api-tokens.rotate');

    Route::get('/logs', [ActivityLogController::class, 'index'])->middleware('permission:users.manage')->name('logs.index');
});
