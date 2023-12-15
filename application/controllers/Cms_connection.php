<?php if (!defined("BASEPATH")) {
    exit("No direct script access allowed");
}

class Cms_connection extends CMS_Controller
{
    public function __construct()
    {
        parent::__construct();

        $has_agreement = $this->common->get_data_f1('count(*)','menu',"name = ? AND status > 0 ", 'cms_agreement');
		$_SESSION['left_list_main_class'] = $has_agreement>0? 'cms_agreement': 'cms_connection';

        // 驗證是否有登入
        $this->is_login('cms/login');
    }

//行業分類-----------------------------------------------------------------------------------------------------------
    public function industry_category($page = 1)
    {
        // 定義選單
        // $_SESSION['left_list_main_class'] = 'cms_connection';
        $_SESSION['left_list_sub_class'] = 'industry_category';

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/industry_category_add/";
        // $this->data['go_back_page'] = "/{$this->data['uri_first']}/connection_list/";

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/industry_category_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "industry_category";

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
        $search_data = array('keyword' => '', 'status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data, $this->data, $post_data);

        // 定義資料庫搜尋
        $sql = "SELECT industry_category.id, industry_category.category_name, industry_category.status,
                    industry_category.sort_id
                FROM industry_category
                WHERE status > -2 ";
        $filter_data = array();

        // 定義關鍵字搜尋
        if ($this->data["keyword"] != "") {
            $sql .= " AND (industry_category.category_name LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if ($this->data["status_sel"] != "") {
            $sql .= " AND industry_category.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql .= " GROUP BY industry_category.id ORDER BY industry_category.sort_id ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 30,                               //每頁顯示筆數
            'uri_segment' => 3,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得資料
        $return_data = $this->common->select_pages($sql, $filter_data, $page_variable);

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
            $value['sub_url_title'] = "消息列表";
            $value['edit_url'] = "/{$this->data['uri_first']}/industry_category_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/industry_category_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

            $category_ids .= ($category_ids == "" ? "" : ",") . $value['id'];
        }

        $this->data['table_list'] = $list;

        $this->load->view('/cms/connection/industry_category.html', $this->data);
    }

    public function industry_category_add()
    {
        // 定義選單
        // $_SESSION['left_list_main_class'] = 'cms_connection';
        $_SESSION['left_list_sub_class'] = 'industry_category';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                               //定義自身頁面標題
        $this->data['check_pages_url'] = '/' . $this->data['uri_first'] . '/industry_category_add_check';                   //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1', 'industry_category', ' `status` > -2 ');

        $this->load->view('/cms/connection/industry_category_add.html', $this->data);
    }

    public function industry_category_add_check()
    {
        $table_name = 'industry_category';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add_command('industry_category', ' `status` > -2 ', $sort_radio, $sort_value);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );

        $unset_data = array('id', 'sort', 'sort_value');
        $input_data = muki_data_arrange($post_data, $append_data, $unset_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $this->common->command('insert', $table_name, $data, 'cms_insert_after', array("{$menu_data['short_name']}_CATEGORY_ADD", "新增{$menu_data['short_topic']}分類"));

        //整理順序
        $this->sort->resort_command($table_name, ' `status` > -2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function industry_category_edit($id)
    {
        // 定義選單
        // $_SESSION['left_list_main_class'] = 'cms_connection';
        $_SESSION['left_list_sub_class'] = 'industry_category';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}分類";                                                                   //定義自身頁面標題
        $this->data['check_pages_url'] = '/' . $this->data['uri_first'] . '/industry_category_edit_check';                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM industry_category WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql, $filter_data);
        $this->data['form_list'] = $result_data;

        $this->load->view('/cms/connection/industry_category_edit.html', $this->data);
    }

    public function industry_category_edit_check()
    {
        $table_name = 'industry_category';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit_command($table_name, ' `status` > -2 ', $sort_radio, $old_sort, $new_sort);

        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id', 'sort', 'old_sort', 'sort_value');
        $input_data = muki_data_arrange($post_data, $append_data, $unset_data);

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update', $table_name, $data, 'cms_update_after', array("{$menu_data['short_name']}_CATEGORY_EDIT", "修改{$menu_data['short_topic']}分類 ID: ({$id})"));

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function industry_category_del($id)
    {
        $table_name = 'industry_category';

        if ($id == '') {
            redirect($_SESSION['go_back_page']['url']);
        }

        // 不是陣列就轉為陣列
        if (!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得要刪除的檔案
        $sql = "SELECT industry_category.id
                FROM industry_category AS industry_category
                WHERE industry_category.id IN ? ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql, $filter_data);
        foreach ($res['result_data'] as $key => $value) {
            $delete_data = array(
                'filed_data' => array('status' => -2),
                'cond' => array('id' => $value['id'])
            );

            // 資料刪除並重新排序且刪除相應檔案
            $send_value = array("{$menu_data['short_name']}_CATEGORY_DEL", "刪除{$menu_data['short_topic']}分類 ID: ({$value['id']})");
            $this->common->command('update', $table_name, $delete_data, 'cms_delete_after', $send_value);
        }

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function industry_category_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }
            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);


            $this->industry_category_del($delete_data);
        }

