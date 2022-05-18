<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');


use yidas\linePay\Client;

class Website extends WEBSITE_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}

        if(isset($this->data['uri_second']) && $this->data['uri_second'] != ''){
            //清除地圖搜尋關鍵字
            if(!strstr($this->data['uri_second'], 'map')){
                unset($_SESSION['MAP_SEARCH']);
            }
        }
        //取得model
        $this->load->model('website_model');
        $this->load->model('website_product_model');
	}


//取得驗證碼---------------------------------------------------------------------------------

    public function line_pay_test()
    {
        $orders_data = array(
            'id'=> '20308',
            'orders_total' => '1',
            'discount_price' => '90',
            'orders_number' => 'T'.time(),
        );

        $orders_detail_data = array();
        $orders_detail_data[] = array(
            'product_id' => 40,
            'product_name' => '經典原味 一斤',
            'product_img' => '',
            'amount' => 1,
            'sales_price' => 1,
        );

        $url_data = array(
            'confirmUrl' =>'muki3',
            'cancelUrl' =>  'muki3',
        );
        $this->load->library('cash_flow/cash_linepay');
        $res = $this->cash_linepay->create_cash_orders($orders_data,$orders_detail_data,$url_data);
    }

//取得驗證碼---------------------------------------------------------------------------------

    public function get_captcha()
    {
        $config = array('numberOutput' => TRUE, 'session_var' => $this->data['_captcha_name']);
        $this->load->library('captcha',$config);
        $code = $this->captcha->CreateImage();
    }

// 首頁-----------------------------------------------------------------------------------------------------------

	public function index()
	{
        //橫幅
        $banner = $this->website_model->get_banner_list();

        $this->data['block_list']=$this->website_model->get_home_block_list();

        $this->data['ori_dir'] = './assets/uploads/ori/';
        // muki_printr($this->data['block_list']);
        // exit;

        $this->data['banner'] = $banner;
        //定義banner圖片路近
        $this->data['banner_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/";

        //取得商品分類第一層
        $search_data = array(
            'level' => 1
        );
        $product_category1 = $this->website_product_model->get_product_category_level($search_data);
        // muki_printr($product_category1);exit;
        $this->data['product_category1'] = $product_category1['result_data'];
        //定義商品份類圖片路近
        $this->data['product_category_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_category_pic']}/";

        //推薦
        $recommend_list = $this->website_model->get_recommend_list();
// muki_printr($recommend_list);exit;
        $this->data['recommend_list'] = $recommend_list;
        //定義推薦圖片路近
        $this->data['product_category2_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_category2_pic']}/";

        //news
        $news_index = $this->website_model->get_news_index();
        $this->data['news_index'] = $news_index['result_data'];


        
        $this->data['uri_second']="home";

        // muki_printr($this->data);exit;
		$this->load->view('website/index.html',$this->data);
	}


// 登錄頁-----------------------------------------------------------------------------------------------------------

    public function login()
    {
        // 讀取會員model
        $this->load->model('website_member_model');

        // 讀取cookie helper
        $this->load->helper('cookie');

        // 讀取驗證碼輸入顯示library
        $this->load->library('captcha_input_show');

        // 初始化驗證碼紀錄值
        $this->captcha_input_show->init_record_value('website_login_captcha_input_num');

        // 檢查驗證碼顯示紀錄值是否有大於等於錯誤最大值
        $this->data['captcha_input_show_res'] = $this->captcha_input_show->check_record_value('website_login_captcha_input_num', 3);

        /**
         * 定義頁面參數
         *
         * check_url : 定義處理頁面連結
         * captcha_url : 定義驗證碼連結
         * forget_password_url : 定義忘記密碼連結
         * register_url : 定義註冊連結
         * facebook_login_url : 定義facebook登入頁面連結
         * line_login_url : 定義line登入頁面連結
        **/
        $this->data['check_url'] = "/{$this->data['uri_first']}/login_check";
        $this->data['captcha_url'] = base_url("{$this->data['uri_first']}/get_captcha");
        // $this->data['forget_password_url'] = "/{$this->data['uri_first']}/forget_password";
        $this->data['forget_password_url'] = "javascript:;";
        $this->data['register_url'] = "javascript:;";
        // $this->data['facebook_login_url'] = "/website_community/facebook_send";
        // $this->data['line_login_url'] = "/website_community/line_send";
        $this->data['facebook_login_url'] = "javascript:;";
        $this->data['line_login_url'] = "javascript:;";

        // 已登入的話導向會員專區，反之處理登入頁面要顯示的資訊
        if(isset($_SESSION['member_info'])) {
            redirect('/website_member');
        } else {
            // 取得記住帳號資料
            $website_remember = get_cookie('website_remember');

            // 有找到紀錄帳號資料才處理，反之帳號設定空值
            if($website_remember != '') {
                // 取得會員資料
                $search_data = array(
                    'remember_encryption_key' => $website_remember
                );
                $res = $this->website_member_model->get_member_data($search_data, 'SINGLE');

                // 有找到資料就記錄帳號，反之就不記錄
                if($res['num_rows'] == 1) {
                    $member_data = $res['result_data'];

                    $this->data['account'] = $member_data['account'];
                } else {
                    $this->data['account'] = '';
                }
            } else {
                $this->data['account'] = '';
            }

            $this->load->view('website/login.html',$this->data);
        }
    }

    public function login_check()
    {
        // 讀取會員model
        $this->load->model('website_member_model');

        // 讀取驗證碼輸入顯示library
        $this->load->library('captcha_input_show');

        // 輸入資料做XSS處理
        $post_data = $this->input->post(NULL, TRUE);

        // 定義驗證碼session名稱
        $captcha_name = $this->data['_captcha_name'];

        // 檢查驗證碼顯示紀錄值是否有大於等於錯誤最大值
        $captcha_input_show_res = $this->captcha_input_show->check_record_value('website_login_captcha_input_num', 3);

        if($captcha_input_show_res AND !isset($_SESSION[$captcha_name])) {
            $_SESSION['WEBSITE_MESSAGE'] = '驗證碼不存在，請再次輸入';

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/login");
        }else if($captcha_input_show_res AND $_SESSION[$captcha_name] != $post_data['captcha']) {
            $_SESSION['WEBSITE_MESSAGE'] = '驗證碼錯誤，請再次輸入';

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/login");
        }else {
            // 取得會員資料
            $search_data = array(
                'account' => $post_data['account']
            );
            $res = $this->website_member_model->get_member_data($search_data, 'SINGLE');

            if($res['num_rows'] == 1) {
                $member_data = $res['result_data'];

                if($member_data['password'] == md5($post_data['password'])) {
                    // 紀錄會員資料
                    $_SESSION['member_info'] = array(
                        'id' => $member_data['id'],
                        'account' => $member_data['account'],
                        'member_name' => $member_data['member_name'],
                        'email' => $member_data['email'],
                        'mobile' => $member_data['mobile']
                    );

                    // 判斷是否有勾選記住帳號
                    if(isset($post_data['remember']) AND $post_data['remember'] == 1) {
                        // 紀錄記住帳號資訊
                        $this->load->helper('cookie');

                        // 加密key公式: md5(會員ID###gap###會員帳號)，###gap###為間隔字串
                        $cookie_value = md5("{$member_data['id']}###gap###{$member_data['account']}");
                        set_cookie('website_remember',$cookie_value, 1209600);
                    }

                    // 寫入驗證碼顯示紀錄值(初始化)
                    $this->captcha_input_show->write_record_value('website_login_captcha_input_num', 'initial');

                    // 存在返回連結，就跳回返回連結，反之回首頁
                    if(isset($_SESSION['back_link'])) {
                        $back_link = $_SESSION['back_link'];
                        unset($_SESSION['back_link']);

                        redirect($back_link);
                    } else {
                        redirect('/');
                    }

                } else {
                    // 寫入驗證碼顯示紀錄值(寫入錯誤次數)
                    $this->captcha_input_show->write_record_value('website_login_captcha_input_num');

                    $_SESSION['WEBSITE_MESSAGE'] = '密碼輸入錯誤';

                    //設定一次性SESSION
                    $this->session->mark_as_flash('WEBSITE_MESSAGE');

                    redirect("/{$this->data['uri_first']}/login");
                }
            } else {
                // 寫入驗證碼顯示紀錄值(寫入錯誤次數)
                $this->captcha_input_show->write_record_value('website_login_captcha_input_num');

                $_SESSION['WEBSITE_MESSAGE'] = '輸入的帳號不存在';

                //設定一次性SESSION
                $this->session->mark_as_flash('WEBSITE_MESSAGE');

                redirect("/{$this->data['uri_first']}/login");
            }
        }
    }

    // 登入頁，購物車使用
    public function login_by_cart()
    {
        if($_SERVER['HTTP_REFERER'] == base_url('website_shopping/cart_step2')) {
            $_SESSION['back_link'] = $_SERVER['HTTP_REFERER'];

            redirect("{$this->data['uri_first']}/login");
        } else {
            $_SESSION['WEBSITE_MESSAGE'] = '非正常操作';

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect('/');
        }
    }

    public function logout()
    {
        if(isset($_SESSION['member_info'])) {
            //定義要刪除的SESSION
            $unset_session_item = array('member_info');

            //一次刪除多個SESSION
            $this->session->unset_userdata($unset_session_item);
        }

        redirect("/");
    }

