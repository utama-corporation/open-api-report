# Dokumentasi Hit Endpoint API Ascend Shared Finance Outstanding Payable Check

Dokumen ini berisi endpoint internal untuk test/render laporan Outstanding Payable Check Ascend yang memakai Blade shared.

- Base host: `http://192.168.10.100:5006`
- Prefix API: `/api`

## Konsep Shared Outstanding Payable Check

Template shared Outstanding Payable Check dipakai supaya struktur Blade laporan bisa digunakan lintas perusahaan.

## Endpoint Shared Outstanding Payable Check

- Outstanding Payable Check - Laporan Hutang Giro (RU): `POST http://192.168.10.100:5006/api/internal/ascends/shared/finance/outstanding-payable-check/hutang-giro-ru/pdf`

Varian GSU memakai endpoint company prefix `POST /api/internal/ascends/gsu/finance/outstanding-payable-check/hutang-giro/pdf` dengan view `hutang_giro_gsu` (kolom kedua `Nama Customer`).

Varian UC memakai endpoint company prefix `POST /api/internal/ascends/uc/finance/outstanding-payable-check/hutang-giro/pdf` dengan view `hutang_giro_uc` (kolom `Mata Uang`, `Nama Akun Bank`, `Type`, `No. Cek`, `Tgl Cek`, `Tgl Transaksi`, `Supplier`, `Keterangan`, `Net Total`; landscape).

## Input

Parameter field utama untuk semua endpoint Ascends Shared Finance Outstanding Payable Check:

- `xml_file`: file XML dari Ascend.
- `DB_CompanyName`: nama/kode perusahaan dari parameter Crystal Report Ascend, contoh `RU`.
- `Sys_Username`: nama user print dari parameter Crystal Report Ascend, dipakai untuk footer `Dicetak oleh`, contoh `Ridho`.

Input XML alternatif yang tetap diterima untuk kebutuhan testing:

- field `xml` berisi string XML
- raw XML body dengan `Content-Type: application/xml`

Fallback kompatibilitas lama:

- `company`: fallback internal/test jika `DB_CompanyName` belum dikirim.
- `Sys_UserName`: alias lama untuk nama user print jika `Sys_Username` belum dikirim.

Input tambahan khusus `hutang-giro-ru`:

- `PerDate`: tanggal filter untuk menentukan data per tanggal tertentu, contoh `2026-06-30`. Bila kosong, subtitle memakai tanggal hari ini (`Per Tanggal : dd-Mmm-yy`).
- Alias yang diterima: `per_date`, `PerDate`, `Per Date`, `tanggal`, `Tanggal`, `date`, `Date`.
- Varian GSU juga menerima `Date.StartDate` + `Date.EndDate` (atau `start_date` + `end_date`) untuk subtitle rentang `Dari ... s/d ...`.

Contoh `multipart/form-data`:

```text
DB_CompanyName=RU
Sys_Username=Ridho
PerDate=2026-06-30
xml_file=AnlReports.Finance.OutstandingPayableCheck.xml
```

## Response Sukses

- `200 application/pdf`
- `Content-Disposition: attachment`

Title yang tampil di halaman PDF: `Laporan Hutang Giro ({company})`

Filename PDF: `Outstanding Payable Check - Laporan Hutang Giro ({company}).pdf`

## Response Gagal

- `422 application/json` jika XML kosong, tidak valid, atau tidak bisa diproses.

## Template Shared Outstanding Payable Check Tersedia

Template Blade shared Outstanding Payable Check berada di `resources/views/ascends/shared/finance/outstanding_payable_check`.

- `hutang_giro_ru`
- `hutang_giro_gsu` (kolom kedua `Nama Customer`)
- `hutang_giro_uc` (kolom sesuai referensi UC, landscape)
