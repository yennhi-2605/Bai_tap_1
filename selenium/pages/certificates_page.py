from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import Select
from pages.base_page import BasePage
from config import CERT_URL


class CertificatesPage(BasePage):
    FORM = (By.CSS_SELECTOR, "[data-testid='certificate-request-form']")
    STUDENT_CODE = (By.CSS_SELECTOR, "[data-testid='student-code']")
    STUDENT_NAME = (By.CSS_SELECTOR, "[data-testid='student-name']")
    CERT_TYPE = (By.CSS_SELECTOR, "[data-testid='certificate-type']")
    PURPOSE = (By.CSS_SELECTOR, "[data-testid='purpose']")
    OTHER_PURPOSE = (By.CSS_SELECTOR, "[data-testid='other-purpose']")
    OTHER_FIELD_WRAP = (By.ID, "other-purpose-field")
    QUANTITY = (By.CSS_SELECTOR, "[data-testid='quantity']")
    CONTACT_EMAIL = (By.CSS_SELECTOR, "[data-testid='contact-email']")
    DELIVERY_OFFICE = (By.CSS_SELECTOR, "[data-testid='delivery-office']")
    DELIVERY_EMAIL = (By.CSS_SELECTOR, "[data-testid='delivery-email']")
    CONFIRM = (By.CSS_SELECTOR, "[data-testid='confirm-information']")
    SUBMIT = (By.CSS_SELECTOR, "[data-testid='submit-request']")
    RESET = (By.CSS_SELECTOR, "[data-testid='reset-form']")

    SUCCESS_BANNER = (By.CSS_SELECTOR, "[data-testid='success-message']")
    ERROR_BANNER = (By.CSS_SELECTOR, "[data-testid='error-message']")

    FIELD_ERRORS = {
        "certificate_type": (By.CSS_SELECTOR, "[data-testid='certificate-type-error']"),
        "purpose": (By.CSS_SELECTOR, "[data-testid='purpose-error']"),
        "other_purpose": (By.CSS_SELECTOR, "[data-testid='other-purpose-error']"),
        "quantity": (By.CSS_SELECTOR, "[data-testid='quantity-error']"),
        "contact_email": (By.CSS_SELECTOR, "[data-testid='contact-email-error']"),
        "delivery_method": (By.CSS_SELECTOR, "[data-testid='delivery-method-error']"),
        "confirm_information": (By.CSS_SELECTOR, "[data-testid='confirm-information-error']"),
    }

    TABLE = (By.CSS_SELECTOR, "[data-testid='request-history-table']")
    ROWS = (By.CSS_SELECTOR, "[data-testid='request-row']")
    EMPTY_MSG = (By.CSS_SELECTOR, "[data-testid='history-empty-message']")

    CANCEL_BTN_REL = (By.CSS_SELECTOR, "[data-testid='cancel-request-button']")
    MODAL = (By.CSS_SELECTOR, "[data-testid='cancel-confirmation-modal']")
    DISMISS_CANCEL = (By.CSS_SELECTOR, "[data-testid='dismiss-cancel-button']")
    CONFIRM_CANCEL = (By.CSS_SELECTOR, "[data-testid='confirm-cancel-button']")

    def load(self):
        self.open(CERT_URL)
        self.find(self.FORM)
        return self

    def get_type_label(self, value):
        sel = Select(self.find(self.CERT_TYPE))
        for opt in sel.options:
            if opt.get_attribute("value") == value:
                return opt.text.strip()
        return value

    def select_type(self, value):
        Select(self.find(self.CERT_TYPE)).select_by_value(value)

    def select_purpose(self, value):
        Select(self.find(self.PURPOSE)).select_by_value(value)

    def set_other_purpose(self, text):
        el = self.find_visible(self.OTHER_PURPOSE)
        el.clear()
        if text:
            el.send_keys(text)

    def set_quantity(self, value):
        el = self.find(self.QUANTITY)
        el.clear()
        if value is not None and value != "":
            el.send_keys(str(value))

    def set_email(self, email):
        el = self.find(self.CONTACT_EMAIL)
        el.clear()
        if email is not None and email != "":
            el.send_keys(email)

    def select_delivery(self, method):
        if method == "office":
            self.safe_click(self.find(self.DELIVERY_OFFICE))
        elif method == "email":
            self.safe_click(self.find(self.DELIVERY_EMAIL))

    def set_confirm(self, checked=True):
        el = self.find(self.CONFIRM)
        if el.is_selected() != checked:
            self.safe_click(el)

    def fill_form(
        self,
        cert_type=None,
        purpose=None,
        other_purpose=None,
        quantity="1",
        email=None,
        clear_email=False,
        delivery=None,
        confirm=True,
    ):
        if cert_type is not None:
            self.select_type(cert_type)
        if purpose is not None:
            self.select_purpose(purpose)
        if other_purpose is not None:
            self.set_other_purpose(other_purpose)
        if quantity is not None:
            self.set_quantity(quantity)
        else:
            self.find(self.QUANTITY).clear()
        if clear_email:
            self.find(self.CONTACT_EMAIL).clear()
        elif email is not None:
            self.set_email(email)
        if delivery is not None:
            self.select_delivery(delivery)
        self.set_confirm(confirm)

    def submit(self):
        self.click(self.SUBMIT)

    def reset(self):
        self.click(self.RESET)

    def get_banner(self, locator):
        if self.exists(locator):
            el = self.driver.find_element(*locator)
            return el.get_attribute("data-code") or "", el.text.strip()
        return "", ""

    def get_success_banner(self):
        return self.get_banner(self.SUCCESS_BANNER)

    def get_error_banner(self):
        return self.get_banner(self.ERROR_BANNER)

    def get_field_error(self, field_key):
        loc = self.FIELD_ERRORS[field_key]
        if self.exists(loc):
            el = self.driver.find_element(*loc)
            return el.get_attribute("data-code") or "", el.text.strip()
        return "", ""

    def get_rows(self):
        rows_data = []
        for row in self.find_all(self.ROWS):
            cancel_btns = row.find_elements(*self.CANCEL_BTN_REL)
            rows_data.append({
                "element": row,
                "id": int(row.get_attribute("data-request-id")),
                "code": row.get_attribute("data-request-code") or "",
                "status": row.get_attribute("data-status") or "",
                "cert_type": row.find_element(By.CSS_SELECTOR, "[data-testid='request-certificate-type']").text.strip(),
                "purpose": row.find_element(By.CSS_SELECTOR, "[data-testid='request-purpose']").text.strip(),
                "quantity": row.find_element(By.CSS_SELECTOR, "[data-testid='request-quantity']").text.strip(),
                "email": row.find_element(By.CSS_SELECTOR, "[data-testid='request-contact-email']").text.strip(),
                "delivery": row.find_element(By.CSS_SELECTOR, "[data-testid='request-delivery-method']").text.strip(),
                "created_at": row.find_element(By.CSS_SELECTOR, "[data-testid='request-created-at']").text.strip(),
                "status_label": row.find_element(By.CSS_SELECTOR, "[data-testid='request-status']").text.strip(),
                "cancel_url": cancel_btns[0].get_attribute("data-cancel-url") if cancel_btns else None,
                "cancel_btn": cancel_btns[0] if cancel_btns else None,
            })
        return rows_data

    def find_pending_row(self, cert_type_value):
        label = self.get_type_label(cert_type_value)
        for r in self.get_rows():
            if r["status"] == "pending" and r["cert_type"] == label:
                return r
        return None

    def cancel_pending_if_exists(self, cert_type_value):
        row = self.find_pending_row(cert_type_value)
        if row and row["cancel_btn"]:
            self.safe_click(row["cancel_btn"])
            self.find_visible(self.MODAL)
            self.click(self.CONFIRM_CANCEL)
            return True
        return False