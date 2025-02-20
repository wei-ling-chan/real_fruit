<?php
defined('BASEPATH') OR exit('No direct script access allowed');
//中文

$lang['website_alert'] = array(
  'pages' => array(
    'no_permission' => '您没有访问此页面的权限，如有疑问请联系网站管理员，谢谢。'
  ),
  'login_check' => array(
    'no_captcha' => '验证码不存在，请再次输入!',
    'incorrect_captcha' => '验证码错误，请再次输入!',
    'incorrect_password' => '密码输入错误!',
    'not_exist' => '输入的帐号不存在!',
  ),
  'login_by_cart' => array(
    'abnormal_operation' => '非正常操作!',
  ),
  'cart_list' => array(
    'no_product' => '尚未加入产品!',
  ),
  'cart_add' => array(
    'already_added' => '已有此商品加入购物车!',
    'successfully_added' => '加入购物车成功!',
  ),
  'cart_check' => array(
    'repeat_submit' => '请勿重复操作!',
    'validation_exception' => '验证异常!',
  ),
  'cart_check_send_mail' => array(
    'inquiry_succeeded' => '询问成功!',
    'error_occurred' => '发生错误, 请直接与我们联系, 抱歉造成您的不便!',
  ),
  'cart_del' => array(
    'delete_succeeded' => '删除商品成功!',
  ),
  'register_check' => array(
    'no_captcha' => '验证码不存在，请再次输入!',
    'incorrect_captcha' => '验证码错误，请再次输入!',
    'register_failed' => '注册会员失败错误，请再试一次或联络网站管理员处理，谢谢!',
    'repeat_register' => '此帐号已重覆注册，请换一个帐号再次尝试!',
  ),
  'contact_us_check' => array(
    'repeat_submit' => '请勿重复操作!',
    'validation_exception' => '验证异常!请联络网站管理员，谢谢!',
  ),
  'contact_us_check_send_mail' => array(
    'contact_successfully' => '联络成功!',
    'contact_failed' => '联络失败，请再试一次或联络网站管理员处理，谢谢!',
  ),
  'questionnaire_permission' => array(
    'no_login' => '请先登入会员!',
    'no_questionnaire' => '查无此问卷!',
    'unopened' => '问卷尚未开放填写!',
    'is_complete' => '已经填写过此份问卷!',
    'is_instead' => '已经有人代替您填写过此份问卷!',
    'expired' => '问卷填写时间已经截止!',
  ),
  'questionnaire_check' => array(
    'completed' => '填写完成!',
  ),
  'questionnaire_modify_check' => array(
    'modify_completed' => '修改完成!',
  ),
  'shopping' => array(
    'no_product' => '购物车尚未加入产品',
    'un_login' => '尚未登入(加入)会员，请先登入(加入)会员',
    'sold_out' => '商品缺货中',    
    'shortage' => '商品库存数量不足',
    'abnormal_operation' => '非正常操作!',
    'order_error' => '订单异常', 
    'unfinished' => '您尚未完成订单流程！ ',
    'delete_succeeded' => '删除商品成功!',
  ),
  'member' => array(
    'modify_completed' => '会员资料修改成功!',
    'modify_failed' => '会员资料修改失败，请再试一次或联络网站管理员!',
    'abnormal_operation' => '非正常操作!',
    'input_error' => '旧密码输入错误',
    'same_as_past' => '修改的密码不得与旧密码相同',
    'password_modify_completed' => '密码修改成功!',
    'password_modify_failed' => '密码修改失败，请再试一次或联络网站管理员!',
  ),
  'error_process' => array(
    'csrf_expired' => '表单有效期间已过，请重新进行操作'
  )
);