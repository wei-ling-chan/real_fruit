<?php

/**
 * 自定義資料庫處理後動作 - 基底
 * 最基礎版本，不可隨意修改
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Database_active_base
{
	protected $CI;
	protected $data;

	public function __construct()
    {
	    // 分配 CodeIgniter 的資源
	    $this->CI =& get_instance();
    }

    /**
     * 資料庫新增後動作
     *
     * @param   bool    $bool
     * @param   int     $new_id         新增後ID
     * @param   string  $logs_code      logs代碼
     * @param   string  $logs_title     logs資料表
     * @return  mixed
     */

    public function cms_insert_after($bool,$new_id,$logs_code,$logs_title)
    {
        if($bool){
            $_SESSION['SYSTEM_CODE'] = '1';
            $_SESSION['SYSTEM_MESSAGE'] = '資料新增成功!';
            $this->CI->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));     //設定一次性SESSION

            // 寫後台logs
            muki_logs('admin_logs',$_SESSION['admin_info']['id'],$logs_code,$logs_title.' ID:'.' ('.$new_id.')');

            return TRUE;
        }else{
            $_SESSION['SYSTEM_CODE'] = '0';
            $_SESSION['SYSTEM_MESSAGE'] = '資料新增失敗!';
            $this->CI->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));     //設定一次性SESSION

            return FALSE;
        }
    }

    /**
     * 資料庫批次新增後動作
     *
     * @param   bool    $bool
     * @param   string  $logs_code      logs代碼
     * @param   string  $logs_title     logs資料表
     * @return  mixed
     */

    public function cms_insert_batch_after($bool,$logs_code,$logs_title)
    {
        if($bool){
            $_SESSION['SYSTEM_CODE'] = '1';
            $_SESSION['SYSTEM_MESSAGE'] = '資料修改成功!';
            $this->CI->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));       //設定一次性SESSION

            // 寫後台logs
            muki_logs('admin_logs',$_SESSION['admin_info']['id'],$logs_code,$logs_title);

            return TRUE;
        }else{
            $_SESSION['SYSTEM_CODE'] = '0';
            $_SESSION['SYSTEM_MESSAGE'] = '資料修改失敗!';
            $this->CI->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));       //設定一次性SESSION

            return FALSE;
        }
    }

    /**
     * 資料庫修改後動作
     *
     * @param   bool    $bool
     * @param   int     $rows           更動過的資料筆數
     * @param   string  $logs_code      logs代碼
     * @param   string  $logs_title     logs資料表
     * @return  mixed
     */

    public function cms_update_after($bool,$rows,$logs_code,$logs_title)
    {
        if($bool && $rows >= 0){
            $_SESSION['SYSTEM_CODE'] = '1';
            $_SESSION['SYSTEM_MESSAGE'] = '資料修改成功!';
            $this->CI->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));       //設定一次性SESSION

            // 寫後台logs
            muki_logs('admin_logs',$_SESSION['admin_info']['id'],$logs_code,$logs_title);

            return TRUE;
        }else{
            $_SESSION['SYSTEM_CODE'] = '0';
            $_SESSION['SYSTEM_MESSAGE'] = '資料修改失敗!';
            $this->CI->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));       //設定一次性SESSION

            return FALSE;
        }
    }

    /**
     * 資料庫批次修改後動作
     *
     * @param   bool    $bool
     * @param   string  $logs_code      logs代碼
     * @param   string  $logs_title     logs資料表
     * @return  mixed
     */

    public function cms_update_batch_after($bool,$logs_code,$logs_title)
    {
        if($bool){
            $_SESSION['SYSTEM_CODE'] = '1';
            $_SESSION['SYSTEM_MESSAGE'] = '資料修改成功!';
            $this->CI->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));       //設定一次性SESSION

            // 寫後台logs
            muki_logs('admin_logs',$_SESSION['admin_info']['id'],$logs_code,$logs_title);

            return TRUE;
        }else{
            $_SESSION['SYSTEM_CODE'] = '0';
            $_SESSION['SYSTEM_MESSAGE'] = '資料修改失敗!';
            $this->CI->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));       //設定一次性SESSION

            return FALSE;
        }
    }

    /**
     * 資料庫刪除後動作
     *
     * @param   bool    $bool
     * @param   int     $rows           更動過的資料筆數
     * @param   string  $logs_code      logs代碼
     * @param   string  $logs_title     logs資料表
     * @param   string  $sort_function  排序function名稱
     * @param   array   $sort_cond      排序條件
     * @param   array   $file_list      要刪除的檔案路徑集合
     * @return  mixed
     */

    public function cms_delete_after($bool,$rows,$logs_code,$logs_title,$sort_function="",$sort_cond=array(),$file_list=array())
    {
        if($bool && $rows > 0){
            $_SESSION['SYSTEM_CODE'] = '1';
            $_SESSION['SYSTEM_MESSAGE'] = '資料刪除成功!';
            $this->CI->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));       //設定一次性SESSION

            // 寫後台logs
            muki_logs('admin_logs',$_SESSION['admin_info']['id'],$logs_code,$logs_title);

            // 有傳排序函式名稱就執行排序
            if($sort_function != '') {
                muki_call_function(array($this->CI->sort,$sort_function),$sort_cond);
            }

            // 有傳要刪除的檔案路徑就將檔案刪除
            if($file_list) {
                $this->CI->load->helper('file');
                if(is_array($file_list)) {
                    foreach ($file_list as $value) {
                        muki_file_del($value);
                    }
                } else {
                    muki_file_del($file_list);
                }
            }

            return TRUE;
        }else{
            $_SESSION['SYSTEM_CODE'] = '0';
            $_SESSION['SYSTEM_MESSAGE'] = '資料刪除失敗!';
            $this->CI->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));       //設定一次性SESSION

            return FALSE;
        }
    }

}