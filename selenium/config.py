import os

BASE_URL = os.getenv("UNIPORTAL_BASE_URL", "http://127.0.0.1:8001")
LOGIN_URL = f"{BASE_URL}/login"
DASHBOARD_URL = f"{BASE_URL}/dashboard"
CERT_URL = f"{BASE_URL}/certificates"
LOGOUT_URL = f"{BASE_URL}/logout"

# 2 tai khoan sinh vien tu ImportedStudentSeeder (mat khau mac dinh: Lab@12345)
SV1 = {
    "username": "030240240021",
    "email": "030240240021@stl.test",
    "password": "Lab@12345",
}
SV2 = {
    "username": "030240240026",
    "email": "030240240026@stl.test",
    "password": "Lab@12345",
}

SCREENSHOT_DIR = os.path.join(os.path.dirname(__file__), "screenshots")
os.makedirs(SCREENSHOT_DIR, exist_ok=True)