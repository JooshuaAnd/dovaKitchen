import json
import csv
import openpyxl
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
from openpyxl.utils import get_column_letter

with open('d:/Web Dova Kitchen/scratch_customers.json', encoding='utf-8') as f:
    customers = json.load(f)

# Urutkan pelanggan sesuai urutan dataset sebelumnya
csv_ref_path = 'C:/Users/LENOVO/Katalon Studio/My First Web Recording Project/Data Files/dataset_rfm_74_pelanggan.csv'
ordered_ids = []
with open(csv_ref_path, encoding='utf-8') as f:
    r = csv.reader(f)
    next(r)
    for row in r:
        if row:
            ordered_ids.append(int(row[0]))

cust_dict = {c['id']: c for c in customers}
ordered_cust = [cust_dict[i] for i in ordered_ids if i in cust_dict]

wb = openpyxl.Workbook()
ws = wb.active
ws.title = 'Dataset CRM Dova Kitchen'

headers = [
    'No',
    'ID Pelanggan',
    'Nama Pelanggan',
    'No Telepon',
    'Tanggal Bergabung',
    'Usia Akun (Hari)',
    'Tanggal Transaksi Terakhir',
    'Terakhir Belanja (Hari)',
    'Frekuensi Belanja (F)',
    'Total Belanja (M)',
    'Rata-rata Belanja (Rp)',
    'Segmen CRM (Rumus)',
    'Rekomendasi Strategi CRM (Rumus)',
    'Rekomendasi Voucher Diskon (Rumus)'
]

ws.append(headers)

# Styling
header_font = Font(name='Calibri', size=11, bold=True, color='FFFFFF')
header_fill = PatternFill(start_color='1E3A8A', end_color='1E3A8A', fill_type='solid') # Navy Blue
align_center = Alignment(horizontal='center', vertical='center')
align_left = Alignment(horizontal='left', vertical='center')
align_right = Alignment(horizontal='right', vertical='center')
thin_border = Border(
    left=Side(style='thin', color='CBD5E1'),
    right=Side(style='thin', color='CBD5E1'),
    top=Side(style='thin', color='CBD5E1'),
    bottom=Side(style='thin', color='CBD5E1')
)

for col_idx, col_name in enumerate(headers, start=1):
    cell = ws.cell(row=1, column=col_idx)
    cell.font = header_font
    cell.fill = header_fill
    cell.alignment = align_center

snapshot_date = 'DATE(2026,10,31)'

csv_output_rows = []
csv_output_rows.append(headers)

