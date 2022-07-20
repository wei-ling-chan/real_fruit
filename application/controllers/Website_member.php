<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Website_member extends WEBSITE_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}

		// 判斷是否登入
		$this->is_login('/website/login');
	}

//首頁-----------------------------------------------------------------------------------------------------------

	public function index()
	{
		redirect("/{$this->data['uri_first']}/member_profile");
	}

// 會員資料管理------------------------------------------------------------------------------------------------

    public function member_profile()
    {
        // 讀取會員model
        $this->load->model('website_member_model');

        /**
         * 定義頁面參數
         *
         * data_check_url : 定義會員資料修改處理頁面連結
         * password_check_url : 定義會員密碼修改處理頁面連結
         *
        **/
        $this->data['data_check_url'] = "/{$this->data['uri_first']}/member_profile_check";
        $this->data['password_check_url'] = "/{$this->data['uri_first']}/member_profile_password_check";

        /**
         * 定義狀態參數
         *
         * gender_label : 定義性別名稱
         *
        **/
        $this->data['gender_label'] = $this->data['_phrase']['gender'];

        // 取得會員資料
        $search_data = array(
            'id' => $_SESSION['member_info']['id']
        );
        $res = $this->website_member_model->get_member_data($search_data, 'SINGLE');
        $this->data['detail_data'] = $res['result_data'];

        // 整理會員生日選取
        $birthday_expload = explode('-', $this->data['detail_data']['birthday']);
        $this->data['detail_data']['birthday_year'] = $birthday_expload[0];
        $this->data['detail_data']['birthday_month'] = $birthday_expload[1];
        $this->data['detail_data']['birthday_day'] = $birthday_expload[2];

        $this->load->view('website/member/member_profile.html',$this->data);
    }

    // 會員資料修改處理
    public function member_profile_check()
    {
        // 讀取會員model
        $this->load->model('website_member_model');

        // 做XSS處理
        $post_data = $this->input->post(NULL,TRUE);

        // 有送出資料才做處理，反之顯示錯誤訊息
        if($post_data) {
            // 整理資料
            $append_data = array(
                'birthday' => "{$post_data['birthday_year']}-{$post_data['birthday_month']}-{$post_data['birthday_day']}",
                'modify_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['member_info']['account']
            );
            $unset_data = array(
                'id',
                'birthday_year',
                'birthday_month',
                'birthday_day'
            );
            $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

            //處理上傳圖片
            if(isset($post_data['pic'])){
                if(file_exists($post_data['pic']['url'])){
                    $pic_size = $this->data['_pic_size_list']['member_pic'];
                    $pic = 'member_'.$post_data['pic']['name'];
                    if (!is_dir("./assets/uploads/{$pic_size}")) mkdir("./assets/uploads/{$pic_size}", 0777);
                    copy($post_data['pic']['url'], "./assets/uploads/{$pic_size}/{$pic}");

                    $input_data['pic'] = $pic;
                }
            }

            // 定義修改條件
            $cond = array('id' => $post_data['id']);

            // 修改會員資料
            $res = $this->website_member_model->update_member_data($input_data, $cond);

            if($res['result']) {
                // 取得會員資料
                $search_data = array(
                    'id' => $post_data['member_id']
                );
                $res = $this->website_member_model->get_member_data($search_data,'SINGLE');

                if($res['num_rows'] == 1) {
                    $member_data = $res['result_data'];

                    // 紀錄會員資料
                    $_SESSION['member_info'] = array(
                        'id' => $member_data['id'],
                        'account' => $member_data['account'],
                        'member_name' => $member_data['member_name'],
                        'email' => $member_data['email'],
                        'mobile' => $member_data['mobile']
                    );
                }
                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['member']['modify_completed'];

                //設定一次性SESSION
                $this->session->mark_as_flash('WEBSITE_MESSAGE');

                redirect("/{$this->data['uri_first']}/member_profile");
            } else {
                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['member']['modify_failed'];

                //設定一次性SESSION
                $this->session->mark_as_flash('WEBSITE_MESSAGE');

                redirect("/{$this->data['uri_first']}/member_profile");
            }
        } else {
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['member']['abnormal_operation'];

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/member_profile");
        }
    }

    // 會員密碼修改處理
    public function member_profile_password_check()
    {
        // 讀取會員model
        $this->load->model('website_member_model');

        // 做XSS處理
        $post_data = $this->input->post(NULL,TRUE);

        // 取得會員資料
        $search_data = array(
            'id' => $post_data['id']
        );
        $res = $this->website_member_model->get_member_data($search_data, 'SINGLE');
        $member_data = $res['result_data'];

        if($member_data['password'] != md5($post_data['old_password'])) {
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['member']['input_error'];
        } else if($member_data['password'] == md5($post_data['password'])) {
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['member']['same_as_past'];
        } else {
            // 整理資料
            $append_data = array(
                'password' => md5($post_data['password']),
                'modify_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['member_info']['account']
            );

            $unset_data = array(
                'id',
                'old_password',
                'password_check'
            );
            $input_data = muki_data_arrange($post_data,$append_data,$unset_data);
            $cond = array('id' => $post_data['id']);

            // 修改會員資料
            $res = $this->website_member_model->update_member_data($input_data, $cond);

            if($res['result']) {
                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['member']['password_modify_completed'];
            } else {
                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['member']['password_modify_failed'];
            }
        }

        //設定一次性SESSION
        $this->session->mark_as_flash('WEBSITE_MESSAGE');

        redirect("/{$this->data['uri_first']}/member_profile");
    }

