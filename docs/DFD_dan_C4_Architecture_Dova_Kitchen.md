# Pemodelan Lengkap Arsitektur Sistem Dova Kitchen
## Diagram Konteks, DFD Level 1 Terinci, dan Model C4 (Context, Container, Component)

Dokumen ini memuat rancangan pemodelan aliran data dan arsitektur perangkat lunak untuk **Sistem Pemesanan Katering Dova Kitchen** yang telah disesuaikan 100% dengan basis kode aktual (Laravel 11, Vue 3 Inertia, MySQL, Storage Bukti Bayar, dan Integrasi WhatsApp).

---

## 1. Diagram Konteks (DFD Level 0)

Diagram Konteks menggambarkan sistem sebagai satu proses tunggal (*black-box*) serta hubungannya dengan entitas eksternal (*external entities*).

### 1.1 Diagram Konteks (Mermaid)

```mermaid
flowchart TD
    subgraph ENTITAS["Entitas Luar"]
        PELANGGAN["Pelanggan (Customer)"]
        ADMIN["Admin Pengelola (Dova Kitchen)"]
    end

    SYS["0.0 Sistem Informasi Katering Dova Kitchen"]

    %% Aliran Data Pelanggan ke Sistem
    PELANGGAN -->|"1. Data Akses (Nomor WhatsApp, Nama, Tgl Lahir)<br/>2. Preferensi Alergen/Dietary<br/>3. Permintaan Katalog & Klaim Reward<br/>4. Data Pesanan & Unggah Bukti Pembayaran"| SYS

    %% Aliran Data Sistem ke Pelanggan
    SYS -->|"1. Status Akses & Sesi Login<br/>2. Notifikasi Profil & Peringatan Alergen Menu<br/>3. Katalog Menu Aktif & Info Voucher/Reward<br/>4. Kode Pesanan, Total Tagihan, & Status Pembayaran"| PELANGGAN

    %% Aliran Data Admin ke Sistem
    ADMIN -->|"1. Kredensial Login Admin (Email & Password)<br/>2. Data Master Menu, Alergen, & Jadwal Mingguan<br/>3. Keputusan Verifikasi Bukti Pembayaran<br/>4. Data Template Voucher & Konfigurasi CRM RFM<br/>5. Permintaan Laporan Dapur & Riwayat Transaksi"| SYS

    %% Aliran Data Sistem ke Admin
    SYS -->|"1. Status Autentikasi Admin<br/>2. Konfirmasi Kelola Menu, Alergen, & Jadwal<br/>3. Daftar Pesanan Butuh Verifikasi & Bukti Bayar<br/>4. Segmentasi Pelanggan RFM & Status Voucher<br/>5. Rekap Laporan Dapur (Porsi Harian & Detail Menu)"| ADMIN
```

### 1.2 Kamus Aliran Data Diagram Konteks

| Entitas | Arah Aliran | Nama Arus Data | Elemen Data / Deskripsi |
| :--- | :--- | :--- | :--- |
| **Pelanggan** | Masuk $\rightarrow$ Sistem | Data Akses & Registrasi | `phone`, `name`, `date_of_birth` |
| | Masuk $\rightarrow$ Sistem | Preferensi Dietary | Pilihan `allergen_id` yang dihindari pelanggan |
| | Masuk $\rightarrow$ Sistem | Transaksi & Bukti Bayar | Item menu (`menu_id`), porsi (`portion_quantity`), tanggal kirim (`service_date`), `voucher_code`, file gambar bukti transfer |
| | Keluar $\leftarrow$ Sistem | Status Akses & Akun | Token sesi login, konfirmasi profil tersimpan |
| | Keluar $\leftarrow$ Sistem | Katalog & Peringatan Alergi | Daftar menu aktif, tanggal layanan, peringatan konflik alergen pelanggan |
| | Keluar $\leftarrow$ Sistem | Rincian Pesanan | `order_code`, subtotal, diskon, `total_amount`, status (`pending_payment`, `awaiting_verification`, `paid`, `rejected`) |
| **Admin** | Masuk $\rightarrow$ Sistem | Kredensial Admin | `email`, `password` |
| | Masuk $\rightarrow$ Sistem | Pengelolaan Menu & Jadwal | Data menu (nama, deskripsi, harga, foto), data alergen, penentuan `service_date` menu |
| | Masuk $\rightarrow$ Sistem | Verifikasi Pembayaran | Status keputusan: `paid` (disetujui) atau `rejected` (ditolak) |
| | Masuk $\rightarrow$ Sistem | Manajemen CRM Voucher | Pembuatan template voucher (`title`, `rfm_segment`, `discount_value`, `valid_until`) |
| | Keluar $\leftarrow$ Sistem | Laporan Dapur & Rekap | Total porsi per menu per hari, daftar pemesan, catatan khusus alergen pelanggan |
| | Keluar $\leftarrow$ Sistem | Analisis RFM Pelanggan | Skor Recency, Frequency, Monetary pelanggan, segmen RFM (*Champions, Loyal, At Risk*, dll.) |

