<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Melengkapi baris hasil SP produksi dengan nama jenis kayu/grade berdasarkan
 * Group (jenis dokumen) dan NoLabel pada tabel header dokumen tersebut.
 */
class ProduksiJenisKayuLookup
{
    private const SOURCES = [
        'FJ' => ['FJ_h', 'NoFJ', 'IdGrade', 'MstGrade', 'IdGrade', 'NamaGrade'],
        'LAMINATING' => ['Laminating_h', 'NoLaminating', 'IdGrade', 'MstGrade', 'IdGrade', 'NamaGrade'],
        'MOULDING' => ['Moulding_h', 'NoMoulding', 'IdGrade', 'MstGrade', 'IdGrade', 'NamaGrade'],
        'MLD' => ['Moulding_h', 'NoMoulding', 'IdGrade', 'MstGrade', 'IdGrade', 'NamaGrade'],
        'CCAKHIR' => ['CCAkhir_h', 'NoCCAkhir', 'IdGrade', 'MstGrade', 'IdGrade', 'NamaGrade'],
        'CCA' => ['CCAkhir_h', 'NoCCAkhir', 'IdGrade', 'MstGrade', 'IdGrade', 'NamaGrade'],
        'REPROSES' => ['Reproses_h', 'NoReproses', 'IdGrade', 'MstGrade', 'IdGrade', 'NamaGrade'],
        'BJ' => ['BarangJadi_h', 'NoBJ', 'IdBarangJadi', 'MstBarangJadi', 'IdBarangJadi', 'NamaBarangJadi'],
        'BARANGJADI' => ['BarangJadi_h', 'NoBJ', 'IdBarangJadi', 'MstBarangJadi', 'IdBarangJadi', 'NamaBarangJadi'],
        'PACKING' => ['BarangJadi_h', 'NoBJ', 'IdBarangJadi', 'MstBarangJadi', 'IdBarangJadi', 'NamaBarangJadi'],
        'SANDING' => ['Sanding_h', 'NoSanding', 'IdGrade', 'MstGrade', 'IdGrade', 'NamaGrade'],
        'S4S' => ['S4S_h', 'NoS4S', 'IdGrade', 'MstGrade', 'IdGrade', 'NamaGrade'],
        'WIP' => ['WIP_h', 'NoWIP', 'IdGrade', 'MstGrade', 'IdGrade', 'NamaGrade'],
        'ST' => ['ST_h', 'NoST', null, null, null, null],
    ];

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    public function attach(array $rows, ?string $connectionName = null): array
    {
        $labelsByGroup = [];

        foreach ($rows as $row) {
            $group = strtoupper(trim((string) ($row['Group'] ?? '')));
            $label = trim((string) ($row['NoLabel'] ?? ''));

            if ($label !== '' && isset(self::SOURCES[$group])) {
                $labelsByGroup[$group][$label] = true;
            }
        }

        if ($labelsByGroup === []) {
            return $rows;
        }

        $connection = DB::connection($connectionName ?: null);
        $resolved = [];

        foreach ($labelsByGroup as $group => $labels) {
            [$table, $column, $gradeColumn, $gradeTable, $gradeKey, $gradeName] = self::SOURCES[$group];
            $placeholders = implode(', ', array_fill(0, count($labels), '?'));
            $select = "h.{$column} AS label, j.Jenis AS jenis";
            $joins = 'LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu';

            if ($gradeColumn !== null) {
                $select .= ", g.{$gradeName} AS grade";
                $joins .= " LEFT JOIN {$gradeTable} g ON g.{$gradeKey} = h.{$gradeColumn}";
            }

            $query = "SELECT {$select}
                FROM {$table} h
                {$joins}
                WHERE h.{$column} IN ({$placeholders})";

            foreach ($connection->select($query, array_keys($labels)) as $result) {
                $value = trim(trim((string) ($result->jenis ?? '')).' '.trim((string) ($result->grade ?? '')));
                if ($value !== '') {
                    $resolved[$group.'|'.$result->label] = $value;
                }
            }
        }

        foreach ($rows as $index => $row) {
            $group = strtoupper(trim((string) ($row['Group'] ?? '')));
            $label = trim((string) ($row['NoLabel'] ?? ''));
            $jenis = $resolved[$group.'|'.$label] ?? null;

            if ($jenis !== null) {
                $rows[$index]['JenisKayu'] = $jenis;
            }
        }

        return $rows;
    }
}