// 註冊頁-----------------------------------------------------------------------------------------------------------

    public function register()
    {
        /**
         * 定義頁面參數
         *
         * check_url : 定義處理頁面連結
         * captcha_url : 定義驗證碼連結
         * login_url : 定義登入頁面連結
         * facebook_login_url : 定義facebook登入頁面連結
        **/
        $this->data['check_url'] = "/{$this->data['uri_first']}/register_check";
        $this->data['captcha_url'] = base_url("{$this->data['uri_first']}/get_captcha");
        $this->data['login_url'] = "/{$this->data['uri_first']}/login";

        // 已登入的話導向會員專區
        if(isset($_SESSION['member_info'])) {
            redirect('/website_member');
        } else {
            //  存在暫存註冊資料就紀錄，反之紀錄預設資料
            if(isset($_SESSION['temp_registered_data'])) {
                $this->data['temp_registered_data'] = $_SESSION['temp_registered_data'];
            } else {
                $this->data['temp_registered_data'] = array(
                    'account' => '',
                    'member_name' => '',
                    'birthday_year' => '',
                    'birthday_month' => '',
                    'birthday_day' => '',
                    'phone' => '',
                    'mobile' => '',
                    'email' => ''
                );
            }

            // 取得首頁區塊資料
            $code = array('terms_content');
            $get_index_block_res = $this->website_common->get_index_block_data($code);

            // 取得使用條款內容內容
            $this->data['terms_content'] = $get_index_block_res['result_data']['terms_content']['content'];

            $this->load->view('website/register.html',$this->data);
        }
    }

    public function register_check()
    {
        // 讀取會員model
        $this->load->model('website_member_model');

        // 輸入資料做XSS處理
        $post_data = $this->input->post(NULL,TRUE);

        $_SESSION['temp_register_data'] = array(
            'account' => $post_data['account'],
            'member_name' => $post_data['member_name'],
            'birthday_year' => $post_data['birthday_year'],
            'birthday_month' => $post_data['birthday_month'],
            'birthday_day' => $post_data['birthday_day'],
            'phone' => $post_data['phone'],
            'mobile' => $post_data['mobile'],
            'email' => $post_data['email']
        );

        // 定義驗證碼session名稱
        $captcha_name = $this->data['_captcha_name'];

        if(!isset($_SESSION[$captcha_name])) {
            $_SESSION['WEBSITE_MESSAGE'] = '驗證碼不存在，請再次輸入';

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/register");
        }else if($_SESSION[$captcha_name] != $post_data['captcha']) {
            $_SESSION['WEBSITE_MESSAGE'] = '驗證碼錯誤，請再次輸入';

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/register");
        }else {
            // 檢查會員帳號
            $member_account_repeat = $this->website_member_model->check_member_account($post_data['account']);

            if(!$member_account_repeat) {
                // 整理要寫入的會員資料
                $append_data = array(
                    'password' => md5($post_data['password']),
                    'birthday' => "{$post_data['birthday_year']}-{$post_data['birthday_month']}-{$post_data['birthday_day']}",
                    'status' => 1,
                    'create_time' => date('Y-m-d H:i:s'),
                    'modifier' => '前台註冊'
                );
                $unset_data = array('password_check', 'birthday_year', 'birthday_month', 'birthday_day', 'captcha', 'check_terms');
                $insert_filed_data = muki_data_arrange($post_data,$append_data,$unset_data);

                // 新增會員
                $res = $this->website_member_model->insert_member_data($insert_filed_data);
                $member_id = $res['value'];

                if($res['result']) {
                    // 取得會員資料
                    $search_data = array(
                        'id' => $member_id
                    );
                    $res = $this->website_member_model->get_member_data($search_data,'SINGLE');

                    if($res['num_rows'] == 1) {
                        $member_data = $res['result_data'];

                        // 寄送會員註冊通知信
                        $this->load->library('auto_message/email_message');
                        $filed_data = array(
                            'member_name' => $member_data['member_name'],
                            'create_time' => $member_data['create_time'],
                            'account' => $member_data['account'],
                            'email' => $member_data['email']
                        );
                        $this->email_message->member_register_notice($filed_data, 1);

                        // 紀錄會員資料
                        $_SESSION['member_info'] = array(
                            'id' => $member_data['id'],
                            'account' => $member_data['account'],
                            'member_name' => $member_data['member_name'],
                            'email' => $member_data['email'],
                            'mobile' => $member_data['mobile']
                        );
                    }

                    // 移除暫存註冊資料
                    unset($_SESSION['temp_register_data']);

                    redirect("/");
                } else {
                    $_SESSION['WEBSITE_MESSAGE'] = '註冊會員失敗錯誤，請在試一次或聯絡網站管理員處理，謝謝';

                    //設定一次性SESSION
                    $this->session->mark_as_flash('WEBSITE_MESSAGE');

                    //redirect("/{$this->data['uri_first']}/register");
                }
            } else {
                $_SESSION['WEBSITE_MESSAGE'] = '此帳號已重覆註冊，請換一個帳號再次嘗試';

                //設定一次性SESSION
                $this->session->mark_as_flash('WEBSITE_MESSAGE');

                redirect("/{$this->data['uri_first']}/register");
            }
        }
    }

