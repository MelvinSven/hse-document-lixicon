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
use Illuminate\View\View;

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
        $tbm = DB::transaction(function () use ($request) {
            $tbm = Tbm::create($this->validated($request) + ['created_by' => $request->user()->id]);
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
        DB::transaction(function () use ($tbm, $data) {
            $tbm->update($data);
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
        $tbm->delete();

        return redirect()->route('tbm.index')->with('status', 'Laporan TBM dihapus.');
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
        ], [
            'materi.required' => 'Isi minimal satu materi penyampaian.',
            'groups.required' => 'Isi minimal satu kelompok tenaga kerja.',
            'groups.*.rows.required' => 'Setiap kelompok perlu minimal satu baris tenaga kerja.',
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
        unset($data['groups']);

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
