import os

# ==========================================
# 1. GENERATE SVG C4 LEVEL 1 - SYSTEM CONTEXT
# ==========================================
svg_level1 = """<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 850" width="1200" height="850" style="background-color:#ffffff; font-family:'Segoe UI', Helvetica, Arial, sans-serif;">
  <defs>
    <!-- Background Grid Pattern -->
    <pattern id="grid" width="20" height="20" patternUnits="userSpaceOnUse">
      <path d="M 20 0 L 0 0 0 20" fill="none" stroke="#f1f5f9" stroke-width="1"/>
    </pattern>
    <filter id="shadow" x="-5%" y="-5%" width="110%" height="115%">
      <feDropShadow dx="0" dy="3" stdDeviation="3" flood-opacity="0.12"/>
    </filter>
    <marker id="arrow" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
      <path d="M 0 1 L 10 5 L 0 9 z" fill="#475569"/>
    </marker>
  </defs>

  <!-- Canvas Background with Grid -->
  <rect width="1200" height="850" fill="url(#grid)"/>

  <!-- Title & Legend -->
  <text x="50" y="45" font-size="22" font-weight="bold" fill="#0f172a">Diagram C4 Level 1: System Context - Sistem Katering Dova Kitchen</text>
  <text x="50" y="70" font-size="13" fill="#64748b">Menampilkan aktor pengguna, batasan sistem perangkat lunak utama Dova Kitchen, dan integrasi sistem luar.</text>

  <!-- Legend -->
  <g transform="translate(860, 25)">
    <circle cx="10" cy="10" r="8" fill="#ffffff" stroke="#334155" stroke-width="1.5"/>
    <text x="24" y="14" font-size="11" fill="#334155">Person (Aktor)</text>
    <rect x="110" y="2" width="16" height="16" rx="3" fill="#0288d1"/>
    <text x="132" y="14" font-size="11" fill="#334155">Software System</text>
    <rect x="235" y="2" width="16" height="16" rx="3" fill="#3f3d56"/>
    <text x="257" y="14" font-size="11" fill="#334155">External System</text>
  </g>

  <!-- ACTORS (TOP) -->
  <!-- 1. Pelanggan (Person) -->
  <g transform="translate(180, 110)" filter="url(#shadow)">
    <!-- Person Head -->
    <circle cx="130" cy="35" r="28" fill="#ffffff" stroke="#334155" stroke-width="2"/>
    <!-- Person Body -->
    <rect x="0" y="60" width="260" height="150" rx="14" fill="#ffffff" stroke="#334155" stroke-width="2"/>
    <text x="130" y="90" font-size="15" font-weight="bold" fill="#0f172a" text-anchor="middle">PELANGGAN</text>
    <text x="130" y="108" font-size="11" font-style="italic" fill="#64748b" text-anchor="middle">Konsumen Katering Diet Sehat</text>
    <text x="130" y="128" font-size="10.5" fill="#334155" text-anchor="middle">
      <tspan x="130" dy="0">Mendaftar nomor WhatsApp, mengisi</tspan>
      <tspan x="130" dy="14">preferensi pantangan alergi, memesan</tspan>
      <tspan x="130" dy="14">menu mingguan, klaim kado ultah, &amp;</tspan>
      <tspan x="130" dy="14">mengunggah bukti transfer pembayaran.</tspan>
    </text>
  </g>

  <!-- 2. Admin Katering (Person) -->
  <g transform="translate(760, 110)" filter="url(#shadow)">
    <!-- Person Head -->
    <circle cx="130" cy="35" r="28" fill="#ffffff" stroke="#334155" stroke-width="2"/>
    <!-- Person Body -->
    <rect x="0" y="60" width="260" height="150" rx="14" fill="#ffffff" stroke="#334155" stroke-width="2"/>
    <text x="130" y="90" font-size="15" font-weight="bold" fill="#0f172a" text-anchor="middle">ADMIN KATERING</text>
    <text x="130" y="108" font-size="11" font-style="italic" fill="#64748b" text-anchor="middle">Pengelola Operasional &amp; Dapur</text>
    <text x="130" y="128" font-size="10.5" fill="#334155" text-anchor="middle">
      <tspan x="130" dy="0">Mengelola master menu &amp; alergen,</tspan>
      <tspan x="130" dy="14">menjadwalkan rotasi menu mingguan,</tspan>
      <tspan x="130" dy="14">verifikasi bukti bayar, pantau porsi</tspan>
      <tspan x="130" dy="14">rekap dapur, &amp; atur voucher CRM RFM.</tspan>
    </text>
  </g>

  <!-- CENTER: SOFTWARE SYSTEM -->
  <g transform="translate(360, 360)" filter="url(#shadow)">
    <rect width="480" height="230" rx="12" fill="#0288d1" stroke="#0277bd" stroke-width="2"/>
    <!-- Window Bar Icon / C4 System Styling -->
    <rect x="0" y="0" width="480" height="32" rx="12" fill="#0277bd"/>
    <circle cx="20" cy="16" r="4.5" fill="#ffffff" opacity="0.8"/>
    <circle cx="34" cy="16" r="4.5" fill="#ffffff" opacity="0.8"/>
    <circle cx="48" cy="16" r="4.5" fill="#ffffff" opacity="0.8"/>
    <text x="240" y="21" font-size="11" font-weight="bold" fill="#ffffff" text-anchor="middle">Sistem Informasi Katering Dova Kitchen</text>

    <text x="240" y="68" font-size="18" font-weight="bold" fill="#ffffff" text-anchor="middle">Sistem Dova Kitchen</text>
    <text x="240" y="88" font-size="12" fill="#e1f5fe" text-anchor="middle">[Software System]</text>

    <text x="240" y="118" font-size="11.5" fill="#ffffff" text-anchor="middle">
      <tspan x="240" dy="0">Sistem terpadu pemesanan katering diet sehat berbasis web.</tspan>
      <tspan x="240" dy="18">Menyediakan katalog adaptif alergen realtime, pemrosesan</tspan>
      <tspan x="240" dy="18">pesanan &amp; upload bukti transfer, approval pembayaran manual,</tspan>
      <tspan x="240" dy="18">analisis segmentasi pelanggan RFM (Recency, Frequency, Monetary),</tspan>
      <tspan x="240" dy="18">serta rekapitulasi kebutuhan porsi masak harian dapur.</tspan>
    </text>
    <rect x="70" y="185" width="340" height="26" rx="5" fill="#01579b"/>
    <text x="240" y="202" font-size="11" fill="#b3e5fc" text-anchor="middle">Arsitektur: Laravel 12 + Inertia.js (Vue 3) + MySQL</text>
  </g>

  <!-- EXTERNAL SYSTEMS (BOTTOM) -->
  <!-- 1. WhatsApp -->
  <g transform="translate(200, 680)" filter="url(#shadow)">
    <rect width="340" height="120" rx="10" fill="#3f3d56" stroke="#2e2c40" stroke-width="2"/>
    <text x="170" y="32" font-size="15" font-weight="bold" fill="#ffffff" text-anchor="middle">WhatsApp Gateway (wa.me)</text>
    <text x="170" y="50" font-size="11" fill="#d1d5db" text-anchor="middle">[External System: Messaging Platform]</text>
    <text x="170" y="75" font-size="10.5" fill="#f3f4f6" text-anchor="middle">
      <tspan x="170" dy="0">Layanan pesan instan eksternal untuk komunikasi</tspan>
      <tspan x="170" dy="15">langsung pelanggan-admin, konsultasi menu diet,</tspan>
      <tspan x="170" dy="15">dan konfirmasi kendala transfer pembayaran.</tspan>
    </text>
  </g>

  <!-- 2. Bank / Payment -->
  <g transform="translate(660, 680)" filter="url(#shadow)">
    <rect width="340" height="120" rx="10" fill="#3f3d56" stroke="#2e2c40" stroke-width="2"/>
    <text x="170" y="32" font-size="15" font-weight="bold" fill="#ffffff" text-anchor="middle">Bank &amp; Saluran Pembayaran</text>
    <text x="170" y="50" font-size="11" fill="#d1d5db" text-anchor="middle">[External System: Financial Channel]</text>
    <text x="170" y="75" font-size="10.5" fill="#f3f4f6" text-anchor="middle">
      <tspan x="170" dy="0">Kanal perbankan &amp; e-wallet (BCA, Mandiri, QRIS)</tspan>
      <tspan x="170" dy="15">tempat pelanggan mentransfer biaya pesanan</tspan>
      <tspan x="170" dy="15">sebelum bukti transfer diunggah ke sistem.</tspan>
    </text>
  </g>

  <!-- ARROWS & LABELS -->
  <!-- Pelanggan to System -->
  <path d="M 310 320 L 440 360" fill="none" stroke="#475569" stroke-width="2" marker-end="url(#arrow)"/>
  <rect x="260" y="335" width="160" height="28" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="340" y="348" font-size="9" font-weight="bold" fill="#1e293b" text-anchor="middle">Pesan &amp; Upload Bukti</text>
  <text x="340" y="358" font-size="8.5" fill="#64748b" text-anchor="middle">[HTTPS]</text>

  <!-- Admin to System -->
  <path d="M 890 320 L 760 360" fill="none" stroke="#475569" stroke-width="2" marker-end="url(#arrow)"/>
  <rect x="780" y="335" width="160" height="28" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="860" y="348" font-size="9" font-weight="bold" fill="#1e293b" text-anchor="middle">Kelola &amp; Verifikasi Bayar</text>
  <text x="860" y="358" font-size="8.5" fill="#64748b" text-anchor="middle">[HTTPS]</text>

  <!-- Pelanggan to WhatsApp -->
  <path d="M 230 320 L 230 680" fill="none" stroke="#94a3b8" stroke-width="1.8" stroke-dasharray="5,5" marker-end="url(#arrow)"/>
  <rect x="150" y="475" width="125" height="26" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="212" y="491" font-size="8.5" fill="#475569" text-anchor="middle">Konsultasi [wa.me]</text>

  <!-- Admin to WhatsApp -->
  <path d="M 970 320 L 970 640 L 480 640 L 480 680" fill="none" stroke="#94a3b8" stroke-width="1.8" stroke-dasharray="5,5" marker-end="url(#arrow)"/>
  <rect x="680" y="626" width="140" height="26" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="750" y="642" font-size="8.5" fill="#475569" text-anchor="middle">Follow-up CS [wa.me]</text>

  <!-- Pelanggan to Bank -->
  <path d="M 440 280 L 1140 280 L 1140 740 L 1000 740" fill="none" stroke="#94a3b8" stroke-width="1.8" stroke-dasharray="5,5" marker-end="url(#arrow)"/>
  <rect x="1050" y="500" width="135" height="26" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="1117" y="516" font-size="8.5" fill="#475569" text-anchor="middle">Transfer Tagihan [Manual]</text>
</svg>"""

