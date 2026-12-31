import os
import re
import shutil
import tempfile
import pytest
import requests
from selenium import webdriver
from selenium.webdriver.chrome.options import Options
from config import LOGIN_URL, CERT_URL, SCREENSHOT_DIR


@pytest.fixture
def driver(request):
    options = Options()
    # Bo comment dong duoi neu muon chay an trinh duyet
    # options.add_argument("--headless=new")
    options.add_argument("--window-size=1366,768")
    options.add_argument("--no-first-run")
    options.add_argument("--no-default-browser-check")
    drv = webdriver.Chrome(options=options)
    drv.implicitly_wait(2)
    yield drv
    safe_name = re.sub(r"[^a-zA-Z0-9_.-]+", "_", request.node.name)
    try:
        drv.save_screenshot(os.path.join(SCREENSHOT_DIR, f"{safe_name}.png"))
    except Exception:
        pass
    drv.quit()


@pytest.fixture
def profile_dir():
    path = tempfile.mkdtemp(prefix="uniportal_chrome_")
    yield path
    shutil.rmtree(path, ignore_errors=True)


def extract_csrf(html):
    m = re.search(r'name="_token"\s+value="([^"]+)"', html)
    return m.group(1) if m else ""


def extract_banner_code(html, testid):
    pattern = rf'data-testid="{re.escape(testid)}"[^>]*data-code="([^"]*)"'
    m = re.search(pattern, html)
    if m:
        return m.group(1)
    pattern_alt = rf'data-code="([^"]*)"[^>]*data-testid="{re.escape(testid)}"'
    m2 = re.search(pattern_alt, html)
    return m2.group(1) if m2 else ""


def create_http_session(account):
    sess = requests.Session()
    login_html = sess.get(LOGIN_URL).text
    token = extract_csrf(login_html)
    resp = sess.post(
        LOGIN_URL,
        data={"_token": token, "login": account["username"], "password": account["password"]},
        allow_redirects=True,
    )
    assert "/dashboard" in resp.url, f"Khong dang nhap duoc bang requests cho {account['username']} (url={resp.url})"
    return sess


def ensure_clean_pending_http(sess, cert_type_value):
    html = sess.get(CERT_URL).text
    token = extract_csrf(html)
    label_match = re.search(
        rf'<option\s+value="{re.escape(cert_type_value)}"[^>]*>([^<]+)</option>',
        html,
    )
    if not label_match:
        return
    label = label_match.group(1).strip()
    rows = re.findall(r'<tr[^>]*data-testid="request-row"[^>]*>.*?</tr>', html, flags=re.S)
    for row in rows:
        if 'data-status="pending"' in row and label in row:
            cancel_m = re.search(r'data-cancel-url="([^"]+)"', row)
            if cancel_m:
                sess.post(
                    cancel_m.group(1),
                    data={"_token": token, "_method": "DELETE"},
                    allow_redirects=True,
                )