# 3.6 Perancangan Output (Output Design)
## Sistem Informasi Katering Dova Kitchen

Perancangan output (*Output Design*) merupakan tahap mendefinisikan bentuk, tata letak visual, media penyajian, dan struktur elemen data dari seluruh informasi yang dihasilkan oleh sistem untuk pengguna (*Pelanggan* dan *Admin*).

Berlandaskan buku teks **Kendall & Kendall (*Systems Analysis and Design*, 10th Edition, Chapter 11: *Designing Effective Output*)**, output sistem yang berkualitas harus dirancang dengan memenuhi 6 sasaran utama:
1. **Merancang output yang melayani tujuan pengguna yang dimaksud (*serve the intended purpose*).**
2. **Menyesuaikan output dengan pengguna akhir (*fit the user*), baik untuk konsumen katering maupun staf dapur/admin.**
3. **Menyampaikan jumlah output yang tepat (*deliver the right quantity of output*), menghindari *information overload*.**
4. **Memastikan output berada di tempat yang tepat (*delivered to the right place*), baik via layar web browser, pesan WhatsApp, maupun lembar cetak.**
5. **Menyediakan output secara tepat waktu (*provide output on time*).**
6. **Memilih metode dan media output yang tepat (*choose the right output method*).**

---

### 3.6.1 Identifikasi dan Klasifikasi Output Sistem

Berdasarkan pemodelan Diagram Konteks dan DFD Level 0, output pada Sistem Dova Kitchen diklasifikasikan ke dalam 7 rancangan output utama:

| Kode Output | Nama Rancangan Output | Penerima (Aktor) | Media / Format | Tipe Informasi | Frekuensi Tampil |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **OUT-01** | Katalog Menu Mingguan & Peringatan Alergen | Pelanggan | Layar Web (*Mobile / Desktop*) | Operasional & Keselamatan (*Safety Alert*) | Setiap saat diakses |
| **OUT-02** | Faktur Tagihan & Instruksi Pembayaran (*Invoice*) | Pelanggan | Layar Web (*Interactive Invoice*) | Transaksional | Setiap selesai pemesanan |
| **OUT-03** | Riwayat Pesanan & Lencana Status Pembayaran | Pelanggan | Layar Web (*Status Tracking*) | Pelacakan Transaksi | Setiap saat diakses |
| **OUT-04** | Antrean Verifikasi & Pratinjau Struk Transfer | Admin | Layar Web Dashboard Admin | Pengendalian Operasional | Real-time saat ada bukti baru |
| **OUT-05** | Lembar Rekapitulasi Porsi Masak Dapur (*Kitchen Sheet*) | Admin / Koki | Layar Web & Lembar Cetak (*Print/PDF*) | Perencanaan Produksi Dapur | Harian / Mingguan |
| **OUT-06** | Dashboard Finansial & KPI Operasional | Admin / Owner | Layar Web (*Executive Dashboard*) | Manajerial & Finansial | Setiap saat diakses |
| **OUT-07** | Matriks Analitik CRM RFM & Distribusi Voucher | Admin | Layar Web (*Analytics Table & Chart*) | Strategis & Pemasaran (*CRM*) | Berkala / On-Demand |

---

### 3.6.2 Spesifikasi Rinci Perancangan Output

---

#### 1. OUT-01: Perancangan Output Katalog Menu Mingguan & Peringatan Alergen
* **Fungsi:** Menampilkan pilihan hidangan sehat aktif harian/mingguan yang secara otomatis beradaptasi dengan profil pantangan alergi pelanggan.
* **Media / Bentuk:** Layar Web Responsif (Vue 3 / Inertia.js).
* **Tata Letak (*Wireframe Layout*):**