for idx, c in enumerate(ordered_cust, start=1):
    row_num = idx + 1 # Excel row number

    no = idx
    cid = c['id']
    nama = c['nama']
    telp = c['telp']
    tgl_reg = c['tgl_daftar']
    tgl_order = c['tgl_transaksi_terakhir']
    f_val = c['frekuensi']
    m_val = c['total_belanja']

    # Excel formulas:
    # E: Tanggal Bergabung
    # F: Usia Akun = DATE(2026,10,31) - DATEVALUE(E{row_num})
    # G: Tanggal Transaksi Terakhir
    # H: Terakhir Belanja = IF(G{row_num}="", 0, DATE(2026,10,31) - DATEVALUE(G{row_num}))
    # I: Frekuensi Belanja = f_val
    # J: Total Belanja = m_val
    # K: Rata-rata = IF(I{row_num}>0, J{row_num}/I{row_num}, 0)
    # L: Segmen CRM =
    #   IF(AND(F{row_num}<=14, I{row_num}<=1), "Pelanggan Baru",
    #   IF(I{row_num}=0, "Belum Pernah Belanja",
    #   IF(H{row_num}>30, "Tidak Aktif",
    #   IF(I{row_num}>=3, "Pelanggan Loyal",
    #   IF(K{row_num}>=150000, "Big Spender", "Pembeli Reguler")))))
    # M: Rekomendasi Strategi CRM
    # N: Rekomendasi Voucher Diskon

    formula_usia = f'={snapshot_date}-DATEVALUE("{tgl_reg}")'
    formula_recency = f'=IF("{tgl_order}"="", 0, {snapshot_date}-DATEVALUE("{tgl_order}"))'
    formula_avg = f'=IF(I{row_num}>0, J{row_num}/I{row_num}, 0)'
    
    formula_segmen = (
        f'=IF(AND(F{row_num}<=14, I{row_num}<=1), "Pelanggan Baru", '
        f'IF(I{row_num}=0, "Belum Pernah Belanja", '
        f'IF(H{row_num}>30, "Tidak Aktif", '
        f'IF(I{row_num}>=3, "Pelanggan Loyal", '
        f'IF(K{row_num}>=150000, "Big Spender", "Pembeli Reguler")))))'
    )

    formula_rekomendasi = (
        f'=IF(L{row_num}="Pelanggan Baru", "Welcome promo menu mingguan dan dorong repeat order awal", '
        f'IF(L{row_num}="Pelanggan Loyal", "Apresiasi kesetiaan, tawarkan paket langganan dan menu eksklusif", '
        f'IF(L{row_num}="Big Spender", "Tawarkan bundling porsi besar dan paket katering bernilai tinggi", '
        f'IF(L{row_num}="Tidak Aktif", "Program reaktivasi: tawarkan menu baru dan voucher kangen", '
        f'IF(L{row_num}="Pembeli Reguler", "Tingkatkan frekuensi belanja dengan promo hemat berkala", "Dorong transaksi perdana")))))'
    )

    formula_voucher = (
        f'=IF(L{row_num}="Pelanggan Baru", "WELCOME (Diskon 10%, Min Rp40.000, Berlaku 7 Hari)", '
        f'IF(L{row_num}="Pelanggan Loyal", "LOYAL (Diskon 20%, Min Rp50.000, Berlaku 14 Hari)", '
        f'IF(L{row_num}="Big Spender", "SPEND (Diskon 15%, Min Rp75.000, Berlaku 10 Hari)", '
        f'IF(L{row_num}="Tidak Aktif", "REAKTIVASI (Diskon 25%, Min Rp30.000, Berlaku 7 Hari)", '
        f'IF(L{row_num}="Pembeli Reguler", "REGULER (Diskon 10%, Min Rp30.000, Berlaku 7 Hari)", "PERDANA (Diskon 15%, Min Rp30.000, Berlaku 7 Hari)")))))'
    )

    row_data = [
        no,
        cid,
        nama,
        telp,
        tgl_reg,
        formula_usia,
        tgl_order,
        formula_recency,
        f_val,
        m_val,
        formula_avg,
        formula_segmen,
        formula_rekomendasi,
        formula_voucher
    ]
    ws.append(row_data)

    r_cell_fill = PatternFill(start_color='F8FAFC' if idx % 2 == 0 else 'FFFFFF', end_color='F8FAFC' if idx % 2 == 0 else 'FFFFFF', fill_type='solid')
    for c_idx in range(1, 15):
        cell = ws.cell(row=row_num, column=c_idx)
        cell.border = thin_border
        cell.fill = r_cell_fill
        if c_idx in [1, 2, 6, 8, 9]:
            cell.alignment = align_center
        elif c_idx in [10, 11]:
            cell.alignment = align_right
            cell.number_format = '"Rp "#,##0'
        elif c_idx in [5, 7]:
            cell.alignment = align_center
        else:
            cell.alignment = align_left

    csv_output_rows.append(row_data)

ws.column_dimensions['A'].width = 6
ws.column_dimensions['B'].width = 14
ws.column_dimensions['C'].width = 34
ws.column_dimensions['D'].width = 16
ws.column_dimensions['E'].width = 18
ws.column_dimensions['F'].width = 16
ws.column_dimensions['G'].width = 24
ws.column_dimensions['H'].width = 22
ws.column_dimensions['I'].width = 22
ws.column_dimensions['J'].width = 20
ws.column_dimensions['K'].width = 22
ws.column_dimensions['L'].width = 22
ws.column_dimensions['M'].width = 55
ws.column_dimensions['N'].width = 50

# Save Excel
excel_path = 'd:/Web Dova Kitchen/dataset_crm_segmentasi_rumus.xlsx'
wb.save(excel_path)
print(f'Saved Excel: {excel_path}')

# Save CSV
csv_path = 'd:/Web Dova Kitchen/dataset_crm_segmentasi_rumus.csv'
with open(csv_path, 'w', encoding='utf-8', newline='') as f:
    writer = csv.writer(f)
    writer.writerows(csv_output_rows)
print(f'Saved CSV: {csv_path}')

# Save also into Katalon Data Files
katalon_csv = 'C:/Users/LENOVO/Katalon Studio/My First Web Recording Project/Data Files/dataset_crm_segmentasi_rumus.csv'
with open(katalon_csv, 'w', encoding='utf-8', newline='') as f:
    writer = csv.writer(f)
    writer.writerows(csv_output_rows)
print(f'Saved Katalon CSV: {katalon_csv}')
