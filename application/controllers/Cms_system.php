<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_system extends CMS_Controller
{
    public function __construct()
    {
        parent::__construct();

        // 驗證是否有登入
        $this->is_login('cms/login');
    }

//選單列表-----------------------------------------------------------------------------------------------------------

    public function menu_list($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'menu_list';

        // 選單生成
        $this->cms_menu_generate->get_menu_data($_SESSION['admin_info']['id']);
        $this->data['_menu_list'] = $this->cms_menu_generate->analysis_data($_SESSION['menu_list']);

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($this->data['uri_second']);

        // 定義表格資料
        $this->data['table_list'] = array();

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * add_pages_url : 定義新增連結
         * multiple_del_pages_url : 定義多選刪除連結
         * ajax_table_name : 定義ajax要處理的資料表名稱
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/menu_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/menu_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "menu";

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
        $sql = "SELECT a.id,a.name,a.topic,a.status,a.sort_id,ifnull(count(b.id),0) AS num
        		FROM menu a LEFT JOIN menu_sub b ON a.id = b.menu_id
                WHERE 1 ";

        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (a.name like ? OR a.topic like ?) ";
            $keyword_data = array(
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%"
            );
            $filter_data = array_merge($filter_data,$keyword_data);
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND a.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }
        $sql.= "GROUP BY a.id ORDER BY a.sort_id ";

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
        foreach ($this->data['table_list'] as $key => $value) {
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的管理連結 & 文字
            $value['sub_url'] = "/{$this->data['uri_first']}/menu_sub_list/{$value['id']}";
            $value['sub_url_title'] = "子選單管理({$value['num']})";

            // 定義每筆資料的操作連結
            $value['edit_url'] =  "/{$this->data['uri_first']}/menu_edit/{$value['id']}";
            $value['del_url'] =  "/{$this->data['uri_first']}/menu_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/system/menu_list.html',$this->data);
    }

    public function menu_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'menu_list';

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = "新增{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/menu_add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','menu');

        $this->load->view('/cms/system/menu_add.html',$this->data);
    }

    public function menu_add_check()
    {
        $table_name = 'menu';

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 資料排序
        $sort_radio = $post_data['sort'];               //排序類型
        $sort_value = $post_data['sort_value'];         //排序值
        $sort_id = $this->sort->sort_add($table_name,$sort_radio,$sort_value);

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

        $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));

        redirect($_SESSION['go_back_page']['url']);
    }

    public function menu_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'menu_list';

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_name = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = "修改{$menu_name}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/menu_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM menu WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        $this->load->view('/cms/system/menu_edit.html',$this->data);
    }

    public function menu_edit_check()
    {
        $table_name = 'menu';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        $id = $post_data['id'];

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit($table_name,$sort_radio,$old_sort,$new_sort);

        // 整理輸入資料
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

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_ADD","修改{$menu_data['short_topic']} ID: ({$id})"));

        redirect($_SESSION['go_back_page']['url']);
    }

    public function menu_del($id)
    {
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

        foreach ($id as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value)
            );

            // 資料刪除並重新排序
            $send_value = array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})",'resort',array('menu'));
            $this->common->command('delete','menu',$data,'cms_delete_after',$send_value);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function menu_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->menu_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