```text
+-----------------------------------------------------------------------------------+
|  [DOVA KITCHEN]    Katalog Menu    Riwayat Pesanan    Voucher Saya   [Halo, Budi (V)]|
+-----------------------------------------------------------------------------------+
|  Filter Hari Layanan: [ Semua ] [ Senin ] [ Selasa ] [ Rabu ] [ Kamis ] [ Jumat ] |
|  Profil Alergi Anda: (X) Kacang Tanah   (X) Udang/Seafood   [Ubah Profil Dietary]  |
+-----------------------------------------------------------------------------------+
|                                                                                   |
|  +------------------------------+       +--------------------------------------+  |
|  | [ Foto: Ayam Panggang Madu ] |       | [ Foto: Sate Bumbu Spesial ]         |  |
|  | Rp 32.000 / porsi            |       | Rp 35.000 / porsi                    |  |
|  | Layanan: Rabu, 28 Okt 2026   |       | Layanan: Rabu, 28 Okt 2026           |  |
|  | [V] AMAN & DIREKOMENDASIKAN  |       | [!] MENGANDUNG ALERGEN ANDA: KACANG  |  |
|  |                               |       | (Peringatan risiko kesehatan aktif)  |  |
|  | [ - ]  [ 1 ]  [ + ] Porsi    |       | [ - ]  [ 0 ]  [ + ] Porsi            |  |
|  | [ + Tambah ke Keranjang ]    |       | [ Tambah dengan Konfirmasi Risiko ]  |  |
|  +------------------------------+       +--------------------------------------+  |
|                                                                                   |
|  Ringkasan Keranjang: 2 Menu Terpilih | Subtotal: Rp 64.000   [ Lanjut ke Checkout ]|
+-----------------------------------------------------------------------------------+
```

* **Kamus Elemen Data Output OUT-01:**
  * `menu_name` (Text): Nama hidangan makanan sehat.
  * `price` (Currency): Harga satuan porsi masakan.
  * `service_date` (Date): Tanggal makanan akan diantar/disajikan.
  * `is_recommended` (Boolean): Bernilai `true` (Hijau) jika bebas alergen pengguna, atau `false` (Merah) jika ada konflik bahan.
  * `dietary_warnings` (Array of String): Daftar nama bahan alergen spesifik yang berkonflik dengan profil pengguna.

---

#### 2. OUT-02: Perancangan Output Faktur Tagihan & Instruksi Pembayaran (*Invoice*)
* **Fungsi:** Memberikan rincian tagihan belanja, kalkulasi pemotongan voucher diskon, nomor rekening transfer, serta formulir pengunggahan bukti bayar.
* **Media / Bentuk:** Layar Web (*Order Detail / Checkout Page*).
* **Tata Letak (*Wireframe Layout*):**

```text
+-----------------------------------------------------------------------------------+
|                           FAKTUR PESANAN KATERING DIET                            |
|                          Kode Pesanan: #ORD-202611-008                            |
|  Tanggal Order : 24 Nov 2026 10:15 WIB      Status: [ MENUNGGU PEMBAYARAN ]       |
+-----------------------------------------------------------------------------------+
|  Nama Pemesan  : Budi Santoso (0812-3456-7890)                                    |
|  Alamat Kirim  : Jl. Kaliurang KM 9, Sleman, Yogyakarta                           |
+-----------------------------------------------------------------------------------+
|  No | Menu Masakan             | Tgl Layanan  | Porsi | Harga Satuan | Subtotal   |
| --- | ------------------------ | ------------ | ----- | ------------ | ---------- |
|  1. | Ayam Panggang Madu       | 26 Nov 2026  |   2   | Rp 32.000    | Rp 64.000  |
|  2. | Tumis Brokoli Jamur      | 26 Nov 2026  |   1   | Rp 18.000    | Rp 18.000  |
+-----------------------------------------------------------------------------------+
|  Subtotal Pesanan                       : Rp 82.000                               |
|  Diskon Voucher [HEMAT20 - Potongan 20%]: -Rp 16.400                              |
|  TOTAL TAGIHAN PEMBAYARAN               : Rp 65.600                               |
+-----------------------------------------------------------------------------------+
|  INSTRUKSI TRANSFER MANUAL:                                                       |
|  Bank Mandiri : 137-00-1234567-8  a.n. Dova Kitchen Catering                      |
|  BCA          : 802-0987654       a.n. Dova Kitchen Catering                      |
|                                                                                   |
|  [ Unggah Bukti Transfer ]                                                        |
|  File Gambar: [ Pilih File: struk_bca.jpg ]       [ Tombol: Kirim Bukti Bayar ]   |
+-----------------------------------------------------------------------------------+
```

