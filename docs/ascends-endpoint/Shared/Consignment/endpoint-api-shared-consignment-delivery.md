# Dokumentasi Hit Endpoint API Ascend Shared Consignment Delivery

Dokumen ini berisi endpoint internal untuk render **Laporan Konsinyasi Pengiriman** dari XML Ascend.

- Base host: `http://192.168.10.100:5006`
- Prefix API: `/api`

## Endpoint

`POST http://192.168.10.100:5006/api/internal/ascends/shared/consignment/delivery/pdf`

## Konsep

Satu baris per record `<delivery>` pada XML. Baris diurutkan per `MutationDate`, lalu `InvoiceNumber`, lalu `ItemName`. Grand Total di baris terakhir menjumlahkan Qty dan Sub Total (StockValue); Unit COG tidak dijumlahkan.

Unit COG dan Sub Total ditampilkan dengan prefix `Rp.`; nilai nol tampil `-` dan nilai negatif tampil `Rp. (nilai)`. Qty ditampilkan apa adanya tanpa desimal.

Subtitle periode memakai batas bulan dari rentang `MutationDate`: tanggal 1 bulan pertama s/d tanggal terakhir bulan terakhir, format `Dari dd-Mmm-yy s/d dd-Mmm-yy`.

## Input

- `xml`: string XML dari Ascend (dikirim sebagai field JSON `xml`). Bisa juga upload `xml_file` atau raw XML body.
- `DB_CompanyName`: opsional. Bila diisi `RU`/`GSU`/`UC`, dipakai di header dan filename.
- `Sys_Username` / `Sys_UserName`: opsional, untuk footer `Dicetak oleh`.

### Dataset: `<NewDataSet><delivery>`

| Kolom PDF | Field XML |
|---|---|
| Nama Customer | `CustomerName` |
| Nama Barang | `ItemName` |
| No. Invoice | `InvoiceNumber` |
| Tanggal | `MutationDate` |
| Qty | `Quantity` |
| Unit COG | `UnitCOG` |
| Sub Total | `StockValue` |

Field lain (`InvoiceID`, `CustomerID`, `CustomerCode`, `ConsignmentStoreID`, `StoreCode`, `StoreName`, `ItemID`, `ItemCode`, `Warehouse...`, `RunningQty`, `RunningValue`, `Price`, `LineTotal`, `Remarks`, `UOMLevel`, `SmallestQuantity`, `QtyIn`) tidak dicetak.

## Contoh Request

```json
{
    "xml": "<?xml version=\"1.0\" encoding=\"utf-8\"?><NewDataSet><delivery>...</delivery></NewDataSet>"
}
```

## Response Sukses

- `200 application/pdf`
- `Content-Disposition: attachment; filename="Laporan Konsinyasi Pengiriman.pdf"` (atau `Laporan Konsinyasi Pengiriman (COMPANY).pdf` bila `DB_CompanyName` diisi)

## Response Gagal

- `422 application/json` jika XML kosong, tidak valid, atau tidak berisi element `delivery`.

## Template Blade

`resources/views/ascends/shared/consignment/delivery/pdf.blade.php` (7 kolom, portrait, zebra row, Grand Total).

## Route

- Shared: `api.internal.ascends.shared.consignment.delivery.pdf`
- GSU: `api.internal.ascends.gsu.consignment.delivery.pdf` (`POST /api/internal/ascends/gsu/consignment/delivery/pdf`)
- RU: `api.internal.ascends.ru.consignment.delivery.pdf` (`POST /api/internal/ascends/ru/consignment/delivery/pdf`)
- UC: `api.internal.ascends.uc.consignment.delivery.pdf` (`POST /api/internal/ascends/uc/consignment/delivery/pdf`)

Endpoint company memakai `CompanyReportController`; company ditentukan dari segmen URL (`DB_CompanyName` dari request diabaikan).
