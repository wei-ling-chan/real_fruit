<?php if (!defined("BASEPATH")) {
    exit("No direct script access allowed");
}

class Cms_company extends CMS_Controller
{
    public function __construct()
    {
        parent::__construct();

        // 驗證是否有登入
        $this->is_login('cms/login');
    }

//公司介紹-----------------------------------------------------------------------------------------------------------
    public function company_list($page=1, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_company';
        $_SESSION['left_list_sub_class'] = 'company_list';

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




        // 專案公司介紹為固定樣式, 隱藏新增按鈕
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/company_list_add/";

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/company_list_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "company_list";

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
        $sql = "SELECT company_list_trans.*, company_list.*
                FROM company_list
                LEFT JOIN company_list_trans ON company_list.id= company_list_trans.company_id AND language_code= ? 
                WHERE `status` > -2 ";
        $filter_data = array($lang_code);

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

        $sql.= " ORDER BY company_list.sort_id ";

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
            $value['edit_url'] = "/{$this->data['uri_first']}/company_list_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/company_list_del/{$value['id']}";

            if($value['type']=='pic_list'){
                $value['pic_url'] = "/{$this->data['uri_first']}/company_pic_list/{$value['id']}";
            }

            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

            $list_ids .= ($list_ids == "" ? "" : ",").$value['id'];
        }

        $this->data['table_list'] = $list;

