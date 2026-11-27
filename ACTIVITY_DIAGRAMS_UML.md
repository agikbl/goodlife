# Activity Diagram UML - Good Life Parepare Berbasis Web
**Dokumen Spesifikasi Diagram Aktivitas (Mermaid UML - Clean Swimlane)**  
*Berdasarkan Dokumen Acuan: `Rancangan_UML_goodlife.docx` & Format Swimlane Murni*  
*Disusun oleh: Alexandria Pratama (Principal Architect & Engineering Manager) bersama Tim Software Engineering (Bima Satria & Candra Wijaya)*

---

### Catatan Format Diagram:
- **Clean Swimlane**: Tidak ada shape/kotak berlatar di belakang elemen (`style Aktor fill:none,stroke:none` & `style Sistem fill:none,stroke:none`).
- **Standard UML Flow**: Lingkaran awal `(( ))`, aksi `[Aksi]`, keputusan `{Kondisi?}`, dan lingkaran akhir `((( )))`.
- **Alur Presisi**: Mengikuti relasi aksi Aktor ke pemrosesan Sistem / Database secara teknis seperti standar acuan.

---

### 1. UC-01: Lihat Profil, Galeri & Informasi Toko
**Aktor**: Pelanggan | **Sistem**: Good Life Parepare

```mermaid
flowchart TD
    subgraph Aktor [Pelanggan]
        start_01(( )) --> open_web[Buka Halaman Utama Website]
        nav_gallery[Navigasi Foto Galeri via Tombol]
        view_selected[Lihat Foto Terpilih]
        view_empty[Lihat Profil Toko Tanpa Galeri]
        view_ph[Lihat Placeholder Gambar Gagal Muat]
        end_01((( )))
    end

    subgraph Sistem [Sistem]
        load_page[Proses Request Halaman Utama]
        check_gal_exist{Admin Sudah Unggah Foto?}
        check_load{Media Berhasil Dimuat?}
        render_full[Tampilkan Profil, Status, Jam Operasional & Galeri]
        render_no_gal[Tampilkan Profil, Status & Jam Operasional Saja]
        render_ph[Tampilkan Placeholder Gambar & Pesan Gagal Muat]
        render_photo[Render Foto Galeri yang Dipilih]
    end

    open_web --> load_page
    load_page --> check_gal_exist
    check_gal_exist -- Tidak --> render_no_gal
    render_no_gal --> view_empty
    view_empty --> end_01

    check_gal_exist -- Ya --> check_load
    check_load -- Gagal --> render_ph
    render_ph --> view_ph
    view_ph --> end_01

    check_load -- Berhasil --> render_full
    render_full --> nav_gallery
    nav_gallery --> render_photo
    render_photo --> view_selected
    view_selected --> end_01

    style Aktor fill:none,stroke:none
    style Sistem fill:none,stroke:none
```

---

### 2. UC-02: Lihat Menu & Harga
**Aktor**: Pelanggan | **Sistem**: Good Life Parepare

```mermaid
flowchart TD
    subgraph Aktor [Pelanggan]
        start_02(( )) --> click_menu_tab[Pilih Tab 'Katalog Menu']
        view_menu_list[Lihat Menu per Kategori Lengkap Harga & Status]
        view_empty_msg[Lihat Pesan 'Belum ada menu yang tersedia saat ini']
        end_02((( )))
    end

    subgraph Sistem [Sistem]
        fetch_menu_data[Query Data Kategori & Menu dari Penyimpanan]
        check_menu_count{Katalog Kosong?}
        render_empty[Tampilkan Pesan 'Belum ada menu yang tersedia saat ini']
        group_and_render[Kelompokkan Menu per Kategori dengan Foto, Harga & Status Tersedia/Habis]
    end

    click_menu_tab --> fetch_menu_data
    fetch_menu_data --> check_menu_count
    check_menu_count -- Ya --> render_empty
    render_empty --> view_empty_msg
    view_empty_msg --> end_02

    check_menu_count -- Tidak --> group_and_render
    group_and_render --> view_menu_list
    view_menu_list --> end_02

    style Aktor fill:none,stroke:none
    style Sistem fill:none,stroke:none
```

