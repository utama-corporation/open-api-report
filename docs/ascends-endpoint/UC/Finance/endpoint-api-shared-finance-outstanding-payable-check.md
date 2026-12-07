# Dokumentasi Hit Endpoint API Ascend UC Finance Outstanding Payable Check

Dokumen ini berisi endpoint internal untuk test/render laporan Outstanding Payable Check Ascend yang memakai Blade shared.

- Base host: `http://192.168.10.100:5006`
- Prefix API: `/api`

## Company

Company ditentukan dari segmen URL (`uc`), bukan dari request. Client cukup mengirim XML.
Sebagian URL sudah dimiliki route statis lama dan tetap memakai route tersebut.

## Konsep

Template shared Outstanding Payable Check dipakai supaya struktur Blade laporan bisa digunakan lintas perusahaan.

## Endpoint UC Outstanding Payable Check

- Outstanding Payable Check - Laporan Hutang Giro (UC): `POST http://192.168.10.100:5006/api/internal/ascends/uc/finance/outstanding-payable-check/hutang-giro/pdf`

Laporan UC memakai kolom: `Mata Uang`, `Nama Akun Bank`, `Type`, `No. Cek`, `Tgl Cek`, `Tgl Transaksi`, `Supplier`, `Keterangan`, `Net Total` (PDF landscape).

## Input

Parameter field utama untuk semua endpoint Ascends UC Finance Outstanding Payable Check:

- `xml_file`: file XML dari Ascend.
- `Sys_Username`: nama user print dari parameter Crystal Report Ascend, dipakai untuk footer `Dicetak oleh`, contoh `Ridho`.

Input XML alternatif yang tetap diterima untuk kebutuhan testing:

- field `xml` berisi string XML
- raw XML body dengan `Content-Type: application/xml`

Fallback kompatibilitas lama:

- `Sys_UserName`: alias lama untuk nama user print jika `Sys_Username` belum dikirim.

Input tambahan khusus `hutang-giro` (UC):

- `PerDate`: tanggal filter untuk menentukan data per tanggal tertentu, contoh `2026-06-30`.
- Alias yang diterima: `per_date`, `PerDate`, `Per Date`, `tanggal`, `Tanggal`, `date`, `Date`.
- Opsional: `Date.StartDate` + `Date.EndDate` (atau `start_date` + `end_date`). Bila dikirim, subtitle memakai rentang `Dari ... s/d ...`.

Contoh `multipart/form-data`:

```text
Sys_Username=Ridho
PerDate=2026-06-30
xml_file=AnlReports.Finance.OutstandingPayableCheck.xml
```

## Response Sukses

- `200 application/pdf`
- `Content-Disposition: attachment`

Title yang tampil di halaman PDF: `Laporan Hutang Giro` (header company `UC`)

Filename PDF: `Outstanding Payable Check - Laporan Hutang Giro (UC).pdf`

## Response Gagal

- `422 application/json` jika XML kosong, tidak valid, atau tidak bisa diproses.

## Template shared Outstanding Payable Check Tersedia

Template Blade shared Outstanding Payable Check berada di `resources/views/ascends/shared/finance/outstanding_payable_check`.

- `hutang_giro_ru`
- `hutang_giro_uc` (kolom sesuai referensi UC, landscape)
