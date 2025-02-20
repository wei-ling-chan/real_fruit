<?php
defined('BASEPATH') OR exit('No direct script access allowed');
//日文

$lang['website_alert'] = array(
  'pages' => array(
    'no_permission' => 'このページへのアクセス権限がありません。ご不明な点がございましたら、ウェブサイト管理者にお問い合わせください。ありがとうございます。'
  ),
  'list' => array(
    'no_data' => '情報が見つかりません。直接お問い合わせください。ご不便をおかけして申し訳ありません！',
  ),
   'login_check' => array(
     'no_captcha' => '確認コードがありません。もう一度入力してください!',
     'incorrect_captcha' => '確認コード エラーです。もう一度入力してください!',
     'incorrect_password' => 'パスワード入力エラー!',
     'not_exist' => '入力されたアカウントは存在しません!',
   ),
   'login_by_cart' => array(
     'abnormal_operation' => '異常な操作!',
   ),
   'cart_list' => array(
     'no_product' => 'まだ製品に追加されていません!',
   ),
   'cart_add' => array(
     'already_added' => 'この商品はショッピング カートに追加されました!',
     'successfully_added' => 'ショッピング カートに正常に追加されました!',
   ),
   'cart_check' => array(
     'repeat_submit' => '操作を繰り返さないでください!',
     'validation_exception' => '検証例外!',
   ),
   'cart_check_send_mail' => array(
     'inquiry_succeeded' => '照会成功!',
     'error_occurred' => 'エラーが発生しました。ご迷惑をおかけして申し訳ありません。直接お問い合わせください!',
   ),
   'cart_del' => array(
     'delete_succeeded' => '製品を正常に削除しました!',
   ),
   'register_check' => array(
     'no_captcha' => '確認コードがありません。もう一度入力してください!',
     'incorrect_captcha' => '確認コード エラーです。もう一度入力してください!',
     'register_failed' => '登録失敗エラーです。再試行するか、サイト管理者に連絡してください。ありがとうございます!',
     'repeat_register' => 'このアカウントは繰り返し登録されています。別のアカウントに変更してもう一度お試しください!',
   ),
   'contact_us_check' => array(
     'repeat_submit' => '操作を繰り返さないでください!',
     'validation_exception' => '検証例外! サイト管理者に連絡してください、ありがとう!',
   ),
   'contact_us_check_send_mail' => array(
     'contact_successfully' => '連絡に成功しました!',
     'contact_failed' => '連絡に失敗しました。もう一度やり直すか、サイト管理者に連絡してください。ありがとうございます!',
   ),
   'questionnaire_permission' => array(
     'no_login' => '最初にメンバーとしてログインしてください!',
     'no_questionnaire' => 'そのようなアンケートは見つかりませんでした!',
     'unopened' => 'アンケートはまだ開封されていません!',
     'is_complete' => 'このアンケートは記入済みです!',
     'is_instead' => '誰かがあなたに代わってこのアンケートに記入しました!',
     'expired' => 'アンケートの記入期限が切れました!',
   ),
   'questionnaire_check' => array(
     'completed' => '完了!',
   ),
   'questionnaire_modify_check' => array(
     'modify_completed' => '修正が完了しました!',
   ),
   'shopping' => array(
     'no_product' => 'ショッピング カートにはまだ商品が追加されていません',
     'un_login' => 'メンバーとしてログイン (参加) していません。メンバーとしてログイン (参加) してください',
     'sold_out' => 'この商品は在庫切れです',
     'shortage' => '在庫不足',
     'abnormal_operation' => '異常な操作!',
     'order_error' => '注文例外',
     'unfinished' => '注文プロセスが完了していません! ',
     'delete_succeeded' => '製品を正常に削除しました!',
   ),
   'member' => array(
     'modify_completed' => 'メンバー情報の修正に成功しました!',
     'modify_failed' => 'メンバー情報の変更に失敗しました。再試行するか、サイト管理者に連絡してください!',
     'abnormal_operation' => '異常な操作!',
     'input_error' => '旧パスワード入力エラー',
     'same_as_past' => '変更後のパスワードは古いパスワードと同じであってはなりません',
     'password_modify_completed' => 'パスワードが正常に変更されました!',
     'password_modify_failed' => 'パスワードの変更に失敗しました。もう一度試すか、サイト管理者に連絡してください!',
   ),
   'error_process' => array(
     'csrf_expired' => 'フォームの有効期限が切れています。再操作してください'
   )
);