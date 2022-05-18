<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_notice extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

		// 驗證是否有登入
		$this->is_login('cms/login');
	}

//訊息列表-----------------------------------------------------------------------------------------------------------

    public function notice_list($page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_notice';
		$_SESSION['left_list_sub_class'] = 'notice_list';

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
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/notice_add";
		$this->data['ajax_table_name'] = "notice";

        /**
		 * 定義狀態參數
		 *
		 * status_label : 定義啟用狀態名稱
		 * send_type_label : 定義發送類型名稱
		 * send_status_label : 定義發送狀態名稱
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['send_type_label'] = array('' => '全部') + $this->data['_phrase']['notice_send_type'];
        $this->data['send_status_label'] = array('' => '全部') + $this->data['_phrase']['notice_send_status'];
        $this->data['notice_type_label'] = array('' => '全部') + $this->data['_phrase']['notice_type'];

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
			'status_sel' => '',
			'notice_type_sel'=>''
		);
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

		// 定義資料庫搜尋
		$sql = "SELECT notice.*, IFNULL(COUNT(notice_member.member_id),0) AS notice_member_num
				FROM notice AS notice
				LEFT JOIN notice_member AS notice_member ON notice_member.notice_id = notice.id
				WHERE 1 ";

		$filter_data = array();

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND notice.topic LIKE ? ";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

		// 定義發送類型搜尋
		if($this->data["send_type_sel"] != "") {
			$sql.= "AND notice.send_type = ? ";
			$filter_data[] = $this->data["send_type_sel"];
		}

		// 定義發送類型搜尋
		if($this->data["notice_type_sel"] != "") {
			$sql.= "AND notice.notice_type_json LIKE ? ";
			$filter_data[] = "%".$this->data["notice_type_sel"]."%";
		}

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= "AND notice.status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}

		$sql.= "GROUP BY notice.id ORDER BY notice.create_time DESC ";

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
		$notice_ids = array();
		$list = array();
		foreach ($this->data['table_list'] as $key => $value) {
			$value['send_type_str'] = $this->data['_phrase']['notice_send_type'][$value['send_type']];
			$value['send_type_class'] = $this->data['_phrase']['notice_send_type_class'][$value['send_type']];

			$value['notice_type_str'] = '';
			$value['notice_type_list'] = json_decode($value['notice_type_json'],true);
			foreach ($value['notice_type_list'] as $key2 => $val2){
				if (isset($this->data['_phrase']['notice_type'][$val2])) $value['notice_type_list'][$key2] = $this->data['_phrase']['notice_type'][$val2];

				$value['notice_type_str'] .= ($value['notice_type_str'] == '' ? "" : ",").$value['notice_type_list'][$key2];
			}

			$value['website_url'] = "/{$this->data['uri_first']}/notice_website_list/".$value['id'];
			$value['fcm_url'] = "/{$this->data['uri_first']}/notice_fcm_list/".$value['id'];
			$value['sms_url'] = "/{$this->data['uri_first']}/notice_sms_list/".$value['id'];
			$value['edit_url'] = "/{$this->data['uri_first']}/notice_edit/".$value['id'];

			$list[$value['id']] = $value;
		}
		$this->data['table_list'] = $list;

		$this->load->view('/cms/notice/notice_list.html',$this->data);
	}

    public function notice_add()
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_notice';
		$_SESSION['left_list_sub_class'] = 'notice_list';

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
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/notice_add_check";
        $this->data['member_select_url'] = "/cms_member/select_member_epaper_list";

		/**
		 * 定義狀態參數
		 *
		 * send_type_label : 定義發送類型名稱
		 * mail_label : 定義郵件內容可使用標籤
		 * sms_label : 定義簡訊內容可使用標籤
		**/
		$this->data['send_type_label'] = $this->data['_phrase']['notice_send_type'];
		$this->data['website_label'] = $this->data['_phrase']['notice_label']['website'];
		$this->data['fcm_label'] = $this->data['_phrase']['notice_label']['fcm'];
		$this->data['sms_label'] = $this->data['_phrase']['notice_label']['sms'];
		$this->data['notice_type_label'] = $this->data['_phrase']['notice_type'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		$this->load->view('/cms/notice/notice_add.html',$this->data);
	}

	public function notice_add_check()
	{
		$this->load->library('notice');

		$table_name = 'notice';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array('website_content');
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
				$member_res = $this->notice->get_send_member_data(array('category_id'=>2));
        		break;

        	// 特定會員
        	case 'custom_member':
        		$member_res = $this->notice->get_send_member_data(array('member_list'=>$post_data['member_list']));
        		break;
		}
		$member_data = $member_res['result_data'];

		//目標類型
		$notice_type_json = '';
		if (isset($_POST['notice_type_list'])){
			$notice_type_json = json_encode($_POST['notice_type_list'], true);
		}

		// 整理輸入資料
        $append_data = array(
			'source_type'      => 1,
			'notice_type_json' =>$notice_type_json,
			'status'           => isset($post_data['status']) ? $post_data['status'] : 0,
			'create_time'      => date('Y-m-d H:i:s'),
			'modifier'         => $_SESSION['admin_info']['account']
        );
        $unset_data = array('member_list', 'notice_type_list');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // notice主資料
        $notice_data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        // 開啟資料庫交易
		$this->db->trans_start();

		// 新增訊息資料
		$res = $this->common->command('insert',$table_name,$notice_data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));
		$notice_id = $res['value'];

		//記錄發送會員
		$insert = array();
		foreach ($member_data as $key1 => $val1){
			$insert['filed_data'][] = array(
				'notice_id'   =>$notice_id,
				'member_id'   =>$val1['id'],
				'member_name' =>$val1['member_name'],
				'status'      =>1,
				'create_time' =>date('Y-m-d H:i:s')

			);
		}
		if (isset($insert['filed_data'])){
			$insert['cond'] = '';
			$res = $this->common->command('insert_batch','notice_member',$insert);
		}

		if (isset($post_data['notice_type_list'])){
			//站內信
			if (isset($post_data['notice_type_list']['website'])){
				$insert = array();
				foreach ($member_data as $key1 => $val1){
					//更換姓名
					$website_content = str_replace('[name]', $val1['member_name'], $this->input->post('website_content'));

					$insert['filed_data'][] = array(
						'source_type' => 1,
						'notice_id'   =>$notice_id,
						'member_id'   =>$val1['id'],
						'topic'       =>$this->input->post('website_topic'),
						'content'     =>$website_content,
						'public_time' =>$this->input->post('website_public_time'),
						'status'      =>1,
						'create_time' =>date('Y-m-d H:i:s')
					);
				}
				if (isset($insert['filed_data'])){
					$insert['cond'] = '';
					$res = $this->common->command('insert_batch','notice_website',$insert);
				}
			}

			//fcm
			if (isset($post_data['notice_type_list']['fcm'])){
				$insert = array();
				foreach ($member_data as $key1 => $val1){
					//更換姓名
					$fcm_content = str_replace('[name]', $val1['member_name'], $this->input->post('fcm_content'));

					$insert['filed_data'][] = array(
						'notice_id'=>$notice_id,
						'member_id'=>$val1['id'],
						'topic'=>$this->input->post('fcm_topic'),
						'content'=>$fcm_content,
						'public_time'=>$this->input->post('fcm_public_time'),
						'status'=>1,
						'create_time'=>date('Y-m-d H:i:s')
					);
				}
				if (isset($insert['filed_data'])){
					$insert['cond'] = '';
					$res = $this->common->command('insert_batch','notice_fcm',$insert);
				}
			}

			//sms
			if (isset($post_data['notice_type_list']['sms'])){
				$insert = array();
				foreach ($member_data as $key1 => $val1){
					//更換姓名
					$sms_content = str_replace('[name]', $val1['member_name'], $this->input->post('sms_content'));

					$insert['filed_data'][] = array(
						'notice_id'=>$notice_id,
						'member_id'=>$val1['id'],
						'topic'=>$this->input->post('sms_topic'),
						'content'=>$sms_content,
						'public_time'=>$this->input->post('sms_public_time'),
						'status'=>1,
						'create_time'=>date('Y-m-d H:i:s')
					);
				}
				if (isset($insert['filed_data'])){
					$insert['cond'] = '';
					$res = $this->common->command('insert_batch','notice_sms',$insert);
				}
			}
		}

        // 執行資料庫交易
        $this->db->trans_complete();

		redirect($_SESSION['go_back_page']['url']);
	}

	public function notice_edit($id)
	{
		$this->data['id'] = $id;

		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_notice';
		$_SESSION['left_list_sub_class'] = 'notice_list';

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
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/notice_edit_check";
		$this->data['member_select_url'] = "/cms_member/select_member_epaper_list";

        /**
		 * 定義狀態參數
		 *
		 * send_type_label : 定義發送類型名稱
		 * mail_label : 定義郵件內容可使用標籤
		 * sms_label : 定義簡訊內容可使用標籤
		**/
		$this->data['send_type_label'] = $this->data['_phrase']['notice_send_type'];
		$this->data['website_label'] = $this->data['_phrase']['notice_label']['website'];
		$this->data['fcm_label'] = $this->data['_phrase']['notice_label']['fcm'];
		$this->data['sms_label'] = $this->data['_phrase']['notice_label']['sms'];
		$this->data['notice_type_label'] = $this->data['_phrase']['notice_type'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
		$sql = "SELECT * FROM notice WHERE id = ? ";
		$filter_data = array($id);
		$result_data = $this->common->select_edit($sql,$filter_data);
		$result_data['notice_type_list'] = json_decode($result_data['notice_type_json'], true);
		$result_data['send_type_str'] = $this->data['_phrase']['notice_send_type'][$result_data['send_type']];
		$this->data['form_list'] = $result_data;

		if ($this->data['form_list']['send_type'] == 'custom_member'){
			$this->data['form_list']['member_list'] = array();
			$sql = "SELECT *
					FROM notice_member
					WHERE `notice_id` = ".$id;
			$result_data = $this->common->get_data($sql);
			if ($result_data['num_rows'] > 0){
				foreach ($result_data['result_data'] as $key1 => $val1){
					$this->data['form_list']['member_list'][$key1] = $val1;
				}
			}
		}

		$this->load->view('/cms/notice/notice_edit.html',$this->data);
	}

	public function notice_edit_check()
	{
		$table_name = 'notice';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array('website_content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
        $post_data['website_content'] = addslashes($post_data['website_content']);

		// 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

		//目標類型
		$notice_type_json = '';
		if (isset($post_data['notice_type_list'])){
			$notice_type_json = json_encode($post_data['notice_type_list'], true);
		}

		// 整理輸入資料
		$id = $post_data['id'];
		$append_data = array(
			'notice_type_json'=>$notice_type_json,
			'status' => isset($post_data['status']) ? $post_data['status'] : 0,
			'modify_time' => date('Y-m-d H:i:s'),
			'modifier' => $_SESSION['admin_info']['account']
		);
		$unset_data = array('id','member_list', 'notice_type_list');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

		// 修改資料
		$data = array(
			'filed_data' => $input_data,
			'cond' => array('id' => $id)
		);

		// 開啟資料庫交易
		$this->db->trans_start();

		$this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));


		// 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        //站內信
		if (isset($post_data['notice_type_list']) && isset($post_data['notice_type_list']['website'])){

			$sql = "SELECT `a`.*
					FROM `notice_member` AS `a`
					WHERE `notice_id` = ".$id;
			$result_data = $this->common->get_data($sql);
			if ($result_data['num_rows'] > 0){
				foreach ($result_data['result_data'] as $key1 => $val1){
					//更換姓名
					$website_content = str_replace('[name]', $val1['member_name'], $post_data['website_content']);

					$sql = "INSERT INTO notice_website(`notice_id`,`member_id`,`topic`,`content`,`public_time`,`status`,`create_time`)
							VALUES(".$id.", ".$val1['member_id'].", '".$post_data['website_topic']."', '".$website_content."', '".$post_data['website_public_time']."', 1, '".date('Y-m-d H:i:s')."')
							ON DUPLICATE KEY UPDATE `topic` = '".$post_data['website_topic']."', `content` = '".$website_content."', `public_time` = '".$post_data['website_public_time']."', `status` = 1, `modifier` = '".$_SESSION['admin_info']['account']."', `modify_time` = '".date('Y-m-d H:i:s')."'";
					$this->db->query($sql);
				}
			}
		}
		else{
			$update = array();
			$update['filed_data'] = array('status'=>'-2');
			$update['cond'] = array('notice_id'=>$id);
			$res = $this->common->command('update','notice_website',$update);
		}

		//fcm
		if (isset($post_data['notice_type_list']) && isset($post_data['notice_type_list']['fcm'])){
			$sql = "SELECT `a`.*
					FROM `notice_member` AS `a`
					WHERE `notice_id` = ".$id;
			$result_data = $this->common->get_data($sql);
			if ($result_data['num_rows'] > 0){
				foreach ($result_data['result_data'] as $key1 => $val1){
					//更換姓名
					$fcm_content = str_replace('[name]', $val1['member_name'], $post_data['fcm_content']);

					$sql = "INSERT INTO notice_fcm(`notice_id`,`member_id`,`topic`,`content`,`public_time`,`status`,`create_time`)
							VALUES(".$id.", ".$val1['member_id'].", '".$post_data['fcm_topic']."', '".$fcm_content."', '".$post_data['fcm_public_time']."', 1, '".date('Y-m-d H:i:s')."')
							ON DUPLICATE KEY UPDATE `topic` = '".$post_data['fcm_topic']."', `content` = '".$fcm_content."', `public_time` = '".$post_data['fcm_public_time']."', `status` = 1, `modifier` = '".$_SESSION['admin_info']['account']."', `modify_time` = '".date('Y-m-d H:i:s')."'";
					$this->db->query($sql);
				}
			}
		}
		else{
			$update = array();
			$update['filed_data'] = array('status'=>'-2');
			$update['cond'] = array('notice_id'=>$id);
			$res = $this->common->command('update','notice_fcm',$update);
		}

		//sms
		if (isset($post_data['notice_type_list']) && isset($post_data['notice_type_list']['sms'])){
			$sql = "SELECT `a`.*
					FROM `notice_member` AS `a`
					WHERE `notice_id` = ".$id;
			$result_data = $this->common->get_data($sql);
			if ($result_data['num_rows'] > 0){
				foreach ($result_data['result_data'] as $key1 => $val1){
					//更換姓名
					$sms_content = str_replace('[name]', $val1['member_name'], $post_data['sms_content']);

					$sql = "INSERT INTO notice_sms(`notice_id`,`member_id`,`topic`,`content`,`public_time`,`status`,`create_time`)
							VALUES(".$id.", ".$val1['member_id'].", '".$post_data['sms_topic']."', '".$sms_content."', '".$post_data['sms_public_time']."', 1, '".date('Y-m-d H:i:s')."')
							ON DUPLICATE KEY UPDATE `topic` = '".$post_data['sms_topic']."', `content` = '".$sms_content."', `public_time` = '".$post_data['sms_public_time']."', `status` = 1, `modifier` = '".$_SESSION['admin_info']['account']."', `modify_time` = '".date('Y-m-d H:i:s')."'";
					$this->db->query($sql);
				}
			}
		}
		/*else{
			$update = array();
			$update['filed_data'] = array('status'=>'-2');
			$update['cond'] = array('notice_id'=>$id);
			$res = $this->common->command('update','notice_sms',$update);
		}*/

		// 執行資料庫交易
        $this->db->trans_complete();

		redirect($_SESSION['go_back_page']['url']);
	}

	/**
	 * 推薦列表
	 * @param  [type]  $notice_id [description]
	 * @param  integer $page      [description]
	 * @return [type]             [description]
	 */
	public function notice_fcm_list($notice_id, $page=1){
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_notice';
		$_SESSION['left_list_sub_class'] = 'notice_list';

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
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/".$notice_id;
		$this->data['ajax_table_name'] = "notice_list";

        /**
		 * 定義狀態參數
		 *
		 * status_label : 定義啟用狀態名稱
		 * send_type_label : 定義發送類型名稱
		 * send_status_label : 定義發送狀態名稱
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array(
			'keyword' => '',
			'status_sel' => ''
		);
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

		// 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

		// 定義資料庫搜尋
		$sql = "SELECT `a`.*, `b`.`member_name`
				FROM `notice_fcm` AS `a`
				INNER JOIN `member_analysis_temporary` AS `b` ON `b`.`id` = `a`.`member_id`
				WHERE `a`.`notice_id` = ".$notice_id." AND `a`.`status` > -2" ;

		$filter_data = array();

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= " AND `b`.`member_name` LIKE ? ";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= " AND status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}

		$sql.= " ORDER BY `a`.`member_id` ASC ";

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
		$list = array();
		foreach ($this->data['table_list'] as $key => $value) {
			$value['send_time_str'] = '未發送';
			if ($value['send_time'] != '' && $value['send_time'] != '0000-00-00 00:00:00') $value['send_time_str'] = $value['send_time'];

			$value['status_str'] = $this->data['status_label'][$value['status']];

			$list[$value['member_id']] = $value;
		}
		$this->data['table_list'] = $list;

		$this->load->view('/cms/notice/notice_fcm_list.html',$this->data);
	}

	/**
	 * 站內信列表
	 * @param  [type]  $notice_id [description]
	 * @param  integer $page      [description]
	 * @return [type]             [description]
	 */
	public function notice_website_list($notice_id, $page=1){
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_notice';
		$_SESSION['left_list_sub_class'] = 'notice_list';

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
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/".$notice_id;
		$this->data['ajax_table_name'] = "notice_list";

        /**
		 * 定義狀態參數
		 *
		 * status_label : 定義啟用狀態名稱
		 * send_type_label : 定義發送類型名稱
		 * send_status_label : 定義發送狀態名稱
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['is_read_label'] = $this->data['_phrase']['is_read'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array(
			'keyword' => '',
			'is_read_sel' => '',
			'status_sel' => ''
		);
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

		// 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

		// 定義資料庫搜尋
		$sql = "SELECT `a`.*, `b`.`member_name`
				FROM `notice_website` AS `a`
				INNER JOIN `member_analysis_temporary` AS `b` ON `b`.`id` = `a`.`member_id`
				WHERE `a`.`notice_id` = ".$notice_id." AND `a`.`status` > -2" ;

		$filter_data = array();

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= " AND `b`.`member_name` LIKE ? ";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= " AND status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}

		// 定義狀態搜尋
		if($this->data["is_read_sel"] != "") {
			$sql.= " AND is_read = ? ";
			$filter_data[] = $this->data["is_read_sel"];
		}

		$sql.= " ORDER BY `a`.`member_id` ASC ";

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
		$list = array();
		foreach ($this->data['table_list'] as $key => $value) {
			$value['is_read_str'] = '';
			if (isset($this->data['is_read_label'][$value['is_read']])) $value['is_read_str'] = $this->data['is_read_label'][$value['is_read']];

			$value['status_str'] = $this->data['status_label'][$value['status']];

			$list[$value['member_id']] = $value;
		}
		$this->data['table_list'] = $list;

		$this->load->view('/cms/notice/notice_website_list.html',$this->data);
	}

	public function notice_info($id)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_notice';
		$_SESSION['left_list_sub_class'] = 'notice_list';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        $sql = "SELECT email_subject, email_content, sms_send_status, sms_content
        		FROM notice
        		WHERE id = ? ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql,$filter_data,'SINGLE');

        if($res['num_rows'] == 1) {
        	echo "電子郵件標題:{$res['result_data']['email_subject']}<br><br>電子郵件內容:<br>{$res['result_data']['email_content']}<br><br>";
        	if($res['result_data']['sms_send_status'] == 1) {
        		echo "簡訊內容:<br>{$res['result_data']['sms_content']}";
        	}
        }
	}

	public function notice_del($id)
	{
		$table_name = 'notice';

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
            $_SESSION['SYSTEM_notice'] = '該訊息已發送不得刪除';

            //設定一次性SESSION
            $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_notice'));
		}

		redirect($_SESSION['go_back_page']['url']);
	}

//訊息發送會員列表-----------------------------------------------------------------------------------------------------------

	public function notice_member($id,$page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_notice';
		$_SESSION['left_list_sub_class'] = 'notice_list';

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
		$this->data['send_method_label'] = array('' => '全部') + $this->data['_phrase']['notice_send_method'];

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
		               member_list.mobile, notice_send_list.send_method
				FROM notice AS notice
					LEFT JOIN notice_send_list AS notice_send_list ON notice.id = notice_send_list.notice_id
					LEFT JOIN member_analysis_temporary AS member_list ON notice_send_list.member_id = member_list.id
				WHERE notice.id = ? ";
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
            $sql.= "AND notice_send_list.send_method = ? ";
            $filter_data[] = $this->data["send_method_sel"];
        }

		$sql.= " ORDER BY notice_send_list.read_time, notice.send_time DESC ";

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
			// 定義發送方式
			$value['send_method_class'] = '';
			$value['send_method_str'] = '';
			if (isset($this->data['_phrase']['notice_send_method_class'][$value['send_method']])){
				$value['send_method_class'] = $this->data['_phrase']['notice_send_method_class'][$value['send_method']];
				$value['send_method_str'] = $this->data['_phrase']['notice_send_method'][$value['send_method']];
			}
			$this->data['table_list'][$key] = $value;
		}

		$this->load->view('/cms/notice/notice_member.html',$this->data);
	}

//常用回覆-----------------------------------------------------------------------------------------------------------

    public function common_reply($page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_notice';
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
		$this->data['ajax_table_name'] = "notice_common_reply";

        /**
		 * 定義狀態參數
		 *
		 * status_label : 定義處理狀態名稱
		 * type_label : 定義類型名稱
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['type_label'] = array('' => '全部') + $this->data['_phrase']['notice_common_reply_type'];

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
				FROM notice_common_reply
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
            $value['type_class'] = $this->data['_phrase']['notice_common_reply_type_class'][$value['type']];
            $value['type_str'] = $this->data['_phrase']['notice_common_reply_type'][$value['type']];

			// 定義每筆資料的操作連結
			$value['edit_url'] = "/{$this->data['uri_first']}/common_reply_edit/{$value['id']}";
			$value['del_url'] = "/{$this->data['uri_first']}/common_reply_del/{$value['id']}";

			$this->data['table_list'][$key] = $value;
		}

		$this->load->view('/cms/notice/common_reply.html',$this->data);
	}

    public function common_reply_add()
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_notice';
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
        $this->data['type_label'] = $this->data['_phrase']['notice_common_reply_type'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		$this->load->view('/cms/notice/common_reply_add.html',$this->data);
	}

	public function common_reply_add_check()
	{
		$table_name = 'notice_common_reply';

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
		$_SESSION['left_list_main_class'] = 'cms_notice';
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
        $this->data['type_label'] = $this->data['_phrase']['notice_common_reply_type'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
		$sql = "SELECT * FROM notice_common_reply WHERE id = ? ";
		$filter_data = array($id);
		$result_data = $this->common->select_edit($sql,$filter_data);
		$this->data['form_list'] = $result_data;

		$this->load->view('/cms/notice/common_reply_edit.html',$this->data);
	}

	public function common_reply_edit_check()
	{
		$table_name = 'notice_common_reply';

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
		$table_name = 'notice_common_reply';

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