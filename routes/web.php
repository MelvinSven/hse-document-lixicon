<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\FormTemplateController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\RecordController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SopController;
use App\Http\Controllers\SopDocumentController;
use App\Http\Controllers\TbmController;
use App\Http\Controllers\TbmPhotoController;
use App\Http\Controllers\TbmTemplateController;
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
    Route::post('/sops/{sop}/forms/import', [FormController::class, 'import'])->name('forms.import');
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
    // Both galleries gate each verb separately, granted per role on the Peran
    // screen (2026-11-04) — see Role::mediaAccess(). Gate::before excludes
    // these abilities, so full access does not imply them.
    Route::get('/videos', [VideoController::class, 'index'])->middleware('can:video.view')->name('videos.index');
    Route::get('/videos/create', [VideoController::class, 'create'])->middleware('can:video.create')->name('videos.create');
    Route::post('/videos', [VideoController::class, 'store'])->middleware('can:video.create')->name('videos.store');
    Route::get('/videos/{video}/edit', [VideoController::class, 'edit'])->middleware('can:video.edit')->name('videos.edit');
    Route::put('/videos/{video}', [VideoController::class, 'update'])->middleware('can:video.edit')->name('videos.update');
    Route::delete('/videos/{video}', [VideoController::class, 'destroy'])->middleware('can:video.delete')->name('videos.destroy');

    Route::get('/photos/create', [PhotoController::class, 'create'])->middleware('can:photo.create')->name('photos.create');
    Route::post('/photos', [PhotoController::class, 'store'])->middleware('can:photo.create')->name('photos.store');
    Route::get('/photos/{photo}/edit', [PhotoController::class, 'edit'])->middleware('can:photo.edit')->name('photos.edit');
    Route::put('/photos/{photo}', [PhotoController::class, 'update'])->middleware('can:photo.edit')->name('photos.update');
    Route::delete('/photos/{photo}', [PhotoController::class, 'destroy'])->middleware('can:photo.delete')->name('photos.destroy');
    Route::get('/photos', [PhotoController::class, 'index'])->middleware('can:photo.view')->name('photos.index');
    // Preserve old bookmarks without exposing album creation or management.
    Route::get('/photo-albums', fn () => redirect()->route('photos.index'));
    Route::get('/photo-albums/{path}', fn () => redirect()->route('photos.index'))->where('path', '.*');
    Route::get('/photos/{photo}/view', [PhotoController::class, 'view'])->middleware('can:photo.view')->name('photos.view');
    Route::get('/photos/{photo}/thumbnail', [PhotoController::class, 'thumbnail'])->middleware('can:photo.view')->name('photos.thumbnail');
    Route::get('/photos/{photo}/download', [PhotoController::class, 'download'])->middleware('can:photo.view')->name('photos.download');

    // Toolbox Meeting Reports, filled in on screen. One checkbox on the role
    // grants every route here; see the 'tbm' gate in AppServiceProvider.
    Route::middleware('can:tbm')->group(function () {
        Route::resource('tbm', TbmController::class);
        Route::get('/tbm/{tbm}/print', [TbmController::class, 'print'])->name('tbm.print');
        Route::get('/tbm/{tbm}/logo', [TbmController::class, 'logo'])->name('tbm.logo');
        // Photos post one file per request, after the report itself is saved.
        Route::post('/tbm/{tbm}/photos', [TbmPhotoController::class, 'store'])->name('tbm.photos.store');
        Route::put('/tbm-photos/{photo}', [TbmPhotoController::class, 'update'])->name('tbm.photos.update');
        Route::delete('/tbm-photos/{photo}', [TbmPhotoController::class, 'destroy'])->name('tbm.photos.destroy');
        Route::get('/tbm-photos/{photo}/view', [TbmPhotoController::class, 'view'])->name('tbm.photos.view');
        Route::get('/tbm-photos/{photo}/thumbnail', [TbmPhotoController::class, 'thumbnail'])->name('tbm.photos.thumbnail');
        Route::get('/tbm-photos/{photo}/download', [TbmPhotoController::class, 'download'])->name('tbm.photos.download');
        // Templates belong to the account's own project; see TbmTemplateController.
        Route::post('/tbm-templates', [TbmTemplateController::class, 'store'])->name('tbm.templates.store');
        Route::delete('/tbm-templates/{template}', [TbmTemplateController::class, 'destroy'])->name('tbm.templates.destroy');
        Route::post('/tbm-templates/{template}/photos', [TbmTemplateController::class, 'storePhoto'])->name('tbm.templates.photos.store');
        Route::get('/tbm-templates/{template}/photos/{index}', [TbmTemplateController::class, 'photo'])->whereNumber('index')->name('tbm.templates.photo');
        Route::get('/tbm-templates/{template}/logo', [TbmTemplateController::class, 'logo'])->name('tbm.templates.logo');
    });

    // The activity log. Admin only, gated in the controller rather than on the
    // route, as it was when this was a single invokable action.
    Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity');
    Route::delete('/activity/{log}', [ActivityLogController::class, 'destroy'])->name('activity.destroy');
    Route::delete('/activity', [ActivityLogController::class, 'destroyMany'])->name('activity.destroyMany');

    // Accounts and the SOP grant matrix. Admin only — the gate is defined in
    // AppServiceProvider, and every controller here assumes it has held.
    Route::middleware('can:administer')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        Route::resource('projects', ProjectController::class)->except(['show']);
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    });
});
