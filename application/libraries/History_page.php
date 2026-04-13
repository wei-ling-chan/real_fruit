<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * 頁面造訪記錄 - 可用於生成麵包屑與上一頁網址
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

class History_page
{
    protected $CI;

    public function __construct()
    {
        // 分配 CodeIgniter 的資源
        $this->CI =& get_instance();

        if(!isset($_SESSION['history_url'])) {$_SESSION['history_url'] = array(); }
        if(!isset($_SESSION['go_back_page'])) { $_SESSION['go_back_page'] = array('url' => '', 'name' => ''); }
    }

    /**
     * 將 go_back_page 設為 history 最後一筆。
     * end() 在空陣列會回傳 false，不可寫入 session（PHP 7.4+ 對 false['url'] 亦會觸發錯誤）。
     */
    private function sync_go_back_page_from_history()
    {
        $last = end($_SESSION['history_url']);
        $_SESSION['go_back_page'] = is_array($last) ? $last : array('url' => '', 'name' => '');
    }

    // 初始化瀏覽紀錄
    public function initHistory($now_page_url)
    {
        // 初始化瀏覽紀錄網址 [][索引0為網址，1為頁面名稱]

        // 清理尾頁紀錄
        $last_element = end($_SESSION['history_url']);
        if (isset($last_element['url']) and $last_element['url'] != '') {
            if (substr_count($last_element['url'], '/' . $now_page_url) == 1) {
                end($_SESSION['history_url']);
                array_pop($_SESSION['history_url']);

                // 再找一次有沒有漏的資料
                $this->initHistory($now_page_url);
            } else {
                $last_element = prev($_SESSION['history_url']);

                if ($last_element !== false && substr_count($last_element['url'], '/' . $now_page_url) == 1) {
                    end($_SESSION['history_url']);
                    array_pop($_SESSION['history_url']);
                    array_pop($_SESSION['history_url']);
                }
            }

            $this->sync_go_back_page_from_history();
        }
    }

    // 清空瀏覽紀錄
    public function clearHistory()
    {
        if(isset($_SESSION['history_url'])) {
            unset($_SESSION['history_url']);
            $_SESSION['go_back_page'] = array('url' => '', 'name' => '');
        }

    }

    // 將頁面放入最後拜訪頁面
    public function pushPage($page_url, $page_name)
    {
        $_SESSION['history_url'][] = array('url' => $page_url, 'name' => $page_name);
    }

    // 強制移除最後N筆記錄 (預設為1)
    public function removeHistoryDesc($num = 1)
    {
        for($i = 0; $i < $num; $i++) {
            if(count($_SESSION['history_url']) > 0) {
                end($_SESSION['history_url']);
                array_pop($_SESSION['history_url']);
            }
        }
        $this->sync_go_back_page_from_history();
    }

    // 取得HTML化麵包屑
    public function getHistoryToBreadHTML()
    {
        $return_data = array(
            'bread_data' => array()
        );

        // 取得頁面根項目
        if(count($_SESSION['history_url']) > 0) {
            $tmpArr = explode('/', $_SESSION['history_url'][0]['url']);

            // 取得選單名稱
            $menu_name_list = $this->CI->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);

            $menu_name = isset($menu_name_list[$tmpArr[1]]['title'])? $menu_name_list[$tmpArr[1]]['title']: '';

            if($menu_name != '') {
                $return_data['bread_data'][] = array(
                    'url_link' => "/{$tmpArr[1]}/$tmpArr[2]",
                    'topic' => $menu_name,
                    'selected' => 0
                );
            }
        }

        $num = 1;

        foreach($_SESSION['history_url'] as $page_info) {
            if(count($_SESSION['history_url']) == $num) {
                $return_data['bread_data'][] = array(
                    'url_link' => '',
                    'topic' => $page_info['name'],
                    'selected' => 1
                );
            } else {
                $return_data['bread_data'][] = array(
                    'url_link' => $page_info['url'],
                    'topic' => $page_info['name'],
                    'selected' => 0
                );
            }

            $num++;
        }

        return $this->CI->load->view('cms/includes/breadcrumb.html',$return_data,TRUE);
    }
}