---

## 2. DFD Level 1 (Terinci & Terkoreksi)

Pada DFD Level 1 ini, seluruh kelemahan pada diagram sebelumnya telah diperbaiki:
1. **Penomoran & Label Valid**: Lingkaran kanan atas resmi ditetapkan sebagai **`10.0 Pembuatan Laporan Dapur & Rekap Porsi`** (memperbaiki duplikasi nomor `9.0`).
2. **Koreksi Logika Aliran RFM**: Aliran pembacaan data transaksi untuk analisis RFM dialirkan ke **`8.0 Manajemen Pelanggan & Analisis CRM RFM`**, bukan ke proses 4.0 pelanggan.
3. **Koreksi Istilah Alergen**: Dari istilah ambigu "Bahan" disesuaikan menjadi **"Alergen"** sesuai entitas `allergens`.
4. **Standardisasi 11 Data Store**: Menyesuaikan struktur tabel database relasional aktual.

### 2.1 Diagram Alir Data Level 1 (Mermaid)

```mermaid
flowchart TD
    %% Entitas Luar
    E_CUST["Pelanggan (Customer)"]
    E_ADM["Admin"]

    %% Data Stores
    subgraph STORES["Data Store (Basis Data & Storage)"]
        D1[("D1 Users")]
        D2[("D2 Allergens")]
        D3[("D3 User_Allergens")]
        D4[("D4 Menus")]
        D5[("D5 Daily_Menus")]
        D6[("D6 Menu_Allergens")]
        D7[("D7 Orders")]
        D8[("D8 Order_Items")]
        D9[("D9 Vouchers")]
        D10[("D10 Voucher_Templates")]
        D11[("D11 File Storage Bukti Bayar")]
    end

    %% Proses-Proses
    P1(("1.0<br/>Autentikasi & Akses"))
    P2(("2.0<br/>Pengelolaan Profil & Dietary"))
    P3(("3.0<br/>Penayangan Katalog & Jadwal"))
    P4(("4.0<br/>Voucher & Reward Pelanggan"))
    P5(("5.0<br/>Pemesanan & Pembayaran"))
    P6(("6.0<br/>Penelusuran Riwayat Pesanan"))
    P7(("7.0<br/>Manajemen Menu, Alergen & Jadwal"))
    P8(("8.0<br/>Manajemen Pelanggan & CRM RFM"))
    P9(("9.0<br/>Verifikasi Pembayaran"))
    P10(("10.0<br/>Laporan Dapur & Rekap Porsi"))

    %% Arus Proses 1.0 (Autentikasi)
    E_CUST -->|"No WhatsApp / Registrasi"| P1
    E_ADM -->|"Kredensial Admin (Email, Password)"| P1
    P1 -->|"Status Akses Login"| E_CUST
    P1 -->|"Status Login Admin"| E_ADM
    P1 <-->|"Read / Write Data Akun"| D1

    %% Arus Proses 2.0 (Profil & Dietary)
    E_CUST -->|"Data Profil & Pilihan Alergen"| P2
    P2 -->|"Profil Tersimpan & Daftar Alergen"| E_CUST
    P2 -->|"Write Profil (Tgl Lahir)"| D1
    D2 -->|"Read Master Alergen"| P2
    P2 -->|"Write Alergen Terpilih"| D3

    %% Arus Proses 3.0 (Katalog & Jadwal)
    E_CUST -->|"Permintaan Katalog Menu"| P3
    P3 -->|"Menu Aktif & Peringatan Dietary"| E_CUST
    D3 -->|"Read Alergen Pelanggan"| P3
    D4 -->|"Read Data Menu"| P3
    D5 -->|"Read Jadwal Mingguan"| P3
    D6 -->|"Read Alergen Menu"| P3

    %% Arus Proses 4.0 (Voucher & Reward Pelanggan)
    E_CUST -->|"Klaim Kado Ultah / Cek Voucher"| P4
    P4 -->|"Status Klaim & Voucher Tersedia"| E_CUST
    D1 -->|"Read Tgl Lahir & Status Klaim"| P4
    D9 -->|"Read Voucher Aktif Pelanggan"| P4

    %% Arus Proses 5.0 (Pemesanan & Pembayaran)
    E_CUST -->|"Keranjang, Tanggal Layanan, Voucher, Bukti Bayar"| P5
    P5 -->|"Kode Order, Total Tagihan & Status"| E_CUST
    D4 -->|"Read Harga & Validasi Menu"| P5
    D9 <-->|"Validasi & Update Voucher Terpakai"| P5
    P5 -->|"Write Order Baru"| D7
    P5 -->|"Write Detail Item Porsi"| D8
    P5 -->|"Write File Fisik Bukti Bayar"| D11

    %% Arus Proses 6.0 (Riwayat Pesanan)
    E_CUST -->|"Permintaan Riwayat"| P6
    P6 -->|"Daftar Riwayat & Status Order"| E_CUST
    D7 -->|"Read Riwayat Order"| P6
    D8 -->|"Read Rincian Item Menu"| P6

    %% Arus Proses 7.0 (Kelola Menu, Alergen & Jadwal)
    E_ADM -->|"CRUD Menu, Alergen & Jadwal"| P7
    P7 -->|"Daftar Menu, Alergen & Jadwal Aktif"| E_ADM
    P7 -->|"Write / Update Menu"| D4
    P7 -->|"Write / Update Alergen"| D2
    P7 -->|"Write Relasi Menu-Alergen"| D6
    P7 -->|"Write Jadwal Harian"| D5

    %% Arus Proses 8.0 (Manajemen Pelanggan & CRM RFM)
    E_ADM -->|"Kelola Template Voucher & Analisis RFM"| P8
    P8 -->|"Data Pelanggan, Hasil Segmentasi RFM & Status Voucher"| E_ADM
    D1 -->|"Read Data Pelanggan"| P8
    D7 -->|"Read Riwayat Transaksi (Recency, Frequency, Monetary)"| P8
    D8 -->|"Read Detail Nilai Transaksi"| P8
    P8 -->|"Write Template Voucher"| D10
    P8 -->|"Write Voucher Personal Pelanggan"| D9

    %% Arus Proses 9.0 (Verifikasi Pembayaran)
    E_ADM -->|"Keputusan Verifikasi (Paid / Rejected)"| P9
    P9 -->|"Daftar Pesanan Menunggu & Status Update"| E_ADM
    D7 -->|"Read Pesanan (awaiting_verification)"| P9
    D11 -->|"Read File Bukti Bayar"| P9
    P9 -->|"Update Status Pesanan (Paid / Rejected)"| D7

    %% Arus Proses 10.0 (Laporan Dapur & Rekap Porsi)
    E_ADM -->|"Permintaan Laporan Dapur Mingguan"| P10
    P10 -->|"Laporan Dapur, Rekap Total Porsi & Catatan Alergen"| E_ADM
    D4 -->|"Read Info Menu"| P10
    D5 -->|"Read Jadwal Layanan"| P10
    D7 -->|"Filter Pesanan Status 'paid'"| P10
    D8 -->|"Hitung Total Porsi per Menu per Tanggal"| P10
    D1 -->|"Read Identitas Pemesan"| P10
    D3 -->|"Read Alergen Pemesan"| P10
```

