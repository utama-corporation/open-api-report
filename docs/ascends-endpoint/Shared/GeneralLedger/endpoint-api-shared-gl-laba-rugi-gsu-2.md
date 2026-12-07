# Dokumentasi Hit Endpoint API Ascend Shared GL Laporan Laba Rugi (V2)

Dokumen ini berisi endpoint internal untuk test/render laporan Laba Rugi versi kedua (persentase laba kotor per kategori produk) yang memakai Blade shared.

- Base host: `http://192.168.10.100:5006`
- Prefix API: `/api`

## Konsep

Template shared `pdf-2` menampilkan laporan laba rugi per kategori produk dengan perbandingan dua bulan:

- Bulan berjalan (kolom pertama, misal: `Nov-26`)
- Bulan sebelumnya (kolom kedua, misal: `Okt-26`)
- Rasio per baris dan selisih persentase (% BEDA)

Struktur data:

1. Ringkasan penjualan per produk + `TOTAL PENJUALAN`.
2. Per produk: `PENJUALAN`, `POT. PENJUALAN`, `RETUR PENJUALAN`, `TOTAL NETTO PENJUALAN`, `HPP`, `LABA (RUGI) KOTOR`.

Kategori produk ditentukan dari **Account Name**:

- `FURNITURE LIPAT`
- `PL LEMARI` (mengandung `LEMARI`)
- `PL FURNITURE` (mengandung `FURNITURE`)
- `ENAMEL`
- `PL HOUSEWARE`, `STAINLESS`, `SAPU` (bila ada)

Akun yang tidak mengandung kategori produk di atas (mis. `Potongan Penjualan Barang Lokal`) tidak ditampilkan, mengikuti referensi laporan persentase laba kotor.

## Endpoint

1. **Laporan Laba Rugi (V2)**

   `POST http://192.168.10.100:5006/api/internal/ascends/shared/general_ledger/journal_details/laporan-laba-rugi-2/pdf`

   Endpoint company (gsu/ru/uc):

   `POST http://192.168.10.100:5006/api/internal/ascends/{company}/general_ledger/journal_details/laporan-laba-rugi-2/pdf`

## Endpoint DB (tanpa XML)

Endpoint ini mengambil data langsung dari database company (`AS_GSU`/`AS_RU`/`AS_UC`), jadi tidak perlu payload XML besar dari Ascend.

- `POST http://192.168.10.100:5006/api/internal/ascends/{company}/general_ledger/journal_details/laporan-laba-rugi-2/db/pdf`

Parameter tanggal tetap sama (`Date.StartDate` + `Date.EndDate`). `xml_file` opsional; kalau tanggal tidak dikirim di request, tanggal dibaca dari elemen tanggal pada XML. Subtitle memakai rentang tanggal yang dipilih.

## Input

Parameter field utama:

- `xml_file`: file XML dari Ascend, file `GL.AnalysisReports.JournalDetails.xml` berisi data jurnal (element `<invoices>`). Wajib untuk endpoint XML; opsional untuk endpoint DB (hanya dipakai membaca tanggal).
- `DB_CompanyName`: nama/kode perusahaan, contoh `GSU`.
- `Sys_Username`: nama user print, contoh `Ridho`.
- `Date.StartDate` + `Date.EndDate`: periode laporan, contoh `01/11/2026` sampai `30/11/2026`.
  - Alias: `StartDate` + `EndDate`, `ItemDate.StartDate` + `ItemDate.EndDate`, `ReceiptVoucherDate.StartDate` + `ReceiptVoucherDate.EndDate`.
  - Bulan berjalan = bulan dari `Date.EndDate`; bulan pembanding = bulan sebelumnya.

### Struktur Data

Data dari XML diklasifikasikan menggunakan **Account Code**:

- `411` — PENJUALAN
- `431` — POTONGAN PENJUALAN
- `451` — RETUR PENJUALAN
- `516` — HPP

Nilai baris dihitung dari `Amount CR - Amount DB` (HPP dibalik menjadi positif). Rasio:

- PENJUALAN terhadap total penjualan semua produk
- POTONGAN/RETUR terhadap penjualan produk
- HPP/LABA KOTOR terhadap total netto produk

### Contoh Request

```text
DB_CompanyName=GSU
Sys_Username=Ridho
Date.StartDate=01/11/2026
Date.EndDate=30/11/2026
xml_file=GL.AnalysisReports.JournalDetails.xml
```

## Response Sukses

- `200 application/pdf`
- `Content-Disposition: attachment`

Filename PDF:

- `Journal Details - Laporan Laba Rugi 2 - {company}.pdf`

## Response Gagal

- `422 application/json` jika XML kosong, tidak valid, atau tidak bisa diproses.

## Template Blade Tersedia

Template Blade berada di `resources/views/ascends/shared/general_ledger/journal_details/laporan_laba_rugi_gsu`.

- `pdf-2` — Laporan Laba Rugi per kategori produk (6 kolom, portrait)