---

### 3. UC-03: Pesan Menu & Checkout
**Aktor**: Pelanggan | **Sistem**: Good Life Parepare

```mermaid
flowchart TD
    subgraph Aktor [Pelanggan]
        start_03(( )) --> select_menu[Pilih Menu & Jumlah Porsi]
        add_to_cart[Klik 'Tambah ke Keranjang']
        open_cart[Buka Keranjang & Klik 'Checkout']
        adjust_cart[Sesuaikan Isi Keranjang]
        input_buyer[Input Identitas: Nama & No. WhatsApp]
        choose_fulfillment[Pilih Metode Pengiriman: Ambil di Toko / Delivery]
        choose_payment_method[Pilih Metode Pembayaran: QRIS / Tunai]
        click_confirm_order[Klik 'Konfirmasi Pesanan']
        view_order_confirm[Lihat Halaman Konfirmasi Pesanan]
        end_03((( )))
    end

    subgraph Sistem [Sistem]
        save_cart_item[Simpan Item ke Keranjang Belanja]
        validate_stock{Semua Item Masih Tersedia?}
        alert_out_of_stock[Tampilkan Notifikasi 'Item Telah Habis']
        eval_shipping{Opsi Pengiriman?}
        route_delivery[Jalankan Modul Peta & Hitung Ongkir UC-06]
        route_pickup[Set Ongkir Rp0 & Minta Jam Ambil UC-05]
        create_order[Generate ID Pesanan Unik]
        persist_order[Simpan Status: 'Diterima', Bayar: 'Belum dibayar' - Tanpa Potong Stok]
        render_confirm[Tampilkan Rincian Konfirmasi Pesanan]
    end

    select_menu --> add_to_cart
    add_to_cart --> save_cart_item
    save_cart_item --> open_cart
    open_cart --> validate_stock

    validate_stock -- Habis --> alert_out_of_stock
    alert_out_of_stock --> adjust_cart
    adjust_cart --> open_cart

    validate_stock -- Tersedia --> input_buyer
    input_buyer --> choose_fulfillment
    choose_fulfillment --> eval_shipping

    eval_shipping -- Delivery --> route_delivery
    route_delivery --> choose_payment_method

    eval_shipping -- Ambil di Toko --> route_pickup
    route_pickup --> choose_payment_method

    choose_payment_method --> click_confirm_order
    click_confirm_order --> create_order
    create_order --> persist_order
    persist_order --> render_confirm
    render_confirm --> view_order_confirm
    view_order_confirm --> end_03

    style Aktor fill:none,stroke:none
    style Sistem fill:none,stroke:none
```

---

### 4. UC-04: Kelola Keranjang Belanja
**Aktor**: Pelanggan | **Sistem**: Good Life Parepare

```mermaid
flowchart TD
    subgraph Aktor [Pelanggan]
        start_04(( )) --> open_cart_panel[Buka Panel Keranjang Belanja]
        decide_action{Pilih Tindakan}
        modify_item[Ubah Kuantitas +/- / Catatan / Topping]
        click_delete[Klik Ikon Hapus Item]
        click_proceed[Klik Tombol Simpan / Lanjutkan]
        end_04((( )))
    end

    subgraph Sistem [Sistem]
        calc_subtotal[Hitung Ulang Subtotal Item & Total Belanja]
        remove_item[Hapus Item dari List Keranjang]
        save_cart_state[Simpan Kondisi Keranjang Terbaru ke Sesi]
    end

    open_cart_panel --> decide_action
    decide_action -- Edit Item --> modify_item
    modify_item --> calc_subtotal
    calc_subtotal --> open_cart_panel

    decide_action -- Hapus Item --> click_delete
    click_delete --> remove_item
    remove_item --> calc_subtotal

    decide_action -- Selesai --> click_proceed
    click_proceed --> save_cart_state
    save_cart_state --> end_04

    style Aktor fill:none,stroke:none
    style Sistem fill:none,stroke:none
```

---

### 5. UC-05: Pilih Metode Pengantaran
**Aktor**: Pelanggan | **Sistem**: Good Life Parepare