### 2.2 Rincian Pemetaan 10 Proses DFD Level 1

| No | Nama Proses | Input Utama | Output Utama | Data Store Terlibat |
| :--- | :--- | :--- | :--- | :--- |
| **1.0** | **Autentikasi & Akses** | No WhatsApp (Pelanggan) / Email & Password (Admin) | Sesi Login & Status Akses | `D1 Users` (R/W) |
| **2.0** | **Pengelolaan Profil & Dietary** | Tanggal lahir, nama, pilihan alergen | Konfirmasi profil tersimpan & daftar alergen aktif | `D1 Users` (W), `D2 Allergens` (R), `D3 User_Allergens` (W) |
| **3.0** | **Penayangan Katalog & Jadwal** | Permintaan katalog mingguan | Katalog menu aktif & badge peringatan dietary | `D3 User_Allergens` (R), `D4 Menus` (R), `D5 Daily_Menus` (R), `D6 Menu_Allergens` (R) |
| **4.0** | **Voucher & Reward Pelanggan** | Klaim kado ulang tahun / input kode voucher | Status klaim & rincian voucher valid | `D1 Users` (R), `D9 Vouchers` (R) |
| **5.0** | **Pemesanan & Pembayaran** | Keranjang belanja, tanggal layanan, voucher, unggahan bukti bayar | Kode pesanan, rincian biaya, instruksi pembayaran | `D4 Menus` (R), `D9 Vouchers` (R/W), `D7 Orders` (W), `D8 Order_Items` (W), `D11 File Storage` (W) |
| **6.0** | **Penelusuran Riwayat Pesanan** | Permintaan riwayat transaksi pelanggan | Daftar riwayat pesanan, status verifikasi & detail porsi | `D7 Orders` (R), `D8 Order_Items` (R) |
| **7.0** | **Manajemen Menu, Alergen & Jadwal** | Form input data menu, master alergen, tanggal layanan | Notifikasi sukses & tabel menu/jadwal mingguan | `D2 Allergens` (R/W), `D4 Menus` (R/W), `D5 Daily_Menus` (R/W), `D6 Menu_Allergens` (R/W) |
| **8.0** | **Manajemen Pelanggan & CRM RFM** | Form template voucher, segmentasi RFM | Tampilan analitik RFM pelanggan, KPI penjualan, voucher terbit | `D1 Users` (R), `D7 Orders` (R), `D8 Order_Items` (R), `D9 Vouchers` (W), `D10 Voucher_Templates` (W) |
| **9.0** | **Verifikasi Pembayaran** | Aksi verifikasi: Setujui (*paid*) / Tolak (*rejected*) | Status pesanan terupdate & daftar verifikasi terkini | `D7 Orders` (R/W), `D11 File Storage` (R) |
| **10.0** | **Laporan Dapur & Rekap Porsi** | Pemilihan rentang tanggal layanan (Senin - Jumat) | Rekapitulasi porsi menu per hari & list pemesan berstatus paid | `D1 Users` (R), `D3 User_Allergens` (R), `D4 Menus` (R), `D5 Daily_Menus` (R), `D7 Orders` (R), `D8 Order_Items` (R) |

