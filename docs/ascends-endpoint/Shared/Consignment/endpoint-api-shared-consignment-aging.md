# Dokumentasi Hit Endpoint API Ascend Shared Consignment Aging

Dokumen ini berisi endpoint internal untuk render **Laporan Umur Konsinyasi** dari XML Ascend.

- Base host: `http://192.168.10.100:5006`
- Prefix API: `/api`

## Endpoint

`POST http://192.168.10.100:5006/api/internal/ascends/shared/consignment/aging/pdf`

## Konsep

Satu baris per record `<aging>` (alias `<umur>`/`<age>`) pada XML. Baris diurutkan per `MutationDate`, lalu `InvoiceNumber`, lalu `ItemName`. Grand Total di baris terakhir menjumlahkan Qty, Usia (Hari), dan Sub Total; Unit COG tidak dijumlahkan.

**Usia (Hari)** diambil dari field `AgeDays` pada XML; bila tidak ada, dihitung dari tanggal laporan (`PerDate`, default hari ini) dikurangi `SendDate`, minimal 0.

Unit COG dan Sub Total ditampilkan dengan prefix `Rp.`; nilai nol tampil `-` dan nilai negatif tampil `Rp. (nilai)`. Qty ditampilkan apa adanya tanpa desimal.

Subtitle periode memakai satu tanggal acuan: `Per Tanggal : dd-Mmm-yy` (dari `PerDate`, default hari ini).

## Input

- `xml`: string XML dari Ascend (dikirim sebagai field JSON `xml`). Bisa juga upload `xml_file` atau raw XML body.
- `PerDate`: opsional, tanggal acuan hitung usia (`YYYY-MM-DD`). Default hari ini.
- `DB_CompanyName`: opsional. Bila diisi `RU`/`GSU`/`UC`, dipakai di header dan filename.
- `Sys_Username` / `Sys_UserName`: opsional, untuk footer `Dicetak oleh`.

### Dataset: `<NewDataSet><aging>`

| Kolom PDF | Field XML |
|---|---|
| Nama Customer | `CustomerName` |
| Nama Barang | `ItemName` |
| No. Invoice | `SourceInvoiceNumber` |
| Tanggal | `SendDate` |
| Qty | `QtyBalance` (fallback `Quantity`/`Qty`) |
| Usia (Hari) | `AgeDays` |
| Unit COG | `UnitCOG` |
| Sub Total | `StockValue` (fallback `COGTotal`) |

## Contoh Request

```json
{
    "xml": "<?xml version=\"1.0\" encoding=\"utf-8\"?><NewDataSet><aging>...</aging></NewDataSet>",
    "PerDate": "2026-11-30"
}
```

## Response Sukses

- `200 application/pdf`
- `Content-Disposition: attachment; filename="Laporan Umur Konsinyasi.pdf"` (atau `Laporan Umur Konsinyasi (COMPANY).pdf` bila `DB_CompanyName` diisi)

## Response Gagal

- `422 application/json` jika XML kosong, tidak valid, atau tidak berisi element `aging`/`umur`/`age`.

## Template Blade

`resources/views/ascends/shared/consignment/aging/pdf.blade.php` (8 kolom, portrait, zebra row, Grand Total).

## Route

- Shared: `api.internal.ascends.shared.consignment.aging.pdf`
- GSU: `api.internal.ascends.gsu.consignment.aging.pdf` (`POST /api/internal/ascends/gsu/consignment/aging/pdf`)
- RU: `api.internal.ascends.ru.consignment.aging.pdf` (`POST /api/internal/ascends/ru/consignment/aging/pdf`)
- UC: `api.internal.ascends.uc.consignment.aging.pdf` (`POST /api/internal/ascends/uc/consignment/aging/pdf`)

Endpoint company memakai `CompanyReportController`; company ditentukan dari segmen URL (`DB_CompanyName` dari request diabaikan).
