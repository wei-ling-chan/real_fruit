<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_index extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

		// 驗證是否有登入
		$this->is_login('cms/login');
	}

    //UI---------------------------------------------------------------------------------
    public function ui()
    {

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'index_block_list';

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

        $this->load->view('/cms/ui.html',$this->data);
    }

        //首頁區塊管理-----------------------------------------------------------------------------------------------------------

	public function index_block_list($lang_code='', $page=1)
	{
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_index';
		$_SESSION['left_list_sub_class'] = 'index_block_list';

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
        $this->data['ajax_table_name'] = "index_block";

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


        $res = $this->common->get_data('SELECT * FROM web_language WHERE code = ? ', $lang_code,'SINGEL');
        $this->data['current_lang'] = $res['result_data'];

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

		// 定義資料庫搜尋
		$sql = "SELECT id, type, topic, content, sort_id, show_status, status, modifier,
                       if(modify_time != '0000-00-00 00:00:00', modify_time, create_time) AS modify_time
				FROM index_block
				WHERE status >= 0 ";

        $filter_data = array();

        // 定義語系
        if($this->data["_language_count"] > 1) {
            $sql.= "AND (language_code = ? ) ";

            if($lang_code== $this->data['_default_lang']){
                $sql.= " OR (language_code IS NULL OR language_code = '') ";
            }
            $filter_data[] = $lang_code;
        }        
        // 關鍵字搜尋
        if($this->data["keyword"] != "") {
			$sql.= "AND (topic like ?) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
		}

        // 啟用狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

		$sql.= "ORDER BY sort_id ";

		// 定義分頁需要的變數
		$page_variable = array(
			'page' => $page,								//當前頁數
			'base_url' => $this->data['own_pages_url'],		//分頁URL
			'per_page' => 30,								//每頁顯示筆數
			'uri_segment' => 4,								//URI哪一段為頁數
			'num_links' => 3,								//頁碼前後連結頁數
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
            $value['status_str'] = $this->data['status_label'][$value['status']];

            // 定義每筆資料的操作連結
			switch ($value['type']) {
                // 圖片
                case 'pic':
                    $value['edit_url'] = "/{$this->data['uri_first']}/index_block_pic_edit/{$value['id']}";
                    break;

                // 圖片列表
                case 'pic_list':
                    $value['edit_url'] = "/{$this->data['uri_first']}/index_block_pic_list/{$value['id']}";
                    break;

                // 圖片列表
                case 'youtube_list':
                    $value['edit_url'] = "/{$this->data['uri_first']}/index_block_youtube_list/{$value['id']}";
                    break;

                // 文字編輯器
                case 'text_editor':
                    $value['edit_url'] = "/{$this->data['uri_first']}/index_block_edit/{$value['id']}";
                    break;
            }

            $this->data['table_list'][$key] = $value;
		}

		$this->load->view('/cms/index/index_block_list.html',$this->data);
	}

    //區塊修改-----------------------------------------------------------------------------------------------------------

    public function index_block_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'index_block_list';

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
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/index_block_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM index_block WHERE id = '{$id}' AND status >= 0 ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);

        $this->data['form_list'] = $result_data;

        $this->load->view('/cms/index/index_block_edit.html',$this->data);
    }

    public function index_block_edit_check()
    {
        $table_name = 'index_block';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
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
        $unset_data = array('id');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        redirect($_SESSION['go_back_page']['url']);
    }

    //一般圖片上傳修改-----------------------------------------------------------------------------------------------------------

    public function index_block_pic_edit($index_block_id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'index_block_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 取得code
        $filter_data = array($index_block_id);
        $this->data['code'] = $this->common->get_data_f1('code','index_block','id = ?',$filter_data);

        /**
		 * 定義頁面參數
		 *
		 * own_pages_title : 定義自身頁面標題
		 * check_pages_url : 定義處理頁面連結
		**/
        $this->data['own_pages_title'] = "修改{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/index_block_pic_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 定義圖片尺寸 & 圖片路徑
        // $pic_size = '';
        // $pic_path = '/assets/uploads/logo/';

        // switch ($this->data['code']) {
        //     case 'logo':                
        //         $this->data['pic_size'] = $pic_size;
        //         break;

        //     case 'favicon':                
        //         $this->data['pic_size'] = $pic_size;
        //         break;

        //     case 'mobile_logo':                
        //         $this->data['pic_size'] = $pic_size;
        //         break;

        //     case 'web_logo':                
        //         $this->data['pic_size'] = $pic_size;
        //         break;
        //     case 'footer_logo':                
        //         $this->data['pic_size'] = $pic_size;
        //         break;

        // }


        // 顯示資料
        $sql = "SELECT * FROM index_block WHERE id = ? AND status >= 0 ";
        $filter_data = array($index_block_id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;
        // $this->data['form_list']['pic'] = ($this->data['form_list']['pic'] != '') ? $pic_path.$this->data['form_list']['pic'] : '';

        $this->load->view('/cms/index/index_block_pic_edit.html',$this->data);
    }

    public function index_block_pic_edit_check()
    {
        $table_name = 'index_block';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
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

        // 取得code
        $filter_data = array($id);
        $this->data['code'] = $this->common->get_data_f1('code','index_block','id = ?',$filter_data);

        // // 定義舊上傳資料
        // $old_file = $this->common->get_data_f1('pic',$table_name,"id = '{$id}'");
        // $old_upload = ($old_file != '') ? "./assets/uploads/logo/".$old_file : '';

        // // 記錄上傳資料
        // $files_elem_name = 'pic';         					// 上傳元素名稱
        // $files_tmp_name = $_FILES["pic"]["tmp_name"];       // 上傳檔案暫存檔名

        // /** 定義上傳設定
		//  * upload_path: 上傳路徑
		//  * file_name: 定義檔案名稱
		//  * allowed_types: 允許上傳檔類型
		//  * max_size: 檔案大小限制
		//  *
		// **/
        // switch ($this->data['code']) {
        //     case 'logo':
        //         $upload_config = array(
        //             'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}",
        //             'file_name' => 'website_logo_'.date("YmdHis".rand(1,999999)),
        //             'allowed_types' => 'jpg|jpeg|png',
        //             'max_size' => '102400000'
        //         );
        //         break;

        //     case 'favicon':
        //         $upload_config = array(
        //             'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}",
        //             'file_name' => 'website_favicon_'.date("YmdHis".rand(1,999999)),
        //             'allowed_types' => 'jpg|jpeg|png',
        //             'max_size' => '102400000'
        //         );
        //         break;

        //     case 'mobile_logo':
        //         $upload_config = array(
        //             'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}",
        //             'file_name' => 'website_mobile_logo_' . date("YmdHis" . rand(1, 999999)),
        //             'allowed_types' => 'jpg|jpeg|png',
        //             'max_size' => '102400000'
        //         );
        //         break;

        //     case 'web_logo':
        //         $upload_config = array(
        //             'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}",
        //             'file_name' => 'website_web_logo_' . date("YmdHis" . rand(1, 999999)),
        //             'allowed_types' => 'jpg|jpeg|png',
        //             'max_size' => '102400000'
        //         );
        //         break;
        //     case 'footer_logo':
        //         $upload_config = array(
        //             'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}",
        //             'file_name' => 'website_footer_logo_' . date("YmdHis" . rand(1, 999999)),
        //             'allowed_types' => 'jpg|jpeg|png',
        //             'max_size' => '102400000'
        //         );
        //         break;


        // }

        // $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$old_upload,'1');

        // if($result_data != '') {
        //     $input_data['pic'] = $result_data['file_name'];
        // }

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        redirect($_SESSION['go_back_page']['url']);
    }

    //區塊橫幅列表-----------------------------------------------------------------------------------------------------------

	public function index_block_pic_list($index_block_id, $page=1)
    {
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_index';
		$_SESSION['left_list_sub_class'] = 'index_block_list';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_topic = $this->common->get_data_f1('topic','index_block',"id={$index_block_id}");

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
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$index_block_id}";
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/index_block_pic_list_add/{$index_block_id}";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/index_block_pic_list_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = 'index_block_picture';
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
        $sql = "SELECT index_block_picture.id, index_block_picture.index_block_id, index_block.code,
                       index_block_picture.pic_pc, index_block_picture.pic_mobile,
                       index_block_picture.url_link, index_block_picture.content, index_block_picture.sort_id,
                       index_block_picture.is_open_another, index_block_picture.status,
                       if(index_block_picture.modify_time != '0000-00-00 00:00:00', index_block_picture.modify_time, index_block_picture.create_time) AS modify_time
                FROM index_block
                    LEFT JOIN index_block_picture AS index_block_picture ON index_block.id = index_block_picture.index_block_id
                WHERE index_block.id = ? AND index_block.status >= 0 AND index_block_picture.status >= 0 ";
		$filter_data = array($index_block_id);

        if($this->data["status_sel"] != "") {
			$sql.= "AND index_block_picture.status = ? ";
            $filter_data[] = $this->data["status_sel"];
		}
		$sql.= "ORDER BY index_block_picture.sort_id ";

		// 定義分頁需要的變數
		$page_variable = array(
			'page' => $page,								//當前頁數
			'base_url' => $this->data['own_pages_url'],		//分頁URL
			'per_page' => 30,								//每頁顯示筆數
			'uri_segment' => 4,								//URI哪一段為頁數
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

            //圖片尺寸
            switch ($value['code']) {
                case 'index_banner':
                    $pic_size_pc = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                    $pic_size_mobile = $this->data['_phrase']['pic_size_list']['index_banner_mobile'];
                    break;
                default:
                    $pic_size_pc = $this->data['_phrase']['pic_size_list']['default_md_pic'];
                    $pic_size_mobile = '';
                    break;  

            }
            $value['pic_src_pc'] = ($value['pic_pc'] != '') ? "/assets/uploads/{$pic_size_pc}/{$value['pic_pc']}" : '';
            $value['pic_src_mobile'] = ($value['pic_mobile'] != '') ? "/assets/uploads/{$pic_size_mobile}/{$value['pic_mobile']}" : '';
            

			$return_data['table_list'][$key] = $value;
		}

		$this->data['table_list'] = $return_data['table_list'];
		$this->data['total_rows'] = $return_data['total_rows'];
		$this->data['total_page'] = $return_data['total_page'];

		// 定義每筆資料的操作連結
		foreach ($this->data['table_list'] as $key => $value) {
			$this->data['table_list'][$key]['edit_url'] =  "/{$this->data['uri_first']}/index_block_pic_list_edit/{$value['index_block_id']}/{$value['id']}";
			$this->data['table_list'][$key]['del_url'] =  "/{$this->data['uri_first']}/index_block_pic_list_del/{$value['id']}";
		}

		$this->load->view('/cms/index/index_block_pic_list.html',$this->data);
	}

	public function index_block_pic_list_add($index_block_id)
    {
		$this->data['index_block_id'] = $index_block_id;

		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'index_block_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_topic = $this->common->get_data_f1('topic','index_block',"id={$index_block_id}");

        /**
		 * 定義頁面參數
		 *
		 * own_pages_title : 定義自身頁面標題
		 * check_pages_url : 定義處理頁面連結
		**/
        $this->data['own_pages_title'] = "新增{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/index_block_pic_list_add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','index_block_picture', "index_block_id = {$index_block_id} AND status >= 0");

        // 取得code
        $code = $this->common->get_data_f1('code','index_block',"id = {$index_block_id}");

        //圖片尺寸
        switch ($code) {
            case 'index_banner':
                $this->data['pic_size_pc'] = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                $this->data['pic_size_mobile'] = $this->data['_phrase']['pic_size_list']['index_banner_mobile'];
                break;             
            default:
                $this->data['pic_size_pc'] = $this->data['_phrase']['pic_size_list']['default_md_pic'];
                $this->data['pic_size_mobile'] = '';
                break;            
        }

        $this->load->view('/cms/index/index_block_pic_list_add.html',$this->data);
	}

	public function index_block_pic_list_add_check()
    {
    	// 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		$table_name = 'index_block_picture';
        $index_block_id = $post_data['index_block_id'];

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 資料排序
        $sort_radio = $post_data['sort'];               //排序類型
        $sort_value = $post_data['sort_value'];         //排序值
        $sort_id = $this->sort->sort_add_command($table_name,"index_block_id = {$index_block_id} AND status >= 0",$sort_radio,$sort_value);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','sort_value', 'pic_pc', 'pic_mobile');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 取得code
        $code = $this->common->get_data_f1('code','index_block',"id = {$index_block_id}");

        //圖片尺寸
        switch ($code) {
            case 'index_banner':
                $pic_size_pc = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                $pic_size_mobile = $this->data['_phrase']['pic_size_list']['index_banner_mobile'];
                break;
            default:
                $pic_size_pc = $this->data['_phrase']['pic_size_list']['default_md_pic'];
                $pic_size_mobile = '';
                break;                   
        }

        // 取得圖片寬高設定與路徑
        $pic_size_pc_detail = muki_getPicSize($pic_size_pc);
        $pic_size_mobile_detail = muki_getPicSize($pic_size_mobile);

        // 記錄上傳資料
        $files_elem_name = 'pic_pc';                  			// 上傳元素名稱
        $files_tmp_name = $_FILES["pic_pc"]["tmp_name"];        // 上傳檔案暫存檔名

        /** 定義上傳設定
		 * upload_path: 上傳路徑
		 * file_name: 定義檔案名稱
		 * allowed_types: 允許上傳檔類型
		 * max_size: 檔案大小限制
		 *
		**/
		$upload_config = array(
			'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
			'file_name' => "{$code}_".date("YmdHis".rand(1,999999)),
			'allowed_types' => 'jpg|jpeg|png',
			'max_size' => '102400000'
		);

        $result_data =  muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

        // 有上傳圖片才做縮圖
        if($result_data != '') {
            $input_data['pic_pc'] = $result_data['file_name'];

            // 判斷縮圖資料夾是否存在，不存在就建立
            $thumb_dir = "assets/uploads/{$pic_size_pc}/";
            $this->load->helper('file');
            muki_produced_dir($thumb_dir);

            muki_ImageResize('assets/uploads/ori/'.$result_data['file_name'], $thumb_dir.$result_data['file_name'], $pic_size_pc_detail['width'], $pic_size_pc_detail['height'], 80);
        }

        if(isset($_FILES["pic_mobile"])) {
            // 記錄上傳資料
            $files_elem_name = 'pic_mobile';                     	// 上傳元素名稱
            $files_tmp_name = $_FILES["pic_mobile"]["tmp_name"];    // 上傳檔案暫存檔名

            /** 定義上傳設定
			 * upload_path: 上傳路徑
			 * file_name: 定義檔案名稱
			 * allowed_types: 允許上傳檔類型
			 * max_size: 檔案大小限制
			 *
			**/
			$upload_config = array(
				'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
				'file_name' => "{$code}_".date("YmdHis".rand(1,999999)),
				'allowed_types' => 'jpg|jpeg|png',
				'max_size' => '102400000'
			);

            $result_data =  muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

            // 有上傳圖片才做縮圖
            if($result_data != '') {
                $input_data['pic_mobile'] = $result_data['file_name'];
                if (!is_dir('assets/uploads/'.$pic_size_mobile)) mkdir('assets/uploads/'.$pic_size_mobile,755);

                // 判斷縮圖資料夾是否存在，不存在就建立
                $thumb_dir = "assets/uploads/{$pic_size_mobile}/";
                $this->load->helper('file');
                muki_produced_dir($thumb_dir);

                muki_ImageResize('assets/uploads/ori/'.$result_data['file_name'], $thumb_dir.$result_data['file_name'], $pic_size_mobile_detail['width'], $pic_size_mobile_detail['height'], 80);
            }
        }

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $this->common->command('insert',$table_name,$data,'cms_insert_after',array('INDEX_BANNER_ADD','新增首頁橫幅'));

        redirect($_SESSION['go_back_page']['url']);
    }

    public function index_block_pic_list_edit($index_block_id,$picture_id){
    	// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'index_block_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_topic = $this->common->get_data_f1('topic','index_block',"id={$index_block_id}");

        /**
		 * 定義頁面參數
		 *
		 * own_pages_title : 定義自身頁面標題
		 * check_pages_url : 定義處理頁面連結
		**/
        $this->data['own_pages_title'] = "修改{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/index_block_pic_list_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得code
        $code = $this->common->get_data_f1('code','index_block',"id = {$index_block_id}");

        //圖片尺寸
        switch ($code) {
            case 'index_banner':
                $this->data['pic_size_pc'] = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                $this->data['pic_size_mobile'] = $this->data['_phrase']['pic_size_list']['index_banner_mobile'];
                break;

            default:
                $this->data['pic_size_pc'] = $this->data['_phrase']['pic_size_list']['default_md_pic'];
                $this->data['pic_size_mobile'] = $this->data['_phrase']['pic_size_list']['index_banner_mobile'];
                break;

        }

        // 顯示資料
        $sql = "SELECT * FROM index_block_picture WHERE id = ? ";
        $filter_data = array($picture_id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $result_data['pic_pc'] = ($result_data['pic_pc'] != '') ? "/assets/uploads/{$this->data['pic_size_pc']}/{$result_data['pic_pc']}": '';

        if($this->data['pic_size_mobile'] != '') {
            $result_data['pic_mobile'] = ($result_data['pic_mobile'] != '') ? "/assets/uploads/{$this->data['pic_size_mobile']}/{$result_data['pic_mobile']}": '';
        }

        $this->data['form_list'] = $result_data;

        $this->load->view('/cms/index/index_block_pic_list_edit.html',$this->data);
    }

    public function index_block_pic_list_edit_check()
    {
    	$table_name = 'index_block_picture';

    	// 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        $index_block_id = $post_data['index_block_id'];
        $id = $post_data['id'];

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit_command($table_name,"index_block_id = {$index_block_id} AND status > -2",$sort_radio,$old_sort,$new_sort);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','old_sort','sort_value', 'pic_pc', 'pic_mobile');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 取得code
        $code = $this->common->get_data_f1('code','index_block',"id = {$index_block_id}");

        //圖片尺寸
        switch ($code) {
            case 'index_banner':
                $pic_size_pc = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                $pic_size_mobile = $this->data['_phrase']['pic_size_list']['index_banner_mobile'];
                break;

            default:
                $pic_size_pc = $this->data['_phrase']['pic_size_list']['default_md_pic'];
                $pic_size_mobile = $this->data['_phrase']['pic_size_list']['index_banner_mobile'];
                break;

        }

        // 取得圖片寬高設定與路徑
        $pic_size_pc_detail = muki_getPicSize($pic_size_pc);
        $pic_size_mobile_detail = muki_getPicSize($pic_size_mobile);

        // 定義舊上傳資料
		$old_file = $this->common->get_data_f1('pic_pc',$table_name,"id = '{$id}'");
		$old_upload = ($old_file != '') ? "./assets/uploads/ori/".$old_file : '';

        // 記錄上傳資料
        $files_elem_name = 'pic_pc';                    	//上傳元素名稱
        $files_tmp_name = $_FILES["pic_pc"]["tmp_name"];    //上傳檔案暫存檔名

        /** 定義上傳設定
		 * upload_path: 上傳路徑
		 * file_name: 定義檔案名稱
		 * allowed_types: 允許上傳檔類型
		 * max_size: 檔案大小限制
		 *
		**/
		$upload_config = array(
			'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
			'file_name' => "{$code}_".date("YmdHis".rand(1,999999)),
			'allowed_types' => 'jpg|jpeg|png',
			'max_size' => '102400000'
		);

        $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$old_upload,'1');

        // 有上傳圖片才做圖片處理
        if($result_data != '') {
            $input_data['pic_pc'] = $result_data['file_name'];

            // 刪除舊縮圖
            muki_file_del('./assets/uploads/'.$pic_size_pc.'/'.$old_file);

            // 做縮圖
            muki_ImageResize('assets/uploads/ori/'.$result_data['file_name'], 'assets/uploads/'.$pic_size_pc.'/'.$result_data['file_name'], $pic_size_pc_detail['width'], $pic_size_pc_detail['height'], 80);
        }

        // 定義舊上傳資料
		$old_file = $this->common->get_data_f1('pic_mobile',$table_name,"id = '{$id}'");
		$old_upload = ($old_file != '') ? "./assets/uploads/ori/".$old_file : '';

        if(isset($_FILES["pic_mobile"])) {
            // 記錄上傳資料
            $files_elem_name = 'pic_mobile';                  		// 上傳元素名稱
            $files_tmp_name = $_FILES["pic_mobile"]["tmp_name"];    // 上傳檔案暫存檔名

            /** 定義上傳設定
			 * upload_path: 上傳路徑
			 * file_name: 定義檔案名稱
			 * allowed_types: 允許上傳檔類型
			 * max_size: 檔案大小限制
			 *
			**/
			$upload_config = array(
				'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
				'file_name' => "{$code}_".date("YmdHis".rand(1,999999)),
				'allowed_types' => 'jpg|jpeg|png',
				'max_size' => '102400000'
			);

            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$old_upload,'1');

            // 有上傳圖片才做圖片處理
            if($result_data != '') {
                $input_data['pic_mobile'] = $result_data['file_name'];

                // 刪除舊縮圖
                muki_file_del('./assets/uploads/'.$pic_size_mobile.'/'.$old_file);

                // 做縮圖
                muki_ImageResize('assets/uploads/ori/'.$result_data['file_name'], 'assets/uploads/'.$pic_size_mobile.'/'.$result_data['file_name'], $pic_size_mobile_detail['width'], $pic_size_mobile_detail['height'], 80);
            }
        }

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array('INDEX_BANNER_EDIT','修改首頁橫幅 ID: ('.$id.')'));

        redirect($_SESSION['go_back_page']['url']);
    }

    public function index_block_pic_list_del($picture_id)
    {
        // 定義資料表名稱
        $table_name = 'index_block_picture';

        // 不是陣列就轉為陣列
        if(!is_array($picture_id)) {
            $picture_id = array($picture_id);
        }

        // 取得banner圖
        $sql = "SELECT index_block.id AS index_block_id,index_block_picture.id AS picture_id,
                       index_block.code, index_block_picture.pic_pc, index_block_picture.pic_mobile
                FROM index_block AS index_block
                    LEFT JOIN index_block_picture AS index_block_picture ON index_block.id = index_block_picture.index_block_id
                WHERE index_block.status >= 0 AND index_block_picture.status >= 0 AND
                      index_block_picture.id in ? ";
        $filter_data = array($picture_id);
        $res = $this->common->get_data($sql,$filter_data);

        // 沒找到資料就回上一頁，反之刪除資料
        if($res['num_rows'] == 0) {
            redirect($_SESSION['go_back_page']['url']);
        } else {
            foreach ($res['result_data'] as $key => $value) {
                // 定義縮圖尺寸
                switch ($value['code']) {
                    case 'index_banner':
                        $pic_size_pc = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                        $pic_size_mobile = $this->data['_phrase']['pic_size_list']['index_banner_mobile'];
                        break;
                }

                // 定義圖片位置
                $del_file_data[] = "./assets/uploads/ori/{$value['pic_pc']}";
                $del_file_data[] = "./assets/uploads/{$pic_size_pc}/{$value['pic_pc']}";

                if($value['pic_mobile'] != '') {
                    $del_file_data[] = "./assets/uploads/ori/{$value['pic_mobile']}";
                    $del_file_data[] = "./assets/uploads/{$pic_size_mobile}/{$value['pic_mobile']}";
                }

                // 不存在選單名稱就取得選單名稱
                if(!isset($menu_topic)) {
                    $menu_topic = $this->common->get_data_f1('topic','index_block',"id={$value['index_block_id']}");
                }

                $data = array(
                    'filed_data' => array(),
                    'cond' => array('id' => $value['picture_id'])
                );

                // 資料刪除
                $send_value = array('INDEX_INDEX_BANNER_DEL',"刪除{$menu_topic} ID: ({$value['picture_id']})",'resort_cond',array($table_name,'index_block_id',$value['index_block_id']),$del_file_data);
                $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
            }

            redirect($_SESSION['go_back_page']['url']);
        }
    }

    // banner多選刪除處理
    public function index_block_pic_list_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->index_block_pic_list_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    //區塊youtube列表-----------------------------------------------------------------------------------------------------------

    public function index_block_youtube_list($index_block_id, $page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'index_block_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_topic = $this->common->get_data_f1('topic','index_block',"id={$index_block_id}");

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
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$index_block_id}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/index_block_youtube_list_add/{$index_block_id}";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/index_block_youtube_list_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = 'index_block_youtube';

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
        $sql = "SELECT index_block_youtube.id, index_block_youtube.index_block_id, index_block.code,
                       index_block_youtube.youtube_code, index_block_youtube.sort_id,
                       index_block_youtube.status,
                       if(index_block_youtube.modify_time != '0000-00-00 00:00:00', index_block_youtube.modify_time, index_block_youtube.create_time) AS modify_time
                FROM index_block
                    LEFT JOIN index_block_youtube AS index_block_youtube ON index_block.id = index_block_youtube.index_block_id
                WHERE index_block.id = ? AND index_block.status >= 0 AND index_block_youtube.status >= 0 ";
        $filter_data = array($index_block_id);

        if($this->data["status_sel"] != "") {
            $sql.= "AND index_block_youtube.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }
        $sql.= "ORDER BY index_block_youtube.sort_id ";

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
        foreach ($return_data['table_list'] as $key => $value){
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($_SESSION['ajax_save_check_list'][$this->data['uri_second']][$value['id']])) {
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
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            $value['edit_url'] =  "/{$this->data['uri_first']}/index_block_youtube_list_edit/{$value['index_block_id']}/{$value['id']}";
            $value['del_url'] =  "/{$this->data['uri_first']}/index_block_youtube_list_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/index/index_block_youtube_list.html',$this->data);
    }

    public function index_block_youtube_list_add($index_block_id)
    {
        $this->data['index_block_id'] = $index_block_id;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'index_block_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_topic = $this->common->get_data_f1('topic','index_block',"id={$index_block_id}");

        /**
		 * 定義頁面參數
		 *
		 * own_pages_title : 定義自身頁面標題
		 * check_pages_url : 定義處理頁面連結
		**/
        $this->data['own_pages_title'] = "新增{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/index_block_youtube_list_add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','index_block_youtube', "index_block_id = {$index_block_id} AND status >= 0");

        // 取得code
        $code = $this->common->get_data_f1('code','index_block',"id = {$index_block_id}");

        $this->load->view('/cms/index/index_block_youtube_list_add.html',$this->data);
    }

    public function index_block_youtube_list_add_check()
    {
        $table_name = 'index_block_youtube';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        $index_block_id = $post_data['index_block_id'];

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 資料排序
        $sort_radio = $post_data['sort'];               //排序類型
        $sort_value = $post_data['sort_value'];         //排序值
        $sort_id = $this->sort->sort_add_command($table_name,"index_block_id = {$index_block_id} AND status >= 0",$sort_radio,$sort_value);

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

        $this->common->command('insert',$table_name,$data,'cms_insert_after',array('INDEX_YOUTUBE_ADD','新增首頁橫幅'));

        redirect($_SESSION['go_back_page']['url']);
    }

    public function index_block_youtube_list_edit($index_block_id,$youtube_id){
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'index_block_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_topic = $this->common->get_data_f1('topic','index_block',"id={$index_block_id}");

        /**
		 * 定義頁面參數
		 *
		 * own_pages_title : 定義自身頁面標題
		 * check_pages_url : 定義處理頁面連結
		**/
        $this->data['own_pages_title'] = "修改{$menu_topic}";
        $this->data['check_pages_url'] = "/$this->data['uri_first']/index_block_youtube_list_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM index_block_youtube WHERE id = ? ";
        $filter_data = array($youtube_id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        $this->load->view('/cms/index/index_block_youtube_list_edit.html',$this->data);
    }

    public function index_block_youtube_list_edit_check()
    {
        $table_name = 'index_block_youtube';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        $index_block_id = $post_data['index_block_id'];
        $id = $post_data['id'];

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit_command($table_name,"index_block_id = {$index_block_id} AND status > -2",$sort_radio,$old_sort,$new_sort);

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

        $this->common->command('update',$table_name,$data,'cms_update_after',array('INDEX_YOUTUBE_EDIT',"修改首頁youtube ID: ({$id})"));

        redirect($_SESSION['go_back_page']['url']);
    }

    public function index_block_youtube_list_del($youtube_id)
    {
        // 定義資料表名稱
        $table_name = 'index_block_youtube';

        if($youtube_id == ''){
            redirect($_SESSION['go_back_page']['url']);
        }

        // 不是陣列就轉為陣列
        if(!is_array($youtube_id)) {
            $youtube_id = array($youtube_id);
        }

        // 取得banner圖
        $sql = "SELECT index_block.id AS index_block_id,index_block_youtube.id AS youtube_id,
                       index_block.code, index_block_youtube.youtube_code
                FROM index_block AS index_block
                    LEFT JOIN index_block_youtube AS index_block_youtube ON index_block.id = index_block_youtube.index_block_id
                WHERE index_block.status >= 0 AND index_block_youtube.status >= 0 AND
                      index_block_youtube.id in ? ";
        $filter_data = array($youtube_id);
        $res = $this->common->get_data($sql,$filter_data);

        // 沒找到資料就回上一頁，反之刪除資料
        if($res['num_rows'] == 0) {
            redirect($_SESSION['go_back_page']['url']);
        } else {
            foreach ($res['result_data'] as $key => $value) {
                // 不存在選單名稱就取得選單名稱
                if(!isset($menu_topic)) {
                    $menu_topic = $this->common->get_data_f1('topic','index_block',"id={$value['index_block_id']}");
                }

                $data = array(
                    'filed_data' => array(),
                    'cond' => array('id' => $value['youtube_id'])
                );

                // 資料刪除
                $send_value = array('INDEX_YOUTUBE_DEL',"修改首頁youtube ID: ({$value['youtube_id']})",'resort_cond',array($table_name,'index_block_id',$value['index_block_id']));
                $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
            }

            redirect($_SESSION['go_back_page']['url']);
        }
    }

    // youtube多選刪除處理
    public function index_block_youtube_list_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->index_block_youtube_list_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }




    //首頁推薦管理---------------------------------------------------------------------------------------------
    public function recommend_list($page = 1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'recommend_list';

        //權限判斷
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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/recommend_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/recommend_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "recommend_list";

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
        $sql = "SELECT *
                FROM recommend_list
                WHERE `status` >-2 ";
        $filter_data = array();

        // 定義關鍵字搜尋
        if ($this->data["keyword"] != "") {
            $sql .= "AND (url_link LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if ($this->data["status_sel"] != "") {
            $sql .= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql .= "ORDER BY sort_id ";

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
        foreach ($this->data['table_list'] as $key => $value) {
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/recommend_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/recommend_del/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/recommend_del/{$value['id']}";

            // 定義圖片路徑
            $value['pic_pc_src'] = ($value['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_category2_pic']}/{$value['pic']}" : '';

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/index/recommend_list.html', $this->data);
    }

    public function recommend_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'recommend_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}";                                                                 //定義自身頁面標題
        $this->data['check_pages_url'] = '/' . $this->data['uri_first'] . '/recommend_edit_check';                 //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['product_category2_pic'];

        // 顯示資料
        $sql = "SELECT * FROM recommend_list WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql, $filter_data);
        $this->data['form_list'] = $result_data;

        // 定義圖片路徑
        $this->data['form_list']['pic_src'] = ($this->data['form_list']['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_category2_pic']}/{$this->data['form_list']['pic']}" : '';

        $this->load->view('/cms/index/recommend_edit.html', $this->data);
    }

    public function recommend_edit_check()
    {
        $table_name = 'recommend_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
            'is_open_another' => isset($post_data['is_open_another']) ? $post_data['is_open_another'] : 0,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id', 'sort', 'old_sort', 'sort_value');
        $input_data = muki_data_arrange($post_data, $append_data, $unset_data);

        // 定義舊上傳資料
        $filter_data = array($id);
        $old_file = $this->common->get_data_f1('pic', $table_name, 'id = ? ', $filter_data);
        $ori_file_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file}";

        // 記錄上傳資料
        $files_elem_name = 'pic';                                       //上傳元素名稱
        $files_tmp_name = $_FILES["pic"]["tmp_name"];                   //上傳檔案暫存檔名

        /** 定義上傳設定
         * upload_path: 上傳路徑
         * file_name: 定義檔案名稱
         * allowed_types: 允許上傳檔類型
         * max_size: 檔案大小限制
         *
         **/
        $upload_config = array(
            'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
            'file_name' => 'recommend_' . date("YmdHis" . rand(1, 999999)),
            'allowed_types' => 'jpg|jpeg|png',
            'max_size' => '102400000',
        );

        $result_data = muki_files_upload($files_elem_name, $files_tmp_name, $upload_config, $ori_file_path, 1);

        // 有上傳圖片才做圖片處理
        if ($result_data != '') {
            // 取得圖片寬高設定
            $size_name = $this->data['_phrase']['pic_size_list']['product_category2_pic'];
            $pic_data = muki_getPicSize($size_name);

            $input_data['pic'] = $result_data['file_name'];

            // 定議原檔路徑
            $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

            // 定義存檔路徑
            $save_path = ".{$this->data['_upload_path']}/{$size_name}";

            if (!is_dir($save_path)) {
                mkdir($save_path, 0777);
            }
            // 刪除舊縮圖
            muki_file_del("{$save_path}/{$old_file}");

            // 做縮圖
            muki_ImageResize("{$ori_path}/{$result_data['file_name']}", "{$save_path}/{$result_data['file_name']}", $pic_data['width'], $pic_data['height'], 80);
        }

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update', $table_name, $data, 'cms_update_after', array("{$menu_data['short_name']}_CATEGORY_EDIT", "修改{$menu_data['short_topic']} ID: ({$id})"));

        $this->sort->resort_command($table_name, ' `status` >-2');

        //整理順序
        redirect($_SESSION['go_back_page']['url']);
    }


    // 首頁區塊

    public function home_block_list($page=1, $lang_code='')
    {

        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'home_block_list';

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
         * ajax_table_name : 定義ajax要處理的資料表名稱
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/home_block_add";
        $this->data['ajax_table_name'] = "home_block";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/home_block_multiple_del/{$this->data['uri_second']}";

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
        $sql = "SELECT id, type, topic, group_code, title, content, sort_id, show_status, status, modifier,
                       if(modify_time != '0000-00-00 00:00:00', modify_time, create_time) AS modify_time
                FROM home_block
                WHERE language_code= ? AND status >= 0 ";

        $filter_data = array($lang_code);

        // 關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (topic like ?) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 啟用狀態搜尋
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

            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義狀態
            $value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];
            $value['status_str'] = $this->data['status_label'][$value['status']];

            $value['del_url'] = "/{$this->data['uri_first']}/home_block_del/{$value['id']}";


            // 定義每筆資料的操作連結
            switch ($value['type']) {
                // 圖片
                case 'pic':
                    $value['edit_url'] = "/{$this->data['uri_first']}/home_block_pic_edit/{$value['id']}";
                    break;

                // 圖片列表
                case 'pic_list':
                    $value['edit_url'] = "/{$this->data['uri_first']}/home_block_pic_list/{$value['id']}";
                    break;

                // 圖片列表
                case 'youtube_list':
                    $value['edit_url'] = "/{$this->data['uri_first']}/home_block_youtube_list/{$value['id']}";
                    break;

                // 文字編輯器
                case 'text_editor':
                    $value['edit_url'] = "/{$this->data['uri_first']}/home_block_edit/{$value['id']}";
                    break;
            }

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/index/home_block_list.html',$this->data);
    }

    //區塊修改-----------------------------------------------------------------------------------------------------------

    public function home_block_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'home_block_list';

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
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/home_block_add_check";
        $this->data['ajax_table_name'] = 'home_block';

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 定義區塊類別
        $this->data['block_type_label'] = $this->data['_phrase']['block_type'];

        $sql = "SELECT `group_code` FROM `home_block` WHERE status > 0 GROUP BY `group_code`";
        $res = $this->common->get_data($sql);
        $group_code = array_column($res['result_data'], 'group_code');

        $this->data['group_code_select'] = $group_code;

        $this->data['pic_size'] = $this->data['_phrase']['pic_size_list']['default_md_pic'];

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $this->load->view('/cms/index/home_block_add.html',$this->data);
    }

    public function home_block_add_check()
    {
        $table_name = 'home_block';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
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
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        //取現有多語系
        $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();   

        foreach($language_code as $code){

            $input_data['language_code']= $code;            
            // 新增資料
            $data = array(
                'filed_data' => $input_data,
                'cond' => array()
            );

            $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array('HOME_BLOCK_ADD','新增首頁區塊'));
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    //區塊修改-----------------------------------------------------------------------------------------------------------

    public function home_block_edit($id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'home_block_list';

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
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/home_block_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得code
        $filter_data = array($id);
        $this->data['code'] = $this->common->get_data_f1('code','home_block','id = ?',$filter_data);

        // 顯示資料
        if($lang_code==$this->data['_default_lang']){        
            $sql = "SELECT * FROM home_block WHERE id = ? AND status >= 0 ";
            $filter_data = array($id);
        }else{
            // 多語系
            $sql = "SELECT * FROM home_block WHERE code = ? AND language_code = ? AND status >= 0 ";
            $filter_data = array($this->data['code'], $lang_code);
        }

        $result_data = $this->common->select_edit($sql,$filter_data);

        $this->data['form_list'] = $result_data;
        $this->data['form_list']['lang_code'] = $lang_code;

        $this->load->view('/cms/index/home_block_edit.html',$this->data);
    }

    public function home_block_edit_check()
    {
        $table_name = 'home_block';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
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
        $unset_data = array('id');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        redirect($_SESSION['go_back_page']['url']);
    }

    public function home_block_del($id)
    {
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
        $sql         = "SELECT code FROM home_block WHERE id IN ? ";
        $filter_data = array($id);
        $res         = $this->common->get_data($sql, $filter_data);

        foreach ($res['result_data'] as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond'       => array('code' => $value['code']),
            );

            // 資料刪除
            $this->common->command('delete', 'home_block', $data);
        }

        redirect($_SESSION['go_back_page']['url']);        
    }

    // 多選刪除處理
    public function home_block_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->home_block_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }


    //一般圖片上傳修改-----------------------------------------------------------------------------------------------------------

    public function home_block_pic_edit($home_block_id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'home_block_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 取得code
        $filter_data = array($home_block_id);
        $this->data['code'] = $this->common->get_data_f1('code','home_block','id = ?',$filter_data);

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = "修改{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/home_block_pic_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();




        // $this->data['pic_size'] = '200x200';
        // $pic_path = '/assets/uploads/ori/';
        

        $this->data['pic_size'] = $this->data['_phrase']['pic_size_list']['default_md_pic'];

        // 顯示資料
        if($lang_code==$this->data['_default_lang']){
            $sql = "SELECT * FROM home_block WHERE id = ? AND status >= 0 ";
            $filter_data = array($home_block_id);
        }else{
            // 多語系
            $sql = "SELECT * FROM home_block WHERE code = ? AND language_code = ? AND status >= 0 ";
            $filter_data = array($this->data['code'], $lang_code);
        }
        $result_data = $this->common->select_edit($sql,$filter_data);

        $this->data['form_list'] = $result_data;
        // $this->data['form_list']['pic'] = ($this->data['form_list']['pic'] != '') ? $pic_path.$this->data['form_list']['pic'] : '';
        $this->data['form_list']['lang_code'] = $lang_code;

        $this->load->view('/cms/index/home_block_pic_edit.html',$this->data);
    }

    public function home_block_pic_edit_check()
    {
        $table_name = 'home_block';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
            // 'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );

        $unset_data = array('id','sort','old_sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);


        // 取得code
        $filter_data = array($id);
        $this->data['code'] = $this->common->get_data_f1('code','home_block','id = ?',$filter_data);

        // 圖檔上傳, 舊ce1方法
        $old_file= $this->common->get_data_f1('pic',$table_name,"id = '{$id}'");
        $upload_files['pic'] = [
            'files_elem_name' => 'pic',
            'files_tmp_name' => $_FILES["pic"]["tmp_name"],
            'pic_size' => isset($this->data['_pic_size_list']["home_block_pic"])? $this->data['_pic_size_list']["home_block_pic"] : $this->data['_pic_size_list']["default_md_pic"],
            'upload_folder' => 'home_block',
            'filename_prefix' => 'home_block',
            'ori_file' => $old_file
        ];         
        $res= $this->_upload_file_process($upload_files);
        if(!empty($res)){
            $input_data['pic'] = $res['pic'];
        }

        // muki_printr($result_data);exit;

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $res =$this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));


        if($this->data['code'] == 'logo'){
            // 修改資料
            $data = array(
                'filed_data' => array(
                    "content" =>  $result_data['file_name']
                ),
                'cond' => array(
                    'code' => 'HOME BLOCK'
                )
            );

            $this->common->command('update', 'system_conf', $data);
        }
        redirect($_SESSION['go_back_page']['url']);
    }

    //區塊橫幅列表-----------------------------------------------------------------------------------------------------------


	public function home_block_pic_list($home_block_id, $lang_code='', $page=1)
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 非主語系則改套用其他語系的資料id
        if($lang_code!= $this->data['_default_lang']){
            $code = $this->common->get_data_f1('code','home_block',"id={$home_block_id}");
            $home_block_id = $this->common->get_data_f1('id','home_block',"code='{$code}' AND language_code = '{$lang_code}' ");
        }

		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_index';
		$_SESSION['left_list_sub_class'] = 'home_block_list';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_topic = $this->common->get_data_f1('topic','home_block',"id={$home_block_id}");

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
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$home_block_id}/{$lang_code}";
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/home_block_pic_list_add/{$home_block_id}/{$lang_code}";

        $this->data['edit_info_pages_url'] = "/{$this->data['uri_first']}/home_block_edit/{$home_block_id}/{$lang_code}";

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/home_block_pic_list_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = 'home_block_picture';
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
        $sql = "SELECT home_block_picture.id, home_block_picture.home_block_id, home_block.code,
                        home_block_picture.title, home_block_picture.sub_title,
                       home_block_picture.pic_pc, home_block_picture.pic_mobile,
                       home_block_picture.url_link, home_block_picture.content, home_block_picture.sort_id,
                       home_block_picture.is_open_another, home_block_picture.status,
                       if(home_block_picture.modify_time != '0000-00-00 00:00:00', home_block_picture.modify_time, home_block_picture.create_time) AS modify_time
                FROM home_block
                    LEFT JOIN home_block_picture AS home_block_picture ON home_block.id = home_block_picture.home_block_id
                WHERE home_block.id = ? AND home_block.status >= 0 AND home_block_picture.status >= 0 ";
		$filter_data = array($home_block_id);

        if($this->data["status_sel"] != "") {
			$sql.= "AND home_block_picture.status = ? ";
            $filter_data[] = $this->data["status_sel"];
		}


        // 顯示資料
        if($lang_code!=''){
            $sql .= " AND home_block_picture.language_code = ? ";
            $filter_data[] = $lang_code;
        }

		$sql.= "ORDER BY home_block_picture.sort_id ";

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

            //圖片尺寸
            switch ($value['code']) {
                case 'index_banner':
                    $pic_size_pc = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                    $pic_size_mobile = $this->data['_phrase']['pic_size_list']['index_banner_mobile'];
                    break;
                default:
                    $pic_size_pc = $this->data['_phrase']['pic_size_list']['default_md_pic'];
                    $pic_size_mobile = '';
                    break;  

            }
            $value['pic_src_pc'] = ($value['pic_pc'] != '') ? "/assets/uploads/home_block/{$value['pic_pc']}" : '';
            $value['pic_src_mobile'] = ($value['pic_mobile'] != '') ? "/assets/uploads/home_block/{$value['pic_mobile']}" : '';            

			$return_data['table_list'][$key] = $value;
		}

		$this->data['table_list'] = $return_data['table_list'];
		$this->data['total_rows'] = $return_data['total_rows'];
		$this->data['total_page'] = $return_data['total_page'];

		// 定義每筆資料的操作連結
		foreach ($this->data['table_list'] as $key => $value) {
			$this->data['table_list'][$key]['edit_url'] =  "/{$this->data['uri_first']}/home_block_pic_list_edit/{$value['home_block_id']}/{$value['id']}";
			$this->data['table_list'][$key]['del_url'] =  "/{$this->data['uri_first']}/home_block_pic_list_del/{$value['id']}";
		}

		$this->load->view('/cms/index/home_block_pic_list.html',$this->data);
	}

	public function home_block_pic_list_add($home_block_id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

		$this->data['home_block_id'] = $home_block_id;
		$this->data['lang_code'] = $lang_code;

		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'home_block_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_topic = $this->common->get_data_f1('topic','home_block',"id={$home_block_id}");

        /**
		 * 定義頁面參數
		 *
		 * own_pages_title : 定義自身頁面標題
		 * check_pages_url : 定義處理頁面連結
		**/
        $this->data['own_pages_title'] = "新增{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/home_block_pic_list_add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','home_block_picture', "home_block_id = {$home_block_id} AND status >= 0");

        // 取得code
        $code = $this->common->get_data_f1('code','home_block',"id = {$home_block_id}");

        //圖片尺寸
        switch ($code) {
            case 'index_banner':
                $this->data['pic_size_pc'] = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                $this->data['pic_size_mobile'] = $this->data['_phrase']['pic_size_list']['index_banner_mobile'];
                break;             
            default:
                $this->data['pic_size_pc'] = $this->data['_phrase']['pic_size_list']['default_md_pic'];
                $this->data['pic_size_mobile'] = '';
                break;            
        }

        $this->load->view('/cms/index/home_block_pic_list_add.html',$this->data);
	}

	public function home_block_pic_list_add_check()
    {
    	// 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		$table_name = 'home_block_picture';
        $home_block_id = $post_data['home_block_id'];

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 資料排序
        $sort_radio = $post_data['sort'];               //排序類型
        $sort_value = $post_data['sort_value'];         //排序值
        $sort_id = $this->sort->sort_add_command($table_name,"home_block_id = {$home_block_id} AND status >= 0",$sort_radio,$sort_value);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','sort_value', 'pic_pc', 'pic_mobile');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 取得code
        $code = $this->common->get_data_f1('code','home_block',"id = {$home_block_id}");

        //圖片尺寸
        switch ($code) {
            case 'index_banner':
                $pic_size_pc = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                $pic_size_mobile = $this->data['_phrase']['pic_size_list']['index_banner_mobile'];
                break;
            default:
                $pic_size_pc = $this->data['_phrase']['pic_size_list']['default_md_pic'];
                $pic_size_mobile = $this->data['_phrase']['pic_size_list']['default_sm_pic'];
                break;                   
        }


        // 圖檔上傳, 舊ce1方法
        $upload_files['pic_pc'] = [
            'files_elem_name' => 'pic_pc',
            'files_tmp_name' => $_FILES["pic_pc"]["tmp_name"],
            'pic_size' => isset($pic_size_pc)? $pic_size_pc : $this->data['_pic_size_list']["default_md_pic"],
            'upload_folder' => 'home_block',
            'filename_prefix' => 'home_block',
            'ori_file' => ''
        ];         
        $upload_files['pic_mobile'] = [
            'files_elem_name' => 'pic_mobile',
            'files_tmp_name' => $_FILES["pic_mobile"]["tmp_name"],
            'pic_size' => isset($pic_size_mobile)? $pic_size_mobile : $this->data['_pic_size_list']["default_md_pic"],
            'upload_folder' => 'home_block',
            'filename_prefix' => 'home_block',
            'ori_file' => ''
        ];    
        $res= $this->_upload_file_process($upload_files);
        if(!empty($res)){
            $input_data = array_merge($input_data, $res);
        }

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $res= $this->common->command('insert',$table_name,$data,'cms_insert_after',array('INDEX_BANNER_ADD','新增首頁橫幅'));

        redirect($_SESSION['go_back_page']['url']);
    }

    public function home_block_pic_list_edit($home_block_id,$picture_id){
    	// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'home_block_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_topic = $this->common->get_data_f1('topic','home_block',"id={$home_block_id}");

        /**
		 * 定義頁面參數
		 *
		 * own_pages_title : 定義自身頁面標題
		 * check_pages_url : 定義處理頁面連結
		**/
        $this->data['own_pages_title'] = "修改{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/home_block_pic_list_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得code
        $code = $this->common->get_data_f1('code','home_block',"id = {$home_block_id}");

        //圖片尺寸
        switch ($code) {
            case 'index_banner':
                $this->data['pic_size_pc'] = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                $this->data['pic_size_mobile'] = $this->data['_phrase']['pic_size_list']['default_sm_pic'];
                break;

            default:
                $this->data['pic_size_pc'] = $this->data['_phrase']['pic_size_list']['default_md_pic'];
                $this->data['pic_size_mobile'] = $this->data['_phrase']['pic_size_list']['default_sm_pic'];
                break;

        }

        // 顯示資料
        $sql = "SELECT * FROM home_block_picture WHERE id = ? ";
        $filter_data = array($picture_id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $result_data['pic_pc'] = ($result_data['pic_pc'] != '') ? "/assets/uploads/home_block/{$result_data['pic_pc']}": '';

        if($this->data['pic_size_mobile'] != '') {
            $result_data['pic_mobile'] = ($result_data['pic_mobile'] != '') ? "/assets/uploads/home_block/{$result_data['pic_mobile']}": '';
        }

        $this->data['form_list'] = $result_data;

        $this->load->view('/cms/index/home_block_pic_list_edit.html',$this->data);
    }

    public function home_block_pic_list_edit_check()
    {
    	$table_name = 'home_block_picture';

    	// 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        $home_block_id = $post_data['home_block_id'];
        $id = $post_data['id'];

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit_command($table_name,"home_block_id = {$home_block_id} AND status > -2",$sort_radio,$old_sort,$new_sort);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','old_sort','sort_value', 'pic_pc', 'pic_mobile');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 取得code
        $code = $this->common->get_data_f1('code','home_block',"id = {$home_block_id}");

        //圖片尺寸
        switch ($code) {
            case 'index_banner':
                $pic_size_pc = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                $pic_size_mobile = $this->data['_phrase']['pic_size_list']['default_sm_pic'];
                break;

            default:
                $pic_size_pc = $this->data['_phrase']['pic_size_list']['default_md_pic'];
                $pic_size_mobile = $this->data['_phrase']['pic_size_list']['default_sm_pic'];
                break;

        }

        // 圖檔上傳, 舊ce1方法
        $upload_files['pic_pc'] = [
            'files_elem_name' => 'pic_pc',
            'files_tmp_name' => $_FILES["pic_pc"]["tmp_name"],
            'pic_size' => isset($pic_size_pc)? $pic_size_pc : $this->data['_pic_size_list']["default_md_pic"],
            'upload_folder' => 'home_block',
            'filename_prefix' => 'home_block',
            'ori_file' => $this->common->get_data_f1('pic_pc',$table_name,"id = '{$id}'")
        ];         
        $upload_files['pic_mobile'] = [
            'files_elem_name' => 'pic_mobile',
            'files_tmp_name' => $_FILES["pic_mobile"]["tmp_name"],
            'pic_size' => isset($pic_size_mobile)? $pic_size_mobile : $this->data['_pic_size_list']["default_md_pic"],
            'upload_folder' => 'home_block',
            'filename_prefix' => 'home_block',
            'ori_file' => $this->common->get_data_f1('pic_mobile',$table_name,"id = '{$id}'")
        ];    
        $res= $this->_upload_file_process($upload_files);
        if(!empty($res)){
            $input_data = array_merge($input_data, $res);
        }





        // // 取得圖片寬高設定與路徑
        // $pic_size_pc_detail = muki_getPicSize($pic_size_pc);
        // $pic_size_mobile_detail = muki_getPicSize($pic_size_mobile);

        // // 定義舊上傳資料
		// $old_file = $this->common->get_data_f1('pic_pc',$table_name,"id = '{$id}'");
		// $old_upload = ($old_file != '') ? "./assets/uploads/ori/".$old_file : '';

        // // 記錄上傳資料
        // $files_elem_name = 'pic_pc';                    	//上傳元素名稱
        // $files_tmp_name = $_FILES["pic_pc"]["tmp_name"];    //上傳檔案暫存檔名

        // /** 定義上傳設定
		//  * upload_path: 上傳路徑
		//  * file_name: 定義檔案名稱
		//  * allowed_types: 允許上傳檔類型
		//  * max_size: 檔案大小限制
		//  *
		// **/
		// $upload_config = array(
		// 	'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
		// 	'file_name' => "{$code}_".date("YmdHis".rand(1,999999)),
		// 	'allowed_types' => 'jpg|jpeg|png',
		// 	'max_size' => '102400000'
		// );

        // $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$old_upload,'1');

        // // 有上傳圖片才做圖片處理
        // if($result_data != '') {
        //     $input_data['pic_pc'] = $result_data['file_name'];

        //     // 刪除舊縮圖
        //     muki_file_del('./assets/uploads/'.$pic_size_pc.'/'.$old_file);

        //     // 做縮圖
        //     muki_ImageResize('assets/uploads/ori/'.$result_data['file_name'], 'assets/uploads/'.$pic_size_pc.'/'.$result_data['file_name'], $pic_size_pc_detail['width'], $pic_size_pc_detail['height'], 80);
        // }

        // // 定義舊上傳資料
		// $old_file = $this->common->get_data_f1('pic_mobile',$table_name,"id = '{$id}'");
		// $old_upload = ($old_file != '') ? "./assets/uploads/ori/".$old_file : '';

        // if(isset($_FILES["pic_mobile"])) {
        //     // 記錄上傳資料
        //     $files_elem_name = 'pic_mobile';                  		// 上傳元素名稱
        //     $files_tmp_name = $_FILES["pic_mobile"]["tmp_name"];    // 上傳檔案暫存檔名

        //     /** 定義上傳設定
		// 	 * upload_path: 上傳路徑
		// 	 * file_name: 定義檔案名稱
		// 	 * allowed_types: 允許上傳檔類型
		// 	 * max_size: 檔案大小限制
		// 	 *
		// 	**/
		// 	$upload_config = array(
		// 		'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
		// 		'file_name' => "{$code}_".date("YmdHis".rand(1,999999)),
		// 		'allowed_types' => 'jpg|jpeg|png',
		// 		'max_size' => '102400000'
		// 	);

        //     $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$old_upload,'1');

        //     // 有上傳圖片才做圖片處理
        //     if($result_data != '') {
        //         $input_data['pic_mobile'] = $result_data['file_name'];

        //         // 刪除舊縮圖
        //         muki_file_del('./assets/uploads/'.$pic_size_mobile.'/'.$old_file);

        //         // 做縮圖
        //         muki_ImageResize('assets/uploads/ori/'.$result_data['file_name'], 'assets/uploads/'.$pic_size_mobile.'/'.$result_data['file_name'], $pic_size_mobile_detail['width'], $pic_size_mobile_detail['height'], 80);
        //     }
        // }

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array('INDEX_BANNER_EDIT','修改首頁橫幅 ID: ('.$id.')'));

        redirect($_SESSION['go_back_page']['url']);
    }
    





    public function home_block_pic_list_del($picture_id)
    {
        // 定義資料表名稱
        $table_name = 'home_block_picture';

        // 不是陣列就轉為陣列
        if(!is_array($picture_id)) {
            $picture_id = array($picture_id);
        }

        // 取得banner圖
        $sql = "SELECT home_block.id AS home_block_id,home_block_picture.id AS picture_id,
                       home_block.code, home_block_picture.pic_pc, home_block_picture.pic_mobile
                FROM home_block AS home_block
                    LEFT JOIN home_block_picture AS home_block_picture ON home_block.id = home_block_picture.home_block_id
                WHERE home_block.status >= 0 AND home_block_picture.status >= 0 AND
                      home_block_picture.id in ? ";
        $filter_data = array($picture_id);
        $res = $this->common->get_data($sql,$filter_data);

        // 沒找到資料就回上一頁，反之刪除資料
        if($res['num_rows'] == 0) {
            redirect($_SESSION['go_back_page']['url']);
        } else {
            foreach ($res['result_data'] as $key => $value) {
                // 定義縮圖尺寸
                switch ($value['code']) {
                    case 'home_banner':
                        $pic_size_pc = $this->data['_phrase']['pic_size_list']['home_banner_pc'];
                        $pic_size_mobile = $this->data['_phrase']['pic_size_list']['home_banner_mobile'];
                        break;
                }

                // 定義圖片位置
                $del_file_data[] = "./assets/uploads/ori/{$value['pic_pc']}";
                $del_file_data[] = "./assets/uploads/home_block/{$value['pic_pc']}";

                if($value['pic_mobile'] != '') {
                    $del_file_data[] = "./assets/uploads/ori/{$value['pic_mobile']}";
                    $del_file_data[] = "./assets/uploads/home_block/{$value['pic_mobile']}";
                }

                // 不存在選單名稱就取得選單名稱
                if(!isset($menu_topic)) {
                    $menu_topic = $this->common->get_data_f1('topic','home_block',"id={$value['home_block_id']}");
                }

                $data = array(
                    'filed_data' => array(),
                    'cond' => array('id' => $value['picture_id'])
                );

                // 資料刪除
                $send_value = array('home_home_BANNER_DEL',"刪除{$menu_topic} ID: ({$value['picture_id']})",'resort_cond',array($table_name,'home_block_id',$value['home_block_id']),$del_file_data);
                $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
            }

            redirect($_SESSION['go_back_page']['url']);
        }
    }

    // 多選刪除處理
    public function home_block_pic_list_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->home_block_pic_list_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

/** ============================= 共用方法 ========================================== */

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
