# Activity Diagram Website Dova Kitchen

Dokumen ini berisi activity diagram untuk alur utama website Dova Kitchen. Diagram menggunakan sintaks Mermaid.

## Cakupan Use Case Website

Dokumen ini mencakup fitur website berikut:

| Aktor | Use Case |
|---|---|
| Pengunjung | Melihat Halaman Utama |
| Admin | Login Admin, Manajemen Menu, Manajemen Bahan Alergi, Manajemen Mingguan, Laporan Pemesanan, Verifikasi Pemesanan, Manajemen Pengguna dan Voucher, Analisis RFM dan Segmentasi, Rekomendasi CRM, Laporan Pesanan Dapur |
| Pelanggan | Registrasi Akun, Mengisi Preferensi Dietary, Melihat Kategori Menu, Membuat Pesanan, Melakukan Payment, Menggunakan Voucher, Klaim Reward Ulang Tahun, Melihat Riwayat Pembelian, Kelola Akun |

## 1. Login Admin

```mermaid
flowchart TD
    A([Mulai]) --> B[Admin membuka halaman login]
    B --> C[Admin memasukkan email dan password]
    C --> D{Data login valid?}
    D -- Tidak --> E[Sistem menampilkan pesan kesalahan]
    E --> C
    D -- Ya --> F[Sistem membuat sesi login admin]
    F --> G[Sistem menampilkan halaman manajemen admin]
    G --> H([Selesai])
```

## 2. Registrasi Akun dan Preferensi Dietary Pelanggan

```mermaid
flowchart TD
    A([Mulai]) --> B[Pelanggan membuka halaman registrasi]
    B --> C[Pelanggan mengisi data akun]
    C --> D{Data sudah terdaftar?}
    D -- Ya --> E[Sistem menampilkan pesan bahwa akun sudah terdaftar]
    E --> B
    D -- Tidak --> F[Sistem memvalidasi data pelanggan]
    F --> G{Data valid?}
    G -- Tidak --> H[Sistem menampilkan pesan validasi]
    H --> C
    G -- Ya --> I[Sistem membuat akun pelanggan]
    I --> J[Pelanggan mengisi alergi atau pantangan makanan]
    J --> K[Pelanggan menyimpan preferensi dietary]
    K --> L[Sistem menyimpan preferensi pelanggan]
    L --> M[Sistem menampilkan katalog menu]
    M --> N([Selesai])
```

## 3. Melihat Menu dan Membuat Pesanan

```mermaid
flowchart TD
    A([Mulai]) --> B[Pelanggan membuka katalog menu]
    B --> C[Sistem menampilkan menu berdasarkan hari layanan]
    C --> D[Pelanggan melihat detail menu dan peringatan dietary]
    D --> E[Pelanggan memilih menu dan jumlah porsi]
    E --> F{Menu melewati batas waktu pemesanan?}
    F -- Ya --> G[Sistem menolak menu untuk dipesan]
    G --> C
    F -- Tidak --> H{Menu mengandung alergi pelanggan?}
    H -- Ya --> I[Sistem menampilkan peringatan alergi]
    I --> J{Pelanggan tetap melanjutkan?}
    J -- Tidak --> C
    J -- Ya --> K[Pelanggan melakukan checkout]
    H -- Tidak --> K
    K --> L[Sistem menghitung total pesanan]
    L --> M[Sistem membuat pesanan dengan status menunggu pembayaran]
    M --> N[Sistem menampilkan detail dan instruksi pembayaran]
    N --> O([Selesai])
```

## 4. Melakukan Payment

```mermaid
flowchart TD
    A([Mulai]) --> B[Pelanggan membuka detail pesanan]
    B --> C[Pelanggan melakukan pembayaran sesuai instruksi]
    C --> D[Pelanggan mengunggah bukti pembayaran]
    D --> E{File bukti pembayaran valid?}
    E -- Tidak --> F[Sistem menampilkan pesan validasi]
    F --> D
    E -- Ya --> G[Sistem menyimpan bukti pembayaran]
    G --> H[Sistem mengubah status menjadi menunggu verifikasi]
    H --> I[Sistem menampilkan pesan bahwa bukti pembayaran berhasil dikirim]
    I --> J([Selesai])
```

