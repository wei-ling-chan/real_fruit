<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_chat extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

		// 驗證是否有登入
		$this->is_login('cms/login');
	}

//聊聊列表-----------------------------------------------------------------------------------------------------------

	public function chat_logs_list($page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_chat';
		$_SESSION['left_list_sub_class'] = 'chat_logs_list';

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
		$this->data['add_pages_url'] = '';
        $this->data['multiple_del_pages_url'] = '';
		$this->data['ajax_table_name'] = "chat_list";

		/**
         * 定義狀態參數
         *
         * status_label : 定義回覆狀態名稱
        **/
        $this->data['status_label'] = array('' => '全部') + $this->data['_phrase']['reply_status'];
        $this->data['status_class'] = $this->data['_phrase']['reply_status_class'];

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

		// 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        $sql = "CREATE TEMPORARY TABLE member_analysis_temporary2
				SELECT * FROM member_analysis_temporary ";
		$this->db->query($sql);

		// 定義資料庫搜尋
        $sql = "SELECT chat_list.id, chat_list.create_time, chat_detail.target_type,
                       chat_list.ask_database_id, chat_list.ask_database_name, chat_list.ask_last_read_time,
                       chat_list.reply_database_id, chat_list.reply_database_name, chat_list.reply_last_read_time,
        			   ask_list.account AS ask_account, ask_list.member_name AS ask_name,
        			   reply_list.account AS reply_account, reply_list.member_name AS reply_name
                FROM chat_list AS chat_list
                    INNER JOIN (
                        SELECT chat_id, MAX(chat_detail.id) AS max_id
                        FROM chat_detail
                        WHERE status = 1
                        GROUP BY chat_id
                    ) AS chat_max ON chat_max.chat_id = chat_list.id
                    INNER JOIN chat_detail AS chat_detail ON chat_detail.chat_id = chat_list.id AND chat_max.max_id = chat_detail.id AND chat_detail.status = 1
                	LEFT JOIN member_analysis_temporary AS ask_list ON ask_list.id = chat_list.ask_database_id AND chat_list.ask_database_name = 'member_list'
                	LEFT JOIN member_analysis_temporary2 AS reply_list ON reply_list.id = chat_list.reply_database_id AND chat_list.reply_database_name = 'member_list'
                WHERE 1 AND reply_database_name = 'system' ";

        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (ask_list.account LIKE ? OR ask_list.member_name LIKE ? OR reply_list.account LIKE ? OR reply_list.member_name LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
            $filter_data[] = "%{$this->data["keyword"]}%";
            $filter_data[] = "%{$this->data["keyword"]}%";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            if($this->data["status_sel"] == 1){
                $sql.= "AND chat_detail.target_type = 2 ";
            }
            else if($this->data["status_sel"] == 0){
                $sql.= "AND chat_detail.target_type = 1 ";
            }
            else{
                $sql.= "AND chat_detail.target_type = 0 ";
            }
        }

        $sql.= "GROUP BY chat_list.id ORDER BY chat_list.create_time DESC ";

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

            // 定義留言者集合
            $value['ask_group'] = "{$value['ask_account']}<br>{$value['ask_name']}";

            // 定義回覆者集合
            $value['reply_group'] = "{$value['reply_account']}<br>{$value['reply_name']}";

            // 定義狀態
            $value['read_status'] = 0;
            if($value['target_type'] == '' || $value['target_type'] == 2){
                $value['read_status'] = 1;
            }

            $value['status_class'] = $this->data['_phrase']['reply_status_class'][$value['read_status']];
            $value['status_str'] = $this->data['_phrase']['reply_status'][$value['read_status']];

			// 定義每筆資料的操作連結
			$value['view_url'] = "/{$this->data['uri_first']}/chat_logs_view/{$value['id']}";

			$this->data['table_list'][$key] = $value;
		}

		$this->load->view('/cms/chat/chat_logs_list.html',$this->data);
	}

	public function chat_logs_view($id, $member_id=0)
	{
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
		$this->data['own_pages_title'] = "查看{$menu_topic}紀錄";
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/chat_logs_check";

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        if (!is_dir('./assets/uploads/'.$this->data['_pic_size_list']['chat_pic'])) mkdir('./assets/uploads/'.$this->data['_pic_size_list']['chat_pic'],0777);

        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        $sql = "CREATE TEMPORARY TABLE member_analysis_temporary2
                SELECT * FROM member_analysis_temporary ";
        $this->db->query($sql);

        // 顯示資料
		$table_list = array();
		$sql = "SELECT chat_detail.*, chat_list.create_time,
                       chat_list.ask_database_id, chat_list.ask_database_name, chat_list.ask_last_read_time,
                       chat_list.reply_database_id, chat_list.reply_database_name, chat_list.reply_last_read_time,
                       ask_list.account AS ask_account, ask_list.member_name AS ask_name, ask_list.pic AS ask_pic,
                       reply_list.account AS reply_account, reply_list.member_name AS reply_name, reply_list.pic AS reply_pic
                FROM chat_detail AS chat_detail
                    INNER JOIN chat_list AS chat_list ON chat_list.id = chat_detail.chat_id
                    LEFT JOIN member_analysis_temporary AS ask_list ON ask_list.id = chat_list.ask_database_id AND chat_list.ask_database_name = 'member_list'
                    LEFT JOIN member_analysis_temporary2 AS reply_list ON reply_list.id = chat_list.reply_database_id AND chat_list.reply_database_name = 'member_list'
                WHERE chat_detail.chat_id = ?
                ORDER BY chat_detail.create_time ASC ";
		$filter_data = array($id);
		$res = $this->common->get_data($sql,$filter_data);
		if($res['num_rows'] > 0){
			foreach ($res['result_data'] as $key => $value) {
                $this->data['form_list'] = array(
                    'chat_id' => $value['chat_id'],
                    'ask_database_name' => $value['ask_database_name'],
                    'ask_database_id' => $value['ask_database_id'],
                    'reply_database_name' => $value['reply_database_name'],
                    'reply_database_id' => $value['reply_database_id'],
                );

                // 定義留言者集合
                $value['ask_group'] = "{$value['ask_account']} ({$value['ask_name']})";

                // 定義回覆者集合
                $value['reply_group'] = "{$value['reply_account']} ({$value['reply_name']})";

                switch ($value['ask_database_name']) {
                    case 'member_list':
                        if(strstr($value['ask_pic'], 'http')){
                            $value['ask_pic_src'] = $value['ask_pic'];
                        }
                        else{
                            if(strstr($value['ask_pic'], 'http')){
                                $value['ask_pic_src'] = $value['ask_pic'];
                            }
                            else{
                                $value['ask_pic_src'] = ($value['ask_pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['member_pic']}/{$value['ask_pic']}" : '';
                            }
                        }
                        break;

                    default:
                        $value['ask_pic_src'] = '';
                        break;
                }

                switch ($value['reply_database_name']) {
                    case 'member_list':
                        if(strstr($value['reply_pic'], 'http')){
                            $value['reply_pic_src'] = $value['reply_pic'];
                        }
                        else{
                            if(strstr($value['reply_pic'], 'http')){
                                $value['reply_pic_src'] = $value['reply_pic'];
                            }
                            else{
                                $value['reply_pic_src'] = ($value['reply_pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['member_pic']}/{$value['reply_pic']}" : '';
                            }
                        }
                        break;

                    default:
                        $value['reply_pic_src'] = '';
                        break;
                }

                //對話類型為圖片
                if($value['content_type'] == 2){
                    $value['content'] = ($value['content'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['chat_pic']}/{$value['content']}" : '';

                    if($value['content'] != ''){
                        $value['content'] = '<img src="'.$value['content'].'" width="300" height="auto">';
                    }
                }
                else{
                    if($value['content'] != ''){
                        $value['content'] = nl2br($value['content']);
                    }
                }

                //定義回應與接收資料
                $value['send_info'] = array(
                    'chat_account' => $value['ask_account'],
                    'database_id' => $value['ask_database_id'],
                    'chat_name' => $value['ask_name'],
                    'pic_src' => $value['ask_pic_src'],
                );
                $value['receive_info'] = array(
                    'chat_account' => $value['reply_account'],
                    'database_id' => $value['reply_database_id'],
                    'chat_name' => $value['reply_name'],
                    'pic_src' => $value['reply_pic_src'],
                );
                //目前檢視的為回應方，則反轉顯示方向
                $is_reverse = 0;
                if($member_id == $value['reply_database_id'] && $value['reply_database_name'] == 'member_list'){
                    $is_reverse = 1;
                }
                //後台檢視-客服
                if($value['reply_database_name'] == 'system'){
                    $is_reverse = 1;
                }
                if($is_reverse == 1){
                    $value['target_type'] = $value['target_type'] == 1?2:1;

                    $value['send_info'] = array(
                        'chat_account' => $value['reply_account'],
                        'database_id' => $value['reply_database_id'],
                        'chat_name' => $value['reply_name'],
                        'pic_src' => $value['reply_pic_src'],
                    );
                    $value['receive_info'] = array(
                        'chat_account' => $value['ask_account'],
                        'database_id' => $value['ask_database_id'],
                        'chat_name' => $value['ask_name'],
                        'pic_src' => $value['ask_pic_src'],
                    );
                }
                $value['is_reverse'] = $is_reverse;

                //顯示位置
                $value['position'] = $value['target_type'] == 1?'right':'left';

                //時間
                $value['time'] = date('H:i', strtotime($value['create_time']));

                // 定義每筆資料的操作連結
                $value['del_url'] = "/{$this->data['uri_first']}/chat_logs_del/{$value['id']}";
                $value['display_url'] = "/{$this->data['uri_first']}/chat_logs_display/{$value['id']}/{$value['status']}";

				$table_list[date('Y/m/d', strtotime($value['create_time']))][$value['id']] = $value;
			}
		}
		$this->data['table_list'] = $table_list;

		$this->load->view('/cms/chat/chat_logs_view.html',$this->data);
	}

    public function chat_logs_check()
    {
        $table_name = 'chat_detail';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆紀錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $chat_id = $post_data['chat_id'];
        // 修改資料
        $data = array(
            'filed_data' => array(
                'ask_status'           => 0,
                'reply_last_read_time' => date('Y-m-d H:i:s'),
                'reply_status'         => 1,
                'modify_time'          => date('Y-m-d H:i:s'),
                'modifier'             => ''
            ),
            'cond' => array('id' => $chat_id)
        );

        $this->common->command('update','chat_list',$data);
        // 整理輸入資料
        $append_data = array(
            'chat_id'      => $chat_id,
            'target_type'  => 2,
            'content_type' => 1,
            'content'      => $post_data['content'],
            'status'       => 1,
            'create_time'  => date('Y-m-d H:i:s'),
            'modifier'     => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $this->common->command('insert',$table_name,$data);

        redirect("/cms_chat/chat_logs_view/{$chat_id}");
    }

    public function chat_logs_del($id)
    {
        $table_name = 'chat_detail';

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
            $this->common->command('delete',$table_name,$data,'cms_delete_after',array("CHAT_DEL","刪除聊聊紀錄 ID: ({$value})"));
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    public function chat_logs_display($id, $status)
    {
        $table_name = 'chat_detail';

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

        $update_status = 0;
        if($status == 0){
            $update_status = 1;
        }

        foreach ($id as $key => $value) {
            $data = array(
                'filed_data' => array('status' => $update_status),
                'cond' => array('id' => $value)
            );

            // 資料修改
            $this->common->command('update',$table_name,$data,'cms_update_after',array("CHAT_UPDATE","修改聊聊紀錄 ID: ({$value})"));
        }

        redirect($_SESSION['go_back_page']['url']);
    }

//聯絡列表-----------------------------------------------------------------------------------------------------------

    public function contact_list($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_chat';
        $_SESSION['left_list_sub_class'] = 'contact_list';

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
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = '';
        $this->data['export_pages_url'] = '';//"/{$this->data['uri_first']}/contact_export";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/contact_multiple_del/{$this->data['uri_second']}";

        /**
         * 定義狀態參數
         *
         * status_label : 定義回覆狀態名稱
        **/
        $this->data['status_label'] = array('' => '全部') + $this->data['_phrase']['reply_status'];

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword' => '','status_sel' => '','start_time' => '','end_time' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT main.id, main.contact_name, main.mobile, main.email, main.status, main.create_time, category.category_name
                FROM contact AS main
                    LEFT JOIN contact_category AS category ON category.id = main.category_id
                WHERE 1 ";

        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (main.contact_name like '%{$this->data["keyword"]}%' OR main.mobile like '%{$this->data["keyword"]}%' OR main.email like '%{$this->data["keyword"]}%' OR category.category_name like '%{$this->data["keyword"]}%') ";
            $keyword_data = array(
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%"
            );
            $filter_data = array_merge($filter_data,$keyword_data);
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND main.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        // 定義開始時間搜尋
        if($this->data['start_time'] != "") {
            $sql.= "AND main.create_time >= ? ";
            $filter_data[] = "{$this->data['start_time']} 00:00:00";
        }

        // 定義結束時間
        if($this->data['end_time'] != "") {
            $sql.= "AND main.create_time <= ? ";
            $filter_data[] = "{$this->data['end_time']} 23:59:59";
        }
        $sql.= "ORDER BY main.create_time DESC ";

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
            $value['status_class'] = $this->data['_phrase']['reply_status_class'][$value['status']];
            $value['status'] = $this->data['_phrase']['reply_status'][$value['status']];

            // 定義每筆資料的操作連結
            $value['edit_url'] =  "/{$this->data['uri_first']}/contact_edit/{$value['id']}";
            $value['del_url'] =  "/{$this->data['uri_first']}/contact_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/chat/contact_list.html',$this->data);
    }

    public function contact_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_chat';
        $_SESSION['left_list_sub_class'] = 'contact_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義回覆頁面連結
        **/
        $this->data['own_pages_title'] = "修改{$menu_topic}";                                                                 //定義自身頁面標題
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/contact_edit_check";  //定義回覆頁面連結

        // 定義回覆狀態名稱
        $this->data['status_label'] = $this->data['_phrase']['reply_status'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM contact WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        // 整理顯示資料
        $this->data['form_list']['full_address'] = $this->data['form_list']['zip_code'].$this->data['form_list']['city_name'].$this->data['form_list']['area_name'].$this->data['form_list']['address'];
        $this->data['form_list']['content'] = nl2br($this->data['form_list']['content']);

        // 取出修改紀錄
        $sql = "SELECT id, create_time, modifier
                FROM contact_logs
                WHERE contact_id = ? ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql,$filter_data);
        $this->data['logs_num'] = $res['num_rows'];
        $this->data['logs_list'] = $res['result_data'];

        // 定義每筆資料的操作連結
        foreach ($this->data['logs_list'] as $key => $value) {
            $this->data['logs_list'][$key]['view_url'] = "/{$this->data['uri_first']}/contact_logs_view/{$value['id']}";
        }

        $this->load->view('/cms/chat/contact_edit.html',$this->data);
    }

    public function contact_edit_check()
    {
        $table_name = 'contact';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('re_content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆紀錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $id = $post_data['id'];

        // 取得舊資料
        $sql = "SELECT contact_name, email, content,re_content,status,create_time
                FROM {$table_name}
                WHERE id = ? ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql,$filter_data,'SINGEL');
        $old_data = $res['result_data'];

        // 整理輸入資料
        $append_data = array(
            'ip_addr' => $this->input->ip_address(),
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 修改資料
        $contact_data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        // 開啟資料庫交易
        $this->db->trans_start();

        $this->common->command('update',$table_name,$contact_data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        if($old_data['re_content'] != $input_data['re_content'] OR $old_data['status'] != $input_data['status']) {
            // 定義傳送資料
            $send_data = array(
                'name' => $old_data['contact_name'],
                'email' => $old_data['email']
            );

            if($input_data['status'] != 2 && $send_data['email'] != '') {
                // 寄聯絡我們回覆通知信
                $this->load->library('auto_message/email_message');
                $this->email_message->send_contact_reply($send_data,$old_data['content'],$old_data['create_time'],$input_data['re_content']);
            }

            $append_data = array(
                'contact_id' => $id,
                'create_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION["admin_info"]['account']
            );
            $unset_data = array('id');
            $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

            // 修改資料
            $contact_logs_data = array(
                'filed_data' => $input_data,
                'cond' => array()
            );

            $this->common->command('insert','contact_logs',$contact_logs_data,'cms_insert_after');
        }

        $this->db->trans_complete();

        redirect($_SESSION['go_back_page']['url']);
    }

    public function contact_logs_view($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_chat';
        $_SESSION['left_list_sub_class'] = 'contact_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        // 顯示資料
        $sql = "SELECT * FROM contact_logs WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);

        // 整理資料
        $this->data['form_list'] = $result_data;
        echo "※ {$menu_topic}資訊更新：<br><br>";
        //echo "回覆內容：{$this->data['form_list']['re_content']}<br>";
        echo "回覆狀態：{$this->data['_phrase']['reply_status'][$this->data['form_list']['status']]}";
    }

    public function contact_del($id)
    {
        $table_name = 'contact';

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

    // 多選刪除回覆
    public function contact_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->contact_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

//關於我們分類列表-----------------------------------------------------------------------------------------------------------

    public function contact_category($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_chat';
        $_SESSION['left_list_sub_class'] = 'contact_category';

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/contact_category_add/";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/contact_category_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "contact_category";
        $this->data['ajax_sort_cond'] = " `status` > -2 ";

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
        $sql = "SELECT contact_category.id, contact_category.category_name, contact_category.status,
                       contact_category.sort_id, ifnull(count(contact.id),0) as num
                FROM contact_category AS contact_category
                    LEFT JOIN contact AS contact ON contact_category.id = contact.category_id
                WHERE 1 ";

        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (contact_category.category_name LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND contact_category.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "GROUP BY contact_category.id ORDER BY contact_category.sort_id ";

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
            $value['sub_url'] = "/{$this->data['uri_first']}/contact/{$value['id']}";
            $value['sub_url_title'] = "聯絡列表({$value['num']})";

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/contact_category_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/contact_category_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/chat/contact_category.html',$this->data);
    }

    public function contact_category_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_chat';
        $_SESSION['left_list_sub_class'] = 'contact_category';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}分類";                                                               //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/contact_category_add_check';                    //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
        $filter_data = array();
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1', 'contact_category');

        $this->load->view('/cms/chat/contact_category_add.html',$this->data);
    }

    public function contact_category_add_check()
    {
        $table_name = 'contact_category';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆紀錄
        $this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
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

    public function contact_category_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_chat';
        $_SESSION['left_list_sub_class'] = 'contact_category';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}分類";                                                                   //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/contact_category_edit_check';                   //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM contact_category WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        $this->load->view('/cms/chat/contact_category_edit.html',$this->data);
    }

    public function contact_category_edit_check()
    {
        $table_name = 'contact_category';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆紀錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit($table_name, $sort_radio, $old_sort, $new_sort);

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

        redirect($_SESSION['go_back_page']['url']);
    }

    public function contact_category_del($id)
    {
        $table_name = 'contact_category';
        $table_sub_name = 'contact';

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

            // 資料刪除並重新排序且刪除相應檔案
            $send_value = array("{$menu_data['short_name']}_CATEGORY_DEL","刪除{$menu_data['short_topic']}分類 ID: ({$value})", 'resort', array($table_name));
            $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function contact_category_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->contact_category_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 匯出報表
    public function contact_export()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_chat';
        $_SESSION['left_list_sub_class'] = 'contact_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 定義搜尋頁面值
        $search_pages = 'contact_list';

        // 定義檔案名稱
        $files_name = '聯絡報表';

        // 定義欄位資料
        $column_label = array(
            array('topic' => '問題分類', 'width' => 50),
            array('topic' => '姓名', 'width' => 30),
            array('topic' => '手機', 'width' => 15),
            array('topic' => 'Email', 'width' => 30),
            array('topic' => '留言內容', 'width' => 50),
            array('topic' => '回覆內容', 'width' => 50),
            array('topic' => '回覆狀態', 'width' => 15),
            array('topic' => '留言時間', 'width' => 30),
        );

        // 定義EXCEL初始化
        $config = array(
            'file_name' => $files_name,
            'Creator' => $_SESSION['admin_info']['account'],
            'LastModifiedBy' => $_SESSION['admin_info']['account'],
            'Title' => $files_name,
            'Subject' => '',
            'Description' => '',
            'Keywords' => '',
            'Category' => ''
        );

        $this->load->library('excel',$config);
        $this->excel->getDefaultStyle()->getFont()->setName('微軟正黑體')->setSize(12);   // 預設字型
        $this->excel->getDefaultStyle()->getNumberFormat()->setFormatCode(PHPExcel_Style_NumberFormat::FORMAT_TEXT);    // 全部儲存格：文字

        // 設置當前工作表資訊 (自定義函式)
        $sheet = $this->excel->setWorkSheet(0,$files_name);

        // 設置工作表欄位標頭 (自定義函式)
        $this->excel->setSheetColumnHeader($column_label);

        /**
         * 定義狀態參數
         *
         * status_label : 定義回覆狀態名稱
        **/
        $this->data['status_label'] = array('' => '全部') + $this->data['_phrase']['reply_status'];

        // 定義資料庫搜尋
        $sql = "SELECT main.id, main.category_id, main.contact_name, main.mobile, main.email, main.content, main.re_content, main.status, main.create_time, category.category_name
                FROM contact AS main
                    LEFT JOIN contact_category AS category ON category.id = main.category_id
                WHERE 1 ";

        $filter_data = array();

        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($search_pages);

        // 存在要匯出的多選資料，就會出這些資料，反之依照搜尋結果匯出
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $ids[] = $key;
            }

            $sql.= "AND main.id IN ? ";
            $filter_data[] = $ids;
        } else if(isset($_SESSION['cms_search_data'])) {
            // 定義搜尋陣列
            $search_data = json_decode($_SESSION['cms_search_data'],TRUE);
            $search_data = $search_data[$search_pages];

            // 定義分類搜尋
            if($search_data["category_sel"] != "") {
                $sql.= "AND main.category_id = ? ";
                $filter_data[] = $search_data["category_sel"];
            }

            // 定義關鍵字搜尋
            if($search_data["keyword"] != "") {
                $sql.= "AND (main.contact_name like '%{$search_data["keyword"]}%' OR main.mobile like '%{$search_data["keyword"]}%' OR main.email like '%{$search_data["keyword"]}%') ";
                $keyword_data = array(
                    "%{$search_data["keyword"]}%",
                    "%{$search_data["keyword"]}%",
                    "%{$search_data["keyword"]}%"
                );
                $filter_data = array_merge($filter_data,$keyword_data);
            }

            // 定義狀態搜尋
            if($search_data["status_sel"] != "") {
                $sql.= "AND main.status = ? ";
                $filter_data[] = $search_data["status_sel"];
            }

            // 定義開始時間搜尋
            if($search_data['start_time'] != "") {
                $sql.= "AND main.create_time >= ? ";
                $filter_data[] = "{$search_data['start_time']} 00:00:00";
            }

            // 定義結束時間
            if($search_data['end_time'] != "") {
                $sql.= "AND main.create_time <= ? ";
                $filter_data[] = "{$search_data['end_time']} 23:59:59";
            }
        }

        $sql.= "ORDER BY main.create_time DESC ";

        // 取得資料
        $res = $this->common->get_data($sql,$filter_data);

        if($res['num_rows'] > 0) {
            // 整理資料
            $export_list = array();
            foreach ($res['result_data'] as $key => $value) {
                // 定義狀態
                $value['status_class'] = $this->data['_phrase']['reply_status_class'][$value['status']];
                $value['status'] = $this->data['_phrase']['reply_status'][$value['status']];

                //整理匯出內容
                $export_info = array(
                    'category_name' => $value['category_name'],
                    'contact_name' => $value['contact_name'],
                    'mobile' => $value['mobile'],
                    'email' => $value['email'],
                    'content' => $value['content'],
                    're_content' => $value['re_content'],
                    'status' => $value['status'],
                    'create_time' => $value['create_time']
                );

                $export_list[$key] = $export_info;
            }

            // 設置工作表內容 (自定義函式)
            $this->excel->setSheetColumnBody($export_list);

            // 下載檔案 (自定義函式)
            $this->excel->create_file('xlsx');
        } else {
            $_SESSION['SYSTEM_CODE'] = 0;
            $_SESSION['SYSTEM_MESSAGE'] = "查無相關資料";

            $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));     //設定一次性SESSION
            redirect($_SESSION['go_back_page']['url']);
        }
    }

}