* **Kamus Elemen Data Output OUT-02:**
  * `order_code` (String): Nomor registrasi faktur pesanan berformat `ORD-YYYYMM-XXX`.
  * `items[]` (Array): Rincian nama menu, tanggal kirim (`service_date`), jumlah porsi, harga satuan, dan subtotal item.
  * `subtotal_amount` (Currency): Total harga sebelum pemotongan voucher diskon.
  * `discount_amount` (Currency): Nilai nominal potongan harga berdasarkan voucher yang diterapkan.
  * `total_amount` (Currency): Total bersih yang wajib ditransfer oleh pelanggan.
  * `payment_status` (Enum): Status pesanan (`pending_payment`, `awaiting_verification`, `paid`, `rejected`).

---

#### 3. OUT-03: Perancangan Output Riwayat Pesanan Pelanggan
* **Fungsi:** Menyajikan daftar seluruh transaksi pesanan yang pernah dibuat oleh pelanggan beserta riwayat status verifikasinya.
* **Media / Bentuk:** Layar Web Riwayat Transaksi (`/history`).
* **Tata Letak (*Wireframe Layout*):**

```text
+-----------------------------------------------------------------------------------+
|  RIWAYAT PESANAN SAYA                                                             |
+-----------------------------------------------------------------------------------+
|  Kode Order      | Tgl Order   | Total Biaya | Status Pembayaran     | Aksi       |
| ---------------- | ----------- | ----------- | --------------------- | ---------- |
|  ORD-202611-008  | 24 Nov 2026 | Rp 65.600   | [?] Butuh Upload Bukti| [ Bayar ]  |
|  ORD-202611-005  | 22 Nov 2026 | Rp 120.000  | [*] Menunggu Verifikasi| [ Detail ] |
|  ORD-202611-001  | 18 Nov 2026 | Rp 95.000   | [V] LUNAS & DIPROSES  | [ Detail ] |
|  ORD-202610-022  | 25 Okt 2026 | Rp 45.000   | [X] Bukti Ditolak     | [ Hub CS ] |
+-----------------------------------------------------------------------------------+
```

---

#### 4. OUT-04: Perancangan Output Antrean Verifikasi Pembayaran & Pratinjau Struk (Admin)
* **Fungsi:** Menampilkan antrean pesanan yang memerlukan validasi bukti bayar oleh admin katering sebelum diserahkan ke dapur.
* **Media / Bentuk:** Layar Web Manajemen Admin (`/admin/orders`).
* **Tata Letak (*Wireframe Layout*):**

```text
+-----------------------------------------------------------------------------------+
|  MODUL VERIFIKASI PEMBAYARAN MASUK (ADMIN)                                        |
|  Total Menunggu Verifikasi: 3 Pesanan  |  Total Dana Tertahan: Rp 280.600         |
+-----------------------------------------------------------------------------------+
|  Order ID        | Nama Pelanggan | Tagihan    | File Bukti Bayar  | Keputusan    |
| ---------------- | -------------- | ---------- | ----------------- | ------------ |
|  ORD-202611-005  | Siti Rahma     | Rp 120.000 | [Lihat Struk.jpg] | [V Setujui]  |
|                  | 0813-9988-7766 |            |                   | [X Tolak]    |
| --------------------------------------------------------------------------------- |
|  [ MODAL PRATINJAU BUKTI BAYAR: ORD-202611-005 ]                                  |
|  +-----------------------------------------------------------------------------+  |
|  | Foto Struk Transfer m-Banking: BCA ke Mandiri Dova Kitchen                  |  |
|  | Nominal Tertera : Rp 120.000 (SESUAI TOTAL TAGIHAN)                         |  |
|  | Tanggal Transfer: 22 Nov 2026 14:20 WIB                                     |  |
|  +-----------------------------------------------------------------------------+  |
|  [ Batalkan ]                   [ Tolak Pesanan ]          [ Setujui Pembayaran ] |
+-----------------------------------------------------------------------------------+
```

