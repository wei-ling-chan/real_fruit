<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * 相關錯誤頁面處理可定義於此
 *
**/

class Error_process extends MY_Controller
{

//csrf錯誤處理---------------------------------------------------------------------------------

    public function csrf_error()
    {
        /**
         * 定義基本變數
         *
         * redirect_url : 定義跳轉頁面
         * default_controller : 定義預設controller名稱
         *
        **/
        $redirect_url = '';
        $default_controller = '';

        // 有上一頁就回上一頁，反之回首頁
        if(isset($_SERVER['HTTP_REFERER'])) {
            $redirect_url = $_SERVER['HTTP_REFERER'];
        } else {
            $redirect_url = base_url();

            // 取得預設controller名稱，用以判斷紀錄訊息用
            $default_controller = $this->router->default_controller;
        }

        /**
         * 驗證跳轉網址是從哪邊來的
         *
         * is_cms : 從後台
         * is_website : 從前台
         *
        **/
        $is_cms = preg_match("/cms/i", $redirect_url);
        $is_website = preg_match("/website/i", $redirect_url);

        // 依據跳轉網址類型，顯示不同的錯誤訊息
        if($is_cms OR $default_controller == 'cms') {
            $_SESSION['SYSTEM_CODE'] = '0';
            $_SESSION['SYSTEM_MESSAGE'] = '表單有效期間已過，請重新進行操作';

            //設定一次性SESSION
            $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));
        } else if($is_website OR $default_controller == 'website'){
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['error_process']['csrf_expired'];

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');
        }

        redirect($redirect_url);
    }
}