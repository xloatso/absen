<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Services\EvidenceStorage;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    public const FILE_TYPES = 'pdf,jpg,jpeg,png,doc,docx,xls,xlsx,ppt,pptx,zip,txt';

    private function authorizeTask(Request $request, Task $task): void
    {
        abort_unless($task->user_id === $request->user()->id, 403);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $request->validate(['status' => ['nullable', Rule::in(Task::STATUSES)]]);

        $counts = Task::where('user_id', $user->id)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        $tasks = Task::where('user_id', $user->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByRaw("CASE WHEN status = 'approved' THEN 1 ELSE 0 END")
            ->orderByRaw('tenggat IS NULL')
            ->orderBy('tenggat')
            ->orderByDesc('id')
            ->paginate(15)->withQueryString();

        return view('peserta.tasks.index', compact('tasks', 'counts'));
    }

    public function show(Request $request, Task $task)
    {
        $this->authorizeTask($request, $task);

        return view('peserta.tasks.show', ['task' => $task->load('creator:id,name', 'reviewer:id,name')]);
    }

    public function start(Request $request, Task $task)
    {
        $this->authorizeTask($request, $task);

        return DB::transaction(function () use ($task) {
            $locked = Task::whereKey($task->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['todo', 'revision'], true)) {
                return back()->with('error', 'Status tugas ini tidak dapat diubah menjadi "Dikerjakan".');
            }

            $locked->update(['status' => 'in_progress']);

            return back()->with('success', 'Tugas ditandai sedang dikerjakan.');
        });
    }

    public function submit(Request $request, Task $task)
    {
        $this->authorizeTask($request, $task);
        $validated = $request->validate([
            'catatan_pengumpulan' => ['nullable', 'required_without:lampiran', 'string', 'max:2000'],
            'lampiran' => ['nullable', 'required_without:catatan_pengumpulan', 'file', 'mimes:'.self::FILE_TYPES, 'max:4096'],
        ], [
            'catatan_pengumpulan.required_without' => 'Isi catatan pengumpulan atau lampirkan berkas.',
            'lampiran.required_without' => 'Isi catatan pengumpulan atau lampirkan berkas.',
            'lampiran.mimes' => 'Berkas harus berformat PDF, gambar, Office, ZIP, atau TXT.',
            'lampiran.max' => 'Ukuran berkas maksimal 4 MB.',
        ]);

        $storage = app(EvidenceStorage::class);
        $newPath = $request->hasFile('lampiran') ? $storage->store($request->file('lampiran'), EvidenceStorage::FOLDER_TASK) : null;
        $saved = false;
        $previousPath = null;

        try {
            $response = DB::transaction(function () use ($task, $validated, $newPath, &$saved, &$previousPath) {
                $locked = Task::whereKey($task->id)->lockForUpdate()->firstOrFail();

                if (! $locked->isOpen()) {
                    return back()->with('error', $locked->status === 'approved'
                        ? 'Tugas ini sudah disetujui mentor dan tidak dapat diubah.'
                        : 'Tugas ini sudah dikumpulkan dan sedang menunggu penilaian mentor.');
                }

                $previousPath = $locked->lampiran_path;
                $locked->update([
                    'status' => 'submitted',
                    'catatan_pengumpulan' => $validated['catatan_pengumpulan'] ?? null,
                    'lampiran_path' => $newPath ?? $locked->lampiran_path,
                    'submitted_at' => Carbon::now(self::TZ),
                ]);
                $saved = true;

                return back()->with('success', 'Tugas berhasil dikumpulkan dan menunggu penilaian mentor.');
            });
        } catch (\Throwable $e) {
            $storage->deleteQuietly($newPath);

            throw $e;
        }

        if (! $saved) {
            $storage->deleteQuietly($newPath);
        } elseif ($newPath && $previousPath && $previousPath !== $newPath) {
            $storage->deleteQuietly($previousPath);
        }

        return $response;
    }

    public function attachment(Request $request, Task $task)
    {
        $this->authorizeTask($request, $task);
        abort_unless($task->lampiran_path, 404);

        return app(EvidenceStorage::class)->download($task->lampiran_path);
    }
}
