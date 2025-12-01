import openpyxl
import os

# Path tujuan file test.xlsx
output_path = os.path.join("storage", "app", "uploads")
os.makedirs(output_path, exist_ok=True)

file_path = os.path.join(output_path, "test.xlsx")

# Buat workbook baru
wb = openpyxl.Workbook()
ws = wb.active
ws.title = "Sheet1"

# Header
ws["A1"] = "KPJ"

# Isi contoh data
kpj_list = [
    "12345678901",
    "98765432109",
    "13023492104"
]

row = 2
for kpj in kpj_list:
    ws.cell(row=row, column=1, value=kpj)
    row += 1

# Simpan file
wb.save(file_path)

print(f"✅ File dummy Excel berhasil dibuat: {file_path}")
