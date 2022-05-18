<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_coin extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

		// 驗證是否有登入
		$this->is_login('cms/login');

        // 取得紅利資訊
        $this->load->model('shopping/coin_model');
        $res = $this->coin_model->get_coin_info();

        // 紀錄有效類型
        $this->effective_type = $res['effective_type'];
	}

// 紅利資訊-----------------------------------------------------------------------------------------------------------

    public function coin_info()
    {
        $_SESSION['left_list_main_class'] = 'cms_coin';
        $_SESSION['left_list_sub_class'] = 'coin_info';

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
        $this->data["check_pages_url"] = "/{$this->data['uri_first']}/coin_info_check";

        /**
         * 定義狀態參數
         *
         * effective_type_label : 定義紅利有效類型名稱
         * whether_label : 定義是否名稱
        **/
        $this->data['effective_type_label'] = $this->data['_phrase']['coin_effective_type'];
        $this->data['whether_label'] = $this->data['_phrase']['whether'];
        unset($this->data['whether_label']['']);

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT code, data_type, content FROM system_conf WHERE code LIKE 'COIN_INFO'";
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

                            // 定義有效類型文字
                            if($analysis_key == 'effective_type') {
                                $this->data['form_list']["{$analysis_key}_str"] = $this->data['_phrase']['coin_effective_type'][$analysis_value];
                            }
                        }
                    } else {
                        $result_data['content'] = $result_data['content'];
                    }
                    break;
            }
        }

        $this->load->view("/cms/coin/coin_info.html",$this->data);
    }

    public function coin_info_check()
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

// 紅利預設規則-----------------------------------------------------------------------------------------------------------

    public function coin_default_rules()
    {
        $_SESSION['left_list_main_class'] = 'cms_coin';
        $_SESSION['left_list_sub_class'] = 'coin_default_rules';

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
        $this->data["check_pages_url"] = "/{$this->data['uri_first']}/coin_default_rules_check";

        /**
         * 定義狀態參數
         *
         * get_type_label : 定義紅利取得類型名稱
        **/
        $this->data['get_type_label'] = $this->data['_phrase']['coin_get_type'];

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 紀錄有效類型
        $this->data['effective_type'] = $this->effective_type;

        // 顯示資料
        $sql = "SELECT * FROM coin_rules WHERE rules_type = 0 ";
        $result_data = $this->common->select_edit($sql);
        $this->data['form_list'] = $result_data;

        // 整理顯示的數字
        $this->data['form_list']['achieve_price']+= 0;
        $this->data['form_list']['coin']+= 0;

        $this->load->view("/cms/coin/coin_default_rules.html",$this->data);
    }

    public function coin_default_rules_check()
    {
        $table_name = 'coin_rules';

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id, 'rules_type' => 0)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_SET","{$menu_data['short_topic']}設定"));

        redirect($_SESSION['go_back_page']['url']);
    }

