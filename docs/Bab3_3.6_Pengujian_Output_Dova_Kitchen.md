# 3.6 Pengujian Output (Output Testing)
## Sistem Informasi Katering Dova Kitchen

Pengujian output (*Output Testing*) dilakukan untuk memverifikasi dan memvalidasi bahwa seluruh informasi yang dihasilkan oleh sistem—baik berupa tampilan antarmuka pengguna (*user interface*), notifikasi status, peringatan keselamatan bahan pangan (*dietary warnings*), faktur pemesanan, laporan operasional rekapitulasi dapur, hingga visualisasi analitik segmentasi pelanggan—telah sesuai dengan spesifikasi kebutuhan fungsional, akurat secara kalkulasi, dan disajikan dalam format yang tepat bagi masing-masing entitas pengguna (*Customer* dan *Admin*).

Landasan evaluasi output ini mengacu pada prinsip **Kendall & Kendall (*Systems Analysis and Design*, Chapter 11: *Designing Effective Output*)**, di mana output yang efektif harus memenuhi empat kriteria utama:
1. **Ketepatan (*Accuracy*):** Data numerik, kalkulasi tagihan, porsi porsi masak, dan skor RFM bernilai benar dan presisi tanpa galat.
2. **Kesesuaian Format (*Format Appropriateness*):** Tata letak visual tabel, *badge* warna penanda bahaya alergi, serta grafik disajikan secara ergonomis dan mudah dipahami.
3. **Ketepatan Waktu (*Timeliness*):** Status transaksi dan alur pesanan terbarui seketika (*real-time/reactive*) saat pemicu (*trigger*) dijalankan.
4. **Relevansi (*Relevance*):** Informasi yang diterima oleh pengguna relevan dengan hak akses dan perannya (misal: koki hanya menerima pesanan berstatus *paid*, bukan yang belum transfer).

---

### 3.6.1 Kriteria dan Parameter Evaluasi Output

Evaluasi terhadap output Sistem Katering Dova Kitchen dikelompokkan ke dalam 3 dimensi pengujian:

| Dimensi Pengujian | Parameter yang Diukur | Metode Verifikasi |
| :--- | :--- | :--- |
| **Akurasi Perhitungan (*Computational Accuracy*)** | Ketepatan hitung subtotal, diskon voucher (persentase & nominal tetap), total tagihan akhir, agregasi porsi harian dapur, serta kalkulasi nilai *Recency, Frequency, Monetary*. | Pengujian *Automated Unit/Feature Test* (PHPUnit) dan pencocokan manual (*cross-check* tabel data). |
| **Integritas Penapisan Data (*Data Filtering & Safety*)** | Ketepatan sistem dalam mencocokkan pantangan alergi pengguna dengan komposisi menu, serta isolasi data pesanan yang belum diverifikasi agar tidak masuk ke rekap produksi dapur. | *Boundary-value testing* dan *Assertion Testing* pada *Inertia Response Props*. |
| **Kesesuaian Format & UX (*Visual & State Sync*)** | Ketersediaan *badge* warna (merah untuk bahaya alergen, hijau untuk pesanan *paid*), notifikasi *toast/alert*, dan ketersediaan pratinjau gambar bukti bayar. | *Black-box testing* pada peramban web dan uji respons reaktif Vue 3 / Inertia.js. |

---

### 3.6.2 Matriks Kasus Pengujian Output

Berikut adalah tabel rincian skenario pengujian untuk 9 luaran utama (*main outputs*) yang didefinisikan pada Diagram Konteks dan DFD Level 0 Sistem Dova Kitchen:

