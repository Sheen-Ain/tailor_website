<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\LicenseController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MeasurementController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');

Route::get('/customers', [CustomerController::class, 'index'])->name('customers');
Route::get('/customers/search', [CustomerController::class, 'search'])->name('customers.search');
Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
Route::get('/customers/{customer}', [CustomerController::class, 'show'])->whereNumber('customer')->name('customers.show');
Route::get('/customers/{customer}/measurements-slip', [CustomerController::class, 'measurementSlip'])->whereNumber('customer')->name('customers.measurement-slip');
Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

$parts = implode('|', array_keys(config('garments.parts')));

Route::get('/customers/{customer}/measurements/{part}', [MeasurementController::class, 'edit'])
    ->where('part', $parts)
    ->name('measurements.edit');
Route::put('/customers/{customer}/measurements/{part}', [MeasurementController::class, 'update'])
    ->where('part', $parts)
    ->name('measurements.update');

Route::get('/new-order', [OrderController::class, 'create'])->name('new-order');
Route::get('/orders/customers', [OrderController::class, 'customers'])->name('orders.customers');
Route::get('/orders/measurements', [OrderController::class, 'measurements'])->name('orders.measurements');
Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->whereNumber('order')->name('orders.edit');
Route::put('/orders/{order}', [OrderController::class, 'update'])->whereNumber('order')->name('orders.update');
Route::get('/orders/{order}/receipt', [OrderController::class, 'receipt'])->whereNumber('order')->name('orders.receipt');

Route::get('/orders', [OrderController::class, 'index'])->name('orders');
Route::get('/ready', [OrderController::class, 'ready'])->name('ready');
Route::get('/owes', [OrderController::class, 'owes'])->name('owes');

Route::get('/orders/{order}/pay', [OrderController::class, 'payForm'])->whereNumber('order')->name('orders.pay');
Route::post('/orders/{order}/advance', [OrderController::class, 'advance'])->whereNumber('order')->name('orders.advance');
Route::post('/orders/{order}/revert', [OrderController::class, 'revert'])->whereNumber('order')->name('orders.revert');
Route::post('/orders/{order}/deliver', [OrderController::class, 'deliver'])->whereNumber('order')->name('orders.deliver');
Route::post('/orders/{order}/collect', [OrderController::class, 'collect'])->whereNumber('order')->name('orders.collect');
Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->whereNumber('order')->name('orders.destroy');

Route::get('/settings', [\App\Http\Controllers\SettingsController::class, 'index'])->name('settings');
Route::get('/settings/backup', [\App\Http\Controllers\SettingsController::class, 'download'])->name('settings.backup');
Route::post('/settings/restore', [\App\Http\Controllers\SettingsController::class, 'restore'])->name('settings.restore');

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::get('/license', [LicenseController::class, 'show'])->name('license.show');
Route::post('/license', [LicenseController::class, 'store'])->name('license.store');
