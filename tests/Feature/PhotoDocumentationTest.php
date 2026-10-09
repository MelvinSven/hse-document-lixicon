<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Photo;
use App\Models\PhotoAlbum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PhotoDocumentationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_admin_and_hrd_create_albums_without_a_project(): void
    {
        foreach ([$this->admin(), $this->fullAccessMember()] as $user) {
            $this->actingAs($user)->get(route('photo-albums.create'))->assertOk()->assertSee('Proyek');
            $this->post(route('photo-albums.store'), [
                'title' => 'Pemasangan panel', 'activity_date' => '2026-09-01',
            ])->assertRedirect();
            $album = PhotoAlbum::latest('id')->first();
            $this->assertNull($album->proyek);
            $this->assertNull($album->description);
            $this->assertSame($user->id, $album->uploaded_by);
            $this->get(route('photo-albums.show', $album))->assertOk()->assertSee('Tambah foto');
        }
        $this->assertDatabaseCount('photo_albums', 2);
        $this->assertDatabaseCount('activity_logs', 2);
    }

    public function test_required_metadata_and_future_dates_are_validated(): void
    {
        $this->actingAs($this->admin())->post(route('photo-albums.store'), [])
            ->assertSessionHasErrors(['title', 'activity_date']);
        $this->post(route('photo-albums.store'), [
            'title' => 'Besok', 'activity_date' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors('activity_date');
        $this->assertDatabaseCount('photo_albums', 0);
    }

    public function test_every_account_reads_the_same_albums_and_only_managers_see_write_controls(): void
    {
        $album = PhotoAlbum::factory()->create(['title' => 'Pekerjaan lapangan']);
        foreach ([$this->admin(), $this->fullAccessMember(), $this->member([]), User::factory()->create(['role_id' => null])] as $user) {
            $response = $this->actingAs($user)->get(route('photo-albums.index'))->assertOk()->assertSee('Pekerjaan lapangan');
            $show = $this->get(route('photo-albums.show', $album))->assertOk();
            if ($user->hasFullAccess()) {
                $response->assertSee('Tambah Album');
                $show->assertSee('Tambah foto')->assertSee('Ubah album');
            } else {
                $response->assertDontSee('Tambah Album');
                $show->assertDontSee('Tambah foto')->assertDontSee('Ubah album');
            }
        }
    }

    public function test_department_and_roleless_accounts_cannot_write_directly(): void
    {
        $album = PhotoAlbum::factory()->create();
        $photo = Photo::factory()->create(['photo_album_id' => $album->id]);
        foreach ([$this->member(), User::factory()->create(['role_id' => null])] as $user) {
            $this->actingAs($user)->get(route('photo-albums.create'))->assertForbidden();
            $this->post(route('photo-albums.store'), [])->assertForbidden();
            $this->get(route('photo-albums.edit', $album))->assertForbidden();
            $this->put(route('photo-albums.update', $album), [])->assertForbidden();
            $this->postJson(route('photos.store', $album), [])->assertForbidden();
            $this->delete(route('photos.destroy', $photo))->assertForbidden();
            $this->delete(route('photo-albums.destroy', $album))->assertForbidden();
        }
        $this->assertDatabaseCount('photos', 1);
        $this->assertDatabaseCount('photo_albums', 1);
    }

    public function test_guest_cannot_access_any_photo_route(): void
    {
        $album = PhotoAlbum::factory()->create();
        $photo = Photo::factory()->create(['photo_album_id' => $album->id]);
        foreach (['photo-albums.index', 'photo-albums.create', 'photo-albums.show', 'photo-albums.edit', 'photos.view', 'photos.thumbnail', 'photos.download'] as $route) {
            $params = str_starts_with($route, 'photos.') ? $photo : (in_array($route, ['photo-albums.show', 'photo-albums.edit']) ? $album : []);
            $this->get(route($route, $params))->assertRedirect(route('login'));
        }
        $this->post(route('photo-albums.store'), [])->assertRedirect(route('login'));
        $this->put(route('photo-albums.update', $album), [])->assertRedirect(route('login'));
        $this->post(route('photos.store', $album), [])->assertRedirect(route('login'));
        $this->delete(route('photos.destroy', $photo))->assertRedirect(route('login'));
        $this->delete(route('photo-albums.destroy', $album))->assertRedirect(route('login'));
    }

    public function test_admin_and_hrd_upload_photos_to_each_others_albums(): void
    {
        $admin = $this->admin();
        $hrd = $this->fullAccessMember();
        foreach ([[$admin, $hrd], [$hrd, $admin]] as [$owner, $uploader]) {
            $album = PhotoAlbum::factory()->create(['uploaded_by' => $owner->id]);
            $file = UploadedFile::fake()->image('kegiatan.jpg', 1200, 800);
            $this->actingAs($uploader)->postJson(route('photos.store', $album), ['file' => $file])->assertCreated();
            $photo = $album->photos()->sole();
            $this->assertSame($uploader->id, $photo->uploaded_by);
            Storage::disk('local')->assertExists($photo->file_path);
            $this->assertSame($file->getContent(), Storage::disk('local')->get($photo->file_path));
            Storage::disk('local')->assertExists($photo->thumbnail_path);
            $size = getimagesize(Storage::disk('local')->path($photo->thumbnail_path));
            $this->assertSame([640, 426], array_slice($size, 0, 2));
        }
        $this->assertSame(2, ActivityLog::where('action', 'upload')->where('subject_type', 'Photo')->count());
    }

    public function test_png_and_webp_are_accepted_and_normal_form_upload_has_a_redirect(): void
    {
        $album = PhotoAlbum::factory()->create();
        $this->actingAs($this->admin());
        $this->post(route('photos.store', $album), ['file' => UploadedFile::fake()->image('foto.png')])
            ->assertRedirect(route('photo-albums.show', $album));
        $image = imagecreatetruecolor(10, 10);
        ob_start();
        imagewebp($image);
        $bytes = ob_get_clean();
        imagedestroy($image);
        $this->postJson(route('photos.store', $album), ['file' => UploadedFile::fake()->createWithContent('foto.webp', $bytes)])
            ->assertCreated();
        $this->assertDatabaseCount('photos', 2);
    }

    public function test_invalid_images_oversize_and_multiple_files_are_refused_without_losing_a_success(): void
    {
        $album = PhotoAlbum::factory()->create();
        $this->actingAs($this->admin())->postJson(route('photos.store', $album), ['file' => UploadedFile::fake()->image('baik.jpg')])->assertCreated();
        // A real UploadedFile sniffs content, unlike the fake's extension-based MIME.
        $spoof = UploadedFile::fake()->createWithContent('palsu.jpg', '<script>alert(1)</script>');
        $files = [
            UploadedFile::fake()->create('scan.pdf', 100, 'application/pdf'),
            UploadedFile::fake()->image('animasi.gif'),
            new UploadedFile($spoof->getPathname(), 'palsu.jpg', 'image/jpeg', null, true),
            UploadedFile::fake()->image('besar.jpg')->size(10241),
            [UploadedFile::fake()->image('satu.jpg'), UploadedFile::fake()->image('dua.jpg')],
        ];
        foreach ($files as $file) {
            $this->postJson(route('photos.store', $album), ['file' => $file])->assertUnprocessable()->assertJsonValidationErrors('file');
        }
        $this->assertDatabaseCount('photos', 1);
        Storage::disk('local')->assertExists(Photo::sole()->file_path);
    }

    public function test_retry_after_a_lost_response_does_not_duplicate_a_photo_or_log(): void
    {
        $album = PhotoAlbum::factory()->create();
        $key = (string) Str::uuid();
        $this->actingAs($this->fullAccessMember());
        $first = $this->postJson(route('photos.store', $album), ['file' => UploadedFile::fake()->image('foto.jpg'), 'upload_key' => $key])->assertCreated();
        $this->postJson(route('photos.store', $album), ['file' => UploadedFile::fake()->image('foto.jpg'), 'upload_key' => $key])
            ->assertOk()->assertJsonPath('id', $first->json('id'));
        $this->assertDatabaseCount('photos', 1);
        $this->assertDatabaseCount('activity_logs', 1);
        $this->assertCount(2, Storage::disk('local')->allFiles());
    }

    public function test_originals_and_thumbnails_are_authenticated_and_downloads_preserve_the_original(): void
    {
        $album = PhotoAlbum::factory()->create();
        $file = UploadedFile::fake()->image('documentation.png', 800, 600);
        $this->actingAs($this->admin())->postJson(route('photos.store', $album), ['file' => $file])->assertCreated();
        $photo = Photo::sole();
        $this->actingAs($this->member([]));
        $this->get(route('photos.view', $photo))->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff')->assertStreamedContent($file->getContent());
        $this->get(route('photos.thumbnail', $photo))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('photos.download', $photo))->assertDownload('documentation.png')->assertStreamedContent($file->getContent());
        Storage::disk('local')->delete($photo->thumbnail_path);
        $this->get(route('photos.thumbnail', $photo))->assertOk()->assertHeader('Content-Type', 'image/png');
        Storage::disk('local')->delete($photo->file_path);
        foreach (['photos.view', 'photos.download', 'photos.thumbnail'] as $route) {
            $this->get(route($route, $photo))->assertNotFound();
        }
    }

    public function test_hrd_edits_an_admin_album_without_changing_its_filer(): void
    {
        $owner = $this->admin();
        $album = PhotoAlbum::factory()->create(['uploaded_by' => $owner->id, 'proyek' => 'Cikarang']);
        $this->actingAs($this->fullAccessMember())->get(route('photo-albums.edit', $album))->assertOk();
        $this->put(route('photo-albums.update', $album), ['title' => 'Koreksi judul', 'activity_date' => '2026-09-01', 'proyek' => '', 'description' => 'Selesai'])
            ->assertRedirect(route('photo-albums.show', $album));
        $this->get(route('photo-albums.show', $album))->assertSee('Koreksi judul')->assertSee('Selesai');
        $this->assertSame($owner->id, $album->fresh()->uploaded_by);
        $this->assertNull($album->fresh()->proyek);
        $this->assertDatabaseHas('activity_logs', ['action' => 'edit', 'subject_type' => 'PhotoAlbum']);
    }

    public function test_photo_and_album_deletion_remove_files_and_are_not_logged(): void
    {
        $album = PhotoAlbum::factory()->create(['uploaded_by' => $this->admin()->id]);
        $this->actingAs($this->fullAccessMember());
        foreach (['satu.jpg', 'dua.jpg'] as $name) {
            $this->postJson(route('photos.store', $album), ['file' => UploadedFile::fake()->image($name)])->assertCreated();
        }
        $photo = $album->photos()->first();
        $this->delete(route('photos.destroy', $photo))->assertRedirect(route('photo-albums.show', $album));
        Storage::disk('local')->assertMissing([$photo->file_path, $photo->thumbnail_path]);
        $this->assertDatabaseCount('photos', 1);
        $this->delete(route('photo-albums.destroy', $album))->assertRedirect(route('photo-albums.index'));
        $this->assertDatabaseCount('photos', 0);
        $this->assertDatabaseCount('photo_albums', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('activity_logs', 2);
    }

    public function test_title_and_exact_project_filters_combine_across_pages(): void
    {
        PhotoAlbum::factory()->count(13)->create(['title' => 'Inspeksi panel', 'proyek' => 'Cikarang', 'activity_date' => '2026-09-01']);
        PhotoAlbum::factory()->create(['title' => 'Inspeksi mesin', 'proyek' => 'Cikarang Plant 2']);
        PhotoAlbum::factory()->create(['title' => 'Acara kantor', 'proyek' => null]);
        $response = $this->actingAs($this->member())->get(route('photo-albums.index', ['q' => 'Inspeksi', 'proyek' => 'Cikarang']))
            ->assertOk()->assertSee('13 dari 15 album')->assertDontSee('Inspeksi mesin')->assertDontSee('Acara kantor');
        $this->assertCount(12, $response->viewData('albums'));
        $this->assertStringContainsString('q=Inspeksi', $response->viewData('albums')->url(2));
        $this->assertStringContainsString('proyek=Cikarang', $response->viewData('albums')->url(2));
        $second = $this->get(route('photo-albums.index', ['q' => 'Inspeksi', 'proyek' => 'Cikarang', 'page' => 2]))->assertOk();
        $this->assertCount(1, $second->viewData('albums'));
        $this->get(route('photo-albums.index', ['q' => 'tidak ada']))->assertSee('Tidak ada album yang cocok');
    }

    public function test_gallery_orders_by_activity_date_and_then_upload_order_and_suggests_existing_projects(): void
    {
        $old = PhotoAlbum::factory()->create(['title' => 'Lama', 'activity_date' => '2026-08-01', 'proyek' => 'Bekasi']);
        $first = PhotoAlbum::factory()->create(['title' => 'Baru pertama', 'activity_date' => '2026-09-01', 'proyek' => 'Cikarang']);
        $second = PhotoAlbum::factory()->create(['title' => 'Baru kedua', 'activity_date' => '2026-09-01', 'proyek' => null]);
        $response = $this->actingAs($this->member())->get(route('photo-albums.index'))->assertOk();
        $this->assertSame([$second->id, $first->id, $old->id], $response->viewData('albums')->pluck('id')->all());
        $this->assertSame(['Bekasi', 'Cikarang'], $response->viewData('projects')->all());
        $this->actingAs($this->fullAccessMember())->get(route('photo-albums.create'))->assertSee('photo-projects')->assertSee('Bekasi')->assertSee('Cikarang');
    }

    public function test_title_search_treats_percent_underscore_and_escape_characters_literally(): void
    {
        PhotoAlbum::factory()->create(['title' => 'Progress 50%']);
        PhotoAlbum::factory()->create(['title' => 'Inspection_1']);
        PhotoAlbum::factory()->create(['title' => 'InspectionA1']);
        PhotoAlbum::factory()->create(['title' => 'Selesai!']);
        $this->actingAs($this->member());
        foreach (['%' => 'Progress 50%', '_' => 'Inspection_1', '!' => 'Selesai!'] as $term => $title) {
            $response = $this->get(route('photo-albums.index', ['q' => $term]))->assertOk();
            $this->assertSame([$title], $response->viewData('albums')->pluck('title')->all());
        }
    }

    public function test_partial_album_deletion_keeps_only_photos_whose_originals_remain(): void
    {
        $album = PhotoAlbum::factory()->create();
        $first = Photo::factory()->create(['photo_album_id' => $album->id, 'file_path' => 'first.jpg', 'thumbnail_path' => 'first-thumb.jpg']);
        $second = Photo::factory()->create(['photo_album_id' => $album->id, 'file_path' => 'second.jpg', 'thumbnail_path' => 'second-thumb.jpg']);
        $disk = Storage::disk('local');
        foreach (['first.jpg', 'first-thumb.jpg', 'second.jpg', 'second-thumb.jpg'] as $path) {
            $disk->put($path, 'photo bytes');
        }
        Storage::shouldReceive('disk')->with('local')->andReturn($disk)->byDefault();
        $disk = \Mockery::mock($disk)->makePartial();
        $disk->shouldReceive('delete')->with('second.jpg')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('local')->andReturn($disk);

        $this->actingAs($this->fullAccessMember())->delete(route('photo-albums.destroy', $album))
            ->assertRedirect(route('photo-albums.show', $album))->assertSessionHasErrors();
        $this->assertDatabaseMissing('photos', ['id' => $first->id]);
        $this->assertDatabaseHas('photos', ['id' => $second->id]);
        $this->assertDatabaseHas('photo_albums', ['id' => $album->id]);
        $this->assertFalse($disk->exists('first.jpg'));
        $this->assertTrue($disk->exists('second.jpg'));
        $this->get(route('photos.view', $second))->assertOk()->assertStreamedContent('photo bytes');
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_a_failed_preview_deletion_never_removes_the_original(): void
    {
        $photo = Photo::factory()->create(['file_path' => 'original.jpg', 'thumbnail_path' => 'preview.jpg']);
        $disk = Storage::disk('local');
        $disk->put('original.jpg', 'original bytes');
        $disk->put('preview.jpg', 'preview bytes');
        $disk = \Mockery::mock($disk)->makePartial();
        $disk->shouldReceive('delete')->with('preview.jpg')->once()->andReturn(false);
        $disk->shouldReceive('delete')->with('original.jpg')->never();
        Storage::shouldReceive('disk')->with('local')->andReturn($disk);

        $this->actingAs($this->admin())->delete(route('photos.destroy', $photo))
            ->assertRedirect(route('photo-albums.show', $photo->photo_album_id))->assertSessionHasErrors();
        $this->assertDatabaseHas('photos', ['id' => $photo->id]);
        $this->get(route('photos.view', $photo))->assertOk()->assertStreamedContent('original bytes');
    }

    public function test_empty_gallery_and_navigation_placement(): void
    {
        $response = $this->actingAs($this->member())->get(route('photo-albums.index'))->assertOk()->assertSee('Belum ada album foto.');
        $html = $response->getContent();
        $this->assertLessThan(strpos($html, route('photo-albums.index')), strpos($html, route('videos.index')));
    }
}