| ID Kasus | Nama Output | Penerima (Aktor) | Pemicu (*Trigger*) / Input | Output yang Diharapkan (*Expected Output*) | Hasil Pengujian (*Actual Output*) | Kesimpulan |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **OUT-01** | **Status Akses & Sesi Pengguna** | Pelanggan | Memasukkan nomor WhatsApp aktif pada form login/registrasi pelanggan. | Sistem memvalidasi nomor, membuat/mengambil sesi token otentikasi, mengarahkan ke dashboard/katalog, dan menampilkan nama pelanggan di navbar. | Sesi terbuat di tabel `sessions`, *header* menampilkan profil aktif, pengguna terotentikasi tanpa memasukkan password rumit. | **Sesuai (Valid)** |
| **OUT-02** | **Katalog Menu & Peringatan Bahaya Alergen (*Dietary Warning*)** | Pelanggan | Membuka halaman `/catalog` setelah pelanggan memilih profil pantangan alergi (misal: "Kacang"). | 1. Menu tanpa alergen berlabel `is_recommended = true`.<br/>2. Menu mengandung alergen tetap ditampilkan namun berlabel `is_recommended = false` disertai *badge* peringatan merah mencantumkan nama bahan alergen.<br/>3. Tombol checkout memicu konfirmasi peringatan risiko jika menu alergi dipilih. | Sesuai dengan pengujian `CatalogDietaryWarningTest`: menu sate kacang menghasilkan array `dietary_warnings: ["Kacang"]` dan modal persetujuan risiko muncul saat checkout. | **Sesuai (Valid)** |
| **OUT-03** | **Notifikasi Klaim Hadiah Ulang Tahun & Voucher Aktif** | Pelanggan | Pelanggan dengan tanggal lahir bulan berjalan menekan tombol "Klaim Kado Ultah" pada halaman reward. | Sistem memvalidasi tahun klaim (`birthday_reward_claimed_year`). Jika valid, menerbitkan voucher diskon baru, status klaim berubah menjadi "Sudah Diklaim Tahun Ini", dan voucher muncul di dompet voucher. | Voucher baru bertipe diskon ultah terbit di tabel `vouchers`, tombol klaim terkunci (*disabled*) untuk mencegah klaim ganda di tahun yang sama. | **Sesuai (Valid)** |
| **OUT-04** | **Faktur Tagihan Pesanan (*Invoice Checkout*)** | Pelanggan | Memilih menu mingguan, menentukan jumlah porsi, menerapkan kode voucher diskon valid, dan klik "Buat Pesanan". | Menghasilkan kode pesanan unik (misal: `ORD-202611-001`), rincian harga satuan, subtotal, potongan diskon voucher yang sesuai, total akhir tagihan, instruksi transfer rekening bank katering, dan status awal `pending_payment`. | Nilai `subtotal_amount`, `discount_amount`, dan `total_amount` terkalkulasi dengan presisi matematika. Status pesanan tercatat `pending_payment`. | **Sesuai (Valid)** |
| **OUT-05** | **Pembaruan Status Verifikasi & Riwayat Pesanan** | Pelanggan | Pelanggan mengunggah foto struk transfer pembayaran pada pesanan berstatus `pending_payment`. | 1. Gambar bukti bayar tersimpan di *file storage* lokal.<br/>2. Status pembayaran pesanan otomatis terbarui dari `pending_payment` menjadi `awaiting_verification`.<br/>3. Pada tab riwayat pelanggan, muncul lencana kuning bertuliskan "Menunggu Verifikasi Admin". | Kolom `payment_status` berubah menjadi `awaiting_verification`, path gambar tercatat di `payment_proof_path`, dan UI riwayat pesanan langsung terbarui. | **Sesuai (Valid)** |
| **OUT-06** | **Daftar Antrean Verifikasi & Tampilan Bukti Bayar** | Admin | Admin membuka menu navigasi `/admin/orders`. | 1. Menampilkan daftar pesanan yang HANYA berstatus `awaiting_verification`. Pesanan `pending_payment` yang belum transfer tidak ditampilkan.<br/>2. Tombol pratinjau menampilkan gambar struk transfer secara utuh.<br/>3. Tombol aksi verifikasi: "Setujui (*Paid*)" atau "Tolak (*Rejected*)". | Teruji melalui `AdminOrderVisibilityTest`: hanya pesanan yang sudah mengunggah bukti bayar yang masuk antrean admin; pesanan tanpa bukti diabaikan. | **Sesuai (Valid)** |
| **OUT-07** | **Laporan Rekapitulasi Produksi Dapur (*Kitchen Report*)** | Admin / Dapur | Memilih rentang tanggal layanan operasional katering (Senin s/d Jumat) pada halaman `/admin/kitchen-report`. | 1. Menghitung total porsi per menu per hari layanan HANYA dari pesanan berstatus `paid`.<br/>2. Menampilkan rincian daftar nama pelanggan pemesan beserta porsi masing-masing.<br/>3. Menyertakan catatan khusus pantangan alergi pelanggan agar koki tidak mengontaminasi masakan. | Porsi terakumulasi akurat; pesanan yang masih `pending_payment` atau `awaiting_verification` tidak dihitung ke kuota masak dapur untuk mencegah kerugian bahan baku. | **Sesuai (Valid)** |
| **OUT-08** | **Dashboard Analitik Operasional & Finansial Katering** | Admin | Admin mengakses URL `/admin` (Dashboard utama). | Menampilkan metrik KPI terintegrasi:<br/>• Total pendapatan bersih (*all-time revenue* dari status `paid`).<br/>• Pendapatan hari ini, minggu ini, dan bulan ini.<br/>• Jumlah dana pesanan yang sedang menunggu verifikasi.<br/>• Total nominal diskon voucher yang telah digunakan.<br/>• Statistik menu terlaris (*top menus*) dan alergen terbanyak pelanggan. | Semua kartu metrik teruji melalui `AdminOrderVisibilityTest`: agregasi pendapatan hanya menjumlahkan pesanan `paid`, dan ringkasan jadwal dapur 5 hari ke depan tampil lengkap. | **Sesuai (Valid)** |
| **OUT-09** | **Dashboard Segmentasi CRM RFM & Distribusi Voucher** | Admin | Admin mengakses menu `/admin/users` atau memicu kalkulasi RFM pelanggan. | 1. Menghitung nilai *Recency* (hari sejak transaksi terakhir), *Frequency* (jumlah order *paid*), dan *Monetary* (total belanja).<br/>2. Menampilkan skor quintile R, F, M (1–5) dan label segmen (*Champions, Loyal, At Risk, About to Sleep, Hibernating*, dll.).<br/>3. Menampilkan status voucher yang telah diberikan per segmen pelanggan. | Teruji melalui `RfmServiceTest` dan `UserControllerRfmTest`: pelanggan terkelompokkan ke dalam 11 kuadran segmen RFM dengan benar sesuai ambang batas matriks. | **Sesuai (Valid)** |

