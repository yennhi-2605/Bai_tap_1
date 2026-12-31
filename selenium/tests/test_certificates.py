import re
from concurrent.futures import ThreadPoolExecutor
from datetime import datetime
import pytest
import requests
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import Select, WebDriverWait
from pages.login_page import LoginPage
from pages.certificates_page import CertificatesPage
from config import CERT_URL, SV1, SV2
from conftest import (
    create_http_session,
    ensure_clean_pending_http,
    extract_banner_code,
    extract_csrf,
)


def login_sv(driver, account):
    lp = LoginPage(driver)
    lp.login(account["username"], account["password"])
    assert lp.wait_url_contains("/dashboard")


def _clone_session(base_sess):
    s = requests.Session()
    s.cookies.update(base_sess.cookies.get_dict())
    return s


def test_tc_ce_01_guest_redirected(driver):
    driver.get(CERT_URL)
    assert "/login" in driver.current_url


def test_tc_ce_02_default_state_and_reset(driver):
    login_sv(driver, SV1)
    page = CertificatesPage(driver).load()
    sc = page.find(page.STUDENT_CODE)
    sn = page.find(page.STUDENT_NAME)
    assert sc.get_attribute("readonly") is not None
    assert sn.get_attribute("readonly") is not None
    assert sc.get_attribute("value") == SV1["username"]
    assert Select(page.find(page.CERT_TYPE)).first_selected_option.get_attribute("value") == ""
    assert Select(page.find(page.PURPOSE)).first_selected_option.get_attribute("value") == ""
    assert page.find(page.OTHER_FIELD_WRAP).get_attribute("hidden") is not None
    assert not page.find(page.OTHER_PURPOSE).is_enabled()
    assert page.find(page.QUANTITY).get_attribute("value") == ""
    assert page.find(page.CONTACT_EMAIL).get_attribute("value") == SV1["email"]
    assert not page.find(page.DELIVERY_OFFICE).is_selected()
    assert not page.find(page.DELIVERY_EMAIL).is_selected()
    assert not page.find(page.CONFIRM).is_selected()

    count_before = len(page.get_rows())
    page.fill_form(
        cert_type="enrollment",
        purpose="other",
        other_purpose="Noi dung tam kiem tra",
        quantity="3",
        delivery="office",
        confirm=True,
    )
    page.reset()
    assert Select(page.find(page.CERT_TYPE)).first_selected_option.get_attribute("value") == ""
    assert Select(page.find(page.PURPOSE)).first_selected_option.get_attribute("value") == ""
    assert page.find(page.OTHER_FIELD_WRAP).get_attribute("hidden") is not None
    assert not page.find(page.OTHER_PURPOSE).is_enabled()
    assert page.find(page.QUANTITY).get_attribute("value") == ""
    assert not page.find(page.DELIVERY_OFFICE).is_selected()
    assert not page.find(page.CONFIRM).is_selected()
    assert len(page.get_rows()) == count_before


def test_tc_ce_03_tampered_student_id_ignored():
    sess = create_http_session(SV1)
    ensure_clean_pending_http(sess, "enrollment")
    token = extract_csrf(sess.get(CERT_URL).text)
    resp = sess.post(
        CERT_URL,
        data={
            "_token": token,
            "student_id": "999999",
            "certificate_type": "enrollment",
            "purpose": "student_loan",
            "quantity": "1",
            "contact_email": SV1["email"],
            "delivery_method": "office",
            "confirm_information": "1",
        },
        allow_redirects=True,
    )
    assert extract_banner_code(resp.text, "success-message") == "CERT_REQUEST_CREATED"
    assert SV1["email"] in resp.text
    ensure_clean_pending_http(sess, "enrollment")


def test_tc_ce_04_create_valid_enrollment_qty_1_office(driver):
    sess = create_http_session(SV1)
    ensure_clean_pending_http(sess, "enrollment")
    login_sv(driver, SV1)
    page = CertificatesPage(driver).load()
    page.fill_form(
        cert_type="enrollment",
        purpose="student_loan",
        quantity="1",
        email=SV1["email"],
        delivery="office",
        confirm=True,
    )
    page.submit()
    code, msg = page.get_success_banner()
    assert code == "CERT_REQUEST_CREATED", f"code={code!r}, msg={msg!r}"
    row = page.find_pending_row("enrollment")
    assert row is not None and row["status_label"] == "Chờ xử lý"


