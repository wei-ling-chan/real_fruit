<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_coupon extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

		// 驗證是否有登入
		$this->is_login('cms/login');

		$this->load->library("search_session");
		$this->load->library("history_page");
		$this->history_page->initHistory($this->data['uri_second']);
	}
//自動coupon-----------------------------------------------------------------------------------------------------------

	public function auto_coupon($page=1)
	{
		//預設一般會員
		$count = $this->common->get_data_f1('count(*)','coupon',"");
		if ($count == 0){
			// 新增資料
			$insert['filed_data'][] = array(
				'lang_code'=>'tw','prefix_code'=>'JO', 'coupon_name'=>'加入會員', 'send_type'=>'all', 'send_day'=>0, 'effect_day'=>'30', 'is_send'=>'2', 'achieve_price'=>'1000', 'discount_price'=>'10', 'email_subject'=>'加入會員coupon', 'email_content'=>'<p>[name]</p>\r\n\r\n<p>[coupon]</p>\r\n\r\n<p>[dateline]</p>\r\n\r\n<p>[discount]</p>\r\n', 'coupon_type' => 1, 'status'=>1, 'create_time'=>date('Y-m-d H:i:s'), 'modify_time'=>date('Y-m-d H:i:s')
			);
			$insert['filed_data'][] = array(
				'lang_code'=>'tw','prefix_code'=>'BD', 'coupon_name'=>'生日禮', 'send_type'=>'all', 'send_day'=>0, 'effect_day'=>'30', 'is_send'=>'2', 'achieve_price'=>'3000', 'discount_price'=>'30', 'email_subject'=>'生日禮coupon', 'email_content'=>'<p>[name]</p>\r\n\r\n<p>[coupon]</p>\r\n\r\n<p>[dateline]</p>\r\n\r\n<p>[discount]</p>\r\n', 'coupon_type' => 1, 'status'=>1, 'create_time'=>date('Y-m-d H:i:s'), 'modify_time'=>date('Y-m-d H:i:s')
			);
			$insert['filed_data'][] = array(
				'lang_code'=>'tw','prefix_code'=>'FI', 'coupon_name'=>'首購禮', 'send_type'=>'all', 'send_day'=>10, 'effect_day'=>'30', 'is_send'=>'2', 'achieve_price'=>'2000', 'discount_price'=>'20', 'email_subject'=>'首購禮coupon', 'email_content'=>'<p>[name]</p>\r\n\r\n<p>[coupon]</p>\r\n\r\n<p>[dateline]</p>\r\n\r\n<p>[discount]</p>\r\n', 'coupon_type' => 1, 'status'=>1, 'create_time'=>date('Y-m-d H:i:s'), 'modify_time'=>date('Y-m-d H:i:s')
			);
			$insert['cond'] = array();
			$this->common->command('insert_batch','coupon',$insert);

			$sql = "alter table `coupon` auto_increment=101;";
			$this->db->query($sql);
		}
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coupon';
		$_SESSION['left_list_sub_class'] = 'auto_coupon';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 選單名稱
		$menu_sub_name = $this->common->get_data_f1('title','menu_sub',"name='".$this->data['uri_second']."'");

		// 定義頁面參數
		$this->data['own_pages_url'] = '/'.$this->data['uri_first'].'/'.$this->data['uri_second'];
		$this->data['add_pages_url'] = '';												//定義新增連結
        $this->data['coupon_send_url'] = '/'.$this->data['uri_first'].'/auto_coupon_send';	//定義手動coupon發送連結
        $this->data['status_label'] = $this->data['_phrase']['status'];         		//定義狀態名稱
        $this->data['status_label_class'] = $this->data['_phrase']['status_class']; 	//定義狀態的CLASS名稱，決定標籤顏色
        $this->data['table_list'] = array();

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_sub_name);

        // 取得麵包屑
        $this->data['bread_list'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','status_sel' => '','start_time' => '','end_time' => '');

		$this->data = $this->search_session->initSearch($search_data,$this->data,$this->input->post());

		// 定義資料庫搜尋
		$sql = "SELECT id,prefix_code,coupon_name,format(achieve_price,0) AS achieve_price,format(discount_price,0) AS discount_price,
					   effect_day,status,if(modify_time = '0000-00-00 00:00:00',create_time,modify_time) AS modify_time,
					   modifier
				FROM coupon
				WHERE id <= 100 ";

		// 定義分頁需要的變數
		$page_variable = array(
			'page' => $page,								//當前頁數
			'base_url' => $this->data['own_pages_url'],		//分頁URL
			'per_page' => $_SESSION['LIST_NUM'],								//每頁顯示筆數
			'uri_segment' => 3,								//URI哪一段為頁數
			'num_links' => 3,								//頁碼前後連結頁數
		);

		// 取得資料
		$return_data = $this->common->select_pages($sql,array(),$page_variable);
		$this->data['table_list'] = $return_data['table_list'];
		$this->data['total_rows'] = $return_data['total_rows'];
		$this->data['total_page'] = $return_data['total_page'];

		// 定義每筆資料的操作連結
		foreach ($this->data['table_list'] as $key => $value) {
			$this->data['table_list'][$key]['edit_url'] =  '/'.$this->data['uri_first'].'/auto_coupon_edit/'.$value['id'];
		}

		$this->load->view('/cms/coupon/auto_coupon.html',$this->data);
	}

	public function auto_coupon_edit($id)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coupon';
		$_SESSION['left_list_sub_class'] = 'auto_coupon';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 選單名稱
		$menu_sub_name = $this->common->get_data_f1('title','menu_sub',"name='".$_SESSION['left_list_sub_class']."'");

		// 定義頁面參數
		$this->data['own_pages_title'] = "修改{$menu_sub_name}";																	//定義自身頁面標題
		$this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/auto_coupon_edit_check';					//定義處理頁面連結
		$this->data['status_label'] = $this->data['_phrase']['reply_status'];	//定義狀態名稱
		$this->data['mail_label'] = $this->data['_phrase']['coupon_label']['mail'];	// 定義郵件內容可使用標籤
		$this->data['sms_label'] = $this->data['_phrase']['coupon_label']['sms']; // 定義簡訊內容可使用標籤

		if($id == 2) {
			$this->data['input_number_type'] = 'number: true';
		} else {
			$this->data['input_number_type'] = 'digits: true';
		}

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_list'] = $this->history_page->getHistoryToBreadHTML();

		// 顯示資料
		$sql = "select * from coupon where id = '".$id."' AND coupon_type = 1 ";
		$result_data = $this->common->select_edit($sql);
		$this->data['form_list'] = $result_data;

		// 整理資料
		$this->data['form_list']['achieve_price'] = floor($this->data['form_list']['achieve_price']);

		$this->load->view('/cms/coupon/auto_coupon_edit.html',$this->data);
	}

	public function auto_coupon_edit_check()
	{
		$table_name = 'coupon';

		// 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

		// 整理輸入資料
		$id = $this->input->post('id');
		$append_data = array(
			'status' => ($this->input->post('status') != '') ? $this->input->post('status') : 0,
			'modify_time' => date('Y-m-d H:i:s'),
			'modifier' => $_SESSION["admin_acc"]
		);
        $input_data = muki_data_arrange($this->input->post(),$append_data,array('id'));

		// 修改資料
		$this->data = array(
			'filed_data' => $input_data,
			'cond' => array('id' => $id)
		);

		// 選單名稱
		$menu_sub_name = $this->common->get_data_f1('title','menu_sub',"name='".$_SESSION['left_list_sub_class']."'");

		$this->common->command('update',$table_name,$this->data,'cms_update_after',array('CONTACT_EDIT',"修改{$menu_sub_name} ID: ({$id})"));

		redirect($_SESSION['go_back_page']['url']);
	}

