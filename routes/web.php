<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EventController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::middleware(['auth'])->group(function(){
    Route::get('/events',[EventController::class,'index'])->name('events.index');
    Route::get('/events/json',[EventController::class,'eventsJson'])->name('events.json');
    Route::post('/events',[EventController::class,'store'])->name('events.store');
    Route::put('/events/{event}',[EventController::class,'update'])->name('events.update');
    Route::delete('/events/{event}',[EventController::class,'destroy'])->name('events.destroy');
    Route::get('/events/upcoming',[EventController::class,'upcoming'])->name('events.upcoming');
    Route::put('/events/{id}/cancel', [EventController::class, 'cancel'])->name('events.cancel');
    Route::get('/events/upcoming/json', [EventController::class,'upcomingJson'])->name('events.upcoming.json');
});

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