def test_tc_ce_05_create_valid_transcript_other_10_unicode_qty_5_email(driver):
    sess = create_http_session(SV1)
    ensure_clean_pending_http(sess, "transcript")
    login_sv(driver, SV1)
    page = CertificatesPage(driver).load()
    text_10 = "Xác nhận ở"
    assert len(text_10) == 10 and len(text_10.encode("utf-8")) == 15
    page.fill_form(
        cert_type="transcript",
        purpose="other",
        other_purpose=text_10,
        quantity="5",
        email=SV1["email"],
        delivery="email",
        confirm=True,
    )
    page.submit()
    assert page.get_success_banner()[0] == "CERT_REQUEST_CREATED"
    row = page.find_pending_row("transcript")
    assert row is not None and row["quantity"] == "5" and text_10 in row["purpose"]


def test_tc_ce_06_create_valid_tuition_other_500_unicode_trimmed(driver):
    sess = create_http_session(SV1)
    ensure_clean_pending_http(sess, "tuition")
    login_sv(driver, SV1)
    page = CertificatesPage(driver).load()
    padded = "  " + ("ă" * 500) + "  "
    page.fill_form(
        cert_type="tuition",
        purpose="other",
        other_purpose=padded,
        quantity="1",
        email=SV1["email"],
        delivery="office",
        confirm=True,
    )
    page.submit()
    assert page.get_success_banner()[0] == "CERT_REQUEST_CREATED"


def test_tc_ce_07_switch_away_from_other_does_not_save_text(driver):
    sess = create_http_session(SV1)
    ensure_clean_pending_http(sess, "transcript")
    login_sv(driver, SV1)
    page = CertificatesPage(driver).load()
    secret_note = "Muc dich khac khong duoc luu 12345"
    page.select_type("transcript")
    page.select_purpose("other")
    page.set_other_purpose(secret_note)
    page.select_purpose("personal_file")
    page.set_quantity("1")
    page.select_delivery("office")
    page.set_confirm(True)
    page.submit()
    assert page.get_success_banner()[0] == "CERT_REQUEST_CREATED"
    row = page.find_pending_row("transcript")
    assert row is not None and secret_note not in row["purpose"]


def test_tc_ce_08_empty_all_6_required_fields(driver):
    login_sv(driver, SV1)
    page = CertificatesPage(driver).load()
    page.fill_form(
        cert_type=None,
        purpose=None,
        quantity=None,
        clear_email=True,
        delivery=None,
        confirm=False,
    )
    page.submit()
    assert page.get_field_error("certificate_type")[0] == "CERT_TYPE_REQUIRED"
    assert page.get_field_error("purpose")[0] == "CERT_PURPOSE_REQUIRED"
    assert page.get_field_error("quantity")[0] == "CERT_QUANTITY_REQUIRED"
    assert page.get_field_error("contact_email")[0] == "CERT_EMAIL_REQUIRED"
    assert page.get_field_error("delivery_method")[0] == "CERT_DELIVERY_REQUIRED"
    assert page.get_field_error("confirm_information")[0] == "CERT_CONFIRM_REQUIRED"


def test_tc_ce_09_missing_type_preserves_valid_inputs_incl_other(driver):
    login_sv(driver, SV1)
    page = CertificatesPage(driver).load()
    other_text = "Xin cấp bổ sung hồ sơ"
    page.fill_form(
        cert_type=None,
        purpose="other",
        other_purpose=other_text,
        quantity="3",
        email="giulai@stl.test",
        delivery="office",
        confirm=True,
    )
    page.submit()
    assert page.get_field_error("certificate_type")[0] == "CERT_TYPE_REQUIRED"
    assert Select(page.find(page.PURPOSE)).first_selected_option.get_attribute("value") == "other"
    assert page.find(page.OTHER_FIELD_WRAP).get_attribute("hidden") is None
    assert page.find(page.OTHER_PURPOSE).is_enabled()
    assert page.find(page.OTHER_PURPOSE).get_attribute("value") == other_text
    assert page.find(page.QUANTITY).get_attribute("value") == "3"
    assert page.find(page.CONTACT_EMAIL).get_attribute("value") == "giulai@stl.test"
    assert page.find(page.DELIVERY_OFFICE).is_selected()
    assert page.find(page.CONFIRM).is_selected()


