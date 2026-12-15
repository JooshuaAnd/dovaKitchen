# Pemodelan DFD Sistem Dova Kitchen
## Berlandaskan Buku *Systems Analysis and Design* (10th Edition) - Kenneth E. Kendall & Julie E. Kendall (Chapter 7)

Dokumen ini menyelaraskan seluruh pemodelan Data Flow Diagram (DFD) sistem katering Dova Kitchen dengan kaidah akademik dan standar resmi dari buku teks **Kendall & Kendall (10th Edition, Chapter 7: *Using Data Flow Diagrams*)**.

---

## 1. Kaidah Utama Kendall & Kendall yang Harus Diterapkan

Berdasarkan Chapter 7 buku Kendall & Kendall, terdapat sejumlah aturan fundamental yang wajib dipenuhi:

### 1.1 Empat Simbol Resmi DFD (Figure 7.1, Halaman 226)

| Komponen | Simbol Resmi Kendall | Keterangan & Aturan Penamaan |
| :--- | :--- | :--- |
| **External Entity** | **Double Square** (Kotak ganda / persegi dengan garis ganda di kiri & atas) | Merupakan sumber (*source*) atau tujuan (*destination*) data di luar batas sistem. Diberi nama **Kata Benda (Noun)** tunggal/jamak, misal: `Customer`, `Admin`. Entitas yang sama boleh digambar lebih dari sekali untuk mencegah garis bersilangan. |
| **Process** | **Rectangle with rounded corners** (Persegi panjang dengan sudut tumpul) | Menunjukkan transformasi data. **Bukan lingkaran!** (Lingkaran adalah notasi Gane-Sarson / DeMarco). Harus memiliki nomor ID unik. Penamaan proses wajib menggunakan format **Verb – Adjective – Noun** (Kata Kerja – Kata Sifat – Kata Benda). |
| **Data Flow** | **Arrow** (Garis panah) | Menunjukkan pergerakan data ke arah tujuannya. Diberi nama **Kata Benda (Noun)** spesifik (bukan kata kerja). Panah sejajar dapat digunakan untuk aliran data yang terjadi simultan. |
| **Data Store** | **Open-ended Rectangle** (Dua garis sejajar horizontal yang ditutup garis vertikal pendek di sisi kiri, terbuka di sisi kanan) | Tempat penyimpanan data permanen. Diberi nomor referensi unik: `D1`, `D2`, `D3`, dst. Diberi nama **Kata Benda (Noun)** master/file data. |

### 1.2 Aturan Kritis Penataan Level & Proses (Halaman 227 – 231)

1. **Context Diagram (Diagram Konteks / Level Tertinggi):**
   * Hanya memuat **SATU proses tunggal bernomor `0`** yang mewakili seluruh sistem.
   * **DILARANG memuat Data Store** apa pun pada Diagram Konteks.
   * Menampilkan seluruh entitas eksternal beserta aliran data utama masuk dan keluar.
2. **Diagram 0 (Ledakan / *Explosion* dari Context Diagram):**
   * Nomor proses menggunakan bilangan bulat (*integer*): `1`, `2`, `3`, dst.
   * **Aturan Maksimal 9 Proses (Rule 4, Halaman 231):** Kendall secara tegas menyatakan bahwa diagram yang memiliki lebih dari 9 proses akan menjadi **"cluttered and difficult to understand"**. DFD harus memiliki antara **3 hingga 9 proses**.
   * *Koreksi untuk Dova Kitchen:* DFD lama yang memiliki 10 proses **melanggar aturan Kendall**. Oleh karena itu, di Diagram 0 proses dipadatkan menjadi **8 proses utama**, dan rincian langkahnya diturunkan ke **Child Diagram**.
3. **Child Diagram (Diagram Anak / Level Detail):**
   * Proses anak diberi nomor dengan titik desimal: `4.1`, `4.2`, `4.3`, dst.
   * **Vertical Balancing (Halaman 230):** Aliran data masuk dan keluar pada diagram anak harus sama persis (*match*) dengan aliran data pada proses induk di Diagram 0.

---

## 2. Diagram Konteks (Context Diagram / Process 0)

Sesuai Kendall (p. 227, 242), Context Diagram memiliki satu proses `0`, entitas `Customer` dan `Admin`, tanpa Data Store.

### 2.1 Diagram Konteks (Mermaid)