## 5. Verifikasi Pemesanan oleh Admin

```mermaid
flowchart TD
    A([Mulai]) --> B[Admin membuka daftar pesanan]
    B --> C[Admin memilih pesanan yang menunggu verifikasi]
    C --> D[Admin melihat detail pesanan dan bukti pembayaran]
    D --> E{Bukti pembayaran valid?}
    E -- Ya --> F[Admin menyetujui pesanan]
    F --> G[Sistem mengubah status pesanan menjadi sudah dibayar]
    E -- Tidak --> H[Admin menolak pesanan]
    H --> I[Sistem mengubah status pesanan menjadi ditolak]
    G --> J([Selesai])
    I --> J
```

## 6. Manajemen Menu oleh Admin

```mermaid
flowchart TD
    A([Mulai]) --> B[Admin membuka halaman manajemen menu]
    B --> C[Sistem menampilkan daftar menu]
    C --> D{Tindakan admin}
    D -- Tambah --> E[Admin mengisi data menu]
    D -- Ubah --> F[Admin mengubah data menu]
    D -- Hapus --> G[Admin memilih menu yang akan dihapus]
    E --> H[Sistem memvalidasi data menu]
    F --> H
    H --> I{Data valid?}
    I -- Tidak --> J[Sistem menampilkan pesan validasi]
    J --> D
    I -- Ya --> K[Sistem menyimpan perubahan menu]
    G --> L[Admin mengonfirmasi penghapusan]
    L --> M{Penghapusan dikonfirmasi?}
    M -- Tidak --> C
    M -- Ya --> N[Sistem menghapus menu]
    K --> O[Sistem memperbarui daftar menu]
    N --> O
    O --> P([Selesai])
```

## 7. Manajemen Menu Mingguan

```mermaid
flowchart TD
    A([Mulai]) --> B[Admin membuka manajemen mingguan]
    B --> C[Sistem menampilkan jadwal menu mingguan]
    C --> D[Admin memilih hari atau tanggal layanan]
    D --> E[Admin memilih menu yang tersedia]
    E --> F[Admin menyimpan jadwal]
    F --> G[Sistem memvalidasi menu dan tanggal]
    G --> H{Data valid?}
    H -- Tidak --> I[Sistem menampilkan pesan kesalahan]
    I --> D
    H -- Ya --> J[Sistem menyimpan jadwal menu]
    J --> K[Sistem memperbarui katalog pelanggan]
    K --> L([Selesai])
```

## 8. Laporan Pemesanan

```mermaid
flowchart TD
    A([Mulai]) --> B[Admin membuka laporan pemesanan]
    B --> C[Sistem mengambil data pesanan]
    C --> D[Sistem menampilkan daftar atau rekap pesanan]
    D --> E[Admin melihat detail pelanggan, menu, jumlah, total, dan status]
    E --> F{Admin ingin melihat data lain?}
    F -- Ya --> G[Admin mengubah filter atau memilih pesanan lain]
    G --> D
    F -- Tidak --> H([Selesai])
```

## 9. Manajemen Pengguna dan Voucher

```mermaid
flowchart TD
    A([Mulai]) --> B[Admin membuka manajemen pengguna dan voucher]
    B --> C[Sistem menampilkan daftar pengguna, template, dan voucher]
    C --> D{Tindakan admin}
    D -- Kelola pengguna --> E[Admin memilih pengguna]
    E --> F[Sistem menampilkan detail pengguna, dietary, pesanan, dan voucher]
    F --> G{Admin ingin menghapus pengguna?}
    G -- Tidak --> Z([Selesai])
    G -- Ya --> H[Admin mengonfirmasi penghapusan]
    H --> I{Penghapusan dikonfirmasi?}
    I -- Tidak --> Z
    I -- Ya --> J[Sistem menghapus data pengguna]
    J --> K[Sistem memperbarui daftar pengguna]
    K --> Z
    D -- Kelola voucher --> L{Tindakan voucher}
    L -- Membuat template --> M[Admin mengisi data voucher]
    M --> N[Sistem memvalidasi data voucher]
    N --> O{Data valid?}
    O -- Tidak --> P[Sistem menampilkan pesan kesalahan]
    P --> M
    O -- Ya --> Q[Sistem menyimpan template voucher]
    Q --> Z
    L -- Menerbitkan voucher --> R[Admin memilih pelanggan dan template]
    R --> S[Sistem menerbitkan voucher untuk pelanggan]
    S --> Z
    L -- Menghapus voucher --> T[Admin memilih voucher atau template]
    T --> U[Sistem menghapus data yang dipilih]
    U --> Z
```

