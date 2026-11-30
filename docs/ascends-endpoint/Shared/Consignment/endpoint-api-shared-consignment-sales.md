# Dokumentasi Hit Endpoint API Ascend Shared Consignment Sales

Dokumen ini berisi endpoint internal untuk render **Laporan Konsinyasi Penjualan** dari XML Ascend.

- Base host: `http://192.168.10.100:5006`
- Prefix API: `/api`

## Endpoint

`POST http://192.168.10.100:5006/api/internal/ascends/shared/consignment/sales/pdf`

## Konsep

Satu baris per record `<sales>` pada XML. Baris diurutkan per `MutationDate`, lalu `InvoiceNumber`, lalu `ItemName`. Grand Total di baris terakhir menjumlahkan Qty dan Sub Total (COGTotal); Unit COG tidak dijumlahkan.

Unit COG dan Sub Total ditampilkan dengan prefix `Rp.`; nilai nol tampil `-` dan nilai negatif tampil `Rp. (nilai)`. Qty ditampilkan apa adanya tanpa desimal.

Subtitle periode memakai batas bulan dari rentang `MutationDate`: tanggal 1 bulan pertama s/d tanggal terakhir bulan terakhir, format `Dari dd-Mmm-yy s/d dd-Mmm-yy`.

## Input

- `xml`: string XML dari Ascend (dikirim sebagai field JSON `xml`). Bisa juga upload `xml_file` atau raw XML body.
- `DB_CompanyName`: opsional. Bila diisi `RU`/`GSU`/`UC`, dipakai di header dan filename.
- `Sys_Username` / `Sys_UserName`: opsional, untuk footer `Dicetak oleh`.

### Dataset: `<NewDataSet><sales>`

| Kolom PDF | Field XML |
|---|---|
| Nama Customer | `CustomerName` |
| Nama Barang | `ItemName` |
| No. Invoice | `InvoiceNumber` |
| Tanggal | `MutationDate` |
| Qty | `Quantity` |
| Unit COG | `UnitCOG` |
| Sub Total | `COGTotal` |

Field lain (`InvoiceID`, `CustomerID`, `CustomerCode`, `StoreCode`, `StoreName`, `ItemID`, `ItemCode`, `Warehouse...`, `SourceInvoiceID`, `SourceDetailID`, `DeliveryInvoiceNumber`, `RunningQty`, `RunningValue`, `GrossProfit`, `Price`, `Discount`, `LineTotal`, `Remarks`, `ReceiptVoucher...`, `UOMLevel`, `SmallestQuantity`, `QtySoldSmallest`) tidak dicetak.

## Contoh Request

```json
{
    "xml": "<?xml version=\"1.0\" encoding=\"utf-8\"?><NewDataSet><sales>...</sales></NewDataSet>"
}
```

## Response Sukses

- `200 application/pdf`
- `Content-Disposition: attachment; filename="Laporan Konsinyasi Penjualan.pdf"` (atau `Laporan Konsinyasi Penjualan (COMPANY).pdf` bila `DB_CompanyName` diisi)

## Response Gagal

- `422 application/json` jika XML kosong, tidak valid, atau tidak berisi element `sales`.

## Template Blade

`resources/views/ascends/shared/consignment/sales/pdf.blade.php` (7 kolom, portrait, zebra row, Grand Total).

## Route

- Shared: `api.internal.ascends.shared.consignment.sales.pdf`
- GSU: `api.internal.ascends.gsu.consignment.sales.pdf` (`POST /api/internal/ascends/gsu/consignment/sales/pdf`)
- RU: `api.internal.ascends.ru.consignment.sales.pdf` (`POST /api/internal/ascends/ru/consignment/sales/pdf`)
- UC: `api.internal.ascends.uc.consignment.sales.pdf` (`POST /api/internal/ascends/uc/consignment/sales/pdf`)

Endpoint company memakai `CompanyReportController`; company ditentukan dari segmen URL (`DB_CompanyName` dari request diabaikan).
