-- 013_order_restore_status.sql
-- Simpan status terakhir pesanan sebelum ditolak agar admin dapat membatalkan penolakan (restore).

ALTER TABLE pesanan
    ADD COLUMN IF NOT EXISTS status_sebelum_ditolak VARCHAR(24) NULL DEFAULT NULL AFTER status_pesanan;
