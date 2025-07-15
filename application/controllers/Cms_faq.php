<?php if (!defined("BASEPATH")) {
    exit("No direct script access allowed");
}

class Cms_faq extends CMS_Controller
{
    public function __construct()
    {
        parent::__construct();

        // 驗證是否有登入
        $this->is_login('cms/login');
    }

    //常見問題 分類-----------------------------------------------------------------------------------------------------------
    public function faq_category($page=1, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_faq';
        $_SESSION['left_list_sub_class'] = 'faq_category';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($this->data['uri_second']);

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 定義表格資料
        $this->data['table_list'] = array();

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * add_pages_url : 定義新增連結
         * multiple_del_pages_url : 定義多選刪除連結
         * ajax_table_name : 定義ajax要處理的資料表名稱
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/faq_category_info/";
        $this->data['go_back_page'] = "/{$this->data['uri_first']}/faq_category/";

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/faq_category_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "faq_category";

        /**
         * 定義狀態參數
         *
         * status_label : 定義處理狀態名稱
        **/
        $this->data['status_label'] = $this->data['_phrase']['status'];

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);


        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword' => '','status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT faq_category.id, faq_category.status, faq_category.path_name,
                       faq_category.sort_id, faq_category_trans.category_name, faq_category_trans.sub_title, faq_category_trans.sub_title2, faq_category_trans.content, 
                        ifnull(count(faq.id),0) as num
                FROM faq_category AS faq_category
                    LEFT JOIN faq_category_trans ON faq_category.id= faq_category_trans.category_id AND language_code= ?
                    LEFT JOIN faq AS faq ON faq_category.id = faq.category_id AND `faq`.`status` > -2
                WHERE `faq_category`.`status` > -2 ";
        $filter_data = array($lang_code);

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= " AND (faq_category_trans.category_name LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= " AND faq_category.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= " GROUP BY faq_category.id ORDER BY faq_category.sort_id ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 30,                               //每頁顯示筆數
            'uri_segment' => 3,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得資料
        $return_data = $this->common->select_pages($sql,$filter_data,$page_variable);

        $this->data['table_list'] = $return_data['table_list'];
        $this->data['total_rows'] = $return_data['total_rows'];
        $this->data['total_page'] = $return_data['total_page'];

        // 整理資料
        $list = array();
        $category_ids = '';
        foreach ($this->data['table_list'] as $key => $value) {

            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }
            // 定義每筆資料的管理連結 & 文字
            $value['sub_url_title'] = "常見問題列表({$value['num']})";
            $value['edit_url'] = "/{$this->data['uri_first']}/faq_category_info/{$value['id']}";
            $value['sub_url'] = "/{$this->data['uri_first']}/faq_list/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/faq_category_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