```mermaid
flowchart TD
    subgraph Aktor [Pelanggan]
        start_05(( )) --> view_shipping_choices[Lihat Pilihan Metode Pengantaran di Checkout]
        select_method{Pilih Opsi}
        input_pickup_time[Input Perkiraan Waktu Pengambilan]
        select_delivery_opt[Pilih Pengantaran Delivery]
        end_05((( )))
    end

    subgraph Sistem [Sistem]
        set_zero_shipping[Set Ongkos Kirim Rp0]
        bind_pickup_data[Ikat Data Waktu Ambil ke Transaksi Pesanan]
        invoke_map_flow[Arahkan ke Penentuan Titik Koordinat Peta UC-06]
    end

    view_shipping_choices --> select_method
    select_method -- Ambil di Toko --> input_pickup_time
    input_pickup_time --> set_zero_shipping
    set_zero_shipping --> bind_pickup_data
    bind_pickup_data --> end_05

    select_method -- Delivery --> select_delivery_opt
    select_delivery_opt --> invoke_map_flow
    invoke_map_flow --> end_05

    style Aktor fill:none,stroke:none
    style Sistem fill:none,stroke:none
```

---

### 6. UC-06: Tentukan Titik Pengantaran (Peta / GPS)
**Aktor**: Pelanggan | **Sistem**: Good Life Parepare (Leaflet JS)

```mermaid
flowchart TD
    subgraph Aktor [Pelanggan]
        start_06(( )) --> view_map_component[Buka Peta Interaktif Leaflet]
        choose_loc_method{Metode Lokasi?}
        click_detect_gps[Klik 'Deteksi Lokasi Saya (GPS)']
        pin_manual_map[Tandai Titik Pin Manual di Peta]
        fill_address_notes[Isi Detail Patokan Alamat: No Rumah/Warna Pagar]
        confirm_shipping_point[Klik Konfirmasi Titik Pengantaran]
        end_06((( )))
    end

    subgraph Sistem [Sistem]
        request_browser_geo[Minta Izin GPS ke Browser]
        eval_geo_permission{Izin GPS Diberikan?}
        prompt_fallback_manual[Tampilkan Peringatan & Minta Tandai Manual]
        read_coordinates[Baca Koordinat Latitude & Longitude]
        calc_haversine[Hitung Jarak Haversine x 1.3 dari GoodLife]
        calc_capped_fee[Hitung Ongkos Kirim Otomatis - Maksimum Rp15.000]
        save_shipping_data[Simpan Koordinat, Estimasi Jarak, Ongkir & Detail Alamat]
    end

    view_map_component --> choose_loc_method
    choose_loc_method -- Tombol GPS --> click_detect_gps
    click_detect_gps --> request_browser_geo
    request_browser_geo --> eval_geo_permission

    eval_geo_permission -- Ditolak/Gagal --> prompt_fallback_manual
    prompt_fallback_manual --> pin_manual_map

    eval_geo_permission -- Diberikan --> read_coordinates
    choose_loc_method -- Manual --> pin_manual_map
    pin_manual_map --> read_coordinates

    read_coordinates --> fill_address_notes
    fill_address_notes --> calc_haversine
    calc_haversine --> calc_capped_fee
    calc_capped_fee --> confirm_shipping_point
    confirm_shipping_point --> save_shipping_data
    save_shipping_data --> end_06

    style Aktor fill:none,stroke:none
    style Sistem fill:none,stroke:none
```

---

### 7. UC-07: Pilih & Selesaikan Pembayaran
**Aktor**: Pelanggan | **Sistem**: Good Life Parepare (Verifikasi Admin)

