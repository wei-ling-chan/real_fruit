<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_website extends CMS_Controller
{
	public function __construct() {
		parent::__construct();

		// 驗證是否有登入
		$this->is_login('cms/login');
	}

//LOGO設定-----------------------------------------------------------------------------------------------------------

	public function logo_set()
	{
		$_SESSION['left_list_main_class'] = 'cms_website';
		$_SESSION['left_list_sub_class'] = 'logo_set';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 顯示資料
		$this->data['logo'] = $this->common->get_data_f1('content','system_conf',"code = 'LOGO'");
		$this->data['logo'] = ($this->data['logo'] != '') ? "/assets/uploads/logo/{$this->data['logo']}" : '';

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
		$this->data["check_pages_url"] = "/{$this->data['uri_first']}/logo_set_check";

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		$this->load->view("/cms/website/logo_set.html",$this->data);
	}

	public function logo_set_check()
	{
		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

		// 定義圖片資料
		$logo = $this->common->get_data_f1('content','system_conf',"code = 'LOGO'");
		$logo = ($logo != '') ? "assets/uploads/logo/{$logo}" : '';

		// 記錄上傳資料
		$files_elem_name = 'logo';							// 上傳元素名稱
		$files_tmp_name = $_FILES["logo"]["tmp_name"];		// 上傳檔案暫存檔名

		/** 定義上傳設定
		 * upload_path: 上傳路徑
		 * file_name: 定義檔案名稱
		 * allowed_types: 允許上傳檔類型
		 * max_size: 檔案大小限制
		 *
		**/
		$upload_config = array(
			'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}",
			'file_name' => 'logo_'.date("YmdHis".rand(1,999999)),
			'allowed_types' => 'jpg|jpeg|png',
			'max_size' => '102400000'
		);

        // 處理檔案上傳
        $result_data =  muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$logo,'1');

        // 修改資料
        $data = array(
			'filed_data' => array(
				"content" =>  $result_data['file_name']
			),
			'cond' => array(
				'code' => 'LOGO'
			)
		);

		$this->common->command('update','system_conf',$data,'cms_update_after',array("{$menu_data['short_name']}","{$menu_data['short_topic']}"));

		redirect($_SESSION['go_back_page']['url']);
	}

//SEO設定-----------------------------------------------------------------------------------------------------------

	public function seo_set()
	{
		$_SESSION['left_list_main_class'] = 'cms_website';
		$_SESSION['left_list_sub_class'] = 'seo_set';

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
		$this->data["check_pages_url"] = "/{$this->data['uri_first']}/seo_set_check";

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 顯示資料
		$sql = "SELECT code, data_type, content FROM system_conf WHERE code = ? ";
		$filter_data = array('SEO_DATA');
		$res = $this->common->get_data($sql,$filter_data,'SINGLE');
		if($res['num_rows'] == 1) {
			$result_data = $res['result_data'];

			if($result_data['data_type'] == 'json') {
				$this->data['form_data'] = json_decode($result_data['content'], TRUE);
			} else {
				$this->data['form_data'] = $result_data['content'];
			}
		}

		$this->data['form_data']['og_image_url']= !empty($this->data['form_data']['og_image'])? 
			"/assets/uploads/ori/{$this->data['form_data']['og_image']}":'';

		$this->load->view("/cms/website/seo_set.html",$this->data);
	}

	public function seo_set_check()
	{
		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('analysis_code', 'body_content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		// 定義圖片資料
		$res = $this->common->get_data_f1('content','system_conf',"code = 'SEO_DATA'");
		$res = json_decode($res, TRUE);
		$og_image = $res['og_image'];
		// muki_printr($og_image);exit;
		$og_image_name = $og_image!='' ? $og_image: '';

		$og_image_url = ($og_image != '') ? "assets/uploads/ori/{$og_image}" : '';

		// 記錄上傳資料
		$files_elem_name = 'og_image';							// 上傳元素名稱
		$files_tmp_name = isset($_FILES["og_image"]["tmp_name"])? $_FILES["og_image"]["tmp_name"]:'';		// 上傳檔案暫存檔名

		if($files_tmp_name!='')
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
				'file_name' => 'og_image_'.date("YmdHis".rand(1,999999)),
				'allowed_types' => 'jpg|jpeg|png',
				'max_size' => '102400000'
			);

	        // 處理檔案上傳
	        $result_data =  muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$og_image_url,'1');
	        // 取出上傳檔案名稱
			$og_image_name= $result_data['file_name'];
		}

        // 整理輸入資料
        $append_data = array(
        	'og_image' => $og_image_name,
        	'meta_title' => $post_data['title'],
        	'modify_time' => date('Y-m-d H:i:s'),
			'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array();
        $input_data = muki_data_arrange($post_data, $append_data, $unset_data);

		// 修改資料
		$data = array(
			'filed_data' => array('content' => json_encode($input_data, JSON_UNESCAPED_UNICODE)),
			'cond' => array('code' => 'SEO_DATA')
		);

		$this->common->command('update','system_conf',$data,'cms_update_after',array("{$menu_data['short_name']}","{$menu_data['short_topic']}"));

		redirect($_SESSION['go_back_page']['url']);
	}

