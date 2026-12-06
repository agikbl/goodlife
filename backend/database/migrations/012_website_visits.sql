-- 012_website_visits.sql
-- Tabel pencatatan kunjungan halaman publik website Good Life Parepare

CREATE TABLE IF NOT EXISTS kunjungan_web (
    id_kunjungan BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    halaman VARCHAR(64) NOT NULL,
    tanggal_kunjungan DATE NOT NULL,
    visitor_hash CHAR(64) NOT NULL,
    dikunjungi_pada DATETIME(6) NOT NULL,
    PRIMARY KEY (id_kunjungan),
    KEY idx_kunjungan_tanggal (tanggal_kunjungan),
    KEY idx_kunjungan_halaman (halaman),
    KEY idx_kunjungan_visitor_tanggal (tanggal_kunjungan, visitor_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