//手動coupon-----------------------------------------------------------------------------------------------------------

	public function manual_coupon($page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coupon';
		$_SESSION['left_list_sub_class'] = 'manual_coupon';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 選單名稱
		$menu_sub_name = $this->common->get_data_f1('title','menu_sub',"name='".$this->data['uri_second']."'");

		// 定義頁面參數
		$this->data['own_pages_url'] = '/'.$this->data['uri_first'].'/'.$this->data['uri_second'];
		$this->data['add_pages_url'] = '/'.$this->data['uri_first'].'/manual_coupon_add';		//定義新增連結
        $this->data['status_label'] = $this->data['_phrase']['status'];          		//定義狀態名稱
        $this->data['status_label_class'] = $this->data['_phrase']['status_class'];     //定義狀態的CLASS名稱，決定標籤顏色
        $this->data['is_send_label'] = $this->data['_phrase']['is_send'];   			//定義發送狀態名稱
        $this->data['is_send_label_class'] = $this->data['_phrase']['is_send_class'];   //定義發送狀態的CLASS名稱，決定標籤顏色
        $this->data['discount_type_label'] = array('' => '全部') + $this->data['_phrase']['promation_type']; //定義促銷類型名稱
        $this->data['discount_status_label'] = array('' => '全部') + $this->data['_phrase']['status_yesno']; //定義折扣狀態名稱'

        $this->data['table_list'] = array();

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_sub_name);

        // 取得麵包屑
        $this->data['bread_list'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','start_time' => '','end_time' => '','discount_type_sel' => '','discount_status_sel' => '','is_send_sel' => '','status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$this->input->post());

		// 定義資料庫搜尋
		$coupon_ids = '';
		$sql = "SELECT a.id,a.prefix_code,a.coupon_name,a.start_date,a.end_date,a.is_send,a.status,a.discount_type,a.discount_status,
					   format(a.achieve_price,0) AS achieve_price,
					   format(a.discount_price,0) AS discount_price,
					   ifnull(count(b.member_id),0) AS member_num
				FROM coupon a LEFT JOIN member_coupon b ON a.id = b.coupon_id
				WHERE a.id >= 101 AND a.coupon_type = 2 ";
		if($this->data["keyword"] != "") {
			$sql.= "AND (a.prefix_code like '%{$this->data["keyword"]}%' OR a.coupon_name like '%{$this->data["keyword"]}%') ";
		}
		if($this->data['start_time'] != "") {
            $sql.= "AND a.start_date >= '{$this->data['start_time']}' ";
        }
        if($this->data['end_time'] != "") {
            $sql.= "AND a.end_date <= '{$this->data['end_time']}' ";
        }
        if($this->data["discount_type_sel"] != "") {
			$sql.= "AND discount_type = '{$this->data["discount_type_sel"]}' ";
		}
		if($this->data["discount_status_sel"] != "") {
			$sql.= "AND discount_status = '{$this->data["discount_status_sel"]}' ";
		}
		if($this->data["is_send_sel"] != "") {
			$sql.= "AND a.is_send = '{$this->data["is_send_sel"]}' ";
		}
		if($this->data["status_sel"] != "") {
			$sql.= "AND a.status = '{$this->data["status_sel"]}' ";
		}
		$sql.= "GROUP BY a.id ORDER BY a.start_date ";

		// 定義分頁需要的變數
		$page_variable = array(
			'page' => $page,								//當前頁數
			'base_url' => $this->data['own_pages_url'],		//分頁URL
			'per_page' => $_SESSION['LIST_NUM'],								//每頁顯示筆數
			'uri_segment' => 3,								//URI哪一段為頁數
			'num_links' => 3,								//頁碼前後連結頁數
		);

		// 取得資料
		$return_data = $this->common->select_pages($sql,array(),$page_variable);
		$list = array();
		foreach ($return_data['table_list'] as $key1 => $val1){
			// 定義折扣類型
			$val1['discount_type_str'] = $this->data['discount_type_label'][$val1['discount_type']];
			$val1['discount_type_class'] = $this->data['_phrase']['promation_type_class'][$val1['discount_type']];

			// 定義折扣狀態
			$val1['discount_status_str'] = $this->data['discount_status_label'][$val1['discount_status']];
			$val1['discount_status_class'] = $this->data['_phrase']['status_class'][$val1['discount_status']];

			// 定義每筆資料的操作連結
			$val1['member_url'] =  '/'.$this->data['uri_first'].'/manual_coupon_member/'.$val1['id'];
			$val1['info_url'] =  '/'.$this->data['uri_first'].'/manual_coupon_info/'.$val1['id'];
			$val1['del_url'] =  '/'.$this->data['uri_first'].'/manual_coupon_del/'.$val1['id'];
			$val1['coupon_notused'] = 0;//未使用
			$val1['coupon_used'] = 0;//已使用

			$list[$val1['id']] = $val1;

			$coupon_ids .= ($coupon_ids == "" ? "" : ",").$val1['id'];
		}
		if ($coupon_ids != ''){
			$sql = "SELECT `coupon_id`, `use_status`, COUNT(*) AS `use_count`
					FROM `member_coupon`
					WHERE `coupon_id` IN (".$coupon_ids.")
					GROUP BY `coupon_id`, `use_status`";
			$result_data = $this->common->get_data($sql);
			if ($result_data['num_rows'] > 0){
				foreach ($result_data['result_data'] as $key1 => $val1){
					if ($val1['use_status'] == 0) $list[$val1['coupon_id']]['coupon_notused'] = $val1['use_count'];
					else $list[$val1['coupon_id']]['coupon_used'] = $val1['use_count'];
				}
			}
		}
		$this->data['table_list'] = $list;
		$this->data['total_rows'] = $return_data['total_rows'];
		$this->data['total_page'] = $return_data['total_page'];

		$this->load->view('/cms/coupon/manual_coupon.html',$this->data);
	}

	public function manual_coupon_add()
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coupon';
		$_SESSION['left_list_sub_class'] = 'manual_coupon';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        // 選單名稱
		$menu_sub_name = $this->common->get_data_f1('title','menu_sub',"name='".$_SESSION['left_list_sub_class']."'");

		// 定義頁面參數
		$this->data['own_pages_title'] = "新增{$menu_sub_name}";																//定義自身頁面標題
		$this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/manual_coupon_add_check';					//定義處理頁面連結
		$this->data['coupon_send_type_label'] = $this->data['_phrase']['coupon_send_type'];	// 定義發送類型標籤
		$this->data['mail_label'] = $this->data['_phrase']['coupon_label']['mail'];	// 定義郵件內容可使用標籤
		$this->data['sms_label'] = $this->data['_phrase']['coupon_label']['sms']; // 定義簡訊內容可使用標籤

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_list'] = $this->history_page->getHistoryToBreadHTML();

        // 選擇會員連結
        $this->data['member_select_url'] = "/ajax_cms/ajax_get_member_list";

        // 折扣類型
        $discount_type_list = $this->data['_phrase']['promation_type'];
        $this->data['discount_type_list'] = $discount_type_list;
        $discount_type = key($discount_type_list);
        $this->data['discount_type'] = $discount_type;

		$this->load->view('/cms/coupon/manual_coupon_add.html',$this->data);
	}

	public function manual_coupon_add_check()
	{
		$table_name = 'coupon';
		$member_list = array();

		// 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

        // 選單名稱
		$menu_sub_name = $this->common->get_data_f1('title','menu_sub',"name='".$_SESSION['left_list_sub_class']."'");

		// 取得coupon最大ID
		$max_id = $this->common->get_data_f1('max(id)',$table_name);

		// 做不同發送類型的會員資料整理
		switch ( $this->input->post('send_type')) {
			case 'all':
        		$sql = "SELECT id FROM member_list WHERE status = 1";
        		$res = $this->common->get_data($sql);
        		if($res['num_rows'] > 0) {
        			$member_list = $res['result_data'];
        		}
        		break;

        	case 'member':
        		foreach ($this->input->post('member_list') as $key => $value) {
        			$member_list[] = array(
        				'id' => $value
        			);
        		}
        		break;

		}

		// 整理輸入資料
        $append_data = array(
        	'lang_code' => $_SESSION['language_code'],
            'discount_status' => ($this->input->post('discount_status') != '') ? $this->input->post('discount_status') : 0,
            'sms_send_status' => ($this->input->post('sms_send_status') != '') ? $this->input->post('sms_send_status') : 0,
            'coupon_type' => 2,
            'status' => 1,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION["admin_acc"]
        );

        // 手動coupon ID從101開始
        if($max_id < 101) {
        	$append_data['id'] = '101';
        }
        $unset_data = array('member_list');
        $input_data = muki_data_arrange($this->input->post(),$append_data,$unset_data);

        // coupon主資料
        $coupon_data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

		$this->db->trans_start();
        $res = $this->common->command('insert',$table_name,$coupon_data,'cms_insert_after',array('MANUAL_COUPON_ADD',"新增{$menu_sub_name}"));

        // 整理coupon發送對象清單
        if($member_list) {
        	foreach ($member_list as $key => $value) {
        		$coupon_send_list[] = array(
        			'member_id' => $value['id'],
		    		'coupon_id' => $res['value'],
		    		'status' => $input_data['status'],
		    		'modifier' => $input_data['modifier'],
		    		'create_time' => $input_data['create_time']
        		);
        	}
        }

        if($coupon_send_list) {
        	// coupon發送對象清單資料
	        $coupon_send_data = array(
	            'filed_data' => $coupon_send_list,
	            'cond' => array()
	        );

        	$res = $this->common->command('insert_batch','coupon_send_list',$coupon_send_data);
        }

        $this->db->trans_complete();

		redirect($_SESSION['go_back_page']['url']);
	}

	public function manual_coupon_info($id)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coupon';
		$_SESSION['left_list_sub_class'] = 'manual_coupon';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        $sql = "SELECT email_subject,email_content,sms_send_status,sms_content
        		FROM coupon
        		WHERE id = {$id} AND coupon_type = 2 ";
        $res = $this->common->get_data($sql,array(),'SINGEL');

        if($res['num_rows'] == 1) {
        	echo "電子郵件標題:{$res['result_data']['email_subject']}<br><br>電子郵件內容:<br>{$res['result_data']['email_content']}<br><br>";
        	if($res['result_data']['sms_send_status'] == 1) {
        		echo "簡訊內容:<br>{$res['result_data']['sms_content']}";
        	}
        }
	}

