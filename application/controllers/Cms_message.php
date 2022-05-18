<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_message extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

		// 驗證是否有登入
		$this->is_login('cms/login');
	}

//訊息列表-----------------------------------------------------------------------------------------------------------

    public function message_list($page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_message';
		$_SESSION['left_list_sub_class'] = 'message_list';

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
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/message_add";
		$this->data['ajax_table_name'] = "message_list";

        /**
		 * 定義狀態參數
		 *
		 * status_label : 定義啟用狀態名稱
		 * send_type_label : 定義發送類型名稱
		 * send_status_label : 定義發送狀態名稱
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['send_type_label'] = array('' => '全部') + $this->data['_phrase']['message_send_type'];
        $this->data['send_status_label'] = array('' => '全部') + $this->data['_phrase']['message_send_status'];

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array(
			'keyword' => '',
			'start_date' => '',
			'end_date' => '',
			'send_type_sel' => '',
			'send_status_sel' => '',
			'status_sel' => ''
		);
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

		// 定義資料庫搜尋
		$sql = "SELECT id, message_name, send_type, send_time, send_status, status
				FROM message
				WHERE 1 ";

		$filter_data = array();

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND message_name LIKE ? ";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

		// 定義開始發送時間搜尋
		if($this->data["start_date"] != "") {
			$sql.= "AND send_time >= ? ";
			$filter_data[] = "{$this->data["start_date"]} 00:00:00";
		}

		// 定義結束發送時間搜尋
		if($this->data["end_date"] != "") {
			$sql.= "AND send_time <= ? ";
			$filter_data[] = "{$this->data["end_date"]} 23:59:59";
		}

		// 定義發送類型搜尋
		if($this->data["send_type_sel"] != "") {
			$sql.= "AND send_type = ? ";
			$filter_data[] = $this->data["send_type_sel"];
		}

		// 定義發送狀態搜尋
		if($this->data["send_status_sel"] != "") {
			$sql.= "AND send_status = ? ";
			$filter_data[] = $this->data["send_status_sel"];
		}

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= "AND status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}

		$sql.= "ORDER BY send_time DESC ";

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
            // 定義發送類型
            $value['send_type_class'] = $this->data['_phrase']['message_send_type_class'][$value['send_type']];
            $value['send_type_str'] = $this->data['_phrase']['message_send_type'][$value['send_type']];

            // 定義發送狀態
            $value['send_status_class'] = $this->data['_phrase']['message_send_status_class'][$value['send_status']];
            $value['send_status_str'] = $this->data['_phrase']['message_send_status'][$value['send_status']];

			// 定義每筆資料的操作連結
			$value['member_url'] = "/{$this->data['uri_first']}/message_member/{$value['id']}";
			$value['info_url'] = "/{$this->data['uri_first']}/message_info/{$value['id']}";
			$value['del_url'] = "/{$this->data['uri_first']}/message_del/{$value['id']}";

			// 判斷是否顯示刪除連結，狀態為未發送才顯示
			$value['del_button_show'] = 0;
			if($value['send_status'] == 0) {
				$value['del_button_show'] = 1;
			}

			$this->data['table_list'][$key] = $value;
		}

		$this->load->view('/cms/message/message_list.html',$this->data);
	}

    public function message_add()
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_message';
		$_SESSION['left_list_sub_class'] = 'message_list';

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
         * member_select_url : 選擇會員連結
		**/
		$this->data['own_pages_title'] = "新增{$menu_topic}";
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/message_add_check";
        $this->data['member_select_url'] = "/cms_member/select_member_epaper_list";

		/**
		 * 定義狀態參數
		 *
		 * send_type_label : 定義發送類型名稱
		 * mail_label : 定義郵件內容可使用標籤
		 * sms_label : 定義簡訊內容可使用標籤
		**/
		$this->data['send_type_label'] = $this->data['_phrase']['message_send_type'];
		$this->data['mail_label'] = $this->data['_phrase']['message_label']['mail'];
		$this->data['sms_label'] = $this->data['_phrase']['message_label']['sms'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得常用回覆列表
        $this->load->model('select_data');
        $this->data['common_reply_email_list'] = $this->select_data->get_message_common_reply(1);
        $this->data['common_reply_sms_list'] = $this->select_data->get_message_common_reply(2);

		$this->load->view('/cms/message/message_add.html',$this->data);
	}

	public function message_add_check()
	{
		$this->load->library('message');

		$table_name = 'message';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array('email_content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		// 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

		// 做不同發送類型的會員資料整理
		switch ($post_data['send_type']) {
			// 全部會員
			case 'all_member':
				$member_res = $this->message->get_send_member_data();
        		break;

        	// 特定會員
        	case 'custom_member':
        		$member_res = $this->message->get_send_member_data($post_data['member_list']);
        		break;
		}
		$member_data = $member_res['result_data'];

		// 整理輸入資料
        $append_data = array(
            'sms_send_status' => isset($post_data['sms_send_status']) ? $post_data['sms_send_status'] : 0,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('member_list');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // message主資料
        $message_data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        // 開啟資料庫交易
		$this->db->trans_start();

		// 新增訊息資料
		$res = $this->common->command('insert',$table_name,$message_data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));
		$message_id = $res['value'];

        // 整理message發送對象清單
        if($member_data) {
        	foreach ($member_data as $key => $value) {
        		$message_send_list[] = array(
        			'member_id' => $value['id'],
		    		'message_id' => $message_id,
		    		'send_method' => $value['epaper_subscribe_status'],
		    		'status' => $input_data['status'],
		    		'modifier' => $input_data['modifier'],
		    		'send_time' => $input_data['create_time']
        		);
        	}
        }

        // 新增message發送對象清單資料
        if($message_send_list) {
	        $message_send_data = array(
	            'filed_data' => $message_send_list,
	            'cond' => array()
	        );

        	$res = $this->common->command('insert_batch','message_send_list',$message_send_data);
        }

        // 執行資料庫交易
        $this->db->trans_complete();

		redirect($_SESSION['go_back_page']['url']);
	}

	public function message_info($id)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_message';
		$_SESSION['left_list_sub_class'] = 'message_list';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        $sql = "SELECT email_subject, email_content, sms_send_status, sms_content
        		FROM message
        		WHERE id = ? ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql,$filter_data,'SINGEL');

        if($res['num_rows'] == 1) {
        	echo "電子郵件標題:{$res['result_data']['email_subject']}<br><br>電子郵件內容:<br>{$res['result_data']['email_content']}<br><br>";
        	if($res['result_data']['sms_send_status'] == 1) {
        		echo "簡訊內容:<br>{$res['result_data']['sms_content']}";
        	}
        }
	}

	public function message_del($id)
	{
		$table_name = 'message';

		if($id == ''){
			redirect($_SESSION['go_back_page']['url']);
		}

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得欲刪除訊息的發送狀態
        $filter_data = array($id);
        $send_status = $this->common->get_data_f1('send_status',$table_name,'id = ?',$filter_data);

        // 發送狀態為0(未發送)才可刪除，反之顯示錯誤訊息
        if($send_status == 0) {
			$delete_data = array(
				'filed_data' => array(),
				'cond' => array('id' => $id)
			);

			// 資料刪除
			$send_value = array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$id})");
			$this->common->command('delete',$table_name,$delete_data,'cms_delete_after',$send_value);
		} else {
			$_SESSION['SYSTEM_CODE'] = '0';
            $_SESSION['SYSTEM_MESSAGE'] = '該訊息已發送不得刪除';

            //設定一次性SESSION
            $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));
		}

		redirect($_SESSION['go_back_page']['url']);
	}

