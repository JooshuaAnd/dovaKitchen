import os
import xml.etree.ElementTree as ET

# 1. GENERATE SVG SYSTEM CONTEXT
svg_context = """<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 700" width="1200" height="700" style="background-color:#ffffff; font-family:'Segoe UI', Helvetica, Arial, sans-serif;">
  <defs>
    <filter id="shadow" x="-5%" y="-5%" width="110%" height="115%">
      <feDropShadow dx="0" dy="4" stdDeviation="4" flood-opacity="0.15"/>
    </filter>
    <marker id="arrow" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
      <path d="M 0 1 L 10 5 L 0 9 z" fill="#555555"/>
    </marker>
  </defs>

  <!-- Title & Legend -->
  <text x="50" y="45" font-size="24" font-weight="bold" fill="#1e293b">[C4 Level 1] System Context Diagram - Sistem Dova Kitchen</text>
  <text x="50" y="72" font-size="14" fill="#64748b">Gambaran menyeluruh aktor pengguna, batasan sistem utama Dova Kitchen, dan sistem luar.</text>

  <!-- Legend Boxes -->
  <g transform="translate(780, 25)">
    <rect x="0" y="0" width="18" height="18" rx="3" fill="#08427b"/>
    <text x="24" y="14" font-size="12" fill="#334155">Person</text>
    <rect x="90" y="0" width="18" height="18" rx="3" fill="#1168bd"/>
    <text x="114" y="14" font-size="12" fill="#334155">Software System</text>
    <rect x="235" y="0" width="18" height="18" rx="3" fill="#999999"/>
    <text x="259" y="14" font-size="12" fill="#334155">External System</text>
  </g>

  <!-- CONNECTIONS -->
  <!-- Pelanggan to System -->
  <path d="M 260 270 L 440 270" fill="none" stroke="#555555" stroke-width="2" marker-end="url(#arrow)"/>
  <rect x="270" y="230" width="160" height="34" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="350" y="244" font-size="10" font-weight="bold" fill="#334155" text-anchor="middle">Pesan &amp; Upload Bukti Bayar</text>
  <text x="350" y="258" font-size="9" fill="#64748b" text-anchor="middle">[HTTPS]</text>

  <!-- Admin to System -->
  <path d="M 940 270 L 780 270" fill="none" stroke="#555555" stroke-width="2" marker-end="url(#arrow)"/>
  <rect x="790" y="230" width="140" height="34" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="860" y="244" font-size="10" font-weight="bold" fill="#334155" text-anchor="middle">Kelola Menu &amp; Verifikasi</text>
  <text x="860" y="258" font-size="9" fill="#64748b" text-anchor="middle">[HTTPS]</text>

  <!-- Pelanggan to WhatsApp -->
  <path d="M 160 380 L 160 560 L 460 560" fill="none" stroke="#888888" stroke-width="1.8" stroke-dasharray="5,5" marker-end="url(#arrow)"/>
  <rect x="200" y="542" width="160" height="32" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="280" y="556" font-size="10" font-weight="bold" fill="#334155" text-anchor="middle">Konsultasi Menu &amp; Kendala</text>
  <text x="280" y="568" font-size="9" fill="#64748b" text-anchor="middle">[Deep Link wa.me]</text>

  <!-- Admin to WhatsApp -->
  <path d="M 1040 380 L 1040 560 L 760 560" fill="none" stroke="#888888" stroke-width="1.8" stroke-dasharray="5,5" marker-end="url(#arrow)"/>
  <rect x="830" y="542" width="160" height="32" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="910" y="556" font-size="10" font-weight="bold" fill="#334155" text-anchor="middle">Follow-up Pesanan / CS</text>
  <text x="910" y="568" font-size="9" fill="#64748b" text-anchor="middle">[Deep Link wa.me]</text>

  <!-- NODES -->
  <!-- 1. Pelanggan (Person) -->
  <g transform="translate(60, 160)" filter="url(#shadow)">
    <rect width="200" height="220" rx="10" fill="#08427b" stroke="#062f56" stroke-width="2"/>
    <circle cx="100" cy="40" r="18" fill="#ffffff" opacity="0.9"/>
    <path d="M 82 76 C 82 64 118 64 118 76 Z" fill="#ffffff" opacity="0.9"/>
    <text x="100" y="105" font-size="16" font-weight="bold" fill="#ffffff" text-anchor="middle">Pelanggan</text>
    <text x="100" y="123" font-size="12" fill="#93c5fd" text-anchor="middle">[Person]</text>
    <text x="100" y="145" font-size="11" fill="#e2e8f0" text-anchor="middle">
      <tspan x="100" dy="0">Pelanggan katering yang</tspan>
      <tspan x="100" dy="15">memesan makanan harian,</tspan>
      <tspan x="100" dy="15">mengatur pantangan alergi,</tspan>
      <tspan x="100" dy="15">klaim kado ultah, dan</tspan>
      <tspan x="100" dy="15">unggah bukti pembayaran.</tspan>
    </text>
  </g>

  <!-- 2. Admin Katering (Person) -->
  <g transform="translate(940, 160)" filter="url(#shadow)">
    <rect width="200" height="220" rx="10" fill="#08427b" stroke="#062f56" stroke-width="2"/>
    <circle cx="100" cy="40" r="18" fill="#ffffff" opacity="0.9"/>
    <path d="M 82 76 C 82 64 118 64 118 76 Z" fill="#ffffff" opacity="0.9"/>
    <text x="100" y="105" font-size="16" font-weight="bold" fill="#ffffff" text-anchor="middle">Admin Katering</text>
    <text x="100" y="123" font-size="12" fill="#93c5fd" text-anchor="middle">[Person]</text>
    <text x="100" y="145" font-size="11" fill="#e2e8f0" text-anchor="middle">
      <tspan x="100" dy="0">Pengelola operasional yang</tspan>
      <tspan x="100" dy="15">mengatur jadwal mingguan,</tspan>
      <tspan x="100" dy="15">verifikasi bukti bayar,</tspan>
      <tspan x="100" dy="15">rekap porsi dapur, serta</tspan>
      <tspan x="100" dy="15">kelola voucher CRM RFM.</tspan>
    </text>
  </g>

  <!-- 3. Sistem Dova Kitchen (Software System) -->
  <g transform="translate(440, 150)" filter="url(#shadow)">
    <rect width="340" height="240" rx="12" fill="#1168bd" stroke="#0b4884" stroke-width="2"/>
    <text x="170" y="45" font-size=\"18\" font-weight="bold" fill="#ffffff" text-anchor="middle">Sistem Dova Kitchen</text>
    <text x="170" y="68" font-size="13" fill="#93c5fd" text-anchor="middle">[Software System]</text>
    <text x="170" y=\"105\" font-size="12" fill="#f1f5f9" text-anchor="middle">
      <tspan x="170" dy="0">Platform web pemesanan katering diet sehat</tspan>
      <tspan x="170" dy="18">yang menangani penapisan alergen otomatis,</tspan>
      <tspan x="170" dy="18">pemrosesan pesanan, verifikasi transfer manual,</tspan>
      <tspan x="170" dy="18">analisis segmentasi pelanggan RFM,</tspan>
      <tspan x="170" dy="18">dan rekapitulasi kebutuhan porsi masak dapur.</tspan>
    </text>
    <rect x="30" y="190" width="280" height="30" rx="6" fill="#0d5294"/>
    <text x="170" y="210" font-size="11" fill="#bfdbfe" text-anchor="middle">Basis Kode: Laravel 12 + Inertia.js (Vue 3)</text>
  </g>

  <!-- 4. WhatsApp (External System) -->
  <g transform="translate(470, 490)" filter="url(#shadow)">
    <rect width="280" height="140" rx="10" fill="#999999" stroke="#777777" stroke-width="2"/>
    <text x="140" y="40" font-size="16" font-weight="bold" fill="#ffffff" text-anchor="middle">WhatsApp (wa.me)</text>
    <text x="140" y="60" font-size="12" fill="#e2e8f0" text-anchor="middle">[External System]</text>
    <text x="140" y="90" font-size="11" fill="#f8fafc" text-anchor="middle">
      <tspan x="140" dy="0">Layanan perpesanan instan eksternal</tspan>
      <tspan x="140" dy="16">untuk konsultasi langsung dan tindak</tspan>
      <tspan x="140" dy="16">lanjut pesanan pelanggan.</tspan>
    </text>
  </g>
</svg>"""

