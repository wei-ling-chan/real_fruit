<?php
defined('BASEPATH') OR exit('No direct script access allowed');
//英文

$lang['website_alert'] = array(
  'pages' => array(
    'no_permission' => 'You do not have permission to access this page. If you have any questions, please contact the website administrator. Thank you.'
  ),
  'list' => array(
    'no_data' => 'Unable to find information. Please contact us directly. We apologize for any inconvenience caused!',
  ),
  'login_check' => array(
    'no_captcha' => 'The verification code you entered does not exist, please enter again!',
    'incorrect_captcha' => 'Incorrect verification code, please enter again!',
    'incorrect_password' => 'Incorrect password!',
    'not_exist' => 'The account you entered does not exist!',
  ),
  'login_by_cart' => array(
    'abnormal_operation' => 'Abnormal operation!',
  ),
  'cart_list' => array(
    'no_product' => 'Product has not been added to cart!',
  ),
  'cart_add' => array(
    'already_added' => 'Product is already in cart!',
    'successfully_added' => 'Product successfully added to cart!',
  ),
  'cart_check' => array(
    'repeat_submit' => 'Do not submit repeat!',
    'validation_exception' => 'Validation exception!',
  ),
  'cart_check_send_mail' => array(
    'inquiry_succeeded' => 'Inquiry succeeded!',
    'error_occurred' => 'An error occurred. Please contact us directly, sorry for the inconvenience!',
  ),
  'cart_del' => array(
    'delete_succeeded' => 'Delete product from inquiry list succeeded!',
  ),
  'register_check' => array(
    'no_captcha' => 'The verification code you entered does not exist, please enter again!',
    'incorrect_captcha' => 'Incorrect verification code, please enter again!',
    'register_failed' => 'Failed to register as a member, please try again or contact the website administrator to deal with it, thank you!',
    'repeat_register' => 'This account has been registered repeatedly, please try another account!',
  ),
  'contact_us_check' => array(
    'repeat_submit' => 'Do not submit repeat!',
    'validation_exception' => 'Validation exception!',
  ),
  'contact_us_check_send_mail' => array(
    'contact_successfully' => 'Contact successfully!',
    'contact_failed' => 'Failed to contact, please try again or contact the website administrator to deal with it, thank you!',
  ),
  'questionnaire_permission' => array(
    'no_login' => 'Please login first!',
    'no_questionnaire' => 'No such questionnaire!',
    'unopened' => 'Questionnaire not yet open!',
    'is_complete' => 'You have already filled out this questionnaire!',
    'is_instead' => 'Someone has already filled out this questionnaire on your behalf!',
    'expired' => 'The time to fill in the questionnaire has expired!',
  ),
  'questionnaire_check' => array(
    'completed' => 'Form completed!',
  ),
  'questionnaire_modify_check' => array(
    'modify_completed' => 'Modify completed!',
  ),
  'shopping' => array(
    'no_product' => 'Product has not been added to cart!',
    'un_login' => 'Please login first!',
    'sold_out' => 'Item is out of stock!',    
    'shortage' => 'Insufficient quantity of goods in stock!',
    'abnormal_operation' => 'Abnormal operation!',
    'order_error' => 'Order error', 
    'unfinished' => 'You have not completed the order process!',
    'delete_succeeded' => 'The item was deleted successfully!',
  ),
  'member' => array(
    'modify_completed' => 'Member information modified successfully!',
    'modify_failed' => 'Failed to modify member information, please try again or contact the website administrator to deal with it, thank you!',
    'abnormal_operation' => 'Abnormal operation!',
    'input_error' => 'Wrong old password',
    'same_as_past' => 'The modified password must not be the same as the old password.',
    'password_modify_completed' => 'Password reset complete!',
    'password_modify_failed' => 'Password change failed, please try again or contact webmaster!',
  ),
  'error_process' => array(
    'csrf_expired' => 'Form validity period has expired, please try again.'
  )
);