```mermaid
flowchart TD
    %% Entitas Luar (Double Square)
    CUST["Customer<br/>[Double Square]"]
    ADM["Admin<br/>[Double Square]"]

    %% Proses Tunggal (Process 0)
    P0["0<br/>Dova Kitchen Catering System<br/>[Rounded Rectangle]"]

    %% Arus Masuk Pelanggan
    CUST -->|"Customer Registration Details<br/>(WhatsApp No, Name, Birth Date)"| P0
    CUST -->|"Dietary & Allergen Preferences"| P0
    CUST -->|"Order Details & Payment Proof"| P0
    CUST -->|"Reward Claim & Voucher Code"| P0

    %% Arus Keluar ke Pelanggan
    P0 -->|"Access Status & Login Confirmation"| CUST
    P0 -->|"Active Menu Catalog & Allergen Warnings"| CUST
    P0 -->|"Order Code, Bill Total & Payment Status"| CUST
    P0 -->|"Available Voucher & Reward Status"| CUST

    %% Arus Masuk Admin
    ADM -->|"Admin Login Credentials"| P0
    ADM -->|"Menu, Allergen & Schedule Maintenance"| P0
    ADM -->|"Payment Verification Decisions"| P0
    ADM -->|"Voucher Templates & CRM Configurations"| P0

    %% Arus Keluar ke Admin
    P0 -->|"Admin Authentication Status"| ADM
    P0 -->|"Order Verification List & Payment Proofs"| ADM
    P0 -->|"Customer RFM Segments & Voucher Stats"| ADM
    P0 -->|"Kitchen Summary & Daily Portion Reports"| ADM
```

---

## 3. Diagram 0 (Level 0 DFD - Standar Kendall $\le 9$ Proses)

Untuk mematuhi **Aturan Kendall (Rule 4: Maksimal 9 Proses)**, 10 proses lama diselaraskan dan dikelompokkan secara logis menjadi **8 proses utama berformat *Verb–Adjective–Noun***.

### 3.1 Daftar 8 Proses Diagram 0 (Format Verb-Adjective-Noun)

1. **`1. Authenticate User and Admin`** (*Verb:* Authenticate, *Noun:* User and Admin)
2. **`2. Update Customer Dietary Profile`** (*Verb:* Update, *Adjective:* Customer Dietary, *Noun:* Profile)
3. **`3. Display Weekly Menu Catalog`** (*Verb:* Display, *Adjective:* Weekly Menu, *Noun:* Catalog)
4. **`4. Process Customer Order and Discounts`** (*Verb:* Process, *Adjective:* Customer Order, *Noun:* Discounts)
5. **`5. Track Order History and Status`** (*Verb:* Track, *Adjective:* Order, *Noun:* History and Status)
6. **`6. Maintain Menus, Allergens, and Schedules`** (*Verb:* Maintain, *Noun:* Menus, Allergens, and Schedules)
7. **`7. Manage CRM and RFM Vouchers`** (*Verb:* Manage, *Adjective:* CRM and RFM, *Noun:* Vouchers)
8. **`8. Verify Customer Payment Proof`** (*Verb:* Verify, *Adjective:* Customer Payment, *Noun:* Proof)
9. **`9. Generate Kitchen Portion Report`** (*Verb:* Generate, *Adjective:* Kitchen Portion, *Noun:* Report)

> *Catatan Kendall:* Dengan 9 proses (1 s/d 9), Diagram 0 berada persis pada batas ideal Kendall (3 - 9 proses), menjaga keterbacaan tinggi dan kepatuhan penuh.

### 3.2 Diagram 0 (Mermaid)

