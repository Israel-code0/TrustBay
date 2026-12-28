<?php

use App\Http\Controllers\ConversationController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Public pages
Route::get('/', [ListingController::class, 'index'])->name('home');
Route::get('/listings', [ListingController::class, 'index'])->name('listings.index');

// Logged-in users (everyone can buy and sell)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('listings.mine'))->name('dashboard');

    Route::get('/listings/create', [ListingController::class, 'create'])->name('listings.create');
    Route::post('/listings', [ListingController::class, 'store'])->name('listings.store');
    Route::get('/my-listings', [ListingController::class, 'mine'])->name('listings.mine');

    Route::get('/listings/{listing}/edit', [ListingController::class, 'edit'])->name('listings.edit');
    Route::put('/listings/{listing}', [ListingController::class, 'update'])->name('listings.update');
    Route::delete('/listings/{listing}', [ListingController::class, 'destroy'])->name('listings.destroy');
    Route::delete('/listings/{listing}/images/{image}', [ListingController::class, 'destroyImage'])->name('listings.images.destroy');

    Route::get('/saved', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/listings/{listing}/favorite', [FavoriteController::class, 'toggle'])->name('favorites.toggle');

    Route::get('/messages', [ConversationController::class, 'index'])->name('conversations.index');
    Route::post('/listings/{listing}/message', [ConversationController::class, 'start'])->name('conversations.start');
    Route::get('/messages/{conversation}', [ConversationController::class, 'show'])->name('conversations.show');
    Route::post('/messages/{conversation}', [ConversationController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('conversations.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Must stay below /listings/create
Route::get('/listings/{listing}', [ListingController::class, 'show'])->name('listings.show');

Route::get('/members/{user}', [MemberController::class, 'show'])->name('members.show');

require __DIR__.'/auth.php';