            $category_ids .= ($category_ids == "" ? "" : ",").$value['id'];
        }

        $this->data['table_list'] = $list;

        $this->load->view('/cms/faq/faq_category.html',$this->data);
    }

    public function faq_category_info($id = null, $lang_code = '')
    {
        $lang_code = empty($lang_code) ? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_faq';
        $_SESSION['left_list_sub_class'] = 'faq_category';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = $id ? "修改{$menu_topic}" : "新增{$menu_topic}"; // 根據是否有 ID 判斷是新增還是修改
        $this->data['check_pages_url'] = '/' . $this->data['uri_first'] . '/faq_category_info_check'; // 定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        if ($id) {
            // 顯示資料（修改模式）
            $sql = "SELECT faq_category.*, faq_category_trans.category_name , faq_category_trans.sub_title, faq_category_trans.sub_title2, faq_category_trans.content 
                    FROM faq_category 
                    LEFT JOIN faq_category_trans ON faq_category.id = faq_category_trans.category_id AND language_code = ? 
                    WHERE faq_category.id = ?";
            $filter_data = array($lang_code, $id);
            $result_data = $this->common->select_edit($sql, $filter_data);
            $this->data['form_list'] = $result_data;
            $this->data['form_list']['lang_code'] = $lang_code;
        } else {
            // 新增模式：初始化資料
            $this->data['form_list'] = array(
                'id' => '',
                'path_name' => $this->common->get_data_f1('ifnull(max(id),0) + 1', 'faq_category'),
                'category_name' => '',
                'sub_title' => '',
                'sub_title2' => '',
                'content' => '',
                'status' => 1,
                'sort_id' => $this->common->get_data_f1('ifnull(max(sort_id),0) + 1', 'faq_category'),
                'lang_code' => $lang_code
            );
            // 取得最大排序
            $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1', 'faq_category', ' `status` > -2 ');
        }

        $this->load->view('/cms/faq/faq_category_info.html', $this->data); // 加載統一的 HTML 頁面
    }

    public function faq_category_info_check()
    {
        $table_name = 'faq_category';
        $trans_table = 'faq_category_trans';

        // 取現有多語系
        $language_code = !empty($this->data['_language_all']) ? array_keys($this->data['_language_all']) : array();

        // 輸入資料做 XSS 處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後 1 筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $id = isset($post_data['id']) ? $post_data['id'] : null;

        if ($id) {
            // 修改模式
            $sort_radio = $post_data['sort'];
            $old_sort = $post_data['old_sort'];
            $new_sort = intval($post_data['sort_value']);
            $sort_id = $this->sort->sort_edit_command($table_name, ' `status` > -2 ', $sort_radio, $old_sort, $new_sort);

            $append_data = array(
                'sort_id' => $sort_id,
                'status' => isset($post_data['status']) ? $post_data['status'] : 0,
                'modify_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );

            $unset_data = array('id', 'sort', 'old_sort', 'sort_value');
            if ($post_data['path_name'] == '') {
                array_push($unset_data, 'path_name');
            }

            $input_data_all = muki_data_arrange($post_data, $append_data, $unset_data);
            $input_data_main = $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);

            if ($post_data['lang_code'] != $this->data['_default_lang']) {
                unset($input_data_main['category_name']);
            }

            // 修改主表資料
            $data = array(
                'filed_data' => $input_data_main,
                'cond' => array('id' => $id)
            );
            $this->common->command('update', $table_name, $data, 'cms_update_after', array("{$menu_data['short_name']}_CATEGORY_EDIT", "修改{$menu_data['short_topic']}分類 ID: ({$id})"));

            // 修改多語系資料
            $input_data_trans = $this->cms_common->unset_unused_postcolumn($trans_table, $input_data_all);
            $data = array(
                'filed_data' => $input_data_trans,
                'cond' => array('category_id' => $id, 'language_code' => $post_data['lang_code'])
            );
            $this->common->command('update', $trans_table, $data);

            // 整理順序
            $this->sort->resort_command($table_name, ' `status` > -2 ');
        } else {
            // 新增模式
            $sort_radio = $post_data['sort'];
            $sort_value = $post_data['sort_value'];
            $sort_id = $this->sort->sort_add_command($table_name, ' `status` > -2 ', $sort_radio, $sort_value);

            $append_data = array(
                'sort_id' => $sort_id,
                'path_name' => !empty($post_data['path_name']) ? $post_data['path_name'] : $this->common->get_data_f1('ifnull(max(id),0) + 1', 'faq_category'),
                'status' => isset($post_data['status']) ? $post_data['status'] : 0,
                'create_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );

            $unset_data = array('id', 'sort', 'sort_value');
            $input_data_all = muki_data_arrange($post_data, $append_data, $unset_data);
            $input_data_main = $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);

            // 新增主表資料
            $data = array(
                'filed_data' => $input_data_main,
                'cond' => array()
            );
            $res = $this->common->command('insert', $table_name, $data, 'cms_insert_after', array("{$menu_data['short_name']}_CATEGORY_ADD", "新增{$menu_data['short_topic']}分類"));

            $category_id = $res['value'];

            $input_data_all['category_id'] = $category_id;

            // 新增多語系資料
            $input_data_trans = $this->cms_common->unset_unused_postcolumn($trans_table, $input_data_all);

            foreach ($language_code as $code) {
                $input_data_trans['language_code'] = $code;
                $data = array(
                    'filed_data' => $input_data_trans,
                    'cond' => array()
                );
                $this->common->command('insert', $trans_table, $data);
            }
        }

        redirect($_SESSION['go_back_page']['url']);
    }


    public function faq_category_del($id)
    {
        $table_name = 'faq_category';

        if($id == ''){
            redirect($_SESSION['go_back_page']['url']);
        }

        // 不是陣列就轉為陣列
        if(!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得要刪除的檔案
        $sql = "SELECT faq_category.id
                FROM faq_category AS faq_category
                WHERE faq_category.id IN ? ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql,$filter_data);
        foreach ($res['result_data'] as $key => $value) {
            $delete_data = array(
                'filed_data' => array('status'=>-2),
                'cond' => array('id' => $value['id'])
            );

            // 資料刪除並重新排序且刪除相應檔案
            $send_value = array("{$menu_data['short_name']}_CATEGORY_DEL","刪除{$menu_data['short_topic']}分類 ID: ({$value['id']})");
            $this->common->command('update',$table_name,$delete_data,'cms_delete_after',$send_value);
            $delete_data = array(
                'filed_data' => array('status'=>-2),
                'cond' => array('category_id' => $value['id'])
            );
            $this->common->command('update','faq',$delete_data);
        }

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2');
        $this->sort->resort_command('faq', ' `status` >-2');
        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function faq_category_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }
            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);


            $this->faq_category_del($delete_data);


        }

        redirect($_SESSION['go_back_page']['url']);
    }


    public function faq_list($category_id = 0,$page = 1, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_faq';
        $_SESSION['left_list_sub_class']  = 'faq_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic     = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($this->data['uri_second']);

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data          = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 定義表格資料
        $this->data['table_list'] = array();

        // 取得分類
        $this->load->model('select_data');
        $this->data['category_data'] = $this->select_data->get_class_data('faq_category', 'category_name');

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * add_pages_url : 定義新增連結
         * multiple_del_pages_url : 定義多選刪除連結
         * ajax_table_name : 定義ajax要處理的資料表名稱
         **/
        $this->data['own_pages_url']          = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$category_id}";
        $this->data['add_pages_url']          = "/{$this->data['uri_first']}/faq_list_info";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/faq_list_multiple_del/{$this->data['uri_second']}";
        $this->data['category_pages_url'] = "/{$this->data['uri_first']}/faq_category/";
        $this->data['ajax_table_name']        = "faq";

        /**
         * 定義狀態參數
         *
         * status_label : 定義處理狀態名稱
         **/
        $this->data['status_label'] = $this->data['_phrase']['status'];

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword' => '', 'category_sel'=>'', 'start_date' => '', 'end_date' => '', 'status_sel' => '');
        $this->data  = $this->search_session->initSearch($search_data, $this->data, $post_data);

        //定義搜尋分類
        if ($category_id > 0) {
            $this->data["category_sel"] = $category_id;
        }

        // 定義資料庫搜尋
        $sql = "SELECT a.*,b.`category_name`, 
                IF(a.`modify_time` != '0000-00-00 00:00:00', a.`modify_time`, a.`create_time`) AS modify_time,
                faq_trans.pic_pc, faq_trans.pic_mobile, faq_trans.pic_title, faq_trans.title, faq_trans.sub_title, faq_trans.list_intro, faq_trans.content
                FROM faq as a
                LEFT JOIN `faq_category_trans` as b ON  a.`category_id` = b.`category_id` AND b.language_code= ?
                LEFT JOIN faq_trans ON a.id= faq_trans.faq_id AND faq_trans.language_code= ?
                WHERE a.`status` > -2 ";

        $filter_data = array($lang_code, $lang_code);

        // 定義關鍵字搜尋
        if ($this->data["keyword"] != "") {
            $sql .= "AND (faq_trans.title like ?) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義開始公佈日期搜尋
        if ($this->data["start_date"] != "") {
            $sql .= "AND a.public_date >= ? ";
            $filter_data[] = $this->data["start_date"];
        }
         // 定義分類搜尋
         if($this->data["category_sel"] != "") {
            $sql.= " AND a.category_id = ? ";
            $filter_data[] = $this->data["category_sel"];
        }

        // 定義結束公佈日期搜尋
        if ($this->data["end_date"] != "") {
            $sql .= "AND a.public_date <= ? ";
            $filter_data[] = $this->data["end_date"];
        }

        // 定義狀態搜尋
        if ($this->data["status_sel"] != "") {
            $sql .= "AND a.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql .= "ORDER BY a.sort_id ASC ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page'        => $page, //當前頁數
            'base_url'    => $this->data['own_pages_url'], //分頁URL
            'per_page'    => 30, //每頁顯示筆數
            'uri_segment' => 4, //URI哪一段為頁數
            'num_links'   => 3, //頁碼前後連結頁數
        );

        // 取得資料
        $return_data              = $this->common->select_pages($sql, $filter_data, $page_variable);
        $this->data['table_list'] = $return_data['table_list'];
        $this->data['total_rows'] = $return_data['total_rows'];
        $this->data['total_page'] = $return_data['total_page'];

        // 整理資料
        foreach ($this->data['table_list'] as $key => $value) {
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/faq_list_info/{$value['id']}";
            $value['del_url']  = "/{$this->data['uri_first']}/faq_list_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/faq/faq_list.html', $this->data);
    }

    public function faq_list_info($id = null, $lang_code = ''){
        $lang_code = empty($lang_code) ? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_faq';
        $_SESSION['left_list_sub_class']  = 'faq_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic     = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 判斷是新增還是修改
        $is_add = empty($id);

        // 定義頁面參數
        $this->data['own_pages_title'] = $is_add ? "新增{$menu_topic}" : "修改{$menu_topic}";
        $this->data['check_pages_url'] = '/' . $this->data['uri_first'] . '/faq_list_info_check';

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        /**
         * 定義狀態參數
         *
         * pic_size : 圖片尺寸
         **/
        $this->data['pic_size']          = $this->data['_pic_size_list']["default_lg_pic"];
        $this->data['pic_mobile_size']   = $this->data['_pic_size_list']["default_md_pic"];


        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $this->load->model('select_data');
        if ($is_add) {
            $this->data['form_list'] = array(
                'id' => '',
                'path_name' => $this->common->get_data_f1('ifnull(max(id),0) + 1', 'faq'),
                'title' => '',
                'sub_title' => '',
                'sub_title2' => '',
                'content' => '',
                'status' => 1,
                'sort_id' => $this->common->get_data_f1('ifnull(max(sort_id),0) + 1', 'faq'),
                'lang_code' => $lang_code,
                'pic_pc' => '',
                'pic_title' => '',
                'category_id' => '',
                'list_intro' => '',
            );

            $this->data['category_data'] = $this->select_data->get_class_data('faq_category', 'category_name');
            $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1', 'faq', ' `status` > -2 ');
        } else {
            $sql = "SELECT faq_trans.*, faq.* FROM faq 
                    LEFT JOIN faq_trans ON faq.id = faq_trans.faq_id AND language_code = ?
                    WHERE faq.id = ?";
            $filter_data = array($lang_code, $id);
            $result_data = $this->common->select_edit($sql, $filter_data);
            
            $this->data['form_list'] = $result_data;
            $this->data['form_list']['lang_code'] = $lang_code;
            $this->data['category_data'] = $this->select_data->get_class_data('faq_category', 'category_name', $result_data['category_id']);
        }

        $this->load->view('/cms/faq/faq_list_info.html', $this->data);
    }


    public function faq_list_info_check(){
        $table_name = 'faq';
        $trans_table = 'faq_trans';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array("content");
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];


        $id = $post_data['id'];
        $lang_code = $post_data['lang_code'];

        // 判斷是新增還是修改
        $is_add = empty($id);

        if ($is_add) {
            // 新增資料
            $sort_radio = $post_data['sort'];
            $sort_value = $post_data['sort_value'];
            $sort_id = $this->sort->sort_add_command('faq', ' `status` > -2 ', $sort_radio, $sort_value);

            $append_data = array(
                'category_id' => isset($post_data['category_id']) ? $post_data['category_id'] : $this->common->get_data_f1('id', 'faq_category', ' `status` > -2 '),
                'sort_id' => $sort_id,
                'status' => isset($post_data['status']) ? $post_data['status'] : 0,
                'create_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account'],
            );
            $unset_data = array('id', 'sort', 'sort_value');
            $input_data_all = muki_data_arrange($post_data, $append_data, $unset_data);

            $input_data_main = $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);
            $data = array(
                'filed_data' => $input_data_main,
                'cond' => array()
            );
            $res = $this->common->command('insert', $table_name, $data, 'cms_insert_after', array("{$menu_data['short_name']}_ADD", "新增{$menu_data['short_topic']}"));

            // 修改 path_name
            if ($post_data['path_name'] == '') {
                $data = array(
                    'filed_data' => ['path_name' => $res['value']],
                    'cond' => array('id' => $res['value'])
                );
                $this->common->command('update', $table_name, $data);
            }

            $faq_id = $res['value'];
            $input_data_all['faq_id'] = $faq_id;
        } else {
            // 修改資料
            $sort_radio = $post_data['sort'];
            $old_sort = $post_data['old_sort'];
            $new_sort = intval($post_data['sort_value']);
            $sort_id = $this->sort->sort_edit_command($table_name, ' `status` > -2 ', $sort_radio, $old_sort, $new_sort);

            $append_data = array(
                'content' => $this->input->post('content', FALSE),
                'sort_id' => $sort_id,
                'status' => isset($post_data['status']) ? $post_data['status'] : 0,
                'modify_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account'],
            );
            $unset_data = array('id', 'sort', 'old_sort', 'sort_value');
            if ($post_data['path_name'] == '') {
                array_push($unset_data, 'path_name');
            }
            $input_data_all = muki_data_arrange($post_data, $append_data, $unset_data);

            
            $input_data_main = $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);
            $data = array(
                'filed_data' => $input_data_main,
                'cond' => array('id' => $id)
            );
            $res = $this->common->command('update', $table_name, $data, 'cms_update_after', array("{$menu_data['short_name']}_EDIT", "修改{$menu_data['short_topic']} ID: ({$id})"));

            
        }

        // 處理多語系資料
        $language_code = !empty($this->data['_language_all']) ? array_keys($this->data['_language_all']) : array();
        $input_data_trans = $this->cms_common->unset_unused_postcolumn($trans_table, $input_data_all);
        foreach ($language_code as $code) {
            // 如果是修改且非修改指定語系則跳過
            if (!$is_add && ($code != $post_data['lang_code'])) continue;

            $input_data_trans['language_code'] = $code;

            $data = array(
                'filed_data' => $input_data_trans,
                'cond' => $is_add ? array() : array('faq_id' => $id, 'language_code' => $post_data['lang_code'])
            );
            $this->common->command($is_add ? 'insert' : 'update', $trans_table, $data);
        }
        redirect($_SESSION['go_back_page']['url']);
    }


    public function faq_list_del($id){
        $table_name = 'faq';
        $trans_table = 'faq_trans';

        if ($id == '') {
            redirect($_SESSION['go_back_page']['url']);
        }

        // 不是陣列就轉為陣列
        if (!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data      = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得要刪除的檔案
        $sql         = "SELECT {$table_name}.id, {$trans_table}.pic_pc, {$trans_table}.pic_mobile FROM {$table_name} 
                        LEFT JOIN {$trans_table} ON {$table_name}.id = {$trans_table}.faq_id 
                        WHERE {$table_name}.id IN ? ";        $filter_data = array($id);
        $res         = $this->common->get_data($sql, $filter_data);

        foreach ($res['result_data'] as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond'       => array('id' => $value['id']),
            );

            // 定義刪除檔案路徑
            $del_file_path = array(
                ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$value['pic']}",
                ".{$this->data['_upload_path']}/{$this->data['_pic_size_list']['default_lg_pic']}/{$value['pic']}",
            );

            // 資料刪除
            $send_value = array("{$menu_data['short_name']}_DEL", "刪除{$menu_data['short_topic']} ID: ({$value['id']})", '', array(), $del_file_path);
            $this->common->command('delete', $table_name, $data, 'cms_delete_after', $send_value);
        }
        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function faq_list_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->faq_list_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }
}