---

## 3. Pemodelan Arsitektur C4

Model C4 (*Context, Container, Component, Code*) memetakan arsitektur sistem dari tingkat abstraksi tertinggi hingga komponen internal sistem secara visual dan jelas.

### 3.1 C4 Level 1: System Context Diagram

Menunjukkan posisi aplikasi katering Dova Kitchen dalam ekosistem pengguna dan sistem luar.

```mermaid
flowchart TD
    subgraph PENGGUNA["Aktor / Pengguna"]
        USER["Pelanggan (Customer)<br/>[Person]<br/>Melihat menu sehat, memesan katering harian, mencatat alergen, dan membayar."]
        ADMIN["Admin Katering (Dova Kitchen)<br/>[Person]<br/>Mengelola menu, memvalidasi bukti transfer, memantau porsi dapur, dan mengelola promosi CRM."]
    end

    SYSTEM["Sistem Dova Kitchen<br/>[Software System]<br/>Aplikasi web terpadu untuk pemesanan katering diet, verifikasi pesanan, segmentasi pelanggan RFM, dan laporan dapur."]

    EXT_WA["WhatsApp Messenger<br/>[External System]<br/>Komunikasi langsung pelanggan-admin melalui link wa.me dan verifikasi identitas nomor telepon."]

    USER -->|"Mengakses web, memesan katering, mengunggah bukti bayar<br/>[HTTPS]"| SYSTEM
    ADMIN -->|"Mengelola katalog, verifikasi pesanan, mencetak laporan dapur, CRM RFM<br/>[HTTPS]"| SYSTEM

    USER <-->|"Konsultasi manual katering & konfirmasi pesanan<br/>[WhatsApp Protocol / wa.me]"| EXT_WA
    ADMIN <-->|"Menghubungi pelanggan untuk konfirmasi pesanan atau kendala pengiriman<br/>[WhatsApp Protocol / wa.me]"| EXT_WA
```

