@props(['value' => null])
@php
$labels = ['tepat_waktu'=>'Tepat waktu','hadir'=>'Hadir','terlambat'=>'Terlambat','izin'=>'Izin','sakit'=>'Sakit','approved'=>'Disetujui','rejected'=>'Ditolak','pending'=>'Menunggu','submitted'=>'Menunggu validasi','revision'=>'Perlu revisi','accepted'=>'Diterima penyedia','failed'=>'Gagal','unknown'=>'Belum terkonfirmasi','processing'=>'Diproses','skipped'=>'Dilewati'];
$tone = in_array($value, ['tepat_waktu','hadir','approved','accepted']) ? 'good' : (in_array($value, ['terlambat','pending','submitted','revision','unknown','processing']) ? 'warn' : (in_array($value, ['rejected','failed']) ? 'bad' : ''));
@endphp
<span class="status {{ $tone }}">{{ $labels[$value] ?? ($value ? str_replace('_',' ',$value) : 'Belum tercatat') }}</span>
