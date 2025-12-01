import json
import time
from selenium import webdriver
from selenium.webdriver.common.by import By

# baca input KPJ dari Laravel
with open("app/Scripts/kpj_input.json", "r") as f:
    kpj_list = json.load(f)

results = []

# setup selenium (tanpa headless biar browser kelihatan)
options = webdriver.ChromeOptions()
driver = webdriver.Chrome(options=options)

try:
    # buka website SIPP
    driver.get("https://sipp.bpjsketenagakerjaan.go.id/tenaga-kerja/baru/form-tambah-tk-individu")

    print("👉 Silakan login manual di browser dalam 30 detik...")
    time.sleep(30)  # waktu untuk login manual

    for kpj in kpj_list:
        # cari input KPJ (ganti selector sesuai form di SIPP)
        input_box = driver.find_element(By.NAME, "kpj")  # cek lagi ID/NAME aslinya
        input_box.clear()
        input_box.send_keys(kpj)

        # klik tombol submit (ganti sesuai selector aslinya)
        submit = driver.find_element(By.ID, "submitBtn")
        submit.click()
        time.sleep(3)

        # ambil status hasil (ganti selector sesuai tampilan hasil di SIPP)
        try:
            status = driver.find_element(By.ID, "statusKpj").text
        except:
            status = "❌ Tidak ditemukan"

        results.append({"kpj": kpj, "status": status})

finally:
    driver.quit()

# kirim balik ke Laravel
print(json.dumps(results))