//SEO列表-----------------------------------------------------------------------------------------------------------

	public function seo_list($page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_website';
		$_SESSION['left_list_sub_class'] = 'seo_list';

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
		 * multiple_del_pages_url : 定義多選刪除連結
		 * ajax_table_name : 定義ajax要處理的資料表名稱
        **/
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/seo_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/seo_multiple_del/{$this->data['uri_second']}";
		$this->data['ajax_table_name'] = "seo";

        /**
		 * 定義狀態參數
		 *
		 * status_label : 定義處理狀態名稱
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];                  //定義狀態名稱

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
		$sql = "SELECT id, url,name, status,
					   IF(modify_time != '0000-00-00 00:00:00', modify_time, create_time) AS modify_time
				FROM seo
				WHERE 1 ";

		$filter_data = array();

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND (url like ? OR name like ?) ";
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
		$sql.= "ORDER BY modify_time ";

		// 定義分頁需要的變數
		$page_variable = array(
			'page' => $page,								//當前頁數
			'base_url' => $this->data['own_pages_url'],		//分頁URL
			'per_page' => 30,								//每頁顯示筆數
			'uri_segment' => 3,								//URI哪一段為頁數
			'num_links' => 3,								//頁碼前後連結頁數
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
			$value['edit_url'] = "/{$this->data['uri_first']}/seo_edit/{$value['id']}";
			$value['del_url'] = "/{$this->data['uri_first']}/seo_del/{$value['id']}";

			$this->data['table_list'][$key] = $value;
		}

		$this->load->view('/cms/website/seo_list.html',$this->data);
	}

	public function seo_add()
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_website';
		$_SESSION['left_list_sub_class'] = 'seo_list';

		// 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		/**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
		 * check_pages_url : 定義處理頁面連結
        **/
		$this->data['own_pages_title'] = "新增{$menu_topic}";																//定義自身頁面標題
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/seo_add_check";

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		$this->load->view('/cms/website/seo_add.html',$this->data);
	}

	public function seo_add_check()
	{
		$table_name = 'seo';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array('analysis_code', 'body_content');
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
        $input_data = muki_data_arrange($post_data,$append_data);

		// 新增資料
		$data = array(
			'filed_data' => $input_data,
			'cond' => array()
		);

		$this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));

		redirect($_SESSION['go_back_page']['url']);
	}

	public function seo_edit($id)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_website';
		$_SESSION['left_list_sub_class'] = 'seo_list';

		// 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		/**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
		 * check_pages_url : 定義處理頁面連結
        **/
		$this->data['own_pages_title'] = "修改{$menu_topic}";
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/seo_edit_check";

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 顯示資料
		$sql = "SELECT * FROM seo WHERE id = ? ";
		$filter_data = array($id);
		$result_data = $this->common->select_edit($sql,$filter_data);
		$this->data['form_list'] = $result_data;

		$this->load->view('/cms/website/seo_edit.html',$this->data);
	}

	public function seo_edit_check()
	{
		$table_name = 'seo';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array('analysis_code', 'body_content');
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

	public function seo_del($id)
	{
		$table_name = 'seo';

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
    public function seo_multiple_del($page_name)
    {
    	// 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->seo_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

//網站資訊-----------------------------------------------------------------------------------------------------------

	public function website_info()
	{
		$_SESSION['left_list_main_class'] = 'cms_website';
		$_SESSION['left_list_sub_class'] = 'website_info';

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
		$this->data["check_pages_url"] = "/{$this->data['uri_first']}/website_info_check";

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 顯示資料
		$sql = "SELECT code, data_type, content FROM system_conf WHERE code LIKE 'WEBSITE_INFO'";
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

		$this->load->view("/cms/website/website_info.html",$this->data);
	}

	public function website_info_check()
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

		$this->common->command('update','system_conf',$data,'cms_update_after',array("{$menu_data['short_name']}_SET","{$menu_data['short_topic']}設定"));

		redirect($_SESSION['go_back_page']['url']);
	}
//keyword設定-----------------------------------------------------------------------------------------------------------
    public function keyword_list($page = 1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class']  = 'keyword_list';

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



        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * add_pages_url : 定義新增連結
         * multiple_del_pages_url : 定義多選刪除連結
         * ajax_table_name : 定義ajax要處理的資料表名稱
         **/
        $this->data['own_pages_url']          = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url']          = "/{$this->data['uri_first']}/keyword_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/keyword_multiple_del/{$this->data['uri_second']}";
        $this->data['category_pages_url'] = "/{$this->data['uri_first']}/keyword_category/";
        $this->data['ajax_table_name']        = "keyword";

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
        $search_data = array('keyword' => '', 'category_sel' => '', 'start_date' => '', 'end_date' => '', 'status_sel' => '');
        $this->data  = $this->search_session->initSearch($search_data, $this->data, $post_data);

        // 定義資料庫搜尋
        $sql = "SELECT id,title, status,sort_id,
                IF(modify_time != '0000-00-00 00:00:00', modify_time, create_time) AS modify_time
                FROM keyword as a
                WHERE a.`status` > -2 ";

        $filter_data = array();

        // 定義關鍵字搜尋
        if ($this->data["keyword"] != "") {
            $sql .= "AND (a.title like ?) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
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
            'uri_segment' => 3, //URI哪一段為頁數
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
            $value['edit_url'] = "/{$this->data['uri_first']}/keyword_edit/{$value['id']}";
            $value['del_url']  = "/{$this->data['uri_first']}/keyword_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/website/keyword_list.html', $this->data);
    }
    public function keyword_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class'] = 'keyword_list';

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
         **/
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                                //定義自身頁面標題
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/keyword_add_check";

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1', 'keyword');

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $this->load->view('/cms/website/keyword_add.html', $this->data);
    }

    public function keyword_add_check()
    {
        $table_name = 'keyword';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
        if (isset($_POST['content'])) {
            $post_data['content'] = $_POST['content'];
        }
        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];
        // 資料排序
        $sort_radio = $post_data['sort']; // 排序類型
        $sort_value = $post_data['sort_value']; // 排序值
        $sort_id = $this->sort->sort_add_command($table_name, ' status > -2', $sort_radio, $sort_value);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id', 'sort', 'sort_value', 'old_sort');
        $input_data = muki_data_arrange($post_data, $append_data, $unset_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $this->common->command('insert', $table_name, $data, 'cms_insert_after', array("{$menu_data['short_name']}_ADD", "新增{$menu_data['short_topic']}"));

        redirect($_SESSION['go_back_page']['url']);
    }

    public function keyword_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class'] = 'keyword_list';

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
         **/
        $this->data['own_pages_title'] = "修改{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/keyword_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM keyword WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql, $filter_data);
        $this->data['form_list'] = $result_data;

        $this->load->view('/cms/website/keyword_edit.html', $this->data);
    }

    public function keyword_edit_check()
    {
        $table_name = 'keyword';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
        if (isset($_POST['content'])) {
            $post_data['content'] = $_POST['content'];
        }
        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit_command($table_name, ' status > -2', $sort_radio, $old_sort, $new_sort);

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

        $this->common->command('update', $table_name, $data, 'cms_update_after', array("{$menu_data['short_name']}_EDIT", "修改{$menu_data['short_topic']} ID: ({$id})"));

        redirect($_SESSION['go_back_page']['url']);
    }
    public function keyword_del($id)
    {
        $table_name = 'keyword';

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
        $sql         = "SELECT * FROM {$table_name} WHERE id IN ? ";
        $filter_data = array($id);
        $res         = $this->common->get_data($sql, $filter_data);

        foreach ($res['result_data'] as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value['id'])
            );
            // 定義刪除檔案路徑
            $del_file_path = array(
                ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$value['keyword_pic']}",
                ".{$this->data['_upload_path']}/{$this->data['_pic_size_list']['keyword_pic']}/{$value['keyword_pic']}",
            );

            // 資料刪除
            $send_value = array("{$menu_data['short_name']}_DEL", "刪除{$menu_data['short_topic']} ID: ({$value['id']})", '', array(), $del_file_path);
            $this->common->command('delete', $table_name, $data, 'cms_delete_after', $send_value);
        }
        $this->sort->resort_command($table_name, 'status>-2');
        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function keyword_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->keyword_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