//子選單列表-----------------------------------------------------------------------------------------------------------

    public function menu_sub_list($id,$page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'menu_list';

        // 選單生成
        $this->cms_menu_generate->get_menu_data($_SESSION['admin_info']['id']);
        $this->data['_menu_list'] = $this->cms_menu_generate->analysis_data($_SESSION['menu_list']);

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $filter_data = array($id);
        $menu_sub_name = $this->common->get_data_f1('topic','menu','id = ?',$filter_data);

        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($this->data['uri_second']);

        // 紀錄自身ID
        $this->data['id'] = $id;

        // 定義表格資料
        $this->data['table_list'] = array();

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * own_pages_url : 定義自身頁面連結
         * add_pages_url : 定義新增連結
         * multiple_del_pages_url : 定義多選刪除連結
         * ajax_table_name : 定義ajax要處理的資料表名稱
        **/
        $this->data['own_pages_title'] = "子選單管理({$menu_sub_name})";
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$id}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/menu_sub_add/{$id}";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/menu_sub_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "menu_sub";

        /**
         * 定義狀態參數
         *
         * status_label : 定義處理狀態名稱
        **/
        $this->data['status_label'] = $this->data['_phrase']['status'];                  //定義狀態名稱

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(),$this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 定義搜尋陣列
        $search_data = array('keyword' => '','status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT id,menu_id,name,topic,url,status,sort_id
        		FROM menu_sub
        	    WHERE menu_id = ? ";
        $filter_data = array($id);

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (name like ? OR topic like ? OR url like ?) ";
            $keyword_data = array(
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%"
            );
            $filter_data = array_merge($filter_data,$keyword_data);
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }
        $sql.= "ORDER BY sort_id ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 30,                               //每頁顯示筆數
            'uri_segment' => 4,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得資料
        $return_data = $this->common->select_pages($sql,$filter_data,$page_variable);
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
            $value['edit_url'] =  "/{$this->data['uri_first']}/menu_sub_edit/{$value['menu_id']}/{$value['id']}";
            $value['del_url'] =  "/{$this->data['uri_first']}/menu_sub_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/system/menu_sub_list.html',$this->data);
    }

    public function menu_sub_add($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'menu_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = '新增子選單';
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/menu_sub_add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $this->data['id'] = $id;

        // 取得最大排序
        $filter_data = array($this->data["id"]);
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','menu_sub',"menu_id = ? ",$filter_data);

        $this->load->view('/cms/system/menu_sub_add.html',$this->data);
    }

    public function menu_sub_add_check()
    {
        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        $id = $post_data['id'];

        // 資料排序
        $sort_radio = $post_data['sort'];           //排序類型
        $sort_value = $post_data['sort_value'];     //排序值
        $sort_id = $this->sort->sort_add_cond('menu_sub','menu_id',$id,$sort_radio,$sort_value);

        // 整理輸入資料
        $append_data = array(
            'menu_id' => $id,
            'sort_id' => $sort_id,
            'is_company' => isset($post_data['is_company']) ? $post_data['is_company'] : 0,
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

        $this->common->command('insert','menu_sub',$data,'cms_insert_after',array('MENU_SUB_ADD','新增子選單'));

        redirect($_SESSION['go_back_page']['url']);
    }

    public function menu_sub_edit($menu_id,$id)
    {
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'menu_list';

        // 選單 & 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = '修改子選單';                   // 定義自身頁面名稱
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/menu_sub_edit_check";                   //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM menu_sub WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        $this->load->view('/cms/system/menu_sub_edit.html',$this->data);
    }

    public function menu_sub_edit_check()
    {
        $table_name = 'menu_sub';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        $id = $post_data['id'];
        $menu_id = $post_data['menu_id'];

        //強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit_cond($table_name,'menu_id',$menu_id,$sort_radio,$old_sort,$new_sort);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'is_company' => isset($post_data['is_company']) ? $post_data['is_company'] : 0,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','menu_id','sort','old_sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array('MENU_SUB_EDIT',"修改子選單 ID: ({$id})"));

        redirect($_SESSION['go_back_page']['url']);
    }

    public function menu_sub_del($id)
    {
        $table_name = 'menu_sub';

        if($id == ''){
            redirect($_SESSION['go_back_page']['url']);
        }

        // 不是陣列就轉為陣列
        if(!is_array($id)) {
            $id = array($id);

            // 取得主選單ID
            $filter_data = array($id);
            $menu_id = $this->common->get_data_f1('menu_id',$table_name,"id IN ?",$filter_data);
        }

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_sub_name = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        foreach ($id as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value)
            );

            // 資料刪除並重新排序
            $send_value = array('MENU_SUB_DEL',"刪除子選單 ID: ({$value['id']})",'resort_cond',array($table_name,'menu_id',$menu_id));
            $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function menu_sub_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->menu_sub_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

//icon參考頁-----------------------------------------------------------------------------------------------------------

    public function icon_view()
    {
        $this->load->view('/cms/system/icon_view.html',$this->data);
    }

//系統操作紀錄---------------------------------------------------------------------------------------------------------

    public function operation_logs($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'operation_logs';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 定義頁面參數
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['table_list'] = array();

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword' => '','account_sel' => '','start_time' => '','end_time' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT admin_logs.op_code, admin_logs.op_content, admin_logs.op_ip,
                       admin_logs.create_time, admin_user.account, admin_user.name
        		FROM admin_logs AS admin_logs
                    LEFT JOIN admin_user AS admin_user ON admin_logs.user_id = admin_user.id
        		WHERE 1 ";

        $filter_data = array();

        // 定義管理員帳號不是公司權限時，只可看非公司權限帳號的紀錄
        if($_SESSION['admin_info']['is_company'] == 0) {
            $sql.= "AND admin_user.is_company = ? ";
            $filter_data[] = $_SESSION['admin_info']['is_company'];
        }

        // 定義關鍵字搜尋
        if($this->data['keyword'] != "") {
            $sql.= "AND (admin_user.account like ? OR admin_user.name like ? OR admin_logs.op_code like ? ) ";
            $keyword_data = array(
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%"
            );
            $filter_data = array_merge($filter_data,$keyword_data);
        }

        // 定義開始時間搜尋
        if($this->data['start_time'] != "") {
            $sql.= "AND admin_logs.create_time >= ? ";
            $filter_data[] = "{$this->data['start_time']} 00:00:00";
        }

        // 定義結束時間搜尋
        if($this->data['end_time'] != "") {
            $sql.= "AND admin_logs.create_time <= ? ";
            $filter_data[] = "{$this->data['end_time']} 23:59:59";
        }
        $sql.= "ORDER BY admin_logs.create_time desc ";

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

        $this->load->view('/cms/system/operation_logs.html',$this->data);
    }

    public function error_logs($resolved='', $page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'error_logs';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 定義頁面參數
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['table_list'] = array();

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        /**
         * 定義通報/解決 狀態參數
         *
         * status_label : 定義處理狀態名稱
        **/
        $this->data['whether_label'] = $this->data['_phrase']['whether'];
        $this->data['process_status_label'] = $this->data['_phrase']['process_status'];


        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT * FROM error_logs WHERE 1 ";

        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data['keyword'] != "") {
            $sql.= "AND (error_logs.error_code like ? OR error_logs.error_message like ? OR error_logs.related_info like ? ) ";
            $keyword_data = array(
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%"
            );
            $filter_data = array_merge($filter_data,$keyword_data);
        }

        if($resolved != "") {
            $sql.= "AND error_logs.resolved = ? ";
            $filter_data[] = $resolved;
        }

        $sql.= "ORDER BY resolved asc, error_logs.create_time desc ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 100,                               //每頁顯示筆數
            'uri_segment' => 4,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得資料
        $return_data = $this->common->select_pages($sql,$filter_data,$page_variable);
        $this->data['table_list'] = $return_data['table_list'];
        $this->data['total_rows'] = $return_data['total_rows'];
        $this->data['total_page'] = $return_data['total_page'];

        // 整理資料
        foreach ($this->data['table_list'] as $key => $value) {

            // 定義 通報/解決 狀態
            $value['notified_class'] = $this->data['_phrase']['whether_class'][$value['notified']];
            $value['notified_str'] = $this->data['whether_label'][$value['notified']];

            $value['resolved_class'] = $this->data['_phrase']['process_status_class'][$value['resolved']];
            $value['resolved_str'] = $this->data['process_status_label'][$value['resolved']];

            $this->data['table_list'][$key] = $value;
        }


        $this->load->view('/cms/system/error_logs.html',$this->data);
    }

