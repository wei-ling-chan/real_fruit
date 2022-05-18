<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * 列表勾選選項紀錄
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

class Options_record {
    protected $CI;

    public function __construct()
    {
        // 分配 CodeIgniter 的資源
        $this->CI =& get_instance();

        // 初始化選項紀錄SESSION
        if(!isset($_SESSION['options_record'])) {
            $_SESSION['options_record'] = json_encode(array());
        }

        // 作資料解析
        $this->options_record_data = $this->analysis_options_data($_SESSION['options_record']);
    }

/**
 * 取得勾選選項資料
 *
 * @param   array   $action_page      頁面名稱
 * @return  array
 */

    public function get_options_data($action_page='')
    {
        // 定義選單資料儲存陣列
        $options_data = array();

        // 頁面名稱不為空值就回傳該頁面的勾選資料
        if($action_page != '' AND isset($this->options_record_data[$action_page])) {
            $options_data = $this->options_record_data[$action_page];
        }

        return $options_data;
    }

/**
 * 儲存勾選選項資料
 *
 * @param   string      $action_page    頁面名稱
 * @param   array       $check_val      勾選資料(-2:代表把資料全部清空)
 * @param   string      $action         處理動作(ture:勾選、false:取消勾選)
 */

    public function save_options_data($action_page,$check_val,$action)
    {
        // 沒有紀錄該頁面的選項紀錄過的話就產生初始紀錄
        if(!isset($this->options_record_data[$action_page])) {
            $this->options_record_data[$action_page] = array();
        }

        if ($check_val == '-2') {
            unset($this->options_record_data[$action_page]);
        } else {
            // 將勾選資料拆出來
            $check_list = explode(',',$check_val);

            foreach ($check_list as $key => $value) {
                // 判斷勾選資料是否勾選，勾選就設1，沒勾就刪除
                if ($action == 'true'){
                    $this->options_record_data[$action_page][$value] = 1;
                }
                else{
                    unset($this->options_record_data[$action_page][$value]);
                }
            }
        }

        // 作json編碼並回存回SESSION
        $_SESSION['options_record'] = json_encode($this->options_record_data);
    }

/**
 * 移除勾選選項資料
 *
 * @param   string   $action_page      頁面名稱
 */

    public function revome_options_data($action_page='')
    {
        // 頁面名稱不為空值就回傳該頁面的勾選資料
        if($action_page != '' AND isset($this->options_record_data[$action_page])) {
            unset($this->options_record_data[$action_page]);
        } else {
            $this->options_record_data = array();
        }

        // 作json編碼並回存回SESSION
        $_SESSION['options_record'] = json_encode($this->options_record_data);
    }

/**
 * 解析勾選選項資料
 *
 * @param   array   $options_record_data      勾選選項紀錄資料
 * @return  array
 */

    public function analysis_options_data($options_record_data)
    {
        $analysis_options = array();

        if($options_record_data) {
            $analysis_options = json_decode($options_record_data,TRUE);
        }

        return $analysis_options;
    }
}