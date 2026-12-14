<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;
use App\Services\EvidenceStorage;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    private function participants(User $mentor)
    {
        return User::where('role', 'peserta')->where('mentor_id', $mentor->id)->orderBy('name');
    }

    private function authorizeTask(Request $request, Task $task): void
    {
        abort_unless(
            $task->user()->where('role', 'peserta')->where('mentor_id', $request->user()->id)->exists(),
            403
        );
    }

    public function index(Request $request)
    {
        $mentor = $request->user();
        $request->validate([
            'peserta' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(Task::STATUSES)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $base = Task::forMentor($mentor);
        $counts = (clone $base)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        $tasks = (clone $base)->with('user:id,name')
            ->when($request->filled('peserta'), fn ($q) => $q->where('user_id', $request->integer('peserta')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.mb_strtolower(str_replace(['%', '_', '\\'], '', $request->input('q'))).'%';
                $q->whereRaw('LOWER(judul) LIKE ?', [$term]);
            })
            ->orderByRaw("CASE WHEN status = 'submitted' THEN 0 ELSE 1 END")
            ->orderByRaw('tenggat IS NULL')
            ->orderBy('tenggat')
            ->orderByDesc('id')
            ->paginate(15)->withQueryString();

        return view('mentor.tasks.index', [
            'tasks' => $tasks,
            'participants' => $this->participants($mentor)->get(['id', 'name']),
            'counts' => $counts,
        ]);
    }

    public function create(Request $request)
    {
        return view('mentor.tasks.form', [
            'task' => null,
            'participants' => $this->participants($request->user())->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $mentor = $request->user();
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'tenggat' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.Carbon::now(self::TZ)->toDateString()],
            'semua' => ['nullable', 'boolean'],
            'peserta_ids' => ['required_without:semua', 'array'],
            'peserta_ids.*' => ['integer', Rule::exists('users', 'id')->where('role', 'peserta')->where('mentor_id', $mentor->id)],
        ], [
            'peserta_ids.required_without' => 'Pilih minimal satu peserta penerima tugas.',
            'peserta_ids.*.exists' => 'Peserta yang dipilih bukan bimbinganmu.',
            'tenggat.after_or_equal' => 'Tenggat tidak boleh sebelum hari ini.',
        ]);

        $ids = $request->boolean('semua')
            ? $this->participants($mentor)->pluck('id')->all()
            : array_values(array_unique($validated['peserta_ids'] ?? []));

        if ($ids === []) {
            return back()->withInput()->withErrors(['peserta_ids' => 'Belum ada peserta bimbingan yang dapat menerima tugas.']);
        }

        DB::transaction(function () use ($ids, $validated, $mentor) {
            foreach ($ids as $id) {
                Task::create([
                    'user_id' => $id,
                    'created_by' => $mentor->id,
                    'judul' => $validated['judul'],
                    'deskripsi' => $validated['deskripsi'] ?? null,
                    'tenggat' => $validated['tenggat'] ?? null,
                ]);
            }
        });

        return redirect()->route('mentor.tasks.index')->with('success', 'Tugas berhasil dibuat untuk '.count($ids).' peserta.');
    }

    public function show(Request $request, Task $task)
    {
        $this->authorizeTask($request, $task);

        return view('mentor.tasks.show', ['task' => $task->load('user:id,name,email', 'reviewer:id,name')]);
    }

    public function edit(Request $request, Task $task)
    {
        $this->authorizeTask($request, $task);

        return view('mentor.tasks.form', ['task' => $task->load('user:id,name'), 'participants' => collect()]);
    }

    public function update(Request $request, Task $task)
    {
        $this->authorizeTask($request, $task);
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'tenggat' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $task->update([
            'judul' => $validated['judul'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'tenggat' => $validated['tenggat'] ?? null,
        ]);

        return redirect()->route('mentor.tasks.show', $task)->with('success', 'Tugas berhasil diperbarui.');
    }

    public function destroy(Request $request, Task $task)
    {
        $this->authorizeTask($request, $task);
        $path = $task->lampiran_path;
        $task->delete();
        app(EvidenceStorage::class)->deleteQuietly($path);

        return redirect()->route('mentor.tasks.index')->with('success', 'Tugas berhasil dihapus.');
    }

    public function review(Request $request, Task $task)
    {
        $this->authorizeTask($request, $task);
        $validated = $request->validate([
            'status' => ['required', 'in:approved,revision'],
            'catatan_mentor' => [Rule::requiredIf($request->input('status') === 'revision'), 'nullable', 'string', 'max:1000'],
        ], [
            'catatan_mentor.required' => 'Tuliskan catatan agar peserta tahu bagian yang perlu direvisi.',
        ]);

        return DB::transaction(function () use ($request, $task, $validated) {
            $locked = Task::whereKey($task->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'submitted') {
                return back()->with('error', 'Hanya tugas yang sudah dikumpulkan yang dapat dinilai.');
            }

            $locked->update([
                'status' => $validated['status'],
                'catatan_mentor' => $validated['catatan_mentor'] ?? null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => Carbon::now(self::TZ),
            ]);

            return back()->with('success', $validated['status'] === 'approved' ? 'Tugas disetujui.' : 'Tugas dikembalikan untuk direvisi.');
        });
    }

    public function attachment(Request $request, Task $task)
    {
        $this->authorizeTask($request, $task);
        abort_unless($task->lampiran_path, 404);

        return app(EvidenceStorage::class)->download($task->lampiran_path);
    }
}
