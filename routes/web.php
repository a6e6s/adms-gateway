<?php

use App\Http\Controllers\Camera\SnapshotController;
use App\Http\Controllers\Camera\SubscribeController;
use App\Http\Controllers\Iclock\DeviceController;
use App\Http\Controllers\SetAdminLanguageController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::post('/admin/language', SetAdminLanguageController::class)
    ->name('admin.language');

Route::prefix('iclock')->name('iclock.')->group(function (): void {
    Route::get('/cdata', [DeviceController::class, 'initialize'])->name('initialize');
    Route::post('/cdata', [DeviceController::class, 'upload'])->name('upload');
    Route::post('/querydata', [DeviceController::class, 'queryData'])->name('query-data');
    Route::get('/getrequest', [DeviceController::class, 'poll'])->name('poll');
    Route::post('/devicecmd', [DeviceController::class, 'result'])->name('result');
    Route::get('/ping', [DeviceController::class, 'ping'])->name('ping');
});

Route::prefix('Subscribe')->name('camera.subscribe.')->group(function (): void {
    Route::post('/heartbeat', [SubscribeController::class, 'heartbeat'])->name('heartbeat');
    Route::post('/Verify', [SubscribeController::class, 'verify'])->name('verify');
    Route::post('/Snap', [SubscribeController::class, 'snap'])->name('snap');
});

Route::get('/camera-snapshots/{cameraEvent}', [SnapshotController::class, 'show'])
    ->middleware('auth')
    ->name('camera.snapshots.show');