---

### 3.2 C4 Level 2: Container Diagram

Menunjukkan pembagian modul perangkat lunak tingkat tinggi (*containers*), teknologi yang dipakai, dan protokol komunikasi antarkontainer.

```mermaid
flowchart TD
    subgraph AKTOR["Pengguna"]
        CUST["Pelanggan"]
        ADM["Admin"]
    end

    subgraph DOVA_SYS["Sistem Web Dova Kitchen"]
        SPA["Single-Page Application (SPA)<br/>[Container: Vue.js 3, Inertia.js, Tailwind CSS]<br/>Menyediakan antarmuka interaktif: katalog adaptif alergi, form pemesanan, halaman verifikasi admin, grafik RFM."]
        
        BACKEND["Web Application Server<br/>[Container: Laravel 11 / PHP 8.x]<br/>Menjalankan logika bisnis: otentikasi sesi, validasi konflik dietary, engine analisis RFM, manajemen transaksi database."]
        
        DB[("Relational Database<br/>[Container: MySQL / MariaDB]<br/>Menyimpan data pengguna, menu, jadwal harian, alergen, pesanan, rincian porsi, dan voucher.")]
        
        STORAGE[("File System Storage<br/>[Container: Local Public Storage]<br/>Menyimpan file fisik foto menu dan bukti transfer pembayaran pelanggan.")]
    end

    WA["WhatsApp Gateway (wa.me)<br/>[External System]"]

    %% Hubungan
    CUST -->|"Mengakses antarmuka pemesanan<br/>[HTTPS]"| SPA
    ADM -->|"Mengakses antarmuka manajemen admin<br/>[HTTPS]"| SPA

    SPA -->|"Pertukaran data reaktif & State Sync<br/>[Inertia.js Protocol / JSON over HTTPS]"| BACKEND

    BACKEND -->|"Membaca & menulis data transaksi, profil, dan pesanan<br/>[PDO / SQL over TCP Port 3306]"| DB
    BACKEND -->|"Menyimpan dan menyajikan file bukti bayar / foto menu<br/>[File I/O]"| STORAGE

    CUST -.->|"Buka chat wa.me<br/>[Deep Link]"| WA
    ADM -.->|"Buka chat wa.me<br/>[Deep Link]"| WA
```

---

### 3.3 C4 Level 3: Component Diagram (Backend Laravel 11)

Menunjukkan komponen pengendali (*Controllers*), lapisan layanan (*Service Layer*), dan *Eloquent Models* di dalam *Backend Application*.