```mermaid
flowchart TD
    subgraph Aktor [Pelanggan]
        start_07(( )) --> pick_payment_type{Pilih Metode Pembayaran}
        pay_via_qris[Scan QRIS & Selesaikan Pembayaran di Luar Sistem]
        prepare_cash[Siapkan Uang Tunai untuk Dibayar Saat Ambil/Terima]
        monitor_order_status[Buka Cek Status Pesanan UC-08]
        end_07((( )))
    end

    subgraph Sistem [Sistem]
        set_qris_unpaid[Simpan Metode QRIS - Status: 'Belum dibayar']
        set_cash_unpaid[Simpan Metode Tunai - Status: 'Belum dibayar']
        record_waiting_admin[Tandai Pesanan Menunggu Konfirmasi Manual Admin]
        admin_mark_paid[Admin Memeriksa Pembayaran & Menandai Lunas UC-14]
    end

    pick_payment_type -- QRIS --> pay_via_qris
    pay_via_qris --> set_qris_unpaid
    set_qris_unpaid --> record_waiting_admin

    pick_payment_type -- Tunai --> prepare_cash
    prepare_cash --> set_cash_unpaid
    set_cash_unpaid --> record_waiting_admin

    record_waiting_admin --> admin_mark_paid
    record_waiting_admin --> monitor_order_status
    admin_mark_paid --> monitor_order_status
    monitor_order_status --> end_07

    style Aktor fill:none,stroke:none
    style Sistem fill:none,stroke:none
```

---

### 8. UC-08: Cek Status Pesanan
**Aktor**: Pelanggan | **Sistem**: Good Life Parepare

```mermaid
flowchart TD
    subgraph Aktor [Pelanggan]
        start_08(( )) --> open_tracking_modal[Buka Fitur 'Cek Pesanan']
        enter_search_query[Input ID Pesanan atau Nomor WhatsApp]
        click_search_btn[Klik Tombol Periksa Pesanan]
        view_tracker_result[Lihat Timeline: Diterima -> Diproses -> Diantarkan/Siap Diambil -> Selesai]
        close_modal_view[Tutup Modal Cek Pesanan]
        end_08((( )))
    end

    subgraph Sistem [Sistem]
        query_db_orders[Pencocokan Data di Database Pesanan]
        eval_found{Pesanan Ditemukan?}
        show_not_found_err[Tampilkan Pesan 'Pesanan tidak ditemukan']
        render_order_details[Render Rincian Pesanan, Status Bayar & Tracker Progres]
        check_timer_loop{Modal Masih Terbuka?}
        polling_fetch[Auto-Refresh Data Terbaru Tiap 15 Detik]
        clear_interval[Hentikan Polling Interval]
    end

    open_tracking_modal --> enter_search_query
    enter_search_query --> click_search_btn
    click_search_btn --> query_db_orders
    query_db_orders --> eval_found

    eval_found -- Tidak --> show_not_found_err
    show_not_found_err --> enter_search_query

    eval_found -- Ya --> render_order_details
    render_order_details --> view_tracker_result
    view_tracker_result --> check_timer_loop

    check_timer_loop -- 15 Detik Berjalan --> polling_fetch
    polling_fetch --> render_order_details

    check_timer_loop -- Modal Ditutup --> close_modal_view
    close_modal_view --> clear_interval
    clear_interval --> end_08

    style Aktor fill:none,stroke:none
    style Sistem fill:none,stroke:none
```

---

### 9. UC-09: Beri Ulasan & Rating
**Aktor**: Pelanggan | **Sistem**: Good Life Parepare

```mermaid
flowchart TD
    subgraph Aktor [Pelanggan]
        start_09(( )) --> open_finished_tracking[Buka Cek Pesanan yang Berstatus 'Selesai']
        click_review_btn[Klik Tombol 'Beri Ulasan']
        input_order_credentials[Input ID Pesanan & No. WhatsApp untuk Verifikasi]
        fill_stars_and_notes[Pilih Rating Bintang 1-5 & Tulis Komentar]
        submit_review_action[Klik 'Kirim Ulasan']
        view_success_notice[Lihat Konfirmasi Ulasan Terkirim]
        view_rejected_notice[Lihat Peringatan: Pesanan Sudah Pernah Diulas]
        end_09((( )))
    end

    subgraph Sistem [Sistem]
        verify_order_reviewed{Pesanan Sudah Pernah Diulas?}
        deny_duplicate_review[Tolak Input & Tampilkan Konfirmasi Sudah Pernah Diulas]
        display_review_form[Tampilkan Form Input Rating & Komentar]
        save_review_record[Simpan Ulasan ke DB & Hitung Ulang Rating Rata-rata Toko]
        send_success_msg[Tampilkan Pesan Berhasil Simpan]
    end

    open_finished_tracking --> click_review_btn
    click_review_btn --> input_order_credentials
    input_order_credentials --> verify_order_reviewed

    verify_order_reviewed -- Sudah Diulas --> deny_duplicate_review
    deny_duplicate_review --> view_rejected_notice
    view_rejected_notice --> end_09

    verify_order_reviewed -- Belum Diulas --> display_review_form
    display_review_form --> fill_stars_and_notes
    fill_stars_and_notes --> submit_review_action
    submit_review_action --> save_review_record
    save_review_record --> send_success_msg
    send_success_msg --> view_success_notice
    view_success_notice --> end_09

    style Aktor fill:none,stroke:none
    style Sistem fill:none,stroke:none
```

