<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------
| 定義公用變數
| -------------------------------------------------------------------
| 專案中沒有用到的變數請註解掉，減少變數量
|
| -------------------------------------------------------------------
*/

// SMTP參數--------------------------------------------------------------------------------

$config['protocol'] = 'smtp';							//電子郵件協定，可設定mail、sendmail、 smtp
$config['smtp_crypto'] = '';							//簡單郵件傳輸(SMTP)加密
$config['smtp_host'] = 'ssl://mail.ycseo.tw:465';					//SMTP 伺服器位址
$config['smtp_user'] = 'no-reply@ycseo.tw';				//SMTP 使用者帳號
$config['smtp_pass'] = 'Xs-cT(2}b5+@';						//SMTP 使用者密碼
$config['smtp_port'] = '465';							//SMTP 連接埠
$config['smtp_timeout'] = '5';							//SMTP 逾時(秒)
$config['charset'] = 'utf-8';							//字元集 (utf-8，iso-8859-1，等.)
$config['newline'] = "\r\n";							//換行符號
$config['sender_name'] = '後台管理系統';			// 發送者名稱

// Telegram_notify 參數--------------------------------------------------------------------------------
$config['telegram'] = array(
    'contact_form' => array(
        'chatId' => ['-4717074138'],
        'botToken' => '7847830728:AAGPkMuCbq1C0ppDRsRrxGBB_7DheRN1vdA'
    ),
);			// 發送者名稱

// Google oauth資訊--------------------------------------------------------------------------------
$config['oauthClientID'] = '921773598826-rekd5aas36on6q6b6qr5ej55c01pob09.apps.googleusercontent.com';			// 用戶端編號
$config['oauthClientSecret'] = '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';			                                // 用戶端密鑰

// 網頁資訊--------------------------------------------------------------------------------

$config['sys_name']	= '後台管理系統';

// 資料庫加密KEY(亂數產生器: http://lab.sp88.com.tw/genpass/)----------------------------------------------------
$config['database_encryption_key'] = 'muki.module.shopping@mmKK123123';
