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

  <!-- PAGE 2: C4 CONTAINER -->
  <diagram name="C4 Level 2 - Container" id="c4-container">
    <mxGraphModel dx="1600" dy="1000" grid="1" gridSize="10" guides="1" tooltips="1" connect="1" arrows="1" fold="1" page="1" pageScale="1" pageWidth="1400" pageHeight="900" math="0" shadow="0">
      <root>
        <mxCell id="0"/>
        <mxCell id="1" parent="0"/>

        <!-- Title -->
        <mxCell id="cont_title" value="[C4 Level 2] Container Diagram - Sistem Dova Kitchen" style="text;html=1;strokeColor=none;fillColor=none;align=left;verticalAlign=middle;fontSize=20;fontStyle=1;fontColor=#1e293b;" vertex="1" parent="1">
          <mxGeometry x="40" y="25" width="700" height="40" as="geometry"/>
        </mxCell>
        <mxCell id="cont_sub" value="Menampilkan dekomposisi kontainer (SPA, Backend, Database, Storage), teknologi, dan protokol komunikasi." style="text;html=1;strokeColor=none;fillColor=none;align=left;verticalAlign=middle;fontSize=12;fontColor=#64748b;" vertex="1" parent="1">
          <mxGeometry x="40" y="60" width="700" height="25" as="geometry"/>
        </mxCell>

        <!-- System Boundary -->
        <mxCell id="BOUND" value="&lt;b&gt;Sistem Dova Kitchen&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#64748b&quot;&gt;[System Boundary]&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;dashed=1;dashPattern=8 8;fillColor=#f8fafc;strokeColor=#64748b;strokeWidth=2;align=left;verticalAlign=top;spacingLeft=15;spacingTop=10;fontSize=13;fontColor=#0f172a;" vertex="1" parent="1">
          <mxGeometry x="60" y="220" width="1020" height="620" as="geometry"/>
        </mxCell>

        <!-- Pelanggan -->
        <mxCell id="C2_CUST" value="&lt;b&gt;Pelanggan&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#93c5fd&quot;&gt;[Person]&lt;/font&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10.5px&quot;&gt;Pengguna katering yang memesan menu, isi preferensi alergi, &amp; upload bukti bayar.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#08427b;strokeColor=#062f56;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="230" y="80" width="220" height="100" as="geometry"/>
        </mxCell>

        <!-- Admin -->
        <mxCell id="C2_ADM" value="&lt;b&gt;Admin Katering&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#93c5fd&quot;&gt;[Person]&lt;/font&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10.5px&quot;&gt;Pengelola menu, verifikasi bukti transfer, rekap porsi dapur, &amp; voucher CRM RFM.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#08427b;strokeColor=#062f56;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="690" y="80" width="220" height="100" as="geometry"/>
        </mxCell>

        <!-- Container: SPA -->
        <mxCell id="CONT_SPA" value="&lt;b&gt;Single-Page Application (SPA)&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#dbeafe&quot;&gt;[Container: Vue 3, Inertia.js, Tailwind]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10.5px&quot;&gt;Menyediakan antarmuka interaktif: katalog penapisan alergen dinamis, keranjang belanja, unggah struk bukti bayar, dashboard verifikasi admin, &amp; visualisasi matriks RFM.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#438dd5;strokeColor=#2563eb;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="430" y="290" width="280" height="150" as="geometry"/>
        </mxCell>

        <!-- Container: Backend -->
        <mxCell id="CONT_BACKEND" value="&lt;b&gt;Web Application Server&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#dbeafe&quot;&gt;[Container: Laravel 12 / PHP 8.2+]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10px&quot;&gt;Menjalankan seluruh logika bisnis: autentikasi sesi no telp/admin, validasi pantangan alergen, pemrosesan pesanan, kalkulasi engine CRM RFM (RfmService), &amp; rekapitulasi porsi dapur.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#438dd5;strokeColor=#2563eb;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="430" y="520" width="280" height="160" as="geometry"/>
        </mxCell>

        <!-- Container: Database -->
        <mxCell id="CONT_DB" value="&lt;b&gt;Relational Database&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#bfdbfe&quot;&gt;[Container: MySQL 8.0+]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:9.5px&quot;&gt;Menyimpan data terstruktur:&lt;br/&gt;users (D1), allergens (D2, D3), menus &amp; daily_menus (D4, D5, D6), orders &amp; items (D7, D8), vouchers &amp; templates (D9, D10).&lt;/font&gt;" style="shape=cylinder3;whiteSpace=wrap;html=1;boundedLbl=1;backgroundOutline=1;size=15;fillColor=#255b96;strokeColor=#1e40af;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=6;" vertex="1" parent="1">
          <mxGeometry x="110" y="530" width="220" height="150" as="geometry"/>
        </mxCell>

        <!-- Container: Storage -->
        <mxCell id="CONT_STORAGE" value="&lt;b&gt;File System Storage&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#bfdbfe&quot;&gt;[Container: Local Public Storage]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:9.5px&quot;&gt;Menyimpan berkas fisik (D11):&lt;br/&gt;File gambar bukti transfer pembayaran (storage/payment_proofs)&lt;br/&gt;&amp; berkas foto masakan menu.&lt;/font&gt;" style="shape=folder;fontStyle=0;tabWidth=80;tabHeight=25;tabPosition=left;html=1;boundedLbl=1;fillColor=#255b96;strokeColor=#1e40af;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="810" y="530" width="220" height="150" as="geometry"/>
        </mxCell>

        <!-- External: WhatsApp -->
        <mxCell id="C2_WA" value="&lt;b&gt;WhatsApp (wa.me)&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#e2e8f0&quot;&gt;[External System]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10px&quot;&gt;Layanan pesan chat eksternal untuk konfirmasi &amp; konsultasi pelanggan.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#999999;strokeColor=#777777;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=6;" vertex="1" parent="1">
          <mxGeometry x="1130" y="300" width="200" height="130" as="geometry"/>
        </mxCell>

        <!-- Connections Level 2 -->
        <mxCell id="c2_rel_cust_spa" value="Akses &amp; Pesan&#xa;[HTTPS]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#555555;strokeWidth=2;fontColor=#334155;fontSize=10;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="C2_CUST" target="CONT_SPA">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="c2_rel_adm_spa" value="Kelola &amp; Verifikasi&#xa;[HTTPS]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#555555;strokeWidth=2;fontColor=#334155;fontSize=10;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="C2_ADM" target="CONT_SPA">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="c2_rel_spa_back" value="Inertia Protocol / Reaktif State Sync&#xa;[JSON over HTTPS]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#555555;strokeWidth=2;fontColor=#334155;fontSize=10;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="CONT_SPA" target="CONT_BACKEND">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="c2_rel_back_db" value="Read / Write&#xa;[SQL / PDO]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#555555;strokeWidth=2;fontColor=#334155;fontSize=9;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="CONT_BACKEND" target="CONT_DB">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="c2_rel_back_store" value="File Read / Write&#xa;[Local File I/O]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#555555;strokeWidth=2;fontColor=#334155;fontSize=9;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="CONT_BACKEND" target="CONT_STORAGE">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="c2_rel_cust_wa" value="Chat Konsultasi&#xa;[wa.me]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;dashed=1;dashPattern=5 5;strokeColor=#777777;strokeWidth=1.5;fontColor=#334155;fontSize=9;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="C2_CUST" target="C2_WA">
          <mxGeometry relative="1" as="geometry">
            <Array as="points">
              <mxPoint x="340" y="50"/>
              <mxPoint x="1230" y="50"/>
            </Array>
          </mxGeometry>
        </mxCell>

        <mxCell id="c2_rel_adm_wa" value="Follow-up Pesanan&#xa;[wa.me]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;dashed=1;dashPattern=5 5;strokeColor=#777777;strokeWidth=1.5;fontColor=#334155;fontSize=9;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="C2_ADM" target="C2_WA">
          <mxGeometry relative="1" as="geometry">
            <Array as="points">
              <mxPoint x="800" y="60"/>
              <mxPoint x="1230" y="60"/>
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

print("C4_Dova_Kitchen.drawio generated successfully!")