//產品列表-----------------------------------------------------------------------------------------------------------

    public function product_list($category_id='1', $page=1)
    {
        //定義所選分類id
        $this->data['category_id'] = $category_id;
        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/$category_id";

        // 取得選單資料
        $search_data = array(
            'level' => 1
        );
        $product_category1 = $this->website_product_model->get_product_category_level($search_data);
        // muki_printr($product_category1);exit;
        $this->data['product_category1'] = $product_category1['result_data'];
        //定義商品分類圖片路近
        $this->data['product_category_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_category_pic']}/";
        $this->data['product_category_icon_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_category_icon']}/";

        // 取得產品分類麵包屑
        $this->data['bread_data'] = $this->website_product_model->get_product_category_bread($category_id, $this->data['own_pages_url']);

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 18,                                //每頁顯示筆數
            'uri_segment' => 4,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得列表資料
        $search_data = array(
            'level'=>2,
        );

        //定義搜尋條件-------------------------------------------------
        //分類第一層id
        if($category_id!=1){
            $search_data['parent_id']= $category_id;
        }
        //header關鍵字
        $this->data['search_keyword'] = isset($_GET['search_keyword'])? $_GET['search_keyword']:'';
        if(isset($_GET['search_keyword'])){
            $search_data['keyword'] = $_GET['search_keyword'];
        }

        //搜尋單位
        $this->data['ring_type'] = isset($_GET['ring_type']) ? $_GET['ring_type'] : '';
        if (isset($_GET['ring_type'])) {
            $search_data['ring_type'] = $_GET['ring_type'];
        }

        //OD
        $this->data['od_min'] = isset($_GET['od_min']) ? $_GET['od_min'] : '';
        if (isset($_GET['od_min'])) {
            $search_data['od_min'] = $_GET['od_min'];
        }
        $this->data['od_max'] = isset($_GET['od_max']) ? $_GET['od_max'] : '';
        if (isset($_GET['od_max'])) {
            $search_data['od_max'] = $_GET['od_max'];
        }

        //ID
        $this->data['id_min'] = isset($_GET['id_min']) ? $_GET['id_min'] : '';
        if (isset($_GET['id_min'])) {
            $search_data['id_min'] = $_GET['id_min'];
        }
        $this->data['id_max'] = isset($_GET['id_max']) ? $_GET['id_max'] : '';
        if (isset($_GET['id_max'])) {
            $search_data['id_max'] = $_GET['id_max'];
        }

        //BT
        $this->data['bt_min'] = isset($_GET['bt_min']) ? $_GET['bt_min'] : '';
        if (isset($_GET['bt_min'])) {
            $search_data['bt_min'] = $_GET['bt_min'];
        }
        $this->data['bt_max'] = isset($_GET['bt_max']) ? $_GET['bt_max'] : '';
        if (isset($_GET['bt_max'])) {
            $search_data['bt_max'] = $_GET['bt_max'];
        }
        //定義搜尋條件end-------------------------------------------------
// muki_printr($search_data);exit;
        $res = $this->website_product_model->get_product_category_list($search_data, $page_variable);
// muki_printr($res);exit;
        // 紀錄列表資料
        $this->data['list_num'] = $res['total_rows'];
        $this->data['list_data'] = $res['table_list'];

          muki_printr($this->data);exit;

        // 有找到資料就顯示，反之顯示錯誤訊息
        if($res['total_rows'] > 0) {
            // foreach ($res['table_list'] as $key => $value) {
            //     // 紀錄列表資料
            //     $this->data['list_data'][$key] = $value;
            // }
            //定義商品分類地2層圖片路近
            $this->data['product_category2_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_category2_pic']}/";

            $this->load->view('/website/product_list.html',$this->data);
        } else {
            // $_SESSION['WEBSITE_MESSAGE'] = '查無資料';

            // //設定一次性SESSION
            // $this->session->mark_as_flash('WEBSITE_MESSAGE');

            // redirect("/");


            $this->load->view('/website/product_list.html', $this->data);


        }
    }

