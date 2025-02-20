<?php
defined('BASEPATH') OR exit('No direct script access allowed');
//中文

$lang['website_alert'] = array(
  'pages' => array(
    'no_permission' => '您沒有訪問此頁面的權限，如有疑問請聯繫網站管理員，謝謝。'
  ),
  'list' => array(
    'no_data' => '找不到資料, 請直接與我們聯繫, 抱歉造成您的不便!',
  ),
  'login_check' => array(
    'no_captcha' => '驗證碼不存在，請再次輸入!',
    'incorrect_captcha' => '驗證碼錯誤，請再次輸入!',
    'incorrect_password' => '密碼輸入錯誤!',
    'not_exist' => '輸入的帳號不存在!',
  ),
  'login_by_cart' => array(
    'abnormal_operation' => '非正常操作!',
  ),
  'cart_list' => array(
    'no_product' => '尚未加入產品!',
  ),
  'cart_add' => array(
    'already_added' => '已有此商品加入購物車!',
    'successfully_added' => '加入購物車成功!',
  ),
  'cart_check' => array(
    'repeat_submit' => '請勿重複操作!',
    'validation_exception' => '驗證異常!',
  ),
  'cart_check_send_mail' => array(
    'inquiry_succeeded' => '詢問成功!',
    'error_occurred' => '發生錯誤, 請直接與我們聯繫, 抱歉造成您的不便!',
  ),
  'cart_del' => array(
    'delete_succeeded' => '刪除商品成功!',
  ),
  'register_check' => array(
    'no_captcha' => '驗證碼不存在，請再次輸入!',
    'incorrect_captcha' => '驗證碼錯誤，請再次輸入!',
    'register_failed' => '註冊會員失敗錯誤，請再試一次或聯絡網站管理員處理，謝謝!',
    'repeat_register' => '此帳號已重覆註冊，請換一個帳號再次嘗試!',
  ),
  'contact_us_check' => array(
    'repeat_submit' => '請勿重複操作!',
    'validation_exception' => '驗證異常!請聯絡網站管理員，謝謝!',
  ),
  'contact_us_check_send_mail' => array(
    'contact_successfully' => '聯絡成功!',
    'contact_failed' => '聯絡失敗，請再試一次或聯絡網站管理員處理，謝謝!',
  ),
  'questionnaire_permission' => array(
    'no_login' => '請先登入會員!',
    'no_questionnaire' => '查無此問卷!',
    'unopened' => '問卷尚未開放填寫!',
    'is_complete' => '已經填寫過此份問卷!',
    'is_instead' => '已經有人代替您填寫過此份問卷!',
    'expired' => '問卷填寫時間已經截止!',
  ),
  'questionnaire_check' => array(
    'completed' => '填寫完成!',
  ),
  'questionnaire_modify_check' => array(
    'modify_completed' => '修改完成!',
  ),
  'shopping' => array(
    'no_product' => '購物車尚未加入產品',
    'un_login' => '尚未登入(加入)會員，請先登入(加入)會員',
    'sold_out' => '商品缺貨中',    
    'shortage' => '商品庫存數量不足',
    'abnormal_operation' => '非正常操作!',
    'order_error' => '訂單異常', 
    'unfinished' => '您尚未完成訂單流程！',
    'delete_succeeded' => '刪除商品成功!',
  ),
  'member' => array(
    'modify_completed' => '會員資料修改成功!',
    'modify_failed' => '會員資料修改失敗，請再試一次或聯絡網站管理員!',
    'abnormal_operation' => '非正常操作!',
    'input_error' => '舊密碼輸入錯誤',
    'same_as_past' => '修改的密碼不得與舊密碼相同',
    'password_modify_completed' => '密碼修改成功!',
    'password_modify_failed' => '密碼修改失敗，請再試一次或聯絡網站管理員!',
  ),
  'error_process' => array(
    'csrf_expired' => '表單有效期間已過，請重新進行操作'
  )
);