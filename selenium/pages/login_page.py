from selenium.webdriver.common.by import By
from selenium.webdriver.common.keys import Keys
from pages.base_page import BasePage
from config import LOGIN_URL


class LoginPage(BasePage):
    FORM = (By.CSS_SELECTOR, "[data-testid='login-form']")
    USERNAME = (By.CSS_SELECTOR, "[data-testid='login-username']")
    PASSWORD = (By.CSS_SELECTOR, "[data-testid='login-password']")
    REMEMBER = (By.CSS_SELECTOR, "input[name='remember']")
    SUBMIT = (By.CSS_SELECTOR, "[data-testid='login-submit']")
    ERROR = (By.CSS_SELECTOR, "[data-testid='login-error']")
    NOTICE = (By.CSS_SELECTOR, "[data-testid='login-notice']")
    LOGOUT_BTN = (By.CSS_SELECTOR, "form[action*='logout'] button[type='submit'], [data-testid='logout-button']")

    def load(self):
        self.open(LOGIN_URL)
        self.find(self.FORM)
        return self

    def login(self, identifier="", password="", remember=False, use_enter=False):
        self.load()
        u_el = self.find(self.USERNAME)
        p_el = self.find(self.PASSWORD)
        r_el = self.find(self.REMEMBER)

        u_el.clear()
        if identifier:
            u_el.send_keys(identifier)
        p_el.clear()
        if password:
            p_el.send_keys(password)
        if r_el.is_selected() != remember:
            r_el.click()

        if use_enter:
            p_el.send_keys(Keys.RETURN)
        else:
            self.click(self.SUBMIT)

    def get_error_text(self):
        if self.exists(self.ERROR):
            return self.driver.find_element(*self.ERROR).text.strip()
        return ""

    def get_password_input_type(self):
        return self.find(self.PASSWORD).get_attribute("type")

    def logout(self):
        btns = self.find_all(self.LOGOUT_BTN)
        if btns:
            btns[0].click()
            self.wait_url_contains("/login")
            return True
        return False