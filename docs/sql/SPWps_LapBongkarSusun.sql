CREATE OR ALTER PROCEDURE [dbo].[SPWps_LapBongkarSusun]
    @NoBongkarSusun VARCHAR(50)
AS
BEGIN
    SET NOCOUNT ON;

    CREATE TABLE #Detail (
        NoBongkarSusun VARCHAR(50),
        Proses VARCHAR(10),
        Arah VARCHAR(10),
        NoUrut INT,
        NoLabel VARCHAR(50),
        JenisKayuGrade VARCHAR(150),
        Tebal FLOAT,
        Lebar FLOAT,
        Panjang FLOAT,
        JmlhBatang FLOAT,
        Kubik DECIMAL(18, 4),
        NoSPKTujuan VARCHAR(50),
        Ton DECIMAL(18, 4)
    );

    -- ===================== SAWNTIMBER (ST) =====================
    INSERT INTO #Detail
    SELECT b.NoBongkarSusun, 'ST', 'Input', CAST(d.NoUrut AS INT), b.NoST,
           ISNULL(j.Jenis, ''),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0
               * CASE WHEN h.IdUOMTblLebar = 3 THEN 645.16 ELSE 1 END
               * CASE WHEN h.IdUOMPanjang = 4 THEN 304.8 ELSE 1 END, 4, 1) AS DECIMAL(18, 4)),           h.NoSPK,
           CAST(CASE
               WHEN h.IdUOMTblLebar = 1 AND h.IdUOMPanjang = 4 THEN
                   ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang * 215.2542 / 100000.0 / 10000.0, 4, 1)
               WHEN h.IdUOMTblLebar = 3 AND h.IdUOMPanjang = 4 THEN
                   ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 7200.8, 4, 1)
               ELSE NULL
           END AS DECIMAL(18, 4)) AS Ton
    FROM BongkarSusunInputST b
    INNER JOIN ST_h h ON h.NoST = b.NoST
    INNER JOIN ST_d d ON d.NoST = h.NoST
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    WHERE b.NoBongkarSusun = @NoBongkarSusun;

    INSERT INTO #Detail
    SELECT b.NoBongkarSusun, 'ST', 'Output', CAST(d.NoUrut AS INT), b.NoST,
           ISNULL(j.Jenis, ''),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0
               * CASE WHEN h.IdUOMTblLebar = 3 THEN 645.16 ELSE 1 END
               * CASE WHEN h.IdUOMPanjang = 4 THEN 304.8 ELSE 1 END, 4, 1) AS DECIMAL(18, 4)),           h.NoSPK,
           CAST(CASE
               WHEN h.IdUOMTblLebar = 1 AND h.IdUOMPanjang = 4 THEN
                   ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang * 215.2542 / 100000.0 / 10000.0, 4, 1)
               WHEN h.IdUOMTblLebar = 3 AND h.IdUOMPanjang = 4 THEN
                   ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 7200.8, 4, 1)
               ELSE NULL
           END AS DECIMAL(18, 4)) AS Ton
    FROM BongkarSusunOutputST b
    INNER JOIN ST_h h ON h.NoST = b.NoST
    INNER JOIN ST_d d ON d.NoST = h.NoST
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    WHERE b.NoBongkarSusun = @NoBongkarSusun;

    -- ===================== S4S =====================
    INSERT INTO #Detail
    SELECT b.NoBongkarSusun, 'S4S', 'Input', CAST(d.NoUrut AS INT), b.NoS4S,
           LTRIM(RTRIM(ISNULL(j.Jenis, '') + ' ' + ISNULL(g.NamaGrade, ''))),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0
               * CASE WHEN h.IdUOMTblLebar = 3 THEN 645.16 ELSE 1 END
               * CASE WHEN h.IdUOMPanjang = 4 THEN 304.8 ELSE 1 END, 4, 1) AS DECIMAL(18, 4)),
           h.NoSPK,
           NULL AS Ton
    FROM BongkarSusunInputS4S b
    INNER JOIN S4S_h h ON h.NoS4S = b.NoS4S
    INNER JOIN S4S_d d ON d.NoS4S = h.NoS4S
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    LEFT JOIN MstGrade g ON g.IdGrade = h.IdGrade
    WHERE b.NoBongkarSusun = @NoBongkarSusun;

    INSERT INTO #Detail
    SELECT b.NoBongkarSusun, 'S4S', 'Output', CAST(d.NoUrut AS INT), b.NoS4S,
           LTRIM(RTRIM(ISNULL(j.Jenis, '') + ' ' + ISNULL(g.NamaGrade, ''))),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0
               * CASE WHEN h.IdUOMTblLebar = 3 THEN 645.16 ELSE 1 END
               * CASE WHEN h.IdUOMPanjang = 4 THEN 304.8 ELSE 1 END, 4, 1) AS DECIMAL(18, 4)),
           h.NoSPK,
           NULL AS Ton
    FROM BongkarSusunOutputS4S b
    INNER JOIN S4S_h h ON h.NoS4S = b.NoS4S
    INNER JOIN S4S_d d ON d.NoS4S = h.NoS4S
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    LEFT JOIN MstGrade g ON g.IdGrade = h.IdGrade
    WHERE b.NoBongkarSusun = @NoBongkarSusun;

    -- ===================== FINGER JOINT (FJ) =====================
    INSERT INTO #Detail
    SELECT b.NoBongkarSusun, 'FJ', 'Input', CAST(d.NoUrut AS INT), b.NoFJ,
           LTRIM(RTRIM(ISNULL(j.Jenis, '') + ' ' + ISNULL(g.NamaGrade, ''))),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0
               * CASE WHEN h.IdUOMTblLebar = 3 THEN 645.16 ELSE 1 END
               * CASE WHEN h.IdUOMPanjang = 4 THEN 304.8 ELSE 1 END, 4, 1) AS DECIMAL(18, 4)),
           h.NoSPK,
           NULL AS Ton
    FROM BongkarSusunInputFJ b
    INNER JOIN FJ_h h ON h.NoFJ = b.NoFJ
    INNER JOIN FJ_d d ON d.NoFJ = h.NoFJ
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    LEFT JOIN MstGrade g ON g.IdGrade = h.IdGrade
    WHERE b.NoBongkarSusun = @NoBongkarSusun;

    INSERT INTO #Detail
    SELECT b.NoBongkarSusun, 'FJ', 'Output', CAST(d.NoUrut AS INT), b.NoFJ,
           LTRIM(RTRIM(ISNULL(j.Jenis, '') + ' ' + ISNULL(g.NamaGrade, ''))),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0
               * CASE WHEN h.IdUOMTblLebar = 3 THEN 645.16 ELSE 1 END
               * CASE WHEN h.IdUOMPanjang = 4 THEN 304.8 ELSE 1 END, 4, 1) AS DECIMAL(18, 4)),
           h.NoSPK,
           NULL AS Ton
    FROM BongkarSusunOutputFJ b
    INNER JOIN FJ_h h ON h.NoFJ = b.NoFJ
    INNER JOIN FJ_d d ON d.NoFJ = h.NoFJ
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    LEFT JOIN MstGrade g ON g.IdGrade = h.IdGrade
    WHERE b.NoBongkarSusun = @NoBongkarSusun;

    -- ===================== MOULDING (MLD) =====================
    INSERT INTO #Detail
    SELECT b.NoBongkarSusun, 'MLD', 'Input', CAST(d.NoUrut AS INT), b.NoMoulding,
           LTRIM(RTRIM(ISNULL(j.Jenis, '') + ' ' + ISNULL(g.NamaGrade, ''))),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0
               * CASE WHEN h.IdUOMTblLebar = 3 THEN 645.16 ELSE 1 END
               * CASE WHEN h.IdUOMPanjang = 4 THEN 304.8 ELSE 1 END, 4, 1) AS DECIMAL(18, 4)),
           h.NoSPK,
           NULL AS Ton
    FROM BongkarSusunInputMoulding b
    INNER JOIN Moulding_h h ON h.NoMoulding = b.NoMoulding
    INNER JOIN Moulding_d d ON d.NoMoulding = h.NoMoulding
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    LEFT JOIN MstGrade g ON g.IdGrade = h.IdGrade
    WHERE b.NoBongkarSusun = @NoBongkarSusun;

    INSERT INTO #Detail
    SELECT b.NoBongkarSusun, 'MLD', 'Output', CAST(d.NoUrut AS INT), b.NoMoulding,
           LTRIM(RTRIM(ISNULL(j.Jenis, '') + ' ' + ISNULL(g.NamaGrade, ''))),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0
               * CASE WHEN h.IdUOMTblLebar = 3 THEN 645.16 ELSE 1 END
               * CASE WHEN h.IdUOMPanjang = 4 THEN 304.8 ELSE 1 END, 4, 1) AS DECIMAL(18, 4)),
           h.NoSPK,
           NULL AS Ton
    FROM BongkarSusunOutputMoulding b
    INNER JOIN Moulding_h h ON h.NoMoulding = b.NoMoulding
    INNER JOIN Moulding_d d ON d.NoMoulding = h.NoMoulding
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    LEFT JOIN MstGrade g ON g.IdGrade = h.IdGrade
    WHERE b.NoBongkarSusun = @NoBongkarSusun;

    -- ===================== LAMINATING (LMT) =====================
    INSERT INTO #Detail
    SELECT b.NoBongkarSusun, 'LMT', 'Input', CAST(d.NoUrut AS INT), b.NoLaminating,
           LTRIM(RTRIM(ISNULL(j.Jenis, '') + ' ' + ISNULL(g.NamaGrade, ''))),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0
               * CASE WHEN h.IdUOMTblLebar = 3 THEN 645.16 ELSE 1 END
               * CASE WHEN h.IdUOMPanjang = 4 THEN 304.8 ELSE 1 END, 4, 1) AS DECIMAL(18, 4)),
           h.NoSPK,
           NULL AS Ton
    FROM BongkarSusunInputLaminating b
    INNER JOIN Laminating_h h ON h.NoLaminating = b.NoLaminating
    INNER JOIN Laminating_d d ON d.NoLaminating = h.NoLaminating
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    LEFT JOIN MstGrade g ON g.IdGrade = h.IdGrade
    WHERE b.NoBongkarSusun = @NoBongkarSusun;

    INSERT INTO #Detail
    SELECT b.NoBongkarSusun, 'LMT', 'Output', CAST(d.NoUrut AS INT), b.NoLaminating,
           LTRIM(RTRIM(ISNULL(j.Jenis, '') + ' ' + ISNULL(g.NamaGrade, ''))),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0
               * CASE WHEN h.IdUOMTblLebar = 3 THEN 645.16 ELSE 1 END
               * CASE WHEN h.IdUOMPanjang = 4 THEN 304.8 ELSE 1 END, 4, 1) AS DECIMAL(18, 4)),
           h.NoSPK,
           NULL AS Ton
    FROM BongkarSusunOutputLaminating b
    INNER JOIN Laminating_h h ON h.NoLaminating = b.NoLaminating
    INNER JOIN Laminating_d d ON d.NoLaminating = h.NoLaminating
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    LEFT JOIN MstGrade g ON g.IdGrade = h.IdGrade
    WHERE b.NoBongkarSusun = @NoBongkarSusun;

    -- ===================== CROSS CUT AKHIR (CCA) =====================
    INSERT INTO #Detail
    SELECT b.NoBongkarSusun, 'CCA', 'Input', CAST(d.NoUrut AS INT), b.NoCCAkhir,
           LTRIM(RTRIM(ISNULL(j.Jenis, '') + ' ' + ISNULL(g.NamaGrade, ''))),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0
               * CASE WHEN h.IdUOMTblLebar = 3 THEN 645.16 ELSE 1 END
               * CASE WHEN h.IdUOMPanjang = 4 THEN 304.8 ELSE 1 END, 4, 1) AS DECIMAL(18, 4)),
           h.NoSPK,
           NULL AS Ton
    FROM BongkarSusunInputCCAkhir b
    INNER JOIN CCAkhir_h h ON h.NoCCAkhir = b.NoCCAkhir
    INNER JOIN CCAkhir_d d ON d.NoCCAkhir = h.NoCCAkhir
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    LEFT JOIN MstGrade g ON g.IdGrade = h.IdGrade
    WHERE b.NoBongkarSusun = @NoBongkarSusun;

    INSERT INTO #Detail
    SELECT b.NoBongkarSusun, 'CCA', 'Output', CAST(d.NoUrut AS INT), b.NoCCAkhir,
           LTRIM(RTRIM(ISNULL(j.Jenis, '') + ' ' + ISNULL(g.NamaGrade, ''))),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0
               * CASE WHEN h.IdUOMTblLebar = 3 THEN 645.16 ELSE 1 END
               * CASE WHEN h.IdUOMPanjang = 4 THEN 304.8 ELSE 1 END, 4, 1) AS DECIMAL(18, 4)),
           h.NoSPK,
           NULL AS Ton
    FROM BongkarSusunOutputCCAkhir b
    INNER JOIN CCAkhir_h h ON h.NoCCAkhir = b.NoCCAkhir
    INNER JOIN CCAkhir_d d ON d.NoCCAkhir = h.NoCCAkhir
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    LEFT JOIN MstGrade g ON g.IdGrade = h.IdGrade
    WHERE b.NoBongkarSusun = @NoBongkarSusun;

    -- ===================== SANDING (SND) =====================
    INSERT INTO #Detail
    SELECT b.NoBongkarSusun, 'SND', 'Input', CAST(d.NoUrut AS INT), b.NoSanding,
           LTRIM(RTRIM(ISNULL(j.Jenis, '') + ' ' + ISNULL(g.NamaGrade, ''))),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0
               * CASE WHEN h.IdUOMTblLebar = 3 THEN 645.16 ELSE 1 END
               * CASE WHEN h.IdUOMPanjang = 4 THEN 304.8 ELSE 1 END, 4, 1) AS DECIMAL(18, 4)),
           h.NoSPK,
           NULL AS Ton
    FROM BongkarSusunInputSanding b
    INNER JOIN Sanding_h h ON h.NoSanding = b.NoSanding
    INNER JOIN Sanding_d d ON d.NoSanding = h.NoSanding
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    LEFT JOIN MstGrade g ON g.IdGrade = h.IdGrade
    WHERE b.NoBongkarSusun = @NoBongkarSusun;

    INSERT INTO #Detail
    SELECT b.NoBongkarSusun, 'SND', 'Output', CAST(d.NoUrut AS INT), b.NoSanding,
           LTRIM(RTRIM(ISNULL(j.Jenis, '') + ' ' + ISNULL(g.NamaGrade, ''))),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0
               * CASE WHEN h.IdUOMTblLebar = 3 THEN 645.16 ELSE 1 END
               * CASE WHEN h.IdUOMPanjang = 4 THEN 304.8 ELSE 1 END, 4, 1) AS DECIMAL(18, 4)),
           h.NoSPK,
           NULL AS Ton
    FROM BongkarSusunOutputSanding b
    INNER JOIN Sanding_h h ON h.NoSanding = b.NoSanding
    INNER JOIN Sanding_d d ON d.NoSanding = h.NoSanding
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    LEFT JOIN MstGrade g ON g.IdGrade = h.IdGrade
    WHERE b.NoBongkarSusun = @NoBongkarSusun;

    -- ===================== PACKING / BARANG JADI (BJ) =====================
    INSERT INTO #Detail
    SELECT b.NoBongkarSusun, 'BJ', 'Input', CAST(d.NoUrut AS INT), b.NoBJ,
           LTRIM(RTRIM(ISNULL(j.Jenis, '') + ' ' + ISNULL(m.NamaBarangJadi, ''))),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0, 4, 1) AS DECIMAL(18, 4)),
           h.NoSPK,
           NULL AS Ton
    FROM BongkarSusunInputBarangJadi b
    INNER JOIN BarangJadi_h h ON h.NoBJ = b.NoBJ
    INNER JOIN BarangJadi_d d ON d.NoBJ = h.NoBJ
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    LEFT JOIN MstBarangJadi m ON m.IdBarangJadi = h.IdBarangJadi
    WHERE b.NoBongkarSusun = @NoBongkarSusun;

    INSERT INTO #Detail
    SELECT b.NoBongkarSusun, 'BJ', 'Output', CAST(d.NoUrut AS INT), b.NoBJ,
           LTRIM(RTRIM(ISNULL(j.Jenis, '') + ' ' + ISNULL(m.NamaBarangJadi, ''))),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0, 4, 1) AS DECIMAL(18, 4)),
           h.NoSPK,
           NULL AS Ton
    FROM BongkarSusunOutputBarangJadi b
    INNER JOIN BarangJadi_h h ON h.NoBJ = b.NoBJ
    INNER JOIN BarangJadi_d d ON d.NoBJ = h.NoBJ
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    LEFT JOIN MstBarangJadi m ON m.IdBarangJadi = h.IdBarangJadi
    WHERE b.NoBongkarSusun = @NoBongkarSusun;

    SELECT h.NoBongkarSusun,
           h.Tanggal,
           d.Proses,
           d.Arah,
           d.NoUrut,
           d.NoLabel,
           d.JenisKayuGrade,
           d.Tebal,
           d.Lebar,
           d.Panjang,
           d.JmlhBatang,
           d.Kubik,
           d.Ton,
           d.NoSPKTujuan
    FROM BongkarSusun_h h
    LEFT JOIN #Detail d ON d.NoBongkarSusun = h.NoBongkarSusun
    WHERE h.NoBongkarSusun = @NoBongkarSusun
    ORDER BY
        CASE d.Proses
            WHEN 'ST' THEN 1
            WHEN 'S4S' THEN 2
            WHEN 'FJ' THEN 3
            WHEN 'MLD' THEN 4
            WHEN 'LMT' THEN 5
            WHEN 'CCA' THEN 6
            WHEN 'SND' THEN 7
            WHEN 'BJ' THEN 8
            ELSE 99
        END,
        CASE d.Arah WHEN 'Input' THEN 1 WHEN 'Output' THEN 2 ELSE 99 END,
        d.NoLabel,
        d.NoUrut;

    DROP TABLE #Detail;
END
