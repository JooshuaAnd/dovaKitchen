# Activity Diagram Website Dova Kitchen

Activity diagram berikut menggambarkan satu alur utuh website Dova Kitchen, mulai dari pengunjung membuka website, pelanggan melakukan pemesanan sampai pembayaran, dan admin mengelola sistem serta memverifikasi pesanan.

```mermaid
flowchart TD
    A([Mulai]) --> B[Pengunjung membuka website]
    B --> C[Sistem menampilkan landing page dan informasi menu]
    C --> D{Aktivitas pengguna}

    D -- Pelanggan memesan --> E[Pelanggan membuka akses pemesanan]
    E --> F[Pelanggan memasukkan nomor WhatsApp]
    F --> G{Nomor WhatsApp sudah terdaftar?}
    G -- Tidak --> H[Pelanggan mengisi nama dan tanggal lahir]
    H --> I{Data registrasi valid?}
    I -- Tidak --> H
    I -- Ya --> J[Sistem membuat akun dan login pelanggan]
    G -- Ya --> K[Sistem login pelanggan]
    J --> L[Pelanggan mengisi atau menyimpan preferensi dietary]
    L --> M[Pelanggan melihat katalog menu sesuai jadwal mingguan]
    K --> M
    M --> N{Aktivitas pelanggan}

    N -- Melihat atau memperbarui dietary --> O[Pelanggan mengatur alergi atau pantangan]
    O --> P[Sistem memvalidasi dan menyimpan preferensi]
    P --> M

    N -- Klaim reward ulang tahun --> Q[Sistem memeriksa tanggal lahir dan status reward]
    Q --> R{Reward dapat diklaim?}
    R -- Tidak --> M
    R -- Ya --> S[Sistem menyimpan klaim reward pada sesi pelanggan]
    S --> M

    N -- Membuat pesanan --> T[Pelanggan memilih menu dan jumlah porsi]
    T --> U{Menu memiliki konflik dietary?}
    U -- Ya --> V[Sistem menampilkan peringatan alergi atau pantangan]
    V --> W{Pelanggan tetap melanjutkan?}
    W -- Tidak --> M
    W -- Ya --> X[Checkout]
    U -- Tidak --> X
    X --> Y[Sistem memvalidasi keranjang dan menghitung subtotal]
    Y --> Z[Sistem membuat pesanan berstatus menunggu pembayaran]
    Z --> AA[Sistem menampilkan detail pesanan dan instruksi pembayaran]
    AA --> AB{Pelanggan menggunakan voucher?}
    AB -- Ya --> AC[Pelanggan memasukkan atau memilih kode voucher]
    AC --> AD{Voucher valid dan memenuhi minimal pembelian?}
    AD -- Tidak --> AE[Sistem menampilkan pesan voucher tidak valid]
    AE --> AB
    AD -- Ya --> AF[Sistem menghitung potongan dan memperbarui total pesanan]
    AF --> AG[Pelanggan melakukan pembayaran]
    AB -- Tidak --> AG
    AG --> AH[Pelanggan mengunggah bukti pembayaran]
    AH --> AI{Bukti pembayaran valid?}
    AI -- Tidak --> AJ[Sistem menampilkan pesan validasi]
    AJ --> AH
    AI -- Ya --> AK[Sistem menyimpan bukti dan mengubah status menjadi menunggu verifikasi]
    AK --> AL[Admin memeriksa pesanan dan bukti pembayaran]
    AL --> AM{Bukti pembayaran disetujui?}
    AM -- Ya --> AN[Sistem mengubah status pesanan menjadi sudah dibayar]
    AM -- Tidak --> AO[Sistem mengubah status pesanan menjadi ditolak]
    AN --> AP[Pelanggan melihat status pesanan di riwayat]
    AO --> AP
    AP --> AQ([Selesai])

    N -- Melihat riwayat atau mengelola akun --> AS[Sistem menampilkan riwayat atau profil pelanggan]
    AS --> AT[Pelanggan melihat atau menyimpan perubahan akun]
    AT --> N

    D -- Admin mengelola sistem --> AU[Admin membuka halaman login]
    AU --> AV[Admin memasukkan email dan password]
    AV --> AW{Data login valid?}
    AW -- Tidak --> AX[Sistem menampilkan pesan kesalahan]
    AX --> AV
    AW -- Ya --> AY[Sistem menampilkan halaman manajemen admin]
    AY --> AZ{Aktivitas admin}

    AZ -- Kelola menu dan bahan alergi --> BA[Admin menambah, mengubah, atau menghapus menu serta bahan alergi]
    BA --> BB[Sistem memvalidasi dan menyimpan perubahan menu]
    BB --> AZ

    AZ -- Kelola menu mingguan --> BC[Admin memilih tanggal layanan dan menu]
    BC --> BD[Sistem memvalidasi dan menyimpan jadwal menu]
    BD --> AZ

    AZ -- Kelola pengguna dan analisis RFM --> BE[Sistem menampilkan pelanggan, preferensi, riwayat pesanan, dan hasil segmentasi RFM]
    BE --> BF{Admin menerbitkan voucher CRM?}
    BF -- Ya --> BG[Admin memilih atau membuat template voucher]
    BG --> BH{Segmen RFM pelanggan sesuai?}
    BH -- Tidak --> BI[Sistem menolak penerbitan voucher]
    BI --> AZ
    BH -- Ya --> BJ[Sistem menerbitkan voucher personal]
    BJ --> AZ
    BF -- Tidak --> AZ

    AZ -- Verifikasi pesanan --> AL

    AZ -- Melihat laporan dapur --> BK[Sistem mengambil pesanan yang sudah dibayar]
    BK --> BL[Sistem mengelompokkan menu dan jumlah porsi berdasarkan tanggal layanan]
    BL --> BM[Admin melihat atau mencetak laporan dapur]
    BM --> AZ

    AZ -- Menghubungi pelanggan --> BO[Admin membuka chat WhatsApp melalui wa.me]
    BO --> BP[Admin mengirim pesan secara manual]
    BP --> AZ

    AZ -- Keluar --> BN([Selesai])
```

Catatan: diagram ini sengaja dibuat sebagai satu diagram dengan percabangan aktivitas pengguna, pelanggan, dan admin. WhatsApp digunakan secara manual melalui tombol chat `wa.me`.
