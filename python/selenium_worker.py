import sys, time, json, os
from selenium import webdriver
from selenium.webdriver.chrome.service import Service
from webdriver_manager.chrome import ChromeDriverManager

STATUS_FILE = os.path.join(os.path.dirname(__file__), "../storage/app/status.json")

def save_status(msg):
    with open(STATUS_FILE, "w", encoding="utf-8") as f:
        json.dump({"status": msg, "time": time.strftime("%Y-%m-%d %H:%M:%S")}, f)

args = sys.argv

options = webdriver.ChromeOptions()
options.add_experimental_option("detach", True)  # biar Chrome tetap kebuka

driver = webdriver.Chrome(service=Service(ChromeDriverManager().install()), options=options)

if len(args) > 1 and args[1] == "login-only":
    driver.get("https://sipp.bpjsketenagakerjaan.go.id")
    save_status("✅ Browser dibuka, silakan login manual di SIPP.")
    print("✅ Browser dibuka, silakan login manual...")
    while True:
        time.sleep(10)

elif len(args) > 1 and args[1] == "run-kpj":
    driver.get("https://sipp.bpjsketenagakerjaan.go.id")
    save_status("🚀 Proses KPJ dimulai...")
    print("🚀 Proses KPJ dimulai...")
    # lanjut proses automatisasi...
    time.sleep(30)  # simulasi proses
    save_status("✅ Proses KPJ selesai.")
    driver.quit()