@pytest.mark.parametrize("other_text", ["", "     "])
def test_tc_ce_10_other_purpose_empty_or_whitespace(driver, other_text):
    login_sv(driver, SV1)
    page = CertificatesPage(driver).load()
    page.fill_form(
        cert_type="transcript",
        purpose="other",
        other_purpose=other_text,
        quantity="1",
        delivery="email",
        confirm=True,
    )
    page.submit()
    assert page.get_field_error("other_purpose")[0] == "CERT_OTHER_PURPOSE_REQUIRED"


@pytest.mark.parametrize("other_text", ["  123456789  ", "a" * 501])
def test_tc_ce_11_other_purpose_length_out_of_bounds(driver, other_text):
    login_sv(driver, SV1)
    page = CertificatesPage(driver).load()
    page.fill_form(
        cert_type="transcript",
        purpose="other",
        other_purpose=other_text,
        quantity="1",
        delivery="email",
        confirm=True,
    )
    page.submit()
    assert page.get_field_error("other_purpose")[0] == "CERT_OTHER_PURPOSE_LENGTH"


@pytest.mark.parametrize("bad_qty", ["0", "6", "-1"])
def test_tc_ce_12_quantity_invalid_ui(driver, bad_qty):
    login_sv(driver, SV1)
    page = CertificatesPage(driver).load()
    page.fill_form(
        cert_type="tuition",
        purpose="personal_file",
        quantity=bad_qty,
        delivery="office",
        confirm=True,
    )
    page.submit()
    assert page.get_field_error("quantity")[0] == "CERT_QUANTITY_INVALID"


@pytest.mark.parametrize("bad_email", ["abc", "sv@", "@stl.test", "sv @stl.test"])
def test_tc_ce_13_email_invalid_ui(driver, bad_email):
    login_sv(driver, SV1)
    page = CertificatesPage(driver).load()
    page.fill_form(
        cert_type="tuition",
        purpose="personal_file",
        quantity="1",
        email=bad_email,
        delivery="office",
        confirm=True,
    )
    page.submit()
    assert page.get_field_error("contact_email")[0] == "CERT_EMAIL_INVALID"


@pytest.mark.parametrize("bad_qty", ["1.5", "abc"])
def test_tc_ce_14_invalid_enums_and_non_int_qty_http(bad_qty):
    sess = create_http_session(SV1)
    token = extract_csrf(sess.get(CERT_URL).text)
    resp = sess.post(
        CERT_URL,
        data={
            "_token": token,
            "certificate_type": "unknown_type",
            "purpose": "invalid_purpose",
            "quantity": bad_qty,
            "contact_email": SV1["email"],
            "delivery_method": "post_office",
            "confirm_information": "1",
        },
        allow_redirects=True,
    )
    assert extract_banner_code(resp.text, "certificate-type-error") == "CERT_TYPE_INVALID"
    assert extract_banner_code(resp.text, "purpose-error") == "CERT_PURPOSE_INVALID"
    assert extract_banner_code(resp.text, "delivery-method-error") == "CERT_DELIVERY_INVALID"
    assert extract_banner_code(resp.text, "quantity-error") == "CERT_QUANTITY_INVALID"


def test_tc_ce_15_duplicate_pending_and_allow_different_type(driver):
    sess = create_http_session(SV1)
    ensure_clean_pending_http(sess, "enrollment")
    ensure_clean_pending_http(sess, "tuition")
    login_sv(driver, SV1)
    page = CertificatesPage(driver).load()
    page.fill_form(cert_type="enrollment", purpose="student_loan", quantity="1", delivery="office", confirm=True)
    page.submit()
    assert page.get_success_banner()[0] == "CERT_REQUEST_CREATED"

    page.fill_form(cert_type="enrollment", purpose="student_loan", quantity="1", delivery="office", confirm=True)
    page.submit()
    assert page.get_error_banner()[0] == "CERT_REQUEST_DUPLICATE"

    page.fill_form(cert_type="tuition", purpose="employment", quantity="1", delivery="email", confirm=True)
    page.submit()
    assert page.get_success_banner()[0] == "CERT_REQUEST_CREATED"


