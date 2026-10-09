<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\FormTemplateController;
use App\Http\Controllers\PhotoAlbumController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\RecordController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SopController;
use App\Http\Controllers\SopDocumentController;
use App\Http\Controllers\VideoController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    // The summary screen. Not the landing page — SPEC.md Q25 keeps that on the
    // master list, and this only reports on it.
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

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

    // The SOP document itself: the signed procedure PDF a master-list row
    // stands for. Filed from the SOP's own page, downloaded from either that
    // page or the master list.
    Route::post('/sops/{sop}/documents', [SopDocumentController::class, 'store'])->name('documents.store');
    Route::get('/documents/{document}/view', [SopDocumentController::class, 'view'])->name('documents.view');
    Route::get('/documents/{document}/download', [SopDocumentController::class, 'download'])->name('documents.download');
    Route::delete('/documents/{document}', [SopDocumentController::class, 'destroy'])->name('documents.destroy');

    // Blank templates: the printable Word or Excel document behind a form.
    Route::post('/forms/{form}/templates', [FormTemplateController::class, 'store'])->name('templates.store');
    Route::get('/templates/{template}/view', [FormTemplateController::class, 'view'])->name('templates.view');
    Route::get('/templates/{template}/download', [FormTemplateController::class, 'download'])->name('templates.download');
    Route::delete('/templates/{template}', [FormTemplateController::class, 'destroy'])->name('templates.destroy');

    // The upload panel. Scans are filed from here; they are listed on the form
    // they belong to, not here.
    Route::get('/uploads', [RecordController::class, 'index'])->name('records.index');

    // Uploads post one file at a time from the bulk upload panel.
    Route::post('/forms/{form}/records', [RecordController::class, 'store'])->name('records.store');
    Route::get('/records/{record}/view', [RecordController::class, 'view'])->name('records.view');
    Route::get('/records/{record}/download', [RecordController::class, 'download'])->name('records.download');
    Route::get('/records/{record}/edit', [RecordController::class, 'edit'])->name('records.edit');
    Route::put('/records/{record}', [RecordController::class, 'update'])->name('records.update');
    Route::delete('/records/{record}', [RecordController::class, 'destroy'])->name('records.destroy');

    Route::get('/search', SearchController::class)->name('search');

    // The video gallery. Company videos live on YouTube; this holds the link
    // and the metadata the gallery is read by.
    //
    // Watching is open to every signed-in account — a video is company-wide and
    // hangs off no SOP grant. Filing one is Admin's alone, and that is
    // can:administer rather than a policy on purpose: Gate::before hands every
    // other ability to a full-access role, so a policy could not say
    // "Admin, and nobody else". See VideoController's docblock.
    Route::get('/videos', [VideoController::class, 'index'])->name('videos.index');

    Route::middleware('can:administer')->group(function () {
        Route::get('/videos/create', [VideoController::class, 'create'])->name('videos.create');
        Route::post('/videos', [VideoController::class, 'store'])->name('videos.store');
        Route::get('/videos/{video}/edit', [VideoController::class, 'edit'])->name('videos.edit');
        Route::put('/videos/{video}', [VideoController::class, 'update'])->name('videos.update');
        Route::delete('/videos/{video}', [VideoController::class, 'destroy'])->name('videos.destroy');
    });

    // Photo documentation is company-wide, with Admin/HRD managing all albums.
    Route::middleware('can:manage-photo-albums')->group(function () {
        Route::get('/photo-albums/create', [PhotoAlbumController::class, 'create'])->name('photo-albums.create');
        Route::post('/photo-albums', [PhotoAlbumController::class, 'store'])->name('photo-albums.store');
        Route::get('/photo-albums/{photoAlbum}/edit', [PhotoAlbumController::class, 'edit'])->name('photo-albums.edit');
        Route::put('/photo-albums/{photoAlbum}', [PhotoAlbumController::class, 'update'])->name('photo-albums.update');
        Route::delete('/photo-albums/{photoAlbum}', [PhotoAlbumController::class, 'destroy'])->name('photo-albums.destroy');
        Route::post('/photo-albums/{photoAlbum}/photos', [PhotoController::class, 'store'])->name('photos.store');
        Route::delete('/photos/{photo}', [PhotoController::class, 'destroy'])->name('photos.destroy');
    });
    Route::get('/photo-albums', [PhotoAlbumController::class, 'index'])->name('photo-albums.index');
    Route::get('/photo-albums/{photoAlbum}', [PhotoAlbumController::class, 'show'])->name('photo-albums.show');
    Route::get('/photos/{photo}/view', [PhotoController::class, 'view'])->name('photos.view');
    Route::get('/photos/{photo}/thumbnail', [PhotoController::class, 'thumbnail'])->name('photos.thumbnail');
    Route::get('/photos/{photo}/download', [PhotoController::class, 'download'])->name('photos.download');

    // The activity log. Admin only, gated in the controller rather than on the
    // route, as it was when this was a single invokable action.
    Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity');
    Route::delete('/activity/{log}', [ActivityLogController::class, 'destroy'])->name('activity.destroy');
    Route::delete('/activity', [ActivityLogController::class, 'destroyMany'])->name('activity.destroyMany');

    // Accounts and the SOP grant matrix. Admin only — the gate is defined in
    // AppServiceProvider, and every controller here assumes it has held.
    Route::middleware('can:administer')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    });
});