        $this->load->view('/cms/company/company_list.html',$this->data);
    }

    public function company_list_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_company';
        $_SESSION['left_list_sub_class'] = 'company_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                               //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/company_list_add_check';                   //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        //取得既有群組代碼
        $sql = 'SELECT DISTINCT group_code FROM company_list where status>-2';
        $res = $this->common->get_data($sql);
        $exist_group_code = array_column($res['result_data'], 'group_code');

        $this->data['exist_group_code'] = $exist_group_code;

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','company_list', ' `status` > -2 ');
        $this->data['insert_id'] = $this->common->get_data_f1('max(id) + 1','company_list');

        $this->load->view('/cms/company/company_list_add.html',$this->data);
    }

    public function company_list_add_check()
    {
        $table_name = 'company_list';
        $trans_table = 'company_list_trans';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

    // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];




        if($_FILES["pic"]["tmp_name"]!=''){
            // 記錄上傳資料
            $files_elem_name = 'pic';                           // 上傳元素名稱
            $files_tmp_name = $_FILES["pic"]["tmp_name"];       // 上傳檔案暫存檔名

            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                'file_name' => 'company_list_' . date("YmdHis" . rand(1, 999999)),
                'allowed_types' => 'jpg|jpeg|png',
                'max_size' => '102400000'
            );

            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config); 

            // 上傳成功則更新SQL pic欄位
            if($result_data != '') {
                $post_data['pic'] = $result_data['file_name'];
            }
        }


        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add_command('company_list',' `status` > -2 ',$sort_radio,$sort_value);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );

        $unset_data = array('id','sort','sort_value');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

        $input_data_main= $this->cms_common->unset_unused_postcolumn($table_name ,$input_data_all);

        // 新增資料
        $data = array(
            'filed_data' => $input_data_main,
            'cond' => array()
        );

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));

        $company_id = $res['value'];
        $input_data_all['company_id']= $company_id;

        $input_data_trans= $this->cms_common->unset_unused_postcolumn($trans_table, $input_data_all);

        //取現有多語系
        $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();   

        foreach($language_code as $code){

            $input_data_trans['language_code']= $code;
            
            // 新增資料
            $data = array(
                'filed_data' => $input_data_trans,
                'cond' => array()
            );

            $this->common->command('insert',$trans_table,$data);

        }

        //整理順序
        $this->sort->resort_command($table_name, ' `status` > -2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function company_list_edit($id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_company';
        $_SESSION['left_list_sub_class'] = 'company_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}";                                                                   //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/company_list_edit_check';                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT company_list_trans.*, company_list.* FROM company_list 
                LEFT JOIN company_list_trans ON company_list.id = company_list_trans.company_id AND language_code= ?
                WHERE company_list.id = ? ";
        $filter_data = array($lang_code, $id);
        $result_data = $this->common->select_edit($sql,$filter_data);

        $result_data['pic_src'] = $result_data['pic']!='' ? "/assets/uploads/ori/".$result_data['pic']: '';

        $this->data['form_list'] = $result_data;
        $this->data['form_list']['lang_code'] = $lang_code;

        //取得既有群組代碼
        $sql = 'SELECT DISTINCT group_code FROM company_list where status>-2';
        $res = $this->common->get_data($sql);
        $exist_group_code = array_column($res['result_data'], 'group_code');

        $this->data['exist_group_code'] = $exist_group_code;

        $this->load->view('/cms/company/company_list_edit.html',$this->data);
    }

    public function company_list_edit_check()
    {
        $table_name = 'company_list';
        $trans_table= "company_list_trans";

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
        $id = $post_data['id'];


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


        // 定義舊上傳資料
        $old_file = $this->common->get_data_f1('pic',$trans_table,"company_id = '{$id}'");
        $old_upload = ($old_file != '') ? "./assets/uploads/ori/".$old_file : '';  

        if($_FILES["pic"]["tmp_name"]!=''){
            // 記錄上傳資料
            $files_elem_name = 'pic';                           // 上傳元素名稱
            $files_tmp_name = $_FILES["pic"]["tmp_name"];       // 上傳檔案暫存檔名

            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                'file_name' => 'company_list_' . date("YmdHis" . rand(1, 999999)),
                'allowed_types' => 'jpg|jpeg|png',
                'max_size' => '102400000'
            );

            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$old_upload,'1'); 

            // 上傳成功則更新SQL pic欄位
            if($result_data != '') {
                $post_data['pic'] = $result_data['file_name'];
            }
        }

        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account'],
            'content'=>$this->input->post('content',FALSE),
        );
        $unset_data = array('id','sort','old_sort','sort_value');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

        $input_data_main= $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);

        // 修改資料
        $data = array(
            'filed_data' => $input_data_main,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_CATEGORY_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        $input_data_trans= $this->cms_common->unset_unused_postcolumn($trans_table, $input_data_all);

        // 修改資料
        $data = array(
            'filed_data' => $input_data_trans,
            'cond' => array('company_id' => $id, 'language_code' => $post_data['lang_code'])
        );

        $res= $this->common->command('update',$trans_table,$data);

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function company_list_del($id)
    {
        $table_name = 'company_list';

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
    public function company_list_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->company_list_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }
    //================== 圖片列表 ==============================
    public function company_pic_list($id, $lang_code='', $page=1){
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;
        $this->data['language_code'] = $lang_code;

		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_company';
		$_SESSION['left_list_sub_class'] = 'company_list';

        // 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_topic = '關於我們圖片列表';

        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($this->data['uri_second']);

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
        $this->data['lang_root_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$id}";

		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$id}/{$lang_code}";
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/company_pic_list_add/{$id}/{$lang_code}";

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/company_pic_list_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = 'company_picture';
        $this->data['table_list'] = array();

        /**
		 * 定義狀態參數
		 *
		 * status_label : 定義處理狀態名稱
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

		// 定義資料庫搜尋
        $sql = "SELECT company_picture.*
                FROM company_list as company
                    LEFT JOIN company_picture AS company_picture ON company.id = company_picture.foreign_id
                WHERE company.id = ? AND company.status >= 0 AND company_picture.status >= 0 ";
		$filter_data = array($id);

        if($this->data["status_sel"] != "") {
			$sql.= "AND company_picture.status = ? ";
            $filter_data[] = $this->data["status_sel"];
		}


        // 顯示資料
        if($lang_code!=''){
            $sql .= " AND company_picture.language_code = ? ";
            $filter_data[] = $lang_code;
        }

		$sql.= "ORDER BY company_picture.sort_id ";

		// 定義分頁需要的變數
		$page_variable = array(
			'page' => $page,								//當前頁數
			'base_url' => $this->data['own_pages_url'],		//分頁URL
			'per_page' => 30,								//每頁顯示筆數
			'uri_segment' => 5,								//URI哪一段為頁數
			'num_links' => 3,								//頁碼前後連結頁數
		);

		// 取得資料
		$return_data = $this->common->select_pages($sql,$filter_data,$page_variable);
		foreach ($return_data['table_list'] as $key => $value){
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

			$return_data['table_list'][$key] = $value;
		}

		$this->data['table_list'] = $return_data['table_list'];
		$this->data['total_rows'] = $return_data['total_rows'];
		$this->data['total_page'] = $return_data['total_page'];

		// 定義每筆資料的操作連結
		foreach ($this->data['table_list'] as $key => $value) {
			$this->data['table_list'][$key]['edit_url'] =  "/{$this->data['uri_first']}/company_pic_list_edit/{$value['foreign_id']}/{$value['id']}";
			$this->data['table_list'][$key]['del_url'] =  "/{$this->data['uri_first']}/company_pic_list_del/{$value['id']}";
		}

		$this->load->view('/cms/company/company_pic_list.html',$this->data);
    }
	public function company_pic_list_add($foreign_id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

		$this->data['foreign_id'] = $foreign_id;
		$this->data['lang_code'] = $lang_code;

		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_company';
        $_SESSION['left_list_sub_class'] = 'company_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_topic = $this->common->get_data_f1('title','company_list_trans',"company_id= ? AND language_code = ?", [$foreign_id,$this->data['_default_lang']]);

        /**
		 * 定義頁面參數
		 *
		 * own_pages_title : 定義自身頁面標題
		 * check_pages_url : 定義處理頁面連結
		**/
        $this->data['own_pages_title'] = "新增 {$menu_topic} 圖片列表";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/company_pic_list_add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(max(sort_id),0) + 1','company_picture', "foreign_id = {$foreign_id} AND status >= 0");

        // 預設資料
        $this->data['form_list'] = [
            'foreign_id' => $foreign_id, 
            'language_code' => $lang_code, 
            'pic_pc' => '', // 電腦圖片
            'pic_mobile' => '', // 手機圖片
            'title' => '', // 標題
            'sub_title' => '', // 副標題
            'sub_title2' => '', // 副標題2
            'content' => '', // 內容
            'url_link' => '', // 網址
            'sort_id' => $this->data['max_sort'], // 順序，預設為0
            'is_open_another' => 0, // 是否另開視窗，0:否，1:是
            'status' => 1, // 狀態，0:關閉，1:開啟，預設為開啟
            'create_time' => date('Y-m-d H:i:s'), // 預設為當前時間
            'modify_time' => date('Y-m-d H:i:s'), // 預設為當前時間
        ];

        $this->data['pic_size_pc'] = $this->data['_phrase']['pic_size_list']['default_fhd_pic'];
        $this->data['pic_size_mobile'] = $this->data['_phrase']['pic_size_list']['default_md_pic'];

        $this->load->view('/cms/company/company_pic_list_info.html',$this->data);
	}

	public function company_pic_list_add_check()
    {
    	// 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		$table_name = 'company_picture';
        $foreign_id = $post_data['foreign_id'];

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 資料排序
        $sort_radio = $post_data['sort'];               //排序類型
        $sort_value = $post_data['sort_value'];         //排序值
        $sort_id = $this->sort->sort_add_command($table_name,"foreign_id = {$foreign_id} AND status >= 0",$sort_radio,$sort_value);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        $input_data= $this->cms_common->unset_unused_postcolumn($table_name ,$input_data);

        // 如果是主語系就順帶新增其他語系作為預設
        if($post_data['language_code']== $this->data['_default_lang']){

            //取現有多語系
            $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();   

            foreach($language_code as $code){

                $input_data['language_code']= $code;
                
                // 新增資料
                $data = array(
                    'filed_data' => $input_data,
                    'cond' => array()
                );

                $res= $this->common->command('insert',$table_name,$data,'cms_insert_after',array('COMPAMY_PICLIST_ADD','新增關於我們圖片列表'));

            }

        } else{
            // 新增資料
            $data = array(
                'filed_data' => $input_data,
                'cond' => array()
            );

            $res= $this->common->command('insert',$table_name,$data,'cms_insert_after',array('COMPAMY_PICLIST_ADD','新增關於我們圖片列表'));
        }


        redirect($_SESSION['go_back_page']['url']);
    }

    public function company_pic_list_edit($foreign_id,$picture_id){
    	// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_company';
        $_SESSION['left_list_sub_class'] = 'company_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_topic = $this->common->get_data_f1('title','company_list_trans',"company_id= ? AND language_code = ?", [$foreign_id,$this->data['_default_lang']]);

        /**
		 * 定義頁面參數
		 *
		 * own_pages_title : 定義自身頁面標題
		 * check_pages_url : 定義處理頁面連結
		**/
        $this->data['own_pages_title'] = "修改{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/company_pic_list_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM company_picture WHERE id = ? ";
        $filter_data = array($picture_id);
        $result_data = $this->common->select_edit($sql,$filter_data);

        $this->data['form_list'] = $result_data;
        $this->data['pic_size_pc'] = $this->data['_phrase']['pic_size_list']['default_fhd_pic'];
        $this->data['pic_size_mobile'] = $this->data['_phrase']['pic_size_list']['default_md_pic'];

        $this->load->view('/cms/company/company_pic_list_info.html',$this->data);
    }

    public function company_pic_list_edit_check()
    {
    	$table_name = 'company_picture';

    	// 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        $foreign_id = $post_data['foreign_id'];
        $id = $post_data['id'];

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit_command($table_name,"foreign_id = {$foreign_id} AND status > -2",$sort_radio,$old_sort,$new_sort);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','old_sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);
        $input_data= $this->cms_common->unset_unused_postcolumn($table_name ,$input_data);

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array('COMPANY_PICLIST_EDIT','修改關於我們圖片 ID: ('.$id.')'));

        redirect($_SESSION['go_back_page']['url']);
    }

    public function company_pic_list_del($picture_id)
    {
        // 定義資料表名稱
        $table_name = 'company_picture';

        // 不是陣列就轉為陣列
        if(!is_array($picture_id)) {
            $picture_id = array($picture_id);
        }

        // 取得banner圖
        $sql = "SELECT company.id AS foreign_id,company_picture.id AS picture_id,
                       company.code, company_picture.pic_pc, company_picture.pic_mobile
                FROM company_list AS company
                    LEFT JOIN company_picture AS company_picture ON company.id = company_picture.foreign_id
                WHERE company.status >= 0 AND company_picture.status >= 0 AND
                      company_picture.id in ? ";
        $filter_data = array($picture_id);
        $res = $this->common->get_data($sql,$filter_data);

        // 沒找到資料就回上一頁，反之刪除資料
        if($res['num_rows'] == 0) {
            redirect($_SESSION['go_back_page']['url']);
        } else {
            foreach ($res['result_data'] as $key => $value) {

                // 不存在選單名稱就取得選單名稱
                if(!isset($menu_topic)) {
                    $menu_topic = $this->common->get_data_f1('title','company_list_trans',"company_id= ? AND language_code = ?", [$value['foreign_id'],$this->data['_default_lang']]);
                }

                $data = array(
                    'filed_data' => array(),
                    'cond' => array('id' => $value['picture_id'])
                );

                // 資料刪除
                $send_value = array('home_home_BANNER_DEL',"刪除{$menu_topic} ID: ({$value['picture_id']})",'resort_cond',array($table_name,'foreign_id',$value['foreign_id']));
                $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
            }

            redirect($_SESSION['go_back_page']['url']);
        }
    }

    // 多選刪除處理
    public function company_pic_list_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->company_pic_list_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }




    //================== 歷史沿革 ==============================

    public function company_history($lang_code=''){
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_company';
        $_SESSION['left_list_sub_class'] = 'company_list';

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/company_history_add/{$lang_code}";

        // $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/company_list_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "company_list_history";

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
                FROM company_list_history WHERE language_code= ?";
        $filter_data = array($lang_code);


        $sql.= " ORDER BY sort_id ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => 1,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 999,                               //每頁顯示筆數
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
            $value['edit_url'] = "/{$this->data['uri_first']}/company_history_edit/{$value['id']}/{$lang_code}";
            $value['del_url'] = "/{$this->data['uri_first']}/company_history_del/{$value['id']}/{$lang_code}";

            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

            $list_ids .= ($list_ids == "" ? "" : ",").$value['id'];
        }

        $this->data['table_list'] = $list;


         $this->load->view('/cms/company/company_history_list.html',$this->data);
    }

    public function company_history_add($lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_company';
        $_SESSION['left_list_sub_class'] = 'company_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                               //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/company_history_add_check';                   //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','company_list_history', ' `status` > -2 ');

        $this->data['form_list']['lang_code']= $lang_code;

        $this->load->view('/cms/company/company_history_add.html',$this->data);
    }

    public function company_history_add_check()
    {
        $table_name = 'company_list_history';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];


        // pic1-2上傳
        for($i=1; $i<=2; $i++){
            if($_FILES["pic".$i]["tmp_name"]!=''){
                // 記錄上傳資料
                $files_elem_name = 'pic'.$i;                           // 上傳元素名稱
                $files_tmp_name = $_FILES["pic".$i]["tmp_name"];       // 上傳檔案暫存檔名
    
                $upload_config = array(
                    'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                    'file_name' => 'company_history_list_' . date("YmdHis" . rand(1, 999999)),
                    'allowed_types' => 'jpg|jpeg|png',
                    'max_size' => '102400000'
                );
    
                $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config); 
    
                // 上傳成功則更新SQL pic欄位
                if($result_data != '') {
                    $post_data['pic'.$i] = $result_data['file_name'];
                }
            }
        }



        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add_command('company_list_history',' `status` > -2 ',$sort_radio,$sort_value);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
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

    public function company_history_edit($id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_company';
        $_SESSION['left_list_sub_class'] = 'company_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}";                                                                   //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/company_history_edit_check';                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM company_list_history WHERE id = ? AND language_code = ?";
        $filter_data = array($id, $lang_code);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;
        $this->data['form_list']['lang_code'] = $lang_code;

        $this->data['pic_src']="{$this->data['_upload_path']}/company_list";

        $this->load->view('/cms/company/company_history_edit.html',$this->data);
    }

    public function company_history_edit_check()
    {
        $table_name = 'company_list_history';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];


        // 處理pic上傳
        for($pic_id=1; $pic_id<=2; $pic_id++)
        {

            // 設定目前的圖片
            $current_pic = "pic{$pic_id}";
            $pic_dir[$current_pic] = isset($pic[$current_pic]) ? "assets/uploads/ori/{$pic[$current_pic]}" : '';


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
                    'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                    'file_name' => 'company_history_list_'.date("YmdHis".rand(1,999999)),
                    'allowed_types' => 'jpg|jpeg|png',
                    'max_size' => '102400000'
                );

                // 處理檔案上傳
                $result_data =  muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$pic_dir[$current_pic],'1');  

                // 上傳成功則更新SQL pic欄位
                if($result_data!= '') {
                    $post_data[$current_pic] = $result_data['file_name'];            
                }
            }

            $remove_flag = "remove_pic{$pic_id}";
            if(isset($post_data[$remove_flag]) AND $post_data[$remove_flag]==1){
                //刪除帶有刪除標記的圖片
                if($pic_dir[$current_pic]!=''){
                    $file_path= "./".$pic_dir[$current_pic];
                    unlink($file_path);                    
                }
                $post_data['pic'.$pic_id] = "";            
            }     
        }

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值

        $sort_id = $this->sort->sort_add_command('company_list_history', ' `status` > -2 ', $sort_radio, $sort_value);


        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            // 'modify_time' => date('Y-m-d H:i:s'),
            // 'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','old_sort','sort_value','remove_pic1','remove_pic2');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id, 'language_code' => $post_data['language_code'])
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_CATEGORY_EDIT","修改{$menu_data['short_topic']}分類 ID: ({$id})"));

        //整理順序
        // $this->sort->resort_command($table_name, ' `status` >-2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function company_history_del($id)
    {
        $table_name = 'company_list_history';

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
    //================== 分佈據點 ==============================

    public function company_location($lang_code=''){
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        $res = $this->common->get_data('SELECT * FROM web_language WHERE code = ? ', $lang_code,'SINGEL');
        $this->data['current_lang'] = $res['result_data'];

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_company';
        $_SESSION['left_list_sub_class'] = 'company_location';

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/company_location_add/{$lang_code}";

        // $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/company_list_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "company_list_location";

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
        $search_data = array('keyword' => '','category_id' => '','status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 取得據點區域
        $sql = "SELECT id,district FROM location_category where status>0 order by sort_id";
        $res = $this->common->get_data($sql);
        $this->data['form_list']['location_category'] = $res['result_data'];

        // 定義資料庫搜尋
        $sql = "SELECT *
                FROM company_list_location WHERE language_code = '{$lang_code}' ";
        $filter_data = array();

        // 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND (company_list_location.title LIKE ? ) ";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}
		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= "AND company_list_location.status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}
		// 定義區域搜尋
		if($this->data["category_id"] != "") {
			$sql.= "AND company_list_location.category_id = ? ";
			$filter_data[] = $this->data["category_id"];
		}

        $sql.= " ORDER BY sort_id ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => 1,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 999,                               //每頁顯示筆數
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
            $value['edit_url'] = "/{$this->data['uri_first']}/company_location_edit/{$value['id']}/{$lang_code}";
            $value['del_url'] = "/{$this->data['uri_first']}/company_location_del/{$value['id']}/{$lang_code}";

            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

            $list_ids .= ($list_ids == "" ? "" : ",").$value['id'];
        }

        $this->data['table_list'] = $list;
// muki_printr($this->data['table_list']);exit;

         $this->load->view('/cms/company/company_location_list.html',$this->data);
    }


    public function company_location_add($lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_company';
        $_SESSION['left_list_sub_class'] = 'company_location';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                               //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/company_location_add_check';                   //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','company_list_location', ' `status` > -2 ');

        // 取得據點區域
        $sql = "SELECT id,district FROM location_category where status>0 order by sort_id";
        $res = $this->common->get_data($sql);
        $this->data['form_list']['location_category'] = $res['result_data'];

        $this->data['pic_size'] = $this->data['_pic_size_list']["default_md_pic"];
        $this->data['form_list']['language_code'] = $lang_code;

        $this->load->view('/cms/company/company_location_add.html',$this->data);
    }

    public function company_location_add_check()
    {
        $table_name = 'company_list_location';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // muki_printr($post_data);exit;

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add_command('company_list_location',' `status` > -2 ',$sort_radio,$sort_value);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'path_name' => $this->common->get_data_f1('ifnull(max(id),0) + 1',$table_name),
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
        );

        $unset_data = array('id','sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        $upload_files['pic'] = [
            'files_elem_name' => 'pic',
            'files_tmp_name' => $_FILES["pic"]["tmp_name"],
            'pic_size' => $this->data['_pic_size_list']["default_md_pic"],
            'upload_folder' => 'location',
            'ori_file_path' =>''
        ]; 
        $upload_files['pic_map'] = [
            'files_elem_name' => 'pic_map',
            'files_tmp_name' => $_FILES["pic_map"]["tmp_name"],
            'pic_size' => $this->data['_pic_size_list']["default_md_pic"],
            'upload_folder' => 'location',
            'ori_file_path' =>''
        ]; 
        // 圖檔上傳
        $res= $this->_upload_file_process($upload_files);
        if(!empty($res)){
            $input_data = array_merge($input_data, $res);
        }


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

    public function company_location_edit($id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_company';
        $_SESSION['left_list_sub_class'] = 'company_location';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}分類";                                                                   //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/company_location_edit_check';                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM company_list_location WHERE id = ?  AND language_code = ? ";
        $filter_data = array($id, $lang_code);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;
        $this->data['form_list']['lang_code'] = $lang_code;

        // 取得據點區域
        $sql = "SELECT id,district FROM location_category where status>0 order by sort_id";
        $res = $this->common->get_data($sql);
        $this->data['form_list']['location_category'] = $res['result_data'];

        $this->data['pic_src']="{$this->data['_upload_path']}/location";
        $this->data['pic_size'] = $this->data['_pic_size_list']["default_md_pic"];

        $this->load->view('/cms/company/company_location_edit.html',$this->data);
    }

    public function company_location_edit_check()
    {
        $table_name = 'company_list_location';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];


        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值

        $sort_id = $this->sort->sort_add_command('company_list_location', ' `status` > -2 ', $sort_radio, $sort_value);


        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            // 'modify_time' => date('Y-m-d H:i:s'),
            // 'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','old_sort','sort_value');

        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);



        $filter_data = array($id,$post_data['language_code']);
        $upload_files['pic'] = [
            'files_elem_name' => 'pic',
            'files_tmp_name' => $_FILES["pic"]["tmp_name"],
            'pic_size' => $this->data['_pic_size_list']["default_md_pic"],
            'upload_folder' => 'location',
            'ori_file' => $this->common->get_data_f1('pic','company_list_location','id = ? AND language_code = ? ',$filter_data)
        ]; 
        $upload_files['pic_map'] = [
            'files_elem_name' => 'pic_map',
            'files_tmp_name' => $_FILES["pic_map"]["tmp_name"],
            'pic_size' => $this->data['_pic_size_list']["default_md_pic"],
            'upload_folder' => 'location',
            'ori_file' => $this->common->get_data_f1('pic_map','company_list_location','id = ? AND language_code = ? ',$filter_data)
        ]; 
        // 圖檔上傳
        $res= $this->_upload_file_process($upload_files);
        if(!empty($res)){
            $input_data = array_merge($input_data, $res);
        }





        
        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id, 'language_code' => $post_data['language_code'])
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_CATEGORY_EDIT","修改{$menu_data['short_topic']}分類 ID: ({$id})"));

        //整理順序
        // $this->sort->resort_command($table_name, ' `status` >-2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function company_location_del($id)
    {
        $table_name = 'company_list_location';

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

    //=========================================================

    /**
     * 檔案上傳
     *
     * @param	int		$upload_files	    上傳檔案資訊
     * @param	string	$type			    檔案類型(pic:圖片、file:檔案)
     * @param	string	$lang_code			語系
     *
     */
    private function _upload_file_process($upload_files=[], $type="pic", $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        if(empty($upload_files)){
            return [];
        }

        $return_data= [];
        if($type=='pic'){

            // 圖檔上傳
            foreach($upload_files as $key => $file){
                $pic_size_pic_detail      = muki_getPicSize($file['pic_size']);

                /** 定義上傳設定
                 * upload_path: 上傳路徑
                 * file_name: 定義檔案名稱
                 * allowed_types: 允許上傳檔類型
                 * max_size: 檔案大小限制
                 **/
                $upload_config = array(
                    'upload_path'   => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                    'file_name'     => (isset($file['filename_prefix'])? $file['filename_prefix'].'_':'') .$file['files_elem_name'].'_'.date("YmdHis" . rand(1, 999999)),
                    'allowed_types' => '*',
                    'max_size'      => '102400000',
                );
                if(isset($file['ori_file']) && $file['ori_file']!=''){
                    $result_data = muki_files_upload($file['files_elem_name'], $file['files_tmp_name'], $upload_config, 
                                    ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}" . $file['ori_file'], 1);
                } else{
                    $result_data = muki_files_upload($file['files_elem_name'], $file['files_tmp_name'], $upload_config);
                }

                // 有上傳圖片才做圖片處理
                if ($result_data != '') {
                    $return_data[$file['files_elem_name']] = $result_data['file_name'];

                    // 判斷縮圖資料夾是否存在，不存在就建立
                    $thumb_dir = "assets/uploads/{$file['upload_folder']}/";
                    $this->load->helper('file');
                    muki_produced_dir($thumb_dir);

                    // 有就刪除舊縮圖
                    if(isset($file['ori_file']) && $file['ori_file']!=''){
                        muki_file_del('./assets/uploads/' . $file['upload_folder'] . '/' . $file['ori_file']);
                    }

                    // 排除不能壓縮的圖檔類型
                    $parts = explode('.', $result_data['file_name']);
                    $file_type = end($parts);

                    // 由於GIF縮圖會有問題, 直接轉存原檔
                    if($file_type=='gif' || $file_type=='webp'){
                        $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";
                        $save_path = './assets/uploads/' . $file['upload_folder'];
                        copy("{$ori_path}/{$result_data['file_name']}", "{$save_path}/{$result_data['file_name']}");
                    } else {
                        muki_ImageResize('assets/uploads/ori/' . $result_data['file_name'], $thumb_dir . $result_data['file_name'], $pic_size_pic_detail['width'], $pic_size_pic_detail['height'], 80);
                    }

                } 

            }


        } elseif($type=='file'){

            foreach($upload_files as $key => $file){
                $upload_config = array(
                    'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                    'file_name' => (isset($file['filename_prefix'])? $file['filename_prefix'].'_':'') .$file['files_elem_name'].'_'.date('YmdHis'.rand(1,999999)),
                    'allowed_types' => '*',
                    'max_size' => '102400000'
                );
    
                // 處理檔案上傳
                $product_file_dir = "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";
    
                $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$product_file_dir,'1');  
    
                // 處理存檔資訊
                $files_name = $_FILES['product_file']["name"]; //檔案原始名稱
                $product_files= $result_data['file_name']; // 上傳後儲存名稱

                $return_data[$file['files_elem_name']] = [
                    'file_name' => $files_name,
                    'product_files' => $product_files
                ];

            }
        } 

        return $return_data;
    }
}