        redirect($_SESSION['go_back_page']['url']);
    }
//聯絡分類-----------------------------------------------------------------------------------------------------------
    public function connection_category($page=1)
    {
        // 定義選單
        // $_SESSION['left_list_main_class'] = 'cms_connection';
        $_SESSION['left_list_sub_class'] = 'connection_category';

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/connection_category_add/";
        // $this->data['go_back_page'] = "/{$this->data['uri_first']}/connection_list/";

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/connection_category_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "connection_category";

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
        $sql = "SELECT connection_category.id, connection_category.category_name, connection_category.status,
                    connection_category.sort_id
                FROM connection_category
                WHERE status > -2 ";
        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= " AND (connection_category.category_name LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= " AND connection_category.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= " GROUP BY connection_category.id ORDER BY connection_category.sort_id ";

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
            $value['sub_url_title'] = "消息列表";
            $value['edit_url'] = "/{$this->data['uri_first']}/connection_category_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/connection_category_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

            $category_ids .= ($category_ids == "" ? "" : ",").$value['id'];
        }

        $this->data['table_list'] = $list;

        $this->load->view('/cms/connection/connection_category.html',$this->data);
    }

    public function connection_category_add()
    {
        // 定義選單
        // $_SESSION['left_list_main_class'] = 'cms_connection';
        $_SESSION['left_list_sub_class'] = 'connection_category';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                               //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/connection_category_add_check';                   //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','connection_category', ' `status` > -2 ');

        $this->load->view('/cms/connection/connection_category_add.html',$this->data);
    }

    public function connection_category_add_check()
    {
        $table_name = 'connection_category';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

    // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add_command('connection_category',' `status` > -2 ',$sort_radio,$sort_value);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );

        $unset_data = array('id','sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}分類"));

        //整理順序
        $this->sort->resort_command($table_name, ' `status` > -2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function connection_category_edit($id)
    {
        // 定義選單
        // $_SESSION['left_list_main_class'] = 'cms_connection';
        $_SESSION['left_list_sub_class'] = 'connection_category';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}分類";                                                                   //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/connection_category_edit_check';                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM connection_category WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        $this->load->view('/cms/connection/connection_category_edit.html',$this->data);
    }

    public function connection_category_edit_check()
    {
        $table_name = 'connection_category';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit_command($table_name, ' `status` > -2 ',$sort_radio,$old_sort,$new_sort);

        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','old_sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_CATEGORY_EDIT","修改{$menu_data['short_topic']}分類 ID: ({$id})"));

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function connection_category_del($id)
    {
        $table_name = 'connection_category';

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
        $sql = "SELECT connection_category.id
                FROM connection_category AS connection_category
                WHERE connection_category.id IN ? ";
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
        }

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

// 多選刪除處理
    public function connection_category_multiple_del($page_name)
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


            $this->connection_category_del($delete_data);


        }

        redirect($_SESSION['go_back_page']['url']);
    }


    public function connection_list($page = 1)
    {
        // 定義選單
        // $_SESSION['left_list_main_class'] = 'cms_connection';
        $_SESSION['left_list_sub_class']  = 'connection_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic     = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        // muki_printr($menu_name_list);        
        // muki_printr($menu_topic);exit;


        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($this->data['uri_second']);

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data          = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 定義表格資料
        $this->data['table_list'] = array();

        // 取得分類
        $this->load->model('select_data');
        $this->data['category_data'] = $this->select_data->get_class_data('connection_category', 'category_name');

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * add_pages_url : 定義新增連結
         * multiple_del_pages_url : 定義多選刪除連結
         * ajax_table_name : 定義ajax要處理的資料表名稱
         **/
        $this->data['own_pages_url']          = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        // $this->data['add_pages_url']          = "/{$this->data['uri_first']}/connection_list_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/connection_list_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name']        = "connection";

        /**
         * 定義狀態參數
         *
         * status_label : 定義處理狀態名稱
         **/
        $this->data['status_label'] = $this->data['_phrase']['reply_status'];

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword' => (isset($_GET['member_name']) != '' ? $_GET['member_name'] : ''), 'category_sel'=>'', 'start_date' => '', 'end_date' => '', 'status_sel' => '');
        $this->data  = $this->search_session->initSearch($search_data, $this->data, $post_data);


        // 定義資料庫搜尋
        $sql = "SELECT a.*, m.id AS member_id, c.category_name AS industry_category,
                IF(a.`modify_time` != '0000-00-00 00:00:00', a.`modify_time`, a.`create_time`) AS modify_time
                FROM connection_list AS a
                LEFT JOIN industry_category AS c ON a.industry_id = c.id
                LEFT JOIN member_list AS m ON a.contact_person_number = m.member_number
                WHERE 1 ";

        $filter_data = array();

        if (isset($_GET['member_name'])) {
            $this->data["keyword"] = $_GET['member_name'];
        }
        if (isset($_GET['member_phone'])) {
            $sql .= "AND a.contact_person_phone = ? ";
            $filter_data[] = $_GET['member_phone'];
        }
        if (isset($_GET['member_email'])) {
            $sql .= "AND a.contact_person_email = ? ";
            $filter_data[] = $_GET['member_email'];
        }
        if(isset($_GET['date'])){
            $sql .=" AND DATEDIFF(a.connection_date,NOW())<=0 AND DATEDIFF(a.connection_date,NOW())>- ? ";
            $filter_data[] = $_GET['date'];            
        }

        // 定義關鍵字搜尋
        if ($this->data["keyword"] != "") {
            $sql .= "AND ((a.contact_person_name like ?) || (a.contact_person_email like ?) || (a.contact_person_phone like ?)) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
            $filter_data[] = "%{$this->data["keyword"]}%";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

         // 定義分類搜尋
         if($this->data["category_sel"] != "") {
            $sql .= " AND a.connection_item LIKE ? ";
            $filter_data[] = "%{$this->data["category_sel"]}%";
        }

        // 定義狀態搜尋
        if ($this->data["status_sel"] != "") {
            $sql .= "AND a.inquire_status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql .= "ORDER BY a.connection_date DESC ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page'        => $page, //當前頁數
            'base_url'    => $this->data['own_pages_url'], //分頁URL
            'per_page'    => 30, //每頁顯示筆數
            'uri_segment' => 3, //URI哪一段為頁數
            'num_links'   => 3, //頁碼前後連結頁數
        );

        // 取得資料
        $return_data              = $this->common->select_pages($sql, $filter_data, $page_variable);
        $this->data['table_list'] = $return_data['table_list'];
        $this->data['total_rows'] = $return_data['total_rows'];
        $this->data['total_page'] = $return_data['total_page'];

        // 取得是否啟用黑名單驗證
        $system_status = $this->common->get_data_f1('content','system_conf',"code = 'SYSTEM_STATUS'");   
        $system_status = json_decode($system_status,TRUE);

        // 整理資料
        foreach ($this->data['table_list'] as $key => $value) {
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            if($system_status['black_list']==1){
                // 判斷封鎖狀態
                $black_list= isset($this->data['black_list']['email'])? $this->data['black_list']['email']: array();
                if(in_array($value['contact_person_email'],$black_list)){
                    $value['is_black'] = 1;
                } else{
                    $value['is_black'] = 0;
                }
            }
                       

            // 定義狀態
            $value['status_class'] = $this->data['_phrase']['process_status_class'][$value['inquire_status']];
            $value['status'] = $this->data['_phrase']['process_status'][$value['inquire_status']];

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/connection_list_edit/{$value['id']}";
            $value['del_url']  = "/{$this->data['uri_first']}/connection_list_del/{$value['id']}";
            $value['block_url'] = "/cms_system/admin_black_add/?email={$value['contact_person_email']}";
            $value['block_list_url'] = "/cms_system/admin_black_list/?email={$value['contact_person_email']}";

            $member_id= $this->common->get_data_f1('id','member_list','member_number= ?', $value['contact_person_number']);
            $value['agreement_add_url'] = "/cms_agreement_customer/add?member_id={$member_id}";     

            $this->data['table_list'][$key] = $value;
        }
        // echo $this->db->last_query();exit;
        $this->load->view('/cms/connection/connection_list.html', $this->data);
    }

    public function connection_list_edit($id)
    {
        // 定義選單
        // $_SESSION['left_list_main_class'] = 'cms_connection';
        $_SESSION['left_list_sub_class']  = 'connection_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic     = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
         **/
        $this->data['own_pages_title'] = "修改{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/connection_list_edit_check";

        // 定義存檔路徑
        $this->data['save_path'] = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";

        // 定義回覆狀態名稱
        $this->data['status_label'] = $this->data['_phrase']['process_status'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql                     = "SELECT a.*, m.id AS member_id, c.category_name AS industry_category,
                                    IF(a.`modify_time` != '0000-00-00 00:00:00', a.`modify_time`, a.`create_time`) AS modify_time
                                    FROM connection_list AS a
                                    LEFT JOIN industry_category AS c ON a.industry_id = c.id
                                    LEFT JOIN member_list AS m ON a.contact_person_number = m.member_number
                                    WHERE a.id = ? ";
        $filter_data             = array($id);
        $result_data             = $this->common->select_edit($sql, $filter_data);
        $this->data['form_list'] = $result_data;
        // muki_printr($this->data['form_list']);exit;
        // 取得內容檔案
        $sql = "SELECT * FROM connection_file
                WHERE connection_id = ? ";
        $filter_data = array($this->data['form_list']['id']);
        $result_data = $this->common->get_data($sql, $filter_data);
        $this->data['connection_file'] = $result_data['result_data'];
        $this->load->view('/cms/connection/connection_list_edit.html', $this->data);
    }

    public function connection_list_edit_check()
    {
        $table_name = 'connection_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data          = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data      = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 整理輸入資料
        $id          = $post_data['id'];
        $append_data = array(
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier'    => $_SESSION['admin_info']['account'],
        );
        $unset_data = array('id');
        $input_data = muki_data_arrange($post_data, $append_data, $unset_data);

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond'       => array('id' => $id),
        );

        $this->common->command('update', $table_name, $data, 'cms_update_after', array("{$menu_data['short_name']}_EDIT", "修改{$menu_data['short_topic']} ID: ({$id})"));

        redirect($_SESSION['go_back_page']['url']);
    }

    public function connection_list_del($id)
    {
        $table_name = 'connection';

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
        $sql         = "SELECT id, pic FROM {$table_name} WHERE id IN ? ";
        $filter_data = array($id);
        $res         = $this->common->get_data($sql, $filter_data);

        foreach ($res['result_data'] as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond'       => array('id' => $value['id']),
            );

            // 定義刪除檔案路徑
            $del_file_path = array(
                ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$value['pic']}",
                ".{$this->data['_upload_path']}/{$this->data['_pic_size_list']['connection_pic']}/{$value['pic']}",
            );

            // 資料刪除
            $send_value = array("{$menu_data['short_name']}_DEL", "刪除{$menu_data['short_topic']} ID: ({$value['id']})", '', array(), $del_file_path);
            $this->common->command('delete', $table_name, $data, 'cms_delete_after', $send_value);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function connection_list_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->connection_list_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }
}
