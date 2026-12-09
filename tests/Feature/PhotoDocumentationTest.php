<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Photo;
use App\Models\PhotoAlbum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoDocumentationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function metadata(array $overrides = []): array
    {
        return array_replace(['title' => 'Pemasangan panel', 'activity_date' => '2026-09-01'], $overrides);
    }

    public function test_admin_and_hrd_upload_one_independent_image_without_a_project(): void
    {
        foreach ([$this->admin(), $this->fullAccessMember()] as $user) {
            $this->actingAs($user)->get(route('photos.create'))->assertOk()->assertDontSee('album');
            $file = UploadedFile::fake()->image('foto.jpg', 1200, 800);
            $this->post(route('photos.store'), $this->metadata() + ['file' => $file])->assertRedirect(route('photos.index'));
            $photo = Photo::latest('id')->first();
            $this->assertNull($photo->photo_album_id);
            $this->assertNull($photo->proyek);
            $this->assertNull($photo->description);
            $this->assertSame($user->id, $photo->uploaded_by);
            $this->assertSame($file->getContent(), Storage::disk('local')->get($photo->file_path));
            Storage::disk('local')->assertExists($photo->thumbnail_path);
            $this->get(route('photos.index'))->assertOk()->assertSee('Pemasangan panel')->assertSee(route('photos.thumbnail', $photo), false);
        }
        $this->assertDatabaseCount('photos', 2);
        $this->assertDatabaseCount('photo_albums', 0);
        $this->assertSame(2, ActivityLog::where('action', 'upload')->where('subject_type', 'Photo')->count());
    }

    public function test_every_account_reads_the_grid_and_only_managers_see_write_controls(): void
    {
        $photos = Photo::factory()->count(2)->create();
        foreach ([$this->admin(), $this->fullAccessMember(), $this->member([]), User::factory()->create(['role_id' => null])] as $user) {
            $response = $this->actingAs($user)->get(route('photos.index'))->assertOk()->assertSee('2 foto')->assertDontSee('Tambah Album');
            foreach ($photos as $photo) {
                $response->assertSee($photo->title)->assertSee(route('photos.thumbnail', $photo), false);
            }
            if ($user->hasFullAccess()) {
                $response->assertSee('Unggah Foto')->assertSee(route('photos.edit', $photos[0]), false);
            } else {
                $response->assertDontSee('Unggah Foto')->assertDontSee(route('photos.edit', $photos[0]), false);
            }
        }
    }

    public function test_departments_and_roleless_accounts_cannot_write_directly(): void
    {
        $photo = Photo::factory()->create();
        foreach ([$this->member(), User::factory()->create(['role_id' => null])] as $user) {
            $this->actingAs($user)->get(route('photos.create'))->assertForbidden();
            $this->post(route('photos.store'), [])->assertForbidden();
            $this->get(route('photos.edit', $photo))->assertForbidden();
            $this->put(route('photos.update', $photo), [])->assertForbidden();
            $this->delete(route('photos.destroy', $photo))->assertForbidden();
        }
        $this->assertDatabaseCount('photos', 1);
    }

    public function test_guests_cannot_access_any_photo_route(): void
    {
        $photo = Photo::factory()->create();
        foreach (['photos.index', 'photos.create', 'photos.edit', 'photos.view', 'photos.thumbnail', 'photos.download'] as $route) {
            $this->get(route($route, in_array($route, ['photos.index', 'photos.create']) ? [] : $photo))->assertRedirect(route('login'));
        }
        $this->post(route('photos.store'), [])->assertRedirect(route('login'));
        $this->put(route('photos.update', $photo), [])->assertRedirect(route('login'));
        $this->delete(route('photos.destroy', $photo))->assertRedirect(route('login'));
    }

    public function test_upload_form_and_server_accept_exactly_one_image(): void
    {
        $html = $this->actingAs($this->admin())->get(route('photos.create'))->assertOk()->getContent();
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $inputs = (new \DOMXPath($document))->query('//input[@type="file"]');
        $this->assertCount(1, $inputs);
        $this->assertFalse($inputs[0]->hasAttribute('multiple'));
        $this->postJson(route('photos.store'), $this->metadata() + ['file' => [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.jpg')]])
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->assertDatabaseCount('photos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_metadata_and_future_dates_are_validated_before_saving(): void
    {
        $this->actingAs($this->admin())->postJson(route('photos.store'), ['file' => UploadedFile::fake()->image('foto.jpg')])
            ->assertJsonValidationErrors(['title', 'activity_date']);
        $this->postJson(route('photos.store'), $this->metadata(['activity_date' => now()->addDay()->toDateString()]) + ['file' => UploadedFile::fake()->image('foto.jpg')])
            ->assertJsonValidationErrors('activity_date');
        $this->postJson(route('photos.store'), $this->metadata())->assertJsonValidationErrors('file');
        $this->assertDatabaseCount('photos', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_jpeg_png_and_webp_are_accepted_with_a_ten_mb_ceiling(): void
    {
        $this->actingAs($this->fullAccessMember());
        foreach (['jpg', 'png', 'webp'] as $extension) {
            $this->postJson(route('photos.store'), $this->metadata() + ['file' => UploadedFile::fake()->image('foto.'.$extension)->size(10240)])->assertCreated();
        }
        $this->postJson(route('photos.store'), $this->metadata() + ['file' => UploadedFile::fake()->image('besar.jpg')->size(10241)])->assertJsonValidationErrors('file');
        $this->assertDatabaseCount('photos', 3);
    }

    public function test_unsupported_and_disguised_files_are_rejected(): void
    {
        $spoof = UploadedFile::fake()->createWithContent('palsu.jpg', '<script>alert(1)</script>');
        $this->actingAs($this->admin());
        foreach ([UploadedFile::fake()->create('scan.pdf', 100, 'application/pdf'), UploadedFile::fake()->image('animasi.gif'), new UploadedFile($spoof->getPathname(), 'palsu.jpg', 'image/jpeg', null, true)] as $file) {
            $this->postJson(route('photos.store'), $this->metadata() + ['file' => $file])->assertUnprocessable()->assertJsonValidationErrors('file');
        }
        $this->assertDatabaseCount('photos', 0);
    }

    public function test_originals_and_thumbnails_are_private_and_missing_files_return_404(): void
    {
        $file = UploadedFile::fake()->image('documentation.png', 800, 600);
        $this->actingAs($this->admin())->postJson(route('photos.store'), $this->metadata() + ['file' => $file])->assertCreated();
        $photo = Photo::sole();
        $this->actingAs($this->member([]));
        $this->get(route('photos.view', $photo))->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff')->assertStreamedContent($file->getContent());
        $this->get(route('photos.thumbnail', $photo))->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('Cache-Control', 'max-age=86400, private');
        $this->get(route('photos.view', $photo))->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('photos.download', $photo))->assertDownload('documentation.png')->assertStreamedContent($file->getContent());
        Storage::disk('local')->delete($photo->thumbnail_path);
        $this->get(route('photos.thumbnail', $photo))->assertOk()->assertHeader('Content-Type', 'image/png');
        Storage::disk('local')->delete($photo->file_path);
        foreach (['photos.view', 'photos.download', 'photos.thumbnail'] as $route) {
            $this->get(route($route, $photo))->assertNotFound();
        }
    }

    public function test_managers_edit_each_others_photos_without_changing_the_filer(): void
    {
        foreach ([[$this->admin(), $this->fullAccessMember()], [$this->fullAccessMember(), $this->admin()]] as [$owner, $editor]) {
            $photo = Photo::factory()->create(['uploaded_by' => $owner->id, 'proyek' => 'Cikarang']);
            $this->actingAs($editor)->get(route('photos.edit', $photo))->assertOk()->assertSee($photo->title);
            $this->put(route('photos.update', $photo), $this->metadata(['title' => 'Judul dikoreksi', 'proyek' => '', 'description' => 'Selesai']))->assertRedirect(route('photos.index'));
            $this->get(route('photos.index'))->assertSee('Judul dikoreksi')->assertSee('Selesai');
            $this->assertSame($owner->id, $photo->fresh()->uploaded_by);
            $this->assertNull($photo->fresh()->proyek);
        }
        $this->assertSame(2, ActivityLog::where('action', 'edit')->where('subject_type', 'Photo')->count());
    }

    public function test_editing_a_migrated_photo_does_not_change_its_former_album_or_siblings(): void
    {
        $album = PhotoAlbum::factory()->create(['title' => 'Judul lama']);
        $photos = Photo::factory()->count(2)->create(['photo_album_id' => $album->id, 'title' => 'Judul lama']);
        $this->actingAs($this->fullAccessMember())->put(route('photos.update', $photos[0]), $this->metadata(['title' => 'Judul sendiri']))->assertRedirect();
        $this->assertSame('Judul sendiri', $photos[0]->fresh()->title);
        $this->assertSame('Judul lama', $photos[1]->fresh()->title);
        $this->assertSame('Judul lama', $album->fresh()->title);
    }

    public function test_deleting_a_photo_removes_only_its_files_without_logging_deletion(): void
    {
        $this->actingAs($this->admin());
        foreach (['satu.jpg', 'dua.jpg'] as $name) {
            $this->postJson(route('photos.store'), $this->metadata() + ['file' => UploadedFile::fake()->image($name)])->assertCreated();
        }
        $photo = Photo::first();
        $other = Photo::latest('id')->first();
        $this->actingAs($this->fullAccessMember())->delete(route('photos.destroy', $photo))->assertRedirect(route('photos.index'));
        Storage::disk('local')->assertMissing([$photo->file_path, $photo->thumbnail_path]);
        Storage::disk('local')->assertExists([$other->file_path, $other->thumbnail_path]);
        $this->assertDatabaseCount('photos', 1);
        $this->assertDatabaseCount('activity_logs', 2);
    }

    public function test_failed_preview_deletion_keeps_the_original_readable(): void
    {
        $photo = Photo::factory()->create(['file_path' => 'original.jpg', 'thumbnail_path' => 'preview.jpg']);
        $disk = Storage::disk('local');
        $disk->put('original.jpg', 'original bytes');
        $disk->put('preview.jpg', 'preview bytes');
        $disk = \Mockery::mock($disk)->makePartial();
        $disk->shouldReceive('delete')->with('preview.jpg')->once()->andReturn(false);
        $disk->shouldReceive('delete')->with('original.jpg')->never();
        Storage::shouldReceive('disk')->with('local')->andReturn($disk);
        $this->actingAs($this->admin())->delete(route('photos.destroy', $photo))->assertRedirect(route('photos.index'))->assertSessionHasErrors();
        $this->assertDatabaseHas('photos', ['id' => $photo->id]);
        $this->get(route('photos.view', $photo))->assertOk()->assertStreamedContent('original bytes');
    }

    public function test_title_and_exact_project_filters_combine_across_pages_and_sort_newest_first(): void
    {
        $matching = Photo::factory()->count(13)->create(['title' => 'Inspeksi panel', 'proyek' => 'Cikarang', 'activity_date' => '2026-09-01']);
        Photo::factory()->create(['title' => 'Inspeksi mesin', 'proyek' => 'Cikarang Plant 2']);
        Photo::factory()->create(['title' => 'Acara kantor', 'proyek' => null]);
        $response = $this->actingAs($this->member())->get(route('photos.index', ['q' => 'Inspeksi', 'proyek' => 'Cikarang']))->assertOk()->assertSee('13 dari 15 foto')->assertDontSee('Inspeksi mesin')->assertDontSee('Acara kantor');
        $this->assertSame($matching->pluck('id')->reverse()->take(12)->values()->all(), $response->viewData('photos')->pluck('id')->all());
        $this->assertStringContainsString('q=Inspeksi', $response->viewData('photos')->url(2));
        $this->assertStringContainsString('proyek=Cikarang', $response->viewData('photos')->url(2));
        $this->assertCount(1, $this->get(route('photos.index', ['q' => 'Inspeksi', 'proyek' => 'Cikarang', 'page' => 2]))->viewData('photos'));
        $this->get(route('photos.index', ['q' => 'tidak ada']))->assertSee('Tidak ada foto yang cocok');
        $this->actingAs($this->admin())->get(route('photos.create'))->assertSee('photo-projects')->assertSee('Cikarang Plant 2');
    }

    public function test_title_search_treats_sql_wildcards_literally(): void
    {
        foreach (['Progress 50%', 'Inspection_1', 'InspectionA1', 'Selesai!'] as $title) {
            Photo::factory()->create(['title' => $title]);
        }
        $this->actingAs($this->member());
        foreach (['%' => 'Progress 50%', '_' => 'Inspection_1', '!' => 'Selesai!'] as $term => $title) {
            $response = $this->get(route('photos.index', ['q' => $term]))->assertOk();
            $this->assertSame([$title], $response->viewData('photos')->pluck('title')->all());
        }
    }

    public function test_empty_gallery_navigation_and_former_album_bookmarks(): void
    {
        $html = $this->actingAs($this->member())->get(route('photos.index'))->assertOk()->assertSee('Belum ada foto di galeri.')->getContent();
        $this->assertLessThan(strpos($html, route('photos.index')), strpos($html, route('videos.index')));
        $this->get('/photo-albums')->assertRedirect('/photos');
        $this->get('/photo-albums/1')->assertRedirect('/photos');
        $this->actingAs($this->admin())->post('/photo-albums', [])->assertStatus(405);
    }
}