//手動coupon發送會員列表-----------------------------------------------------------------------------------------------------------

	public function manual_coupon_member($id,$page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coupon';
		$_SESSION['left_list_sub_class'] = 'manual_coupon';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 選單名稱
		$menu_sub_name = '發送會員';

		// 定義頁面參數
		$this->data['own_pages_url'] = '/'.$this->data['uri_first'].'/'.$this->data['uri_second'].'/'.$id;
		$this->data['add_pages_url'] = '/'.$this->data['uri_first'].'/manual_coupon_add';		//定義新增連結
        $this->data['use_status_label'] = $this->data['_phrase']['use_status'];          	//定義狀態名稱
        $this->data['status_label_class'] = $this->data['_phrase']['status_class'];     //定義狀態的CLASS名稱，決定標籤顏色

        $this->data['table_list'] = array();

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_sub_name);

        // 取得麵包屑
        $this->data['bread_list'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','start_time' => '','end_time' => '','use_status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$this->input->post());

		// 定義資料庫搜尋
		$sql = "SELECT a.prefix_code,c.member_name,b.code,b.use_status,
					   if(b.use_date != '0000-00-00 00:00:00',b.use_date,'') AS use_date
				FROM coupon a
					LEFT JOIN member_coupon b ON a.id = b.coupon_id
					LEFT JOIN member_list c ON b.member_id = c.id
				WHERE a.id = {$id} AND a.coupon_type = 2 ";
		if($this->data["keyword"] != "") {
			$sql.= "AND (a.prefix_code like '%{$this->data["keyword"]}%' OR b.code like '%{$this->data["keyword"]}%' OR c.member_name like '%{$this->data["keyword"]}%') ";
		}
		if($this->data['start_time'] != "") {
            $sql.= "AND b.use_date >= '{$this->data['start_time']}' ";
        }
        if($this->data['end_time'] != "") {
            $sql.= "AND b.use_date <= '{$this->data['end_time']}' ";
        }
		if($this->data["use_status_sel"] != "") {
			$sql.= "AND b.use_status = '{$this->data["use_status_sel"]}' ";
		}
		$sql.= " ORDER BY b.use_date DESC ";

		// 定義分頁需要的變數
		$page_variable = array(
			'page' => $page,								//當前頁數
			'base_url' => $this->data['own_pages_url'],		//分頁URL
			'per_page' => $_SESSION['LIST_NUM'],								//每頁顯示筆數
			'uri_segment' => 4,								//URI哪一段為頁數
			'num_links' => 3,								//頁碼前後連結頁數
		);

		// 取得資料
		$return_data = $this->common->select_pages($sql,array(),$page_variable);
		$this->data['table_list'] = $return_data['table_list'];
		$this->data['total_rows'] = $return_data['total_rows'];
		$this->data['total_page'] = $return_data['total_page'];

		$this->load->view('/cms/coupon/manual_coupon_member.html',$this->data);
	}

