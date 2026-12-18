CREATE OR ALTER PROCEDURE [dbo].[SPWps_LapBongkarStick]
    @NoBongkarStick VARCHAR(50)
AS
BEGIN
    SET NOCOUNT ON;

    CREATE TABLE #Detail (
        NoBongkarStick VARCHAR(50),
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
        Ton DECIMAL(18, 4),
        NoSPKTujuan VARCHAR(50)
    );

    -- ===================== SAWNTIMBER (ST) INPUT =====================
    INSERT INTO #Detail
    SELECT b.NoBongkarStick, 'ST', 'Input', CAST(d.NoUrut AS INT), b.NoST,
           ISNULL(j.Jenis, ''),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0
               * CASE WHEN h.IdUOMTblLebar = 3 THEN 645.16 ELSE 1 END
               * CASE WHEN h.IdUOMPanjang = 4 THEN 304.8 ELSE 1 END, 4, 1) AS DECIMAL(18, 4)),
           CAST(CASE
               WHEN h.IdUOMTblLebar = 1 AND h.IdUOMPanjang = 4 THEN
                   ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang * 215.2542 / 100000.0 / 10000.0, 4, 1)
               WHEN h.IdUOMTblLebar = 3 AND h.IdUOMPanjang = 4 THEN
                   ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 7200.8, 4, 1)
               ELSE NULL
           END AS DECIMAL(18, 4)),
           h.NoSPK
    FROM BongkarStickBongkaran_d b
    INNER JOIN ST_h h ON h.NoST = b.NoST
    INNER JOIN ST_d d ON d.NoST = h.NoST
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    WHERE b.NoBongkarStick = @NoBongkarStick;

    -- ===================== SAWNTIMBER (ST) OUTPUT =====================
    INSERT INTO #Detail
    SELECT b.NoBongkarStick, 'ST', 'Output', CAST(d.NoUrut AS INT), b.NoST,
           ISNULL(j.Jenis, ''),
           d.Tebal, d.Lebar, d.Panjang, d.JmlhBatang,
           CAST(ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 1000000000.0
               * CASE WHEN h.IdUOMTblLebar = 3 THEN 645.16 ELSE 1 END
               * CASE WHEN h.IdUOMPanjang = 4 THEN 304.8 ELSE 1 END, 4, 1) AS DECIMAL(18, 4)),
           CAST(CASE
               WHEN h.IdUOMTblLebar = 1 AND h.IdUOMPanjang = 4 THEN
                   ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang * 215.2542 / 100000.0 / 10000.0, 4, 1)
               WHEN h.IdUOMTblLebar = 3 AND h.IdUOMPanjang = 4 THEN
                   ROUND(d.Tebal * d.Lebar * d.Panjang * d.JmlhBatang / 7200.8, 4, 1)
               ELSE NULL
           END AS DECIMAL(18, 4)),
           h.NoSPK
    FROM BongkarStickHasil_d b
    INNER JOIN ST_h h ON h.NoST = b.NoST
    INNER JOIN ST_d d ON d.NoST = h.NoST
    LEFT JOIN MstJenisKayu j ON j.IdJenisKayu = h.IdJenisKayu
    WHERE b.NoBongkarStick = @NoBongkarStick;

    SELECT h.NoBongkarStick,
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
    FROM BongkarStick_h h
    LEFT JOIN #Detail d ON d.NoBongkarStick = h.NoBongkarStick
    WHERE h.NoBongkarStick = @NoBongkarStick
    ORDER BY
        CASE d.Arah WHEN 'Input' THEN 1 WHEN 'Output' THEN 2 ELSE 99 END,
        d.NoLabel,
        d.NoUrut;

    DROP TABLE #Detail;
END
