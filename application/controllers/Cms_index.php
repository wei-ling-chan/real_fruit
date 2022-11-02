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

	public function index_block_list($page=1)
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
        switch ($this->data['code']) {
            case 'logo':
                $pic_size = '';
                $this->data['pic_size'] = $pic_size;
                $pic_path = '/assets/uploads/logo/';
                break;

            case 'favicon':
                $pic_size = '';
                $this->data['pic_size'] = $pic_size;
                $pic_path = '/assets/uploads/logo/';
                break;

            case 'mobile_logo':
                $pic_size = '';
                $this->data['pic_size'] = $pic_size;
                $pic_path = '/assets/uploads/logo/';
                break;

            case 'web_logo':
                $pic_size = '';
                $this->data['pic_size'] = $pic_size;
                $pic_path = '/assets/uploads/logo/';
                break;
            case 'footer_logo':
                $pic_size = '';
                $this->data['pic_size'] = $pic_size;
                $pic_path = '/assets/uploads/logo/';
                break;

        }


        // 顯示資料
        $sql = "SELECT * FROM index_block WHERE id = ? AND status >= 0 ";
        $filter_data = array($index_block_id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;
        $this->data['form_list']['pic'] = ($this->data['form_list']['pic'] != '') ? $pic_path.$this->data['form_list']['pic'] : '';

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

        // 定義舊上傳資料
        $old_file = $this->common->get_data_f1('pic',$table_name,"id = '{$id}'");
        $old_upload = ($old_file != '') ? "./assets/uploads/logo/".$old_file : '';

        // 記錄上傳資料
        $files_elem_name = 'pic';         					// 上傳元素名稱
        $files_tmp_name = $_FILES["pic"]["tmp_name"];       // 上傳檔案暫存檔名

        /** 定義上傳設定
		 * upload_path: 上傳路徑
		 * file_name: 定義檔案名稱
		 * allowed_types: 允許上傳檔類型
		 * max_size: 檔案大小限制
		 *
		**/
        switch ($this->data['code']) {
            case 'logo':
                $upload_config = array(
                    'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}",
                    'file_name' => 'website_logo_'.date("YmdHis".rand(1,999999)),
                    'allowed_types' => 'jpg|jpeg|png',
                    'max_size' => '102400000'
                );
                break;

            case 'favicon':
                $upload_config = array(
                    'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}",
                    'file_name' => 'website_favicon_'.date("YmdHis".rand(1,999999)),
                    'allowed_types' => 'jpg|jpeg|png',
                    'max_size' => '102400000'
                );
                break;

            case 'mobile_logo':
                $upload_config = array(
                    'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}",
                    'file_name' => 'website_mobile_logo_' . date("YmdHis" . rand(1, 999999)),
                    'allowed_types' => 'jpg|jpeg|png',
                    'max_size' => '102400000'
                );
                break;

            case 'web_logo':
                $upload_config = array(
                    'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}",
                    'file_name' => 'website_web_logo_' . date("YmdHis" . rand(1, 999999)),
                    'allowed_types' => 'jpg|jpeg|png',
                    'max_size' => '102400000'
                );
                break;
            case 'footer_logo':
                $upload_config = array(
                    'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}",
                    'file_name' => 'website_footer_logo_' . date("YmdHis" . rand(1, 999999)),
                    'allowed_types' => 'jpg|jpeg|png',
                    'max_size' => '102400000'
                );
                break;


        }

        $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$old_upload,'1');

        if($result_data != '') {
            $input_data['pic'] = $result_data['file_name'];
        }

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        if($this->data['code'] == 'logo'){
            // 修改資料
            $data = array(
                'filed_data' => array(
                    "content" =>  $result_data['file_name']
                ),
                'cond' => array(
                    'code' => 'LOGO'
                )
            );

            $this->common->command('update', 'system_conf', $data);
        }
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
                       index_block_picture.url_link, index_block_picture.sort_id,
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
        }

        $this->load->view('/cms/index/index_block_pic_list_add.html',$this->data);
	}

	public function index_block_pic_list_add_check()
    {
    	// 輸入資料做XSS處理
        $not_xss_clean_data = array();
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

    //BANNER列表-----------------------------------------------------------------------------------------------------------
    //首頁橫幅管理入口
    public function banner_portal($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class']   = 'cms_index';
        $_SESSION['left_list_sub_class']    = 'banner_portal';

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
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/banner_list_add/";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/banner_list_multiple_del/{$this->data['uri_second']}";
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
        $search_data = array('keyword' => '','status_sel' => '' , 'start_time' =>'', 'end_time' => '' );

        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        $sql = "SELECT COUNT(*) AS totle FROM banner_list WHERE status = 1 ";
        $filter_data = array();
        $res = $this->common->get_data($sql, $filter_data, "SINGLE");
        $banner_totle = $res['result_data']['totle'];

        $this->data['table_list'] = array(

            'img' => array(
                'name' => '多圖輪播',
                'banner_type' => 1,
                'btn_str' => '編輯('. $banner_totle.')',
                'edit_url' => '/cms_index/banner_list'
            ),
            'mp4' => array(
                'name' => '影片',
                'banner_type' => 2,
                'btn_str' => '編輯',
                'edit_url' => '/cms_index/banner_file_edit'
            )
        );

        // $this->data['SystemSetting'] = SystemSetting::find(1);
        $filter_data = array(1);
        $this->data['banner_type'] = $this->common->get_data_f1('banner_type', 'banner_video', 'id = ?', $filter_data);

        $this->load->view('/cms/index/banner_portal.html',$this->data);
    }


    public function banner_list($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'banner_list';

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/banner_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/banner_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "banner_list";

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
        $search_data = array('keyword'=>'', 'status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT *
                FROM banner_list
                WHERE `status` >-2 ";
        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (url_link LIKE ? ) ";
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
            $value['edit_url'] = "/{$this->data['uri_first']}/banner_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/banner_del/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/banner_del/{$value['id']}";

            // 定義圖片路徑
            $value['pic_pc_src'] = ($value['pic_pc'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/{$value['pic_pc']}" : '';

            $this->data['table_list'][$key] = $value;
            //頁面分類
            $this->data['table_list'][$key]['type_name']= $this->data['_phrase']['banner_type'][$value['type']];

        }

        $this->load->view('/cms/index/banner_list.html',$this->data);
    }

    public function banner_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'banner_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                             //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/banner_add_check';                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['index_banner_pc'];
        $this->data['pic_size_mobile'] = $this->data['_pic_size_list']['index_banner_mobile'];

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','banner_list', ' `status` > -2');

        // 取得頁面類別
        $this->data['banner_type'] =  $this->data['_phrase']['banner_type']; 
// muki_printr($this->data['banner_type'] );exit;

        $this->load->view('/cms/index/banner_add.html',$this->data);
    }

    public function banner_add_check()
    {
        $table_name = 'banner_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];


        if (isset($_FILES["pic_pc"]["tmp_name"])){

            // 記錄上傳資料
            $files_elem_name = 'pic_pc';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_pc"]["tmp_name"];                   //上傳檔案暫存檔名

            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
            **/
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                'file_name' => 'banner_list_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => 'jpg|jpeg|png',
                'max_size' => '102400000',
            );

            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

            // 有上傳圖片才做圖片處理
            if($result_data != '') {
                // 取得圖片寬高設定
                $size_name = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                $pic_data = muki_getPicSize($size_name);

                // 定議原檔路徑
                $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

                // 定義存檔路徑
                $save_path = ".{$this->data['_upload_path']}/{$size_name}";

                // 判斷資料夾是否存在，不存在就建立
                $this->load->helper('file');
                muki_produced_dir($save_path);

                // 做縮圖
                muki_ImageResize("{$ori_path}/{$result_data['file_name']}", "{$save_path}/{$result_data['file_name']}", $pic_data['width'], $pic_data['height'], 80);
            }
        }

        if (isset($_FILES["pic_pc2"]["tmp_name"])){

            // 記錄上傳資料
            $files_elem_name = 'pic_pc2';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_pc2"]["tmp_name"];                   //上傳檔案暫存檔名

            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
            **/
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                'file_name' => 'banner_list_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => 'jpg|jpeg|png',
                'max_size' => '102400000',
            );

            $result_data2 = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

            // 有上傳圖片才做圖片處理
            if($result_data2 != '') {
                // 取得圖片寬高設定
                $size_name = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                $pic_data = muki_getPicSize($size_name);

                // 定議原檔路徑
                $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

                // 定義存檔路徑
                $save_path = ".{$this->data['_upload_path']}/{$size_name}";

                // 判斷資料夾是否存在，不存在就建立
                $this->load->helper('file');
                muki_produced_dir($save_path);

                // 做縮圖
                muki_ImageResize("{$ori_path}/{$result_data2['file_name']}", "{$save_path}/{$result_data2['file_name']}", $pic_data['width'], $pic_data['height'], 80);
            }
        }

        // 記錄上傳資料  (手機版)
        if (isset($_FILES["pic_mobile"])){
            $files_elem_name = 'pic_mobile';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_mobile"]["tmp_name"];                   //上傳檔案暫存檔名

            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
            **/
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                'file_name' => 'banner_list_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => 'jpg|jpeg|png',
                'max_size' => '102400000',
            );

            $result_data_mobile = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

            // 有上傳圖片才做圖片處理
            if($result_data_mobile != '') {
                // 取得圖片寬高設定
                $size_name = $this->data['_phrase']['pic_size_list']['index_banner_mobile'];
                $pic_data = muki_getPicSize($size_name);

                // 定議原檔路徑
                $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

                // 定義存檔路徑
                $save_path = ".{$this->data['_upload_path']}/{$size_name}";

                // 判斷資料夾是否存在，不存在就建立
                $this->load->helper('file');
                muki_produced_dir($save_path);

                // 做縮圖
                muki_ImageResize("{$ori_path}/{$result_data_mobile['file_name']}", "{$save_path}/{$result_data_mobile['file_name']}", $pic_data['width'], $pic_data['height'], 80);
            }
        }

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add('banner_list',$sort_radio,$sort_value);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'pic_pc' => isset($result_data['file_name']) ? $result_data['file_name'] : '',
            'pic_pc2' => isset($result_data2['file_name']) ? $result_data2['file_name'] : '',            
            'pic_mobile' => (isset($result_data_mobile['file_name']) ? $result_data_mobile['file_name'] : ''),
            'is_open_another' => isset($post_data['is_open_another']) ? $post_data['is_open_another'] : 0,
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

        $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function banner_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'banner_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}";                                                                 //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/banner_edit_check';                 //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['index_banner_pc'];
        $this->data['pic_size_mobile'] = $this->data['_pic_size_list']['index_banner_mobile'];

        // 顯示資料
        $sql = "SELECT * FROM banner_list WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        // 定義圖片路徑
        $this->data['form_list']['pic_pc_src'] = ($this->data['form_list']['pic_pc'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/{$this->data['form_list']['pic_pc']}" : '';
        $this->data['form_list']['pic_pc2_src'] = ($this->data['form_list']['pic_pc2'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/{$this->data['form_list']['pic_pc2']}" : '';        
        $this->data['form_list']['pic_mobile_src'] = ($this->data['form_list']['pic_mobile'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_mobile']}/{$this->data['form_list']['pic_mobile']}" : '';

        // 取得頁面類別
        $this->data['banner_type'] =  $this->data['_phrase']['banner_type'];         

        $this->load->view('/cms/index/banner_edit.html',$this->data);
    }

    public function banner_edit_check()
    {
        $table_name = 'banner_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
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
        $append_data = array(
            'sort_id' => $sort_id,
            'is_open_another' => isset($post_data['is_open_another']) ? $post_data['is_open_another'] : 0,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','old_sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);


        if (isset($_FILES["pic_pc"]["tmp_name"])){

            // 定義舊上傳資料
            $filter_data = array($id);
            $old_file = $this->common->get_data_f1('pic_pc',$table_name,'id = ? ',$filter_data);
            $ori_file_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file}";

            // 記錄上傳資料
            $files_elem_name = 'pic_pc';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_pc"]["tmp_name"];                   //上傳檔案暫存檔名

            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
            **/
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                'file_name' => 'banner_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => 'jpg|jpeg|png',
                'max_size' => '102400000',
            );

            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$ori_file_path,1);

            // 有上傳圖片才做圖片處理
            if($result_data != '') {
                // 取得圖片寬高設定
                $size_name = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                $pic_data = muki_getPicSize($size_name);

                $input_data['pic_pc'] = $result_data['file_name'];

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
        }

        if (isset($_FILES["pic_pc2"]["tmp_name"])){

            // 定義舊上傳資料
            $filter_data = array($id);
            $old_file = $this->common->get_data_f1('pic_pc2',$table_name,'id = ? ',$filter_data);
            $ori_file_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file}";

            // 記錄上傳資料
            $files_elem_name = 'pic_pc2';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_pc2"]["tmp_name"];                   //上傳檔案暫存檔名

            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
            **/
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                'file_name' => 'banner_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => 'jpg|jpeg|png',
                'max_size' => '102400000',
            );

            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$ori_file_path,1);

            // 有上傳圖片才做圖片處理
            if($result_data != '') {
                // 取得圖片寬高設定
                $size_name = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
                $pic_data = muki_getPicSize($size_name);

                $input_data['pic_pc2'] = $result_data['file_name'];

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
        }

        if (isset($_FILES["mobile_pic1"])){
            // 定義舊上傳資料 （手機版圖片）
            $filter_data = array($id);
            $old_file = $this->common->get_data_f1('mobile_pic1',$table_name,'id = ? ',$filter_data);
            $ori_file_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file}";

            // 記錄上傳資料
            $files_elem_name = 'mobile_pic1';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["mobile_pic1"]["tmp_name"];                   //上傳檔案暫存檔名

            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
            **/
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                'file_name' => 'banner_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => 'jpg|jpeg|png',
                'max_size' => '102400000',
            );

            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$ori_file_path,1);

            // 有上傳圖片才做圖片處理
            if($result_data != '') {
                // 取得圖片寬高設定
                $size_name = $this->data['_phrase']['pic_size_list']['index_banner_mobile'];
                $pic_data = muki_getPicSize($size_name);

                $input_data['mobile_pic1'] = $result_data['file_name'];

                // 定議原檔路徑
                $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

                // 定義存檔路徑
                $save_path = ".{$this->data['_upload_path']}/{$size_name}";

                // 刪除舊縮圖
                muki_file_del("{$save_path}/{$old_file}");

                // 做縮圖
                muki_ImageResize("{$ori_path}/{$result_data['file_name']}", "{$save_path}/{$result_data['file_name']}", $pic_data['width'], $pic_data['height'], 80);
            }
        }

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_CATEGORY_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        $this->sort->resort_command($table_name, ' `status` >-2');

        //整理順序
        redirect($_SESSION['go_back_page']['url']);
    }


    public function banner_del($id)
    {
        $table_name = 'banner_list';
        $table_sub_name = 'banner_list';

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
                'filed_data' => array('status'=>'-2'),
                'cond' => array('id' => $value)
            );

            // 資料刪除並重新排序且刪除相應檔案
            $send_value = array("{$menu_data['short_name']}_CATEGORY_DEL","刪除{$menu_data['short_topic']} ID: ({$value})");
            $this->common->command('update',$table_name,$data,'cms_delete_after',$send_value);
        }
        $this->sort->resort_command($table_name, ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function banner_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->banner_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    public function banner_file_edit()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'banner_list';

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
        $this->data['own_pages_title'] = "修改影片";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/banner_file_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM banner_video WHERE 1 ";
        $filter_data = array();
        $res = $this->common->get_data($sql, $filter_data, "SINGLE");
        $this->data['form_list'] = $res['result_data'];

        $this->load->view('/cms/index/banner_file_edit.html', $this->data);
    }

    public function banner_file_edit_check()
    {
        $table_name = 'banner_video';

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

        // 記錄上傳資料
        $files_elem_name = 'banner_file';                                       //上傳元素名稱
        $files_tmp_name = $_FILES["banner_file"]["tmp_name"];                   //上傳檔案暫存檔名

        //有上傳檔案
        if (!empty($files_tmp_name)) {

            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
             **/

            // 定義存檔路徑
            $save_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";

            // 判斷資料夾是否存在，不存在就建立
            $this->load->helper('file');
            muki_produced_dir($save_path);

            if (isset($post_data['file_name']) && !empty($post_data['file_name'])) {

                $file_name = $post_data['file_name'];
            } else {
                $file_name = 'banner_file' . date("YmdHis" . rand(1, 999));
            }

            $upload_config = array(
                'upload_path' => $save_path,
                'file_name' => $file_name,
                'allowed_types' => '*',
                'max_size' => '102400000',
            );

            $filter_data = array(1);
            $video_name = $this->common->get_data_f1('video_file', 'banner_video', 'id = ?', $filter_data);
            $video_name = isset($video_name)?$save_path.'/'. $video_name:'';
            $result_data = muki_files_upload($files_elem_name, $files_tmp_name, $upload_config, $video_name, '1');
        }
        // 修改資料
        $data = array(
            'filed_data' => array(
                "video_file"=>isset($result_data)? $result_data['file_name']:'',
                "video_file_topic" => $post_data['banner_file_topic'],
                'modifier' => $_SESSION['admin_info']['account'],
                'modify_time' => date('Y-m-d H:i:s')
            ),
            'cond' => array('id' => 1)
        );

        $this->common->command('update', $table_name, $data);


        redirect($_SESSION['go_back_page']['url']);
    }

    public function inbanner_list($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'inbanner_list';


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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/inbanner_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/inbanner_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "inbanner_list";

        /**
         * 定義狀態參數
         *
         * status_label : 定義處理狀態名稱
        **/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        // 定義頁面
        $this->data['banner_type'] = $this->data['_phrase']['banner_type'];

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword'=>'', 'status_sel' => '','type'=>'');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT *
                FROM inbanner_list
                WHERE `status` >-2 ";
        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (url_link LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

                // 定義狀態搜尋
        if($this->data["type"] != "") {
            $sql.= "AND type = ? ";
            $filter_data[] = $this->data["type"];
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
            $value['edit_url'] = "/{$this->data['uri_first']}/inbanner_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/inbanner_del/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/inbanner_del/{$value['id']}";

            // 定義圖片路徑
            $value['pic_pc_src'] = ($value['pic_pc'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/{$value['pic_pc']}" : '';

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/index/inbanner_list.html',$this->data);
    }

    public function inbanner_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'inbanner_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 定義頁面
        $this->data['banner_type'] = $this->data['_phrase']['banner_type'];

        // muki_printr($this->data['banner_type']);exit;

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                             //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/inbanner_add_check';                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['index_banner_pc'];
        $this->data['pic_size_mobile'] = $this->data['_pic_size_list']['index_banner_mobile'];

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','inbanner_list', ' `status` > -2');

        $this->load->view('/cms/index/inbanner_add.html',$this->data);
    }

    public function inbanner_add_check()
    {
        $table_name = 'inbanner_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];


        // 記錄上傳資料
        $files_elem_name = 'pic_pc';                                       //上傳元素名稱
        $files_tmp_name = $_FILES["pic_pc"]["tmp_name"];                   //上傳檔案暫存檔名

        /** 定義上傳設定
         * upload_path: 上傳路徑
         * file_name: 定義檔案名稱
         * allowed_types: 允許上傳檔類型
         * max_size: 檔案大小限制
         *
        **/
        $upload_config = array(
            'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
            'file_name' => 'inbanner_list_'.date("YmdHis".rand(1,999999)),
            'allowed_types' => 'jpg|jpeg|png',
            'max_size' => '102400000',
        );

        $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

        // 有上傳圖片才做圖片處理
        if($result_data != '') {
            // 取得圖片寬高設定
            $size_name = $this->data['_phrase']['pic_size_list']['index_banner_pc'];
            $pic_data = muki_getPicSize($size_name);

            // 定議原檔路徑
            $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

            // 定義存檔路徑
            $save_path = ".{$this->data['_upload_path']}/{$size_name}";

            // 判斷資料夾是否存在，不存在就建立
            $this->load->helper('file');
            muki_produced_dir($save_path);

            // 做縮圖
            muki_ImageResize("{$ori_path}/{$result_data['file_name']}", "{$save_path}/{$result_data['file_name']}", $pic_data['width'], $pic_data['height'], 80);
        }

        // 記錄上傳資料  (手機版)
        if (isset($_FILES["pic_mobile"])){
            $files_elem_name = 'pic_mobile';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_mobile"]["tmp_name"];                   //上傳檔案暫存檔名

            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
            **/
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                'file_name' => 'inbanner_list_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => 'jpg|jpeg|png',
                'max_size' => '102400000',
            );

            $result_data_mobile = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

            // 有上傳圖片才做圖片處理
            if($result_data_mobile != '') {
                // 取得圖片寬高設定
                $size_name = $this->data['_phrase']['pic_size_list']['index_banner_mobile'];
                $pic_data = muki_getPicSize($size_name);

                // 定議原檔路徑
                $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

                // 定義存檔路徑
                $save_path = ".{$this->data['_upload_path']}/{$size_name}";

                // 判斷資料夾是否存在，不存在就建立
                $this->load->helper('file');
                muki_produced_dir($save_path);

                // 做縮圖
                muki_ImageResize("{$ori_path}/{$result_data_mobile['file_name']}", "{$save_path}/{$result_data_mobile['file_name']}", $pic_data['width'], $pic_data['height'], 80);
            }
        }

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add('inbanner_list',$sort_radio,$sort_value);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'pic_pc' => $result_data['file_name'],
            'pic_mobile' => (isset($result_data_mobile['file_name']) ? $result_data_mobile['file_name'] : ''),
            'is_open_another' => isset($post_data['is_open_another']) ? $post_data['is_open_another'] : 0,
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

        $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function inbanner_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'inbanner_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

                // 定義頁面
        $this->data['banner_type'] = $this->data['_phrase']['banner_type'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}";                                                                 //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/inbanner_edit_check';                 //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['index_banner_pc'];
        $this->data['pic_size_mobile'] = $this->data['_pic_size_list']['index_banner_mobile'];

        // 顯示資料
        $sql = "SELECT * FROM inbanner_list WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        // 定義圖片路徑
        $this->data['form_list']['pic_pc_src'] = ($this->data['form_list']['pic_pc'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/{$this->data['form_list']['pic_pc']}" : '';

        $this->data['form_list']['pic_mobile_src'] = ($this->data['form_list']['pic_mobile'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_mobile']}/{$this->data['form_list']['pic_mobile']}" : '';

        $this->load->view('/cms/index/inbanner_edit.html',$this->data);
    }

    public function inbanner_edit_check()
    {
        $table_name = 'inbanner_list';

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
        $append_data = array(
            'sort_id' => $sort_id,
            'is_open_another' => isset($post_data['is_open_another']) ? $post_data['is_open_another'] : 0,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','old_sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 定義舊上傳資料
        $filter_data = array($id);
        $old_file = $this->common->get_data_f1('pic_pc',$table_name,'id = ? ',$filter_data);
        $ori_file_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file}";

        // 記錄上傳資料
        $files_elem_name = 'pic_pc';                                       //上傳元素名稱
        $files_tmp_name = $_FILES["pic_pc"]["tmp_name"];                   //上傳檔案暫存檔名

        /** 定義上傳設定
         * upload_path: 上傳路徑
         * file_name: 定義檔案名稱
         * allowed_types: 允許上傳檔類型
         * max_size: 檔案大小限制
         *
        **/
        $upload_config = array(
            'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
            'file_name' => 'inbanner_'.date("YmdHis".rand(1,999999)),
            'allowed_types' => 'jpg|jpeg|png',
            'max_size' => '102400000',
        );

        $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$ori_file_path,1);

        // 有上傳圖片才做圖片處理
        if($result_data != '') {
            // 取得圖片寬高設定
            $size_name = $this->data['_phrase']['pic_size_list']['banner_pc'];
            $pic_data = muki_getPicSize($size_name);

            $input_data['pic_pc'] = $result_data['file_name'];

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

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_CATEGORY_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        $this->sort->resort_command($table_name, ' `status` >-2');

        //整理順序
        redirect($_SESSION['go_back_page']['url']);

    }

    public function inbanner_del($id)
    {
        $table_name = 'inbanner_list';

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
                'filed_data' => array('status'=>'-2'),
                'cond' => array('id' => $value)
            );

            // 資料刪除並重新排序且刪除相應檔案
            $send_value = array("{$menu_data['short_name']}_CATEGORY_DEL","刪除{$menu_data['short_topic']} ID: ({$value})");
            $this->common->command('update',$table_name,$data,'cms_delete_after',$send_value);
        }
        $this->sort->resort_command($table_name, ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function inbanner_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->inbanner_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    //上/下選單 導覽列表-----------------------------------------------------------------------------------------------------------

    public function navbar_list($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'navbar_list';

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/navbar_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/navbar_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "navbar_list";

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
        $search_data = array('keyword'=>'', 'status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT *
                FROM navbar_list
                WHERE `status` >-2 ";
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

            // 定義狀態
            $value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];
            $value['status_str'] = $this->data['status_label'][$value['status']];            

            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/navbar_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/navbar_del/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/navbar_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
            //頁面分類
            $this->data['table_list'][$key]['type_name']= $this->data['_phrase']['navbar_type'][$value['type']];

        }

        $this->load->view('/cms/index/navbar_list.html',$this->data);
    }
    public function navbar_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'navbar_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                             //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/navbar_add_check';                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','navbar_list', ' `status` > -2');

        $this->data['form_list'] = array(
            'id' => 0,
            'type' => 'user_defined',
            'topic' => '',
            'url_link' => '',
            'internal_link' => '',
            'is_open_another' => 0,
            'sort_id' => $this->data['max_sort'],
            'status' => 1,
            'modifier' => '',
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );

        // 取得頁面類別
        $this->data['navbar_type'] =  $this->data['_phrase']['navbar_type']; 
        // muki_printr($this->data['navbar_type'] );exit;

        $this->load->view('/cms/index/navbar_info.html',$this->data);
    }

    public function navbar_add_check()
    {
        $table_name = 'navbar_list';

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
        $sort_id = $this->sort->sort_add('navbar_list',$sort_radio,$sort_value);

        //取現有多語系
        $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();  

        foreach($language_code as $code){
            // 整理輸入資料
            $append_data = array(
                'language_code' => $code,          
                'type' => 'user_defined',
                'sort_id' => $sort_id,
                'is_open_another' => isset($post_data['is_open_another']) ? $post_data['is_open_another'] : 0,
                'status' => isset($post_data['status']) ? $post_data['status'] : 0,
                'create_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );
            $unset_data = array('id','old_sort','sort','sort_value');
            $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

            // 新增資料
            $data = array(
                'filed_data' => $input_data,
                'cond' => array()
            );

            $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_NAVBAR_ADD","新增{$menu_data['short_topic']}"));
        }

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function navbar_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'navbar_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}";                                                                 //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/navbar_edit_check';                 //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $this->data['status_label'] = $this->data['_phrase']['status'];


        // 顯示資料
        $sql = "SELECT * FROM navbar_list WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        $this->data['form_list']['status_class'] = $this->data['_phrase']['status_class'][$result_data['status']];
        $this->data['form_list']['status_str'] = $this->data['status_label'][$result_data['status']];

// muki_printr($this->data['form_list']);exit;
        // 取得頁面類別
        $this->data['navbar_type'] =  $this->data['_phrase']['navbar_type'];         

        $this->load->view('/cms/index/navbar_info.html',$this->data);
    }

    public function navbar_edit_check()
    {
        $table_name = 'navbar_list';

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
        $append_data = array(
            'sort_id' => $sort_id,
            'is_open_another' => isset($post_data['is_open_another']) ? $post_data['is_open_another'] : 0,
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

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_NAVBAR_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        $this->sort->resort_command($table_name, ' `status` >-2');

        //整理順序
        redirect($_SESSION['go_back_page']['url']);
    }


    public function navbar_del($id)
    {
        $table_name = 'navbar_list';
        $table_sub_name = 'navbar_list';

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
                'filed_data' => array('status'=>'-2'),
                'cond' => array('id' => $value)
            );

            // 資料刪除並重新排序且刪除相應檔案
            $send_value = array("{$menu_data['short_name']}_NAVBAR_DEL","刪除{$menu_data['short_topic']} ID: ({$value})");
            $this->common->command('update',$table_name,$data,'cms_delete_after',$send_value);
        }
        $this->sort->resort_command($table_name, ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function navbar_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->navbar_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    //聯絡資訊管理-----------------------------------------------------------------------------------------------------------

    public function connection_info()
    {
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'connection_info';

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
        $this->data["check_pages_url"] = "/{$this->data['uri_first']}/connection_info_check";

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT code, data_type, content FROM system_conf WHERE code LIKE 'CONNECTION_INFO'";
        $filter_data = array();
        $res = $this->common->get_data($sql, $filter_data, 'SINGEL');
        $result_data = $res['result_data'];

        if ($result_data['data_type'] == 'json') {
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
                    if ($result_data['data_type'] == 'json') {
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

        $this->load->view("/cms/index/connection_info.html", $this->data);
    }

    public function connection_info_check()
    {
        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 整理輸入資料
        $code = "CONNECTION_INFO";
        $append_data = array(
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('code');
        $input_data = muki_data_arrange($post_data, $append_data, $unset_data);

        // 修改資料
        $data = array(
            'filed_data' => array('content' => json_encode($input_data, JSON_UNESCAPED_UNICODE)),
            'cond' => array('code' => $code)
        );

        $this->common->command('update', 'system_conf', $data, 'cms_update_after', array("{$menu_data['short_name']}_SET", "{$menu_data['short_topic']}設定"));

        redirect($_SESSION['go_back_page']['url']);
    }

    //收信管理-----------------------------------------------------------------------------------------------------------

    public function receiving_info()
    {
        $_SESSION['left_list_main_class'] = 'cms_index';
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
        $res = $this->common->get_data($sql, $filter_data, 'SINGEL');
        $result_data = $res['result_data'];

        if ($result_data['data_type'] == 'json') {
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
                    if ($result_data['data_type'] == 'json') {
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

        $this->load->view("/cms/index/receiving_info.html", $this->data);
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
        $code = "RECEIVING_INFO";
        $append_data = array(
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('code');
        $input_data = muki_data_arrange($post_data, $append_data, $unset_data);

        // 修改資料
        $data = array(
            'filed_data' => array('content' => json_encode($input_data, JSON_UNESCAPED_UNICODE)),
            'cond' => array('code' => $code)
        );

        $this->common->command('update', 'system_conf', $data, 'cms_update_after', array("{$menu_data['short_name']}_SET", "{$menu_data['short_topic']}設定"));

        redirect($_SESSION['go_back_page']['url']);
    }

    //網站主題管理------------------------------------------------------------------------------------------------------

    public function theme_info()
    {
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'theme_info';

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
        $this->data["check_pages_url"] = "/{$this->data['uri_first']}/theme_info_check";

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT code, data_type, content FROM system_conf WHERE code = 'THEME_INFO'";
        $filter_data = array();
        $res = $this->common->get_data($sql, $filter_data, 'SINGEL');
        $result_data = $res['result_data'];

        if ($result_data['data_type'] == 'json') {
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
                    if ($result_data['data_type'] == 'json') {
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

        $this->load->view("/cms/index/theme_info.html", $this->data);
    }

    public function theme_info_check()
    {
        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 整理輸入資料
        $code = "THEME_INFO";
        $append_data = array(
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,   
            'primary_dark' => isset($post_data['primary_dark']) ? $post_data['primary_dark'] : 0,   
            'secondary_dark' => isset($post_data['secondary_dark']) ? $post_data['secondary_dark'] : 0,   
            'info_dark' => isset($post_data['info_dark']) ? $post_data['info_dark'] : 0,                        
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('code');
        $input_data = muki_data_arrange($post_data, $append_data, $unset_data);

        // 修改資料
        $data = array(
            'filed_data' => array('content' => json_encode($input_data, JSON_UNESCAPED_UNICODE)),
            'cond' => array('code' => $code)
        );

        $res=$this->common->command('update', 'system_conf', $data, 'cms_update_after', array("{$menu_data['short_name']}_SET", "{$menu_data['short_topic']}設定"));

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

    public function home_block_list($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_index';
        $_SESSION['left_list_sub_class'] = 'home_block_list';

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
        $this->data['ajax_table_name'] = "home_block";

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
                WHERE status >= 0 ";

        $filter_data = array();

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
            // 定義狀態
            $value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];
            $value['status_str'] = $this->data['status_label'][$value['status']];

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

    public function home_block_edit($id)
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
        $this->data['own_pages_title'] = "修改{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/home_block_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM home_block WHERE id = '{$id}' AND status >= 0 ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);

        $this->data['form_list'] = $result_data;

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

    //一般圖片上傳修改-----------------------------------------------------------------------------------------------------------

    public function home_block_pic_edit($home_block_id)
    {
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




        $this->data['pic_size'] = '200x200';
        $pic_path = '/assets/uploads/ori/';

        // 顯示資料
        $sql = "SELECT * FROM home_block WHERE id = ? AND status >= 0 ";
        $filter_data = array($home_block_id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;
        $this->data['form_list']['pic'] = ($this->data['form_list']['pic'] != '') ? $pic_path.$this->data['form_list']['pic'] : '';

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



        // 定義舊上傳資料
        $old_file = $this->common->get_data_f1('pic',$table_name,"id = '{$id}'");
        $old_upload = ($old_file != '') ? "./assets/uploads/ori/".$old_file : ''; // 
        // 記錄上傳資料
        $files_elem_name = 'pic';                           // 上傳元素名稱
        $files_tmp_name = $_FILES["pic"]["tmp_name"];       // 上傳檔案暫存檔名





        $upload_config = array(
            'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
            'file_name' => 'website_block' . date("YmdHis" . rand(1, 999999)),
            'allowed_types' => 'jpg|jpeg|png',
            'max_size' => '102400000'
        );


        $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$old_upload,'1'); //



        if($result_data != '') {
            $input_data['pic'] = $result_data['file_name'];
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

    public function home_block_pic_list($home_block_id, $page=1)
    {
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
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$home_block_id}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/home_block_pic_list_add/{$home_block_id}";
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
                       home_block_picture.pic_pc, home_block_picture.pic_mobile,
                       home_block_picture.url_link, home_block_picture.sort_id,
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
        $sql.= "ORDER BY home_block_picture.sort_id ";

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
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            //圖片尺寸
            switch ($value['code']) {
                case 'home_banner':
                    $pic_size_pc = $this->data['_phrase']['pic_size_list']['home_banner_pc'];
                    $pic_size_mobile = $this->data['_phrase']['pic_size_list']['home_banner_mobile'];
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
            $this->data['table_list'][$key]['edit_url'] =  "/{$this->data['uri_first']}/home_block_pic_list_edit/{$value['home_block_id']}/{$value['id']}";
            $this->data['table_list'][$key]['del_url'] =  "/{$this->data['uri_first']}/home_block_pic_list_del/{$value['id']}";
        }

        $this->load->view('/cms/index/home_block_pic_list.html',$this->data);
    }

    public function home_block_pic_list_add($home_block_id)
    {
        $this->data['home_block_id'] = $home_block_id;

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
                $this->data['pic_size_pc'] = $this->data['_phrase']['pic_size_list']['home_banner_pc'];
                $this->data['pic_size_mobile'] = $this->data['_phrase']['pic_size_list']['home_banner_mobile'];
                break;
        }

        $this->load->view('/cms/index/home_block_pic_list_add.html',$this->data);
    }

    public function home_block_pic_list_add_check()
    {
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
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
            case 'home_banner':
                $pic_size_pc = $this->data['_phrase']['pic_size_list']['home_banner_pc'];
                $pic_size_mobile = $this->data['_phrase']['pic_size_list']['home_banner_mobile'];
                break;
        }

        // 取得圖片寬高設定與路徑
        $pic_size_pc_detail = muki_getPicSize($pic_size_pc);
        $pic_size_mobile_detail = muki_getPicSize($pic_size_mobile);

        // 記錄上傳資料
        $files_elem_name = 'pic_pc';                            // 上傳元素名稱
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
            $files_elem_name = 'pic_mobile';                        // 上傳元素名稱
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

        $this->common->command('insert',$table_name,$data,'cms_insert_after',array('home_BANNER_ADD','新增首頁橫幅'));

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
            case 'home_banner':
                $this->data['pic_size_pc'] = $this->data['_phrase']['pic_size_list']['home_banner_pc'];
                $this->data['pic_size_mobile'] = $this->data['_phrase']['pic_size_list']['home_banner_mobile'];
                break;
        }

        // 顯示資料
        $sql = "SELECT * FROM home_block_picture WHERE id = ? ";
        $filter_data = array($picture_id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $result_data['pic_pc'] = ($result_data['pic_pc'] != '') ? "/assets/uploads/{$this->data['pic_size_pc']}/{$result_data['pic_pc']}": '';

        if($this->data['pic_size_mobile'] != '') {
            $result_data['pic_mobile'] = ($result_data['pic_mobile'] != '') ? "/assets/uploads/{$this->data['pic_size_mobile']}/{$result_data['pic_mobile']}": '';
        }

        $this->data['form_list'] = $result_data;

        $this->load->view('/cms/index/home_block_pic_list_edit.html',$this->data);
    }

    public function home_block_pic_list_edit_check()
    {
        $table_name = 'home_block_picture';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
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
            case 'home_banner':
                $pic_size_pc = $this->data['_phrase']['pic_size_list']['home_banner_pc'];
                $pic_size_mobile = $this->data['_phrase']['pic_size_list']['home_banner_mobile'];
                break;
        }

        // 取得圖片寬高設定與路徑
        $pic_size_pc_detail = muki_getPicSize($pic_size_pc);
        $pic_size_mobile_detail = muki_getPicSize($pic_size_mobile);

        // 定義舊上傳資料
        $old_file = $this->common->get_data_f1('pic_pc',$table_name,"id = '{$id}'");
        $old_upload = ($old_file != '') ? "./assets/uploads/ori/".$old_file : '';

        // 記錄上傳資料
        $files_elem_name = 'pic_pc';                        //上傳元素名稱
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
            $files_elem_name = 'pic_mobile';                        // 上傳元素名稱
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

        $this->common->command('update',$table_name,$data,'cms_update_after',array('home_BANNER_EDIT','修改首頁橫幅 ID: ('.$id.')'));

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
                $del_file_data[] = "./assets/uploads/{$pic_size_pc}/{$value['pic_pc']}";

                if($value['pic_mobile'] != '') {
                    $del_file_data[] = "./assets/uploads/ori/{$value['pic_mobile']}";
                    $del_file_data[] = "./assets/uploads/{$pic_size_mobile}/{$value['pic_mobile']}";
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

    // banner多選刪除處理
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
}
