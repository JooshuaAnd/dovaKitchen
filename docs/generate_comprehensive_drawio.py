import html

drawio_content = """<mxfile host="app.diagrams.net" modified="2026-11-23T00:00:00.000Z" agent="Antigravity" version="24.0.0" type="device">
  <!-- PAGE 1: C4 SYSTEM CONTEXT -->
  <diagram name="C4 Level 1 - System Context" id="c4-system-context">
    <mxGraphModel dx="1400" dy="900" grid="1" gridSize="10" guides="1" tooltips="1" connect="1" arrows="1" fold="1" page="1" pageScale="1" pageWidth="1300" pageHeight="800" math="0" shadow="0">
      <root>
        <mxCell id="0"/>
        <mxCell id="1" parent="0"/>

        <!-- Title -->
        <mxCell id="title" value="[C4 Level 1] System Context Diagram - Sistem Dova Kitchen" style="text;html=1;strokeColor=none;fillColor=none;align=left;verticalAlign=middle;fontSize=20;fontStyle=1;fontColor=#1e293b;" vertex="1" parent="1">
          <mxGeometry x="40" y="30" width="700" height="40" as="geometry"/>
        </mxCell>
        <mxCell id="subtitle" value="Gambaran menyeluruh aktor pengguna, batasan sistem utama Dova Kitchen, dan sistem luar (WhatsApp)." style="text;html=1;strokeColor=none;fillColor=none;align=left;verticalAlign=middle;fontSize=12;fontColor=#64748b;" vertex="1" parent="1">
          <mxGeometry x="40" y="65" width="700" height="30" as="geometry"/>
        </mxCell>

        <!-- Legend -->
        <mxCell id="leg_person" value="Person" style="rounded=1;whiteSpace=wrap;html=1;fillColor=#08427b;strokeColor=#062f56;fontColor=#ffffff;fontSize=11;fontStyle=1;" vertex="1" parent="1">
          <mxGeometry x="840" y="35" width="80" height="25" as="geometry"/>
        </mxCell>
        <mxCell id="leg_system" value="Software System" style="rounded=1;whiteSpace=wrap;html=1;fillColor=#1168bd;strokeColor=#0b4884;fontColor=#ffffff;fontSize=11;fontStyle=1;" vertex="1" parent="1">
          <mxGeometry x="930" y="35" width="120" height="25" as="geometry"/>
        </mxCell>
        <mxCell id="leg_ext" value="External System" style="rounded=1;whiteSpace=wrap;html=1;fillColor=#999999;strokeColor=#777777;fontColor=#ffffff;fontSize=11;fontStyle=1;" vertex="1" parent="1">
          <mxGeometry x="1060" y="35" width="110" height="25" as="geometry"/>
        </mxCell>

        <!-- Pelanggan -->
        <mxCell id="CUST" value="&lt;b&gt;Pelanggan&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#93c5fd&quot;&gt;[Person]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:11px&quot;&gt;Pelanggan katering yang memesan makanan harian, mengatur pantangan alergi, klaim kado ultah, dan unggah bukti transfer pembayaran.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#08427b;strokeColor=#062f56;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=10;" vertex="1" parent="1">
          <mxGeometry x="60" y="180" width="220" height="200" as="geometry"/>
        </mxCell>

        <!-- Admin -->
        <mxCell id="ADM" value="&lt;b&gt;Admin Katering&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#93c5fd&quot;&gt;[Person]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:11px&quot;&gt;Pengelola operasional yang mengatur jadwal mingguan, verifikasi bukti bayar, rekap porsi dapur, serta kelola voucher CRM RFM.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#08427b;strokeColor=#062f56;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=10;" vertex="1" parent="1">
          <mxGeometry x="920" y="180" width="220" height="200" as="geometry"/>
        </mxCell>

        <!-- Software System -->
        <mxCell id="SYS" value="&lt;b&gt;&lt;font style=&quot;font-size:16px&quot;&gt;Sistem Dova Kitchen&lt;/font&gt;&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#93c5fd&quot;&gt;[Software System]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:11px&quot;&gt;Platform web pemesanan katering diet sehat yang menangani penapisan alergen otomatis, pemrosesan pesanan, verifikasi transfer manual, analisis segmentasi pelanggan RFM, dan rekapitulasi kebutuhan porsi masak dapur.&lt;br/&gt;&lt;br/&gt;&lt;i&gt;Basis: Laravel 12 + Inertia.js (Vue 3)&lt;/i&gt;&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=8;fillColor=#1168bd;strokeColor=#0b4884;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=12;" vertex="1" parent="1">
          <mxGeometry x="450" y="160" width="340" height="240" as="geometry"/>
        </mxCell>

        <!-- External System: WhatsApp -->
        <mxCell id="WA" value="&lt;b&gt;WhatsApp (wa.me)&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#e2e8f0&quot;&gt;[External System]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:11px&quot;&gt;Layanan perpesanan instan eksternal untuk konsultasi langsung dan tindak lanjut pesanan pelanggan.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#999999;strokeColor=#777777;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=10;" vertex="1" parent="1">
          <mxGeometry x="490" y="520" width="260" height="140" as="geometry"/>
        </mxCell>

        <!-- Connections -->
        <mxCell id="rel_cust_sys" value="Pesan &amp; Upload Bukti Bayar&#xa;[HTTPS]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#555555;strokeWidth=2;fontColor=#334155;fontSize=10;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="CUST" target="SYS">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="rel_adm_sys" value="Kelola Menu &amp; Verifikasi&#xa;[HTTPS]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#555555;strokeWidth=2;fontColor=#334155;fontSize=10;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="ADM" target="SYS">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="rel_cust_wa" value="Konsultasi &amp; Komplain&#xa;[Deep Link wa.me]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;dashed=1;dashPattern=5 5;strokeColor=#777777;strokeWidth=1.5;fontColor=#334155;fontSize=10;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="CUST" target="WA">
          <mxGeometry relative="1" as="geometry">
            <Array as="points">
              <mxPoint x="170" y="590"/>
            </Array>
          </mxGeometry>
        </mxCell>

        <mxCell id="rel_adm_wa" value="Follow-up Pelanggan&#xa;[Deep Link wa.me]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;dashed=1;dashPattern=5 5;strokeColor=#777777;strokeWidth=1.5;fontColor=#334155;fontSize=10;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="ADM" target="WA">
          <mxGeometry relative="1" as="geometry">
            <Array as="points">
              <mxPoint x="1030" y="590"/>
            </Array>
          </mxGeometry>
        </mxCell>

      </root>
    </mxGraphModel>
  </diagram>

  <!-- PAGE 2: COMPREHENSIVE C4 CONTAINER -->
  <diagram name="C4 Level 2 - Comprehensive Container" id="c4-container-detailed">
    <mxGraphModel dx="1600" dy="1200" grid="1" gridSize="10" guides="1" tooltips="1" connect="1" arrows="1" fold="1" page="1" pageScale="1" pageWidth="1500" pageHeight="1150" math="0" shadow="0">
      <root>
        <mxCell id="0"/>
        <mxCell id="1" parent="0"/>

        <!-- Title -->
        <mxCell id="c2_title" value="[C4 Level 2] Comprehensive Container Diagram - Sistem Dova Kitchen" style="text;html=1;strokeColor=none;fillColor=none;align=left;verticalAlign=middle;fontSize=20;fontStyle=1;fontColor=#1e293b;" vertex="1" parent="1">
          <mxGeometry x="40" y="25" width="800" height="40" as="geometry"/>
        </mxCell>
        <mxCell id="c2_sub" value="Dekomposisi kontainer lengkap: SPA (Vue 3/Inertia), Web Server/Proxy, Backend Core, Queue Worker, Database MySQL, &amp; File Storage." style="text;html=1;strokeColor=none;fillColor=none;align=left;verticalAlign=middle;fontSize=12;fontColor=#64748b;" vertex="1" parent="1">
          <mxGeometry x="40" y="60" width="850" height="25" as="geometry"/>
        </mxCell>

        <!-- System Boundary -->
        <mxCell id="BOUND" value="&lt;b&gt;Sistem Dova Kitchen&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#64748b&quot;&gt;[System Boundary: Monolith SPA Architecture]&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;dashed=1;dashPattern=8 8;fillColor=#f8fafc;strokeColor=#64748b;strokeWidth=2;align=left;verticalAlign=top;spacingLeft=15;spacingTop=10;fontSize=13;fontColor=#0f172a;" vertex="1" parent="1">
          <mxGeometry x="50" y="210" width="1130" height="880" as="geometry"/>
        </mxCell>

        <!-- Pelanggan -->
        <mxCell id="C2_CUST" value="&lt;b&gt;Pelanggan&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#93c5fd&quot;&gt;[Person]&lt;/font&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10.5px&quot;&gt;Konsumen yang memesan menu katering diet, atur alergi, bayar, &amp; upload bukti.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#08427b;strokeColor=#062f56;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="250" y="90" width="220" height="95" as="geometry"/>
        </mxCell>

        <!-- Admin -->
        <mxCell id="C2_ADM" value="&lt;b&gt;Admin Katering&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#93c5fd&quot;&gt;[Person]&lt;/font&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10.5px&quot;&gt;Pengelola menu harian, verifikasi bukti bayar, rekap porsi dapur, &amp; CRM RFM.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#08427b;strokeColor=#062f56;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="730" y="90" width="220" height="95" as="geometry"/>
        </mxCell>

        <!-- Container 1: SPA -->
        <mxCell id="CONT_SPA" value="&lt;b&gt;Single-Page Application (SPA)&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#dbeafe&quot;&gt;[Container: Vue 3, Inertia.js Client, Tailwind CSS]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10px&quot;&gt;Antarmuka pengguna interaktif pada browser klien:&lt;br/&gt;• Customer: Penapisan alergen realtime, keranjang, upload struk.&lt;br/&gt;• Admin: Kalender menu mingguan, verifikasi bayar, grafik RFM.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#438dd5;strokeColor=#2563eb;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="410" y="250" width="380" height="130" as="geometry"/>
        </mxCell>

        <!-- Container 2: Web Server / Proxy -->
        <mxCell id="CONT_PROXY" value="&lt;b&gt;Web Server &amp; Reverse Proxy&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#dbeafe&quot;&gt;[Container: Nginx / Apache]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10px&quot;&gt;Menangani terminasi HTTPS/SSL, routing request, static asset caching (Vite bundle JS/CSS), serta meneruskan request PHP dinamis ke PHP-FPM.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#438dd5;strokeColor=#2563eb;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="410" y="420" width="380" height="110" as="geometry"/>
        </mxCell>

        <!-- Container 3: Backend Core -->
        <mxCell id="CONT_BACKEND" value="&lt;b&gt;Core Backend Application Server&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#dbeafe&quot;&gt;[Container: Laravel 12 / PHP 8.2+ PHP-FPM]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:9.5px&quot;&gt;Mengeksekusi seluruh logika bisnis inti sistem:&lt;br/&gt;• Auth &amp; Session: Login WA nomor telepon &amp; Admin middleware.&lt;br/&gt;• Dietary &amp; Allergen Matcher: Validasi konflik bahan masakan.&lt;br/&gt;• Order &amp; Checkout Engine: Hitung total, diskon voucher, upload struk.&lt;br/&gt;• CRM RFM Analytics Service: Perhitungan skor R, F, M &amp; segmentasi.&lt;br/&gt;• Kitchen Aggregator: Akumulasi porsi masak per tanggal layanan.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#438dd5;strokeColor=#2563eb;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="410" y="570" width="380" height="195" as="geometry"/>
        </mxCell>

        <!-- Container 4: Queue Worker -->
        <mxCell id="CONT_WORKER" value="&lt;b&gt;Queue Worker &amp; Scheduler&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#dbeafe&quot;&gt;[Container: Laravel Artisan / Cron]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:9.5px&quot;&gt;Menjalankan pemrosesan latar belakang (asynchronous background tasks):&lt;br/&gt;• Kalkulasi ulang batch skor RFM pelanggan.&lt;br/&gt;• Validasi kadaluarsa voucher promo.&lt;br/&gt;• Pembersihan log sesi &amp; cache sistem.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#438dd5;strokeColor=#2563eb;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="850" y="570" width="280" height="160" as="geometry"/>
        </mxCell>

        <!-- Container 5: Database MySQL -->
        <mxCell id="CONT_DB" value="&lt;b&gt;Relational Database (RDBMS)&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#bfdbfe&quot;&gt;[Container: MySQL 8.0+]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:9.5px&quot;&gt;Menyimpan data terstruktur relasional:&lt;br/&gt;• D1 Users &amp; D2/D3 Allergens, User_Allergens&lt;br/&gt;• D4 Menus &amp; D5/D6 Daily_Menus, Menu_Allergens&lt;br/&gt;• D7 Orders &amp; D8 Order_Items&lt;br/&gt;• D9 Vouchers &amp; D10 Voucher_Templates&lt;br/&gt;• Sessions &amp; Cache Store&lt;/font&gt;" style="shape=cylinder3;whiteSpace=wrap;html=1;boundedLbl=1;backgroundOutline=1;size=15;fillColor=#255b96;strokeColor=#1e40af;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=6;" vertex="1" parent="1">
          <mxGeometry x="90" y="820" width="310" height="170" as="geometry"/>
        </mxCell>

        <!-- Container 6: File Storage -->
        <mxCell id="CONT_STORAGE" value="&lt;b&gt;File System Storage&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#bfdbfe&quot;&gt;[Container: Local Public Storage]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:9.5px&quot;&gt;Menyimpan berkas fisik biner (D11 File Storage):&lt;br/&gt;• storage/app/public/payment_proofs/ (Struk transfer)&lt;br/&gt;• storage/app/public/menus/ (Foto masakan hidangan)&lt;/font&gt;" style="shape=folder;fontStyle=0;tabWidth=80;tabHeight=25;tabPosition=left;html=1;boundedLbl=1;fillColor=#255b96;strokeColor=#1e40af;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="490" y="830" width="300" height="160" as="geometry"/>
        </mxCell>

        <!-- External: WhatsApp -->
        <mxCell id="C2_WA" value="&lt;b&gt;WhatsApp (wa.me)&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#e2e8f0&quot;&gt;[External System]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10px&quot;&gt;Layanan pesan instan eksternal untuk konsultasi &amp; bantuan pesanan.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#999999;strokeColor=#777777;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=6;" vertex="1" parent="1">
          <mxGeometry x="1220" y="240" width="180" height="110" as="geometry"/>
        </mxCell>

        <!-- External: Bank / Transfer -->
        <mxCell id="C2_BANK" value="&lt;b&gt;Bank / e-Wallet&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#e2e8f0&quot;&gt;[External Service]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10px&quot;&gt;Kanal pembayaran manual sebelum bukti diunggah pelanggan.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#999999;strokeColor=#777777;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=6;" vertex="1" parent="1">
          <mxGeometry x="1220" y="390" width="180" height="110" as="geometry"/>
        </mxCell>

        <!-- CONNECTIONS LEVEL 2 -->
        <mxCell id="rel_c_spa" value="Akses &amp; Pesan&#xa;[HTTPS]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#555555;strokeWidth=2;fontColor=#334155;fontSize=10;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="C2_CUST" target="CONT_SPA">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="rel_a_spa" value="Kelola &amp; Review&#xa;[HTTPS]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#555555;strokeWidth=2;fontColor=#334155;fontSize=10;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="C2_ADM" target="CONT_SPA">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="rel_spa_proxy" value="HTTPS Requests&#xa;[Port 443]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#555555;strokeWidth=2;fontColor=#334155;fontSize=10;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="CONT_SPA" target="CONT_PROXY">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="rel_proxy_core" value="Forward FastCGI / PHP-FPM&#xa;[Inertia JSON / State Sync]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#555555;strokeWidth=2;fontColor=#334155;fontSize=9.5;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="CONT_PROXY" target="CONT_BACKEND">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="rel_core_db" value="CRUD Data Transaksi&#xa;[SQL / Port 3306]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#555555;strokeWidth=2;fontColor=#334155;fontSize=9;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="CONT_BACKEND" target="CONT_DB">
          <mxGeometry relative="1" as="geometry">
            <Array as="points">
              <mxPoint x="410" y="670"/>
              <mxPoint x="250" y="670"/>
            </Array>
          </mxGeometry>
        </mxCell>

        <mxCell id="rel_core_store" value="Simpan File Bukti&#xa;[Local File I/O]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#555555;strokeWidth=2;fontColor=#334155;fontSize=9;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="CONT_BACKEND" target="CONT_STORAGE">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="rel_core_worker" value="Dispatch Jobs&#xa;[Database Queue]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#555555;strokeWidth=2;fontColor=#334155;fontSize=9;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="CONT_BACKEND" target="CONT_WORKER">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="rel_worker_db" value="Update Status / RFM&#xa;[SQL / PDO]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#555555;strokeWidth=1.5;fontColor=#334155;fontSize=9;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="CONT_WORKER" target="CONT_DB">
          <mxGeometry relative="1" as="geometry">
            <Array as="points">
              <mxPoint x="990" y="940"/>
            </Array>
          </mxGeometry>
        </mxCell>

        <mxCell id="rel_proxy_store" value="Serve static media&#xa;[Local Disk]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#64748b;strokeWidth=1.5;fontColor=#475569;fontSize=8.5;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="CONT_PROXY" target="CONT_STORAGE">
          <mxGeometry relative="1" as="geometry">
            <Array as="points">
              <mxPoint x="820" y="475"/>
              <mxPoint x="820" y="870"/>
              <mxPoint x="790" y="870"/>
            </Array>
          </mxGeometry>
        </mxCell>

        <mxCell id="rel_c_bank" value="Transfer Manual Tagihan" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;dashed=1;dashPattern=5 5;strokeColor=#777777;strokeWidth=1.5;fontColor=#475569;fontSize=9;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="C2_CUST" target="C2_BANK">
          <mxGeometry relative="1" as="geometry">
            <Array as="points">
              <mxPoint x="360" y="445"/>
            </Array>
          </mxGeometry>
        </mxCell>

        <mxCell id="rel_c_wa" value="Chat Konsultasi [wa.me]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;dashed=1;dashPattern=5 5;strokeColor=#777777;strokeWidth=1.5;fontColor=#475569;fontSize=9;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="C2_CUST" target="C2_WA">
          <mxGeometry relative="1" as="geometry">
            <Array as="points">
              <mxPoint x="360" y="60"/>
              <mxPoint x="1310" y="60"/>
            </Array>
          </mxGeometry>
        </mxCell>

      </root>
    </mxGraphModel>
  </diagram>
</mxfile>
"""

with open('docs/C4_Dova_Kitchen.drawio', 'w', encoding='utf-8') as f:
    f.write(drawio_content)

print("Comprehensive C4_Dova_Kitchen.drawio generated successfully!")