// 購買紀錄------------------------------------------------------------------------------------------------

    public function member_orders_list($page=1)
    {
        // 讀取訂單model
        $this->load->model('shopping/orders_model');

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 10,                               //每頁顯示筆數
            'uri_segment' => 3,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得訂單資料
        $search_data = array(
            'member_id' => $_SESSION['member_info']['id']
        );
        $res = $this->orders_model->get_orders_data($search_data, 'pages', $page_variable);
        $this->data['list_num'] = $res['total_rows'];
        $this->data['list_data'] = $res['table_list'];

        // 取得銀行資訊
        $sql = "SELECT content FROM system_conf
                WHERE code = 'CONNECTION_INFO'";

        $bank = $this->common->get_data($sql, [], 'SINGLE');
        $this->data['bank_data'] = json_decode($bank['result_data']['content'], TRUE);

        // 整理包裹資料
        foreach ($this->data['list_data'] as $key => $value) {
            // 取件方式
            $value['delivery_method_str'] = $this->data['_phrase']['orders_delivery_method'][$value['delivery_method']];

            // 定義繳費方式
            $value['payment_method_str'] = $this->data['_phrase']['orders_payment_method'][$value['payment_method']];

            // 定義繳費狀態
            // _phrase繳費狀態 KEY ,('0' => '未付款 (Unpaid)', '1' => '已付款 (Paid)', '9' => '退款 (Refund)'
            $value['payment_status_key'] = $value['payment_status'];             
            $value['payment_status_str'] = $this->data['_phrase']['orders_payment_status'][$value['payment_status']];

            // 定義訂單狀態
            $value['orders_status_str'] = $this->data['_phrase']['orders_status'][$value['orders_status']];

            // 取件地點回傳結果不為空才處理
            // if($value['shipping_location_return_result'] != '') {
            //     // 解析取件地點結果
            //     $value['shipping_location_return_result'] = json_decode($value['shipping_location_return_result'], TRUE);
            // }

            // 定義信用卡付款頁連結
            $payment_md5_parameter = md5($value['orders_number'].$value['member_account'].$value['orders_total'].'.0000');

            // 定義操作連結
            $value['payment_url'] = "/{$this->data['uri_first']}/member_payment_cash_paymemt/{$payment_md5_parameter}";
            $value['view_url'] = "/{$this->data['uri_first']}/member_payment_view/{$value['id']}";

            $this->data['list_data'][$key] = $value;
        }

        $this->load->view('website/member/member_orders_list.html',$this->data);
    }

// 我的購物金------------------------------------------------------------------------------------------------

    public function member_coupon($page=1)
    {
        // 讀取會員model
        $this->load->model('website_member_model');

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 10,                               //每頁顯示筆數
            'uri_segment' => 3,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得會員coupon資料
        $search_data = array(
            'member_id' => $_SESSION['member_info']['id']
        );
        $res = $this->website_member_model->get_member_coupon_data($search_data, 'pages', $page_variable);
        $this->data['list_num'] = $res['total_rows'];
        $this->data['list_data'] = $res['table_list'];

        // 整理資料
        foreach ($this->data['list_data'] as $key => $value) {
            // 定義使用狀態名稱
            $value['use_status_str'] = "{$value['use_date_format']} {$this->data['_phrase']['coupon_use_status'][$value['use_status']]}";

            // 定義即將到期狀態名稱
            $value['soon_status_str'] = "{$value['use_date_format']} {$this->data['_phrase']['coupon_soon_status'][$value['soon_status']]}";

            // 定義有效日期區間
            $value['date_group'] = "{$value['start_date_format']} ~ {$value['end_date_format']}";

            $this->data['list_data'][$key] = $value;
        }

        $this->load->view('website/member/member_coupon.html',$this->data);
    }

// 我的紅利點數------------------------------------------------------------------------------------------------

    public function member_coin($show_type=1, $page=1)
    {
        // 讀取會員model
        $this->load->model('website_member_model');

        // 載入紅利library、model
        $this->load->library('shopping/coin');
        $this->load->model('shopping/coin_model');

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * my_coin_pages_url : 定義我的紅利頁面連結
         * overdue_coin_pages_url : 定義逾期紅利頁面連結
         *
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$show_type}";
        $this->data['my_coin_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/1";
        $this->data['overdue_coin_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/2";

        $this->data['show_type'] = $show_type;

        // 取得紅利資訊，並記錄紅利比率
        $coin_info = $this->coin_model->get_coin_info();
        $this->data['coin_ratio'] = $coin_info['coin_ratio'];

        // 取得剩餘紅利
        $this->data['available_coin'] = $this->coin->get_member_available_coin($_SESSION['member_info']['id']);

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 10,                               //每頁顯示筆數
            'uri_segment' => 4,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得會員紅利資料
        $search_data = array(
            'member_id' => $_SESSION['member_info']['id'],
            'is_overdue' => $show_type
        );
        $res = $this->website_member_model->get_member_coin_data($search_data, 'pages', $page_variable);
        $this->data['list_num'] = $res['total_rows'];
        $this->data['list_data'] = $res['table_list'];

        // 整理資料
        foreach ($this->data['list_data'] as $key => $value) {
            // 定義有效日期區間
            $value['date_group'] = "{$value['effective_date_format']} ~ {$value['failure_date_format']}";

            $this->data['list_data'][$key] = $value;
        }


        $this->load->view('website/member/member_coin.html',$this->data);
    }

// 我的信箱------------------------------------------------------------------------------------------------

    public function member_mail_list()
    {
        $this->load->view('website/member/member_mail_list.html',$this->data);
    }

    public function member_mail_detailed()
    {
        $this->load->view('website/member/member_mail_detailed.html',$this->data);
    }

// 我的收藏------------------------------------------------------------------------------------------------

    public function member_favorite()
    {
        $this->load->view('website/member/member_favorite.html',$this->data);
    }

}