// 紅利自訂規則-----------------------------------------------------------------------------------------------------------

	public function coin_rules_list($page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coin';
		$_SESSION['left_list_sub_class'] = 'coin_rules_list';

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
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/coin_rules_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/coin_rules_multiple_del/{$this->data['uri_second']}";
		$this->data['ajax_table_name'] = "coin_rules";

        /**
		 * 定義狀態參數
		 *
		 * status_label : 定義處理狀態名稱
         * get_type_label : 定義取得紅利類型名稱
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['get_type_label'] = array('' => '全部') + $this->data['_phrase']['coin_get_type'];

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','start_date' => '','end_date' => '','get_type_sel' => '','status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 紀錄有效類型
        $this->data['effective_type'] = $this->effective_type;

		// 定義資料庫搜尋
		$sql = "SELECT id, topic, achieve_price, coin, effect_day, start_date, end_date, get_type, status
				FROM coin_rules
				WHERE rules_type = 1 ";

		$filter_data = array();

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND (topic LIKE ?) ";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

        // 定義開始日期搜尋
        if($this->data["start_date"] != "") {
            $sql.= "AND start_date <= ? ";
            $filter_data[] = $this->data["start_date"];
        }

        // 定義結束日期搜尋
        if($this->data["end_date"] != "") {
            $sql.= "AND end_date >= ? ";
            $filter_data[] = $this->data["end_date"];
        }

        // 定義取得紅利類型搜尋
        if($this->data["get_type_sel"] != "") {
            $sql.= "AND get_type = ? ";
            $filter_data[] = $this->data["get_type_sel"];
        }

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= "AND status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}

		$sql.= "ORDER BY start_date DESC ";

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

        // 定義現在日期
        $now_date = date('Y-m-d');

		// 整理資料
		foreach ($this->data['table_list'] as $key => $value) {
			// 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 整理門檻金額與紅利
            $value['achieve_price']+= 0;
            $value['coin']+= 0;

            // 定義是否可以編輯，尚未開始的規則才可以編輯
            $value['is_modify'] = ($value['start_date'] > $now_date OR $value['end_date'] > $now_date) ? 1 : 0;

            // 定義是否可以刪除，尚未開始的規則才可以編輯
            $value['is_delete'] = ($value['start_date'] > $now_date) ? 1 : 0;

            // 定義取得紅利類型
            $value['get_type_class'] = $this->data['_phrase']['coin_get_type_class'][$value['get_type']];
            $value['get_type_str'] = $this->data['_phrase']['coin_get_type'][$value['get_type']];

            // 定義狀態
            $value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];
            $value['status_str'] = $this->data['_phrase']['status'][$value['status']];

			// 定義每筆資料的操作連結
			$value['edit_url'] = "/{$this->data['uri_first']}/coin_rules_edit/{$value['id']}";
			$value['del_url'] = "/{$this->data['uri_first']}/coin_rules_del/{$value['id']}";

			$this->data['table_list'][$key] = $value;
		}

		$this->load->view('/cms/coin/coin_rules_list.html',$this->data);
	}

	public function coin_rules_add()
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coin';
		$_SESSION['left_list_sub_class'] = 'coin_rules_list';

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
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/coin_rules_add_check";

        /**
         * 定義狀態參數
         *
         * get_type_label : 定義紅利取得類型名稱
        **/
        $this->data['get_type_label'] = $this->data['_phrase']['coin_get_type'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 紀錄有效類型
        $this->data['effective_type'] = $this->effective_type;

		$this->load->view('/cms/coin/coin_rules_add.html',$this->data);
	}

	public function coin_rules_add_check()
	{
		$table_name = 'coin_rules';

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
            'rules_type' => 1,              // 規則類型預設為1(手動規則)
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));

		redirect($_SESSION['go_back_page']['url']);
	}

	public function coin_rules_edit($id)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coin';
		$_SESSION['left_list_sub_class'] = 'coin_rules_list';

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
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/coin_rules_edit_check";

        /**
         * 定義狀態參數
         *
         * get_type_label : 定義紅利取得類型名稱
        **/
        $this->data['get_type_label'] = $this->data['_phrase']['coin_get_type'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 紀錄有效類型
        $this->data['effective_type'] = $this->effective_type;

        // 定義現在日期
        $now_date = date('Y-m-d');

        // 顯示資料
		$sql = "SELECT * FROM coin_rules WHERE id = ? AND rules_type = 1 ";
		$filter_data = array($id);
		$result_data = $this->common->select_edit($sql,$filter_data);
		$this->data['form_list'] = $result_data;

        // 定義是否可以編輯，尚未結束的規則才可以編輯
        $this->data['is_modify'] = ($this->data['form_list']['start_date'] > $now_date) ? 1 : 0;

        // 整理門檻金額與紅利
        $this->data['form_list']['achieve_price']+= 0;
        $this->data['form_list']['coin']+= 0;

		$this->load->view('/cms/coin/coin_rules_edit.html',$this->data);
	}

	public function coin_rules_edit_check()
	{
		$table_name = 'coin_rules';

		// 輸入資料做XSS處理
        $not_xss_clean_data= array();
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

	public function coin_rules_del($id)
	{
		$table_name = 'coin_rules';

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
				'cond' => array('id' => $value, 'rules_type' => 1)
			);

			// 資料刪除
			$this->common->command('delete',$table_name,$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
        }

		redirect($_SESSION['go_back_page']['url']);
	}

	// 多選刪除處理
    public function coin_rules_multiple_del($page_name)
    {
    	// 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->coin_rules_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

// 自動紅利-----------------------------------------------------------------------------------------------------------

    public function auto_coin($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_coin';
        $_SESSION['left_list_sub_class'] = 'auto_coin';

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
        $this->data['ajax_table_name'] = "coin_auto";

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
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT id, topic, get_coin, effect_day, status
                FROM coin_auto
                WHERE 1 ";

        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (topic LIKE ?) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義結束日期搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "ORDER BY id ASC ";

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

        // 定義現在日期
        $now_date = date('Y-m-d');

        // 整理資料
        foreach ($this->data['table_list'] as $key => $value) {
            // 整理紅利
            $value['get_coin']+= 0;
            $value['get_coin_format'] = number_format($value['get_coin']);

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/auto_coin_edit/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/coin/auto_coin.html',$this->data);
    }

    public function auto_coin_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_coin';
        $_SESSION['left_list_sub_class'] = 'auto_coin';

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
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/auto_coin_edit_check";

        /**
         * 定義狀態參數
         *
         * coin_label : 定義紅利標籤
        **/
        $this->data['coin_label'] = $this->data['_phrase']['coin_label'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 紀錄有效類型
        $this->data['effective_type'] = $this->effective_type;

        // 顯示資料
        $sql = "SELECT * FROM coin_auto WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        // 整理紅利
        $this->data['form_list']['get_coin']+= 0;

        $this->load->view('/cms/coin/auto_coin_edit.html',$this->data);
    }

    public function auto_coin_edit_check()
    {
        $table_name = 'coin_auto';

        // 輸入資料做XSS處理
        $not_xss_clean_data= array();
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

// 手動紅利-----------------------------------------------------------------------------------------------------------

    public function manual_coin($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_coin';
        $_SESSION['left_list_sub_class'] = 'manual_coin';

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
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/manual_coin_add";
        /**
         * 定義狀態參數
         *
         * get_label : 定義紅利類型名稱
        **/
        $this->data['type_label'] = array('' => '全部') + $this->data['_phrase']['coin_type'];

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword' => '','start_date' => '','end_date' => '','type_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        // 定義資料庫搜尋
        $sql = "SELECT member_coin.id,member_coin.orders_number,member_coin.topic,
                       member_coin.member_id,member_list.member_name,member_list.phone,member_list.email,
                       IF(member_coin.get_coin > 0,member_coin.get_coin,member_coin.use_coin) AS coin,
                       IF(member_coin.get_coin > 0, 0, 1) AS type,
                       DATE_FORMAT(member_coin.effective_date, '%Y-%m-%d') AS effective_date,
                       DATE_FORMAT(member_coin.failure_date, '%Y-%m-%d') AS failure_date
                FROM member_coin AS member_coin
                    LEFT JOIN member_analysis_temporary AS member_list ON member_coin.member_id = member_list.id
                WHERE member_coin.produce_status = 1 ";

        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (topic LIKE ?) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義開始日期搜尋
        if($this->data["start_date"] != "") {
            $sql.= "AND member_coin.effective_date <= ? ";
            $filter_data[] = $this->data["start_date"];
        }

        // 定義結束日期搜尋
        if($this->data["end_date"] != "") {
            $sql.= "AND member_coin.effective_date >= ? ";
            $filter_data[] = $this->data["end_date"];
        }

        if($this->data['type_sel'] != "") {
            if($this->data['type_sel'] == 0) {
                $sql.= "AND member_coin.get_coin > 0 ";
            } else {
                $sql.= "AND member_coin.use_coin > 0 ";
            }
        }

        $sql.= "ORDER BY member_coin.effective_date DESC ";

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

        // 定義現在日期
        $now_date = date('Y-m-d');

        // 整理資料
        foreach ($this->data['table_list'] as $key => $value) {
            // 整理紅利
            $value['coin']+= 0;
            $value['coin_format'] = number_format($value['coin']);

            // 定義取得紅利類型
            $value['type_class'] = $this->data['_phrase']['coin_type_class'][$value['type']];
            $value['type_str'] = $this->data['_phrase']['coin_type'][$value['type']];

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/coin/manual_coin.html',$this->data);
    }

    public function manual_coin_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_coin';
        $_SESSION['left_list_sub_class'] = 'manual_coin';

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
         * member_select_url : 定義選擇會員連結
        **/
        $this->data['own_pages_title'] = "新增{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/manual_coin_add_check";
        $this->data['member_select_url'] = "/cms_member/select_member_list/single";

        /**
         * 定義狀態參數
         *
         * type_label : 定義紅利類型名稱
        **/
        $this->data['type_label'] = $this->data['_phrase']['coin_type'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 紀錄有效類型
        $this->data['effective_type'] = $this->effective_type;

        // 生效日期預設為今天
        $this->data['effective_time'] = date('Y-m-d');

        $this->load->view('/cms/coin/manual_coin_add.html',$this->data);
    }

    public function manual_coin_add_check()
    {
        // 載入紅利library、資料庫後續處理library
        $this->load->library('shopping/coin');
        $this->load->library('database_active_custom');

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        /**
         * 定義要處理的變數
         *
         * member_list : 會員列表
         * topic : 標題
         * effective_date : 生效日期
         * effect_day : 有效天數，存在就設定，反之預設為0
         * modifier : 編輯者
         * get_coin : 取得紅利
         * use_coin : 使用紅利
         *
        **/
        $member_list= $post_data['member_list'];
        $topic = $post_data['topic'];
        $effective_date = $post_data['effective_date'];
        $effect_day = isset($post_data['effect_day']) ? $post_data['effect_day'] : 0;
        $modifier = $_SESSION['admin_info']['account'];
        $get_coin = 0;
        $use_coin = 0;

        // 如果取得類型為取得就將點數設定給取得點數，反之設定給使用點數
        if($post_data['type'] == 0) {
            $get_coin = $post_data['coin'];
        } else {
            $use_coin = $post_data['coin'];
        }


        foreach ($member_list as $key => $member_id) {
            $res = $this->coin->write_member_manual_coin($member_id, $topic, $effective_date, $effect_day, $modifier, $get_coin, $use_coin);
        }

        // 新增後處理
        $this->database_active_custom->cms_insert_after($res['result'], $res['value'], "{$menu_data['short_name']}_ADD", "新增{$menu_data['short_topic']}");

        redirect($_SESSION['go_back_page']['url']);
    }
}