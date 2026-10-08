
import os, uuid, pytest
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

BASE = os.environ.get('BASE_URL', 'http://localhost:8000')

@pytest.fixture
def drv():
    d = webdriver.Chrome(); d.implicitly_wait(3)
    yield d
    d.quit()

def register(d, name):
    d.get(BASE + '/login.php?tab=register')
    d.find_element(By.NAME, 'username').send_keys(name)
    d.find_element(By.NAME, 'email').send_keys(name + '@mail.com')
    d.find_element(By.NAME, 'password').send_keys('123456')
    d.find_element(By.NAME, 'password2').send_keys('123456')
    d.find_element(By.CSS_SELECTOR, 'main .btn').click()

def test_register_success(drv):                     # ST-10
    register(drv, 'u' + uuid.uuid4().hex[:8])
    assert 'Đăng ký thành công' in drv.page_source

def test_login_wrong_password(drv):                 # ST-11
    drv.get(BASE + '/login.php')
    drv.find_element(By.NAME, 'username').send_keys('khong_ton_tai')
    drv.find_element(By.NAME, 'password').send_keys('saimatkhau')
    drv.find_element(By.CSS_SELECTOR, 'main .btn').click()
    assert 'Sai tên đăng nhập hoặc mật khẩu' in drv.page_source

def test_add_to_cart_updates_badge(drv):            # IT-12
    register(drv, 'u' + uuid.uuid4().hex[:8])
    drv.get(BASE + '/index.php')
    drv.find_element(By.CSS_SELECTOR, '.card .btn').click()
    WebDriverWait(drv, 5).until(EC.text_to_be_present_in_element((By.ID, 'cartn'), '1'))

def test_checkout_cod(drv):                         # ST-14
    register(drv, 'u' + uuid.uuid4().hex[:8])
    drv.get(BASE + '/index.php')
    drv.find_element(By.CSS_SELECTOR, '.card .btn').click()
    WebDriverWait(drv, 5).until(EC.text_to_be_present_in_element((By.ID, 'cartn'), '1'))
    drv.get(BASE + '/checkout.php')
    drv.find_element(By.NAME, 'fullname').send_keys('Nguyễn Văn A')
    drv.find_element(By.NAME, 'phone').send_keys('0912345678')
    drv.find_element(By.NAME, 'address').send_keys('1 Đường ABC, Hà Nội')
    drv.find_element(By.CSS_SELECTOR, '.summary .btn').click()
    assert 'orders.php' in drv.current_url and 'Đặt hàng thành công' in drv.page_source