//管理員帳號列表-----------------------------------------------------------------------------------------------------------

    public function admin_list($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'admin_list';

        // 選單生成
        $this->cms_menu_generate->get_menu_data($_SESSION['admin_info']['id']);
        $this->data['_menu_list'] = $this->cms_menu_generate->analysis_data($_SESSION['menu_list']);

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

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
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/admin_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/admin_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "admin_user";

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
        $sql = "SELECT id, name, account, status,
                       IF(modify_time != '0000-00-00 00:00:00', modify_time, create_time) AS modify_time
        	   FROM admin_user
        	   WHERE 1 ";

        $filter_data = array();

        // 不為公司用帳號，不可看到公司用相關帳號
        if($_SESSION['admin_info']['is_company'] == 0) {
            $sql.= "AND is_company = 0 ";
        }

        // 權限為管理員，只可以看到自己
        if($_SESSION['admin_info']['competence'] == '2') {
            $sql.= "AND id = ? ";
            $filter_data[] = $_SESSION['admin_info']['id'];
        }

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (name like ? OR account like ?)";
            $keyword_data = array(
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%"
            );
            $filter_data = array_merge($filter_data,$keyword_data);
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "ORDER BY create_time DESC ";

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
        foreach ($this->data['table_list'] as $key => $value) {
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義狀態
            $value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];
            $value['status_str'] = $this->data['status_label'][$value['status']];

            // 定義每筆資料的操作連結
            $value['edit_url'] =  "/{$this->data['uri_first']}/admin_edit/{$value['id']}";
            $value['del_url'] =  "/{$this->data['uri_first']}/admin_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/system/admin_list.html',$this->data);
    }

    public function admin_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'admin_list';

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = "新增{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/admin_add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取全部的選單
        $sql = "SELECT menu_sub.id,menu.topic AS main_topic,menu_sub.topic
                FROM menu AS menu LEFT JOIN menu_sub AS menu_sub on menu.id = menu_sub.menu_id
                WHERE menu.status = 1 AND menu_sub.status = 1 AND is_company = 0 AND admin_access_only = 0
                ORDER BY menu.sort_id,menu_sub.sort_id ";
        $return_data = $this->common->get_data($sql);



        $this->data['num_rows'] = $return_data['num_rows'];
        $this->data['menu_list'] = $return_data['result_data'];

        $this->load->view('/cms/system/admin_add.html',$this->data);
    }

    public function admin_add_check()
    {
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 整理輸入資料
        $append_data = array(
            'password' => md5($post_data['password']),
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'competence' => '2', //指定為一般管理者
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('password_chk','auth', 'ci_csrf_token');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 移除未用到的欄位
        $input_data = $this->cms_common->unset_unused_postcolumn('admin_user', $input_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $res = $this->common->command('insert','admin_user',$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));
        $admin_user_id = $res['value'];

        // 新增管理員權限資料
        if($res['result']) {
            if(is_array($post_data['auth'])) {
                foreach ($post_data['auth'] as $value) {
                    $auth_data['filed_data'][] = array(
                        'admin_user_id' => $res['value'],
                        'menu_sub_id' => $value
                    );
                }
                $this->common->command('insert_batch','admin_auth',$auth_data);
            }
        }

        // 新增會員登入信箱白名單
        foreach($post_data['email_list_id'] as $key => $val){
            $data = array(
                'filed_data' => array(
                    'admin_user_id' => $admin_user_id,
                    'email' => $post_data['email_list_email'][$key],
                    'name' => $post_data['email_list_name'][$key],
                    'status' => 1,
                    'modifier' =>  $_SESSION['admin_info']['account'],
                    'create_time' => date('Y-m-d H:i:s'),
                    'modify_time' => date('Y-m-d H:i:s')
                ),
                'cond' => array()
            );
    
            $res = $this->common->command('insert','admin_white_list',$data,'cms_insert_after',array("white_add_ADD","新增白名單"));
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    public function admin_edit($id)
    {
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'admin_list';

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

         /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = "修改{$menu_topic}";                                                               //定義自身頁面標題
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/admin_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM admin_user WHERE id = ? ";
        $filter_data = array($id);

        // 不為公司用帳號，不可看到公司用相關帳號
        if($_SESSION['admin_info']['is_company'] == 0) {
            $sql.= "AND is_company = 0 ";
        }

        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        // 取全部的選單
        $where = '';

        // 不為公司用帳號，不可看到僅限公司帳號操作的選單
        if($this->data['form_list']['is_company'] == 0) {
            $where = "AND menu_sub.is_company = 0 ";
        }

        // 不為Admin帳號，不可看到僅限Admin帳號操作的選單(僅權限0/1 最高級別可以)
        if($this->data['form_list']['competence'] > 1){
            $where .= "AND menu_sub.admin_access_only = 0 ";
        } 
        
        $sql = "SELECT menu_data.*,
                IF(admin_auth.admin_user_id is null,'','selected') AS selected
        FROM (
            SELECT menu_sub.id, menu.topic AS main_topic, menu_sub.topic, menu.sort_id AS sort,
                    menu_sub.sort_id AS sub_sort
            FROM menu AS menu LEFT JOIN menu_sub AS menu_sub ON menu.id = menu_sub.menu_id
            WHERE menu.status = 1 AND menu_sub.status = 1 {$where} 
            ORDER BY menu.sort_id,menu_sub.sort_id
        ) AS menu_data
        LEFT JOIN admin_auth AS admin_auth ON menu_data.id = admin_auth.menu_sub_id AND admin_auth.admin_user_id = ?
        ORDER BY menu_data.sort,menu_data.sub_sort ";

        $filter_data = array($id);
        $result_data = $this->common->get_data($sql,$filter_data);
        $this->data['num_rows'] = $result_data['num_rows'];
        $this->data['menu_list'] = $result_data['result_data'];



        $sql = "SELECT * FROM admin_white_list
                WHERE admin_user_id = ? AND status > 0
                ORDER BY modify_time ";
        $filter_data = array($id);
        $result_data = $this->common->get_data($sql,$filter_data);

        $this->data['email_list'] = $result_data['result_data'];


        $this->load->view('/cms/system/admin_edit.html',$this->data);
    }

    public function admin_edit_check()
    {
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $id = $post_data['id'];
        $auth = $post_data['auth'];
        $password = $post_data['password'];
        $password_chk = $post_data['password_chk'];

        //如果是最高管理者 且 編輯自己的啟用狀態  則強制為1
        $status = 1;
        if (isset($post_data['status'])) $status = $post_data['status'];
        // 整理輸入資料
        $append_data = array(
            'status' => $status,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','password_chk','auth', 'ci_csrf_token');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 做密碼的處理
        if($post_data['password'] != '') {
            $input_data['password'] = md5($post_data['password']);
        } else {
            unset($input_data['password']);
        }
        // 移除未用到的欄位
        $input_data = $this->cms_common->unset_unused_postcolumn('admin_user', $input_data);

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $res = $this->common->command('update','admin_user',$data,'cms_update_after',array("{$menu_data['short_name']}_ADD","修改{$menu_data['short_topic']} ID: ({$id})"));

        if($res['result']) {
            // 總管理員才可以改權限
            if($_SESSION['admin_info']['competence'] == '1') {

                // 取得當前權限
                $admin_auth = array();
                $sql = "SELECT menu_sub_id FROM admin_auth WHERE admin_user_id = ? ";
                $filter_data = array($id);
                $result_data = $this->common->get_data($sql,$filter_data);
                $num_rows = $result_data['num_rows'];
                if($num_rows > 0) {
                    foreach ($result_data['result_data'] as $item) {
                        $admin_auth[] = $item['menu_sub_id'];
                    }
                }

                // 權限比對
                $diff_arr_left = array_diff_assoc($admin_auth,$auth);
                $diff_arr_right = array_diff_assoc($auth,$admin_auth);
                $diff_arr_left_num = count($diff_arr_left);
                $diff_arr_right_num = count($diff_arr_right);

                if($diff_arr_left_num != 0 or $diff_arr_right_num != 0) {
                    // 刪除資料
                    $data = array(
                        'filed_data' => array(),
                        'cond' => array('admin_user_id'=>$id)
                    );
                    $this->common->command('delete','admin_auth',$data);

                    // 整理權限資料，並批次新增
                    if(!empty($auth)) {
                        foreach ($auth as $value) {
                            $auth_data['filed_data'][] = array(
                                'admin_user_id' => $id,
                                'menu_sub_id' => $value
                            );
                        }
                        $this->common->command('insert_batch','admin_auth',$auth_data);
                    }
                }
            }
        }

        // 登入email管理
        $sql = "SELECT id FROM admin_white_list WHERE admin_user_id = ? ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql,$filter_data);

        foreach($res['result_data'] as $key => $val){
            // 已存在的資料庫的資料未被提交則註銷/移除 該筆資料
            if(!isset($post_data['email_list_id']) || !in_array($val['id'],$post_data['email_list_id'])){
                $data = array(
                    'filed_data' => array('status' => -2),
                    'cond' => array('id' => $val['id'])
                );
                $this->common->command('update', 'admin_white_list', $data);
            }

            $exist_email_id[] = $val['id'];
        }

        foreach($post_data['email_list_id'] as $key => $email_id){
            if(isset($exist_email_id) && in_array($email_id, $exist_email_id)){
                // 有存在就用更新的
                $data = array(
                    'filed_data' => array(
                        'email' => $post_data['email_list_email'][$key],
                        'name' => $post_data['email_list_name'][$key],
                        'modify_time' => date('Y-m-d H:i:s')
                    ),
                    'cond' => array('id' => $email_id)
                );
                $this->common->command('update', 'admin_white_list', $data,'cms_insert_after',array("white_edit","更新白名單"));

            } else{
                // 不存在就用新增的
                $data = array(
                    'filed_data' => array(
                        'admin_user_id' => $id,
                        'email' => $post_data['email_list_email'][$key],
                        'name' => $post_data['email_list_name'][$key],
                        'status' => 1,
                        'modifier' =>  $_SESSION['admin_info']['account'],
                        'create_time' => date('Y-m-d H:i:s'),
                        'modify_time' => date('Y-m-d H:i:s')
                    ),
                    'cond' => array()
                );
        
                $res = $this->common->command('insert','admin_white_list',$data,'cms_insert_after',array("white_add_ADD","新增白名單"));

            }
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    public function admin_del($id)
    {
        $table_name = 'admin_user';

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

        foreach ($id as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value)
            );

            // 資料刪除
            $this->common->command('delete','admin_user',$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function admin_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->admin_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }
//帳號黑白名單設定-----------------------------------------------------------------------------------------------------------

    public function admin_white_list($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'admin_white_list';

        // 選單生成
        $this->cms_menu_generate->get_menu_data($_SESSION['admin_info']['id']);
        $this->data['_menu_list'] = $this->cms_menu_generate->analysis_data($_SESSION['menu_list']);

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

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
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/admin_white_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/admin_white_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "admin_white_list";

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
        $sql = "SELECT * FROM admin_white_list WHERE 1 ";

        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {

            $sql.= "AND (email like ? OR ip like ? OR domain like ? )";
            $keyword_data = array(
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%"
            );
            $filter_data = array_merge($filter_data,$keyword_data);
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "ORDER BY create_time DESC ";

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
        foreach ($this->data['table_list'] as $key => $value) {
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義狀態
            $value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];
            $value['status_str'] = $this->data['status_label'][$value['status']];

            // 定義每筆資料的操作連結
            $value['edit_url'] =  "/{$this->data['uri_first']}/admin_white_edit/{$value['id']}";
            $value['del_url'] =  "/{$this->data['uri_first']}/admin_white_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/system/admin_white_list.html',$this->data);
    }
 
    function admin_white_add()
    {
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);



        $res= $this->db->select('count(email) as exist_email')->from('admin_white_list')->where('email',$post_data['email'])->get()->result_array();
        $exist_email= $res[0]['exist_email'];

        if($exist_email>0){  
             $_SESSION['CMS_MESSAGE'] = array(
                'message' => "請以 編輯 或 刪除後再新增 的方式進行修改",
                'title' => "此EMAIL已存在"
            );
            $this->session->mark_as_flash('CMS_MESSAGE');
            redirect("/cms_system/admin_white_list");    
        }

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 整理輸入資料
        $append_data = array(
            'admin_user_id' => isset($post_data['admin_user_id'])?$post_data['admin_user_id']:'',//指定帳號(保留功能)
            'create_time' => date('Y-m-d H:i:s'),
            'modify_time' => date('Y-m-d H:i:s'),            
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data= array();
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $res = $this->common->command('insert','admin_white_list',$data,'cms_insert_after',array("white_add_ADD","新增白名單"));


        redirect("/cms_system/admin_white_list");        
    }

    function admin_white_del($id)
    {
        $table_name = 'admin_white_list';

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

        foreach ($id as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value)
            );

            // 資料刪除
            $this->common->command('delete',$table_name,$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
        }

        redirect($_SESSION['go_back_page']['url']);
    }
    // 多選刪除處理
    public function admin_white_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->admin_white_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }


    public function admin_black_list($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'admin_black_list';

        // 選單生成
        $this->cms_menu_generate->get_menu_data($_SESSION['admin_info']['id']);
        $this->data['_menu_list'] = $this->cms_menu_generate->analysis_data($_SESSION['menu_list']);

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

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
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/admin_black_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/admin_black_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "admin_black_list";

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
        $sql = "SELECT * FROM admin_black_list WHERE 1 ";

        $filter_data = array();

        if(isset($_GET['email'])){
            $sql.= "AND (email = ?)";
            $filter_data[] = $_GET['email'];            
        }


        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {

            $sql.= "AND (email like ? OR ip like ? OR domain like ? )";
            $keyword_data = array(
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%"
            );
            $filter_data = array_merge($filter_data,$keyword_data);
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "ORDER BY create_time DESC ";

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
        foreach ($this->data['table_list'] as $key => $value) {
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義狀態
            $value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];
            $value['status_str'] = $this->data['status_label'][$value['status']];

            // 定義每筆資料的操作連結
            $value['edit_url'] =  "/{$this->data['uri_first']}/admin_black_edit/{$value['id']}";
            $value['del_url'] =  "/{$this->data['uri_first']}/admin_black_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/system/admin_black_list.html',$this->data);
    }
 
    function admin_black_add()
    {
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        if(isset($post_data['email']) AND $post_data['email']!=''){  

            // 強制移除最後1筆記錄
            $this->history_page->removeHistoryDesc();

            // 整理輸入資料
            $append_data = array(
                'admin_user_id' => isset($post_data['admin_user_id'])?$post_data['admin_user_id']:'',//指定帳號(保留功能)
                'create_time' => date('Y-m-d H:i:s'),
                'modify_time' => date('Y-m-d H:i:s'),            
                'modifier' => $_SESSION['admin_info']['account']
            );
            $unset_data= array();
            $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

            // 新增資料
            $data = array(
                'filed_data' => $input_data,
                'cond' => array()
            );

            $res = $this->common->command('insert','admin_black_list',$data,'cms_insert_after',array("Blacklist_ADD","新增黑名單"));

            
            redirect("/cms_system/admin_black_list"); 

        } elseif(isset($_GET['email']) AND $_GET['email']!=''){
            $get_data = array(
                'email' => $_GET['email'],
                'ip' => isset($_GET['ip'])? $_GET['ip']: '',
                'domain' => isset($_GET['domain'])? $_GET['domain']: '',
            );

            // 整理輸入資料
            $append_data = array(
                'status' => 1,
                'admin_user_id' => isset($post_data['admin_user_id'])?$post_data['admin_user_id']:'',//指定帳號(保留功能)
                'create_time' => date('Y-m-d H:i:s'),
                'modify_time' => date('Y-m-d H:i:s'),            
                'modifier' => $_SESSION['admin_info']['account']
            );
            $unset_data= array();
            $input_data = muki_data_arrange($get_data,$append_data,$unset_data);

            // 新增資料
            $data = array(
                'filed_data' => $input_data,
                'cond' => array()
            );

            $res = $this->common->command('insert','admin_black_list',$data,'cms_insert_after',array("Blacklist_ADD","新增黑名單"));

            redirect($_SESSION['go_back_page']['url']);

        } else{
            redirect("/cms_system/admin_black_list");    
        }



    }

    function admin_black_del($id)
    {
        $table_name = 'admin_black_list';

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

        foreach ($id as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value)
            );

            // 資料刪除
            $this->common->command('delete',$table_name,$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
        }

        redirect($_SESSION['go_back_page']['url']);
    }
    // 多選刪除處理
    public function admin_black_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->admin_black_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

//產品資訊設定-----------------------------------------------------------------------------------------------------------

    public function product_info()
    {
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'product_info';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = $menu_topic;
        $this->data["check_pages_url"] = "/{$this->data['uri_first']}/product_info_check";

         /**
         * 定義狀態參數
         *
         * category_level_label : 定義產品分類層級名稱
         * spec_level_label : 定義產品規格層級名稱
        **/
        $this->data['category_level_label'] = $this->data['_phrase']['product_category_level'];
        $this->data['spec_level_label'] = $this->data['_phrase']['product_spec_level'];

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT code, data_type, content FROM system_conf WHERE code LIKE 'PRODUCT_INFO'";
        $filter_data = array();
        $res = $this->common->get_data($sql,$filter_data,'SINGEL');
        $result_data = $res['result_data'];

        if($result_data['data_type'] == 'json') {
            $result_data['sys_value_analysis'] = json_decode($result_data['content'], TRUE);
        } else {
            $result_data['sys_value_analysis'] = $result_data['content'];
        }

        // 整理資料
        foreach ($result_data as $key => $value) {
            switch ($key) {
                case 'code':
                    $this->data['form_list'][$key] = $value;
                    break;

                case 'content':
                    if($result_data['data_type'] == 'json') {
                        $content_analysis = json_decode($result_data['content'], TRUE);

                        foreach ($content_analysis as $analysis_key => $analysis_value) {
                            $this->data['form_list'][$analysis_key] = $analysis_value;
                        }
                    } else {
                        $result_data['content'] = $result_data['content'];
                    }
                    break;
            }
        }

        $this->load->view("/cms/system/product_info.html",$this->data);
    }

    public function product_info_check()
    {
        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 整理輸入資料
        $code = $post_data['code'];
        $append_data = array(
            'temperature_level_status' => isset($post_data['temperature_level_status']) ? $post_data['temperature_level_status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('code');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 修改資料
        $data = array(
            'filed_data' => array('content' => json_encode($input_data,JSON_UNESCAPED_UNICODE)),
            'cond' => array('code' => $code)
        );

        // 開啟資料庫交易
        $this->db->trans_start();

        $this->common->command('update', 'system_conf', $data, 'cms_update_after', array("{$menu_data['short_name']}_SET", "{$menu_data['short_topic']}設定"));

        if($append_data['temperature_level_status'] == 0) {
            $data = array(
                'filed_data' => array('status' => 0),
                'cond' => array('temperature_level >' => 1)
            );

            $this->common->command('update', 'freight_class_interval', $data);
        } else {
            $data = array(
                'filed_data' => array('status' => 1),
                'cond' => array('temperature_level >' => 1)
            );

            $this->common->command('update', 'freight_class_interval', $data);
        }

        // 執行資料庫交易
        $this->db->trans_complete();

        redirect($_SESSION['go_back_page']['url']);
    }

//產品步驟設定-----------------------------------------------------------------------------------------------------------

    public function product_step($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'product_step';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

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
         * ajax_table_name : 定義ajax要處理的資料表名稱
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = "";
        $this->data['ajax_table_name'] = "product_step";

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
        $sql = "SELECT id, name, topic, status, sort_id,
                       IF(modify_time != '0000-00-00 00:00:00', modify_time, create_time) AS modify_time
                FROM product_step
                WHERE 1 ";

        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (topic LIKE ? OR name LIKE ?) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "ORDER BY sort_id ";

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
        foreach ($this->data['table_list'] as $key => $value) {
            // 定義狀態
            $value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];
            $value['status_str'] = $this->data['_phrase']['status'][$value['status']];

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/product_step_edit/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/system/product_step.html',$this->data);
    }

    public function product_step_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'product_step';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = "修改{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/product_step_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM product_step WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        $this->load->view('/cms/system/product_step_edit.html',$this->data);
    }

    public function product_step_edit_check()
    {
        $table_name = 'product_step';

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

        if($post_data['name'] == 'product_info' OR ($post_data['name'] != 'product_info' AND ($new_sort == 1 OR $sort_radio == 1))) {
            $sort_id = $old_sort;
        } else {
            $sort_id = $this->sort->sort_edit($table_name,$sort_radio,$old_sort,$new_sort);
        }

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

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        redirect($_SESSION['go_back_page']['url']);
    }

//訂單資訊設定-----------------------------------------------------------------------------------------------------------

    public function orders_info()
    {
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'orders_info';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = $menu_topic;
        $this->data["check_pages_url"] = "/{$this->data['uri_first']}/orders_info_check";

         /**
         * 定義狀態參數
         *
         * check_checkout_record_type_label : 定義購物車勾選紀錄類型名稱
        **/
        $this->data['check_checkout_record_type_label'] = $this->data['_phrase']['check_checkout_record_type'];

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT code, data_type, content FROM system_conf WHERE code LIKE 'ORDERS_INFO'";
        $filter_data = array();
        $res = $this->common->get_data($sql,$filter_data,'SINGEL');
        $result_data = $res['result_data'];

        if($result_data['data_type'] == 'json') {
            $result_data['sys_value_analysis'] = json_decode($result_data['content'], TRUE);
        } else {
            $result_data['sys_value_analysis'] = $result_data['content'];
        }

        // 整理資料
        foreach ($result_data as $key => $value) {
            switch ($key) {
                case 'code':
                    $this->data['form_list'][$key] = $value;
                    break;

                case 'content':
                    if($result_data['data_type'] == 'json') {
                        $content_analysis = json_decode($result_data['content'], TRUE);

                        foreach ($content_analysis as $analysis_key => $analysis_value) {
                            $this->data['form_list'][$analysis_key] = $analysis_value;
                        }
                    } else {
                        $result_data['content'] = $result_data['content'];
                    }
                    break;
            }
        }

        $this->load->view("/cms/system/orders_info.html",$this->data);
    }

    public function orders_info_check()
    {
        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 整理輸入資料
        $code = $post_data['code'];
        $append_data = array(
            'check_checkout_status' => isset($post_data['check_checkout_status']) ? $post_data['check_checkout_status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('code');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 修改資料
        $data = array(
            'filed_data' => array('content' => json_encode($input_data,JSON_UNESCAPED_UNICODE)),
            'cond' => array('code' => $code)
        );

        $this->common->command('update', 'system_conf', $data, 'cms_update_after', array("{$menu_data['short_name']}_SET", "{$menu_data['short_topic']}設定"));

        redirect($_SESSION['go_back_page']['url']);
    }

//訂單各項金額設定-----------------------------------------------------------------------------------------------------------

    public function orders_various_price($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'orders_various_price';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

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
         * ajax_table_name : 定義ajax要處理的資料表名稱
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = "";
        $this->data['ajax_table_name'] = "orders_various_price";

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
        $sql = "SELECT id, variable_name, topic, operator, status, sort_id
                FROM orders_various_price
                WHERE 1 ";

        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND topic LIKE ? ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "ORDER BY sort_id ";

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
        foreach ($this->data['table_list'] as $key => $value) {
            // 定義狀態
            $value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];
            $value['status_str'] = $this->data['_phrase']['status'][$value['status']];

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/system/orders_various_price.html',$this->data);
    }

//訂單各項金額設定-----------------------------------------------------------------------------------------------------------

    public function orders_freight_discount_priority($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'orders_freight_discount_priority';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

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
         * ajax_table_name : 定義ajax要處理的資料表名稱
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = "";
        $this->data['ajax_table_name'] = "orders_freight_discount_priority";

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
        $search_data = array('status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT id, temperature_level, status, sort_id
                FROM orders_freight_discount_priority
                WHERE 1 ";

        $filter_data = array();

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "ORDER BY sort_id ";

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
        foreach ($this->data['table_list'] as $key => $value) {
            // 定義溫層名稱
            $value['temperature_level_str'] = $this->data['_phrase']['temperature_level'][$value['temperature_level']];

            // 定義狀態
            $value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];
            $value['status_str'] = $this->data['_phrase']['status'][$value['status']];

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/system/orders_freight_discount_priority.html',$this->data);
    }

//通知信列表-----------------------------------------------------------------------------------------------------------

    public function sending_list($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'sending_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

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
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/sending_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/sending_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "sending_list";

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
        $sql = "SELECT id, name, topic, status, view_url AS view_name,
                       IF(modify_time != '0000-00-00 00:00:00', modify_time, create_time) AS modify_time
                FROM sending_list
                WHERE 1 ";

        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (topic like ?) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "ORDER BY id ";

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
        foreach ($this->data['table_list'] as $key => $value) {
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/sending_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/sending_del/{$value['id']}";
            $value['view_url'] = "/{$this->data['uri_first']}/sending_view/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/system/sending_list.html',$this->data);
    }

    public function sending_add()
    {
        // 載入email訊息
        $this->load->library('auto_message/email_message');

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'sending_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = "新增{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/sending_add_check";

        $this->data['mail_label'] = $this->data['_phrase']['message_label']['mail'];    // 定義郵件內容可使用標籤

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 定義郵件內容可使用標籤
        $this->data['mail_label'] = $this->email_message->get_replace_label();

        $this->load->view('/cms/system/sending_add.html',$this->data);
    }

    public function sending_add_check()
    {
        $table_name = 'sending_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content','memo');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 整理輸入資料
        $append_data = array(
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

        $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));

        redirect($_SESSION['go_back_page']['url']);
    }

    public function sending_edit($id)
    {
        // 載入email訊息
        $this->load->library('auto_message/email_message');

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_system';
        $_SESSION['left_list_sub_class'] = 'sending_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = "修改{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/sending_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM sending_list WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        // 定義郵件內容可使用標籤
        $this->data['mail_label'] = $this->email_message->get_replace_label($this->data['form_list']['name']);

        $this->load->view('/cms/system/sending_edit.html',$this->data);
    }

    public function sending_edit_check()
    {
        $table_name = 'sending_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content','memo');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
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

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        redirect($_SESSION['go_back_page']['url']);
    }

    public function sending_del($id)
    {
        $table_name = 'sending_list';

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

        foreach ($id as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value)
            );

            // 資料刪除
            $this->common->command('delete',$table_name,$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function sending_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->sending_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    public function sending_view($id)
    {
        // 載入email訊息函示庫
        $config_data = array('display_show' => TRUE);
        $this->load->library('auto_message/email_message', $config_data);

        // 顯示資料
        $sql = "SELECT * FROM sending_list WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);

        //程式名稱
        switch ($result_data['name']) {
            //聯絡我們通知信
            case 'contact_us_notice':
                $send_data = array(
                    'email' => 'mukicloud@gmail.com',
                    'name' => '聯絡人名稱',
                    'create_time' => date('Y.m.d H:i'),
                );
                $ask_content = '測試留言內容';

                $this->email_message->contact_us_notice($send_data, $ask_content);
                break;

            //聯絡我們回覆通知信
            case 'send_contact_reply':
                $send_data = array(
                    'email' => 'mukicloud@gmail.com',
                    'name' => '聯絡人名稱',
                    'create_time' => date('Y.m.d H:i'),
                );
                $ask_time = date('Y.m.d H:i');
                $ask_content = '測試留言內容';
                $reply_content = '測試回覆內容';

                $this->email_message->send_contact_reply($send_data, $ask_time, $ask_content, $reply_content);
                break;

            //會員註冊通知信
            case 'member_register_notice':
                $send_data = array(
                    'email' => 'mukicloud@gmail.com',
                    'member_name' => '測試會員',
                    'account' => 'muki_test',
                );

                $this->email_message->member_register_notice($send_data);
                break;

            //會員忘記密碼通知信
            case 'member_forget_password_notice':
                $send_data = array(
                    'email' => 'mukicloud@gmail.com',
                    'member_name' => '測試會員',
                    'id' => 1,
                    'account' => 'muki_test',
                );

                // 產生隨機密碼(8碼)
                $rand_number = mt_rand(0, strtotime('now'));
                $new_password = str_pad(substr($rand_number, 0, 8), 8, 0, STR_PAD_LEFT);

                $this->email_message->member_forget_password_notice($send_data, $new_password);
                break;

            //訂單成立通知信
            case 'orders_create_notice':
                // 訂單品項
                $orders_detail_data = array(
                    array('product_name' => 'MULTI POCHETTE ACCESSOIRES','product_spec_main_name_1'=>'規格','product_spec_detail_name_1'=>'單一規格','amount'=>1,'real_price'=>123,'total_price'=>100),
                    array('product_name' => 'Yeezy Boost V2 Black','product_spec_main_name_1'=>'規格','product_spec_detail_name_1'=>'Men’s US8.5','amount'=>1,'real_price'=>456,'total_price'=>200)
                );
                $ori_total = 0;
                foreach ($orders_detail_data as $key => $value) {
                    $ori_total+=$value['total_price'];
                }

                // 訂單資訊
                $orders_data = array(
                    'orders_number' => 'O'.date('Ymd').'00000',
                    'member_account' => 'muki_test',
                    'orders_date' => date('Y-m-d'),
                    'payment_time' => date('Y.m.d H:i'),
                    'payment_method' => 'atm', //or credit
                    'payment_result' => '{}',
                    'delivery_method' => 'home_delivery', //or home_delivery
                    'ori_total' => $ori_total,
                    'discount_coupon' => 0,
                    'freight_total' => 60,
                    'discount_coin' => 0,
                    'orders_total' => 0,
                );
                $orders_data['orders_total'] = $orders_data['ori_total'] - $orders_data['discount_coupon'] + $orders_data['freight_total'] - $orders_data['discount_coin'];
                $orders_data['ori_total_format'] = number_format($orders_data['ori_total']);
                $orders_data['discount_coupon_format'] = number_format($orders_data['discount_coupon']);
                $orders_data['freight_total_format'] = number_format($orders_data['freight_total']);
                $orders_data['discount_coin_format'] = number_format($orders_data['discount_coin']);
                $orders_data['orders_total_format'] = number_format($orders_data['orders_total']);

                //信用卡
                if($orders_data['payment_method'] == 'credit'){
                    $orders_data['payment_result'] = '{"BuySafeNo":"","OrderNo":"'.$orders_data['orders_number'].'","PassCode":"","Note1":"","Note2":"","TotalPrice":"'.$orders_data['orders_total'].'","PayType":"3","ATMNo":"12345678901234","NewDate":"'.date('Y/m/dH:i:s').'","DueDate":"'.date('Y/m/d', strtotime('+1 day', time())).'","TranStatus":"F"}';
                }

                //ATM
                else if($orders_data['payment_method'] == 'atm'){
                    $orders_data['payment_result'] = '{"BuySafeNo":"","OrderNo":"'.$orders_data['orders_number'].'","PassCode":"","Note1":"","Note2":"","TotalPrice":"'.$orders_data['orders_total'].'","PayType":"3","ATMNo":"12345678901234","NewDate":"'.date('Y/m/dH:i:s').'","DueDate":"'.date('Y/m/d', strtotime('+1 day', time())).'","TranStatus":"F"}';
                }

                //超商取貨
                if($orders_data['delivery_method'] == 'UNIMARTC2C' || $orders_data['delivery_method'] == 'FAMIC2C'){
                    $orders_data['store_name'] = '中川門市';
                    $orders_data['logistics_store_address'] = '台中市西屯區台灣大道二段938號940號';
                }

                // 訂單會員資訊
                $orders_member_info = array(
                    'member_name' => '測試會員',
                    'member_email' => 'mukicloud@gmail.com',
                    'member_mobile' => '0423151777',
                    'member_zip_code' => '407',
                    'member_city_name' => '台中市',
                    'member_area_name' => '西屯區',
                    'member_address' => '台灣大道二段910號8樓之5'
                );
                $orders_member_info['recipient_name'] = $orders_member_info['member_name'];
                $orders_member_info['recipient_email'] = $orders_member_info['member_email'];
                $orders_member_info['recipient_mobile'] = $orders_member_info['member_mobile'];
                $orders_member_info['recipient_zip_code'] = $orders_member_info['member_zip_code'];
                $orders_member_info['recipient_city_name'] = $orders_member_info['member_city_name'];
                $orders_member_info['recipient_area_name'] = $orders_member_info['member_area_name'];
                $orders_member_info['recipient_address'] = $orders_member_info['member_address'];
                $send_data = array(
                    'orders_data' => $orders_data,
                    'orders_member_info' => $orders_member_info,
                    'orders_detail_data' => $orders_detail_data,
                );

                $this->email_message->orders_create_notice($send_data);
                break;

            //訂單完成通知信
            case 'orders_finish_notice':
                $send_data = array(
                    'email' => 'mukicloud@gmail.com',
                    'member_name' => '測試會員',
                    'account' => 'muki_test',
                    'orders_number' => 'O'.date('Ymd').'00000',
                    'email_type' => 'member',// or store
                );

                $this->email_message->orders_finish_notice($send_data);
                break;

            //訂單取消通知信
            case 'orders_cancel_notice':
                $send_data = array(
                    'email' => 'mukicloud@gmail.com',
                    'name' => '賣家',// or 買家
                    'create_time' => date('Y.m.d H:i'),
                    'account' => 'muki_test',
                    'orders_number' => 'O'.date('Ymd').'00000',
                    'email_type' => 'member',// or store
                );

                $this->email_message->orders_cancel_notice($send_data);
                break;

            //訂單出貨通知信
            case 'orders_shipping_notice':
                $send_data = array(
                    'email' => 'mukicloud@gmail.com',
                    'member_name' => '測試會員',
                    'create_time' => date('Y.m.d H:i'),
                    'account' => 'muki_test',
                    'orders_number' => 'O'.date('Ymd').'00000',
                );

                $this->email_message->orders_shipping_notice($send_data);
                break;

            default:
                echo "<script>parent.$.fancybox.close();parent.location.href='/{$this->data['uri_first']}/sending_list';</script>";
                break;
        }
    }
}