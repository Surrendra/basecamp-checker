<?php

use App\Http\Controllers\PublicPortal\BasecampController;
use App\Http\Controllers\PublicPortal\CheckoutController;
use Illuminate\Support\Facades\Route;

Route::prefix('public')->middleware('throttle:60,1')->group(function () {
    Route::get('directory', [BasecampController::class, 'directory']);
    Route::get('basecamp', [BasecampController::class, 'profile']);
    Route::get('basecamp/carousel-images/{photo}', [BasecampController::class, 'carouselImage'])->whereNumber('photo');
    Route::get('basecamp/photos/{photo}', [BasecampController::class, 'photo'])->whereNumber('photo');
    Route::get('trails/{trail}', [BasecampController::class, 'trail'])->whereNumber('trail');
    Route::post('checkout', CheckoutController::class)->middleware('throttle:self-checkout');
    Route::get('trails/{trail}/availability', [BasecampController::class, 'availability'])->whereNumber('trail');
});
