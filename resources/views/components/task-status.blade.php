@props(['task'])
@php
$labels = ['todo' => 'Belum dikerjakan', 'in_progress' => 'Dikerjakan', 'submitted' => 'Menunggu penilaian', 'revision' => 'Perlu revisi', 'approved' => 'Disetujui'];
$tone = ['approved' => 'good', 'submitted' => 'warn', 'revision' => 'warn', 'in_progress' => 'warn'][$task->status] ?? '';
@endphp
<span class="status {{ $tone }}">{{ $labels[$task->status] ?? $task->status }}</span>@if($task->isOverdue())<span class="status bad" style="margin-left:10px">Lewat tenggat</span>@endif
