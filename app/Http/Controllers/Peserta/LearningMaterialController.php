<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\LearningMaterial;
use App\Services\EvidenceStorage;
use Illuminate\Http\Request;

class LearningMaterialController extends Controller
{
    private function authorizeMaterial(Request $request, LearningMaterial $material): void
    {
        $user = $request->user();

        abort_unless($material->is_published && $user->mentor_id !== null && $material->created_by === $user->mentor_id, 403);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:80'],
        ]);

        $base = LearningMaterial::visibleTo($user);

        $materials = (clone $base)
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.mb_strtolower(str_replace(['%', '_', '\\'], '', $request->input('q'))).'%';
                $q->whereRaw('LOWER(judul) LIKE ?', [$term]);
            })
            ->when($request->filled('kategori'), fn ($q) => $q->where('kategori', $request->input('kategori')))
            ->orderByDesc('id')
            ->paginate(12)->withQueryString();

        return view('peserta.materials.index', [
            'materials' => $materials,
            'categories' => (clone $base)->whereNotNull('kategori')->distinct()->orderBy('kategori')->pluck('kategori'),
        ]);
    }

    public function show(Request $request, LearningMaterial $material)
    {
        $this->authorizeMaterial($request, $material);

        return view('peserta.materials.show', compact('material'));
    }

    public function file(Request $request, LearningMaterial $material)
    {
        $this->authorizeMaterial($request, $material);
        abort_unless($material->jenis === 'file' && $material->file_path, 404);

        return app(EvidenceStorage::class)->download($material->file_path);
    }
}
