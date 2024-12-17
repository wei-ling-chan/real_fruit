<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Email_message extends CI_Model
{
	protected $CI;

    /**
     * 預設變數
     *
     * debug_mode : debug模式
     * display_show : 固定顯示(0:否、1:是)
     *
    **/
    public $debug_mode = FALSE;
    public $display_show = FALSE;

	public function __construct($config = array())
	{
		// 呼叫模型(Model)的建構函數
		parent::__construct();

		// 分配 CodeIgniter 的資源
	    $this->CI =& get_instance();

	    // 讀取phpemailer library
	    $this->CI->load->library('phpemailer');
	    $this->phpemailer = $this->CI->phpemailer;

	    // 讀取公用 model
	    $this->common = $this->CI->common;

		// 取得片語集資料
		$this->phrase_list = $this->config->item('phrase');

		// 取得網站資訊資料
        $system_conf_data = $this->common->get_system_conf();
        $this->website_info = $system_conf_data['WEBSITE_INFO'];

        // 取得首頁區塊資料
        $this->CI->load->model('common/website_common');
        $code = array('logo');
        $get_index_block_res = $this->website_common->get_index_block_data($code);
        $this->logo = (isset($get_index_block_res['result_data']['logo']['pic'])) ? base_url($get_index_block_res['result_data']['logo']['pic']) : '';


        /**
         * 基本參數定義
         *
         * is_test : 是否開啟測試模式(0:否、1:是)
         * now_date : 現在日期
         * now_time : 現在時間
         * email_files_path : email檔案位置
         * replace_label_common : 常用替換標籤
         * phrase : 片語
         *
        **/
        $this->is_test = 0;
        $this->now_date = date('Y-m-d');
        $this->now_time = date('Y-m-d H:i:s');
        $this->email_files_path = 'email';
        $this->replace_label_common = array(
            '[name]' => '名字',
            '[service_name]' => '網站名稱',
            '[create_time]' => '通知時間',
            '[account]' => '會員帳號'
        );
        $this->phrase = array(
            // 替換標籤
            'replace_label' => array(
                'member_register_notice' => $this->replace_label_common + array('[member_login_link]' => '會員中心連結'),
                'member_forget_password_notice' => $this->replace_label_common + array('[forget_password_link]' => '會員忘記密碼連結'),
                'orders_create_notice' => $this->replace_label_common + array('[member_login_link]' => '會員中心連結', '[orders_number]' => '訂單編號'),
                'orders_finish_notice' => $this->replace_label_common + array('[member_login_link]' => '會員中心連結', '[orders_number]' => '訂單編號'),
                'orders_cancel_notice' => $this->replace_label_common + array('[member_login_link]' => '會員中心連結', '[orders_number]' => '訂單編號'),
                'orders_shipping_notice' => $this->replace_label_common + array('[member_login_link]' => '會員中心連結', '[orders_number]' => '訂單編號'),
                'contact_us_notice' => $this->replace_label_common,
                'send_contact_reply' => $this->replace_label_common
            )
        );

        /**
         * 預設控制項
         *
         * debug_mode : debug模式
         * display_show : 固定顯示(0:否、1:是)
         *
        **/
        $default_config = array(
            'debug_mode' => $this->debug_mode,
            'display_show' => $this->display_show
        );

        // 合併控制項
        $config = array_merge($default_config, $config);

        // 初始化
        $this->initialize($config);
	}

/**
 * 優先初始化
 *
 * @param   array       $config
 * @return  object
 */

    public function initialize($config = array())
    {
        // 根據是否開啟測試模式，來定義傳送網址
        if (isset($_SERVER['HTTP_HOST']) && ($_SERVER['HTTP_HOST'] == 'www.muki.module.shopping.com' || $_SERVER['HTTP_HOST'] == 'shopping.muki001.com')){
            $this->debug_mode = TRUE;
        }

        // 根據config資料設定預設變數
        foreach ($config as $key => $val) {
            if (isset($this->$key)) {
                $this->$key = $val;
            }
        }

        return $this;
    }

//會員 ==================================================================================

/**
 * 會員註冊通知信
 * @param  array 	$member_data 	會員資料
 * @param  int 		$is_send_admin 	是否發送給管理員(0:不發送，1:發送)
 * @return
 */

	public function member_register_notice($member_data, $is_send_admin=0)
	{
		// 取得寄信設定
        $sending_info = $this->common->get_sending_data('member_register_notice');
        if(isset($sending_info['subject'])){
            // 取得信件標籤
            $mail_label = $this->get_replace_label($sending_info['name']);

	        foreach ($sending_info as $key1 => $val1) {
	        	foreach ($mail_label as $key2 => $val2) {
	        		if(strstr($val1, $key2)){
	        			//名稱
	        			if($key2 == '[name]' && isset($member_data['member_name'])){
	        				$sending_info[$key1] = str_replace($key2, $member_data['member_name'], $sending_info[$key1]);
	        			}
	        			//網站名稱
	        			else if($key2 == '[service_name]'){
	        				$sending_info[$key1] = str_replace($key2, $this->website_info['service_name'], $sending_info[$key1]);
	        			}
	        			//通知時間
	        			else if($key2 == '[create_time]' && isset($member_data['create_time'])){
	        				$sending_info[$key1] = str_replace($key2, $member_data['create_time'], $sending_info[$key1]);
	        			}
	        			//會員帳號
	        			else if($key2 == '[account]'){
	        				$sending_info[$key1] = str_replace($key2, $member_data['account'], $sending_info[$key1]);
	        			}

	        			//會員中心連結
	        			else if($key2 == '[member_login_link]'){
	        				$member_login_url = base_url("/website_member");
	        				$member_login_link = "<a href=\"{$member_login_url}\" target=\"_blank\">{$this->website_info['service_name']}會員中心</a>";
	        				$sending_info[$key1] = str_replace($key2, $member_login_link, $sending_info[$key1]);
	        			}
	        		}
	        	}
	        }

	        // 主旨
			$subject = $sending_info['subject'];

			$data = array(
				'logo' => $this->logo,
				'greetings' => $sending_info['greetings'],
				'content' => nl2br($sending_info['content']),
				'blessings' => $sending_info['blessings'],
			);

			$content = $this->load->view("{$this->email_files_path}/{$sending_info['view_url']}", $data, TRUE);
			$content.= $this->mail_footer();

            // 寄送處理
            return $this->send_action($member_data['email'], $sending_info['name'], $subject, $content, $is_send_admin);
		}
	}

/**
 * 會員忘記密碼通知信
 * @param  array 	$member_data 	會員資料
 * @param  string 	$new_password 	新密碼
 * @param  int 		$is_send_admin 	是否發送給管理員(0:不發送，1:發送)
 * @return
 */

	public function member_forget_password_notice($member_data, $new_password, $is_send_admin=0)
	{
		// md5編碼，以會員編號、會員帳號、會員姓名、「password_temp_verification」組合而成
		$md5_code = md5($member_data['id'].$member_data['account'].$member_data['member_name'].'password_temp_verification');
		$password_temp_check_url = base_url("/website_member/password_temp/{$md5_code}");

		// 取得寄信設定
        $sending_info = $this->common->get_sending_data('member_forget_password_notice');
        if(isset($sending_info['subject'])){
            // 取得信件標籤
            $mail_label = $this->get_replace_label($sending_info['name']);

	        foreach ($sending_info as $key1 => $val1) {
	        	foreach ($mail_label as $key2 => $val2) {
	        		if(strstr($val1, $key2)){
	        			//名稱
	        			if($key2 == '[name]' && isset($member_data['member_name'])){
	        				$sending_info[$key1] = str_replace($key2, $member_data['member_name'], $sending_info[$key1]);
	        			}
	        			//網站名稱
	        			else if($key2 == '[service_name]'){
	        				$sending_info[$key1] = str_replace($key2, $this->website_info['service_name'], $sending_info[$key1]);
	        			}
	        			//通知時間
	        			else if($key2 == '[create_time]' && isset($member_data['create_time'])){
	        				$sending_info[$key1] = str_replace($key2, $member_data['create_time'], $sending_info[$key1]);
	        			}
	        			//會員帳號
	        			else if($key2 == '[account]'){
	        				$sending_info[$key1] = str_replace($key2, $member_data['account'], $sending_info[$key1]);
	        			}

	        			//忘記密碼連結
	        			else if($key2 == '[forget_password_link]'){
	        				$forget_password_link = "<a href=\"{$password_temp_check_url}\" target=\"_blank\">{$password_temp_check_url}</a>";
	        				$sending_info[$key1] = str_replace($key2, $forget_password_link, $sending_info[$key1]);
	        			}
	        		}
	        	}
	        }

			// 主旨
			$subject = $sending_info['subject'];

			$data = array(
				'logo' => $this->logo,
				'greetings' => $sending_info['greetings'],
				'content' => nl2br($sending_info['content']),
				'blessings' => $sending_info['blessings'],
			);

			$content = $this->load->view("{$this->email_files_path}/{$sending_info['view_url']}", $data, TRUE);
			$content.= $this->mail_footer();

			// 寄送處理
            return $this->send_action($member_data['email'], $sending_info['name'], $subject, $content, $is_send_admin);
		}
	}

//訂單 ==================================================================================

/**
 * 訂單成立通知信
 * @param  array 	$send_data 	訂單資料
 * @param  int 		$is_send_admin 	是否發送給管理員(0:不發送，1:發送)
 * @return
 */

	public function orders_create_notice($send_data, $is_send_admin=0)
	{
		// 取得訂單資訊
		$orders_data = $send_data['orders_data'];
		// 取得訂單會員資訊
    	$orders_member_info_data = $send_data['orders_member_info'];

		// 取得寄信設定
        $sending_info = $this->common->get_sending_data('orders_create_notice');
        if(isset($sending_info['subject'])){
            // 取得信件標籤
            $mail_label = $this->get_replace_label($sending_info['name']);

	        foreach ($sending_info as $key1 => $val1) {
	        	foreach ($mail_label as $key2 => $val2) {
	        		if(strstr($val1, $key2)){
	        			//名稱
	        			if($key2 == '[name]' && isset($orders_member_info_data['member_name'])){
	        				$sending_info[$key1] = str_replace($key2, $orders_member_info_data['member_name'], $sending_info[$key1]);
	        			}
	        			//網站名稱
	        			else if($key2 == '[service_name]'){
	        				$sending_info[$key1] = str_replace($key2, $this->website_info['service_name'], $sending_info[$key1]);
	        			}
	        			//通知時間
	        			else if($key2 == '[create_time]' && isset($orders_data['orders_time'])){
	        				$sending_info[$key1] = str_replace($key2, $orders_data['orders_time'], $sending_info[$key1]);
	        			}
	        			//會員帳號
	        			else if($key2 == '[account]'){
	        				$sending_info[$key1] = str_replace($key2, $orders_data['member_account'], $sending_info[$key1]);
	        			}

	        			//會員中心連結
	        			else if($key2 == '[member_login_link]'){
	        				$member_login_url = base_url("/website_member");
	        				$member_login_link = "<a href=\"{$member_login_url}\" target=\"_blank\">{$this->website_info['service_name']}會員中心</a>";
	        				$sending_info[$key1] = str_replace($key2, $member_login_link, $sending_info[$key1]);
	        			}
	        			//訂單編號
	        			else if($key2 == '[orders_number]'){
	        				$sending_info[$key1] = str_replace($key2, $orders_data['orders_number'], $sending_info[$key1]);
	        			}
	        		}
	        	}
	        }
	    }

        // 定義訂單明細產品類型狀態名稱
        $orders_detail_product_type_label = $this->phrase_list['orders_detail_product_type'];

    	// 定義訂單狀態
        //$orders_data['orders_status_str'] = $this->phrase_list['orders_status'][$orders_data['orders_status']];

        // 定義繳費方式
        $orders_data['payment_method_str'] = $this->phrase_list['orders_payment_method'][$orders_data['payment_method']];

        // 定義配送方式
        $orders_data['delivery_method_str'] = isset($orders_data['delivery_method'])?$this->phrase_list['orders_delivery_method'][$orders_data['delivery_method']]:'';

        // 定義繳費時間
        $orders_data['payment_time'] = isset($orders_data['payment_time']) AND ($orders_data['payment_time'] != '0000-00-00 00:00:00') ? $orders_data['payment_time'] : '';

        // 繳費方式為ATM才處理
        if($orders_data['payment_method'] == 'atm') {
        	if(isset($orders_data['payment_result'])){
	            // 解析交易資訊
	            if($orders_data['payment_result'] == '' || $orders_data['payment_result'] == 'null'){
	        		$orders_data['payment_result'] = '{}';
	        	}
	            $orders_data['payment_result_data'] = json_decode($orders_data['payment_result'], TRUE);
	        }
	        else{
	        	$orders_data['payment_result_data'] = array();
	        }
        }

        // 定義發票類型
        $orders_data['invoice_type_str'] = isset($orders_data['invoice_type']) && $orders_data['invoice_type'] != ''?$this->phrase_list['orders_invoice_type'][$orders_data['invoice_type']]:'';

        // 處理金額顯示
        $orders_data['ori_total_format'] = number_format($orders_data['ori_total']);
        $orders_data['orders_total_format'] = number_format($orders_data['orders_total']);

        // 取得訂單明細資料
        foreach ($send_data['orders_detail_data'] as $key => $value) {
        	$value['real_price_format'] = number_format($value['real_price']);
        	$value['total_price_format'] = number_format($value['total_price']);

        	$send_data['orders_detail_data'][$key] = $value;
        }
    	$orders_detail_data = array(
    		1 => $send_data['orders_detail_data'], //一般
    	);

    	// 訂購地址
    	$orders_member_info_data['member_full_address'] = $orders_member_info_data['member_zip_code'].' '.$orders_member_info_data['member_city_name'].$orders_member_info_data['member_area_name'].$orders_member_info_data['member_address'];

    	// 收件地址
    	$orders_member_info_data['recipient_full_address'] = $orders_member_info_data['recipient_zip_code'].' '.$orders_member_info_data['recipient_city_name'].$orders_member_info_data['recipient_area_name'].$orders_member_info_data['recipient_address'];

    	// 有找到訂單資料，否則回到訂單列表頁
		if(isset($orders_data) AND isset($orders_detail_data) AND isset($orders_member_info_data)) {
			if(isset($sending_info['subject'])){
		        // 主旨
				$subject = $sending_info['subject'];

				$data = array(
					'logo' => $this->logo,
					'greetings' => $sending_info['greetings'],
					'content' => nl2br($sending_info['content']),
					'blessings' => $sending_info['blessings'],
					'orders_detail_product_type_label' => $orders_detail_product_type_label,
					'orders_data' => $orders_data,
					'orders_detail_data' => $orders_detail_data,
					'orders_member_info_data' => $orders_member_info_data,
				);

				$content = $this->load->view("{$this->email_files_path}/{$sending_info['view_url']}", $data, TRUE);
				$content.= $this->mail_footer();

				// 寄送處理
                return $this->send_action($orders_member_info_data['member_email'], $sending_info['name'], $subject, $content, $is_send_admin);
			}
		}
	}

/**
 * 訂單完成通知信
 * @param  array 	$orders_data 	訂單資料
 * @param  int 		$is_send_admin 	是否發送給管理員(0:不發送，1:發送)
 * @return
 */

	public function orders_finish_notice($orders_data, $is_send_admin=0)
	{
		// 取得寄信設定
        $sending_info = $this->common->get_sending_data('orders_finish_notice');
        if(isset($sending_info['subject'])){
            // 取得信件標籤
            $mail_label = $this->get_replace_label($sending_info['name']);

	        foreach ($sending_info as $key1 => $val1) {
	        	foreach ($mail_label as $key2 => $val2) {
	        		if(strstr($val1, $key2)){
	        			//名稱
	        			if($key2 == '[name]' && isset($orders_data['member_name'])){
	        				$sending_info[$key1] = str_replace($key2, $orders_data['member_name'], $sending_info[$key1]);
	        			}
	        			//網站名稱
	        			else if($key2 == '[service_name]'){
	        				$sending_info[$key1] = str_replace($key2, $this->website_info['service_name'], $sending_info[$key1]);
	        			}
	        			//通知時間
	        			else if($key2 == '[create_time]' && isset($orders_data['create_time'])){
	        				$sending_info[$key1] = str_replace($key2, $orders_data['create_time'], $sending_info[$key1]);
	        			}
	        			//會員帳號
	        			else if($key2 == '[account]'){
	        				$sending_info[$key1] = str_replace($key2, $orders_data['account'], $sending_info[$key1]);
	        			}

	        			//訂單編號
	        			else if($key2 == '[orders_number]'){
	        				$sending_info[$key1] = str_replace($key2, $orders_data['orders_number'], $sending_info[$key1]);
	        			}
	        			//會員中心連結
		        		else if($key2 == '[member_login_link]'){
		        			if($orders_data['email_type'] == 'member'){
		        				$member_login_url = base_url("/website_member");
		        				$member_login_link = "<a href=\"{$member_login_url}\" target=\"_blank\">{$this->website_info['service_name']}會員中心</a>";
		        				$sending_info[$key1] = str_replace($key2, $member_login_link, $sending_info[$key1]);
		        			}
	        			}
	        		}
	        	}
	        }

	        // 主旨
			$subject = $sending_info['subject'];

			$data = array(
				'logo' => $this->logo,
				'greetings' => $sending_info['greetings'],
				'content' => nl2br($sending_info['content']),
				'blessings' => $sending_info['blessings'],
			);

			$content = $this->load->view("{$this->email_files_path}/{$sending_info['view_url']}", $data, TRUE);
			$content.= $this->mail_footer();

			// 寄送處理
            return $this->send_action($orders_data['email'], $sending_info['name'], $subject, $content, $is_send_admin);
		}
	}

/**
 * 訂單取消通知信
 * @param  array 	$orders_data 	訂單資料
 * @param  int 		$is_send_admin 	是否發送給管理員(0:不發送，1:發送)
 * @return
 */

	public function orders_cancel_notice($orders_data, $is_send_admin=0)
	{
		// 取得寄信設定
        $sending_info = $this->common->get_sending_data('orders_cancel_notice');
        if(isset($sending_info['subject'])){
            // 取得信件標籤
            $mail_label = $this->get_replace_label($sending_info['name']);

	        foreach ($sending_info as $key1 => $val1) {
	        	foreach ($mail_label as $key2 => $val2) {
	        		if(strstr($val1, $key2)){
	        			//名稱
	        			if($key2 == '[name]' && isset($orders_data['name'])){
	        				$sending_info[$key1] = str_replace($key2, $orders_data['name'], $sending_info[$key1]);
	        			}
	        			//網站名稱
	        			else if($key2 == '[service_name]'){
	        				$sending_info[$key1] = str_replace($key2, $this->website_info['service_name'], $sending_info[$key1]);
	        			}
	        			//通知時間
	        			else if($key2 == '[create_time]' && isset($orders_data['create_time'])){
	        				$sending_info[$key1] = str_replace($key2, $orders_data['create_time'], $sending_info[$key1]);
	        			}
	        			//會員帳號
	        			else if($key2 == '[account]'){
	        				$sending_info[$key1] = str_replace($key2, $orders_data['account'], $sending_info[$key1]);
	        			}

	        			//訂單編號
	        			else if($key2 == '[orders_number]'){
	        				$sending_info[$key1] = str_replace($key2, $orders_data['orders_number'], $sending_info[$key1]);
	        			}
	        			//會員中心連結
		        		else if($key2 == '[member_login_link]'){
		        			if($orders_data['email_type'] == 'member'){
		        				$member_login_url = base_url("/website_member");
		        				$member_login_link = "<a href=\"{$member_login_url}\" target=\"_blank\">{$this->website_info['service_name']}會員中心</a>";
		        				$sending_info[$key1] = str_replace($key2, $member_login_link, $sending_info[$key1]);
		        			}
	        			}
	        		}
	        	}
	        }

	        // 主旨
			$subject = $sending_info['subject'];

			$data = array(
				'logo' => $this->logo,
				'greetings' => $sending_info['greetings'],
				'content' => nl2br($sending_info['content']),
				'blessings' => $sending_info['blessings'],
			);

			$content = $this->load->view("{$this->email_files_path}/{$sending_info['view_url']}", $data, TRUE);
			$content.= $this->mail_footer();

			// 寄送處理
            return $this->send_action($orders_data['email'], $sending_info['name'], $subject, $content, $is_send_admin);
		}
	}

/**
 * 訂單出貨通知信
 * @param  array 	$orders_data 	訂單資料
 * @param  int 		$is_send_admin 	是否發送給管理員(0:不發送，1:發送)
 * @return
 */

	public function orders_shipping_notice($orders_data, $is_send_admin=0)
	{
		// 取得寄信設定
        $sending_info = $this->common->get_sending_data('orders_shipping_notice');
        if(isset($sending_info['subject'])){
            // 取得信件標籤
            $mail_label = $this->get_replace_label($sending_info['name']);

	        foreach ($sending_info as $key1 => $val1) {
	        	foreach ($mail_label as $key2 => $val2) {
	        		if(strstr($val1, $key2)){
	        			//名稱
	        			if($key2 == '[name]' && isset($orders_data['member_name'])){
	        				$sending_info[$key1] = str_replace($key2, $orders_data['member_name'], $sending_info[$key1]);
	        			}
	        			//網站名稱
	        			else if($key2 == '[service_name]'){
	        				$sending_info[$key1] = str_replace($key2, $this->website_info['service_name'], $sending_info[$key1]);
	        			}
	        			//通知時間
	        			else if($key2 == '[create_time]' && isset($orders_data['create_time'])){
	        				$sending_info[$key1] = str_replace($key2, $orders_data['create_time'], $sending_info[$key1]);
	        			}
	        			//會員帳號
	        			else if($key2 == '[account]'){
	        				$sending_info[$key1] = str_replace($key2, $orders_data['account'], $sending_info[$key1]);
	        			}

	        			//會員中心連結
	        			else if($key2 == '[member_login_link]'){
	        				$member_login_url = base_url("/website_member");
	        				$member_login_link = "<a href=\"{$member_login_url}\" target=\"_blank\">{$this->website_info['service_name']}會員中心</a>";
	        				$sending_info[$key1] = str_replace($key2, $member_login_link, $sending_info[$key1]);
	        			}
	        			//訂單編號
	        			else if($key2 == '[orders_number]'){
	        				$sending_info[$key1] = str_replace($key2, $orders_data['orders_number'], $sending_info[$key1]);
	        			}
	        		}
	        	}
	        }

	        // 主旨
			$subject = $sending_info['subject'];

			$data = array(
				'logo' => $this->logo,
				'greetings' => $sending_info['greetings'],
				'content' => nl2br($sending_info['content']),
				'blessings' => $sending_info['blessings'],
			);

			$content = $this->load->view("{$this->email_files_path}/{$sending_info['view_url']}", $data, TRUE);
			$content.= $this->mail_footer();

			// 寄送處理
            return $this->send_action($orders_data['email'], $sending_info['name'], $subject, $content, $is_send_admin);
		}
	}

//其它 ==================================================================================

/**
 * 聯絡我們通知信
 * @param  array    $send_data          傳送資料(因為連絡我們不限定會員可用)
 * @param  string   $ask_content        詢問內容
 * @param  int      $is_send_admin      是否發送給管理員(0:不發送，1:發送)
 * @return
 */

    public function contact_us_notice($send_data, $ask_content, $is_send_admin=1)
    {
        // 取得寄信設定
        $sending_info = $this->common->get_sending_data('contact_us_notice');
        if(isset($sending_info['subject'])){
            // 取得信件標籤
            $mail_label = $this->get_replace_label($sending_info['name']);

            foreach ($sending_info as $key1 => $val1) {
                foreach ($mail_label as $key2 => $val2) {
                    if(strstr($val1, $key2)){
                        //名稱
                        if($key2 == '[name]' && isset($send_data['name'])){
                            $sending_info[$key1] = str_replace($key2, $send_data['name'], $sending_info[$key1]);
                        }
                        //網站名稱
                        else if($key2 == '[service_name]'){
                            $sending_info[$key1] = str_replace($key2, $this->website_info['service_name'], $sending_info[$key1]);
                        }
                        //通知時間
                        else if($key2 == '[create_time]' && isset($send_data['create_time'])){
                            $sending_info[$key1] = str_replace($key2, $send_data['create_time'], $sending_info[$key1]);
                        }
                        //會員帳號
                        else if($key2 == '[account]' && isset($send_data['account'])){
                            $sending_info[$key1] = str_replace($key2, $send_data['account'], $sending_info[$key1]);
                        }
                    }
                }
            }

            // 主旨
            $subject = $sending_info['subject'] .'-'.$send_data['subject'];

            // 定義表格資料
            $table_content = array(
                array('topic'=>$send_data['subject'],'content' => nl2br($ask_content)),
            );
            $connection_table_content = array(
            	array('name'=>$send_data['name'],'email'=>$send_data['email'],'company' => $send_data['company'],'tel' => $send_data['tel']),
            );

            $data = array(
                'logo' => $this->logo,
                'greetings' => $sending_info['greetings'],
                'content' => nl2br($sending_info['content']),
                'table_topic' => '留言內容',
                'table_content' => $table_content,
                'connection_table_topic' => '聯絡資訊',
                'connection_table_content' => $connection_table_content,
                'blessings' => $sending_info['blessings'],
            );

            $content = $this->load->view("{$this->email_files_path}/{$sending_info['view_url']}", $data, TRUE);
            $content.= $this->mail_footer();

            $admin_data = array(
                'logo' => $this->logo,
                'greetings' => "管理員您好：",
                'content' => nl2br($sending_info['content']),
                'table_topic' => '客戶留言內容',
                'table_content' => $table_content,
                'connection_table_topic' => '聯絡資訊',
                'connection_table_content' => $connection_table_content,                  
                'blessings' => "請確認訊息並盡快回覆客戶，謝謝您。",
            );

            $admin_content=$this->load->view("{$this->email_files_path}/{$sending_info['view_url']}", $admin_data, TRUE);
 			$admin_content.= $this->mail_footer();
 			$admin_subject= '[與我們聯絡]-'.$send_data['subject']."-".$send_data['name'];

            // 寄送處理
            return $this->send_action($send_data['email'], $sending_info['name'], $subject, $content, $is_send_admin,$admin_subject,$admin_content);
        }
    }

    public function inquiry_notice($send_data, $ask_content, $is_send_admin=1)
    {
        // 取得寄信設定
        $sending_info = $this->common->get_sending_data('inquiry_notice');	
        if(isset($sending_info['subject'])){
            // 取得信件標籤
            $mail_label = $this->get_replace_label($sending_info['name']);

            foreach ($sending_info as $key1 => $val1) {
                foreach ($mail_label as $key2 => $val2) {
                    if(strstr($val1, $key2)){
                        //名稱
                        if($key2 == '[name]' && isset($send_data['name'])){
                            $sending_info[$key1] = str_replace($key2, $send_data['name'], $sending_info[$key1]);
                        }
                        //網站名稱
                        else if($key2 == '[service_name]'){
                            $sending_info[$key1] = str_replace($key2, $this->website_info['service_name'], $sending_info[$key1]);
                        }
                        //通知時間
                        else if($key2 == '[create_time]' && isset($send_data['create_time'])){
                            $sending_info[$key1] = str_replace($key2, $send_data['create_time'], $sending_info[$key1]);
                        }
                        //會員帳號
                        else if($key2 == '[account]' && isset($send_data['account'])){
                            $sending_info[$key1] = str_replace($key2, $send_data['account'], $sending_info[$key1]);
                        }
                    }
                }
            }

            // 主旨
            $subject = $sending_info['subject'];

            // 定義表格資料
            $table_content = array(
                array('topic' => $send_data['subject'],'content' => nl2br($ask_content)),
            );
            $connection_table_content = array(
            	array('name'=>$send_data['name'],'email'=>$send_data['email'],'company' => $send_data['company'],'tel' => $send_data['tel']),
            );            

            $base_url= substr(base_url(),0,-1);

            $data = array(
                'logo' => $this->logo,
                'greetings' => $sending_info['greetings'],
                'content' => nl2br($sending_info['content']),
                'product_list'=>$send_data['product_list'],
                'table_topic' => '留言內容',
                'table_content' => $table_content,
                'connection_table_topic' => '聯絡資訊',
                'connection_table_content' => $connection_table_content,                  
                'blessings' => $sending_info['blessings'],
                'base_url' =>$base_url,
                'product_auto_quote' => isset($send_data['product_auto_quote'])? $send_data['product_auto_quote']: ''
            );

            $content = $this->load->view("{$this->email_files_path}/{$sending_info['view_url']}", $data, TRUE);


            $content.= $this->mail_footer();

            $admin_data = array(
                'logo' => $this->logo,
                'greetings' => "管理員您好：",
                'content' => nl2br($sending_info['content']),
                'product_list'=>$send_data['product_list'],
                'table_topic' => '客戶留言內容',
                'table_content' => $table_content,
                'connection_table_topic' => '聯絡資訊',
                'connection_table_content' => $connection_table_content,                  
                'blessings' => "請確認訊息並盡快回覆客戶，謝謝您。",
                'base_url' =>$base_url,
                'product_auto_quote' => isset($send_data['product_auto_quote'])? $send_data['product_auto_quote']: ''		        
            );


            $admin_content=$this->load->view("{$this->email_files_path}/{$sending_info['view_url']}", $admin_data, TRUE);
 			$admin_content.= $this->mail_footer();
 			$admin_subject= '[與我們詢價]-'.$send_data['subject']."-".$send_data['name'];

            // 寄送處理
            return $this->send_action($send_data['email'], $sending_info['name'], $subject, $content, $is_send_admin,$admin_subject,$admin_content);
        }
    }
/**
 * 聯絡我們回覆通知信
 * @param  array    $send_data          傳送資料(因為連絡我們不限定會員可用)
 * @param  datetime $ask_time           詢問時間
 * @param  string   $ask_content        詢問內容
 * @param  string   $reply_content      回覆內容
 * @param  int      $is_send_admin      是否發送給管理員(0:不發送，1:發送)
 * @return
 */

    public function send_contact_reply($send_data, $ask_time, $ask_content, $reply_content, $is_send_admin=1)
    {
        // 取得寄信設定
        $sending_info = $this->common->get_sending_data('send_contact_reply');
        if(isset($sending_info['subject'])){
            // 取得信件標籤
            $mail_label = $this->get_replace_label($sending_info['name']);

            foreach ($sending_info as $key1 => $val1) {
                foreach ($mail_label as $key2 => $val2) {
                    if(strstr($val1, $key2)){
                        //名稱
                        if($key2 == '[name]' && isset($send_data['name'])){
                            $sending_info[$key1] = str_replace($key2, $send_data['name'], $sending_info[$key1]);
                        }
                        //網站名稱
                        else if($key2 == '[service_name]'){
                            $sending_info[$key1] = str_replace($key2, $this->website_info['service_name'], $sending_info[$key1]);
                        }
                        //通知時間
                        else if($key2 == '[create_time]' && isset($send_data['create_time'])){
                            $sending_info[$key1] = str_replace($key2, $send_data['create_time'], $sending_info[$key1]);
                        }
                        //會員帳號
                        else if($key2 == '[account]' && isset($send_data['account'])){
                            $sending_info[$key1] = str_replace($key2, $send_data['account'], $sending_info[$key1]);
                        }
                    }
                }
            }

            // 主旨
            $subject = $sending_info['subject'];

            // 定義表格資料
            $table_content = array(
                array('topic' => '留言時間','content' => $ask_time),
                array('topic' => '留言內容','content' => nl2br($ask_content)),
                array('topic' => "{$this->website_info['service_name']}回覆內容", 'content' => $reply_content)
            );

            $data = array(
                'logo' => $this->logo,
                'greetings' => $sending_info['greetings'],
                'content' => nl2br($sending_info['content']),
                'table_topic' => '留言資訊',
                'table_content' => $table_content,
                'blessings' => $sending_info['blessings'],
            );

            $content = $this->load->view("{$this->email_files_path}/{$sending_info['view_url']}", $data, TRUE);
            $content.= $this->mail_footer();

            // 寄送處理
            return $this->send_action($send_data['email'], $sending_info['name'], $subject, $content, $is_send_admin);
        }
    }








/**
 * 登入驗證
 * @param  array    $send_data          傳送資料
 * @param  string   $captcha            驗證碼
 * @param  int      $is_send_admin      是否發送給管理員(0:不發送，1:發送)
 * @return
 */

    public function login_validate_notice($send_data, $captcha, $is_send_admin=1)
    {
        // 取得寄信設定
        $sending_info = $this->common->get_sending_data('login_validate_notice');
        if(isset($sending_info['subject'])){
            // 取得信件標籤
            $mail_label = $this->get_replace_label($sending_info['name']);

            foreach ($sending_info as $key1 => $val1) {
                foreach ($mail_label as $key2 => $val2) {
                    if(strstr($val1, $key2)){
                        //名稱
                        if($key2 == '[name]' && isset($send_data['name'])){
                            $sending_info[$key1] = str_replace($key2, $send_data['name'], $sending_info[$key1]);
                        }
                        //網站名稱
                        else if($key2 == '[service_name]'){
                            $sending_info[$key1] = str_replace($key2, $this->website_info['service_name'], $sending_info[$key1]);
                        }
                        //通知時間
                        else if($key2 == '[create_time]' && isset($send_data['create_time'])){
                            $sending_info[$key1] = str_replace($key2, $send_data['create_time'], $sending_info[$key1]);
                        }
                        //會員帳號
                        else if($key2 == '[account]' && isset($send_data['account'])){
                            $sending_info[$key1] = str_replace($key2, $send_data['account'], $sending_info[$key1]);
                        }
                    }
                }
            }

            // 主旨
            $subject = $sending_info['subject'];

            // 定義表格資料
            $table_content = array(
                array('topic'=>$send_data['subject'],'content' => nl2br($captcha)),
            );

            $data = array(
                'logo' => $this->logo,
                'greetings' => $sending_info['greetings'],
                'content' => nl2br($sending_info['content']),
                'table_topic' => '登入驗證',
                'table_content' => $table_content,
                'blessings' => $sending_info['blessings'],
            );

            $content = $this->load->view("{$this->email_files_path}/{$sending_info['view_url']}", $data, TRUE);
            $content.= $this->mail_footer();

            // 寄送處理
            return $this->send_action($send_data['email'], $sending_info['name'], $subject, $content, $is_send_admin);
        }
    }










/**
 * 取得替換標籤
 *
 * @param  string       $mail_name              信件名稱
 * @return
 */
    public function get_replace_label($mail_name='')
    {
        // 定義替換標籤，有找到對應的信件就回傳蓋內容，反之回傳常用標籤
        $replace_label = isset($this->phrase['replace_label'][$mail_name]) ? $this->phrase['replace_label'][$mail_name] : $this->replace_label_common;

        return $replace_label;
    }

// 共用方法------------------------------------------------------------------------------------------

/**
 * 寄送處理
 *
 * @param  string       $mail                   mail
 * @param  string       $mail_name              信件名稱
 * @param  string       $subject                主旨
 * @param  string       $content                內容
 * @param  int          $is_send_admin          是否發送給管理員(0:不發送，1:發送)
 * @return
 */
    public function send_action($mail, $mail_name, $subject, $content, $is_send_admin, $admin_subject='', $admin_content='') {
        $errors = [];
        
        // 固定顯示為TRUE或是否開啟測試模式為TRUE，就直接顯示信件內容，反之做寄信處理
        if ($this->display_show OR $this->debug_mode) {
            echo $content;
            exit;
        } else {
            // 寄送郵件
            $res = $this->phpemailer->send_mail($mail, $subject, $content);
            
            // 如果返回值不是空值，則表示有錯誤，將錯誤訊息加入到錯誤陣列中
            if (!empty($res)) {
                $errors[] = $res;
            }

            if ($is_send_admin == 1) {
                // 寄送管理員信件            
                if (!empty($admin_subject) && !empty($admin_content)) {
                    $adminRes = $this->_send_admin_mail($mail_name, $admin_subject, $admin_content);
                } else {
                    $adminRes = $this->_send_admin_mail($mail_name, $subject, $content);
                }

                // 如果管理員信件返回值不是空值，則表示有錯誤，將錯誤訊息加入到錯誤陣列中
                if (!empty($adminRes)) {
                    $errors[] = $adminRes;
                }
            }
        }
        
        // 處理錯誤訊息
        if (!empty($errors)) {
            // 你可以在這裡記錄錯誤或返回錯誤訊息
            return implode('; ', $errors);
        }
        
        // 成功時可以選擇返回 true 或不返回任何值
        return;
    }


/**
 * 寄送管理員信件
 *
 * @param  string 		$mail_name 				信件名稱
 * @param  string 		$subject    			主旨
 * @param  string 		$content    			內容
 * @return
 */
	private function _send_admin_mail($mail_name, $subject, $content)
	{
        // 取得寄信設定
        $sending_info = $this->common->get_sending_data($mail_name);

        $admin_email=$this->common->get_admin_email();



        // 存在該寄信資訊，且內容不為空才處理
        if($admin_email != '') {
	        // 將email以分號區隔
	        // $receiving_data = explode(';', $sending_info['admin_email']);
	        $receiving_data = explode(';', $admin_email);



	        // 如果有資料存在才寄送
	        if($receiving_data) {
		        // 寄送郵件
                return $this->phpemailer->send_mail($receiving_data, $subject, $content);
	        }
	    }
        return '未取得管理員郵件地址，無法寄送郵件。請檢查 全站設定>收信管理 的郵件設定。';
	}

/**
 * 信件頁尾內容
 *
 * @return
 */
	private function mail_footer()
	{
		$content = '＊ 此信件為系統發出信件，請勿直接回覆，感謝您的配合！＊';

		$data = array(
			'content' => $content,
			'service_name' => $this->website_info['service_name'],
			'service_address' => $this->website_info['service_address'],
			'service_tel' => $this->website_info['service_tel'],
			'service_fax' => $this->website_info['service_fax'],
			'service_email' => $this->website_info['service_email']
		);

		return $this->load->view("{$this->email_files_path}/footer.html", $data, true);
	}
}

?>