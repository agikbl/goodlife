-- Migration 011: DOKU Payment Gateway integration
-- Menambahkan kolom pendukung URL checkout DOKU pada pesanan dan kredensial di pengaturan_toko

ALTER TABLE pesanan
    ADD COLUMN doku_invoice_number VARCHAR(64) NULL COMMENT 'Nomor invoice resmi DOKU' AFTER batas_waktu_qris,
    ADD COLUMN doku_payment_url TEXT NULL COMMENT 'Tautan pembayaran resmi DOKU Checkout' AFTER doku_invoice_number,
    ADD COLUMN doku_session_id VARCHAR(64) NULL COMMENT 'Session ID dari DOKU' AFTER doku_payment_url;

ALTER TABLE pengaturan_toko
    ADD COLUMN doku_client_id VARCHAR(64) NULL COMMENT 'Client ID DOKU Merchant' AFTER token_listener_android,
    ADD COLUMN doku_secret_key VARCHAR(64) NULL COMMENT 'Secret Key DOKU Merchant' AFTER doku_client_id,
    ADD COLUMN doku_is_production TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = Production, 0 = Sandbox' AFTER doku_secret_key;

UPDATE pengaturan_toko
SET doku_client_id = 'BRN-0295-1791269792338',
    doku_secret_key = 'SK-SCI96cd0QzO4ME1CilJc',
    doku_is_production = 1
WHERE id_pengaturan_toko = 1;

INSERT INTO catatan_migrasi (versi, diterapkan_pada) VALUES ('011_doku_payment', UTC_TIMESTAMP())
    ON DUPLICATE KEY UPDATE diterapkan_pada = diterapkan_pada;