//訊息發送會員列表-----------------------------------------------------------------------------------------------------------

	public function message_member($id,$page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_message';
		$_SESSION['left_list_sub_class'] = 'message_list';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 選單名稱
		$menu_topic = '發送會員';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 定義表格資料
        $this->data['table_list'] = array();

		/**
		 * 定義頁面參數
		 *
		 * own_pages_url : 定義自身頁面連結
		 * send_method_label : 定義發送方式名稱
		**/
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$id}";
		$this->data['send_method_label'] = array('' => '全部') + $this->data['_phrase']['message_send_method'];

        $this->data['table_list'] = array();

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','send_method_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$this->input->post());

        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

		// 定義資料庫搜尋
		$sql = "SELECT member_list.account, member_list.member_name, member_list.email,
		               member_list.mobile, message_send_list.send_method
				FROM message AS message
					LEFT JOIN message_send_list AS message_send_list ON message.id = message_send_list.message_id
					LEFT JOIN member_analysis_temporary AS member_list ON message_send_list.member_id = member_list.id
				WHERE message.id = ? ";
		$filter_data = array($id);

		// 關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND (member_list.account LIKE ? OR member_list.name LIKE ? OR member_list.mobile LIKE ?) ";
			$filter_data[] = "%{$this->data["keyword"]}%";
			$filter_data[] = "%{$this->data["keyword"]}%";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

		// 發送方式搜尋
        if($this->data['send_method_sel'] != "") {
            $sql.= "AND message_send_list.send_method = ? ";
            $filter_data[] = $this->data["send_method_sel"];
        }

		$sql.= " ORDER BY message_send_list.read_time, message.send_time DESC ";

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
			// 定義發送方式
			$value['send_method_class'] = $this->data['_phrase']['message_send_method_class'][$value['send_method']];
			$value['send_method_str'] = $this->data['_phrase']['message_send_method'][$value['send_method']];

			$this->data['table_list'][$key] = $value;
		}

		$this->load->view('/cms/message/message_member.html',$this->data);
	}