```mermaid
flowchart TD
    subgraph ROUTER_MW["Routing & Middleware Layer"]
        ROUTES["Web Routes (routes/web.php)"]
        AUTH_MW["Middleware Auth & IsAdmin"]
    end

    subgraph CUST_CONTROLLERS["Customer Controllers"]
        CTRL_ACC["CustomerAccessController<br/>Login no WhatsApp & Registrasi"]
        CTRL_CAT["CatalogController<br/>Katalog & Filter Dietary"]
        CTRL_CHK["CheckoutController<br/>Pemesanan & Penerapan Voucher"]
        CTRL_PRF["PaymentProofController<br/>Upload Bukti Bayar"]
        CTRL_REW["BirthdayRewardController<br/>Klaim Kado Ultah"]
        CTRL_HIS["OrderHistoryController<br/>Riwayat Pesanan"]
    end

    subgraph ADMIN_CONTROLLERS["Admin Controllers"]
        CTRL_DASH["DashboardController<br/>Ringkasan Operasional"]
        CTRL_MENU["MenuController & AllergenController<br/>CRUD Menu & Alergen"]
        CTRL_WEEK["WeeklyManagementController<br/>Penjadwalan Menu Mingguan"]
        CTRL_VERIF["OrderVerificationController<br/>Verifikasi Status Pembayaran"]
        CTRL_KITCH["KitchenReportController<br/>Rekap Porsi Harian Dapur"]
        CTRL_CRM["VoucherController & UserController<br/>Manajemen CRM & Pelanggan"]
    end

    subgraph SERVICE_LAYER["Service & Business Logic"]
        SVC_RFM["RfmService<br/>Perhitungan Recency, Frequency, Monetary & Segmentasi Otomatis"]
    end

    subgraph DATA_ACCESS["Eloquent Models (ORM)"]
        M_USER["User & Allergen"]
        M_MENU["Menu & DailyMenu"]
        M_ORD["Order & OrderItem"]
        M_VOUCH["Voucher & VoucherTemplate"]
    end

    %% Hubungan Routing
    ROUTES --> AUTH_MW
    AUTH_MW --> CUST_CONTROLLERS
    AUTH_MW --> ADMIN_CONTROLLERS

    %% Hubungan Bisnis
    CTRL_CRM --> SVC_RFM
    CTRL_CHK --> SVC_RFM

    %% Hubungan Model
    CTRL_ACC & CTRL_REW --> M_USER
    CTRL_CAT & CTRL_MENU & CTRL_WEEK --> M_MENU
    CTRL_CAT & CTRL_KITCH --> M_USER
    CTRL_CHK & CTRL_PRF & CTRL_VERIF & CTRL_HIS & CTRL_KITCH --> M_ORD
    CTRL_CHK & CTRL_CRM & CTRL_REW --> M_VOUCH
    SVC_RFM --> M_ORD
    SVC_RFM --> M_USER
```

---

## 4. Ringkasan Sinkronisasi dan Panduan Penggunaan untuk Sidang / Laporan

1. **Untuk Diagram Konteks:**
   * Pastikan nama proses utama adalah **`0.0 Sistem Informasi Katering Dova Kitchen`**.
   * Jangan gunakan singkatan yang tidak jelas atau typo (hindari kata `vouvher`).
2. **Untuk DFD Level 1:**
   * Ganti lingkaran kanan atas yang awalnya tertulis `9.0 Verifikasi Pembayaran` menjadi **`10.0 Laporan Dapur & Analisis`** (atau `10.0 Pembuatan Laporan Dapur & Rekap Porsi`).
   * Putus panah data `Riwayat Transaksi Untuk RFM` dari D7 ke proses 4.0; alirkan data transaksi RFM khusus ke proses `8.0 Manajemen Pelanggan & CRM RFM`.
   * Ganti label panah `CRUD menu, bahan` menjadi `CRUD menu, alergen`.
3. **Untuk Diagram C4:**
   * Jika dosen/penguji meminta arsitektur perangkat lunak berbasis industri modern (*software engineering standard*), gunakan diagram C4 Level 1 (Context) dan Level 2 (Container) di atas karena memisahkan secara jelas antara Vue 3 Inertia (SPA), Laravel 11 (API/App Server), MySQL (RDBMS), File Storage, dan integrasi WhatsApp.
