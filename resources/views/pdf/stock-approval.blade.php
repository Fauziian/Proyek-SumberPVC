<!doctype html>
<html lang="id"><head><meta charset="utf-8"><style>
body{font:11px DejaVu Sans,sans-serif;color:#172133;margin:26px}
h1{margin:0 0 5px;font-size:19px} h2{margin-top:20px;font-size:13px}
p{margin:5px 0} table{width:100%;border-collapse:collapse;margin-top:14px}
th,td{padding:7px;text-align:left;border-bottom:1px solid #d7dee7}
th{background:#e9eff7}.signature{margin:32px 0 16px 60%;text-align:center}
.photo{max-width:94%;max-height:470px}.evidence{page-break-before:always}
</style></head><body>
<h1>{{ $final ? 'BUKTI PENGESAHAN MUTASI STOK' : 'LEMBAR PEMERIKSAAN MUTASI STOK' }}</h1>
<p>SUMBER PVC · {{ $pengajuan->nomor() }} · {{ ucfirst($pengajuan->jenis) }}</p>
<p>Petugas pengaju: {{ $pengajuan->pengaju_nama }} · {{ $pengajuan->created_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</p>
@if(isset($pengajuan->data['pihak']))<p>Asal / tujuan: {{ $pengajuan->data['pihak'] }} @if(!empty($pengajuan->data['merek'])) · {{ $pengajuan->data['merek'] }} @endif</p>@endif
@if($pengajuan->pengajuan_asal_id)<p>Pengajuan asal: MS-{{ str_pad((string) $pengajuan->pengajuan_asal_id, 6, '0', STR_PAD_LEFT) }}</p>@endif
<table><thead><tr><th>Tanggal</th><th>Kode</th><th>Varian</th><th>Jumlah (kodi)</th><th>Keterangan</th></tr></thead><tbody>
@foreach($pengajuan->data['items'] as $line)
<tr><td>{{ $line['tanggal'] }}</td><td>{{ $line['produk']['kode'] }}</td>
<td>{{ $line['produk']['nama'] }}<br>{{ implode(' · ', array_filter([$line['produk']['warna'], $line['produk']['ukuran'], $line['produk']['logo']])) }}</td>
<td>{{ $line['jumlah'] ?? ($pengajuan->data['saldo_fisik'] - $pengajuan->data['saldo_tercatat']) }}</td>
<td>{{ $line['keterangan'] ?? '—' }}</td></tr>
@endforeach
</tbody></table>
@if($pengajuan->jenis === 'koreksi')
<p>Saldo tercatat: {{ $pengajuan->data['saldo_tercatat'] }} kodi. Hasil hitung fisik: {{ $pengajuan->data['saldo_fisik'] }} kodi.</p>
<p>Penyebab: {{ $pengajuan->data['sebab'] }} · {{ $pengajuan->data['alasan'] }}</p>
@endif
@if($final)
<h2>Catatan pengesahan</h2>
<p>Kepala Gudang: {{ $pengajuan->kepala_nama }} · {{ $pengajuan->diperiksa_kepala?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</p>
@if($pengajuan->pimpinan_nama)<p>Pimpinan: {{ $pengajuan->pimpinan_nama }} · {{ $pengajuan->diperiksa_pimpinan?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</p>@endif
<p>Saldo diproses: {{ $pengajuan->disahkan_pada?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</p>
@if($pengajuan->dicatat_serah_terima)<p>Bukti penerimaan tercatat di sistem oleh {{ $pengajuan->pencatat_serah_terima }} · {{ $pengajuan->dicatat_serah_terima->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB.</p>@endif
@if($photo)<div class="evidence"><h2>Foto lembar yang ditandatangani · {{ $pengajuan->nomor() }}</h2><img class="photo" src="{{ $photo }}" alt="Foto pengesahan {{ $signatory }}"></div>@endif
@else
<p>Lembar ini digunakan untuk pemeriksaan dan tanda tangan sebelum pengesahan di sistem.</p>
<div class="signature">{{ $signatory }}<br><br><br><br>____________________<br>Nama dan tanda tangan</div>
@endif
</body></html>