## 10. Melihat Riwayat Pembelian

```mermaid
flowchart TD
    A([Mulai]) --> B[Pelanggan membuka halaman riwayat pembelian]
    B --> C[Sistem mengambil data pesanan pelanggan]
    C --> D[Sistem menampilkan daftar riwayat pembelian]
    D --> E[Pelanggan memilih salah satu pesanan]
    E --> F[Sistem menampilkan detail pesanan dan status pembayaran]
    F --> G([Selesai])
```

## 11. Kelola Akun Pelanggan

```mermaid
flowchart TD
    A([Mulai]) --> B[Pelanggan membuka halaman akun]
    B --> C[Sistem menampilkan data profil pelanggan]
    C --> D[Pelanggan mengubah data akun]
    D --> E[Pelanggan menyimpan perubahan]
    E --> F[Sistem memvalidasi data]
    F --> G{Data valid?}
    G -- Tidak --> H[Sistem menampilkan pesan validasi]
    H --> D
    G -- Ya --> I[Sistem memperbarui data akun]
    I --> J[Sistem menampilkan pesan berhasil]
    J --> K([Selesai])
```

## 12. Melihat Halaman Utama

```mermaid
flowchart TD
    A([Mulai]) --> B[Pengunjung membuka halaman utama website]
    B --> C[Sistem mengambil informasi dan menu yang tersedia]
    C --> D[Sistem menampilkan informasi Dova Kitchen dan menu]
    D --> E{Pengunjung ingin melakukan pemesanan?}
    E -- Tidak --> F([Selesai])
    E -- Ya --> G[Sistem mengarahkan pengunjung ke halaman akses pelanggan]
    G --> F
```

## 13. Memperbarui Preferensi Dietary

```mermaid
flowchart TD
    A([Mulai]) --> B[Pelanggan membuka pengaturan preferensi dietary]
    B --> C[Sistem menampilkan data alergi atau pantangan yang tersimpan]
    C --> D[Pelanggan memilih atau menghapus alergi]
    D --> E[Pelanggan menyimpan perubahan]
    E --> F[Sistem memvalidasi pilihan alergi]
    F --> G{Data valid?}
    G -- Tidak --> H[Sistem menampilkan pesan kesalahan]
    H --> D
    G -- Ya --> I[Sistem memperbarui preferensi dietary]
    I --> J[Sistem memperbarui peringatan pada katalog menu]
    J --> K([Selesai])
```

## 14. Klaim Reward Ulang Tahun

```mermaid
flowchart TD
    A([Mulai]) --> B[Pelanggan membuka katalog menu]
    B --> C[Sistem memeriksa tanggal lahir pelanggan]
    C --> D{Hari ulang tahun pelanggan?}
    D -- Tidak --> E[Sistem tidak menampilkan reward ulang tahun]
    E --> F([Selesai])
    D -- Ya --> G{Reward tahun ini sudah digunakan?}
    G -- Ya --> H[Sistem menampilkan informasi reward sudah digunakan]
    H --> F
    G -- Tidak --> I[Sistem menampilkan reward ulang tahun]
    I --> J[Pelanggan mengklaim reward]
    J --> K[Sistem menyimpan klaim reward pada sesi pelanggan]
    K --> L[Sistem menampilkan reward pada proses checkout]
    L --> F
```

## 15. Menggunakan Voucher