with open('docs/C4_System_Context_Dova_Kitchen.svg', 'w', encoding='utf-8') as f:
    f.write(svg_context)


# 2. GENERATE SVG CONTAINER DIAGRAM
svg_container = """<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1350 880" width="1350" height="880" style="background-color:#ffffff; font-family:'Segoe UI', Helvetica, Arial, sans-serif;">
  <defs>
    <filter id="shadow-cont" x="-5%" y="-5%" width="110%" height="115%">
      <feDropShadow dx="0" dy="4" stdDeviation="4" flood-opacity="0.15"/>
    </filter>
    <marker id="arrow-cont" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
      <path d="M 0 1 L 10 5 L 0 9 z" fill="#555555"/>
    </marker>
  </defs>

  <!-- Header & Legend -->
  <text x="50" y="45" font-size="24" font-weight="bold" fill="#1e293b">[C4 Level 2] Container Diagram - Sistem Dova Kitchen</text>
  <text x="50" y="72" font-size="14" fill="#64748b">Menampilkan pembagian container (SPA, Backend, Database, Storage), teknologi, dan protokol komunikasi.</text>

  <g transform="translate(860, 25)">
    <rect x="0" y="0" width="18" height="18" rx="3" fill="#08427b"/>
    <text x="24" y="14" font-size="12" fill="#334155">Person</text>
    <rect x="85" y="0" width="18" height="18" rx="3" fill="#438dd5"/>
    <text x="109" y="14" font-size="12" fill="#334155">Container</text>
    <rect x="185" y="0" width="18" height="18" rx="3" fill="#255b96"/>
    <text x="209" y="14" font-size="12" fill="#334155">Database/Storage</text>
    <rect x="330" y="0" width="18" height="18" rx="3" fill="#999999"/>
    <text x="354" y="14" font-size="12" fill="#334155">External</text>
  </g>

  <!-- BOUNDARY: Sistem Dova Kitchen -->
  <g transform="translate(60, 230)">
    <rect width="990" height="610" rx="14" fill="#f8fafc" stroke="#64748b" stroke-width="2" stroke-dasharray="8,8"/>
    <text x="25" y="32" font-size="16" font-weight="bold" fill="#0f172a">Sistem Dova Kitchen</text>
    <text x="25" y="52" font-size="12" fill="#64748b">[System Boundary: Monolith SPA Architecture]</text>
  </g>

  <!-- ACTORS (TOP) -->
  <!-- Pelanggan -->
  <g transform="translate(230, 90)" filter="url(#shadow-cont)">
    <rect width="210" height="110" rx="8" fill="#08427b" stroke="#062f56" stroke-width="2"/>
    <text x="105" y="32" font-size="16" font-weight="bold" fill="#ffffff" text-anchor="middle">Pelanggan</text>
    <text x="105" y="50" font-size="11" fill="#93c5fd" text-anchor="middle">[Person]</text>
    <text x="105" y="72" font-size="10.5" fill="#e2e8f0" text-anchor="middle">
      <tspan x="105" dy="0">Pengguna katering yang memesan</tspan>
      <tspan x="105" dy="14">menu, pantangan, &amp; upload bukti</tspan>
    </text>
  </g>

  <!-- Admin -->
  <g transform="translate(670, 90)" filter="url(#shadow-cont)">
    <rect width="210" height="110" rx="8" fill="#08427b" stroke="#062f56" stroke-width="2"/>
    <text x="105" y="32" font-size="16" font-weight="bold" fill="#ffffff" text-anchor="middle">Admin Katering</text>
    <text x="105" y="50" font-size="11" fill="#93c5fd" text-anchor="middle">[Person]</text>
    <text x="105" y="72" font-size="10.5" fill="#e2e8f0" text-anchor="middle">
      <tspan x="105" dy="0">Pengelola menu, verifikasi bukti,</tspan>
      <tspan x="105" dy="14">rekap porsi dapur, &amp; CRM RFM</tspan>
    </text>
  </g>

  <!-- EXTERNAL: WhatsApp -->
  <g transform="translate(1100, 310)" filter="url(#shadow-cont)">
    <rect width="200" height="140" rx="8" fill="#999999" stroke="#777777" stroke-width="2"/>
    <text x="100" y="35" font-size="15" font-weight="bold" fill="#ffffff" text-anchor="middle">WhatsApp (wa.me)</text>
    <text x="100" y="52" font-size="11" fill="#f1f5f9" text-anchor="middle">[External System]</text>
    <text x="100" y="78" font-size="10" fill="#f8fafc" text-anchor="middle">
      <tspan x="100" dy="0">Komunikasi manual admin</tspan>
      <tspan x="100" dy="14">dan pelanggan untuk</tspan>
      <tspan x="100" dy="14">konfirmasi &amp; konsultasi</tspan>
    </text>
  </g>

  <!-- CONTAINERS INSIDE BOUNDARY -->
  <!-- 1. SPA -->
  <g transform="translate(420, 310)" filter="url(#shadow-cont)">
    <rect width="280" height="150" rx="10" fill="#438dd5" stroke="#2563eb" stroke-width="2"/>
    <text x="140" y="32" font-size="15" font-weight="bold" fill="#ffffff" text-anchor="middle">Single-Page Application</text>
    <text x="140" y="50" font-size="10.5" fill="#dbeafe" text-anchor="middle">[Container: Vue 3, Inertia.js, Tailwind]</text>
    <text x="140" y="74" font-size="10" fill="#f8fafc" text-anchor="middle">
      <tspan x="140" dy="0">Menyediakan antarmuka responsif:</tspan>
      <tspan x="140" dy="14">katalog filter alergen, form pesanan,</tspan>
      <tspan x="140" dy="14">upload bukti bayar, dashboard verifikasi,</tspan>
      <tspan x="140" dy="14">dan visualisasi matriks RFM.</tspan>
    </text>
  </g>

  <!-- 2. BACKEND -->
  <g transform="translate(420, 520)" filter="url(#shadow-cont)">
    <rect width="280" height="160" rx="10" fill="#438dd5" stroke="#2563eb" stroke-width="2"/>
    <text x="140" y="32" font-size="15" font-weight="bold" fill="#ffffff" text-anchor="middle">Web Application Server</text>
    <text x="140" y="50" font-size="10.5" fill="#dbeafe" text-anchor="middle">[Container: Laravel 12 / PHP 8.2+]</text>
    <text x="140" y="74" font-size="10" fill="#f8fafc" text-anchor="middle">
      <tspan x="140" dy="0">Menjalankan seluruh logika bisnis:</tspan>
      <tspan x="140" dy="14">autentikasi nomor telepon &amp; admin,</tspan>
      <tspan x="140" dy="14">validasi dietary, alur approval order,</tspan>
      <tspan x="140" dy="14">engine analisis CRM RFM (RfmService),</tspan>
      <tspan x="140" dy="14">&amp; agregasi porsi masak harian dapur.</tspan>
    </text>
  </g>

  <!-- 3. DATABASE -->
  <g transform="translate(110, 530)" filter="url(#shadow-cont)">
    <!-- Cylinder representation -->
    <path d="M 0 20 C 0 5 210 5 210 20 L 210 130 C 210 145 0 145 0 130 Z" fill="#255b96" stroke="#1e40af" stroke-width="2"/>
    <ellipse cx="105" cy="20" rx="105" ry="15" fill="#3b82f6" stroke="#1e40af" stroke-width="2"/>
    <text x="105" y="52" font-size="15" font-weight="bold" fill="#ffffff" text-anchor="middle">Relational Database</text>
    <text x="105" y="70" font-size="10.5" fill="#bfdbfe" text-anchor="middle">[Container: MySQL 8.0+]</text>
    <text x="105" y="92" font-size="9.5" fill="#f1f5f9" text-anchor="middle">
      <tspan x="105" dy="0">Menyimpan data terstruktur:</tspan>
      <tspan x="105" dy="13">users, allergens, menus,</tspan>
      <tspan x="105" dy="13">daily_menus, orders, items,</tspan>
      <tspan x="105" dy="13">vouchers, &amp; templates.</tspan>
    </text>
  </g>

  <!-- 4. FILE STORAGE -->
  <g transform="translate(800, 530)" filter="url(#shadow-cont)">
    <!-- Storage Box with tab -->
    <path d="M 0 15 L 60 15 L 75 0 L 210 0 L 210 145 L 0 145 Z" fill="#255b96" stroke="#1e40af" stroke-width="2"/>
    <text x="105" y="42" font-size="15" font-weight="bold" fill="#ffffff" text-anchor="middle">File System Storage</text>
    <text x="105" y="60" font-size="10.5" fill="#bfdbfe" text-anchor="middle">[Container: Local Public Storage]</text>
    <text x="105" y="84" font-size="9.5" fill="#f1f5f9" text-anchor="middle">
      <tspan x="105" dy="0">Menyimpan berkas fisik:</tspan>
      <tspan x="105" dy="13">Gambar bukti transfer transfer</tspan>
      <tspan x="105" dy="13">(storage/payment_proofs)</tspan>
      <tspan x="105" dy="13">&amp; foto menu masakan.</tspan>
    </text>
  </g>

  <!-- ARROWS & LABELS -->
  <!-- Pelanggan to SPA -->
  <path d="M 335 200 L 480 310" fill="none" stroke="#555555" stroke-width="2" marker-end="url(#arrow-cont)"/>
  <rect x="330" y="240" width="110" height="28" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="385" y="254" font-size="9" font-weight="bold" fill="#334155" text-anchor="middle">Akses &amp; Pesan</text>
  <text x="385" y="264" font-size="8" fill="#64748b" text-anchor="middle">[HTTPS]</text>

  <!-- Admin to SPA -->
  <path d="M 775 200 L 640 310" fill="none" stroke="#555555" stroke-width="2" marker-end="url(#arrow-cont)"/>
  <rect x="680" y="240" width="120" height="28" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="740" y="254" font-size="9" font-weight="bold" fill="#334155" text-anchor="middle">Kelola &amp; Verifikasi</text>
  <text x="740" y="264" font-size="8" fill="#64748b" text-anchor="middle">[HTTPS]</text>

  <!-- SPA to Backend -->
  <path d="M 560 460 L 560 520" fill="none" stroke="#555555" stroke-width="2" marker-end="url(#arrow-cont)"/>
  <rect x="440" y="475" width="240" height="28" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="560" y="488" font-size="9" font-weight="bold" fill="#334155" text-anchor="middle">Inertia Protocol / Reaktif State Sync</text>
  <text x="560" y="498" font-size="8" fill="#64748b" text-anchor="middle">[JSON over HTTPS]</text>

  <!-- Backend to DB -->
  <path d="M 420 600 L 320 600" fill="none" stroke="#555555" stroke-width="2" marker-end="url(#arrow-cont)"/>
  <rect x="330" y="582" width="80" height="36" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="370" y="596" font-size="8.5" font-weight="bold" fill="#334155" text-anchor="middle">Read / Write</text>
  <text x="370" y="608" font-size="8" fill="#64748b" text-anchor="middle">[SQL / PDO]</text>

  <!-- Backend to Storage -->
  <path d="M 700 600 L 800 600" fill="none" stroke="#555555" stroke-width="2" marker-end="url(#arrow-cont)"/>
  <rect x="710" y="582" width="80" height="36" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="750" y="596" font-size="8.5" font-weight="bold" fill="#334155" text-anchor="middle">File Read/Write</text>
  <text x="750" y="608" font-size="8" fill="#64748b" text-anchor="middle">[Local I/O]</text>

  <!-- Pelanggan to WhatsApp -->
  <path d="M 440 145 L 1100 145 L 1100 310" fill="none" stroke="#888888" stroke-width="1.8" stroke-dasharray="5,5" marker-end="url(#arrow-cont)"/>
  <rect x="940" y="130" width="130" height="26" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="1005" y="146" font-size="9" fill="#475569" text-anchor="middle">Konsultasi / wa.me</text>

  <!-- Admin to WhatsApp -->
  <path d="M 880 145 L 1150 145 L 1150 310" fill="none" stroke="#888888" stroke-width="1.8" stroke-dasharray="5,5" marker-end="url(#arrow-cont)"/>
  <rect x="940" y="165" width="130" height="26" rx="4" fill="#ffffff" stroke="#cbd5e1"/>
  <text x="1005" y="181" font-size="9" fill="#475569" text-anchor="middle">Follow up / wa.me</text>
</svg>"""

with open('docs/C4_Container_Dova_Kitchen.svg', 'w', encoding='utf-8') as f:
    f.write(svg_container)

print("Both SVGs generated!")