//常用回覆-----------------------------------------------------------------------------------------------------------

    public function common_reply($page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_message';
		$_SESSION['left_list_sub_class'] = 'common_reply';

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
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/common_reply_add";
		$this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/common_reply_multiple_del/{$this->data['uri_second']}";
		$this->data['ajax_table_name'] = "message_common_reply";

        /**
		 * 定義狀態參數
		 *
		 * status_label : 定義處理狀態名稱
		 * type_label : 定義類型名稱
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['type_label'] = array('' => '全部') + $this->data['_phrase']['message_common_reply_type'];

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','type_sel' => '','status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

		// 定義資料庫搜尋
		$sql = "SELECT id, topic, type, status,
					   IF(modify_time != '0000-00-00 00:00:00', modify_time, create_time) AS modify_time
				FROM message_common_reply
				WHERE 1 ";

		$filter_data = array();

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND topic LIKE ? ";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

		// 定義類型搜尋
		if($this->data["type_sel"] != "") {
			$sql.= "AND type = ? ";
			$filter_data[] = $this->data["type_sel"];
		}

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= "AND status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}

		$sql.= "ORDER BY modify_time DESC, create_time DESC ";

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

            // 定義類型
            $value['type_class'] = $this->data['_phrase']['message_common_reply_type_class'][$value['type']];
            $value['type_str'] = $this->data['_phrase']['message_common_reply_type'][$value['type']];

			// 定義每筆資料的操作連結
			$value['edit_url'] = "/{$this->data['uri_first']}/common_reply_edit/{$value['id']}";
			$value['del_url'] = "/{$this->data['uri_first']}/common_reply_del/{$value['id']}";

			$this->data['table_list'][$key] = $value;
		}

		$this->load->view('/cms/message/common_reply.html',$this->data);
	}

    public function common_reply_add()
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_message';
		$_SESSION['left_list_sub_class'] = 'common_reply';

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
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/common_reply_add_check";

		/**
		 * 定義狀態參數
		 *
		 * type_label : 定義類型名稱
		**/
        $this->data['type_label'] = $this->data['_phrase']['message_common_reply_type'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		$this->load->view('/cms/message/common_reply_add.html',$this->data);
	}

	public function common_reply_add_check()
	{
		$table_name = 'message_common_reply';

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

	public function common_reply_edit($id)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_message';
		$_SESSION['left_list_sub_class'] = 'common_reply';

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
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/common_reply_edit_check";

		/**
		 * 定義狀態參數
		 *
		 * type_label : 定義類型名稱
		**/
        $this->data['type_label'] = $this->data['_phrase']['message_common_reply_type'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
		$sql = "SELECT * FROM message_common_reply WHERE id = ? ";
		$filter_data = array($id);
		$result_data = $this->common->select_edit($sql,$filter_data);
		$this->data['form_list'] = $result_data;

		$this->load->view('/cms/message/common_reply_edit.html',$this->data);
	}

	public function common_reply_edit_check()
	{
		$table_name = 'message_common_reply';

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

	public function common_reply_del($id)
	{
		$table_name = 'message_common_reply';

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
        	$delete_data = array(
				'filed_data' => array(),
				'cond' => array('id' => $value)
			);

			// 資料刪除
			$send_value = array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value['id']})");
			$this->common->command('delete',$table_name,$delete_data,'cms_delete_after',$send_value);
        }

		redirect($_SESSION['go_back_page']['url']);
	}

	// 多選刪除處理
    public function common_reply_multiple_del($page_name)
    {
    	// 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->common_reply_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }
}