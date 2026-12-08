<!doctype html>
<html lang="id"><head><meta charset="utf-8"><style>
body{font:10px DejaVu Sans,sans-serif;color:#182335;margin:24px}
h1{font-size:18px;margin:0 0 8px}p{margin:5px 0}table{width:100%;border-collapse:collapse;margin-top:12px}
thead{display:table-header-group}th,td{padding:7px;text-align:left;vertical-align:top;border-bottom:1px solid #cbd5e1}
th{background:#e9eff7}.number{text-align:right}.detail{font-size:9px;color:#435366}
</style></head><body>
<h1>REKAP PENGESAHAN HARIAN · BARANG {{ strtoupper($type) }}</h1>
<p>SUMBER PVC · Tanggal pengesahan {{ $day->format('d-m-Y') }} WIB</p>
<p>{{ $entries->count() }} pengajuan disahkan · {{ $total }} kodi{{ $own ? ' · Pengajuan yang dibuat oleh akun pengunduh' : '' }}</p>
<table><thead><tr><th>Nomor / disahkan (WIB)</th><th>Tanggal barang</th><th>Asal / tujuan</th><th>Varian barang</th>
<th class="number">Jumlah (kodi)</th><th>Pengaju / Pengesah</th></tr></thead><tbody>
@forelse($entries as $entry)
@foreach($entry->data['items'] as $line)
<tr><td>{{ $entry->nomor() }}<br>{{ $entry->disahkan_pada->timezone('Asia/Jakarta')->format('H:i') }}</td><td>{{ $line['tanggal'] }}</td>
<td>{{ $entry->data['pihak'] ?? '—' }}@if(!empty($entry->data['merek']))<br>Merek {{ $entry->data['merek'] }}@endif</td>
<td>{{ $line['produk']['kode'] }} · {{ $line['produk']['nama'] }}<br><span class="detail">{{ implode(' · ', array_filter([$line['produk']['warna'], $line['produk']['ukuran'], $line['produk']['logo']])) }}</span></td>
<td class="number">{{ $line['jumlah'] }}</td><td>{{ $entry->pengaju_nama }}<br>{{ $entry->pimpinan_nama ?? $entry->kepala_nama }}</td></tr>
@endforeach
@empty
<tr><td colspan="6">Belum ada barang {{ $type }} yang disahkan pada tanggal ini dalam cakupan akun Anda.</td></tr>
@endforelse
</tbody></table>
<p class="detail">Foto dokumen bertanda tangan tersedia pada PDF pengesahan setiap nomor pengajuan.</p>
</body></html>