//產品明細頁-----------------------------------------------------------------------------------------------------------

    public function product_detailed($product_id)
    {
        $search_data = array(
            'product_id' => $product_id,
        );
        $product_detailed = $this->website_product_model->get_product_data($search_data, 'SINGLE');
        $this->data['product_detailed'] = $product_detailed['result_data'];
        //將產品內容json轉成陣列
        $this->data['product_detailed']['product_content'] = json_decode($this->data['product_detailed']['product_content'],true);
        // muki_printr($this->data['product_detailed']);exit;

        //加入比較表產品
        $compare_product_id = get_cookie('compare_product_id', TRUE);
        // muki_printr($compare_product_id);exit;
        $this->data['compare_product_id'] = isset($compare_product_id) ? $compare_product_id : array();
          // muki_printr($this->data);exit;
        $this->load->view('/website/product_detailed.html',$this->data);
    }
    public function product_specs_list($category_id)
    {
        //取得分類詳細資料
        $search_data = array(
            'id' => $category_id,
            'level' => 2
        );
        $category_detailed = $this->website_product_model->get_product_category_level($search_data, 'SINGLE');
        $this->data['category_detailed'] = $category_detailed['result_data'];
// muki_printr($category_detailed);exit;
        $search_data = array(
            'product_category_id' => $category_id,
        );
        if(isset($_GET['keyword'])){
            $search_data['keyword'] = $_GET['keyword'];
        }
        //搜尋單位
        if (isset($_GET['ring_type'])) {
            $search_data['ring_type'] = $_GET['ring_type'];
        }

        //OD
        if (isset($_GET['od_min'])) {
            $search_data['od_min'] = $_GET['od_min'];
        }
        if (isset($_GET['od_max'])) {
            $search_data['od_max'] = $_GET['od_max'];
        }

        //ID
        if (isset($_GET['id_min'])) {
            $search_data['id_min'] = $_GET['id_min'];
        }
        if (isset($_GET['id_max'])) {
            $search_data['id_max'] = $_GET['id_max'];
        }

        //BT
        if (isset($_GET['bt_min'])) {
            $search_data['bt_min'] = $_GET['bt_min'];
        }
        if (isset($_GET['bt_max'])) {
            $search_data['bt_max'] = $_GET['bt_max'];
        }
        $product_list = $this->website_product_model->get_product_data($search_data);
        $this->data['product_list'] = $product_list['result_data'];
// muki_printr($product_list);exit;

        //加入比較表產品
        $compare_product_id = get_cookie('compare_product_id', TRUE);
        // muki_printr($compare_product_id);exit;
        $this->data['compare_product_id'] = isset($compare_product_id)?$compare_product_id:array();
        $this->load->view('website/product_specs_list.html', $this->data);
    }




//產品搜尋-----------------------------------------------------------------------------------------------------------

    public function product_search()
    {
        $this->load->view('website/product_search.html',$this->data);
    }

// News ------------------------------------------------------------------------------------------------
    public function news_list($category_id=1, $page = 1)
    {
        //定義所選分類id
        $this->data['category_id'] = $category_id;
        //取得分類
        $news_category = $this->website_model->get_news_category();
        $this->data['news_category']= $news_category;
        // muki_printr($news_category);exit;

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$category_id}";

        // 定義分頁需要的變數
        $page_variable = array(
                'page' => $page,                                //當前頁數
                'base_url' => $this->data['own_pages_url'],     //分頁URL
                'per_page' => 9,                               //每頁顯示筆數
                'uri_segment' => 4,                             //URI哪一段為頁數
                'num_links' => 3,                               //頁碼前後連結頁數
            );
        $res = $this->website_model->get_news($category_id, $page_variable);
        $this->data['total_rows'] = $res['total_rows'];
        $this->data['total_page'] = $res['total_page'];
        $this->data['news'] = $res['table_list'];
// muki_printr($this->data['news']);exit;
        //定義圖片路近
        $this->data['pic_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['news_pic']}/";
        $this->load->view('website/news_list.html',$this->data);
    }

    public function news_detailed($news_id)
    {
        $search_data = array(
            'id' => $news_id
        );
        $res = $this->website_model->get_news_detailed($search_data);
        $this->data['news_detailed']=$res['result_data'];

        $res = $this->website_model->get_news_bedore_after($news_id);
        $this->data['before_after'] = $res;
// muki_printr($this->data['before_after']);exit;
        $this->load->view('website/news_detailed.html',$this->data);
    }

// Media Report ------------------------------------------------------------------------------------------------
    public function media_report()
    {
        $this->load->view('website/media_report.html',$this->data);
    }