def test_tc_ce_16_concurrent_duplicate_requests():
    import threading
    sessions = [create_http_session(SV1) for _ in range(3)]
    ensure_clean_pending_http(sessions[0], "transcript")
    before_n = len(re.findall(r'data-cancel-url="[^"]+"', sessions[0].get(CERT_URL).text))
    tokens = [extract_csrf(s.get(CERT_URL).text) for s in sessions]
    barrier = threading.Barrier(3)

    def send_once(i):
        payload = {
            "_token": tokens[i],
            "certificate_type": "transcript",
            "purpose": "employment",
            "quantity": "1",
            "contact_email": SV1["email"],
            "delivery_method": "office",
            "confirm_information": "1",
        }
        barrier.wait(timeout=10)
        return sessions[i].post(CERT_URL, data=payload, allow_redirects=True).text

    with ThreadPoolExecutor(max_workers=3) as pool:
        pages = list(pool.map(send_once, range(3)))

    created = sum(extract_banner_code(p, "success-message") == "CERT_REQUEST_CREATED" for p in pages)
    duped = sum(extract_banner_code(p, "error-message") == "CERT_REQUEST_DUPLICATE" for p in pages)
    after_n = len(re.findall(r'data-cancel-url="[^"]+"', sessions[0].get(CERT_URL).text))
    assert after_n - before_n == 1, f"Ky vong tao 1 ban ghi pending, thuc te delta={after_n - before_n}"
    assert created == 1, f"Ky vong 1 thanh cong, thuc te created={created}, duped={duped}"
    assert duped == 2, f"Ky vong 2 trung lap, thuc te created={created}, duped={duped}"


def test_tc_ce_17_history_isolation_columns_and_order(driver):
    s2 = create_http_session(SV2)
    ensure_clean_pending_http(s2, "enrollment")
    t2 = extract_csrf(s2.get(CERT_URL).text)
    r2 = s2.post(
        CERT_URL,
        data={
            "_token": t2,
            "certificate_type": "enrollment",
            "purpose": "student_loan",
            "quantity": "1",
            "contact_email": SV2["email"],
            "delivery_method": "office",
            "confirm_information": "1",
        },
        allow_redirects=True,
    )
    sv2_codes = set(re.findall(r'data-request-code="([^"]+)"', r2.text))
    assert len(sv2_codes) >= 1

    s1 = create_http_session(SV1)
    html1 = s1.get(CERT_URL).text
    if len(re.findall(r'data-testid="request-row"', html1)) < 2:
        t1 = extract_csrf(html1)
        for ctype in ("enrollment", "tuition"):
            ensure_clean_pending_http(s1, ctype)
            s1.post(
                CERT_URL,
                data={
                    "_token": t1,
                    "certificate_type": ctype,
                    "purpose": "student_loan",
                    "quantity": "1",
                    "contact_email": SV1["email"],
                    "delivery_method": "office",
                    "confirm_information": "1",
                },
                allow_redirects=True,
            )

    login_sv(driver, SV1)
    page = CertificatesPage(driver).load()
    rows = page.get_rows()
    assert len(rows) >= 2
    sv1_codes = {r["code"] for r in rows}
    assert sv1_codes.isdisjoint(sv2_codes), f"Lo du lieu SV2 sang SV1: {sv1_codes & sv2_codes}"
    for r in rows:
        for k in ["code", "cert_type", "purpose", "quantity", "email", "delivery", "created_at", "status_label"]:
            assert r[k] != "", f"Thieu cot {k} tren dong {r['code']}"

    sort_keys = [(datetime.strptime(r["created_at"], "%d/%m/%Y %H:%M"), r["id"]) for r in rows]
    assert sort_keys == sorted(sort_keys, reverse=True), f"Thu tu chua giam dan: {sort_keys}"


