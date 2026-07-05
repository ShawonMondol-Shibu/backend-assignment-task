<?php

use App\Domains\Settings\ManageUsers\Api\Controllers\UserController;
use App\Domains\Vault\ManageContact\Api\Controllers\ContactApiController;
use App\Domains\Vault\ManageVault\Api\Controllers\VaultController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the bootstrap/app.php file and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->name('api.')->group(function () {
    // users
    Route::get('user', [UserController::class, 'user']);
    Route::apiResource('users', UserController::class)->only(['index', 'show']);

    // vaults
    Route::apiResource('vaults', VaultController::class);

    // contacts
    Route::get('contacts/favorites', [ContactApiController::class, 'favorites'])->name('contacts.favorites');
    Route::get('contacts/stats', [ContactApiController::class, 'stats'])->name('contacts.stats');
    Route::get('contacts', [ContactApiController::class, 'index'])->name('contacts.index');
    Route::get('contacts/{contactId}', [ContactApiController::class, 'show'])->name('contacts.show');
    Route::post('contacts/{contactId}/favorite', [ContactApiController::class, 'favorite'])->name('contacts.favorite');
    Route::delete('contacts/{contactId}/favorite', [ContactApiController::class, 'unfavorite'])->name('contacts.unfavorite');
    Route::patch('contacts/{contactId}/favorite', [ContactApiController::class, 'toggleFavorite'])->name('contacts.toggle-favorite');
    Route::put('contacts/{contactId}/note', [ContactApiController::class, 'updateNote'])->name('contacts.note');
});