// Contact Us ------------------------------------------------------------------------------------------------
    public function contact_us()
    {
        //取得行業分類
        $search_data = array();
        $trade_category = $this->website_model->get_industry_category_data($search_data);
        $this->data['trade_category'] = $trade_category['result_data'];

        //取得聯絡分類
        $search_data = array();
        $connection_category = $this->website_model->get_connection_category_data($search_data);
        $this->data['inquire_category'] = $connection_category['result_data'];

        //表單型態
        $this->data['form_type'] = 2;//1:洽詢車;2:聯絡我們;
        $this->load->view('website/contact_us.html',$this->data);
    }

    public function contact_us_check()
    {
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
        // muki_printr($post_data);exit;

        // 產品有效即做事後處理，反之導回購物車第1頁並顯示錯誤訊息
        if (true) {
            //會員model
            $this->load->model('website_member_model');
            //找出會員編號，否則建立會員
            $search_data = array(
                'phone' => $post_data['contact_person_phone'],
                'email' => $post_data['contact_person_email']
            );
            $res = $this->website_member_model->get_member_data($search_data);
            $member_number = "";
            if ($res['num_rows'] > 0) {
                $member_number = $res['result_data']['member_number'];
            } else {
                //取得目前會員編號最大值
                $max_member_number = $this->common->get_data_f1('max(member_number)', 'member_list');
                $member_number = ($max_member_number == '' ? 1 : $max_member_number + 1);
                //建立會員
                $filed_data = array(
                    'member_number' => $member_number,
                    'member_name' => $post_data['contact_person_name'],
                    'email' => $post_data['contact_person_email'],
                    'phone' => $post_data['contact_person_phone'],
                    'company' => $post_data['company'],
                    'status' => 1,
                    'modifier' => '前台註冊',
                    'create_time' => date('Y-m-d H:i:s')
                );
                $res = $this->website_member_model->insert_member_data($filed_data);
            }

            //組合詢問項目
            $connection_item = '';
            foreach ($post_data['inquiry_item'] as $key => $val) {
                if ($val == 'others') {
                    $connection_item .= ($connection_item == '' ? '' : '、') . $post_data['others_text'];
                } else {
                    $connection_item .= ($connection_item == '' ? '' : '、') . $val;
                }
            }
            //寫入洽詢主表
            $filed_data = array(
                'connection_number' => date("YmdHis" . rand(1, 999)),
                'contact_person_number' => $member_number,
                'connection_item' => $connection_item,
                'contact_person_name' => $post_data['contact_person_name'],
                'contact_person_email' => $post_data['contact_person_email'],
                'contact_person_phone' => $post_data['contact_person_phone'],
                'contact_person_fax' => $post_data['contact_person_fax'],
                'company' => $post_data['company'],
                'company_url' => $post_data['company_url'],
                'zip_code' => $post_data['zip_code'],
                'city_name' => $post_data['city_name'],
                'area_name' => $post_data['area_name'],
                'addres' => $post_data['addres'],
                'industry_id' => $post_data['trade_id'],
                'material' => $post_data['material'],
                'surface_treatment' => $post_data['surface_treatment'],
                'special_comment' => $post_data['special_comment'],
                'connection_date' => date('Y-m-d H:i:s'),
                'inquire_status' => 0
            );
            $res = $this->website_model->insert_connection_list_data($filed_data);
            $connection_id = $res['value'];
            if ($res['result'] > 0) {
                //寫入洽詢檔案
                $inquire_file = explode(",", $post_data['inquire_file']);
                foreach ($inquire_file as $key => $val) {
                    $filed_data = array(
                        'connection_id' => $connection_id,
                        'file' => $val,
                    );
                    $res = $this->website_model->insert_connection_file_data($filed_data);
                }
            }
            $_SESSION['WEBSITE_MESSAGE'] = '聯絡成功';

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');
            redirect("/");
        } else {
            $_SESSION['WEBSITE_MESSAGE'] = $res['message'];

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/cart_step1");
        }
    }

// About ------------------------------------------------------------------------------------------------
    public function about()
    {
        $this->load->view('website/about.html',$this->data);
    }

    public function about_us($company_id = 1)
    {
        //定義所選資料id
        $this->data['company_id'] = $company_id;

        //取得所有公司介紹資料
        $search = array();
        $company_list = $this->website_model->get_company_list_data($search);

        $this->data['company_list'] = $company_list['result_data'];
        //挑出所選資料
        foreach ($this->data['company_list'] as $key => $val) {
            if ($company_id == $val['id']) {
                $this->data['company_detailed'] = $val;
            }
        }
// muki_printr($this->data['company_detailed']);exit;
        $this->load->view('website/about_us.html',$this->data);
    }

// Search ------------------------------------------------------------------------------------------------
    public function search_result()
    {
        $this->load->view('website/search_result.html',$this->data);
    }

// Album ------------------------------------------------------------------------------------------------
    public function album()
    {
        $this->load->view('website/album.html',$this->data);
    }

//常見問題-----------------------------------------------------------------------------------------------------------

    public function questions_list()
    {
        $this->load->view('website/questions_list.html',$this->data);
    }

//問卷 - 進入權限-----------------------------------------------------------------------------------------------------------

    private function questionnaire_permission($question_id=0)
    {
        //檢查登入
        $member_id = '';
        if(!isset($_SESSION['member_info'])){
            $_SESSION['WEBSITE_MESSAGE'] = '請先登入會員';
            $this->session->mark_as_flash('WEBSITE_MESSAGE');
            redirect("/{$this->data['uri_first']}/questionnaire_list");
            exit;
        }
        else{
            $member_id = $_SESSION['member_info']['id'];
        }



        //檢查問卷
        if($question_id == 0){
            $_SESSION['WEBSITE_MESSAGE'] = '查無此問卷';
            $this->session->mark_as_flash('WEBSITE_MESSAGE');
            redirect("/{$this->data['uri_first']}/questionnaire_list");
            exit;
        }
        else{
            // 讀取問卷model
            $this->load->model('question_model');

            if(isset($post_data['pic'])){
                // 定義存檔路徑
                $size_name = $this->phrase_list['pic_size_list']['member_pic'];
                $save_path = ".{$this->phrase_list['upload_path']}/{$size_name}";
                if (!is_dir($save_path)) {
                    mkdir($save_path, 0777);
                }

                $insert = array();
                foreach($post_data['pic'] as $key => $value){
                    $pic_name = '';
                    if($value['name'] != ''){
                        $pic_name = $value['name'];
                        copy($value['url'], "{$save_path}/{$pic_name}");
                    }

                    if($pic_name == '') continue;

                    $insert['filed_data'][] = array(
                        'pic'         => $pic_name,
                        'sort_id'     => $value['sort_id'],
                        'status'      => 1,
                        'create_time' => date('Y-m-d H:i:s')
                    );
                }
                if (isset($insert['filed_data'])){
                    $this->common->command('insert_batch',$table_name,$insert);
                }
            }

            //取得問卷資料
            $question_data = array();
            $search_data = array('question_id' => $question_id, 'complete_id' => $member_id);
            $res = $this->question_model->get_question_data($search_data,'SINGLE');
            if($res['num_rows'] == 0){
                $_SESSION['WEBSITE_MESSAGE'] = '查無此問卷';
                $this->session->mark_as_flash('WEBSITE_MESSAGE');
                redirect("/{$this->data['uri_first']}/questionnaire_list");
                exit;
            }
            else{
                $value = $res['result_data'];

                $value['period_status'] = 0;
                if(time() >= strtotime($value['start_date'])){
                    if(time() <= strtotime($value['end_date'])){
                        $value['period_status'] = 1;
                    }
                    else{
                        $value['period_status'] = 2;
                    }
                }

                //檢查問卷填寫時間是否過期
                switch ($value['period_status']) {
                    case 0:
                        $_SESSION['WEBSITE_MESSAGE'] = '問卷尚未開放填寫';
                        $this->session->mark_as_flash('WEBSITE_MESSAGE');
                        redirect("/{$this->data['uri_first']}/questionnaire_list");
                        exit;
                        break;

                    case 1:
                        //是否填寫
                        if($value['is_complete'] == 1){
                            $_SESSION['WEBSITE_MESSAGE'] = '已經填寫過此份問卷';
                            $this->session->mark_as_flash('WEBSITE_MESSAGE');
                            redirect("/{$this->data['uri_first']}/questionnaire_list");
                            exit;
                        }
                        //是否被代填
                        if($value['is_instead'] == 1){
                            $_SESSION['WEBSITE_MESSAGE'] = '已經有人代替您填寫過此份問卷';
                            $this->session->mark_as_flash('WEBSITE_MESSAGE');
                            redirect("/{$this->data['uri_first']}/questionnaire_list");
                            exit;
                        }
                        break;

                    case 2:
                        $_SESSION['WEBSITE_MESSAGE'] = '問卷填寫時間已經截止';
                        $this->session->mark_as_flash('WEBSITE_MESSAGE');
                        redirect("/{$this->data['uri_first']}/questionnaire_list");
                        exit;
                        break;

                    default:
                        break;
                }

                $question_data = $value;
            }
        }

        return $question_data;
    }