---

### 10. UC-10: Layanan Bantuan / FAQ
**Aktor**: Pelanggan | **Sistem**: Good Life Parepare

```mermaid
flowchart TD
    subgraph Aktor [Pelanggan]
        start_10(( )) --> click_help_menu[Klik Menu 'Bantuan / Kontak Kami']
        read_faq_items[Membaca Daftar Pertanyaan Umum FAQ]
        decide_next_step{Pilihan Bantuan}
        fill_ticket_form[Isi Formulir Bantuan]
        submit_ticket[Klik Kirim Formulir]
        click_whatsapp_direct[Klik 'Hubungi Admin via WhatsApp']
        view_ticket_success[Lihat Konfirmasi Pesan Bantuan Tersimpan]
        end_10((( )))
    end

    subgraph Sistem [Sistem]
        retrieve_faqs[Tampilkan Daftar FAQ]
        persist_help_message[Simpan Pesan Bantuan ke Database]
        show_saved_alert[Tampilkan Notifikasi Pesan Berhasil Terkirim]
        launch_wa_url[Buka Tautan Chat WhatsApp Admin GoodLife Tanpa Template]
    end

    click_help_menu --> retrieve_faqs
    retrieve_faqs --> read_faq_items
    read_faq_items --> decide_next_step

    decide_next_step -- Isi Form --> fill_ticket_form
    fill_ticket_form --> submit_ticket
    submit_ticket --> persist_help_message
    persist_help_message --> show_saved_alert
    show_saved_alert --> view_ticket_success
    view_ticket_success --> end_10

    decide_next_step -- Hubungi WhatsApp --> click_whatsapp_direct
    click_whatsapp_direct --> launch_wa_url
    launch_wa_url --> end_10

    style Aktor fill:none,stroke:none
    style Sistem fill:none,stroke:none
```

---

### 11. UC-11: Authentikasi / Login Admin
**Aktor**: Admin / Pemilik Toko | **Sistem**: Good Life Parepare  
*(Format teknis identik dengan bagan acuan Anda)*

```mermaid
flowchart TD
    subgraph Aktor [Admin / Pemilik Toko]
        start_11(( )) --> open_admin_login[Buka URL /admin/login]
        input_auth_credentials[Input Username & Password]
        click_login_btn[Klik Tombol Masuk]
        view_login_error[Tampilkan Notifikasi 'Username atau Password Salah']
        view_rate_limit_err[Tampilkan Peringatan Percobaan Login Dibatasi]
        redirect_to_dashboard[Arahkan & Masuk ke Dashboard Utama]
        end_11((( )))
    end

    subgraph Sistem [Sistem]
        recv_post_login[Terima POST /admin/login dengan Token CSRF]
        check_rate_limit{Percobaan Login Gagal Melebihi Batas?}
        rate_limit_block[Batasi Percobaan Login Sementara]
        validate_csrf{Token CSRF Valid?}
        reject_csrf[Tolak Permintaan Login]
        query_admin_env[Validasi ke DB / Environment ADMIN_USERNAME & ADMIN_PASSWORD_HASH]
        eval_credentials{Cocok dengan Kredensial?}
        set_error_and_clear[Set Notifikasi Error & Kosongkan Form Password]
        create_php_session[Buat PHP Session & Token Sesi Admin]
    end

    open_admin_login --> input_auth_credentials
    input_auth_credentials --> click_login_btn
    click_login_btn --> recv_post_login

    recv_post_login --> check_rate_limit
    check_rate_limit -- Terlalu Banyak Gagal --> rate_limit_block
    rate_limit_block --> view_rate_limit_err
    view_rate_limit_err --> end_11

    check_rate_limit -- Batas Aman --> validate_csrf
    validate_csrf -- Tidak Valid --> reject_csrf
    reject_csrf --> end_11

    validate_csrf -- Valid --> query_admin_env
    query_admin_env --> eval_credentials

    eval_credentials -- Tidak Cocok --> set_error_and_clear
    set_error_and_clear --> view_login_error
    view_login_error --> input_auth_credentials

    eval_credentials -- Cocok --> create_php_session
    create_php_session --> redirect_to_dashboard
    redirect_to_dashboard --> end_11

    style Aktor fill:none,stroke:none
    style Sistem fill:none,stroke:none
```