---

### 3.6.3 Analisis Mendalam Hasil Pengujian Output

Berdasarkan matriks pengujian di atas, dilakukan analisis mendalam terhadap tiga pilar fungsional paling kritis pada Sistem Katering Dova Kitchen:

#### 1. Verifikasi Logika Penapisan Alergen (Output OUT-02)
* **Kebutuhan Bisnis:** Pelanggan katering diet memiliki alergi spesifik (misal: kacang, makanan laut, gluten). Kegagalan sistem dalam memperingatkan bahan alergen dapat berakibat fatal bagi kesehatan pelanggan.
* **Hasil Pengujian:** Sistem tidak menyembunyikan menu yang mengandung alergen, melainkan menerapkan pola *transparent alert*:
  $$\text{is\_recommended} = \begin{cases} \text{true}, & \text{jika } (\text{Allergens}_{\text{menu}} \cap \text{Allergens}_{\text{user}}) = \emptyset \\ \text{false}, & \text{jika } (\text{Allergens}_{\text{menu}} \cap \text{Allergens}_{\text{user}}) \neq \emptyset \end{cases}$$
  Jika terjadi irisan (*intersection*), sistem secara otomatis menghasilkan output array `dietary_warnings` berisi daftar nama alergen dan memaksa konfirmasi sadar risiko dari pelanggan saat *checkout*. Output visual terbukti 100% konsisten.

#### 2. Ketepatan Akumulasi Produksi Dapur (Output OUT-07)
* **Kebutuhan Bisnis:** Katering memproduksi makanan segar berdasarkan pesanan harian. Jika pesanan yang belum dibayar ikut dimasak, katering mengalami kerugian finansial (*waste*). Sebaliknya, jika pesanan yang sudah dibayar luput dimasak, terjadi komplain pelanggan.
* **Hasil Pengujian:** Query agregasi dapur menerapkan filter ketat:
  $$\text{Total Porsi}_{\text{menu, date}} = \sum \text{OrderItem.portion\_quantity} \quad \forall \text{ Orders with } \text{payment\_status} = \text{'paid'}$$
  Pesanan dengan status `pending_payment` dan `awaiting_verification` terbukti tidak masuk dalam laporan cetak dapur. Selain itu, catatan alergen pemesan berhasil disematkan di sebelah nama pelanggan pada lembar rekap dapur.

#### 3. Presisi Segmentasi Pelanggan CRM RFM (Output OUT-09)
* **Kebutuhan Bisnis:** Admin membutuhkan segmentasi pelanggan berbasis data transaksi riil untuk menentukan penerima voucher promosi yang tepat sasaran (retensi pelanggan *At Risk* dan apresiasi pelanggan *Champions*).
* **Hasil Pengujian:** Melalui pengujian unit komprehensif pada `RfmServiceTest.php`:
  * *Recency* dihitung dari selisih tanggal pesanan *paid* terakhir terhadap tanggal kalkulasi:
    $$R_{\text{days}} = \text{Date}_{\text{now}} - \max(\text{Order.created\_at})$$
  * *Frequency* dihitung dari total frekuensi transaksi berhasil:
    $$F = \text{COUNT}(\text{Orders with status 'paid'})$$
  * *Monetary* dihitung dari total akumulasi nilai belanja:
    $$M = \sum \text{Order.total\_amount}$$
  Output segmentasi berhasil memetakan pelanggan ke dalam kelompok yang valid, dan form pembuatan voucher admin berhasil menerbitkan kode diskon khusus segmen tersebut tanpa anomali data.

---

### 3.6.4 Kesimpulan Hasil Pengujian Output

Berdasarkan seluruh skenario pengujian output (**OUT-01** sampai dengan **OUT-09**), disimpulkan bahwa:
1. **Seluruh output sistem berstatus VALID dan SESUAI** dengan rancangan Diagram Konteks, DFD Level 0, serta Activity Diagram yang telah dimodelkan sebelumnya.
2. **Kalkulasi numerik finansial dan kuantitas produksi dapur bebas dari galat pembulatan**, serta memiliki mekanisme isolasi status pembayaran yang ketat.
3. **Penyajian visual pada antarmuka SPA (Vue 3 / Inertia.js)** mampu menampilkan data secara dinamis dan reaktif, sehingga memudahkan pelanggan dalam memantau pantangan makanan serta mempermudah admin dalam mengambil keputusan operasional dan pemasaran CRM.
