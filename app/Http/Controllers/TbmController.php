<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Photo;
use App\Models\Record;
use App\Models\Tbm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Toolbox Meeting Reports. Every route is behind can:tbm, and a granted role
 * reads and writes every report, not only its own (2026-11-18).
 *
 * store/update answer JSON for the on-screen form, which then posts each
 * photo on its own to TbmPhotoController — so a site's thirty photos never
 * ride in one request against post_max_size.
 */
class TbmController extends Controller
{
    public function index(Request $request): View
    {
        $proyek = trim($request->string('proyek')->toString());
        $dari = $request->date('dari')?->toDateString();
        $sampai = $request->date('sampai')?->toDateString();

        $tbms = Tbm::query()->withCount('photos')
            ->when($proyek !== '', fn (Builder $query) => $query->where('proyek', $proyek))
            ->when($dari, fn (Builder $query) => $query->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn (Builder $query) => $query->whereDate('tanggal', '<=', $sampai))
            ->orderByDesc('tanggal')->orderByDesc('id')->paginate(25)
            ->appends(array_filter(compact('proyek', 'dari', 'sampai')));

        return view('tbm.index', [
            'tbms' => $tbms, 'proyek' => $proyek, 'dari' => $dari, 'sampai' => $sampai,
            'asked' => $proyek !== '' || $dari || $sampai,
            'total' => Tbm::count(),
            'projects' => Tbm::distinct()->orderBy('proyek')->pluck('proyek'),
        ]);
    }

    public function create(): View
    {
        return view('tbm.create', $this->formData(null));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $this->validated($request);
        $tbm = DB::transaction(function () use ($request, $data) {
            $tbm = Tbm::create($data + ['created_by' => $request->user()->id]);
            $this->savePartnerLogo($request, $tbm);
            ActivityLog::record('upload', $tbm, "Membuat laporan TBM \"{$tbm->nomor_tbm}\"");

            return $tbm;
        });

        return $this->saved($request, $tbm, 'Laporan TBM disimpan.', 201);
    }

    public function show(Tbm $tbm): View
    {
        return view('tbm.show', ['tbm' => $tbm->load('photos')]);
    }

    public function print(Tbm $tbm): View
    {
        return view('tbm.print', ['tbm' => $tbm->load('photos')]);
    }

    public function edit(Tbm $tbm): View
    {
        return view('tbm.edit', $this->formData($tbm->load('photos')));
    }