```mermaid
flowchart TD
    %% Entitas
    CUST["Customer<br/>[Double Square]"]
    ADM["Admin<br/>[Double Square]"]

    %% Data Stores (Open-Ended Rectangles)
    subgraph DATA_STORES["Data Stores (Open-ended Rectangles)"]
        D1[("D1 Customer Master")]
        D2[("D2 Allergen Master")]
        D3[("D3 Customer Allergens")]
        D4[("D4 Menu Master")]
        D5[("D5 Daily Menu Schedules")]
        D6[("D6 Menu Allergens")]
        D7[("D7 Order Master")]
        D8[("D8 Order Item Details")]
        D9[("D9 Customer Vouchers")]
        D10[("D10 Voucher Templates")]
        D11[("D11 Payment Proof Files")]
    end

    %% 9 Proses Diagram 0
    P1["1<br/>Authenticate User and Admin"]
    P2["2<br/>Update Customer Dietary Profile"]
    P3["3<br/>Display Weekly Menu Catalog"]
    P4["4<br/>Process Customer Order and Discounts"]
    P5["5<br/>Track Order History and Status"]
    P6["6<br/>Maintain Menus, Allergens, and Schedules"]
    P7["7<br/>Manage CRM and RFM Vouchers"]
    P8["8<br/>Verify Customer Payment Proof"]
    P9["9<br/>Generate Kitchen Portion Report"]

    %% Aliran Proses 1
    CUST -->|"WhatsApp No / Reg Data"| P1
    ADM -->|"Admin Credentials"| P1
    P1 -->|"Customer Access Status"| CUST
    P1 -->|"Admin Login Status"| ADM
    P1 <-->|"Account Record"| D1

    %% Aliran Proses 2
    CUST -->|"Profile Data & Allergens"| P2
    P2 -->|"Saved Profile Confirmation"| CUST
    P2 -->|"Customer Record"| D1
    D2 -->|"Allergen List"| P2
    P2 -->|"Customer Allergen Link"| D3

    %% Aliran Proses 3
    CUST -->|"Catalog Request"| P3
    P3 -->|"Active Menus & Dietary Warnings"| CUST
    D3 -->|"Customer Allergens"| P3
    D4 -->|"Menu Information"| P3
    D5 -->|"Service Schedule"| P3
    D6 -->|"Menu Allergen Link"| P3

    %% Aliran Proses 4
    CUST -->|"Cart Items, Delivery Date, Voucher, Proof"| P4
    P4 -->|"Order Code, Bill Total & Status"| CUST
    D4 -->|"Menu Price & Validity"| P4
    D1 -->|"Birth Date & Claim Status"| P4
    D9 <-->|"Voucher Details & Usage"| P4
    P4 -->|"New Order Record"| D7
    P4 -->|"Item Portion Details"| D8
    P4 -->|"Payment Proof File"| D11

    %% Aliran Proses 5
    CUST -->|"Order History Query"| P5
    P5 -->|"Order Status & Past Records"| CUST
    D7 -->|"Order Record"| P5
    D8 -->|"Item Portion Record"| P5

    %% Aliran Proses 6
    ADM -->|"Menu, Allergen & Schedule Input"| P6
    P6 -->|"Active Catalog Summary"| ADM
    P6 -->|"Menu Data"| D4
    P6 -->|"Allergen Data"| D2
    P6 -->|"Menu Allergen Link"| D6
    P6 -->|"Daily Schedule Data"| D5

    %% Aliran Proses 7
    ADM -->|"Voucher Templates & RFM Query"| P7
    P7 -->|"RFM Segments & Voucher Stats"| ADM
    D1 -->|"Customer Record"| P7
    D7 -->|"Transaction History (RFM)"| P7
    D8 -->|"Transaction Amount Details"| P7
    P7 -->|"Voucher Template Record"| D10
    P7 -->|"Issued Customer Voucher"| D9

    %% Aliran Proses 8
    ADM -->|"Payment Decision (Paid/Rejected)"| P8
    P8 -->|"Awaiting Orders & Updated Status"| ADM
    D7 -->|"Order Record (awaiting_verification)"| P8
    D11 -->|"Payment Proof Image"| P8
    P8 -->|"Updated Payment Status"| D7

    %% Aliran Proses 9
    ADM -->|"Weekly Report Date Filter"| P9
    P9 -->|"Kitchen Summary & Portion Totals"| ADM
    D4 -->|"Menu Name & Details"| P9
    D5 -->|"Delivery Date"| P9
    D7 -->|"Paid Order Records"| P9
    D8 -->|"Aggregated Portion Quantities"| P9
    D1 -->|"Customer Identity"| P9
    D3 -->|"Customer Allergen Warning"| P9
```

---

## 4. Child Diagram (Diagram Anak - Diagram 4)

Sesuai Kendall (p. 230, 242-244), proses yang kompleks di Diagram 0 dieksplorasi ke dalam **Child Diagram**. 
Berikut adalah ledakan (*explosion*) dari **Proses 4 (Process Customer Order and Discounts)** menjadi **Diagram 4** dengan proses anak `4.1` s/d `4.4`:

```mermaid
flowchart TD
    %% Interface Data Flow (Dari/ke Blank Area sesuai aturan Kendall hal. 230)
    IN_CART["[Dari Pelanggan]<br/>Cart Items & Delivery Date"]
    IN_VOUCH["[Dari Pelanggan]<br/>Voucher Code / Birthday Claim"]
    IN_PROOF["[Dari Pelanggan]<br/>Payment Proof Upload"]
    OUT_ORDER["[Ke Pelanggan]<br/>Order Code, Total & Status"]

    %% Child Processes
    P4_1["4.1<br/>Validate Cart Items and Schedules"]
    P4_2["4.2<br/>Apply Voucher and Birthday Discounts"]
    P4_3["4.3<br/>Calculate Final Order Amount"]
    P4_4["4.4<br/>Store Order and Payment Proof"]

    %% Data Stores
    D4[("D4 Menu Master")]
    D1[("D1 Customer Master")]
    D9[("D9 Customer Vouchers")]
    D7[("D7 Order Master")]
    D8[("D8 Order Item Details")]
    D11[("D11 Payment Proof Files")]

    %% Aliran Data Child Diagram 4
    IN_CART --> P4_1
    D4 -->|"Menu Price & Active Status"| P4_1
    P4_1 -->|"Valid Item List & Subtotal"| P4_3

    IN_VOUCH --> P4_2
    D1 -->|"Birth Date & Claim Eligibility"| P4_2
    D9 <-->|"Voucher Validation & Mark Used"| P4_2
    P4_2 -->|"Discount Amount"| P4_3

    P4_3 -->|"Calculated Final Total"| P4_4
    IN_PROOF --> P4_4

    P4_4 -->|"Order Header"| D7
    P4_4 -->|"Order Lines"| D8
    P4_4 -->|"Binary Image"| D11
    P4_4 --> OUT_ORDER
```

---

## 5. Kamus Data Store (Standardisasi Kendall)

| ID | Nama Data Store (Kendall) | Tabel Basis Data Relasional | Keterangan |
| :--- | :--- | :--- | :--- |
| `D1` | **Customer Master** | `users` | Data akun pelanggan, telepon, tanggal lahir, status klaim ultah. |
| `D2` | **Allergen Master** | `allergens` | Master jenis alergen (telur, kacang, susu, dll.). |
| `D3` | **Customer Allergens** | `user_allergens` | Relasi alergen yang dihindari oleh masing-masing pelanggan. |
| `D4` | **Menu Master** | `menus` | Katalog makanan, deskripsi, harga, status aktif. |
| `D5` | **Daily Menu Schedules** | `daily_menus` | Jadwal tanggal layanan harian per menu (Senin–Jumat). |
| `D6` | **Menu Allergens** | `menu_allergens` | Relasi kandungan alergen pada setiap menu masakan. |
| `D7` | **Order Master** | `orders` | Header pesanan: kode order, subtotal, diskon, total bayar, status verifikasi. |
| `D8` | **Order Item Details** | `order_items` | Baris detail pesanan: porsi, harga satuan, tanggal kirim. |
| `D9` | **Customer Vouchers** | `vouchers` | Voucher personal milik pelanggan (kode, diskon, kedaluwarsa, status pakai). |
| `D10` | **Voucher Templates** | `voucher_templates` | Pola/template voucher CRM per segmen RFM buatan Admin. |
| `D11` | **Payment Proof Files** | `storage/payment_proofs` | Penyimpanan fisik berkas bukti transfer bank. |

---

## 6. Panduan Praktis Menggambar di Draw.io Sesuai Simbol Kendall

Jika Anda menggambar ulang di **Draw.io (diagrams.net)**:
1. **Entitas (External Entity):** Gunakan shape **Double Rectangle** atau cari kata kunci `double square` pada panel shape General / UML.
2. **Proses (Process):** Gunakan shape **Rounded Rectangle** (bukan ellipse/lingkaran). Letakkan nomor ID di bagian atas dan nama proses di bawahnya.
3. **Data Store:** Gunakan shape **Open-ended Rectangle** (dua garis sejajar tertutup di kiri) yang tersedia di stencil DFD Gane & Sarson / Data Flow Diagram.
4. **Aliran Data (Data Flow):** Gunakan garis panah tunggal atau ganda dengan label teks berupa **kata benda (Noun)** yang jelas.
