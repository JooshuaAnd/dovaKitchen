import html

drawio_content = """<mxfile host="app.diagrams.net" modified="2026-11-23T00:00:00.000Z" agent="Antigravity" version="24.0.0" type="device">
  <!-- PAGE 1: C4 SYSTEM CONTEXT -->
  <diagram name="C4 Level 1 - System Context" id="c4-level1-system-context">
    <mxGraphModel dx="1400" dy="900" grid="1" gridSize="10" guides="1" tooltips="1" connect="1" arrows="1" fold="1" page="1" pageScale="1" pageWidth="1300" pageHeight="900" math="0" shadow="0">
      <root>
        <mxCell id="0"/>
        <mxCell id="1" parent="0"/>

        <!-- Title -->
        <mxCell id="title" value="Diagram C4 Level 1: System Context - Sistem Katering Dova Kitchen" style="text;html=1;strokeColor=none;fillColor=none;align=left;verticalAlign=middle;fontSize=20;fontStyle=1;fontColor=#0f172a;" vertex="1" parent="1">
          <mxGeometry x="40" y="30" width="800" height="35" as="geometry"/>
        </mxCell>
        <mxCell id="subtitle" value="Menampilkan aktor pengguna, batasan sistem perangkat lunak utama Dova Kitchen, dan integrasi sistem luar." style="text;html=1;strokeColor=none;fillColor=none;align=left;verticalAlign=middle;fontSize=12;fontColor=#64748b;" vertex="1" parent="1">
          <mxGeometry x="40" y="65" width="800" height="25" as="geometry"/>
        </mxCell>

        <!-- Pelanggan Head & Body -->
        <mxCell id="cust_head" value="" style="ellipse;whiteSpace=wrap;html=1;aspect=fixed;fillColor=#ffffff;strokeColor=#334155;strokeWidth=2;" vertex="1" parent="1">
          <mxGeometry x="245" y="105" width="50" height="50" as="geometry"/>
        </mxCell>
        <mxCell id="CUST" value="&lt;b&gt;PELANGGAN&lt;/b&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10px&quot; color=&quot;#64748b&quot;&gt;&lt;i&gt;Konsumen Katering Diet Sehat&lt;/i&gt;&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10.5px&quot;&gt;Mendaftar nomor WhatsApp, mengisi preferensi pantangan alergi, memesan menu mingguan, klaim kado ultah, &amp; mengunggah bukti transfer pembayaran.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=14;fillColor=#ffffff;strokeColor=#334155;strokeWidth=2;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="140" y="145" width="260" height="150" as="geometry"/>
        </mxCell>

        <!-- Admin Head & Body -->
        <mxCell id="adm_head" value="" style="ellipse;whiteSpace=wrap;html=1;aspect=fixed;fillColor=#ffffff;strokeColor=#334155;strokeWidth=2;" vertex="1" parent="1">
          <mxGeometry x="865" y="105" width="50" height="50" as="geometry"/>
        </mxCell>
        <mxCell id="ADM" value="&lt;b&gt;ADMIN KATERING&lt;/b&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10px&quot; color=&quot;#64748b&quot;&gt;&lt;i&gt;Pengelola Operasional &amp; Dapur&lt;/i&gt;&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10.5px&quot;&gt;Mengelola master menu &amp; alergen, menjadwalkan rotasi menu mingguan, verifikasi bukti bayar, pantau porsi rekap dapur, &amp; atur voucher CRM RFM.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=14;fillColor=#ffffff;strokeColor=#334155;strokeWidth=2;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="760" y="145" width="260" height="150" as="geometry"/>
        </mxCell>

        <!-- Software System -->
        <mxCell id="SYS" value="&lt;b&gt;&lt;font style=&quot;font-size:16px&quot;&gt;Sistem Dova Kitchen&lt;/font&gt;&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#e1f5fe&quot;&gt;[Software System]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:11px&quot;&gt;Sistem terpadu pemesanan katering diet sehat berbasis web.&lt;br/&gt;Menyediakan katalog adaptif alergen realtime, pemrosesan pesanan &amp; upload bukti transfer, approval pembayaran manual, analisis segmentasi pelanggan RFM, serta rekapitulasi kebutuhan porsi masak harian dapur.&lt;br/&gt;&lt;br/&gt;&lt;i&gt;Arsitektur: Laravel 12 + Inertia.js (Vue 3) + MySQL&lt;/i&gt;&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#0288d1;strokeColor=#0277bd;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=12;" vertex="1" parent="1">
          <mxGeometry x="370" y="360" width="460" height="220" as="geometry"/>
        </mxCell>

        <!-- External: WhatsApp -->
        <mxCell id="WA" value="&lt;b&gt;WhatsApp Gateway (wa.me)&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#d1d5db&quot;&gt;[External System: Messaging Platform]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10.5px&quot;&gt;Layanan pesan instan eksternal untuk komunikasi langsung pelanggan-admin, konsultasi menu diet, dan konfirmasi kendala transfer pembayaran.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#3f3d56;strokeColor=#2e2c40;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="200" y="680" width="340" height="120" as="geometry"/>
        </mxCell>

        <!-- External: Bank -->
        <mxCell id="BANK" value="&lt;b&gt;Bank &amp; Saluran Pembayaran&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#d1d5db&quot;&gt;[External System: Financial Channel]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10.5px&quot;&gt;Kanal perbankan &amp; e-wallet (BCA, Mandiri, QRIS) tempat pelanggan mentransfer biaya pesanan sebelum bukti transfer diunggah ke sistem.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#3f3d56;strokeColor=#2e2c40;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="660" y="680" width="340" height="120" as="geometry"/>
        </mxCell>

        <!-- Arrows -->
        <mxCell id="rel_c_s" value="Pesan &amp; Upload Bukti&#xa;[HTTPS]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#475569;strokeWidth=2;fontColor=#0f172a;fontSize=9.5;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="CUST" target="SYS">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="rel_a_s" value="Kelola &amp; Verifikasi Bayar&#xa;[HTTPS]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#475569;strokeWidth=2;fontColor=#0f172a;fontSize=9.5;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="ADM" target="SYS">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="rel_c_wa" value="Konsultasi [wa.me]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;dashed=1;dashPattern=5 5;strokeColor=#94a3b8;strokeWidth=1.5;fontColor=#475569;fontSize=9;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="CUST" target="WA">
          <mxGeometry relative="1" as="geometry">
            <Array as="points">
              <mxPoint x="230" y="520"/>
              <mxPoint x="230" y="520"/>
            </Array>
          </mxGeometry>
        </mxCell>

        <mxCell id="rel_a_wa" value="Follow-up CS [wa.me]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;dashed=1;dashPattern=5 5;strokeColor=#94a3b8;strokeWidth=1.5;fontColor=#475569;fontSize=9;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="ADM" target="WA">
          <mxGeometry relative="1" as="geometry">
            <Array as="points">
              <mxPoint x="970" y="640"/>
              <mxPoint x="480" y="640"/>
            </Array>
          </mxGeometry>
        </mxCell>

        <mxCell id="rel_c_bank" value="Transfer Tagihan [Manual]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;dashed=1;dashPattern=5 5;strokeColor=#94a3b8;strokeWidth=1.5;fontColor=#475569;fontSize=9;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="CUST" target="BANK">
          <mxGeometry relative="1" as="geometry">
            <Array as="points">
              <mxPoint x="400" y="320"/>
              <mxPoint x="1120" y="320"/>
              <mxPoint x="1120" y="740"/>
            </Array>
          </mxGeometry>
        </mxCell>

      </root>
    </mxGraphModel>
  </diagram>

  <!-- PAGE 2: C4 CONTAINER (MATCHING EXAMPLE EXACTLY) -->
  <diagram name="C4 Level 2 - Container" id="c4-level2-container">
    <mxGraphModel dx="1600" dy="1200" grid="1" gridSize="10" guides="1" tooltips="1" connect="1" arrows="1" fold="1" page="1" pageScale="1" pageWidth="1400" pageHeight="1050" math="0" shadow="0">
      <root>
        <mxCell id="0"/>
        <mxCell id="1" parent="0"/>

        <!-- Title -->
        <mxCell id="c2_title" value="Diagram C4 Level 2: Container - Sistem Katering Dova Kitchen" style="text;html=1;strokeColor=none;fillColor=none;align=left;verticalAlign=middle;fontSize=20;fontStyle=1;fontColor=#0f172a;" vertex="1" parent="1">
          <mxGeometry x="40" y="25" width="800" height="35" as="geometry"/>
        </mxCell>
        <mxCell id="c2_sub" value="Dekomposisi kontainer perangkat lunak: SPA (Vue 3/Inertia), Web App Backend Core (Laravel 12), Queue Worker, MySQL Database, dan File Storage." style="text;html=1;strokeColor=none;fillColor=none;align=left;verticalAlign=middle;fontSize=12;fontColor=#64748b;" vertex="1" parent="1">
          <mxGeometry x="40" y="60" width="900" height="25" as="geometry"/>
        </mxCell>

        <!-- System Boundary -->
        <mxCell id="BOUND" value="&lt;b&gt;Sistem Katering Dova Kitchen&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#64748b&quot;&gt;[System Boundary: Monolith Architecture]&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;dashed=1;dashPattern=8 8;fillColor=#ffffff;fillOpacity=60;strokeColor=#94a3b8;strokeWidth=2;align=left;verticalAlign=top;spacingLeft=15;spacingTop=10;fontSize=13;fontColor=#1e293b;" vertex="1" parent="1">
          <mxGeometry x="60" y="245" width="1280" height="535" as="geometry"/>
        </mxCell>

        <!-- Pelanggan Head & Body -->
        <mxCell id="c2_cust_head" value="" style="ellipse;whiteSpace=wrap;html=1;aspect=fixed;fillColor=#ffffff;strokeColor=#334155;strokeWidth=2;" vertex="1" parent="1">
          <mxGeometry x="350" y="90" width="50" height="50" as="geometry"/>
        </mxCell>
        <mxCell id="C2_CUST" value="&lt;b&gt;PELANGGAN&lt;/b&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10px&quot;&gt;Konsumen katering diet sehat yang mengisi preferensi alergi, memesan katering, klaim kado ultah, serta mengunggah bukti transfer pembayaran.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=14;fillColor=#ffffff;strokeColor=#334155;strokeWidth=2;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="250" y="130" width="250" height="110" as="geometry"/>
        </mxCell>

        <!-- Admin Head & Body -->
        <mxCell id="c2_adm_head" value="" style="ellipse;whiteSpace=wrap;html=1;aspect=fixed;fillColor=#ffffff;strokeColor=#334155;strokeWidth=2;" vertex="1" parent="1">
          <mxGeometry x="960" y="90" width="50" height="50" as="geometry"/>
        </mxCell>
        <mxCell id="C2_ADM" value="&lt;b&gt;ADMIN KATERING&lt;/b&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10px&quot;&gt;Pengelola operasional katering yang mengatur master menu, jadwal mingguan, verifikasi bukti bayar, rekap porsi dapur, &amp; atur strategi voucher CRM RFM.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=14;fillColor=#ffffff;strokeColor=#334155;strokeWidth=2;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="860" y="130" width="250" height="110" as="geometry"/>
        </mxCell>

        <!-- Container 1: Single Page App (SPA) -->
        <mxCell id="CONT_SPA" value="&lt;b&gt;&lt;font style=&quot;font-size:15px&quot;&gt;Single Page App (SPA)&lt;/font&gt;&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#e1f5fe&quot;&gt;[Container: Vue 3, Inertia.js]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:11px&quot;&gt;Antarmuka web interaktif berbasis browser. Merender halaman dinamis, penapisan alergen realtime di sisi klien, form pemesanan katering, unggah bukti bayar, dashboard verifikasi admin, rekap porsi dapur harian, dan visualisasi analitik segmen RFM.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#0288d1;strokeColor=#0277bd;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=10;" vertex="1" parent="1">
          <mxGeometry x="380" y="280" width="640" height="125" as="geometry"/>
        </mxCell>

        <!-- Container 2: Web Application (Backend Core) -->
        <mxCell id="CONT_BACKEND" value="&lt;b&gt;&lt;font style=&quot;font-size:15px&quot;&gt;Web Application (Backend Core)&lt;/font&gt;&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#e1f5fe&quot;&gt;[Container: Laravel 12, PHP 8.2+]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:11px&quot;&gt;Routing, autentikasi nomor WhatsApp &amp; sesi admin, otorisasi RBAC (Role-Based Access Control), logika bisnis penapisan alergen, validasi data checkout &amp; kuota pesanan, kalkulasi engine CRM RFM (RfmService), agregasi rekapitulasi porsi dapur harian, dan penyedia data respons Inertia.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#0288d1;strokeColor=#0277bd;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=10;" vertex="1" parent="1">
          <mxGeometry x="380" y="455" width="640" height="135" as="geometry"/>
        </mxCell>

        <!-- Container 3: Queue Worker -->
        <mxCell id="CONT_WORKER" value="&lt;b&gt;&lt;font style=&quot;font-size:14px&quot;&gt;Queue Worker&lt;/font&gt;&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#e1f5fe&quot;&gt;[Container: Laravel Queue, Supervisor]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10.5px&quot;&gt;Memproses job asinkron di background:&lt;br/&gt;Kalkulasi batch berkala skor RFM pelanggan, audit kadaluarsa voucher, pembersihan sesi, dan pemrosesan antrean batch asinkron.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=8;fillColor=#0288d1;strokeColor=#0277bd;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="140" y="635" width="310" height="120" as="geometry"/>
        </mxCell>

        <!-- Container 4: Database -->
        <mxCell id="CONT_DB" value="&lt;b&gt;&lt;font style=&quot;font-size:14px&quot;&gt;Database&lt;/font&gt;&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#e1f5fe&quot;&gt;[Container: MySQL 8.0+]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10.5px&quot;&gt;Menyimpan data akun pengguna, preferensi dietary alergen, master menu &amp; jadwal harian, transaksi pesanan, item pesanan, voucher CRM, serta data sesi login pengguna.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=8;fillColor=#0288d1;strokeColor=#0277bd;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="545" y="635" width="310" height="120" as="geometry"/>
        </mxCell>

        <!-- Container 5: File Storage -->
        <mxCell id="CONT_STORAGE" value="&lt;b&gt;&lt;font style=&quot;font-size:14px&quot;&gt;File Storage&lt;/font&gt;&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#e1f5fe&quot;&gt;[Container: Laravel Storage / Local Disk]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10.5px&quot;&gt;Menyimpan dan mengelola berkas:&lt;br/&gt;Berkas gambar struk bukti transfer pembayaran pelanggan (payment_proofs/) dan foto resmi hidangan masakan katering (menus/).&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=8;fillColor=#0288d1;strokeColor=#0277bd;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=8;" vertex="1" parent="1">
          <mxGeometry x="950" y="635" width="310" height="120" as="geometry"/>
        </mxCell>

        <!-- External: WhatsApp -->
        <mxCell id="C2_WA" value="&lt;b&gt;WhatsApp Gateway (wa.me)&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#d1d5db&quot;&gt;[External System: Messaging Platform]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10px&quot;&gt;Layanan pesan instan eksternal untuk komunikasi dua arah pelanggan &amp; admin.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#3f3d56;strokeColor=#2e2c40;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=6;" vertex="1" parent="1">
          <mxGeometry x="380" y="825" width="290" height="110" as="geometry"/>
        </mxCell>

        <!-- External: Bank -->
        <mxCell id="C2_BANK" value="&lt;b&gt;Bank &amp; Saluran Transfer&lt;/b&gt;&lt;br/&gt;&lt;font color=&quot;#d1d5db&quot;&gt;[External System: Financial Channel]&lt;/font&gt;&lt;br/&gt;&lt;br/&gt;&lt;font style=&quot;font-size:10px&quot;&gt;Kanal perbankan manual sebelum bukti transfer diunggah pelanggan.&lt;/font&gt;" style="rounded=1;whiteSpace=wrap;html=1;arcSize=10;fillColor=#3f3d56;strokeColor=#2e2c40;fontColor=#ffffff;align=center;verticalAlign=middle;spacing=6;" vertex="1" parent="1">
          <mxGeometry x="730" y="825" width="290" height="110" as="geometry"/>
        </mxCell>

        <!-- CONNECTIONS LEVEL 2 -->
        <mxCell id="rel_cust_spa" value="Portal Pelanggan&#xa;[HTTPS]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#475569;strokeWidth=2;fontColor=#0f172a;fontSize=9.5;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="C2_CUST" target="CONT_SPA">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="rel_adm_spa" value="Konsol Admin&#xa;[HTTPS]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#475569;strokeWidth=2;fontColor=#0f172a;fontSize=9.5;fontStyle=1;labelBackgroundColor=#ffffff;" edge="1" parent="1" source="C2_ADM" target="CONT_SPA">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <!-- Double Arrow: SPA <-> Backend Core -->
        <mxCell id="rel_spa_back_req" value="Request&#xa;[Inertia JSON / HTTPS]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#475569;strokeWidth=2;fontColor=#0f172a;fontSize=8.5;fontStyle=1;labelBackgroundColor=#ffffff;exitX=0.25;exitY=1;entryX=0.25;entryY=0;" edge="1" parent="1" source="CONT_SPA" target="CONT_BACKEND">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="rel_back_spa_res" value="Response&#xa;[Inertia JSON / HTTPS]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#475569;strokeWidth=2;fontColor=#0f172a;fontSize=8.5;fontStyle=1;labelBackgroundColor=#ffffff;exitX=0.75;exitY=0;entryX=0.75;entryY=1;" edge="1" parent="1" source="CONT_BACKEND" target="CONT_SPA">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <!-- Backend Core to Queue Worker -->
        <mxCell id="rel_back_worker" value="Dispatch jobs&#xa;[Queue]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#475569;strokeWidth=2;fontColor=#0f172a;fontSize=8.5;fontStyle=1;labelBackgroundColor=#ffffff;exitX=0.15;exitY=1;entryX=0.5;entryY=0;" edge="1" parent="1" source="CONT_BACKEND" target="CONT_WORKER">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <!-- Backend Core <-> Database -->
        <mxCell id="rel_back_db_query" value="Query SQL&#xa;[SQL]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#475569;strokeWidth=2;fontColor=#0f172a;fontSize=8.5;fontStyle=1;labelBackgroundColor=#ffffff;exitX=0.45;exitY=1;entryX=0.45;entryY=0;" edge="1" parent="1" source="CONT_BACKEND" target="CONT_DB">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="rel_db_back_res" value="Result Set Data&#xa;[Eloquent]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#475569;strokeWidth=2;fontColor=#0f172a;fontSize=8.5;fontStyle=1;labelBackgroundColor=#ffffff;exitX=0.55;exitY=0;entryX=0.55;entryY=1;" edge="1" parent="1" source="CONT_DB" target="CONT_BACKEND">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <!-- Backend Core <-> File Storage -->
        <mxCell id="rel_back_store_save" value="Simpan Berkas&#xa;[Storage API]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#475569;strokeWidth=2;fontColor=#0f172a;fontSize=8.5;fontStyle=1;labelBackgroundColor=#ffffff;exitX=0.85;exitY=1;entryX=0.4;entryY=0;" edge="1" parent="1" source="CONT_BACKEND" target="CONT_STORAGE">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

        <mxCell id="rel_store_back_stream" value="File Stream&#xa;[Unduhan]" style="edgeStyle=orthogonalEdgeStyle;rounded=0;html=1;strokeColor=#475569;strokeWidth=2;fontColor=#0f172a;fontSize=8.5;fontStyle=1;labelBackgroundColor=#ffffff;exitX=0.6;exitY=0;entryX=0.95;entryY=1;" edge="1" parent="1" source="CONT_STORAGE" target="CONT_BACKEND">
          <mxGeometry relative="1" as="geometry"/>
        </mxCell>

      </root>
    </mxGraphModel>
  </diagram>
</mxfile>
"""

with open('docs/C4_Dova_Kitchen.drawio', 'w', encoding='utf-8') as f:
    f.write(drawio_content)

print("Exact match C4_Dova_Kitchen.drawio generated successfully!")