//問卷 - 列表-----------------------------------------------------------------------------------------------------------

    public function questionnaire_list()
    {
        $member_id = isset($_SESSION['member_info'])?$_SESSION['member_info']['id']:'';

        // 讀取問卷model
        $this->load->model('question_model');

        //取得問卷資料
        $question_list = array();
        $search_data = array('complete_id' => $member_id);
        $res = $this->question_model->get_question_data($search_data);
        if($res['num_rows'] > 0){
            foreach ($res['result_data'] as $key => $value) {
                $question_list[$value['id']] = $value;
            }
        }
        $idx = 0;
        foreach($question_list as $key => $value) {
            $idx++;
            $value['idx'] = sprintf('%02d', $idx);
            $question_list[$key] = $value;
        }
        $this->data['question_list'] = $question_list;

        $this->load->view('website/question/questionnaire_list.html',$this->data);
    }

//問卷 - 內頁-----------------------------------------------------------------------------------------------------------

    public function questionnaire_detailed($question_id)
    {
        $this->data['question_id'] = $question_id;
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/questionnaire_check";


        // 讀取問卷model
        $this->load->model('question_model');

        $pic_json = array();
        $this->data['pic_json'] = json_encode($pic_json, true);

        //處理圖片
        $ori_dir = './assets/uploads/ori/';

        if (isset($post_data['pic'])) {
            //存檔路徑
            $size_name = $this->data['_phrase']['pic_size_list']['member_pic'];
            $save_path = ".{$this->data['_upload_path']}/{$size_name}";
            if (!is_dir($save_path)) {
                mkdir($save_path, 0777);
            }

            $pic_name = $post_data['pic'];
            copy("{$ori_dir}/{$pic_name}", "{$save_path}/{$pic_name}");
        }
        else{
            $post_data['pic'] = '/assets/images-m/profile/headshot.jpg';
        }

        $this->data['pic'] = $post_data['pic'];

        //檢查問卷權限
        $question_data = $this->questionnaire_permission($question_id);
        $this->data['question_data'] = $question_data;

        //是否顯示題號
        $this->data['is_serial_number'] = $question_data['is_serial_number'];

        //取得問卷表單內容
        $question_form_data = $this->question_model->get_question_form_data($question_id);
        $this->data['block_list'] = $block_list = $question_form_data['block_list'];
        $related_list = $question_form_data['related_list'];
        $this->data['related_json'] = $related_json = json_encode($related_list);

        $this->load->view('website/question/questionnaire_detailed.html',$this->data);
    }

    public function questionnaire_check()
    {
        // 輸入資料做XSS處理
        $post_data = $this->input->post(NULL,TRUE);

        // 讀取問卷model
        $this->load->model('question_model');

        //檢查問卷權限
        $question_data = $this->questionnaire_permission($post_data['question_id']);

        //問卷 ID
        $question_id = $post_data['question_id'];

        //填寫人 ID
        $member_id = $_SESSION['member_info']['id'];

        //整理填寫資訊
        $sort_id = 0;
        $member_data = array();
        foreach ($post_data['member_info'] as $key => $value) {
            $sort_id++;
            $member_data[$sort_id] = $value;
        }

        //整理回應內容
        $sort_id = 0;
        $reply_data = array();
        foreach ($post_data as $key => $value) {
            if(strstr($key, 'block_')){
                $idx = str_replace('block_', '', $key);
                $sort_id++;
                if(isset($post_data['answer_'.$idx])){
                    $value['answer'] = $post_data['answer_'.$idx];
                }
                $reply_data[$sort_id] = $value;
            }
        }

        //取得問卷表單內容
        $question_form_data = $this->question_model->get_question_form_data($question_id);
        //處理問卷回應
        foreach ($reply_data as $key => $value) {
            // 代填人 ID
            $instead_id = (isset($member_data[$key]['member_id']) && $member_data[$key]['member_id'] != $member_id)?$member_data[$key]['member_id']:0;
            // 紀錄填寫資訊
            $data = array(
                'filed_data' => array(
                    'member_id' => $member_id,
                    'question_id' => $question_id,
                    'is_instead' => ($instead_id == 0?0:1),
                    'instead_id' => $instead_id,
                    'member_name' => $member_data[$key]['member_name'],
                    'email' => $member_data[$key]['email'],
                    'status' => 1,
                    'modifier' => '',
                    'create_time' => date('Y-m-d H:i:s'),
                ),
                'cond' => array()
            );
            $related_res = $this->common->command('insert','question_reply_related',$data);
            if($related_res['result'] > 0){
                $related_id = $related_res['value'];
            }

            //新增問卷回應
            $this->question_model->question_reply_add($question_id, $question_form_data['block_list'], $related_id, $value);
        }

        $_SESSION['WEBSITE_MESSAGE'] = '填寫完成';
        $this->session->mark_as_flash('WEBSITE_MESSAGE');

        redirect("/{$this->data['uri_first']}/questionnaire_list");
    }

