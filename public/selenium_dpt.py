import sys
import time
import pandas as pd
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.common.keys import Keys

# Ambil argumen file Excel dari Laravel
file_path = sys.argv[1]

# Load Excel berisi NIK, Nama, dan Tgl Lahir
data = pd.read_excel(file_path)
data.columns = [c.lower() for c in data.columns]

# Setup Chrome
chrome_options = Options()
chrome_options.add_argument("--start-maximized")
chrome_options.add_argument("--disable-blink-features=AutomationControlled")

driver = webdriver.Chrome(options=chrome_options)
driver.get("https://cekdptonline.kpu.go.id/")

time.sleep(3)

results = []

for idx, row in data.iterrows():
    try:
        nik = str(row.get("nik", "")).strip()
        nama = str(row.get("nama", "")).strip()
        tgl = str(row.get("tgl_lahir", "")).strip()

        if not nik or not nama or not tgl:
            continue

        print(f"[{idx+1}] Mengecek NIK: {nik} - {nama}")

        # Isi field NIK
        input_nik = driver.find_element(By.ID, "nik")
        input_nik.clear()
        input_nik.send_keys(nik)
        time.sleep(1)

        # Isi field Nama
        input_nama = driver.find_element(By.ID, "nama")
        input_nama.clear()
        input_nama.send_keys(nama)
        time.sleep(1)

        # Isi field Tgl Lahir
        input_tgl = driver.find_element(By.ID, "tglLahir")
        input_tgl.clear()
        input_tgl.send_keys(tgl)
        time.sleep(1)

        # Klik tombol "Cari"
        btn_cari = driver.find_element(By.XPATH, "//button[contains(text(), 'Cari')]")
        btn_cari.click()
        time.sleep(3)

        # Ambil hasil
        try:
            hasil_elemen = driver.find_element(By.ID, "hasil-pencarian")
            hasil = hasil_elemen.text.strip()
        except:
            hasil = "Tidak ditemukan / Error"

        print(f"  → {hasil}")
        results.append({
            "nik": nik,
            "nama": nama,
            "tgl_lahir": tgl,
            "hasil_dpt": hasil
        })

    except Exception as e:
        print(f"Error pada baris {idx+1}: {e}")
        results.append({
            "nik": nik,
            "nama": nama,
            "tgl_lahir": tgl,
            "hasil_dpt": f"Error: {e}"
        })

# Simpan hasil ke Excel baru
output_path = file_path.replace(".xlsx", "_hasil_dpt.xlsx")
pd.DataFrame(results).to_excel(output_path, index=False)
print(f"\n✅ Selesai! Hasil disimpan di: {output_path}")

driver.quit()
