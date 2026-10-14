<?php

namespace Tests\Feature;

use App\Models\Photo;
use App\Models\PhotoAlbum;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PhotoGalleryMigrationTest extends TestCase
{
    use DatabaseMigrations;

    private function migration()
    {
        return require database_path('migrations/2026_10_09_000002_make_photos_independent_of_albums.php');
    }

    public function test_existing_album_images_become_gallery_entries_without_moving_files(): void
    {
        Storage::fake('local');
        $this->migration()->down();
        $uploader = $this->admin();
        $album = PhotoAlbum::factory()->create(['title' => 'Pekerjaan lama', 'activity_date' => '2026-09-01', 'proyek' => 'Cikarang', 'description' => 'Dokumentasi tersimpan']);
        $ids = [];
        foreach (['one.jpg', 'two.jpg'] as $name) {
            $path = 'photos/'.$album->id.'/'.$name;
            Storage::disk('local')->put($path, 'unchanged '.$name);
            $ids[] = DB::table('photos')->insertGetId([
                'photo_album_id' => $album->id, 'upload_key' => (string) Str::uuid(),
                'original_name' => $name, 'file_path' => $path, 'file_size' => 100,
                'mime_type' => 'image/jpeg', 'uploaded_by' => $uploader->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $this->migration()->up();
        $photos = Photo::orderBy('id')->get();
        $this->assertSame($ids, $photos->pluck('id')->all());
        foreach ($photos as $photo) {
            $this->assertSame('Pekerjaan lama', $photo->title);
            $this->assertSame('2026-09-01', $photo->activity_date->toDateString());
            $this->assertSame('Cikarang', $photo->proyek);
            $this->assertSame('Dokumentasi tersimpan', $photo->description);
            $this->assertSame($uploader->id, $photo->uploaded_by);
            $this->assertSame('unchanged '.$photo->original_name, Storage::disk('local')->get($photo->file_path));
        }
        $response = $this->actingAs($this->member())->get(route('photos.index'))->assertOk()->assertSee('2 foto');
        $this->assertEqualsCanonicalizing($ids, $response->viewData('photos')->pluck('id')->all());
    }

    public function test_rollback_and_reapply_preserve_new_images_and_independent_metadata(): void
    {
        Storage::fake('local');
        $album = PhotoAlbum::factory()->create(['title' => 'Judul album lama']);
        $edited = Photo::factory()->create(['photo_album_id' => $album->id, 'title' => 'Koreksi individual', 'proyek' => null, 'description' => 'Koreksi foto lama']);
        $new = Photo::factory()->create(['title' => 'Foto baru', 'proyek' => 'Bekasi', 'description' => 'Tanpa album']);
        foreach ([$edited, $new] as $photo) {
            Storage::disk('local')->put($photo->file_path, 'original '.$photo->id);
        }
        $before = Photo::orderBy('id')->get()->map(fn ($photo) => $photo->only(['id', 'title', 'activity_date', 'proyek', 'description', 'file_path', 'uploaded_by']))->toArray();
        $this->migration()->down();
        foreach (DB::table('photos')->get() as $photo) {
            $this->assertNotNull($photo->photo_album_id);
            $this->assertSame('original '.$photo->id, Storage::disk('local')->get($photo->file_path));
        }
        $this->migration()->up();
        $after = Photo::orderBy('id')->get()->map(fn ($photo) => $photo->only(['id', 'title', 'activity_date', 'proyek', 'description', 'file_path', 'uploaded_by']))->toArray();
        $this->assertEquals($before, $after);
        $this->assertSame('Judul album lama', $album->fresh()->title);
    }
}