with open('docs/C4_System_Context_Dova_Kitchen.svg', 'w', encoding='utf-8') as f:
    f.write(svg_level1)


# ==========================================
# 2. GENERATE SVG C4 LEVEL 2 - CONTAINER (EXACT MATCH TO EXAMPLE!)
# ==========================================
svg_level2 = """<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1350 960" width="1350" height="960" style="background-color:#ffffff; font-family:'Segoe UI', Helvetica, Arial, sans-serif;">
  <defs>
    <!-- Background Grid Pattern -->
    <pattern id="grid2" width="20" height="20" patternUnits="userSpaceOnUse">
      <path d="M 20 0 L 0 0 0 20" fill="none" stroke="#f1f5f9" stroke-width="1"/>
    </pattern>
    <filter id="shadow2" x="-5%" y="-5%" width="110%" height="115%">
      <feDropShadow dx="0" dy="3" stdDeviation="3" flood-opacity="0.12"/>
    </filter>
    <marker id="arrow2" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
      <path d="M 0 1 L 10 5 L 0 9 z" fill="#475569"/>
    </marker>
  </defs>

  <!-- Canvas Background with Grid -->
  <rect width="1350" height="960" fill="url(#grid2)"/>

  <!-- Title & Legend -->
  <text x="50" y="40" font-size="22" font-weight="bold" fill="#0f172a">Diagram C4 Level 2: Container - Sistem Katering Dova Kitchen</text>
  <text x="50" y="65" font-size="13" fill="#64748b">Dekomposisi kontainer perangkat lunak: SPA (Vue 3/Inertia), Web App Backend Core (Laravel 12), Queue Worker, MySQL Database, dan File Storage.</text>

  <!-- ACTORS (TOP) -->
  <!-- 1. Pelanggan -->
  <g transform="translate(250, 95)" filter="url(#shadow2)">
    <circle cx="120" cy="30" r="25" fill="#ffffff" stroke="#334155" stroke-width="2"/>
    <rect x="0" y="52" width="240" height="120" rx="12" fill="#ffffff" stroke="#334155" stroke-width="2"/>
    <text x="120" y="78" font-size="14.5" font-weight="bold" fill="#0f172a" text-anchor="middle">PELANGGAN</text>
    <text x="120" y="98" font-size="10.5" fill="#334155" text-anchor="middle">
      <tspan x="120" dy="0">Konsumen katering diet sehat yang</tspan>
      <tspan x="120" dy="14">mengisi preferensi alergi, memesan</tspan>
      <tspan x="120" dy="14">katering, klaim kado ultah, serta</tspan>
      <tspan x="120" dy="14">mengunggah bukti transfer pembayaran.</tspan>
    </text>
  </g>

  <!-- 2. Admin Katering -->
  <g transform="translate(850, 95)" filter="url(#shadow2)">
    <circle cx="120" cy="30" r="25" fill="#ffffff" stroke="#334155" stroke-width="2"/>
    <rect x="0" y="52" width="240" height="120" rx="12" fill="#ffffff" stroke="#334155" stroke-width="2"/>
    <text x="120" y="78" font-size="14.5" font-weight="bold" fill="#0f172a" text-anchor="middle">ADMIN KATERING</text>
    <text x="120" y="98" font-size="10.5" fill="#334155" text-anchor="middle">
      <tspan x="120" dy="0">Pengelola operasional katering yang</tspan>
      <tspan x="120" dy="14">mengatur master menu, jadwal mingguan,</tspan>
      <tspan x="120" dy="14">verifikasi bukti bayar, rekap porsi</tspan>
      <tspan x="120" dy="14">dapur, &amp; atur strategi voucher CRM RFM.</tspan>
    </text>
  </g>

  <!-- SYSTEM BOUNDARY -->
  <g transform="translate(60, 245)">
    <rect width="1230" height="525" rx="14" fill="#ffffff" fill-opacity="0.6" stroke="#94a3b8" stroke-width="2" stroke-dasharray="8,8"/>
    <text x="25" y="30" font-size="15" font-weight="bold" fill="#1e293b">Sistem Katering Dova Kitchen</text>
    <text x="25" y="48" font-size="11" fill="#64748b">[System Boundary: Monolith Architecture]</text>
  </g>

  <!-- CONTAINER 1: SPA (VUE 3, INERTIA.JS) -->
  <g transform="translate(360, 280)" filter="url(#shadow2)">
    <rect width="620" height="125" rx="10" fill="#0288d1" stroke="#0277bd" stroke-width="2"/>
    <!-- Window Bar Tabs Icon -->
    <rect x="0" y="0" width="620" height="26" rx="10" fill="#0277bd"/>
    <circle cx="18" cy="13" r="4" fill="#ffffff" opacity="0.8"/>
    <circle cx="30" cy="13" r="4" fill="#ffffff" opacity="0.8"/>
    <circle cx="42" cy="13" r="4" fill="#ffffff" opacity="0.8"/>
    
    <text x="310" y="52" font-size="16" font-weight="bold" fill="#ffffff" text-anchor="middle">Single Page App (SPA)</text>
    <text x="310" y="70" font-size="11.5" fill="#e1f5fe" text-anchor="middle">[Container: Vue 3, Inertia.js]</text>
    <text x="310" y="93" font-size="11" fill="#ffffff" text-anchor="middle">
      <tspan x="310" dy="0">Antarmuka web interaktif berbasis browser. Merender halaman dinamis, penapisan alergen</tspan>
      <tspan x="310" dy="15">realtime di sisi klien, form pemesanan katering, unggah bukti bayar, dashboard verifikasi admin,</tspan>
      <tspan x="310" dy="15">rekap porsi dapur harian, dan visualisasi analitik segmen RFM.</tspan>
    </text>
  </g>

  <!-- CONTAINER 2: WEB APPLICATION (BACKEND CORE) -->
  <g transform="translate(360, 455)" filter="url(#shadow2)">
    <rect width="620" height="135" rx="10" fill="#0288d1" stroke="#0277bd" stroke-width="2"/>
    <text x="310" y="32" font-size="16" font-weight="bold" fill="#ffffff" text-anchor="middle">Web Application (Backend Core)</text>
    <text x="310" y="52" font-size="11.5" fill="#e1f5fe" text-anchor="middle">[Container: Laravel 12, PHP 8.2+]</text>
    <text x="310" y="76" font-size="11" fill="#ffffff" text-anchor="middle">
      <tspan x="310" dy="0">Routing, autentikasi nomor WhatsApp &amp; sesi admin, otorisasi RBAC (Role-Based Access Control),</tspan>
      <tspan x="310" dy="16">logika bisnis penapisan alergen, validasi data checkout &amp; kuota pesanan, kalkulasi engine CRM RFM</tspan>
      <tspan x="310" dy="16">(RfmService), agregasi rekapitulasi porsi dapur harian, dan penyedia data respons Inertia.</tspan>
    </text>
  </g>

  <!-- LOWER CONTAINERS ROW -->
  <!-- Container 3: Queue Worker -->
  <g transform="translate(140, 630)" filter="url(#shadow2)">
    <rect width="300" height="120" rx="8" fill="#0288d1" stroke="#0277bd" stroke-width="2"/>
    <text x="150" y="28" font-size="15" font-weight="bold" fill="#ffffff" text-anchor="middle">Queue Worker</text>
    <text x="150" y="46" font-size="11" fill="#e1f5fe" text-anchor="middle">[Container: Laravel Queue, Supervisor]</text>
    <text x="150" y="68" font-size="10.5" fill="#ffffff" text-anchor="middle">
      <tspan x="150" dy="0">Memproses job asinkron di background:</tspan>
      <tspan x="150" dy="14">Kalkulasi batch berkala skor RFM pelanggan,</tspan>
      <tspan x="150" dy="14">audit kadaluarsa voucher, pembersihan sesi,</tspan>
      <tspan x="150" dy="14">dan pemrosesan antrean batch asinkron.</tspan>
    </text>
  </g>

  <!-- Container 4: Database (MySQL) -->
  <g transform="translate(520, 630)" filter="url(#shadow2)">
    <rect width="300" height="120" rx="8" fill="#0288d1" stroke="#0277bd" stroke-width="2"/>
    <text x="150" y="28" font-size="15" font-weight="bold" fill="#ffffff" text-anchor="middle">Database</text>
    <text x="150" y="46" font-size="11" fill="#e1f5fe" text-anchor="middle">[Container: MySQL 8.0+]</text>
    <text x="150" y="68" font-size="10.5" fill="#ffffff" text-anchor="middle">
      <tspan x="150" dy="0">Menyimpan data akun pengguna, preferensi</tspan>
      <tspan x="150" dy="14">dietary alergen, master menu &amp; jadwal harian,</tspan>
      <tspan x="150" dy="14">transaksi pesanan, item pesanan, voucher CRM,</tspan>
      <tspan x="150" dy="14">serta data sesi login pengguna.</tspan>
    </text>
  </g>

  <!-- Container 5: File Storage -->
  <g transform="translate(900, 630)" filter="url(#shadow2)">
    <rect width="300" height="120" rx="8" fill="#0288d1" stroke="#0277bd" stroke-width="2"/>
    <text x="150" y="28" font-size="15" font-weight="bold" fill="#ffffff" text-anchor="middle">File Storage</text>
    <text x="150" y="46" font-size="11" fill="#e1f5fe" text-anchor="middle">[Container: Laravel Storage / Local Disk]</text>
    <text x="150" y="68" font-size="10.5" fill="#ffffff" text-anchor="middle">
      <tspan x="150" dy="0">Menyimpan dan mengelola berkas:</tspan>
      <tspan x="150" dy="14">Berkas gambar struk bukti transfer pembayaran</tspan>
      <tspan x="150" dy="14">pelanggan (payment_proofs/) dan foto resmi</tspan>
      <tspan x="150" dy="14">hidangan masakan katering (menus/).</tspan>
    </text>
  </g>

  <!-- EXTERNAL SYSTEMS (BOTTOM) -->
  <!-- 1. WhatsApp -->
  <g transform="translate(360, 810)" filter="url(#shadow2)">
    <rect width="280" height="110" rx="10" fill="#3f3d56" stroke="#2e2c40" stroke-width="2"/>
    <text x="140" y="32" font-size="14.5" font-weight="bold" fill="#ffffff" text-anchor="middle">WhatsApp Gateway (wa.me)</text>
    <text x="140" y="50" font-size="10.5" fill="#d1d5db" text-anchor="middle">[External System: Messaging Platform]</text>
    <text x="140" y="74" font-size="10" fill="#f3f4f6" text-anchor="middle">
      <tspan x="140" dy="0">Layanan pesan instan eksternal untuk</tspan>
      <tspan x="140" dy="14">komunikasi dua arah pelanggan &amp; admin.</tspan>
    </text>
  </g>

  <!-- 2. Bank / Payment -->
  <g transform="translate(700, 810)" filter="url(#shadow2)">
    <rect width="280" height="110" rx="10" fill="#3f3d56" stroke="#2e2c40" stroke-width="2"/>
    <text x="140" y="32" font-size="14.5" font-weight="bold" fill="#ffffff" text-anchor="middle">Bank &amp; Saluran Transfer</text>
    <text x="140" y="50" font-size="10.5" fill="#d1d5db" text-anchor="middle">[External System: Financial Channel]</text>
    <text x="140" y="74" font-size="10" fill="#f3f4f6" text-anchor="middle">
      <tspan x="140" dy="0">Kanal perbankan manual sebelum</tspan>
      <tspan x="140" dy="14">bukti transfer diunggah pelanggan.</tspan>
    </text>
  </g>

  <!-- CONNECTIONS & LABELS -->
  <!-- Pelanggan to SPA -->
  <path d="M 370 215 L 490 280" fill="none" stroke="#475569" stroke-width="2" marker-end="url(#arrow2)"/>
  <rect x="360" y="240" width="130" height="24" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="425" y="256" font-size="8.5" font-weight="bold" fill="#1e293b" text-anchor="middle">Portal Pelanggan [HTTPS]</text>

  <!-- Admin to SPA -->
  <path d="M 970 215 L 850 280" fill="none" stroke="#475569" stroke-width="2" marker-end="url(#arrow2)"/>
  <rect x="850" y="240" width="130" height="24" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="915" y="256" font-size="8.5" font-weight="bold" fill="#1e293b" text-anchor="middle">Konsol Admin [HTTPS]</text>

  <!-- SPA to Backend (Double Arrow: Request & Response) -->
  <!-- Down Arrow: Request -->
  <path d="M 520 405 L 520 455" fill="none" stroke="#475569" stroke-width="2" marker-end="url(#arrow2)"/>
  <rect x="425" y="418" width="90" height="22" rx="3" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="470" y="432" font-size="8" font-weight="bold" fill="#1e293b" text-anchor="middle">Request [Inertia/HTTPS]</text>

  <!-- Up Arrow: Response -->
  <path d="M 820 455 L 820 405" fill="none" stroke="#475569" stroke-width="2" marker-end="url(#arrow2)"/>
  <rect x="825" y="418" width="95" height="22" rx="3" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="872" y="432" font-size="8" font-weight="bold" fill="#1e293b" text-anchor="middle">Response [Inertia/HTTPS]</text>

  <!-- Backend to Queue Worker -->
  <path d="M 450 590 L 320 630" fill="none" stroke="#475569" stroke-width="2" marker-end="url(#arrow2)"/>
  <rect x="330" y="600" width="95" height="22" rx="3" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="377" y="614" font-size="8" font-weight="bold" fill="#1e293b" text-anchor="middle">Dispatch jobs [Queue]</text>

  <!-- Backend to Database (Double Arrow: Query SQL & Result Set) -->
  <path d="M 640 590 L 640 630" fill="none" stroke="#475569" stroke-width="2" marker-end="url(#arrow2)"/>
  <rect x="575" y="600" width="60" height="22" rx="3" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="605" y="614" font-size="8" font-weight="bold" fill="#1e293b" text-anchor="middle">Query SQL</text>

  <path d="M 700 630 L 700 590" fill="none" stroke="#475569" stroke-width="2" marker-end="url(#arrow2)"/>
  <rect x="705" y="600" width="85" height="22" rx="3" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="747" y="614" font-size="8" font-weight="bold" fill="#1e293b" text-anchor="middle">Result Set [Eloquent]</text>

  <!-- Backend to File Storage (Double Arrow: Simpan & File Stream) -->
  <path d="M 890 590 L 980 630" fill="none" stroke="#475569" stroke-width="2" marker-end="url(#arrow2)"/>
  <rect x="910" y="598" width="90" height="22" rx="3" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="955" y="612" font-size="8" font-weight="bold" fill="#1e293b" text-anchor="middle">Simpan [Storage API]</text>

  <path d="M 1040 630 L 950 590" fill="none" stroke="#475569" stroke-width="2" marker-end="url(#arrow2)"/>
  <rect x="1005" y="578" width="70" height="22" rx="3" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="1040" y="592" font-size="8" font-weight="bold" fill="#1e293b" text-anchor="middle">File Stream</text>

  <!-- External Connections -->
  <path d="M 290 750 L 290 855 L 360 855" fill="none" stroke="#94a3b8" stroke-width="1.8" stroke-dasharray="5,5" marker-end="url(#arrow2)"/>
  <rect x="250" y="800" width="80" height="22" rx="3" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="290" y="814" font-size="8" fill="#475569" text-anchor="middle">Sync wa.me</text>

  <path d="M 250 170 L 100 170 L 100 870 L 700 870" fill="none" stroke="#94a3b8" stroke-width="1.8" stroke-dasharray="5,5" marker-end="url(#arrow2)"/>
  <rect x="35" y="500" width="130" height="24" rx="3" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="100" y="515" font-size="8" fill="#475569" text-anchor="middle">Transfer Biaya Tagihan</text>
</svg>"""

with open('docs/C4_Container_Dova_Kitchen.svg', 'w', encoding='utf-8') as f:
    f.write(svg_level2)

print("Level 1 & Level 2 SVGs generated!")
