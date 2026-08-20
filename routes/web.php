<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\FormTemplateController;
use App\Http\Controllers\RecordController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SopController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    // The master list. Landing screen, per SPEC.md Q25.
    Route::get('/', [SopController::class, 'index'])->name('sops.index');
    Route::resource('sops', SopController::class)->except(['index']);

    // Forms are created within an SOP, then addressed directly.
    Route::get('/sops/{sop}/forms/create', [FormController::class, 'create'])->name('forms.create');
    Route::post('/sops/{sop}/forms', [FormController::class, 'store'])->name('forms.store');
    Route::get('/forms/{form}', [FormController::class, 'show'])->name('forms.show');
    Route::get('/forms/{form}/edit', [FormController::class, 'edit'])->name('forms.edit');
    Route::put('/forms/{form}', [FormController::class, 'update'])->name('forms.update');
    Route::delete('/forms/{form}', [FormController::class, 'destroy'])->name('forms.destroy');

    // Blank templates: the printable Word or Excel document behind a form.
    Route::post('/forms/{form}/templates', [FormTemplateController::class, 'store'])->name('templates.store');
    Route::get('/templates/{template}/download', [FormTemplateController::class, 'download'])->name('templates.download');
    Route::delete('/templates/{template}', [FormTemplateController::class, 'destroy'])->name('templates.destroy');

    // The filled-form list: every scanned record, and the panel that adds more.
    Route::get('/uploads', [RecordController::class, 'index'])->name('records.index');

    // Uploads post one file at a time from the bulk upload panel.
    Route::post('/forms/{form}/records', [RecordController::class, 'store'])->name('records.store');
    Route::get('/records/{record}/view', [RecordController::class, 'view'])->name('records.view');
    Route::get('/records/{record}/download', [RecordController::class, 'download'])->name('records.download');
    Route::get('/records/{record}/edit', [RecordController::class, 'edit'])->name('records.edit');
    Route::put('/records/{record}', [RecordController::class, 'update'])->name('records.update');
    Route::delete('/records/{record}', [RecordController::class, 'destroy'])->name('records.destroy');

    Route::get('/search', SearchController::class)->name('search');
    Route::get('/activity', ActivityLogController::class)->name('activity');
});