    public function update(Request $request, Tbm $tbm): JsonResponse|RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($request, $tbm, $data) {
            $tbm->update($data);
            $this->savePartnerLogo($request, $tbm);
            ActivityLog::record('edit', $tbm, "Mengubah laporan TBM \"{$tbm->nomor_tbm}\"");
        });

        return $this->saved($request, $tbm, 'Laporan TBM diperbarui.', 200);
    }

    public function destroy(Tbm $tbm): RedirectResponse
    {
        // Photo by photo, stopping at the first failed file removal: the report
        // and every photo not yet reached stay readable, and a retry finishes it.
        foreach ($tbm->photos as $photo) {
            if (! $photo->deleteWithFiles()) {
                return redirect()->route('tbm.show', $tbm)->withErrors('Laporan TBM gagal dihapus. Silakan coba lagi.');
            }
        }
        if ($tbm->partner_logo_path && ! Storage::disk('local')->delete($tbm->partner_logo_path)) {
            return redirect()->route('tbm.show', $tbm)->withErrors('Laporan TBM gagal dihapus. Silakan coba lagi.');
        }
        $tbm->delete();

        return redirect()->route('tbm.index')->with('status', 'Laporan TBM dihapus.');
    }

    /** The other company's logo, for the print header's right-hand box. */
    public function logo(Tbm $tbm): StreamedResponse
    {
        abort_unless($tbm->partner_logo_path && Storage::disk('local')->exists($tbm->partner_logo_path), 404);

        return Storage::disk('local')->response($tbm->partner_logo_path, 'logo', [
            'Content-Type' => $tbm->partner_logo_mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * A new file replaces the logo, the checkbox removes it, neither keeps it.
     * The old file goes only once the row no longer points at it; a failed
     * row write takes the new file back out.
     */
    private function savePartnerLogo(Request $request, Tbm $tbm): void
    {
        $old = $tbm->partner_logo_path;
        $file = $request->file('partner_logo');

        if ($file) {
            $path = $file->store('tbm/'.$tbm->id, 'local');
            abort_unless($path, 500, 'Logo gagal disimpan. Silakan coba lagi.');
            try {
                $tbm->update(['partner_logo_path' => $path, 'partner_logo_mime' => $file->getMimeType()]);
            } catch (Throwable $error) {
                Storage::disk('local')->delete($path);
                throw $error;
            }
        } elseif ($request->boolean('remove_partner_logo')) {
            $tbm->update(['partner_logo_path' => null, 'partner_logo_mime' => null]);
        } else {
            return;
        }

        if ($old) {
            Storage::disk('local')->delete($old);
        }
    }

    private function saved(Request $request, Tbm $tbm, string $message, int $status): JsonResponse|RedirectResponse
    {
        if (! $request->expectsJson()) {
            return redirect()->route('tbm.show', $tbm)->with('status', $message);
        }
        // Kept alive across the photo posts by TbmPhotoController::store, so it
        // lands on the page the browser opens once the photos are up.
        session()->flash('status', $message);

        return response()->json([
            'id' => $tbm->id,
            'update_url' => route('tbm.update', $tbm),
            'photos_url' => route('tbm.photos.store', $tbm),
            'redirect' => route('tbm.show', $tbm),
        ], $status);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'nomor_dokumen' => ['required', 'string', 'max:255'],
            'nomor_tbm' => ['required', 'string', 'max:255'],
            'proyek' => ['required', 'string', 'max:255'],
            'tanggal' => ['required', 'date'],
            'lokasi' => ['required', 'string', 'max:255'],
            'cuaca' => ['required', 'string', 'max:255'],
            'materi' => ['required', 'array', 'min:1'],
            'materi.*' => ['required', 'string', 'max:2000'],
            'groups' => ['required', 'array', 'min:1'],
            'groups.*.name' => ['required', 'string', 'max:255'],
            'groups.*.rows' => ['required', 'array', 'min:1'],
            'groups.*.rows.*.jabatan' => ['required', 'string', 'max:255'],
            'groups.*.rows.*.jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
            'partner_logo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'max:5120'],
            'remove_partner_logo' => ['nullable', 'boolean'],
        ], [
            'materi.required' => 'Isi minimal satu materi penyampaian.',
            'groups.required' => 'Isi minimal satu kelompok tenaga kerja.',
            'groups.*.rows.required' => 'Setiap kelompok perlu minimal satu baris tenaga kerja.',
            'partner_logo.max' => 'Ukuran logo maksimal 5 MB.',
            'partner_logo.*' => 'Logo harus berupa gambar JPG atau PNG.',
        ], [
            'nomor_dokumen' => 'Nomor Dokumen', 'nomor_tbm' => 'Nomor TBM', 'proyek' => 'Nama Proyek',
            'tanggal' => 'Tanggal TBM', 'lokasi' => 'Lokasi TBM', 'cuaca' => 'Cuaca',
            'materi.*' => 'materi', 'groups.*.name' => 'nama kelompok',
            'groups.*.rows.*.jabatan' => 'jabatan', 'groups.*.rows.*.jumlah' => 'jumlah',
        ]);

        // Re-key and keep only the known fields, so the stored JSON is the shape
        // the views read and nothing a client chose to add.
        $data['materi'] = array_values($data['materi']);
        $data['manpower'] = collect($data['groups'])->map(fn (array $group) => [
            'name' => $group['name'],
            'rows' => collect($group['rows'])->map(fn (array $row) => [
                'jabatan' => $row['jabatan'], 'jumlah' => (int) $row['jumlah'],
            ])->values()->all(),
        ])->values()->all();
        unset($data['groups'], $data['partner_logo'], $data['remove_partner_logo']);

        return $data;
    }

    /** @return array<string, mixed> */
    private function formData(?Tbm $tbm): array
    {
        return [
            'tbm' => $tbm,
            'projects' => $this->projects(),
            // shortcut: decodes every report's JSON for its job titles; fine at
            // hundreds of TBMs, move jabatan to its own table past that.
            'jabatan' => Tbm::pluck('manpower')
                ->flatMap(fn ($groups) => collect($groups)->flatMap(fn ($group) => array_column($group['rows'], 'jabatan')))
                ->unique()->sort()->values(),
            'kategori' => collect(['Tampak Depan', 'Tampak Samping', 'Tampak Belakang', 'Absensi'])
                ->merge(DB::table('tbm_photos')->distinct()->orderBy('kategori')->pluck('kategori'))
                ->unique()->values(),
        ];
    }

    /**
     * Project names already on file: every TBM and gallery photo (both open to
     * this user), and only the uploads this user may see.
     */
    private function projects(): Collection
    {
        return collect([Tbm::query(), Record::visibleTo(auth()->user()), Photo::query()])
            ->flatMap(fn (Builder $query) => $query->whereNotNull('proyek')->where('proyek', '!=', '')->distinct()->pluck('proyek'))
            ->unique()->sort()->values();
    }
}
