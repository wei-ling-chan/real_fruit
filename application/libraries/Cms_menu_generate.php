<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * 產生選單
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

class Cms_menu_generate {
    protected $CI;

    public function __construct()
    {
        // 分配 CodeIgniter 的資源
        $this->CI =& get_instance();
    }

/**
 * 取得選單資料
 *
 * @param   int   $admin_id      管理員ID
 */

    public function get_menu_data($admin_id)
    {
        // 載入選單程式
        $_SESSION['menu_list'] = json_encode($this->CI->cms_common->cms_menu($admin_id));

        // 紀錄選單名稱資料
        $_SESSION['menu_name_list'] = json_encode($this->_get_menu_name($_SESSION['menu_list']));
    }

/**
 * 取得解析選單資料
 *
 * @param   array   $menu_list      選單資料
 */

    public function analysis_data($json_data)
    {
        $data = json_decode($json_data, TRUE);

        return $data;
    }

/**
 * 取得選單名稱資料
 *
 * @param   array   $menu_list      選單資料
 * @return  array
 */

    private function _get_menu_name($menu_list)
    {
        // 定義選單資料儲存陣列
        $menu_name_list = array();

        // 將陣列資料解析出來
        $menu_list = $this->analysis_data($menu_list);

        /* 整理陣列資料並儲存選單名稱陣列
         * EX:$menu_name_list['主選單名稱']['子選單名稱'] = '子選單標題'
        */
        foreach ($menu_list as $main_key => $main_value) {
            // 紀錄父選單名稱
            $menu_name_list[$main_value['m_name']]['title'] = $main_value['m_topic'];
            foreach ($main_value['menu_sub_list'] as $sub_key => $sub_value) {
                // 紀錄子選單名稱
                $menu_name_list[$main_value['m_name']][$sub_value['name']] =array(
                	'short_name' => $sub_value['short_name'],
                	'topic' => $sub_value['topic'],
                	'short_topic' => $sub_value['short_topic'],
                );
            }
        }

        return $menu_name_list;
    }
}