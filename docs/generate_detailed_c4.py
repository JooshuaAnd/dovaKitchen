import os

# 1. GENERATE UPDATED COMPREHENSIVE C4 CONTAINER SVG
svg_container_detailed = """<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1450 1080" width="1450" height="1080" style="background-color:#ffffff; font-family:'Segoe UI', Helvetica, Arial, sans-serif;">
  <defs>
    <filter id="shadow-cont" x="-5%" y="-5%" width="110%" height="115%">
      <feDropShadow dx="0" dy="4" stdDeviation="4" flood-opacity="0.15"/>
    </filter>
    <marker id="arrow" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
      <path d="M 0 1 L 10 5 L 0 9 z" fill="#555555"/>
    </marker>
  </defs>

  <!-- Title & Legend -->
  <text x="50" y="45" font-size="24" font-weight="bold" fill="#1e293b">[C4 Level 2] Comprehensive Container Diagram - Sistem Dova Kitchen</text>
  <text x="50" y="72" font-size="14" fill="#64748b">Dekomposisi lengkap kontainer: Client SPA, Web Server / Proxy, Backend Core, Queue Worker, Database, &amp; File Storage.</text>

  <!-- Legend -->
  <g transform="translate(920, 25)">
    <rect x="0" y="0" width="16" height="16" rx="3" fill="#08427b"/>
    <text x="22" y="13" font-size="11" fill="#334155">Person</text>
    <rect x="75" y="0" width="16" height="16" rx="3" fill="#438dd5"/>
    <text x="97" y="13" font-size="11" fill="#334155">Container</text>
    <rect x="165" y="0" width="16" height="16" rx="3" fill="#255b96"/>
    <text x="187" y="13" font-size="11" fill="#334155">Data / Storage</text>
    <rect x="280" y="0" width="16" height="16" rx="3" fill="#999999"/>
    <text x="302" y="13" font-size="11" fill="#334155">External</text>
  </g>

  <!-- ACTORS (TOP) -->
  <!-- Pelanggan -->
  <g transform="translate(260, 95)" filter="url(#shadow-cont)">
    <rect width="220" height="95" rx="8" fill="#08427b" stroke="#062f56" stroke-width="2"/>
    <text x="110" y="28" font-size="15" font-weight="bold" fill="#ffffff" text-anchor="middle">Pelanggan</text>
    <text x="110" y="44" font-size="11" fill="#93c5fd" text-anchor="middle">[Person]</text>
    <text x="110" y="65" font-size="10" fill="#e2e8f0" text-anchor="middle">
      <tspan x="110" dy="0">Konsumen yang memesan menu diet,</tspan>
      <tspan x="110" dy="13">isi alergi, bayar, &amp; upload bukti.</tspan>
    </text>
  </g>

  <!-- Admin Katering -->
  <g transform="translate(740, 95)" filter="url(#shadow-cont)">
    <rect width="220" height="95" rx="8" fill="#08427b" stroke="#062f56" stroke-width="2"/>
    <text x="110" y="28" font-size="15" font-weight="bold" fill="#ffffff" text-anchor="middle">Admin Katering</text>
    <text x="110" y="44" font-size="11" fill="#93c5fd" text-anchor="middle">[Person]</text>
    <text x="110" y="65" font-size="10" fill="#e2e8f0" text-anchor="middle">
      <tspan x="110" dy="0">Pengelola menu harian, verifikasi</tspan>
      <tspan x="110" dy="13">bukti bayar, porsi dapur, &amp; CRM RFM.</tspan>
    </text>
  </g>

  <!-- EXTERNAL SYSTEMS (RIGHT) -->
  <!-- WhatsApp -->
  <g transform="translate(1220, 240)" filter="url(#shadow-cont)">
    <rect width="180" height="110" rx="8" fill="#999999" stroke="#777777" stroke-width="2"/>
    <text x="90" y="30" font-size="14" font-weight="bold" fill="#ffffff" text-anchor="middle">WhatsApp (wa.me)</text>
    <text x="90" y="46" font-size="10.5" fill="#f1f5f9" text-anchor="middle">[External System]</text>
    <text x="90" y="70" font-size="9.5" fill="#f8fafc" text-anchor="middle">
      <tspan x="90" dy="0">Chat langsung konfirmasi</tspan>
      <tspan x="90" dy="13">pesanan &amp; konsultasi CS.</tspan>
    </text>
  </g>

  <!-- External Bank / Transfer -->
  <g transform="translate(1220, 390)" filter="url(#shadow-cont)">
    <rect width="180" height="110" rx="8" fill="#999999" stroke="#777777" stroke-width="2"/>
    <text x="90" y="30" font-size="14" font-weight="bold" fill="#ffffff" text-anchor="middle">Bank / e-Wallet</text>
    <text x="90" y="46" font-size="10.5" fill="#f1f5f9" text-anchor="middle">[External Service]</text>
    <text x="90" y="70" font-size="9.5" fill="#f8fafc" text-anchor="middle">
      <tspan x="90" dy="0">Transfer manual tagihan</tspan>
      <tspan x="90" dy="13">sebelum bukti diunggah.</tspan>
    </text>
  </g>

  <!-- SYSTEM BOUNDARY -->
  <g transform="translate(50, 220)">
    <rect width="1130" height="830" rx="14" fill="#f8fafc" stroke="#64748b" stroke-width="2" stroke-dasharray="8,8"/>
    <text x="25" y="32" font-size="16" font-weight="bold" fill="#0f172a">Sistem Dova Kitchen</text>
    <text x="25" y="52" font-size="12" fill="#64748b">[System Boundary: Monolith SPA Architecture]</text>
  </g>

  <!-- CONTAINER 1: SPA -->
  <g transform="translate(420, 260)" filter="url(#shadow-cont)">
    <rect width="380" height="130" rx="10" fill="#438dd5" stroke="#2563eb" stroke-width="2"/>
    <text x="190" y="28" font-size="15" font-weight="bold" fill="#ffffff" text-anchor="middle">Single-Page Application (SPA)</text>
    <text x="190" y="45" font-size="11" fill="#dbeafe" text-anchor="middle">[Container: Vue 3, Inertia.js Client, Tailwind CSS]</text>
    <text x="190" y="68" font-size="10" fill="#f8fafc" text-anchor="middle">
      <tspan x="190" dy="0">Antarmuka pengguna reaktif pada browser:</tspan>
      <tspan x="190" dy="13">• Customer: Filter alergen realtime, keranjang, upload struk.</tspan>
      <tspan x="190" dy="13">• Admin: Kalender menu mingguan, verifikasi bayar, grafik RFM.</tspan>
    </text>
  </g>

  <!-- CONTAINER 2: WEB SERVER / REVERSE PROXY -->
  <g transform="translate(420, 435)" filter="url(#shadow-cont)">
    <rect width="380" height="110" rx="10" fill="#438dd5" stroke="#2563eb" stroke-width="2"/>
    <text x="190" y="28" font-size="15" font-weight="bold" fill="#ffffff" text-anchor="middle">Web Server &amp; Reverse Proxy</text>
    <text x="190" y="45" font-size="11" fill="#dbeafe" text-anchor="middle">[Container: Nginx / Apache]</text>
    <text x="190" y="68" font-size="10" fill="#f8fafc" text-anchor="middle">
      <tspan x="190" dy="0">Menangani terminasi HTTPS/SSL, routing request, static caching,</tspan>
      <tspan x="190" dy="13">melayani asset bundle Vite (JS/CSS), &amp; meneruskan PHP ke FPM.</tspan>
    </text>
  </g>

  <!-- CONTAINER 3: BACKEND CORE -->
  <g transform="translate(420, 585)" filter="url(#shadow-cont)">
    <rect width="380" height="195" rx="10" fill="#438dd5" stroke="#2563eb" stroke-width="2"/>
    <text x="190" y="28" font-size="15" font-weight="bold" fill="#ffffff" text-anchor="middle">Core Backend Application Server</text>
    <text x="190" y="45" font-size="11" fill="#dbeafe" text-anchor="middle">[Container: Laravel 12 / PHP 8.2+ PHP-FPM]</text>
    <text x="190" y="68" font-size="9.5" fill="#f8fafc" text-anchor="middle">
      <tspan x="190" dy="0">Mengeksekusi logika bisnis inti sistem:</tspan>
      <tspan x="190" dy="14">• Auth &amp; Session: Login WA nomor telepon &amp; Admin middleware.</tspan>
      <tspan x="190" dy="14">• Dietary &amp; Allergen Matcher: Validasi konflik bahan menu.</tspan>
      <tspan x="190" dy="14">• Order &amp; Checkout Engine: Hitung total, diskon voucher, upload.</tspan>
      <tspan x="190" dy="14">• CRM RFM Service: Perhitungan skor R, F, M &amp; auto-segmentation.</tspan>
      <tspan x="190" dy="14">• Kitchen Aggregator: Akumulasi porsi masak per tanggal layanan.</tspan>
    </text>
  </g>

  <!-- CONTAINER 4: QUEUE WORKER & SCHEDULER -->
  <g transform="translate(860, 585)" filter="url(#shadow-cont)">
    <rect width="280" height="160" rx="10" fill="#438dd5" stroke="#2563eb" stroke-width="2"/>
    <text x="140" y="28" font-size="14.5" font-weight="bold" fill="#ffffff" text-anchor="middle">Queue Worker &amp; Scheduler</text>
    <text x="140" y="45" font-size="11" fill="#dbeafe" text-anchor="middle">[Container: Laravel Artisan / Cron]</text>
    <text x="140" y="68" font-size="9.5" fill="#f8fafc" text-anchor="middle">
      <tspan x="140" dy="0">Menjalankan tugas latar belakang</tspan>
      <tspan x="140" dy="14">(asynchronous background tasks):</tspan>
      <tspan x="140" dy="14">• Kalkulasi ulang batch skor RFM</tspan>
      <tspan x="140" dy="14">• Validasi batas aktif masa voucher</tspan>
      <tspan x="140" dy="14">• Pembersihan log/sesi kadaluarsa</tspan>
    </text>
  </g>

  <!-- CONTAINER 5: DATABASE (MYSQL) -->
  <g transform="translate(100, 830)" filter="url(#shadow-cont)">
    <path d="M 0 20 C 0 5 300 5 300 20 L 300 150 C 300 165 0 165 0 150 Z" fill="#255b96" stroke="#1e40af" stroke-width="2"/>
    <ellipse cx="150" cy="20" rx="150" ry="15" fill="#3b82f6" stroke="#1e40af" stroke-width="2"/>
    <text x="150" y="52" font-size="15" font-weight="bold" fill="#ffffff" text-anchor="middle">Relational Database (RDBMS)</text>
    <text x="150" y="70" font-size="11" fill="#bfdbfe" text-anchor="middle">[Container: MySQL 8.0+]</text>
    <text x="150" y="93" font-size="9.5" fill="#f1f5f9" text-anchor="middle">
      <tspan x="150" dy="0">Menyimpan data terstruktur relasional:</tspan>
      <tspan x="150" dy="13">• D1 Users &amp; D2/D3 Allergens / User_Allergens</tspan>
      <tspan x="150" dy="13">• D4 Menus &amp; D5/D6 Daily_Menus / Menu_Allergens</tspan>
      <tspan x="150" dy="13">• D7 Orders &amp; D8 Order_Items</tspan>
      <tspan x="150" dy="13">• D9 Vouchers &amp; D10 Voucher_Templates</tspan>
    </text>
  </g>

  <!-- CONTAINER 6: FILE STORAGE -->
  <g transform="translate(500, 840)" filter="url(#shadow-cont)">
    <path d="M 0 15 L 80 15 L 100 0 L 300 0 L 300 150 L 0 150 Z" fill="#255b96" stroke="#1e40af" stroke-width="2"/>
    <text x="150" y="42" font-size="15" font-weight="bold" fill="#ffffff" text-anchor="middle">File System Storage</text>
    <text x="150" y="60" font-size="11" fill="#bfdbfe" text-anchor="middle">[Container: Local Public Disk / Storage]</text>
    <text x="150" y="85" font-size="9.5" fill="#f1f5f9" text-anchor="middle">
      <tspan x="150" dy="0">Menyimpan berkas biner fisik (D11 File Storage):</tspan>
      <tspan x="150" dy="14">• storage/app/public/payment_proofs/ (Struk transfer)</tspan>
      <tspan x="150" dy="14">• storage/app/public/menus/ (Foto hidangan masakan)</tspan>
    </text>
  </g>

  <!-- CONNECTIONS & LABELS -->
  <!-- Pelanggan to SPA -->
  <path d="M 370 190 L 510 260" fill="none" stroke="#555555" stroke-width="2" marker-end="url(#arrow)"/>
  <rect x="360" y="215" width="130" height="26" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="425" y="232" font-size="9" font-weight="bold" fill="#334155" text-anchor="middle">Akses &amp; Pesan [HTTPS]</text>

  <!-- Admin to SPA -->
  <path d="M 850 190 L 710 260" fill="none" stroke="#555555" stroke-width="2" marker-end="url(#arrow)"/>
  <rect x="730" y="215" width="140" height="26" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="800" y="232" font-size="9" font-weight="bold" fill="#334155" text-anchor="middle">Kelola &amp; Review [HTTPS]</text>

  <!-- SPA to Web Server -->
  <path d="M 610 390 L 610 435" fill="none" stroke="#555555" stroke-width="2" marker-end="url(#arrow)"/>
  <rect x="520" y="400" width="180" height="24" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="610" y="416" font-size="8.5" font-weight="bold" fill="#334155" text-anchor="middle">HTTPS Requests / Port 443</text>

  <!-- Web Server to Backend Core -->
  <path d="M 610 545 L 610 585" fill="none" stroke="#555555" stroke-width="2" marker-end="url(#arrow)"/>
  <rect x="500" y="552" width="220" height="24" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="610" y="568" font-size="8.5" font-weight="bold" fill="#334155" text-anchor="middle">FastCGI / PHP-FPM (Inertia JSON)</text>

  <!-- Web Server to Storage (Static Asset Serving) -->
  <path d="M 800 490 L 820 490 L 820 860 L 800 860" fill="none" stroke="#64748b" stroke-width="1.8" marker-end="url(#arrow)"/>
  <rect x="805" y="675" width="105" height="24" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="857" y="691" font-size="8" fill="#475569" text-anchor="middle">Serve static media</text>

  <!-- Backend Core to Database -->
  <path d="M 420 680 L 250 680 L 250 830" fill="none" stroke="#555555" stroke-width="2" marker-end="url(#arrow)"/>
  <rect x="260" y="740" width="130" height="26" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="325" y="756" font-size="8.5" font-weight="bold" fill="#334155" text-anchor="middle">SQL Queries / Port 3306</text>

  <!-- Backend Core to File Storage -->
  <path d="M 610 780 L 610 840" fill="none" stroke="#555555" stroke-width="2" marker-end="url(#arrow)"/>
  <rect x="550" y="795" width="120" height="26" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="610" y="811" font-size="8.5" font-weight="bold" fill="#334155" text-anchor="middle">Tulis Struk [Local I/O]</text>

  <!-- Backend Core to Queue Worker -->
  <path d="M 800 660 L 860 660" fill="none" stroke="#555555" stroke-width="2" marker-end="url(#arrow)"/>
  <rect x="805" y="635" width="85" height="24" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="847" y="650" font-size="8" font-weight="bold" fill="#334155" text-anchor="middle">Dispatch Jobs</text>

  <!-- Queue Worker to Database -->
  <path d="M 1000 745 L 1000 910 L 400 910" fill="none" stroke="#555555" stroke-width="2" marker-end="url(#arrow)"/>
  <rect x="880" y="880" width="115" height="24" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="937" y="896" font-size="8" font-weight="bold" fill="#334155" text-anchor="middle">Sync RFM / Status</text>

  <!-- External Connections -->
  <path d="M 480 140 L 1220 140 L 1220 240" fill="none" stroke="#888888" stroke-width="1.8" stroke-dasharray="5,5" marker-end="url(#arrow)"/>
  <rect x="1050" y="125" width="120" height="24" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="1110" y="141" font-size="8.5" fill="#475569" text-anchor="middle">Chat CS [wa.me]</text>

  <path d="M 370 190 L 370 445 L 1220 445" fill="none" stroke="#888888" stroke-width="1.8" stroke-dasharray="5,5" marker-end="url(#arrow)"/>
  <rect x="1050" y="430" width="140" height="24" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="1120" y="446" font-size="8.5" fill="#475569" text-anchor="middle">Transfer Biaya [Manual]</text>
</svg>"""

with open('docs/C4_Container_Dova_Kitchen.svg', 'w', encoding='utf-8') as f:
    f.write(svg_container_detailed)

print("Comprehensive Container SVG generated successfully!")
