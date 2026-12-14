<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Models\LearningMaterial;
use App\Services\EvidenceStorage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LearningMaterialController extends Controller
{
    public const FILE_TYPES = 'pdf,jpg,jpeg,png,doc,docx,xls,xlsx,ppt,pptx,zip,txt';

    private function authorizeMaterial(Request $request, LearningMaterial $material): void
    {
        abort_unless($material->created_by === $request->user()->id, 403);
    }

    private function rules(Request $request, ?LearningMaterial $material = null): array
    {
        $jenis = $request->input('jenis');

        return [
            'jenis' => ['required', Rule::in(LearningMaterial::TYPES)],
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'kategori' => ['nullable', 'string', 'max:80'],
            'is_published' => ['nullable', 'boolean'],
            'url' => [Rule::requiredIf($jenis === 'link'), 'nullable', 'url:http,https', 'max:2048'],
            'berkas' => [Rule::requiredIf($jenis === 'file' && ! $material?->file_path), 'nullable', 'file', 'mimes:'.self::FILE_TYPES, 'max:4096'],
            'konten' => [Rule::requiredIf($jenis === 'text'), 'nullable', 'string', 'max:20000'],
        ];
    }

    private function messages(): array
    {
        return [
            'url.required' => 'Isi tautan materi.',
            'url.url' => 'Tautan harus diawali http:// atau https://.',
            'berkas.required' => 'Unggah berkas materi.',
            'berkas.mimes' => 'Berkas harus berformat PDF, gambar, Office, ZIP, atau TXT.',
            'berkas.max' => 'Ukuran berkas maksimal 4 MB.',
            'konten.required' => 'Isi konten materi.',
        ];
    }

    public function index(Request $request)
    {
        $mentor = $request->user();
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'in:terbit,draf'],
        ]);

        $base = LearningMaterial::where('created_by', $mentor->id);

        $materials = (clone $base)
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.mb_strtolower(str_replace(['%', '_', '\\'], '', $request->input('q'))).'%';
                $q->whereRaw('LOWER(judul) LIKE ?', [$term]);
            })
            ->when($request->filled('kategori'), fn ($q) => $q->where('kategori', $request->input('kategori')))
            ->when($request->filled('status'), fn ($q) => $q->where('is_published', $request->input('status') === 'terbit'))
            ->orderByDesc('id')
            ->paginate(15)->withQueryString();

        return view('mentor.materials.index', [
            'materials' => $materials,
            'categories' => (clone $base)->whereNotNull('kategori')->distinct()->orderBy('kategori')->pluck('kategori'),
            'total' => (clone $base)->count(),
            'published' => (clone $base)->where('is_published', true)->count(),
        ]);
    }

    public function create()
    {
        return view('mentor.materials.form', ['material' => null]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules($request), $this->messages());
        $storage = app(EvidenceStorage::class);

        $path = $validated['jenis'] === 'file' && $request->hasFile('berkas')
            ? $storage->store($request->file('berkas'), EvidenceStorage::FOLDER_MATERIAL)
            : null;

        try {
            LearningMaterial::create([
                'created_by' => $request->user()->id,
                'judul' => $validated['judul'],
                'deskripsi' => $validated['deskripsi'] ?? null,
                'kategori' => $validated['kategori'] ?? null,
                'jenis' => $validated['jenis'],
                'url' => $validated['jenis'] === 'link' ? $validated['url'] : null,
                'file_path' => $path,
                'konten' => $validated['jenis'] === 'text' ? $validated['konten'] : null,
                'is_published' => $request->boolean('is_published'),
            ]);
        } catch (\Throwable $e) {
            $storage->deleteQuietly($path);

            throw $e;
        }

        return redirect()->route('mentor.materials.index')->with('success', 'Materi berhasil ditambahkan.');
    }

    public function edit(Request $request, LearningMaterial $material)
    {
        $this->authorizeMaterial($request, $material);

        return view('mentor.materials.form', compact('material'));
    }

    public function update(Request $request, LearningMaterial $material)
    {
        $this->authorizeMaterial($request, $material);
        $validated = $request->validate($this->rules($request, $material), $this->messages());
        $storage = app(EvidenceStorage::class);

        $oldPath = $material->file_path;
        $newPath = $validated['jenis'] === 'file' && $request->hasFile('berkas')
            ? $storage->store($request->file('berkas'), EvidenceStorage::FOLDER_MATERIAL)
            : null;
        $keepPath = $validated['jenis'] === 'file' ? ($newPath ?? $oldPath) : null;

        try {
            $material->update([
                'judul' => $validated['judul'],
                'deskripsi' => $validated['deskripsi'] ?? null,
                'kategori' => $validated['kategori'] ?? null,
                'jenis' => $validated['jenis'],
                'url' => $validated['jenis'] === 'link' ? $validated['url'] : null,
                'file_path' => $keepPath,
                'konten' => $validated['jenis'] === 'text' ? $validated['konten'] : null,
                'is_published' => $request->boolean('is_published'),
            ]);
        } catch (\Throwable $e) {
            $storage->deleteQuietly($newPath);

            throw $e;
        }

        if ($oldPath && $oldPath !== $keepPath) {
            $storage->deleteQuietly($oldPath);
        }

        return redirect()->route('mentor.materials.index')->with('success', 'Materi berhasil diperbarui.');
    }

    public function publish(Request $request, LearningMaterial $material)
    {
        $this->authorizeMaterial($request, $material);
        $material->update(['is_published' => ! $material->is_published]);

        return back()->with('success', $material->is_published ? 'Materi diterbitkan dan terlihat oleh peserta.' : 'Materi disembunyikan dari peserta.');
    }

    public function destroy(Request $request, LearningMaterial $material)
    {
        $this->authorizeMaterial($request, $material);
        $path = $material->file_path;
        $material->delete();
        app(EvidenceStorage::class)->deleteQuietly($path);

        return redirect()->route('mentor.materials.index')->with('success', 'Materi berhasil dihapus.');
    }

    public function file(Request $request, LearningMaterial $material)
    {
        $this->authorizeMaterial($request, $material);
        abort_unless($material->jenis === 'file' && $material->file_path, 404);

        return app(EvidenceStorage::class)->download($material->file_path);
    }
}