/* 此處未使用，待日後整理時刪除
//手動多組coupon-----------------------------------------------------------------------------------------------------------
	public function manual_multiple_coupon($page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coupon';
		$_SESSION['left_list_sub_class'] = 'manual_multiple_coupon';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 選單名稱
		$menu_sub_name = $this->common->get_data_f1('title','menu_sub',"name='".$this->data['uri_second']."'");

		// 定義頁面參數
		$this->data['own_pages_url'] = '/'.$this->data['uri_first'].'/'.$this->data['uri_second'];
		$this->data['add_pages_url'] = '/'.$this->data['uri_first'].'/manual_multiple_coupon_add';		//定義新增連結
        $this->data['status_label'] = $this->data['_phrase']['status'];          		//定義狀態名稱
        $this->data['status_label_class'] = $this->data['_phrase']['status_class'];     //定義狀態的CLASS名稱，決定標籤顏色
        $this->data['is_send_label'] = $this->data['_phrase']['is_send'];   			//定義發送狀態名稱
        $this->data['is_send_label_class'] = $this->data['_phrase']['is_send_class'];   //定義發送狀態的CLASS名稱，決定標籤顏色

        $this->data['table_list'] = array();

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_sub_name);

        // 取得麵包屑
        $this->data['bread_list'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','start_time' => '','end_time' => '','is_send_sel' => '','status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$this->input->post());

		// 定義資料庫搜尋
		$coupon_ids = '';
		$sql = "SELECT a.id,a.prefix_code,a.coupon_name,a.start_date,a.end_date,a.is_send,a.status,
					   format(a.achieve_price,0) AS achieve_price,
					   format(a.discount_price,0) AS discount_price,
					   ifnull(count(b.member_id),0) AS member_num,
					   Sum(CASE WHEN b.member_id >= 1 THEN 1 ELSE 0 END) AS coupon_receive,
					   Sum(CASE WHEN b.member_id = 0 THEN 1 ELSE 0 END) AS coupon_notreceived
				FROM coupon a LEFT JOIN member_coupon b ON a.id = b.coupon_id
				WHERE a.id >= 101 AND a.coupon_type = 4 ";
		if($this->data["keyword"] != "") {
			$sql.= "AND (a.prefix_code like '%{$this->data["keyword"]}%' OR a.coupon_name like '%{$this->data["keyword"]}%') ";
		}
		if($this->data['start_time'] != "") {
            $sql.= "AND a.start_date >= '{$this->data['start_time']}' ";
        }
        if($this->data['end_time'] != "") {
            $sql.= "AND a.end_date <= '{$this->data['end_time']}' ";
        }
		if($this->data["is_send_sel"] != "") {
			$sql.= "AND a.is_send = '{$this->data["is_send_sel"]}' ";
		}
		if($this->data["status_sel"] != "") {
			$sql.= "AND a.status = '{$this->data["status_sel"]}' ";
		}
		$sql.= "GROUP BY a.id ORDER BY a.start_date ";

		// 定義分頁需要的變數
		$page_variable = array(
			'page' => $page,								//當前頁數
			'base_url' => $this->data['own_pages_url'],		//分頁URL
			'per_page' => $_SESSION['LIST_NUM'],								//每頁顯示筆數
			'uri_segment' => 3,								//URI哪一段為頁數
			'num_links' => 3,								//頁碼前後連結頁數
		);

		// 取得資料
		$return_data = $this->common->select_pages($sql,array(),$page_variable);
		$list = array();
		foreach ($return_data['table_list'] as $key1 => $val1){
			// 定義每筆資料的操作連結
			$val1['member_url'] =  '/'.$this->data['uri_first'].'/manual_multiple_coupon_member/'.$val1['id'];
			$val1['coupon_notused'] = 0;//未使用
			$val1['coupon_used'] = 0;//已使用

			$list[$val1['id']] = $val1;

			$coupon_ids .= ($coupon_ids == "" ? "" : ",").$val1['id'];
		}
		if ($coupon_ids != ''){
			$sql = "SELECT `coupon_id`, `use_status`, COUNT(*) AS `use_count`
					FROM `member_coupon`
					WHERE `coupon_id` IN (".$coupon_ids.")
					GROUP BY `coupon_id`, `use_status`";
			$result_data = $this->common->get_data($sql);
			if ($result_data['num_rows'] > 0){
				foreach ($result_data['result_data'] as $key1 => $val1){
					if ($val1['use_status'] == 0) $list[$val1['coupon_id']]['coupon_notused'] = $val1['use_count'];
					else $list[$val1['coupon_id']]['coupon_used'] = $val1['use_count'];
				}
			}
		}
		$this->data['table_list'] = $list;
		$this->data['total_rows'] = $return_data['total_rows'];
		$this->data['total_page'] = $return_data['total_page'];

		$this->load->view('/cms/coupon/manual_multiple_coupon.html',$this->data);
	}

	public function manual_coupon_del($id)
	{
		$table_name = 'coupon';

		if($id == ''){
			redirect($_SESSION['go_back_page']['url']);
		}

		$this->data = array(
			'filed_data' => array(),
			'cond' => array('id' => $id,'is_send' => 0)
		);

		// 資料刪除
		$this->common->command('delete',$table_name,$this->data,'cms_delete_after',array('COUPON_DEL','刪除COUPON ID: ('.$id.')'));

		redirect($_SESSION['go_back_page']['url']);
	}

	public function manual_multiple_coupon_add()
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coupon';
		$_SESSION['left_list_sub_class'] = 'manual_multiple_coupon';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        // 選單名稱
		$menu_sub_name = $this->common->get_data_f1('title','menu_sub',"name='".$_SESSION['left_list_sub_class']."'");

		// 定義頁面參數
		$this->data['own_pages_title'] = "新增{$menu_sub_name}";																//定義自身頁面標題
		$this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/manual_multiple_coupon_add_check';					//定義處理頁面連結
		$this->data['coupon_send_type_label'] = $this->data['_phrase']['coupon_send_type'];	// 定義發送類型標籤
		$this->data['mail_label'] = $this->data['_phrase']['coupon_label']['mail'];	// 定義郵件內容可使用標籤
		$this->data['sms_label'] = $this->data['_phrase']['coupon_label']['sms']; // 定義簡訊內容可使用標籤

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_list'] = $this->history_page->getHistoryToBreadHTML();

        // 選擇會員連結
        $this->data['member_select_url'] = "/ajax_cms/ajax_get_member_list";

		$this->load->view('/cms/coupon/manual_multiple_coupon_add.html',$this->data);
	}

	public function manual_multiple_coupon_add_check()
	{
		$table_name = 'coupon';
		$member_list = array();

		// 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

        // 選單名稱
		$menu_sub_name = $this->common->get_data_f1('title','menu_sub',"name='".$_SESSION['left_list_sub_class']."'");

		// 取得coupon最大ID
		$max_id = $this->common->get_data_f1('max(id)',$table_name);

		// 紀錄要生成coupon組數
		$coupon_num = $this->input->post('coupon_num');

		// 整理輸入資料
        $append_data = array(
        	'lang_code' => $_SESSION['language_code'],
        	'send_type' => 'custom',
        	'is_send' => 2,
            'sms_send_status' => 0,
            'coupon_type' => 4,
            'status' => 1,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION["admin_acc"]
        );

        // 手動多組coupon ID從101開始
        if($max_id < 101) {
        	$append_data['id'] = '101';
        }
        $unset_data = array('coupon_num');
        $input_data = muki_data_arrange($this->input->post(),$append_data,$unset_data);

        // coupon主資料
        $coupon_data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

		$this->db->trans_start();
        $res = $this->common->command('insert',$table_name,$coupon_data,'cms_insert_after',array('MANUAL_MULTIPLE_COUPON_ADD',"新增{$menu_sub_name}"));

        if($res['result']) {
        	$this->load->model('coupon_model');
        	$this->coupon_model->manual_multiple_coupon($res['value'],$coupon_num);
        }
        $this->db->trans_complete();

		redirect($_SESSION['go_back_page']['url']);
	}

//手動多組coupon發送會員列表-----------------------------------------------------------------------------------------------------------

	public function manual_multiple_coupon_member($id,$page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coupon';
		$_SESSION['left_list_sub_class'] = 'manual_multiple_coupon';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 選單名稱
		$menu_sub_name = '領取會員';

		//紀錄勾選清單
        if (!isset($_SESSION['ajax_save_check_list'][$_SESSION['left_list_sub_class']])) {
            $_SESSION['ajax_save_check_list'][$_SESSION['left_list_sub_class']] = array();
        }

		// 定義頁面參數
		$this->data['own_pages_url'] = '/'.$this->data['uri_first'].'/'.$this->data['uri_second'].'/'.$id;
		$this->data['add_pages_url'] = '/'.$this->data['uri_first'].'/manual_multiple_coupon_add';		//定義新增連結
        $this->data['use_status_label'] = $this->data['_phrase']['use_status'];          	//定義狀態名稱
        $this->data['status_label_class'] = $this->data['_phrase']['status_class'];     //定義狀態的CLASS名稱，決定標籤顏色
        $this->data['receive_status_label'] = $this->data['_phrase']['receive_status'];
        $this->data['export_pages_url'] = '/'.$this->data['uri_first']."/manual_multiple_coupon_member_export/{$id}";
        $this->data['table_list'] = array();

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_sub_name);

        // 取得麵包屑
        $this->data['bread_list'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','start_time' => '','end_time' => '','receive_status_sel' => '','use_status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$this->input->post());

		// 定義資料庫搜尋
		$sql = "SELECT b.id,if(b.member_id >= 1,c.member_name,'尚未領取') AS member_name,
		               a.prefix_code,b.code,concat(a.prefix_code,b.code) AS full_code,b.use_status,
					   if(b.use_date != '0000-00-00 00:00:00',b.use_date,'') AS use_date
				FROM coupon a
					LEFT JOIN member_coupon b ON a.id = b.coupon_id
					LEFT JOIN member_list c ON b.member_id = c.id
				WHERE a.id = {$id} AND a.coupon_type = 4 ";
		if($this->data["keyword"] != "") {
			$sql.= "AND (concat(a.prefix_code,b.code) like '%{$this->data["keyword"]}%' OR c.member_name like '%{$this->data["keyword"]}%') ";
		}
		if($this->data['start_time'] != "") {
            $sql.= "AND b.use_date >= '{$this->data['start_time']}' ";
        }
        if($this->data['end_time'] != "") {
            $sql.= "AND b.use_date <= '{$this->data['end_time']}' ";
        }
        if($this->data["receive_status_sel"] != '') {
        	if($this->data["receive_status_sel"] == 0) {
        		$sql.= "AND b.member_id = 0 ";
        	} else {
        		$sql.= "AND b.member_id >= 1 ";
        	}
        }
		if($this->data["use_status_sel"] != "") {
			$sql.= "AND b.use_status = '{$this->data["use_status_sel"]}' ";
		}
		$sql.= " ORDER BY b.use_date DESC,b.id ";

		// 定義分頁需要的變數
		$page_variable = array(
			'page' => $page,								//當前頁數
			'base_url' => $this->data['own_pages_url'],		//分頁URL
			'per_page' => $_SESSION['LIST_NUM'],								//每頁顯示筆數
			'uri_segment' => 4,								//URI哪一段為頁數
			'num_links' => 3,								//頁碼前後連結頁數
		);

		// 取得資料
		$return_data = $this->common->select_pages($sql,array(),$page_variable);
		$this->data['table_list'] = $return_data['table_list'];
		$this->data['total_rows'] = $return_data['total_rows'];
		$this->data['total_page'] = $return_data['total_page'];

		foreach ($this->data['table_list'] as $key => $value) {
			// 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($_SESSION['ajax_save_check_list'][$_SESSION['left_list_sub_class']][$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            $this->data['table_list'][$key] = $value;
		}

		$this->load->view('/cms/coupon/manual_multiple_coupon_member.html',$this->data);
	}

	public function manual_multiple_coupon_member_export($id)
	{
		// 定義欄位資料
        $column_label = array(
            array('topic' => '會員姓名', 'width' => 35),
            array('topic' => '序號前綴', 'width' => 15),
            array('topic' => '序號', 'width' => 15),
            array('topic' => '完整序號', 'width' => 15),
            array('topic' => '使用日期', 'width' => 20),
            array('topic' => '使用狀態', 'width' => 12)
        );

        // 定義EXCEL初始化
        $config = array(
            'file_name' => '手動多組coupon序號匯出',
            'Creator' => $_SESSION['admin_acc'],
            'LastModifiedBy' => $_SESSION['admin_acc'],
            'Title' => '手動多組coupon序號匯出',
            'Subject' => '',
            'Description' => '',
            'Keywords' => '',
            'Category' => ''
        );

        $this->load->library('excel',$config);
        $this->excel->getDefaultStyle()->getFont()->setName('微軟正黑體')->setSize(12);   // 預設字型
        $this->excel->getDefaultStyle()->getNumberFormat()->setFormatCode(PHPExcel_Style_NumberFormat::FORMAT_TEXT);    // 全部儲存格：文字

        // 設置當前工作表資訊 (自定義函式)
        $sheet = $this->excel->setWorkSheet(0,'手動多組coupon序號匯出');

        // 設置工作表欄位標頭 (自定義函式)
        $this->excel->setSheetColumnHeader($column_label);

        if(isset($_SESSION['search_data'])) {
            // 定義搜尋陣列
            $search_data = json_decode($_SESSION['search_data'],TRUE);
            $search_data = $search_data['manual_multiple_coupon_member'];
        }

        // 定義搜尋資料
        //  1. 有勾選訂單，依照勾選的訂單來輸出
        //  2. 依照搜尋條件輸出訂單
        $where = "WHERE a.id = {$id} AND a.coupon_type = 4 ";
        if($_SESSION['ajax_save_check_list'][$_SESSION['left_list_sub_class']]) {
            $ids = implode(',', array_keys($_SESSION['ajax_save_check_list'][$_SESSION['left_list_sub_class']]));
            $where.= "AND b.id in ({$ids}) ";
        } else {
        	// 關鍵字搜尋
        	if($search_data["keyword"] != "") {
				$where.= "AND (concat(a.prefix_code,b.code) like '%{$search_data["keyword"]}%' OR c.member_name like '%{$search_data["keyword"]}%') ";
			}

			// 開始使用日期搜尋
			if($search_data['start_time'] != "") {
	            $where.= "AND b.use_date >= '{$search_data['start_time']}' ";
	        }

	        // 結束使用日期搜尋
	        if($search_data['end_time'] != "") {
	            $where.= "AND b.use_date <= '{$search_data['end_time']}' ";
	        }

	        // 領取狀態搜尋
	        if($search_data["receive_status_sel"] != '') {
	        	if($search_data["receive_status_sel"] == 0) {
	        		$where.= "AND b.member_id = 0 ";
	        	} else {
	        		$where.= "AND b.member_id >= 1 ";
	        	}
	        }

	        // 使用狀態搜尋
			if($search_data["use_status_sel"] != "") {
				$where.= "AND b.use_status = '{$search_data["use_status_sel"]}' ";
			}
        }

        // 定義資料庫搜尋
		$sql = "SELECT if(b.member_id >= 1,c.member_name,'尚未領取') AS member_name,
		               a.prefix_code,b.code,concat(a.prefix_code,b.code) AS full_code,
					   if(b.use_date != '0000-00-00 00:00:00',b.use_date,'') AS use_date,
					   b.use_status
				FROM coupon a
					LEFT JOIN member_coupon b ON a.id = b.coupon_id
					LEFT JOIN member_list c ON b.member_id = c.id
				{$where} ";

		$sql.= " ORDER BY b.use_date DESC,b.id ";
		$res = $this->common->get_data($sql);

        if($res['num_rows'] > 0) {
            // 定義輸出資料陣列
            $data['export_data'] = $res['result_data'];

            foreach ($res['result_data'] as $key => $value) {
            	$value['use_status'] = $this->data['_phrase']['use_status'][$value['use_status']];

            	$data['export_data'][$key] = $value;
            }

            // 設置工作表內容 (自定義函式)
            $this->excel->setSheetColumnBody($data['export_data']);

            // 下載檔案 (自定義函式)
            $this->excel->create_file('xlsx');
        } else {
            $_SESSION['SYSTEM_CODE'] = 0;
            $_SESSION['SYSTEM_MESSAGE'] = "查無相關資料";

            $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));     //設定一次性SESSION
            redirect($_SESSION['go_back_page']['url']);
        }
	}
*/

