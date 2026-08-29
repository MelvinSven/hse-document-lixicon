<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The video gallery: everyone watches, only Admin files.
 *
 * The split is the point of this suite. It is not a policy — Gate::before hands
 * every ability to a full-access role, so a policy could never say "Admin, and
 * nobody else" — it is the 'administer' gate on the write routes, and the HRD
 * shape is what proves it: full document access, and still no upload button.
 *
 * The player controls are browser-side and cannot be exercised here. What can
 * be is the link parse behind them, since a card is built from the stored id.
 */
class VideoGalleryTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_gallery_lists_videos_for_any_signed_in_account(): void
    {
        $video = Video::factory()->create([
            'title' => 'Serah Terima Proyek Cikarang',
            'proyek' => 'Cikarang Plant',
        ]);

        $this->actingAs($this->member())
            ->get(route('videos.index'))
            ->assertOk()
            ->assertSee('Serah Terima Proyek Cikarang')
            ->assertSee('Cikarang Plant')
            // The player itself, built from the id rather than from the URL.
            ->assertSee('https://www.youtube.com/embed/'.$video->youtube_id, false)
            // The pasted link is stored but never printed — see
            // test_the_card_offers_no_way_out_to_youtube.
            ->assertDontSee($video->youtube_url, false);
    }

    /**
     * The card carries no way out to YouTube: no share control, and no watch
     * link. The gallery is where a company video is watched, and a link out
     * would make this screen a directory of links to somewhere the company does
     * not control who watches.
     *
     * The embed itself is a youtube.com URL and always will be — what this
     * asserts is that no *watch* URL and no share button reach the page.
     */
    public function test_the_card_offers_no_way_out_to_youtube(): void
    {
        Video::factory()->create();

        $html = $this->actingAs($this->member())->get(route('videos.index'))->getContent();

        $this->assertStringNotContainsString('youtube.com/watch', $html);
        $this->assertStringNotContainsString('youtu.be', $html);
        $this->assertStringNotContainsString('Bagikan', $html);
    }

    public function test_a_guest_is_sent_to_the_login_screen(): void
    {
        $this->get(route('videos.index'))->assertRedirect(route('login'));
    }

    public function test_an_empty_gallery_says_so(): void
    {
        $this->actingAs($this->member())
            ->get(route('videos.index'))
            ->assertOk()
            ->assertSee('Belum ada video di galeri.');
    }

    public function test_the_gallery_is_not_narrowed_by_sop_grants(): void
    {
        Video::factory()->create(['title' => 'Profil Perusahaan']);

        // A department granted nothing at all still sees the gallery: a video
        // hangs off no SOP.
        $this->actingAs($this->member([]))
            ->get(route('videos.index'))
            ->assertOk()
            ->assertSee('Profil Perusahaan');
    }

    public function test_only_an_admin_is_offered_the_upload_screen(): void
    {
        $this->actingAs($this->admin())->get(route('videos.create'))->assertOk();

        // Full document access, and still not this: filing a video is
        // administration, not a document permission.
        $this->actingAs($this->fullAccessMember())->get(route('videos.create'))->assertForbidden();
        $this->actingAs($this->member())->get(route('videos.create'))->assertForbidden();
    }

    public function test_the_add_button_is_admin_only(): void
    {
        $this->actingAs($this->admin())
            ->get(route('videos.index'))
            ->assertSee('Tambah Video');

        $this->actingAs($this->fullAccessMember())
            ->get(route('videos.index'))
            ->assertDontSee('Tambah Video');
    }

    public function test_an_admin_files_a_video(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('videos.store'), [
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'title' => 'Induksi K3',
                'description' => 'Video induksi keselamatan kerja.',
                'video_date' => '2026-08-01',
                'proyek' => 'Head Office',
            ])
            ->assertRedirect(route('videos.index'));

        $video = Video::sole();

        $this->assertSame('Induksi K3', $video->title);
        $this->assertSame('dQw4w9WgXcQ', $video->youtube_id);
        $this->assertSame('Head Office', $video->proyek);
        $this->assertSame($admin->id, $video->uploaded_by);
    }

    public function test_filing_a_video_is_logged(): void
    {
        $this->actingAs($this->admin())->post(route('videos.store'), [
            'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'title' => 'Induksi K3',
            'video_date' => '2026-08-01',
            'proyek' => 'Head Office',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'upload',
            'subject_type' => 'Video',
            'description' => 'Menambahkan video "Induksi K3"',
        ]);

        $this->assertSame(1, ActivityLog::count());
    }

    public function test_a_full_access_member_cannot_file_a_video(): void
    {
        $this->actingAs($this->fullAccessMember())
            ->post(route('videos.store'), [
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'title' => 'Induksi K3',
                'video_date' => '2026-08-01',
                'proyek' => 'Head Office',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('videos', 0);
    }

    public function test_the_description_is_the_only_optional_field(): void
    {
        $this->actingAs($this->admin())
            ->post(route('videos.store'), [
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'title' => 'Induksi K3',
                'video_date' => '2026-08-01',
                'proyek' => 'Head Office',
            ])
            ->assertRedirect(route('videos.index'));

        $this->assertNull(Video::sole()->description);

        $this->actingAs($this->admin())
            ->post(route('videos.store'), [
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            ])
            ->assertSessionHasErrors(['title', 'video_date', 'proyek']);
    }

    public function test_a_link_that_is_not_a_youtube_video_is_refused(): void
    {
        $this->actingAs($this->admin())
            ->post(route('videos.store'), [
                'youtube_url' => 'https://vimeo.com/123456789',
                'title' => 'Induksi K3',
                'video_date' => '2026-08-01',
                'proyek' => 'Head Office',
            ])
            ->assertSessionHasErrors('youtube_url');

        $this->assertDatabaseCount('videos', 0);
    }

    public function test_a_future_date_is_refused(): void
    {
        $this->actingAs($this->admin())
            ->post(route('videos.store'), [
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'title' => 'Induksi K3',
                'video_date' => now()->addDay()->toDateString(),
                'proyek' => 'Head Office',
            ])
            ->assertSessionHasErrors('video_date');
    }

    /**
     * Every shape of link people actually paste resolves to the same eleven
     * characters. Video::youtubeId is the one definition; the form's preview
     * mirrors it in JavaScript and cannot be reached from here.
     */
    public function test_every_shape_of_youtube_link_resolves_to_one_id(): void
    {
        $links = [
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=42s',
            'https://www.youtube.com/watch?list=PL123&v=dQw4w9WgXcQ',
            'https://youtu.be/dQw4w9WgXcQ?si=abcdef',
            'https://www.youtube.com/embed/dQw4w9WgXcQ',
            'https://www.youtube.com/shorts/dQw4w9WgXcQ',
            'https://www.youtube.com/live/dQw4w9WgXcQ',
            'https://m.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
            'dQw4w9WgXcQ',
        ];

        foreach ($links as $link) {
            $this->assertSame('dQw4w9WgXcQ', Video::youtubeId($link), $link);
        }

        $this->assertNull(Video::youtubeId('https://vimeo.com/123456789'));
        $this->assertNull(Video::youtubeId('https://www.youtube.com/'));
        $this->assertNull(Video::youtubeId(''));
        $this->assertNull(Video::youtubeId(null));
    }

    public function test_only_an_admin_reaches_the_edit_screen(): void
    {
        $video = Video::factory()->create(['title' => 'Induksi K3']);

        $this->actingAs($this->admin())
            ->get(route('videos.edit', $video))
            ->assertOk()
            ->assertSee('Induksi K3')
            ->assertSee($video->youtube_url, false);

        $this->actingAs($this->fullAccessMember())->get(route('videos.edit', $video))->assertForbidden();
        $this->actingAs($this->member())->get(route('videos.edit', $video))->assertForbidden();
    }

    public function test_the_edit_button_is_admin_only(): void
    {
        $video = Video::factory()->create(['title' => 'Induksi K3']);

        $this->actingAs($this->admin())
            ->get(route('videos.index'))
            ->assertSee(route('videos.edit', $video), false);

        $this->actingAs($this->fullAccessMember())
            ->get(route('videos.index'))
            ->assertDontSee(route('videos.edit', $video), false);
    }

    /**
     * The link is editable and reparsed, which is the whole reason this screen
     * exists: the wrong video pasted under the right title.
     */
    public function test_an_admin_edits_a_video_and_the_new_link_is_reparsed(): void
    {
        $video = Video::factory()->create([
            'title' => 'Induksi K3',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'youtube_id' => 'dQw4w9WgXcQ',
        ]);

        $this->actingAs($this->admin())
            ->put(route('videos.update', $video), [
                'youtube_url' => 'https://youtu.be/aBcDeFgHiJk?si=xyz',
                'title' => 'Induksi K3 (revisi)',
                'description' => 'Diperbarui.',
                'video_date' => '2026-08-02',
                'proyek' => 'Cikarang Plant',
            ])
            ->assertRedirect(route('videos.index'));

        $video->refresh();

        $this->assertSame('Induksi K3 (revisi)', $video->title);
        $this->assertSame('aBcDeFgHiJk', $video->youtube_id);
        $this->assertSame('Cikarang Plant', $video->proyek);
        $this->assertSame('Diperbarui.', $video->description);
    }

    public function test_an_edit_is_logged(): void
    {
        $video = Video::factory()->create(['title' => 'Induksi K3']);

        $this->actingAs($this->admin())->put(route('videos.update', $video), [
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'title' => 'Induksi K3',
            'video_date' => '2026-08-01',
            'proyek' => 'Head Office',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'edit',
            'subject_type' => 'Video',
            'description' => 'Mengubah video "Induksi K3"',
        ]);
    }

    /**
     * Who filed the entry is not overwritten by whoever corrected it. The log
     * carries the correction; this column carries the filing.
     */
    public function test_an_edit_leaves_the_original_filer_in_place(): void
    {
        $filer = $this->admin();

        $this->actingAs($filer)->post(route('videos.store'), [
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'title' => 'Induksi K3',
            'video_date' => '2026-08-01',
            'proyek' => 'Head Office',
        ]);

        $video = Video::sole();
        $other = $this->admin();

        $this->actingAs($other)->put(route('videos.update', $video), [
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'title' => 'Induksi K3',
            'video_date' => '2026-08-01',
            'proyek' => 'Head Office',
        ]);

        $this->assertSame($filer->id, $video->refresh()->uploaded_by);
    }

    public function test_an_edit_is_validated_the_same_way_as_a_new_video(): void
    {
        $video = Video::factory()->create();

        $this->actingAs($this->admin())
            ->put(route('videos.update', $video), [
                'youtube_url' => 'https://vimeo.com/123456789',
                'title' => '',
                'video_date' => now()->addDay()->toDateString(),
                'proyek' => '',
            ])
            ->assertSessionHasErrors(['youtube_url', 'title', 'video_date', 'proyek']);
    }

    public function test_a_member_cannot_edit_a_video(): void
    {
        $video = Video::factory()->create(['title' => 'Induksi K3']);

        foreach ([$this->fullAccessMember(), $this->member()] as $user) {
            $this->actingAs($user)
                ->put(route('videos.update', $video), [
                    'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                    'title' => 'Diubah diam-diam',
                    'video_date' => '2026-08-01',
                    'proyek' => 'Head Office',
                ])
                ->assertForbidden();
        }

        $this->assertSame('Induksi K3', $video->refresh()->title);
    }

    /**
     * The edit card carries the delete as a button in its own button row. A
     * form cannot be nested in another, so the button reaches its own form by
     * id through the HTML `form` attribute — see partials/delete-form. Both
     * halves have to reach the page or the button is inert.
     */
    public function test_the_delete_button_sits_in_the_card_and_carries_its_own_form(): void
    {
        $video = Video::factory()->create();

        $html = $this->actingAs($this->admin())->get(route('videos.edit', $video))->getContent();

        $this->assertStringContainsString('form="video-delete"', $html);
        $this->assertStringContainsString('id="video-delete"', $html);

        // Inside the edit card: the button comes before the edit form closes,
        // and the detached form comes after it. Anchored on the edit form's own
        // action rather than on the first </form> on the page — the layout's
        // logout form in the header comes first.
        $opens = strpos($html, route('videos.update', $video));
        $closes = strpos($html, '</form>', $opens);
        $button = strpos($html, 'form="video-delete"');
        $detached = strpos($html, 'id="video-delete"');

        $this->assertGreaterThan($opens, $button);
        $this->assertLessThan($closes, $button);
        $this->assertGreaterThan($closes, $detached);
    }

    public function test_an_admin_removes_a_video_and_nobody_else_can(): void
    {
        $video = Video::factory()->create();

        $this->actingAs($this->member())
            ->delete(route('videos.destroy', $video))
            ->assertForbidden();

        $this->actingAs($this->fullAccessMember())
            ->delete(route('videos.destroy', $video))
            ->assertForbidden();

        $this->assertDatabaseCount('videos', 1);

        $this->actingAs($this->admin())
            ->delete(route('videos.destroy', $video))
            ->assertRedirect(route('videos.index'));

        $this->assertDatabaseCount('videos', 0);
    }

    public function test_the_box_searches_the_title(): void
    {
        Video::factory()->create(['title' => 'Induksi K3']);
        Video::factory()->create(['title' => 'Profil Perusahaan']);

        $this->actingAs($this->member())
            ->get(route('videos.index', ['q' => 'induksi']))
            ->assertOk()
            ->assertSee('Induksi K3')
            ->assertDontSee('Profil Perusahaan');
    }

    /**
     * Proyek is an equality question, not a substring one — it is picked from a
     * list, and answering it loosely would let one project quietly stand for
     * another whose name begins the same way.
     */
    public function test_the_project_filter_is_exact(): void
    {
        Video::factory()->create(['title' => 'Serah Terima', 'proyek' => 'Cikarang']);
        Video::factory()->create(['title' => 'Progres Bulanan', 'proyek' => 'Cikarang Plant 2']);

        $this->actingAs($this->member())
            ->get(route('videos.index', ['proyek' => 'Cikarang']))
            ->assertOk()
            ->assertSee('Serah Terima')
            ->assertDontSee('Progres Bulanan');
    }

    public function test_the_two_controls_narrow_together(): void
    {
        Video::factory()->create(['title' => 'Induksi K3', 'proyek' => 'Head Office']);
        Video::factory()->create(['title' => 'Induksi K3', 'proyek' => 'Cikarang']);
        Video::factory()->create(['title' => 'Profil Perusahaan', 'proyek' => 'Head Office']);

        $response = $this->actingAs($this->member())
            ->get(route('videos.index', ['q' => 'induksi', 'proyek' => 'Head Office']))
            ->assertOk();

        $this->assertSame(1, $response->viewData('videos')->total());
    }

    /**
     * The options are built from what is actually filed, so the list can never
     * offer an answer of nothing — and one project holding three videos is one
     * option, not three.
     */
    public function test_the_project_options_are_the_projects_on_file(): void
    {
        Video::factory()->count(3)->create(['proyek' => 'Head Office']);
        Video::factory()->create(['proyek' => 'Cikarang']);

        $projects = $this->actingAs($this->member())
            ->get(route('videos.index'))
            ->assertOk()
            ->viewData('projects');

        $this->assertSame(['Cikarang', 'Head Office'], $projects->all());
    }

    public function test_both_controls_travel_with_the_page_links(): void
    {
        Video::factory()->count(13)->create(['title' => 'Induksi K3', 'proyek' => 'Head Office']);

        $html = $this->actingAs($this->member())
            ->get(route('videos.index', ['q' => 'induksi', 'proyek' => 'Head Office']))
            ->assertOk()
            ->getContent();

        // Page two must answer the same question page one did.
        $this->assertStringContainsString('q=induksi', $html);
        $this->assertStringContainsString('page=2', $html);
    }

    /**
     * An empty archive and an empty answer are different sentences: one is an
     * invitation to file the first video, the other is "try another word".
     */
    public function test_an_empty_answer_reads_differently_from_an_empty_gallery(): void
    {
        $member = $this->member();

        $this->actingAs($member)
            ->get(route('videos.index'))
            ->assertSee('Belum ada video di galeri.');

        Video::factory()->create(['title' => 'Induksi K3']);

        $this->actingAs($member)
            ->get(route('videos.index', ['q' => 'tidak ada yang begini']))
            ->assertSee('Tidak ada video yang cocok dengan pencarian itu.')
            ->assertDontSee('Belum ada video di galeri.');
    }

    public function test_the_clear_control_appears_only_while_something_is_asked(): void
    {
        Video::factory()->create();
        $member = $this->member();

        $this->actingAs($member)->get(route('videos.index'))->assertDontSee('Bersihkan');
        $this->actingAs($member)->get(route('videos.index', ['q' => 'induksi']))->assertSee('Bersihkan');
    }

    public function test_the_newest_video_is_listed_first(): void
    {
        Video::factory()->create(['title' => 'Yang Lama', 'video_date' => '2025-01-01']);
        Video::factory()->create(['title' => 'Yang Baru', 'video_date' => '2026-08-01']);

        $this->actingAs($this->member())
            ->get(route('videos.index'))
            ->assertOk()
            ->assertSeeInOrder(['Yang Baru', 'Yang Lama']);
    }

    public function test_the_gallery_paginates(): void
    {
        Video::factory()->count(13)->create();

        $this->actingAs($this->member())
            ->get(route('videos.index'))
            ->assertOk()
            ->assertSee(route('videos.index').'?page=2', false);
    }
}
