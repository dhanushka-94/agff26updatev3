<?php

use App\Http\Controllers\Api\ContactsApiController;
use App\Http\Controllers\Api\ReferencesApiController;
use App\Http\Controllers\Api\VersionsApiController;
use Illuminate\Support\Facades\Route;

Route::any('/api/contacts.php', ContactsApiController::class);
Route::any('/api/references.php', ReferencesApiController::class);
Route::any('/api/versions.php', VersionsApiController::class);