//活動coupon-----------------------------------------------------------------------------------------------------------

	public function activity_coupon($page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coupon';
		$_SESSION['left_list_sub_class'] = 'activity_coupon';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 選單名稱
		$menu_sub_name = $this->common->get_data_f1('title','menu_sub',"name='".$this->data['uri_second']."'");

		// 定義頁面參數
		$this->data['own_pages_url'] = '/'.$this->data['uri_first'].'/'.$this->data['uri_second'];
		$this->data['add_pages_url'] = '/'.$this->data['uri_first'].'/activity_coupon_add';		//定義新增連結
        $this->data['status_label'] = $this->data['_phrase']['status'];          		//定義狀態名稱
        $this->data['status_label_class'] = $this->data['_phrase']['status_class'];     //定義狀態的CLASS名稱，決定標籤顏色
        $this->data['discount_type_label'] = array('' => '全部') + $this->data['_phrase']['promation_type']; //定義促銷類型名稱'
        $this->data['discount_status_label'] = array('' => '全部') + $this->data['_phrase']['status_yesno']; //定義折扣狀態名稱'
        $this->data['table_list'] = array();

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_sub_name);

        // 取得麵包屑
        $this->data['bread_list'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','start_time' => '','end_time' => '','discount_type_sel' => '','discount_status_sel' => '','status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$this->input->post());

		// 定義資料庫搜尋
		$sql = "SELECT id,fixed_code,coupon_name,format(achieve_price,0) AS achieve_price,format(discount_price,0) AS discount_price,
					   start_date,end_date,status,discount_type,use_num,discount_status
				FROM coupon
				WHERE coupon_type = 3 ";
		if($this->data["keyword"] != "") {
			$sql.= "AND (coupon_name like '%{$this->data["keyword"]}%' OR fixed_code like '%{$this->data["keyword"]}%') ";
		}
		if($this->data['start_time'] != "") {
            $sql.= "AND start_date >= '{$this->data['start_time']}' ";
        }
        if($this->data['end_time'] != "") {
            $sql.= "AND end_date <= '{$this->data['end_time']}' ";
        }
        if($this->data["discount_type_sel"] != "") {
			$sql.= "AND discount_type = '{$this->data["discount_type_sel"]}' ";
		}
		if($this->data["discount_status_sel"] != "") {
			$sql.= "AND discount_status = '{$this->data["discount_status_sel"]}' ";
		}
		if($this->data["status_sel"] != "") {
			$sql.= "AND status = '{$this->data["status_sel"]}' ";
		}
		$sql.= "ORDER BY start_date ";

		// 定義分頁需要的變數
		$page_variable = array(
			'page' => $page,								//當前頁數
			'base_url' => $this->data['own_pages_url'],		//分頁URL
			'per_page' => $_SESSION['LIST_NUM'],								//每頁顯示筆數
			'uri_segment' => 3,								//URI哪一段為頁數
			'num_links' => 3,								//頁碼前後連結頁數
		);

		// 取得資料
		$return_data = $this->common->select_pages($sql,array(),$page_variable);
		$this->data['table_list'] = $return_data['table_list'];
		$this->data['total_rows'] = $return_data['total_rows'];
		$this->data['total_page'] = $return_data['total_page'];

		// 定義每筆資料的操作連結
		foreach ($this->data['table_list'] as $key => $value) {
			// 定義折扣類型
			$value['discount_type_str'] = $this->data['discount_type_label'][$value['discount_type']];
			$value['discount_type_class'] = $this->data['_phrase']['promation_type_class'][$value['discount_type']];

			// 定義折扣狀態
			$value['discount_status_str'] = $this->data['discount_status_label'][$value['discount_status']];
			$value['discount_status_class'] = $this->data['_phrase']['status_class'][$value['discount_status']];

			$value['edit_url'] =  '/'.$this->data['uri_first'].'/activity_coupon_edit/'.$value['id'];
			$value['del_url'] =  '/'.$this->data['uri_first'].'/activity_coupon_del/'.$value['id'];

			$this->data['table_list'][$key] = $value;
		}

		$this->load->view('/cms/coupon/activity_coupon.html',$this->data);
	}

	public function activity_coupon_add()
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coupon';
		$_SESSION['left_list_sub_class'] = 'activity_coupon';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        // 選單名稱
		$menu_sub_name = $this->common->get_data_f1('title','menu_sub',"name='".$_SESSION['left_list_sub_class']."'");

		// 定義頁面參數
		$this->data['own_pages_title'] = "新增{$menu_sub_name}";																//定義自身頁面標題
		$this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/activity_coupon_add_check';					//定義處理頁面連結

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_list'] = $this->history_page->getHistoryToBreadHTML();

        // 折扣類型
        $discount_type_list = $this->data['_phrase']['promation_type'];
        $this->data['discount_type_list'] = $discount_type_list;
        $discount_type = key($discount_type_list);
        $this->data['discount_type'] = $discount_type;

		$this->load->view('/cms/coupon/activity_coupon_add.html',$this->data);
	}

	public function activity_coupon_add_check()
	{
		$table_name = 'coupon';

		// 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

		// 整理輸入資料
        $append_data = array(
        	'lang_code' => $_SESSION['language_code'],
        	'coupon_type' => 3,
        	'send_type' => 'all',
            'status' => ($this->input->post('status') != '') ? $this->input->post('status') : 0,
            'discount_status' => ($this->input->post('discount_status') != '') ? $this->input->post('discount_status') : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION["admin_acc"]
        );
        $unset_data = array('id');
        $input_data = muki_data_arrange($this->input->post(),$append_data,$unset_data);

        // 新增資料
        $this->data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        // 選單名稱
		$menu_sub_name = $this->common->get_data_f1('title','menu_sub',"name='".$_SESSION['left_list_sub_class']."'");

        $this->common->command('insert',$table_name,$this->data,'cms_insert_after',array('ACTIVITY_COUPON_ADD',"新增{$menu_sub_name}"));

		redirect($_SESSION['go_back_page']['url']);
	}

	public function activity_coupon_edit($id)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coupon';
		$_SESSION['left_list_sub_class'] = 'activity_coupon';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        // 選單名稱
		$menu_sub_name = $this->common->get_data_f1('title','menu_sub',"name='".$_SESSION['left_list_sub_class']."'");

		// 定義頁面參數
		$this->data['own_pages_title'] = "修改{$menu_sub_name}";				//定義自身頁面標題
		$this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/activity_coupon_edit_check';	//定義處理頁面連結

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_list'] = $this->history_page->getHistoryToBreadHTML();

        // 折扣類型
        $discount_type_list = $this->data['_phrase']['promation_type'];
        $this->data['discount_type_list'] = $discount_type_list;
        $discount_type = key($discount_type_list);
        $this->data['discount_type'] = $discount_type;

        // 顯示資料
		$sql = "select * from coupon where id = '".$id."'";
		$result_data = $this->common->select_edit($sql);
		$this->data['form_list'] = $result_data;

		// 整理資料
		$this->data['form_list']['achieve_price'] = ceil($this->data['form_list']['achieve_price']);
		$this->data['form_list']['discount_price'] = ceil($this->data['form_list']['discount_price']);
		$this->load->view('/cms/coupon/activity_coupon_edit.html',$this->data);
	}

	public function activity_coupon_edit_check()
	{
		$table_name = 'coupon';

		// 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

		// 整理輸入資料
		$id = $this->input->post('id');
		$append_data = array(
			'status' => ($this->input->post('status') != '') ? $this->input->post('status') : 0,
			'discount_status' => ($this->input->post('discount_status') != '') ? $this->input->post('discount_status') : 0,
			'modify_time' => date('Y-m-d H:i:s'),
			'modifier' => $_SESSION["admin_acc"]
		);
        $input_data = muki_data_arrange($this->input->post(),$append_data,array('id'));

		// 修改資料
		$this->data = array(
			'filed_data' => $input_data,
			'cond' => array('id' => $id)
		);

        // 選單名稱
		$menu_sub_name = $this->common->get_data_f1('title','menu_sub',"name='".$_SESSION['left_list_sub_class']."'");

		$this->common->command('update',$table_name,$this->data,'cms_update_after',array('ACTIVITY_COUPON_EDIT',"修改{$menu_sub_name} ID: ({$id})"));

		redirect($_SESSION['go_back_page']['url']);
	}
}