def test_tc_ce_18_cancel_lifecycle_and_reapply(driver):
    sess = create_http_session(SV1)
    ensure_clean_pending_http(sess, "enrollment")
    login_sv(driver, SV1)
    page = CertificatesPage(driver).load()
    page.fill_form(cert_type="enrollment", purpose="student_loan", quantity="1", delivery="office", confirm=True)
    page.submit()
    assert page.get_success_banner()[0] == "CERT_REQUEST_CREATED"
    row = page.find_pending_row("enrollment")
    assert row is not None
    old_id = row["id"]

    page.safe_click(row["cancel_btn"])
    page.find_visible(page.MODAL)
    page.click(page.DISMISS_CANCEL)
    assert page.find(page.MODAL).get_attribute("open") is None
    still_pending = page.find_pending_row("enrollment")
    assert still_pending is not None and still_pending["id"] == old_id

    page.safe_click(still_pending["cancel_btn"])
    old_modal = page.find_visible(page.MODAL)
    page.click(page.CONFIRM_CANCEL)
    WebDriverWait(driver, 10).until(EC.staleness_of(old_modal))
    assert page.get_success_banner()[0] == "CERT_REQUEST_CANCELLED"
    old_rows = [r for r in page.get_rows() if r["id"] == old_id]
    assert len(old_rows) == 1 and old_rows[0]["status"] == "cancelled"

    page.fill_form(cert_type="enrollment", purpose="employment", quantity="1", delivery="email", confirm=True)
    old_banner = page.find(page.SUCCESS_BANNER)
    page.submit()
    WebDriverWait(driver, 10).until(EC.staleness_of(old_banner))
    assert page.get_success_banner()[0] == "CERT_REQUEST_CREATED"
    new_row = page.find_pending_row("enrollment")
    assert new_row is not None and new_row["id"] != old_id


def test_tc_ce_19_cancel_non_pending_not_allowed():
    sess = create_http_session(SV1)
    ensure_clean_pending_http(sess, "tuition")
    token = extract_csrf(sess.get(CERT_URL).text)
    created_html = sess.post(
        CERT_URL,
        data={
            "_token": token,
            "certificate_type": "tuition",
            "purpose": "personal_file",
            "quantity": "1",
            "contact_email": SV1["email"],
            "delivery_method": "office",
            "confirm_information": "1",
        },
        allow_redirects=True,
    ).text
    m = re.search(r'data-cancel-url="([^"]+)"', created_html)
    assert m, "Khong tim thay cancel URL"
    cancel_url = m.group(1)

    sess.post(cancel_url, data={"_token": token, "_method": "DELETE"}, allow_redirects=True)
    resp2 = sess.post(cancel_url, data={"_token": token, "_method": "DELETE"}, allow_redirects=True)
    assert extract_banner_code(resp2.text, "error-message") == "CERT_CANCEL_NOT_ALLOWED"


def test_tc_ce_20_cancel_other_student_request_404():
    s2 = create_http_session(SV2)
    ensure_clean_pending_http(s2, "tuition")
    t2 = extract_csrf(s2.get(CERT_URL).text)
    html2 = s2.post(
        CERT_URL,
        data={
            "_token": t2,
            "certificate_type": "tuition",
            "purpose": "personal_file",
            "quantity": "1",
            "contact_email": SV2["email"],
            "delivery_method": "office",
            "confirm_information": "1",
        },
        allow_redirects=True,
    ).text
    m = re.search(r'data-cancel-url="([^"]+)"', html2)
    assert m, "Khong tao duoc yeu cau cua SV2"
    sv2_cancel_url = m.group(1)

    s1 = create_http_session(SV1)
    t1 = extract_csrf(s1.get(CERT_URL).text)
    resp = s1.post(sv2_cancel_url, data={"_token": t1, "_method": "DELETE"}, allow_redirects=False)
    assert resp.status_code == 404, f"Ky vong HTTP 404, thuc te: {resp.status_code}"
    ensure_clean_pending_http(s2, "tuition")