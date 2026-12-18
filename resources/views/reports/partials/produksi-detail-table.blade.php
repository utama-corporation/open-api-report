{{--
    Tabel detail produksi: No. Label / Jenis Kayu/Grade / Tebal / Lebar / Panjang / Jmlh Batang / Kubik / (Ton) / No SPK Tujuan.
    Dipakai oleh tabel Input, Output, Repair, dan Afkir pada laporan produksi per nomor produksi.

    Data yang dibutuhkan:
      $rows         array<int, array<string, mixed>>  baris pada halaman ini
      $totals       array<string, mixed>             total keseluruhan tabel
      $emptyMessage string                            pesan saat tabel kosong
      $showEmpty    bool                              tampilkan pesan kosong (hanya halaman pertama)
      $showTotal    bool                              tampilkan baris total (hanya halaman terakhir)
      $showTon      bool                              tampilkan kolom Ton (khusus Sawntimber), default false
      $fmtInt       Closure                          formatter bilangan bulat
      $fmt4         Closure                          formatter 4 desimal
--}}
@php $showTon = $showTon ?? false; @endphp
<table class="detail-table">
    <thead>
        <tr>
            @if ($showTon)
                <th style="width: 11%;">No. Label</th>
                <th style="width: 23%;">Jenis Kayu/Grade</th>
                <th style="width: 8%;">Tebal (mm)</th>
                <th style="width: 8%;">Lebar (mm)</th>
                <th style="width: 9%;">Panjang (ft)</th>
                <th style="width: 9%;">Jmlh Batang</th>
                <th style="width: 9%;">Kubik</th>
                <th style="width: 9%;">Ton</th>
                <th style="width: 14%;">No SPK Tujuan</th>
            @else
                <th style="width: 12%;">No. Label</th>
                <th style="width: 26%;">Jenis Kayu/Grade</th>
                <th style="width: 9%;">Tebal (mm)</th>
                <th style="width: 9%;">Lebar (mm)</th>
                <th style="width: 10%;">Panjang (ft)</th>
                <th style="width: 10%;">Jmlh Batang</th>
                <th style="width: 10%;">Kubik</th>
                <th style="width: 14%;">No SPK Tujuan</th>
            @endif
        </tr>
    </thead>
    <tbody>
        @if ($rows === [])
            @if ($showEmpty)
                <tr>
                    <td class="center" colspan="{{ $showTon ? 9 : 8 }}">{{ $emptyMessage }}</td>
                </tr>
            @endif
        @else
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row['no_label'] ?? '' }}</td>
                    <td>{{ $row['jenis_kayu'] ?? '' }}</td>
                    <td class="center">{{ $fmtInt($row['tebal'] ?? null) }}</td>
                    <td class="center">{{ $fmtInt($row['lebar'] ?? null) }}</td>
                    <td class="number">{{ $fmtInt($row['panjang'] ?? null) }}</td>
                    <td class="number">{{ $fmtInt($row['jmlh_batang'] ?? null) }}</td>
                    <td class="number">{{ $fmt4($row['kubik'] ?? null) }}</td>
                    @if ($showTon)
                        <td class="number">{{ $fmt4($row['ton'] ?? null) }}</td>
                    @endif
                    <td>{{ $row['no_spk_tujuan'] ?? '' }}</td>
                </tr>
            @endforeach
        @endif
    </tbody>
    @if ($showTotal)
        <tfoot>
            <tr>
                <td class="center">{{ $fmtInt($totals['count'] ?? 0) }}</td>
                <td class="total-label" colspan="4">Total :</td>
                <td class="number">{{ $fmtInt($totals['jmlh_batang'] ?? 0) }}</td>
                <td class="number">{{ $fmt4($totals['kubik'] ?? 0) }}</td>
                @if ($showTon)
                    <td class="number">{{ $fmt4($totals['ton'] ?? 0) }}</td>
                @endif
                <td></td>
            </tr>
        </tfoot>
    @endif
</table>