---

#### 5. OUT-05: Perancangan Output Laporan Rekapitulasi Produksi Dapur (*Kitchen Sheet*)
* **Fungsi:** Menyajikan rekapitulasi total porsi masak per menu per tanggal layanan (khusus pesanan berstatus *paid*) dilengkapi daftar pelanggan dan catatan pantangan alergi.
* **Media / Bentuk:** Layar Web & Lembar Cetak Kertas (*Printable A4 / PDF*).
* **Tata Letak (*Wireframe Layout*):**

```text
+-----------------------------------------------------------------------------------+
|                                  DOVA KITCHEN                                     |
|                       REKAPITULASI PORSI PRODUKSI DAPUR                           |
|  Rentang Layanan: Senin, 26 Nov 2026 s/d Jumat, 30 Nov 2026                       |
|  Dicetak pada   : 25 Nov 2026 17:00 WIB oleh Admin Operasional                    |
+-----------------------------------------------------------------------------------+
|  HARI / TANGGAL: SENIN, 26 NOVEMBER 2026                                          |
|  Total Seluruh Porsi Masak Hari Ini: 42 Porsi                                     |
+-----------------------------------------------------------------------------------+
|  Nama Hidangan Menu        | Total Porsi | Rincian Pemesan & Catatan Khusus Alergi|
| -------------------------- | ----------- | -------------------------------------- |
|  Ayam Panggang Madu Sehat  |  26 Porsi   | • Budi Santoso (2 porsi) - [Aman]     |
|                            |             | • Siti Rahma (3 porsi) - [ALERGI: TELUR]|
|                            |             | • Dani Saputra (1 porsi) - [Aman]      |
| -------------------------- | ----------- | -------------------------------------- |
|  Tumis Brokoli Jamur Tiram |  16 Porsi   | • Budi Santoso (1 porsi) - [Aman]     |
|                            |             | • Maria Ulfa (2 porsi) - [ALERGI: UDANG]|
+-----------------------------------------------------------------------------------+
|  CATATAN KHUSUS KOKI & TIM PACKING:                                               |
|  Pesanan Siti Rahma (Ayam Panggang) TIDAK BOLEH terkontaminasi olesan bahan telur!|
|  Pesanan Maria Ulfa (Tumis Brokoli) TIDAK BOLEH menggunakan saus tiram seafood!   |
+-----------------------------------------------------------------------------------+
```

* **Kamus Elemen Data Output OUT-05:**
  * `service_date` (Date): Tanggal pelaksanaan jadwal masak.
  * `menu_name` (String): Nama hidangan yang harus diproduksi.
  * `total_portions` (Integer): Jumlah akumulasi porsi yang wajib dimasak dari pesanan *paid*.
  * `customer_orders[]` (Array): Daftar nama pemesan, jumlah porsi, dan daftar `allergen_warnings` pelanggan untuk menghindari kontaminasi silang di dapur.

---

#### 6. OUT-06: Perancangan Output Dashboard Finansial & KPI Operasional
* **Fungsi:** Menyajikan ringkasan performa finansial bisnis katering, jumlah transaksi berhasil, dana tertahan, dan wawasan menu terlaris.
* **Media / Bentuk:** Layar Web Dashboard Admin (`/admin`).
* **Tata Letak (*Wireframe Layout*):**

