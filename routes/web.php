<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\MinerController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Middleware\PreventPageCaching;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/miners');

Route::middleware('guest')->group(function () {
	Route::get('/register', [RegisterController::class, 'create'])->name('register');
	Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:register');
	Route::get('/login', [LoginController::class, 'create'])->name('login');
	Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
	Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
	Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:two-factor');
});

Route::middleware(['auth', PreventPageCaching::class])->group(function () {
	Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
	Route::get('/miners', [MinerController::class, 'index'])->name('miners.index');
	Route::post('/miners', [MinerController::class, 'store'])->middleware('throttle:miners')->name('miners.store');
	Route::get('/miners/{miner}/edit', [MinerController::class, 'edit'])->name('miners.edit');
	Route::put('/miners/{miner}', [MinerController::class, 'update'])->middleware('throttle:miners')->name('miners.update');
	Route::get('/miners/{miner}/delete', [MinerController::class, 'confirmDelete'])->name('miners.delete');
	Route::delete('/miners/{miner}', [MinerController::class, 'destroy'])->middleware('throttle:miners')->name('miners.destroy');
	Route::patch('/miners/{miner}/pool-url', [MinerController::class, 'updatePoolUrl'])
		->middleware('throttle:pool-url')
		->name('miners.pool-url.update');

	Route::get('/account', [AccountController::class, 'show'])->name('account.show');
	Route::get('/account/avatar', [AccountController::class, 'avatar'])->name('account.avatar');

	Route::middleware('throttle:account')->group(function () {
		Route::post('/account/avatar', [AccountController::class, 'updateAvatar'])->name('account.avatar.update');
		Route::post('/account/two-factor', [TwoFactorController::class, 'store'])->name('two-factor.store');
		Route::post('/account/two-factor/confirm', [TwoFactorController::class, 'confirm'])->name('two-factor.confirm');
		Route::delete('/account/two-factor/setup', [TwoFactorController::class, 'cancel'])->name('two-factor.cancel');
		Route::delete('/account/two-factor', [TwoFactorController::class, 'destroy'])->name('two-factor.destroy');
	});
});
