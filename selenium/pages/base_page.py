from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.common.exceptions import TimeoutException


class BasePage:
    def __init__(self, driver, timeout=6):
        self.driver = driver
        self.wait = WebDriverWait(driver, timeout)

    def open(self, url):
        self.driver.get(url)

    def find(self, locator):
        return self.wait.until(EC.presence_of_element_located(locator))

    def find_visible(self, locator):
        return self.wait.until(EC.visibility_of_element_located(locator))

    def find_all(self, locator):
        return self.driver.find_elements(*locator)

    def click(self, locator):
        el = self.wait.until(EC.element_to_be_clickable(locator))
        self.safe_click(el)

    def type_text(self, locator, text):
        el = self.find_visible(locator)
        el.clear()
        if text:
            el.send_keys(text)

    def exists(self, locator):
        return len(self.driver.find_elements(*locator)) > 0

    def wait_url_contains(self, part, timeout=6):
        try:
            WebDriverWait(self.driver, timeout).until(EC.url_contains(part))
            return True
        except TimeoutException:
            return False

    def safe_click(self, target):
        el = target if hasattr(target, "tag_name") else self.find(target)
        self.driver.execute_script("arguments[0].scrollIntoView({block: 'center', inline: 'center', behavior: 'instant'});", el)
        el.click()