```text
+-----------------------------------------------------------------------------------+
|  DASHBOARD UTAMA OPERASIONAL & KEUANGAN DOVA KITCHEN                              |
+-----------------------------------------------------------------------------------+
|  [ TOTAL PENDAPATAN ]   [ ORDER LUNAS ]   [ MENUNGGU VERIFIKASI ]   [ TOTAL DISKON]|
|    Rp 18.450.000           142 Pesanan          3 Pesanan              Rp 1.250.000|
|    (Status: Paid)         (Bulan Ini)         (Rp 280.600)           (Voucher CRM) |
+-----------------------------------------------------------------------------------+
|  REKAP PRODUKSI DAPUR MENDATANG:                                                  |
|  • Hari Ini   (24 Nov): 38 Porsi [Siap Kirim]                                     |
|  • Besok      (25 Nov): 45 Porsi [Dalam Persiapan Bahan]                          |
|  • Jadwal Minggu Ini  : Senin (42 porsi), Selasa (39 porsi), Rabu (48 porsi)     |
+-----------------------------------------------------------------------------------+
|  WAWASAN MENU & KONSUMEN:                                                         |
|  Top 3 Menu Terlaris : 1. Ayam Panggang Madu (92x), 2. Salmon Teriyaki (64x)      |
|  Top Alergen Dicegah : 1. Kacang-kacangan (34 user), 2. Seafood/Udang (28 user)   |
+-----------------------------------------------------------------------------------+
```

---

#### 7. OUT-07: Perancangan Output Analisis CRM Segmentasi RFM & Distribusi Voucher
* **Fungsi:** Menyajikan visualisasi pengelompokan pelanggan berdasarkan analisis *Recency*, *Frequency*, dan *Monetary* serta alat bantu penerbitan voucher diskon terarah.
* **Media / Bentuk:** Layar Web CRM Admin (`/admin/users` dan `/admin/vouchers`).
* **Tata Letak (*Wireframe Layout*):**

```text
+-----------------------------------------------------------------------------------+
|  MANAJEMEN PELANGGAN & ANALISIS CRM RFM                                           |
|  Filter Segmen: [ Semua ] [ Champions ] [ Loyal ] [ At Risk ] [ About to Sleep ]  |
+-----------------------------------------------------------------------------------+
|  Nama Pelanggan | No WhatsApp    | Recency  | Freq | Monetary     | Segmen RFM    |
| --------------- | -------------- | -------- | ---- | ------------ | ------------- |
|  Budi Santoso   | 0812-3456-7890 | 2 hari   |  8x  | Rp 840.000   | [ Champions ] |
|  Siti Rahma     | 0813-9988-7766 | 5 hari   |  5x  | Rp 520.000   | [ Loyal Cust ]|
|  Agus Hendra    | 0811-2233-4455 | 38 hari  |  6x  | Rp 610.000   | [ At Risk ]   |
|  Dewi Sartika   | 0817-8899-0011 | 65 hari  |  1x  | Rp 45.000    | [ Hibernating]|
+-----------------------------------------------------------------------------------+
|  AKSI RE-ENGAGEMENT OTOMATIS:                                                     |
|  [ Terbitkan Voucher Massal untuk Segmen "At Risk" ]                              |
|  Kode: WINBACK20 | Diskon: 20% | Min Belanja: Rp 50.000 | Berlaku s/d: 31 Des 2026|
|  [ Kirimkan Notifikasi Pemberitahuan Promo ke WhatsApp Pelanggan ]                |
+-----------------------------------------------------------------------------------+
```

---

### 3.6.3 Kesimpulan Perancangan Output

Rancangan output pada Sistem Katering Dova Kitchen telah disusun secara komprehensif dengan memadukan kebutuhan:
1. **Keamanan Konsumen:** Melalui peringatan dini alergen (*Dietary Warning*) adaptif pada katalog menu.
2. **Efisiensi Finansial & Operasional:** Melalui validasi faktur, isolasi antrean bukti transfer, dan eliminasi pemborosan porsi masak di dapur.
3. **Keberlanjutan Bisnis:** Melalui pelaporan analitik berbasis segmentasi RFM untuk strategi retensi pelanggan katering.