//收信資訊-----------------------------------------------------------------------------------------------------------

	public function receiving_info()
	{
		$_SESSION['left_list_main_class'] = 'cms_website';
		$_SESSION['left_list_sub_class'] = 'receiving_info';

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
		$this->data["check_pages_url"] = "/{$this->data['uri_first']}/receiving_info_check";

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 顯示資料
		$sql = "SELECT code, data_type, content FROM system_conf WHERE code LIKE 'RECEIVING_INFO'";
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

		$this->load->view("/cms/website/receiving_info.html",$this->data);
	}

	public function receiving_info_check()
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

		$this->common->command('update','system_conf',$data,'cms_update_after',array("{$menu_data['short_name']}_SET","{$menu_data['short_topic']}設定"));

		redirect($_SESSION['go_back_page']['url']);
	}

	//運費地點列表-----------------------------------------------------------------------------------------------------------

    public function freight_location_list($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class'] = 'freight_location_list';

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
        $this->data['add_pages_url'] = ($_SESSION['admin_info']['competence'] == 1) ? "/{$this->data['uri_first']}/freight_location_add/" : '';
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/freight_location_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "freight_location";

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
        $sql = "SELECT id, topic, sort_id, status, IF(modify_time != '0000-00-00 00:00:00', modify_time, create_time) AS modify_time
                FROM freight_location
                WHERE 1 ";
        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (topic LIKE ? ) ";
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
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/freight_location_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/freight_location_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/website/freight_location_list.html',$this->data);
    }

    public function freight_location_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class'] = 'freight_location_list';

        //權限判斷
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
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/freight_location_add_check';

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 公司權限才可進入，反之返回上一頁
        if($_SESSION['admin_info']['competence'] == 1) {
            // 取得麵包屑
            $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

            // 取得最大排序
            $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','freight_location');

            $this->load->view('/cms/website/freight_location_add.html',$this->data);
        } else {
            $_SESSION['SYSTEM_CODE'] = '0';
            $_SESSION['SYSTEM_MESSAGE'] = '違法操作不得使用!';
            $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));     //設定一次性SESSION

            redirect($_SESSION['go_back_page']['url']);
        }
    }

    public function freight_location_add_check()
    {
        $table_name = 'freight_location';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        /**
         * 定義狀態參數
         *
         * temperature_level_label : 定義溫層名稱
        **/
        $temperature_level_label = $this->data['_phrase']['temperature_level'];

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add('freight_location',$sort_radio,$sort_value);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 新增運費地點資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        // 開啟資料庫交易
        $this->db->trans_start();

        $res = $this->common->command('insert',$table_name,$data);
        $freight_location_id = $res['value'];

        // 取得產品資訊
        $product_info = $this->common->get_system_conf('PRODUCT_INFO');

        // 紀錄溫層是否開啟
        $temperature_level_status = $product_info['temperature_level_status'];

        // 整理運費級距欄位資料
        $freight_class_interval_filed_data = array();
        foreach ($temperature_level_label as $key => $value) {
            // 定義狀態，溫層功能關閉時將冷藏、冷凍的運費級距資料設定為關閉
            $status = 1;
            if($temperature_level_status == 0 AND $key > 1) {
                $status = 0;
            }

            // 第一筆運費
            $freight_class_interval_filed_data[] = array(
                'freight_location_id' => $freight_location_id,
                'temperature_level' => $key,
                'start_achieve_price' => 0,
                'end_achieve_price' => 0,
                'freight' => 0,
                'sort_id' => 1,
                'status' => $status,
                'modifier' => $_SESSION['admin_info']['account'],
                'create_time' => date('Y-m-d H:i:s')
            );

            // 最後一筆運費，為所有運費最大值
            $freight_class_interval_filed_data[] = array(
                'freight_location_id' => $freight_location_id,
                'temperature_level' => $key,
                'start_achieve_price' => 1,
                'end_achieve_price' => 1000000000,
                'freight' => 0,
                'sort_id' => 2,
                'status' => $status,
                'modifier' => $_SESSION['admin_info']['account'],
                'create_time' => date('Y-m-d H:i:s')
            );
        }

        // 新增運費級距資料
        $data = array(
            'filed_data' => $freight_class_interval_filed_data,
            'cond' => array()
        );

        $this->common->command('insert_batch', 'freight_class_interval', $data, 'cms_insert_batch_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));

        // 執行資料庫交易
        $this->db->trans_complete();

        redirect($_SESSION['go_back_page']['url']);
    }

    public function freight_location_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class'] = 'freight_location_list';

        //權限判斷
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
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/freight_location_edit_check';

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM freight_location WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['freight_location_data'] = $result_data;

        $this->data['freight_class_interval_data'] = array();
        $sql = "SELECT freight_class_interval.id, freight_class_interval.freight_location_id, freight_class_interval.temperature_level,
                       freight_class_interval.start_achieve_price, freight_class_interval.end_achieve_price,
                       freight_class_interval.freight, freight_class_interval.sort_id, freight_class_interval.status
                FROM freight_location AS freight_location
                    LEFT JOIN freight_class_interval AS freight_class_interval ON freight_location.id = freight_class_interval.freight_location_id
                WHERE freight_location.id = ? AND freight_location.status = 1 AND freight_class_interval.status = 1
                ORDER BY freight_class_interval.temperature_level, freight_class_interval.sort_id ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql, $filter_data);

        if($res['num_rows'] > 0) {
            // 取得產品資訊
            $product_info = $this->common->get_system_conf('PRODUCT_INFO');

            // 紀錄溫層是否開啟
            $temperature_level_status = $product_info['temperature_level_status'];

            foreach ($res['result_data'] as $key => $value) {
                // 整理各金額資料
                $value['start_achieve_price']+= 0;
                $value['end_achieve_price']+= 0;
                $value['freight']+= 0;

                // 紀錄運費級距資料
                if(!isset($this->data['freight_class_interval_data'][$value['temperature_level']])) {
                    // 定義溫層開關時不同的標題名稱
                    if($temperature_level_status == 0) {
                        $topic = '運費列表';
                    } else {
                        $topic = "{$this->data['_phrase']['temperature_level'][$value['temperature_level']]}運費列表";
                    }

                    $this->data['freight_class_interval_data'][$value['temperature_level']] = array(
                        'topic' => $topic,
                        'detail_data' => array()
                    );
                }

                $this->data['freight_class_interval_data'][$value['temperature_level']]['detail_data'][] = $value;

            }
        }

        $this->load->view('/cms/website/freight_location_edit.html',$this->data);
    }

    public function freight_location_edit_check()
    {
        $table_name = 'freight_location';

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
        $sort_id = $this->sort->sort_edit($table_name,$sort_radio,$old_sort,$new_sort);

        // 整理輸入資料
        $id = $post_data['id'];
        $freight_class_interval = $post_data['freight_class_interval'];
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id', 'sort', 'old_sort', 'sort_value', 'freight_class_interval');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        // 開啟資料庫交易
        $this->db->trans_start();

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        if($freight_class_interval) {
            // 定義運費級距欄位資料
            $freight_class_interval_filed_data = array();

            // 定義運費級距刪除ID集合資料
            $freight_class_interval_delete_ids = array();

            foreach ($freight_class_interval as $key => $value) {
                if($value['is_del'] == 1) {
                    // 紀錄要刪除ID
                    $freight_class_interval_delete_ids[] = $value['id'];

                    // 跳過不處理要刪除的資料
                    continue;
                }

                // 將順序重排
                if(!isset($sort_ids[$value['temperature_level']])) {
                    $sort_ids[$value['temperature_level']] = 1;
                }

                // 整理運費級距欄位資料
                $append_data = array(
                    'sort_id' => $sort_ids[$value['temperature_level']]++,
                    'status' => 1,
                    'modifier' => $_SESSION['admin_info']['account']
                );
                $unset_data = array('is_del');
                $freight_class_interval_filed_data[] = muki_data_arrange($value, $append_data, $unset_data);
            }

            // 運費級距刪除ID集合資料有值的話，就將資料刪除
            if($freight_class_interval_delete_ids) {
                foreach ($freight_class_interval_delete_ids as $delete_key => $delete_value) {
                    $data = array(
                        'filed_data' => array(),
                        'cond' => array('id' => $delete_value)
                    );

                    $this->common->command('delete', 'freight_class_interval', $data);
                }
            }

            // 運費級距欄位資料有值的話，就將做資料編輯
            if($freight_class_interval_filed_data) {
                $data = array(
                    'filed_data' => $freight_class_interval_filed_data,
                    'cond' => 'id'
                );

                $this->common->command('insert_on_duplicate_update_batch', 'freight_class_interval', $data);
            }
        }

        // 執行資料庫交易
        $this->db->trans_complete();

        redirect($_SESSION['go_back_page']['url']);
    }

    public function freight_location_del($id)
    {
        $table_name = 'freight_location';

        if($id == ''){
            redirect($_SESSION['go_back_page']['url']);
        }

        // 非公司權限返回上一頁
        if($_SESSION['admin_info']['competence'] == 0) {
            $_SESSION['SYSTEM_CODE'] = '0';
            $_SESSION['SYSTEM_MESSAGE'] = '違法操作不得使用!';
            $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));     //設定一次性SESSION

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
            $send_value = array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})",'resort',array($table_name));
            $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function freight_location_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->freight_location_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

}