//問卷 - 修改-----------------------------------------------------------------------------------------------------------

    public function questionnaire_modify($question_id)
    {
        $member_id = isset($_SESSION['member_info'])?$_SESSION['member_info']['id']:'';

        $this->data['question_id'] = $question_id;
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/questionnaire_modify_check";

        // 讀取問卷model
        $this->load->model('question_model');


        $pic_json = array();
        $this->data['pic_json'] = json_encode($pic_json, true);

        //處理圖片
        $ori_dir = './assets/uploads/ori/';

        if (isset($post_data['pic'])) {
            //存檔路徑
            $size_name = $this->data['_phrase']['pic_size_list']['member_pic'];
            $save_path = ".{$this->data['_upload_path']}/{$size_name}";
            if (!is_dir($save_path)) {
                mkdir($save_path, 0777);
            }

            $pic_name = $post_data['pic'];
            copy("{$ori_dir}/{$pic_name}", "{$save_path}/{$pic_name}");
        }
        else{
            $post_data['pic'] = '/assets/images-m/profile/headshot.jpg';
        }

        $this->data['pic'] = $post_data['pic'];


        //取得問卷資料
        $question_data = array();
        $search_data = array('question_id' => $question_id);
        $res = $this->question_model->get_question_data($search_data,'SINGLE');
        if($res['num_rows'] > 0){
            $question_data = $res['result_data'];
        }
        $this->data['question_data'] = $question_data;

        //是否顯示題號
        $this->data['is_serial_number'] = $question_data['is_serial_number'];

        //取得問卷表單內容
        $question_form_data = $this->question_model->get_question_form_data($question_id);
        $this->data['block_list'] = $block_list = $question_form_data['block_list'];
        $related_list = $question_form_data['related_list'];
        $this->data['related_json'] = $related_json = json_encode($related_list);

        // 問卷內容------------------------------------------------------------

        $reply_list = array();
        $search_data = array('question_id' => $question_id);
        $res = $this->question_model->get_question_reply_data($search_data);
        if($res['num_rows'] > 0){
            foreach ($res['result_data'] as $key => $value) {
                $member_info = array(
                    'reply_id' => $value['reply_id'],
                    'related_id' => $value['related_id'],
                    'is_instead' => $value['is_instead'],
                    'instead_id' => $value['instead_id'],
                    'serial_number' => $value['serial_number'],
                    'member_id' => $value['member_id'],
                    'member_name' => $value['member_name'],
                    'email' => $value['email'],
                    'create_time' => $value['create_time']
                );

                if($value['block_type'] == 'textarea'){
                    $value['answer'] = urlencode(str_replace('\n','', $value['answer']));
                }
                else if($value['block_type'] == 'checkbox'){
                    $value['answer'] = json_decode($value['answer'], true);
                }
                else if($value['block_type'] == 'address'){
                    $value['answer'] = json_decode($value['answer'], true);
                }

                $block_list[$value['question_block_id']] = $value;

                $reply_list[$value['related_id']] = array(
                    'member_info' => $member_info,
                    'block_list' => $block_list
                );
            }
        }
        $this->data['reply_list'] = $reply_list;
        $this->data['reply_json'] = $reply_json = json_encode($reply_list);

        $this->load->view('website/question/questionnaire_modify.html',$this->data);
    }

    public function questionnaire_modify_check()
    {
        // 輸入資料做XSS處理
        $post_data = $this->input->post(NULL,TRUE);

        // 讀取問卷model
        $this->load->model('question_model');

        //問卷 ID
        $question_id = $post_data['question_id'];

        //整理填寫資訊
        $sort_id = 0;
        $member_data = array();
        foreach ($post_data['member_info'] as $key => $value) {
            $sort_id++;
            $member_data[$sort_id] = $value;
        }

        //整理回應內容
        $sort_id = 0;
        $reply_data = array();
        foreach ($post_data as $key => $value) {
            if(strstr($key, 'block_')){
                $idx = str_replace('block_', '', $key);
                $sort_id++;
                if(isset($post_data['answer_'.$idx])){
                    $value['answer'] = $post_data['answer_'.$idx];
                }
                $reply_data[$sort_id] = $value;
            }
        }

        //取得問卷表單內容
        $question_form_data = $this->question_model->get_question_form_data($question_id);
        //處理問卷回應
        $update = array();
        foreach ($reply_data as $key => $value) {
            $value['member_id'] = $member_data[$key]['related_id'];
            // 紀錄填寫資訊
            $update['filed_data'][] = array(
                'id' => $value['member_id'],
                'member_name' => $member_data[$key]['member_name'],
                'email' => $member_data[$key]['email'],
                'modifier' => '',
                'modify_time' => date('Y-m-d H:i:s'),
            );
            $reply_data[$key] = $value;
        }

        //修改問卷回應
        $this->question_model->question_reply_edit($question_id, $question_form_data['block_list'], $reply_data);

        if(count($update) > 0){
            $update['cond'] = 'id';
            $this->common->command('update_batch', 'question_reply_related', $update);
        }

        $_SESSION['WEBSITE_MESSAGE'] = '修改完成';
        $this->session->mark_as_flash('WEBSITE_MESSAGE');

        redirect("/{$this->data['uri_first']}/questionnaire_list");
    }

