import pytest
from selenium import webdriver
from selenium.webdriver.chrome.options import Options
from pages.login_page import LoginPage
from config import DASHBOARD_URL, SV1


def test_tc_lg_01_valid_username_button(driver):
    page = LoginPage(driver)
    page.load()
    assert page.get_password_input_type() == "password"
    page.login(SV1["username"], SV1["password"], remember=False, use_enter=False)
    assert page.wait_url_contains("/dashboard"), f"Khong chuyen toi /dashboard: {driver.current_url}"


def test_tc_lg_02_valid_email_enter(driver):
    page = LoginPage(driver)
    page.login(SV1["email"], SV1["password"], remember=False, use_enter=True)
    assert page.wait_url_contains("/dashboard"), f"Dang nhap bang email + Enter that bai: {driver.current_url}"


def test_tc_lg_03_empty_both(driver):
    page = LoginPage(driver)
    page.login("", "")
    assert "/login" in driver.current_url
    err = page.get_error_text()
    print(f"\n[TC-LG-03 thuc te]: {err!r}")
    assert (
        "Vui lòng nhập thông tin username" in err
        or "Vui lòng nhập thông tin password" in err
    ), f"Khong thay thong bao thieu du lieu: {err!r}"


def test_tc_lg_04_empty_username(driver):
    page = LoginPage(driver)
    page.login("", SV1["password"])
    assert "/login" in driver.current_url
    assert "Vui lòng nhập thông tin username" in page.get_error_text()


def test_tc_lg_05_empty_password(driver):
    page = LoginPage(driver)
    page.login(SV1["username"], "")
    assert "/login" in driver.current_url
    assert "Vui lòng nhập thông tin password" in page.get_error_text()


@pytest.mark.parametrize("bad_login", ["a", "u" * 50, "a" * 38 + "@example.com"])
def test_tc_lg_06_login_valid_length_boundaries(driver, bad_login):
    page = LoginPage(driver)
    page.login(bad_login, SV1["password"])
    assert "/login" in driver.current_url
    err = page.get_error_text()
    assert "Vui lòng nhập" not in err
    assert "nhiều nhất 50" not in err
    assert err == "Thông tin đăng nhập không hợp lệ.", f"Sai thong bao cho {bad_login!r}: {err!r}"


@pytest.mark.parametrize("bad_login", ["u" * 51, "a" * 39 + "@example.com"])
def test_tc_lg_07_login_over_max_length(driver, bad_login):
    page = LoginPage(driver)
    page.login(bad_login, SV1["password"])
    assert "/login" in driver.current_url
    assert "Username có nhiều nhất 50 ký tự" in page.get_error_text()


@pytest.mark.parametrize("bad_pw", ["p", "p" * 50])
def test_tc_lg_08_password_valid_length_boundaries(driver, bad_pw):
    page = LoginPage(driver)
    page.login(SV1["username"], bad_pw)
    assert "/login" in driver.current_url
    err = page.get_error_text()
    assert "Vui lòng nhập" not in err
    assert "nhiều nhất 50" not in err
    assert err == "Thông tin đăng nhập không hợp lệ.", f"Sai thong bao cho len={len(bad_pw)}: {err!r}"
    assert page.get_password_input_type() == "password"
    assert page.find(page.PASSWORD).get_attribute("value") in ("", None)
    assert "password=" not in driver.current_url
    if len(bad_pw) > 1:
        assert bad_pw not in driver.current_url
        assert bad_pw not in driver.page_source


def test_tc_lg_09_password_51_chars(driver):
    bad_pw = "p" * 51
    page = LoginPage(driver)
    page.login(SV1["username"], bad_pw)
    assert "/login" in driver.current_url
    assert "Password có nhiều nhất 50 ký tự" in page.get_error_text()
    assert bad_pw not in driver.current_url
    assert bad_pw not in driver.page_source


def _open_chrome_with_profile(profile_dir):
    opts = Options()
    opts.add_argument(f"--user-data-dir={profile_dir}")
    opts.add_argument("--no-first-run")
    opts.add_argument("--no-default-browser-check")
    opts.add_argument("--window-size=1366,768")
    drv = webdriver.Chrome(options=opts)
    drv.implicitly_wait(2)
    return drv


def test_tc_lg_10_remember_me_persists_after_restart(profile_dir):
    d1 = _open_chrome_with_profile(profile_dir)
    try:
        p1 = LoginPage(d1)
        p1.login(SV1["username"], SV1["password"], remember=True)
        assert p1.wait_url_contains("/dashboard")
    finally:
        d1.quit()

    d2 = _open_chrome_with_profile(profile_dir)
    try:
        d2.get(DASHBOARD_URL)
        assert "/dashboard" in d2.current_url, f"Phien khong duoc giu lai: {d2.current_url}"
    finally:
        d2.quit()


def test_tc_lg_11_remember_me_cleared_after_logout(profile_dir):
    d1 = _open_chrome_with_profile(profile_dir)
    try:
        p1 = LoginPage(d1)
        p1.login(SV1["username"], SV1["password"], remember=True)
        assert p1.wait_url_contains("/dashboard")
        assert p1.logout(), "Khong tim thay nut dang xuat"
    finally:
        d1.quit()

    d2 = _open_chrome_with_profile(profile_dir)
    try:
        d2.get(DASHBOARD_URL)
        assert "/login" in d2.current_url, f"Sau dang xuat van vao duoc /dashboard: {d2.current_url}"
    finally:
        d2.quit()


def test_tc_lg_12_no_remember_me_not_persisted(profile_dir):
    d1 = _open_chrome_with_profile(profile_dir)
    try:
        p1 = LoginPage(d1)
        p1.login(SV1["username"], SV1["password"], remember=False)
        assert p1.wait_url_contains("/dashboard")
        remember_cookies = [c for c in d1.get_cookies() if c["name"].startswith("remember_")]
        assert len(remember_cookies) == 0, f"Khong tick ghi nho nhung van co cookie: {remember_cookies}"
    finally:
        d1.quit()

    d2 = _open_chrome_with_profile(profile_dir)
    try:
        d2.get(DASHBOARD_URL)
        assert "/login" in d2.current_url, f"Khong ghi nho nhung van giu phien: {d2.current_url}"
    finally:
        d2.quit()