---

### 12. UC-12: Kelola Menu & Stok
**Aktor**: Admin | **Sistem**: Good Life Parepare

```mermaid
flowchart TD
    subgraph Aktor [Admin]
        start_12(( )) --> open_menu_management[Buka Menu 'Kelola Katalog Menu']
        choose_crud_action{Pilih Aksi Katalog}
        fill_product_form[Isi Nama, Kategori, Harga & Upload Foto Produk]
        submit_product_save[Klik 'Simpan Data']
        view_upload_error[Lihat Pesan Error: Ukuran Gambar Melebihi 5 MB]
        toggle_stock_status[Ubah Switch Ketersediaan: Tersedia / Habis]
        select_delete_menu[Pilih Menu & Klik Hapus]
        manage_categories[Input / Edit Kategori Menu]
        view_updated_catalog[Lihat Tampilan Katalog Terbaru]
        end_12((( )))
    end

    subgraph Sistem [Sistem]
        validate_image_file{Format Valid & Ukuran Gambar <= 5 MB?}
        block_upload[Tolak Simpan & Tampilkan Error Maks 5 MB]
        persist_product_db[Simpan / Update Data Produk ke Penyimpanan]
        update_stock_db[Update Label Status Ketersediaan di DB]
        delete_product_db[Hapus Data Produk dari DB]
        persist_category_db[Simpan Pembaruan Kategori di DB]
        refresh_catalog_view[Render Ulang Daftar Menu Admin]
    end

    open_menu_management --> choose_crud_action

    choose_crud_action -- Tambah / Edit Menu --> fill_product_form
    fill_product_form --> submit_product_save
    submit_product_save --> validate_image_file

    validate_image_file -- Lebih dari 5 MB --> block_upload
    block_upload --> view_upload_error
    view_upload_error --> fill_product_form

    validate_image_file -- Valid --> persist_product_db
    persist_product_db --> refresh_catalog_view

    choose_crud_action -- Ubah Stok --> toggle_stock_status
    toggle_stock_status --> update_stock_db
    update_stock_db --> refresh_catalog_view

    choose_crud_action -- Hapus Menu --> select_delete_menu
    select_delete_menu --> delete_product_db
    delete_product_db --> refresh_catalog_view

    choose_crud_action -- Kelola Kategori --> manage_categories
    manage_categories --> persist_category_db
    persist_category_db --> refresh_catalog_view

    refresh_catalog_view --> view_updated_catalog
    view_updated_catalog --> end_12

    style Aktor fill:none,stroke:none
    style Sistem fill:none,stroke:none
```

---

### 13. UC-13: Kelola Pesanan & Navigasi Lokasi Pengantaran
**Aktor**: Admin | **Sistem**: Good Life Parepare (Google Maps)