// 地圖-----------------------------------------------------------------------------------------------------------

    public function map($category_sel=0)
    {
        $member_id = isset($_SESSION['member_info'])?$_SESSION['member_info']['id']:'';

        $this->data['category_sel'] = $category_sel = $category_sel != 0?$category_sel:'';
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['reset_pages_url'] = "/{$this->data['uri_first']}/map_reset/{$category_sel}";
        $keyword = '';
        if(isset($_SESSION['MAP_SEARCH'])){
            $keyword = $_SESSION['MAP_SEARCH'];
        }
        if($this->input->get('map_search')){
            $keyword = $_SESSION['MAP_SEARCH'] = $this->input->get('map_search');
        }
        $this->data['keyword'] = $keyword;

        // 取得地圖分類
        $this->load->model('select_data');
        $this->data['category_data'] = $category_data = $this->select_data->get_class_data('coordinate_category', 'category_name', $category_sel);

        // 讀取model
        $this->load->model('website_example_model');

        //取得座標資料
        $update = array();
        $coordinate_list = array();
        $search_data = array('category_id' => $category_sel, 'favorite_id' => $member_id, 'keyword' => $keyword);
        $res = $this->website_example_model->get_coordinate_data($search_data);
        if($res['num_rows'] > 0){
            foreach ($res['result_data'] as $key => $value) {
                if($value['latitude'] == '' && $value['longitude'] == ''){
                    $latitude = $longitude = 0;
                    if($post_data['full_address'] != ''){
                        $coordinates = muki_get_coordinates($post_data['full_address']);
                        if(isset($coordinates['lat'])){
                            $latitude = $coordinates['lat'];
                        }
                        if(isset($coordinates['lng'])){
                            $longitude = $coordinates['lng'];
                        }
                    }
                    // 紀錄座標資訊
                    $update['filed_data'][] = array(
                        'id' => $value['id'],
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'modifier' => '',
                        'modify_time' => date('Y-m-d H:i:s'),
                    );

                    $value['latitude'] = $latitude;
                    $value['longitude'] = $longitude;
                }

                $coordinate_list[$value['id']] = $value;
            }
        }
        if(count($update) > 0){
            $update['cond'] = 'id';
            $this->common->command('update_batch', 'coordinate_list', $update);
        }
        $this->data['coordinate_list'] = $coordinate_list;
        $this->data['coordinate_json'] = json_encode($coordinate_list);

        $this->load->view('website/map.html',$this->data);
    }
    public function map_reset($category_sel=0)
    {
        unset($_SESSION['MAP_SEARCH']);
        redirect("/{$this->data['uri_first']}/map/{$category_sel}");
    }


//圖片相關----------------------------------------------------------------------------------------------------------
    public function f7_picture()
    {
        $this->load->view('mobile/f7_picture.html',$this->data);
    }
    public function upload_picture()
    {
        $this->load->view('mobile/picture/upload_picture.html',$this->data);
    }
    public function crop_picture()
    {
        //處理圖片
        $ori_dir = './assets/uploads/ori/';

        if (isset($post_data['pic'])) {
            //存檔路徑
            $size_name = $this->data['_phrase']['pic_size_list']['member_pic'];
            $save_path = ".{$this->data['_upload_path']}/{$size_name}";
            if (!is_dir($save_path)) {
                mkdir($save_path, 0777);
            }

            $pic_name = $post_data['pic'];
            copy("{$ori_dir}/{$pic_name}", "{$save_path}/{$pic_name}");
        }
        else{
            $post_data['pic'] = '/assets/images-m/profile/headshot.jpg';
        }

        $this->data['pic'] = $post_data['pic'];
        $this->load->view('mobile/picture/crop_picture.html',$this->data);
    }
    public function multi_upload_picture()
    {

        if(isset($post_data['pic'])){
            // 定義存檔路徑
            $size_name = $this->phrase_list['pic_size_list']['member_pic'];
            $save_path = ".{$this->phrase_list['upload_path']}/{$size_name}";
            if (!is_dir($save_path)) {
                mkdir($save_path, 0777);
            }

            $insert = array();
            foreach($post_data['pic'] as $key => $value){
                $pic_name = '';
                if($value['name'] != ''){
                    $pic_name = $value['name'];
                    copy($value['url'], "{$save_path}/{$pic_name}");
                }

                if($pic_name == '') continue;

                $insert['filed_data'][] = array(
                    'pic'         => $pic_name,
                    'sort_id'     => $value['sort_id'],
                    'status'      => 1,
                    'create_time' => date('Y-m-d H:i:s')
                );
            }
            if (isset($insert['filed_data'])){
                $this->common->command('insert_batch',$table_name,$insert);
            }
        }

        $this->load->view('mobile/picture/multi_upload_picture.html',$this->data);
    }
    public function recode()
    {
        $this->load->view('mobile/picture/recode.html',$this->data);
    }

//產業、品質-----------------------------------------------------------------------------------------------------------

    public function industrials_and_quality($quality_id = 1)
    {
        //定義所選資料id
        $this->data['quality_id'] = $quality_id;

        //取得所有公司介紹資料
        $search = array();
        $quality_list = $this->website_model->get_quality_list_data($search);

        $this->data['quality_list'] = $quality_list['result_data'];
        //挑出所選資料
        foreach ($this->data['quality_list'] as $key => $val) {
            if ($quality_id == $val['id']) {
                $this->data['quality_detailed'] = $val;
            }
        }
// muki_printr($this->data['quality_detailed']);exit;
        $this->load->view('website/industrials_and_quality.html', $this->data);
    }


// UI------------------------------------------------------------------------------------------------
    public function ui()
    {
        $this->load->view('website/ui.html',$this->data);
    }

//型錄-----------------------------------------------------------------------------------------------
    public function e_catalog()
    {
        $search_data=array();
        $catalog_list = $this->website_model->get_catalog_list_data($search_data);
        $this->data['catalog_list'] = $catalog_list['result_data'];
// muki_printr($this->data['catalog_list']);exit;
        $this->load->view('website/e_catalog.html',$this->data);
    }

//比較表---------------------------------------------------------------------------------------------
    public function compare()
    {
        $compare_product_id = get_cookie('compare_product_id', TRUE);
// muki_printr($compare_product_id);exit;
        if(isset($compare_product_id)){
            $search = array(
                'product_id' => $compare_product_id
            );
            $res = $this->website_product_model->get_product_data($search);
            $this->data['product_list'] = $res['result_data'];
        }

        $this->load->view('website/compare.html',$this->data);
    }

//隱私權---------------------------------------------------------------------------------------------
    public function privacy_policy()
    {
        $search = array(
            "code" => "privacy_policy"
        );
        $res = $this->website_model->get_index_block($search);
        $this->data['privacy_policy'] = $res['result_data'];
        // muki_printr($res);exit;
        $this->load->view('website/privacy_policy.html', $this->data);
    }

//使用條款---------------------------------------------------------------------------------------------
    public function terms_of_use()
    {
        $search = array(
            "code" => "terms_of_use"
        );
        $res = $this->website_model->get_index_block($search);
        $this->data['terms_of_use'] = $res['result_data'];

        $this->load->view('website/terms_of_use.html', $this->data);
    }
}
