<?php if (!defined("BASEPATH")) {
    exit("No direct script access allowed");
}

class Cms_industry extends CMS_Controller
{
    public function __construct()
    {
        parent::__construct();

        // 驗證是否有登入
        $this->is_login('cms/login');
    }

//業界一覽(無分類)-----------------------------------------------------------------------------------------------------------
    public function industry_list($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_industry';
        $_SESSION['left_list_sub_class'] = 'industry_list';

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/industry_list_add/";

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/industry_list_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "industry_list";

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
        $sql = "SELECT *
                FROM industry_list
                WHERE `status` > -2 ";
        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= " AND (title LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= " AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= " ORDER BY industry_list.sort_id ";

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
        $list_ids = '';
        foreach ($this->data['table_list'] as $key => $value) {

            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/industry_list_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/industry_list_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

            $list_ids .= ($list_ids == "" ? "" : ",").$value['id'];
        }

        $this->data['table_list'] = $list;

        $this->load->view('/cms/industry/industry_list.html',$this->data);
    }

    public function industry_list_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_industry';
        $_SESSION['left_list_sub_class'] = 'industry_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                               //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/industry_list_add_check';                   //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','industry_list', ' `status` > -2 ');

        $this->load->view('/cms/industry/industry_list_add.html',$this->data);
    }

    public function industry_list_add_check()
    {
        $table_name = 'industry_list';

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
        $sort_id = $this->sort->sort_add_command('industry_list',' `status` > -2 ',$sort_radio,$sort_value);



        $files_elem_name = 'pic';                                       //上傳元素名稱
        $files_tmp_name = $_FILES["pic"]["tmp_name"];                   //上傳檔案暫存檔名

        //有上傳檔案
        if (!empty($files_tmp_name)) {

            // 定義存檔路徑
             $save_path=".{$this->data['_upload_path']}/industry_list";
            // $save_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['industry_list']}";

            // 判斷資料夾是否存在，不存在就建立
            $this->load->helper('file');
            muki_produced_dir($save_path);

            if (isset($post_data['file_name']) && !empty($post_data['file_name'])) {
                $file_name = $post_data['file_name'] . date("YmdHis" . rand(1, 999));
            } else {
                $file_name = 'industry_list' . date("YmdHis" . rand(1, 999));
            }

            $upload_config = array(
                'upload_path' => $save_path,
                'file_name' => 'industry_list' . date("YmdHis" . rand(1, 999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );

            $result_data = muki_files_upload($files_elem_name, $files_tmp_name, $upload_config);
            if ($result_data != '') {
                $post_data['pic'] = $result_data['file_name'];
            }
        }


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

    public function industry_list_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_industry';
        $_SESSION['left_list_sub_class'] = 'industry_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}分類";                                                                   //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/industry_list_edit_check';                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM industry_list WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        $this->data['pic_src']="{$this->data['_upload_path']}/industry_list";



        $this->load->view('/cms/industry/industry_list_edit.html',$this->data);
    }

    public function industry_list_edit_check()
    {
        $table_name = 'industry_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];



        $files_elem_name = 'pic';                                       //上傳元素名稱
        $files_tmp_name = $_FILES["pic"]["tmp_name"];                   //上傳檔案暫存檔名

        //有上傳檔案
        if (!empty($files_tmp_name)) {



            // 定義存檔路徑
             $save_path=".{$this->data['_upload_path']}/industry_list";
            // $save_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['industry_list']}";



            // 判斷資料夾是否存在，不存在就建立
            $this->load->helper('file');
            muki_produced_dir($save_path);


            if (isset($post_data['file_name']) && !empty($post_data['file_name'])) {

                $file_name = $post_data['file_name'];
            } else {
                $file_name = 'industry_list' . date("YmdHis" . rand(1, 999));
            }

            $upload_config = array(
                'upload_path' => $save_path,
                'file_name' => $file_name,
                'allowed_types' => '*',
                'max_size' => '102400000',
            );

            $result_data = muki_files_upload($files_elem_name, $files_tmp_name, $upload_config);
        }

        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
            // 'sort_id' => $sort_id,
            // 'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','old_sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        if ($result_data != '') {
            $input_data['pic'] = $result_data['file_name'];
        }

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_CATEGORY_EDIT","修改{$menu_data['short_topic']}分類 ID: ({$id})"));

        //整理順序
        // $this->sort->resort_command($table_name, ' `status` >-2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function industry_list_del($id)
    {
        $table_name = 'industry_list';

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
        $sql         = "SELECT id FROM {$table_name} WHERE id IN ? ";
        $filter_data = array($id);
        $res         = $this->common->get_data($sql, $filter_data);

        foreach ($res['result_data'] as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond'       => array('id' => $value['id']),
            );

            // 資料刪除
            $this->common->command('delete', $table_name, $data);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function industry_list_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->industry_list_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }












    // 業界一覽內容區塊
    public function industry_block($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_industry';
        $_SESSION['left_list_sub_class'] = 'industry_block';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($this->data['uri_second']);

        // 輸入資料做XSS處理
        $not_xss_clean_data = array(); //'content1','content2','content3','content4','content5','content6'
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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/industry_block_add/";

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/industry_block_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "industry_block";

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

        //取得所有技術支援列表資料
        $this->load->model('website_model');



        $search = array();
        $industry_list = $this->website_model->get_industry_block_data($search);
        $this->data['industry_list'] = $industry_list;



        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword' => '','status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);
        $this->data["id"]= isset($post_data['id']) ? $post_data['id']: "";

        // 定義資料庫搜尋
        $sql = "SELECT ib.*, industry_list.title as list_name FROM industry_block as ib 
                LEFT JOIN industry_list as industry_list ON industry_list.id = ib.id
                WHERE ib.status > -2 ";

        $filter_data= [];

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= " AND (title LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= " AND ib.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }
        // 定義狀態搜尋
        if($this->data["id"] != "") {
            $sql.= " AND ib.id = ? ";
            $filter_data[] = $this->data["id"];
        }        

        $sql.= " ORDER BY ib.sort_id ";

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
        foreach ($this->data['table_list'] as $key => $value) {

            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/industry_block_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/industry_block_del/{$value['id']}";

            //定義每筆資料的文字標籤
            $value['industry_category'] = isset($this->data['_phrase']['industry_category'][$value['industry_category']])? $this->data['_phrase']['industry_category'][$value['industry_category']]:'';
            $value['block_type'] = isset($this->data['_phrase']['industry_block_type'][$value['block_type']])? $this->data['_phrase']['industry_block_type'][$value['block_type']]:'';


            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

        }

        $this->data['table_list'] = $list;

        $this->load->view('/cms/industry/industry_block.html',$this->data);
    }

    public function industry_block_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_industry';
        $_SESSION['left_list_sub_class'] = 'industry_block';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                               //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/industry_block_add_check';                   //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['industry_pic'];

        // 預設所有欄位
        $init_columns= $this->cms_common->initialize_table_columns('industry_block');
        $this->data['form_list'] = $init_columns;
        // 應用列表
        $this->data['form_list']['app_list'] = [];

        // 優勢項目標籤
        for($i=1;$i<=6;$i++){
            $this->data['form_list']['tech_tab'.$i]['series'] = '';
            $this->data['form_list']['tech_tab'.$i]['name'] = '';
            $this->data['form_list']['tech_tab'.$i]['des'] = '';
        }


        $this->data['industry_category_label'] = $this->data['_phrase']['industry_category'];
        $this->data['industry_block_type_label'] = $this->data['_phrase']['industry_block_type'];
        $this->data['industry_block_tab_label'] = $this->data['_phrase']['industry_block_tab'];

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','industry_block', ' `status` > -2 ');

        $this->load->view('/cms/industry/industry_block_info.html',$this->data);
    }

    public function industry_block_add_check()
    {
        $table_name = 'industry_block';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content1','content2','content3','content4','content5','content6');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add_command('industry_block',' `status` > -2 ',$sort_radio,$sort_value);




        // 定義存檔路徑
        $save_path=".{$this->data['_upload_path']}/industry_list";

        // 處理pic上傳
        for($pic_id=1; $pic_id<=6; $pic_id++)
        {

            // 設定目前的圖片
            $current_pic = "pic{$pic_id}";


            // 記錄上傳資料
            $files_elem_name = "pic{$pic_id}";                          // 上傳元素名稱
            $files_tmp_name = isset($_FILES[$current_pic]["tmp_name"])? $_FILES[$current_pic]["tmp_name"]: '';      // 上傳檔案暫存檔名   

            if (!empty($files_tmp_name))
            {
                /** 定義上傳設定
                 * upload_path: 上傳路徑
                 * file_name: 定義檔案名稱
                 * allowed_types: 允許上傳檔類型
                 * max_size: 檔案大小限制
                 *
                **/
                $upload_config = array(
                    'upload_path' => ".{$this->data['_upload_path']}/industry_list",
                    'file_name' => 'industry_list'.date("YmdHis".rand(1,999999)),
                    'allowed_types' => 'jpg|jpeg|png|webp',
                    'max_size' => '102400000'
                );

                // 判斷資料夾是否存在，不存在就建立
                $this->load->helper('file');
                muki_produced_dir($save_path);

                // 處理檔案上傳
                $result_data =  muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);  

                if ($result_data != '') {
                    $post_data[$current_pic]= $result_data['file_name'];                
                }
            }

            $remove_flag = "remove_pic{$pic_id}";
            if(isset($post_data[$remove_flag]) AND $post_data[$remove_flag]==1){
                //刪除帶有刪除標記的圖片
                if($pic_dir[$current_pic]!=''){
                    $file_path= "./".$pic_dir[$current_pic];
                    unlink($file_path);                    
                }
                $post_data[$current_pic]= "";                
            }            
            unset($post_data[$remove_flag]);
        }

        
        // 將群組欄位轉換為JSON格式
        if($post_data['block_type']=='app_list'){
            $post_data['content1'] = json_encode($post_data['content1_arr'],TRUE);
        }
        if($post_data['block_type']=='tech_tab'){
            // 優勢項目標籤
            for($i=1;$i<=6;$i++){
                $post_data['content'.$i] = json_encode($post_data['content_tab'.$i.'_arr'],TRUE);
            }
        }



        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );

        $unset_data = array('id','sort','sort_value');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

        $input_data_main= $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);

        // 新增資料
        $data = array(
            'filed_data' => $input_data_main,
            'cond' => array()
        );

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));

        //整理順序
        $this->sort->resort_command($table_name, ' `status` > -2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function industry_block_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_industry';
        $_SESSION['left_list_sub_class'] = 'industry_block';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}分類";                                                                   //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/industry_block_edit_check';                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        //取得所有技術支援列表資料
        $this->load->model('website_model');

        $search = array('id'=> $id);
        $res = $this->website_model->get_industry_block_data($search);
        $industry_list = $res[0];

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['industry_pic'];
        // 定義圖片路徑
        $pic_pc_src =  "{$this->data['_upload_path']}/industry_list/";

        for($index=1; $index<=6; $index++){
            $industry_list['pic'.$index] = $industry_list['pic'.$index]!='' ? $pic_pc_src.$industry_list['pic'.$index]: '';
        }


        // 給予預設
        $industry_list['app_list'] = [];
        // 優勢項目標籤
        for($i=1;$i<=6;$i++){
            $industry_list['tech_tab'.$i]['series'] = '';
            $industry_list['tech_tab'.$i]['name'] = '';
            $industry_list['tech_tab'.$i]['des'] = '';
        }


        if($industry_list['block_type']=='app_list'){
            $industry_list['app_list'] = empty($industry_list['content1']) ? []: json_decode($industry_list['content1'],TRUE);
        } elseif($industry_list['block_type']=='tech_tab'){
            // 優勢項目標籤
            for($i=1;$i<=6;$i++){
                $industry_list['tech_tab'.$i] = json_decode($industry_list['content'.$i],TRUE);
            }
        
        } 

        $this->data['industry_category_label'] = $this->data['_phrase']['industry_category'];
        $this->data['industry_block_type_label'] = $this->data['_phrase']['industry_block_type'];
        $this->data['industry_block_tab_label'] = $this->data['_phrase']['industry_block_tab'];
        $this->data['industry_block_tab_subtitle'] = $this->data['_phrase']['industry_block_tab_subtitle'];


        
        $this->data['form_list'] = $industry_list;

        // muki_printr($industry_list);exit;
        $this->load->view('/cms/industry/industry_block_info.html',$this->data);
    }

    public function industry_block_edit_check()
    {
        $table_name = 'industry_block';

        // 輸入資料做XSS處理
        $not_xss_post = array('content1','content2','content3','content4','content5','content6');
        $ori_post = $this->input->post();

        $not_xss_clean_data =[];
        foreach($not_xss_post as $val){
            if(isset($ori_post[$val])){
                $not_xss_clean_data[] = $val;
            }
        }

        // muki_printr($not_xss_clean_data);exit;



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

        

        // 處理pic上傳
        for($pic_id=1; $pic_id<=6; $pic_id++)
        {
            // 設定目前的圖片
            $current_pic = "pic{$pic_id}";

            // 定義舊上傳資料
            $filter_data = array($post_data['id']);
            $old_file = $this->common->get_data_f1($current_pic, $table_name,'id = ? ',$filter_data);
            $ori_file_path = ".{$this->data['_upload_path']}/industry_list/{$old_file}";


            // 記錄上傳資料
            $files_elem_name = "pic{$pic_id}";                          // 上傳元素名稱
            $files_tmp_name = isset($_FILES[$current_pic]["tmp_name"])? $_FILES[$current_pic]["tmp_name"]: '';      // 上傳檔案暫存檔名   

            if (!empty($files_tmp_name))
            {
                /** 定義上傳設定
                 * upload_path: 上傳路徑
                 * file_name: 定義檔案名稱
                 * allowed_types: 允許上傳檔類型
                 * max_size: 檔案大小限制
                 *
                **/
                $upload_config = array(
                    'upload_path' => ".{$this->data['_upload_path']}/industry_list",
                    'file_name' => 'industry_list'.date("YmdHis".rand(1,999999)),
                    'allowed_types' => '*', //jpg|jpeg|png|webp
                    'max_size' => '102400000'
                );


                // 定義存檔路徑
                $save_path=".{$this->data['_upload_path']}/industry_list";

                // 判斷資料夾是否存在，不存在就建立
                $this->load->helper('file');
                muki_produced_dir($save_path);

                // 處理檔案上傳
                $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$ori_file_path,1);


                if ($result_data != '') {
                    $post_data[$current_pic]= $result_data['file_name'];                
                }
            }

            $remove_flag = "remove_pic{$pic_id}";
            if(isset($post_data[$remove_flag]) AND $post_data[$remove_flag]==1){
                //刪除帶有刪除標記的圖片
                if($pic_dir[$current_pic]!=''){
                    $file_path= "./".$pic_dir[$current_pic];
                    unlink($file_path);                    
                }
                $post_data[$current_pic]= "";                
            }            
            unset($post_data[$remove_flag]);
        }


        if($post_data['block_type']=='app_list'){
            $post_data['content1'] = json_encode($post_data['content1_arr'],TRUE);
        }
        if($post_data['block_type']=='tech_tab'){
            // 優勢項目標籤
            for($i=1;$i<=6;$i++){
                $post_data['content'.$i] = json_encode($post_data['content_tab'.$i.'_arr'],TRUE);
            }
        }

        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);
        $input_data_main= $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);

        // 修改資料
        $data = array(
            'filed_data' => $input_data_main,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function industry_block_del($id)
    {
        $table_name = 'industry_block';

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
        $sql         = "SELECT id FROM {$table_name} WHERE id IN ? ";
        $filter_data = array($id);
        $res         = $this->common->get_data($sql, $filter_data);

        foreach ($res['result_data'] as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond'       => array('id' => $value['id']),
            );

            // 資料刪除
            $this->common->command('delete', $table_name, $data);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function industry_block_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->industry_block_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

}