```mermaid
flowchart TD
    subgraph Aktor [Admin]
        start_13(( )) --> open_order_list[Buka Menu 'Daftar Transaksi Pesanan']
        filter_today_orders[Pilih Filter Status Pesanan Hari Ini]
        view_order_cards[Lihat Daftar Transaksi Pesanan]
        click_order_item[Klik Detail Pesanan Tertentu]
        inspect_items_detail[Lihat Daftar Makanan/Minuman yang Harus Disiapkan]
        eval_order_type{Tipe Pengiriman?}
        click_open_maps[Klik 'Buka Rute di Google Maps']
        view_gmaps_route[Navigasi Kurir Terbuka di Google Maps]
        proceed_update_status[Lanjut ke Pembaruan Status Operasional UC-14]
        end_13((( )))
    end

    subgraph Sistem [Sistem]
        query_today_by_status[Query Pesanan Hari Ini Sesuai Filter Status]
        render_orders[Tampilkan Daftar Kartu Pesanan]
        open_detail_modal[Buka Modal Detail Pesanan & Catatan Alamat]
        generate_gmaps_link[Generate URL Rute Google Maps dengan Koordinat Tujuan]
    end

    open_order_list --> filter_today_orders
    filter_today_orders --> query_today_by_status
    query_today_by_status --> render_orders
    render_orders --> view_order_cards
    view_order_cards --> click_order_item
    click_order_item --> open_detail_modal
    open_detail_modal --> inspect_items_detail
    inspect_items_detail --> eval_order_type

    eval_order_type -- Delivery --> click_open_maps
    click_open_maps --> generate_gmaps_link
    generate_gmaps_link --> view_gmaps_route
    view_gmaps_route --> proceed_update_status

    eval_order_type -- Ambil di Toko --> proceed_update_status
    proceed_update_status --> end_13

    style Aktor fill:none,stroke:none
    style Sistem fill:none,stroke:none
```

---

### 14. UC-14: Update Status Pemrosesan Pesanan
**Aktor**: Admin | **Sistem**: Good Life Parepare

```mermaid
flowchart TD
    subgraph Aktor [Admin]
        start_14(( )) --> pick_order_record[Pilih Pesanan dari Daftar Transaksi]
        target_status_choice{Pilih Target Status Baru}
        set_to_processing[Ubah ke 'Diproses']
        set_to_dispatch[Ubah ke 'Diantarkan' / 'Siap Diambil']
        set_to_finish[Ubah ke 'Selesai']
        view_qris_reject[Peringatan: Pesanan QRIS Wajib Ditandai Lunas Terlebih Dahulu]
        view_finish_reject[Peringatan: Pesanan Wajib Lunas Sebelum Status Selesai]
        view_status_updated[Status Berhasil Diperbarui & Pesanan Pindah Filter]
        end_14((( )))
    end

    subgraph Sistem [Sistem]
        check_qris_rule{Metode QRIS & Status Pembayaran Belum Lunas?}
        reject_processing_change[Tolak Transisi Status]
        apply_processing[Set Status Operasional: 'Diproses']
        apply_dispatch_status[Set Status: 'Diantarkan' Delivery / 'Siap Diambil' Ambil di Toko]
        check_all_paid{Status Pembayaran Sudah Lunas?}
        reject_finish_change[Tolak Transisi Status]
        apply_finish[Set Status Operasional: 'Selesai']
        commit_status_db[Simpan Perubahan ke DB & Update Tracking Publik UC-08]
    end

    pick_order_record --> target_status_choice

    target_status_choice -- Ke 'Diproses' --> set_to_processing
    set_to_processing --> check_qris_rule
    check_qris_rule -- QRIS Belum Lunas --> reject_processing_change
    reject_processing_change --> view_qris_reject
    view_qris_reject --> pick_order_record

    check_qris_rule -- Lunas / Tunai --> apply_processing
    apply_processing --> commit_status_db

    target_status_choice -- Ke 'Diantarkan / Siap Diambil' --> set_to_dispatch
    set_to_dispatch --> apply_dispatch_status
    apply_dispatch_status --> commit_status_db

    target_status_choice -- Ke 'Selesai' --> set_to_finish
    set_to_finish --> check_all_paid
    check_all_paid -- Belum Lunas --> reject_finish_change
    reject_finish_change --> view_finish_reject
    view_finish_reject --> pick_order_record

    check_all_paid -- Sudah Lunas --> apply_finish
    apply_finish --> commit_status_db

    commit_status_db --> view_status_updated
    view_status_updated --> end_14

    style Aktor fill:none,stroke:none
    style Sistem fill:none,stroke:none
```

---

### 15. UC-15: Kelola Galeri & Informasi Toko
**Aktor**: Admin | **Sistem**: Good Life Parepare

