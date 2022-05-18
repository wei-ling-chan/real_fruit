<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * 驗證碼輸入顯示
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

class Captcha_input_show {
    protected $CI;

    public function __construct()
    {
        // 分配 CodeIgniter 的資源
        $this->CI =& get_instance();
    }

/**
 * 初始化紀錄值
 *
 * @param   array   $name      session名稱
 */

    public function init_record_value($name)
    {
        if(!isset($_SESSION[$name])) {
            $_SESSION[$name] = 0;
        }
    }

/**
 * 寫入顯示紀錄值
 *
 * @param   array   $name      session名稱
 * @param   array   $type      類型(write:寫入(預設值)、initial:初始化)
 */

    public function write_record_value($name,$type='write')
    {
        if($type == 'write'){
            $_SESSION[$name]++;
        } else {
            $_SESSION[$name] = 0;
        }
    }

/**
 * 取得顯示紀錄值
 *
 * @param   array   $name      session名稱
 */

    public function get_record_value($name)
    {
        return $_SESSION[$name];
    }

/**
 * 檢查顯示紀錄值是否有大於等於錯誤最大值
 *
 * @param   array   $name               session名稱
 * @param   array   $error_max_num      錯誤最大值
 */

    public function check_record_value($name,$error_max_num)
    {
        // 取得顯示紀錄值
        $current_num = $this->get_record_value($name);

        return $current_num >= $error_max_num;
    }

}