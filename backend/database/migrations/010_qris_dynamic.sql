-- Migration 010: QRIS Dynamic payment columns
-- Adds unique 3-digit code and expiry time to support dynamic QRIS generation

ALTER TABLE pesanan
    ADD COLUMN kode_unik SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Kode unik 3 digit untuk QRIS dinamis (001-999)' AFTER status_pembayaran,
    ADD COLUMN batas_waktu_qris DATETIME NULL COMMENT 'Waktu kedaluarsa QRIS dinamis (5 menit dari pembuatan)' AFTER kode_unik;

-- Index for fast listener lookup: match by total + kode_unik + not yet paid + not expired
ALTER TABLE pesanan
    ADD KEY idx_pesanan_qris_lookup (metode_pembayaran, status_pembayaran, total_pembayaran, kode_unik, batas_waktu_qris);

-- Store the static QRIS payload in store settings
ALTER TABLE pengaturan_toko
    ADD COLUMN payload_qris_statis TEXT NULL COMMENT 'Payload teks EMVCo QRIS statis toko' AFTER menerima_tunai;

-- Payment listener secret token (stored in store settings)
ALTER TABLE pengaturan_toko
    ADD COLUMN token_listener_android VARCHAR(64) NULL COMMENT 'Secret token autentikasi listener Android' AFTER payload_qris_statis;

-- Audit trail for notifications accepted by api/payment_listener.php.
CREATE TABLE catatan_webhook_pembayaran (
    id_catatan BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_pesanan BIGINT UNSIGNED NOT NULL,
    nominal_diterima INT UNSIGNED NOT NULL,
    catatan_notifikasi_asli VARCHAR(500) NOT NULL DEFAULT '',
    diterima_pada DATETIME NOT NULL,
    PRIMARY KEY (id_catatan),
    KEY idx_webhook_pesanan (id_pesanan),
    CONSTRAINT fk_webhook_pesanan FOREIGN KEY (id_pesanan)
        REFERENCES pesanan (id_pesanan) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Seed default static QRIS payload for Good Life Parepare if empty
UPDATE pengaturan_toko
SET payload_qris_statis = '00020101021126570011ID.DANA.WWW011893600915303576209602090357620960303UMI51440014ID.CO.QRIS.WWW0215ID10266100734660303UMI5204549953033605802ID5912Toko Saharia6013Kota Parepare61059112563047FB1'
WHERE (payload_qris_statis IS NULL OR payload_qris_statis = '') AND id_pengaturan_toko = 1;

INSERT INTO catatan_migrasi (versi, diterapkan_pada) VALUES ('010_qris_dynamic', UTC_TIMESTAMP())
    ON DUPLICATE KEY UPDATE diterapkan_pada = diterapkan_pada;
