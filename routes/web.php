<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\AdminController;

Route::get('/', [ContactController::class, 'index']);
Route::post('/contacts/confirm', [ContactController::class, 'confirm']);
Route::post('/contacts/edit', [ContactController::class, 'edit']);
Route::post('/contacts', [ContactController::class, 'store']);
Route::get('/thanks', [ContactController::class, 'thanks']);

Route::middleware('auth')->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])
        ->name('admin');

    Route::get('/admin/contacts/{contact}', [AdminController::class, 'show'])
        ->name('admin.contacts.show');

    Route::delete('/admin/contacts/{contact}', [AdminController::class, 'destroy'])
        ->name('admin.contacts.destroy');
});