```mermaid
flowchart TD
    A([Mulai]) --> B[Pelanggan membuka detail pesanan]
    B --> C[Sistem menampilkan voucher pelanggan yang masih berlaku]
    C --> D[Pelanggan memilih atau memasukkan kode voucher]
    D --> E[Sistem memeriksa kepemilikan, masa berlaku, dan minimal pembelian]
    E --> F{Voucher valid?}
    F -- Tidak --> G[Sistem menampilkan pesan voucher tidak valid]
    G --> H([Selesai])
    F -- Ya --> I[Sistem menghitung nilai potongan]
    I --> J[Sistem memperbarui total pesanan]
    J --> K[Sistem menandai voucher sebagai digunakan]
    K --> L[Sistem menampilkan total pembayaran terbaru]
    L --> H
```

## 16. Analisis RFM dan Segmentasi Pelanggan

```mermaid
flowchart TD
    A([Mulai]) --> B[Admin membuka halaman manajemen pengguna]
    B --> C[Sistem mengambil data pelanggan dan pesanan yang sudah dibayar]
    C --> D[Sistem menghitung Recency, Frequency, dan Monetary]
    D --> E[Sistem memberikan skor RFM kepada pelanggan]
    E --> F[Sistem menentukan kode dan segmen RFM]
    F --> G[Sistem menghitung total transaksi dan nilai belanja]
    G --> H[Sistem menampilkan hasil analisis pada detail pelanggan]
    H --> I([Selesai])
```

## 17. Rekomendasi CRM

```mermaid
flowchart TD
    A([Mulai]) --> B[Sistem menerima hasil segmentasi RFM pelanggan]
    B --> C[Sistem menentukan karakteristik dan kebutuhan segmen]
    C --> D[Sistem membuat rekomendasi tindakan CRM]
    D --> E[Sistem menentukan preset voucher yang sesuai]
    E --> F[Admin melihat rekomendasi CRM pada detail pelanggan]
    F --> G{Admin ingin menerbitkan voucher?}
    G -- Tidak --> H([Selesai])
    G -- Ya --> I[Admin memilih template voucher yang sesuai]
    I --> J[Sistem memeriksa kecocokan segmen pelanggan]
    J --> K{Segmen sesuai?}
    K -- Tidak --> L[Sistem menolak penerbitan voucher]
    L --> H
    K -- Ya --> M[Sistem menerbitkan voucher personal untuk pelanggan]
    M --> H
```

## 18. Laporan Pesanan Dapur

```mermaid
flowchart TD
    A([Mulai]) --> B[Admin membuka laporan pesanan dapur]
    B --> C[Sistem mengambil pesanan dengan status sudah dibayar]
    C --> D[Sistem mengelompokkan pesanan berdasarkan tanggal layanan]
    D --> E[Sistem menampilkan menu, jumlah porsi, dan data pelanggan]
    E --> F[Admin memilih hari atau menu untuk melihat detail]
    F --> G[Sistem menampilkan rincian pesanan dapur]
    G --> H{Admin ingin mencetak laporan?}
    H -- Ya --> I[Sistem menyiapkan laporan untuk dicetak]
    H -- Tidak --> J([Selesai])
    I --> J
```

## 19. Manajemen Bahan Alergi

```mermaid
flowchart TD
    A([Mulai]) --> B[Admin membuka form tambah atau edit menu]
    B --> C[Sistem menampilkan daftar bahan alergi]
    C --> D{Bahan alergi sudah tersedia?}
    D -- Ya --> E[Admin memilih bahan alergi pada menu]
    D -- Tidak --> F[Admin menambahkan bahan alergi baru]
    F --> G[Sistem memvalidasi nama bahan]
    G --> H{Data valid?}
    H -- Tidak --> I[Sistem menampilkan pesan kesalahan]
    I --> F
    H -- Ya --> J[Sistem menyimpan bahan alergi]
    J --> E
    E --> K[Admin menyimpan data menu]
    K --> L[Sistem menyimpan hubungan menu dan bahan alergi]
    L --> M([Selesai])
```

## Catatan

Pada implementasi website saat ini, aktivitas **Melihat Kategori Menu** menampilkan katalog menu berdasarkan jadwal mingguan. Jika diperlukan, nama use case tersebut dapat ditulis sebagai **Melihat Menu Mingguan**.

Dokumen ini hanya mencakup website. WhatsApp Bot dan API eksternal tidak dimasukkan sebagai activity diagram website.