```mermaid
flowchart TD
    subgraph Aktor [Admin]
        start_15(( )) --> open_store_config[Buka Menu 'Pengaturan Toko & Galeri']
        select_config_tab{Pilih Pengaturan}
        edit_store_profile[Ubah Profil Toko / Jam Operasional / Kontak]
        manage_gallery_photos{Aksi Galeri}
        pick_new_photo[Unggah Foto Suasana Toko Baru]
        remove_existing_photo[Pilih & Hapus Foto Galeri]
        save_changes_btn[Klik 'Simpan Perubahan']
        view_gallery_limit_err[Peringatan: Maks 10 Foto & Ukuran Maks 5 MB per Foto]
        view_config_success[Notifikasi: Perubahan Informasi & Galeri Berhasil Disimpan]
        end_15((( )))
    end

    subgraph Sistem [Sistem]
        eval_gallery_quota{Total Foto <= 10 & Ukuran File <= 5 MB?}
        block_gallery_save[Tolak Simpan & Tampilkan Peringatan Limit]
        persist_config_data[Simpan Konfigurasi Toko & Galeri ke Penyimpanan]
        update_live_display[Perbarui Konten Publik Halaman Utama]
    end

    open_store_config --> select_config_tab

    select_config_tab -- Informasi Toko --> edit_store_profile
    edit_store_profile --> save_changes_btn

    select_config_tab -- Galeri Foto --> manage_gallery_photos
    manage_gallery_photos -- Unggah Foto --> pick_new_photo
    pick_new_photo --> eval_gallery_quota

    eval_gallery_quota -- Tidak Lolos --> block_gallery_save
    block_gallery_save --> view_gallery_limit_err
    view_gallery_limit_err --> open_store_config

    eval_gallery_quota -- Lolos --> save_changes_btn

    manage_gallery_photos -- Hapus Foto --> remove_existing_photo
    remove_existing_photo --> save_changes_btn

    save_changes_btn --> persist_config_data
    persist_config_data --> update_live_display
    update_live_display --> view_config_success
    view_config_success --> end_15

    style Aktor fill:none,stroke:none
    style Sistem fill:none,stroke:none
```

---

### 16. UC-16: Lihat Dashboard & Laporan Penjualan
**Aktor**: Admin | **Sistem**: Good Life Parepare

```mermaid
flowchart TD
    subgraph Aktor [Admin]
        start_16(( )) --> open_dashboard_page[Buka Halaman 'Dashboard Utama' / 'Laporan Penjualan']
        select_time_filter[Pilih Filter Periode: Harian / Mingguan / Bulanan]
        view_analytics_data[Lihat Grafik Tren, Total Omzet Lunas & Menu Terlaris]
        view_empty_analytics[Lihat Grafik Kosong: 'Data transaksi bernilai 0 pada periode ini']
        click_print_report[Klik Tombol 'Cetak']
        choose_save_pdf[Pilih 'Save as PDF' di Dialog Cetak Browser]
        end_16((( )))
    end

    subgraph Sistem [Sistem]
        aggregate_sales[Hitung Omzet Pesanan Lunas & Produk Terlaris Pesanan Selesai]
        eval_has_records{Ada Transaksi pada Periode Terpilih?}
        render_zero_state[Tampilkan Grafik Kosong & Info Transaksi 0]
        render_charts_metrics[Render Grafik Tren, Kartu Omzet & Daftar Best Seller]
        invoke_print_dialog[Panggil window.print Dialog Cetak Browser]
    end

    open_dashboard_page --> select_time_filter
    select_time_filter --> aggregate_sales
    aggregate_sales --> eval_has_records

    eval_has_records -- Transaksi 0 --> render_zero_state
    render_zero_state --> view_empty_analytics
    view_empty_analytics --> end_16

    eval_has_records -- Ada Data --> render_charts_metrics
    render_charts_metrics --> view_analytics_data
    view_analytics_data --> click_print_report
    click_print_report --> invoke_print_dialog
    invoke_print_dialog --> choose_save_pdf
    choose_save_pdf --> end_16

    style Aktor fill:none,stroke:none
    style Sistem fill:none,stroke:none
```
