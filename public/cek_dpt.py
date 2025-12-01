import sys
import json
import time
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.chrome.options import Options
from selenium.common.exceptions import TimeoutException, NoSuchElementException, WebDriverException
from webdriver_manager.chrome import ChromeDriverManager


def cek_dpt(nik, nama, tgl_lahir, email, no_hp):
    options = Options()
    # Gunakan headless untuk mode tanpa tampilan (aktifkan nanti jika sudah stabil)
    # options.add_argument("--headless")
    options.add_argument("--headless=new")
    options.add_argument("--no-sandbox")
    options.add_argument("--disable-dev-shm-usage")
    options.add_argument("--disable-gpu")
    options.add_argument("--disable-software-rasterizer")
    options.add_argument("--remote-debugging-port=9222")

    service = Service(ChromeDriverManager().install())
    driver = webdriver.Chrome(service=service, options=options)

    hasil = {
        "nik": nik,
        "nama": nama,
        "tgl_lahir": tgl_lahir,
        "email": email,
        "no_hp": no_hp,
        "alamat": None,
        "kelurahan": None,
        "kecamatan": None,
        "kabupaten": None,
        "provinsi": None,
        "tps": None,
        "status": "Gagal"
    }

    try:
        driver.get("https://cekdptonline.kpu.go.id/")
        wait = WebDriverWait(driver, 30)
        time.sleep(5)  # beri waktu agar JS selesai render

        # Input NIK (berdasarkan placeholder)
        nik_input = wait.until(EC.presence_of_element_located(
            (By.XPATH, "//input[@placeholder='Ketik NIK Anda'] | //input[@type='text']")
        ))
        nik_input.clear()
        nik_input.send_keys(nik)

        # Klik tombol Pencarian
        cari_button = wait.until(EC.element_to_be_clickable(
            (By.XPATH, "//button[contains(., 'Pencarian')]")
        ))
        cari_button.click()

        # Tunggu hasilnya muncul (box TPS)
        hasil_box = wait.until(EC.presence_of_element_located(
            (By.XPATH, "//div[contains(@class,'card') and .//text()[contains(.,'TPS')]]")
        ))

        hasil_text = hasil_box.text.strip()
        hasil["status"] = "Terdaftar di DPT"

        # Parsing informasi teks hasil
        for line in hasil_text.split("\n"):
            if line.startswith("TPS") or "DPT" in line:
                hasil["tps"] = line.strip()
            elif line.startswith("Kabupaten"):
                hasil["kabupaten"] = line.replace("Kabupaten", "").strip()
            elif line.startswith("Kecamatan"):
                hasil["kecamatan"] = line.replace("Kecamatan", "").strip()
            elif line.startswith("Kelurahan"):
                hasil["kelurahan"] = line.replace("Kelurahan", "").strip()
            elif line.startswith("Alamat"):
                hasil["alamat"] = line.replace("Alamat Potensial TPS", "").strip()

    except TimeoutException:
        hasil["status"] = "Timeout - Halaman lambat"
    except NoSuchElementException:
        hasil["status"] = "Elemen tidak ditemukan"
    except WebDriverException as e:
        hasil["status"] = f"Error Selenium: {str(e)}"
    except Exception as e:
        hasil["status"] = f"Error Umum: {str(e)}"
    finally:
        driver.quit()

    print(json.dumps(hasil, ensure_ascii=False))


if __name__ == "__main__":
    nik = sys.argv[1] if len(sys.argv) > 1 else ""
    nama = sys.argv[2] if len(sys.argv) > 2 else ""
    tgl_lahir = sys.argv[3] if len(sys.argv) > 3 else ""
    email = sys.argv[4] if len(sys.argv) > 4 else ""
    no_hp = sys.argv[5] if len(sys.argv) > 5 else ""
    cek_dpt(nik, nama, tgl_lahir, email, no_hp)
