<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');


// use yidas\linePay\Client;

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
        //取得model２２２２１
        $this->load->model('website_model');
        $this->load->model('website_product_model');
        $this->load->library('auto_message/email_message', array('display_show' => False));
        $this->data['banner_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/";
        $default_banner = $this->website_model->get_banner_list('default');
        $this->data['default_banner'] = isset($default_banner['banner'])?$default_banner:'';

        // 取得SEO
        $sql = "SELECT content FROM system_conf
                WHERE code = 'SEO_DATA'";

        $seo = $this->common->get_data($sql, [], 'SINGLE');
        $_SESSION['seo_array'] = json_decode($seo['result_data']['content'], TRUE);

	}

    public function sitemap(){
        header("Content-Type: text/xml;charset=utf-8");

        $this->data['product_list_all']= $this->website_model->get_product_list_map();
        $this->data['product_detailed_all']= $this->website_model->get_product_detailed_map();        
        $this->data['news_list_all']= $this->website_model->get_news_list_map();
        $this->data['news_detailed_all']= $this->website_model->get_news_detailed_map();
        $this->data['tech_list_all']= $this->website_model->get_tech_list_map();        


        $this->load->view('website/sitemap.xml',$this->data);
    }

    public function yello_pages(){
        $this->load->view('website/yello_pages.html',$this->data);
    }

// 首頁-----------------------------------------------------------------------------------------------------------

	public function index()
	{
        // muki_printr($this->data['navbar_list']);
        // exit;
        //橫幅
        $banner = $this->website_model->get_banner_list('home');
        $this->data['banner'] = isset($banner['banner'])?$banner:'';

        $this->data['block_list']=$this->website_model->get_home_block_list();

        // muki_printr($this->data['block_list']);

        $this->data['ori_dir'] = './assets/uploads/ori/';

        //定義banner圖片路近
        $this->data['banner_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/";

        //推薦
        //         $recommend_list = $this->website_model->get_recommend_list();
        // // muki_printr($recommend_list);exit;
        //         $this->data['recommend_list'] = $recommend_list;
        //定義推薦圖片路近


        //news
        $news_index = $this->website_model->get_news_index($this->data['_language']);
        $this->data['news_index'] = $news_index['result_data'];

        //company
        $company_index= $this->website_model->get_company_list_data(array('group_code'=>'INDEX'),"SINGLE",$this->data['_language']);
        $this->data['company_index']= $company_index['result_data'];


        // $product_index =$this->website_product_model->get_product_data(array('hot'=>1));
        $product_hot =$this->website_product_model->get_product_hot($this->data['_language']);

        // $this->data['product_index'] = $product_index['result_data'];
        $this->data['product_hot'] = !empty($product_hot)? $product_hot:'';
        $this->data['product_picture_src']="{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/";

        
        $this->data['uri_second']="home";

        // muki_printr($product_hot);
        // exit;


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
        $this->data['register_url'] = "/{$this->data['uri_first']}/register";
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
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['login_check']['no_captcha'];
            // $this->data['_language']=='en'?'The verification code you entered does not exist.':'驗證碼不存在，請再次輸入';

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/login");
        }else if($captcha_input_show_res AND $_SESSION[$captcha_name] != $post_data['captcha']) {
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['login_check']['incorrect_captcha'];
            // $this->data['_language']=='en'?'Incorrect verification code, please enter again.':'驗證碼錯誤，請再次輸入';
            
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

                    $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['login_check']['incorrect_password']; 
                    // $this->data['_language']=='en'? 'Incorrect password': '密碼輸入錯誤';
                    //設定一次性SESSION
                    $this->session->mark_as_flash('WEBSITE_MESSAGE');

                    redirect("/{$this->data['uri_first']}/login");
                }
            } else {
                // 寫入驗證碼顯示紀錄值(寫入錯誤次數)
                $this->captcha_input_show->write_record_value('website_login_captcha_input_num');

                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['login_check']['not_exist'];
                // $this->data['_language']=='en'?'The account you entered does not exist.':'輸入的帳號不存在';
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
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['login_by_cart']['abnormal_operation'];
            // $this->data['_language']=='en'?'Abnormal operation': '非正常操作';

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect('/');
        }
    }
// 購物車/詢價 SESSION紀錄------------------------------------------------------------------------------------------------

// 詢問信列表
    public function cart_list(){

        // muki_printr($_SESSION['buy_array']);exit;
        if(isset($_SESSION['buy_array']) && count($_SESSION['buy_array'])>0) {
            $this->data['product_list']=$_SESSION['buy_array'];
        }else{
            $_SESSION['WEBSITE_TYPE'] = 'danger';
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_list']['no_product'];

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_TYPE');
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/");
        }
        //橫幅
        $banner = $this->website_model->get_banner_list('inquire');
        $this->data['banner'] = isset($banner['banner'])?$banner:'';
        //定義banner圖片路徑
        $this->data['banner_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/";
        //reCAPTCHA驗證
        $this->data['captcha_v3_code'] = $this->data['_phrase']['captcha_v3_code']['front_end'];

// muki_printr($this->data['product_list']);
// muki_printr($_SESSION['buy_array']);exit;

        $this->load->view('website/cart_list.html',$this->data);
    }

    public function cart_add($product_id, $quantity = 1, $go_cart = 0){

        $table_name="product_list";
        $trans_table="product_list_trans";

        // 商品資訊
        $sql = "SELECT pl_trans.*, pl.* FROM {$table_name} AS pl
                LEFT JOIN product_list_trans AS pl_trans ON pl.id= pl_trans.product_id AND pl_trans.language_code = ?
                WHERE pl.id = ? ";
        $filed_data= array($this->data['_language'] ,$product_id);
        $_product_list = $this->common->get_data($sql, $filed_data, 'SINGLE');

        $product_list = $_product_list['result_data'];

        //取得預設產品圖片
        $res =$this->db->select('pic')
                ->from('product_picture')
                ->where('product_id',$product_id)                
                ->where('status',1)
                ->where('list_show',1)
                ->order_by('sort_id','ASC')
                ->limit(1)
                ->get()->result_array();
        $default_pic= isset($res[0]['pic'])? $res[0]['pic']: ''; 
        $product_list['default_pic_src']= isset($default_pic)? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/{$default_pic}":'';


        // 取得商品類別最大層數
        $max_level= $this->common->get_data_f1('max(level)','product_category_map',"product_id = ? ", $product_id);

        // 取得商品類別ID
        $sql = "SELECT category_id FROM product_category_map
        WHERE product_id = ? AND level = ? " ;
        $filed_data= array($product_id, $max_level);

        $product_category_map = $this->common->get_data($sql, $filed_data, 'SINGLE');
        $category_id = $product_category_map['result_data']['category_id'];

        // 取得商品規格ID(先存入，暫時不知道作用如何)
        $sql = "SELECT id FROM product_spec
        WHERE product_id = ? " ;
        $filed_data= array($product_id);

        $product_spec = $this->common->get_data($sql, $filed_data, 'SINGLE');
        $product_spec_id = 0;
        if($product_spec['result_data']['id'] != ''){
        $product_spec_id = $product_spec['result_data']['id'];
        }
        
        //商品陣列
        if(isset($_SESSION['buy_array'])){
            if(isset($_SESSION['buy_array'][$product_id])){
                // $add = $_SESSION['buy_array'][$product_id]['amount'] + $quantity;
                // $_SESSION['buy_array'][$product_id]['amount'] = $add;

                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_add']['already_added'];
                // $this->data['_language']=='en'?'Product is already in cart.':'已有此商品加入購物車';
                //設定一次性SESSION
                $this->session->mark_as_flash('WEBSITE_MESSAGE');
                redirect($_SERVER['HTTP_REFERER']);

            }else{
                $_SESSION['buy_array'][$product_id]['product_name'] = $product_list['product_name'];
                $_SESSION['buy_array'][$product_id]['product_id'] = $product_id;
                $_SESSION['buy_array'][$product_id]['amount'] = $quantity;
                $_SESSION['buy_array'][$product_id]['price']   = $product_list['price'];
                $_SESSION['buy_array'][$product_id]['category_id']   = $category_id;
                $_SESSION['buy_array'][$product_id]['product_spec_id']   = $product_spec_id;
                $_SESSION['buy_array'][$product_id]['default_pic_src']   =  isset($product_list['default_pic_src'])?$product_list['default_pic_src']:'';                
            }

        }else{
            $_SESSION['buy_array'][$product_id]['product_name'] = $product_list['product_name'];
            $_SESSION['buy_array'][$product_id]['product_id'] = $product_id;
            $_SESSION['buy_array'][$product_id]['amount'] = $quantity;
            $_SESSION['buy_array'][$product_id]['price']   = $product_list['price'];
            $_SESSION['buy_array'][$product_id]['category_id']   = $category_id;
            $_SESSION['buy_array'][$product_id]['product_spec_id']   = $product_spec_id;
            $_SESSION['buy_array'][$product_id]['default_pic_src']   =  isset($product_list['default_pic_src'])?$product_list['default_pic_src']:'';                

        }

        // 陣列排序 
        ksort($_SESSION['buy_array']);
    
        $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_add']['successfully_added'];
        // $this->data['_language']=='en'?'Product successfully added to cart.':'加入購物車成功';

        //設定一次性SESSION
        $this->session->mark_as_flash('WEBSITE_MESSAGE');

        // 直接購買
        if($go_cart){
            redirect("/website_shopping/cart_step1");
        }

        redirect($_SERVER['HTTP_REFERER']);

    }

    public function cart_check()
    {

        //判斷是否重複提交

        if (isset($_COOKIE['formFlag'])) {
            // muki_printr('請勿重複操作');
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_check']['repeat_submit'];
            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');
            // Redirect  page after 3 sec
            // echo "<script type='text/javascript'>setTimeout(function(){ window.location='/website/cart_list'; },3000);</script>";
            redirect("/website/cart_list");

        }else{


            // muki_printr('設定時間內沒有送交過');
            setcookie('formFlag', time(), time() + 100);

            // muki_printr($this->input->post());
            $not_xss_clean_data = array();
            $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
            $url='https://www.google.com/recaptcha/api/siteverify';
            $secret= $this->data['_phrase']['captcha_v3_code']['backend']; 
            $response=$post_data['recaptcha_token'];
            $remoteip=$_SERVER['REMOTE_ADDR'];
            // muki_printr($response);
            // muki_printr($remoteip);

            //取得 google 回傳值
            $request=file_get_contents($url.'?secret='.$secret.'&response='.$response);
            $result_data=json_decode($request,true);

            // muki_printr($result_data);

            //google recaptcha result_data格式如下：
            // (
            //     [success] => 1
            //     [challenge_ts] => 2022-04-06T08:31:34Z
            //     [hostname] => www.furuide.com
            //     [score] => 0.9
            //     [action] => verify
            // )

            if($result_data['success']){
                $this->cart_check_send_mail();
            }else{
                // muki_printr('驗證異常');
                // Redirect  page after 3 sec
                // echo "<script type='text/javascript'>setTimeout(function(){ window.location='/website/cart_list'; },3000);</script>";
    
                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_check']['validation_exception'];
                //設定一次性SESSION
                $this->session->mark_as_flash('WEBSITE_MESSAGE');
                redirect("/website/cart_list");
            }

        }

        exit;

    }
    public function cart_check_send_mail()
    {
        $this->load->library('auto_message/email_message', array('display_show' => False));
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);


        // 阻擋黑名單
        $black_email= isset($this->data['black_list']['email'])? $this->data['black_list']['email']: array();
        $black_ip= isset($this->data['black_list']['ip'])? $this->data['black_list']['ip']: array();
        if(in_array($post_data['email'],$black_email) OR in_array($this->input->ip_address(),$black_ip)){

            $unset_data = array('recaptcha_token','g-recaptcha-response');
            $input_data = muki_data_arrange($post_data,array(),$unset_data);

            $table_name= 'admin_black_list';
            $res= $this->db->select('id,email,ip')->from($table_name)->where('email =',$post_data['email'])->or_where('ip =',$this->input->ip_address())
                    ->order_by('create_time','ASC')->get()->result_array();
            foreach($res as $key => $black){

                if($key==0){
                    // 修改最早建立的
                    $data = array(
                        'filed_data' => array(
                            'email' => $post_data['email'],
                            'ip' => $this->input->ip_address(),
                            'latest_record' => json_encode($input_data,JSON_UNESCAPED_UNICODE),
                            'modify_time' => date('Y-m-d H:i:s'),
                            'modifier' => 'system_auto'
                        ),
                        'cond' => array('id' => $black['id'])
                    );
                    $this->common->command('update', $table_name, $data);
                } elseif($black['email']!='' AND $black['email']!=$post_data['email']){
                    $data = array(
                        'filed_data' => array(
                            'ip' => $this->input->ip_address(),
                            'latest_record' => json_encode($input_data,JSON_UNESCAPED_UNICODE),
                            'modify_time' => date('Y-m-d H:i:s'),
                            'modifier' => 'system_auto'
                        ),
                        'cond' => array('id' => $black['id'])
                    );
                    $this->common->command('update', $table_name, $data);  
                } elseif($black['ip']!='' AND $black['ip']!=$this->input->ip_address()){
                    $data = array(
                        'filed_data' => array(
                            'email' => $post_data['email'],
                            'latest_record' => json_encode($input_data,JSON_UNESCAPED_UNICODE),
                            'modify_time' => date('Y-m-d H:i:s'),
                            'modifier' => 'system_auto'
                        ),
                        'cond' => array('id' => $black['id'])
                    );
                    $this->common->command('update', $table_name, $data);   
                } else { 
                    //刪除重複資料
                    $data = array(
                        'filed_data' => array(),
                        'cond'       => array('id' => $black['id']),
                    );

                    // 資料刪除
                    $this->common->command('delete', $table_name, $data);
                }
            }
            // 黑名單後續不處理, 顯示詢問成功
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_check_send_mail']['inquiry_succeeded'];
            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/");            
        }


        // 產品有效即做事後處理，反之導回購物車第1頁並顯示錯誤訊息

        //會員model
        $this->load->model('website_member_model');
        //找出會員編號，否則建立會員
        $search_data = array(
            'phone' => $post_data['tel'],
            'email' => $post_data['email']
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
                'member_name' => $post_data['username'],
                'email' => $post_data['email'],
                'phone' => $post_data['tel'],
                'company' => $post_data['company'],
                'status' => 1,
                'modifier' => '前台註冊',
                'create_time' => date('Y-m-d H:i:s')
            );
            // muki_printr('建立會員');
             // muki_printr($filed_data);exit;
            $res = $this->website_member_model->insert_member_data($filed_data);
        }



        // muki_printr($post_data);exit;       
        // 整理詢價商品列表
        foreach($post_data['product_id'] as $key => $product_id){
            $product_inquiry_list[$product_id]= array(
                'product_name' => $post_data['product_name'][$key],
                'product_price' => $post_data['product_price'][$key], //產品原定價
                'product_amount' => $post_data['product_amount'][$key],
                'default_pic_src' =>  substr(base_url(),0,-1).$post_data['default_pic_src'][$key]             
            );
        }

        foreach($product_inquiry_list as $product_id => $product_data){

            $product_auto_quote['table_topic']= "報價清單";

            $amount = $product_data['product_amount'];
            $res= $this->db->select('*')->from('product_auto_quote')->where('product_id', $product_id)->where('status', 1)->get()->result_array();            
            
            $product_auto_quote['table_content'][$product_id]= array(
                'product_name' => $product_data['product_name'],
                'default_pic_src' => $product_data['default_pic_src'],
                'product_amount' => $product_data['product_amount'],
                'inquiry_reply' => "業務人員將與您接洽，感謝您的詢問。"
            );

            if(isset($res[0])){
                $res= $res[0];
                $content= json_decode($res['content'],TRUE);
                //整理報價區間(小到大)
                ksort($content);
                $quote_list= $content;

                // 詢價數量有在報價區間才取出報價單價
                foreach($quote_list as $key => $val){
                    if($amount>$val['min'] AND $amount<= $val['max']){
                        // 提供商品報價
                        $product_auto_quote['table_content'][$product_id]['inquiry_reply']= "您詢問的商品報價單價為".$val['price']."元，感謝您的詢問。";
                    } 
                }
            }        
        }

        // muki_printr($product_auto_quote);

        //寫入洽詢主表
        $filed_data = array(
            'inquiry_item' => '',
            'connection_number' => date("YmdHis" . rand(1, 999)),
            'contact_person_number' => $member_number,
           
            'contact_person_name' => $post_data['username'],
            'contact_person_email' => $post_data['email'],
            'contact_person_phone' => $post_data['tel'],
            'contact_person_fax' => '',
            'company' => $post_data['company'],
            'company_url' => '',
            'content'=> $post_data['content'],
            'subject'=> $post_data['subject'],
            'zip_code' => '',
            'city_name' => '',
            'area_name' => '',
            'addres' => '',
            'trade_id' => '',
            'material' => '',
            'surface_treatment' => '',
            'special_comment' =>'',
            'inquire_date' => date('Y-m-d H:i:s'),
            'inquire_status' => 0,
            'create_time'=>date('Y-m-d H:i:s'),
            'modifier'=>'web',
            'modify_time'=>date('Y-m-d H:i:s')
        );
        $res = $this->website_model->insert_cart_list_data($filed_data);
        $connection_id = $res[0]['value'];
        if(isset($res['failed'])){
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_check_send_mail']['error_occurred'];
        }

        $product_list=array();
        if(isset($_SESSION['buy_array']) && count($_SESSION['buy_array'])>0) {
            $product_list=$_SESSION['buy_array'];
        }

        $send_data=array(
            'name'=>$post_data['username'],
            'email'=>$post_data['email'],
            'company'=>$post_data['company'],            
            'tel'=>$post_data['tel'],
            'create_time'=>date("Y-m-d H:i:s"),
            'subject'=>$post_data['subject'],
            'product_list'=>$product_list,
            'product_auto_quote'=>isset($product_auto_quote)? $product_auto_quote: ''
        );






        $local_url[]='http://www.furuide_hdjew.com/';

        // 寄送mail
        if(in_array(base_url(),$local_url)){
            // 測試環境不發信
        } else{
            $this->email_message->inquiry_notice($send_data, $post_data['content']);   
        }

         unset($_SESSION['buy_array']);
        // 黑名單後續不處理, 顯示詢問成功
        $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_check_send_mail']['inquiry_succeeded'];

        //設定一次性SESSION
        $this->session->mark_as_flash('WEBSITE_MESSAGE');

        redirect("/");
    }


// 刪除詢價資料
    public function cart_del($cart_key=0)
    {
        unset($_SESSION['buy_array'][$cart_key]);
        $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_del']['delete_succeeded'];

        $this->session->mark_as_flash('WEBSITE_MESSAGE');     //設定一次性SESSION
        redirect('/website/cart_list');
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
            // $this->data['terms_content'] = $get_index_block_res['result_data']['terms_content']['content'];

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
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['register_check']['no_captcha'];
            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/register");
        }else if($_SESSION[$captcha_name] != $post_data['captcha']) {
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['register_check']['incorrect_captcha'];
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
                    $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['register_check']['register_failed'];

                    //設定一次性SESSION
                    $this->session->mark_as_flash('WEBSITE_MESSAGE');

                    //redirect("/{$this->data['uri_first']}/register");
                }
            } else {
                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['register_check']['repeat_register'];

                //設定一次性SESSION
                $this->session->mark_as_flash('WEBSITE_MESSAGE');

                redirect("/{$this->data['uri_first']}/register");
            }
        }
    }


//搜尋產品
    public function product_list_search($search_text='', $page=1){

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        $banner = $this->website_model->get_banner_list('product');
        $this->data['banner'] = isset($banner['banner'])?$banner:'';
         //定義所選分類id
        $this->data['category_id'] = '';
         /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/";
        // // 取得選單資料
        // $search_data = array(
        //     'level' => 1
        // );
        // $product_category1 = $this->website_product_model->get_product_category_level($search_data);
        //  $this->data['product_category1'] = $product_category1['result_data'];


        //當前分類資訊
        // $res = $this->website_product_model->get_product_category_level(array('id'=>$category_id),'SINGLE');
        // $product_category=$res['result_data'];
        // $this->data['product_category'] = $product_category;

        // 取得產品分類麵包屑
        // $this->data['bread_data'] = $this->website_product_model->get_product_category_bread($category_id, $this->data['own_pages_url']);

        // muki_printr( $this->data['bread_data']);exit;

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 999,                                //每頁顯示筆數
            'uri_segment' => 4,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得列表資料
        $search_data = array(
            'level'=>1,
        );


        //取側標分類
        $res= $this->website_product_model->get_product_category_map(0,$this->data['_language']);
        $this->data['category_list']=$res['category_list'];

        //定義搜尋條件-------------------------------------------------
            $sql = "SELECT DISTINCT pl.id, pl_trans.*, pl.path_name, pp.pic  FROM product_category_map AS pm
            LEFT JOIN product_list AS pl ON pl.id = pm.product_id
            LEFT JOIN product_list_trans AS pl_trans ON pl.id = pl_trans.product_id AND pl_trans.language_code= ?                 
            LEFT JOIN product_picture AS pp ON pp.product_id = pm.product_id AND pp.language_code= ? 
            WHERE   pl.status = 1 
            AND pp.status = 1 AND pp.list_show = 1 ";  

            $filter_data[]=$this->data['_language'];
            $filter_data[]=$this->data['_language'];



            // 對已編碼的 URL 字符串進行解碼
            $search_text= rawurldecode($search_text);
            if($search_text!=''){
                // $sql.="AND product_list.product_name LIKE '%{$search_text}%' OR product_list.type LIKE '%{$search_text}%'";

                // 使用escape_like_str()防止 SQL Injection
                $sql.=" AND (pl_trans.product_name LIKE '%" . $this->db->escape_like_str($search_text)."%' ESCAPE '!'"; 
                $sql.="OR pl.product_model LIKE '%" . $this->db->escape_like_str($search_text)."%' ESCAPE '!')";

            }
            if(isset($post_data['keyword']) AND $post_data['keyword']!=''){

                // 使用escape_like_str()防止 SQL Injection
                $sql.=" AND (pl_trans.product_name LIKE '%" . $this->db->escape_like_str($post_data['keyword'])."%' ESCAPE '!'"; 
                $sql.="OR pl.product_model LIKE '%" . $this->db->escape_like_str($post_data['keyword'])."%' ESCAPE '!')";
            }

            if(isset($post_data['category_id']) AND $post_data['category_id']!=0){
                $sql.=" AND (pm.category_id = {$post_data['category_id']} )";                 
            }

            $sql.="ORDER BY pm.sort_id";

            $product_list = $this->common->select_pages($sql, $filter_data, $page_variable, 'Website');
            $this->data['product_list'] = $product_list['table_list'];
            // muki_printr($product_list);exit;

            $search_data = array(
                'level' => 1,
            );    
            $result = $this->website_product_model->get_product_category_level($search_data,'MULTIPLE',array(),$this->data['_language']);
            $result = $result['result_data'];
            $product_category[1] = $result;


            $category_have_product= $this->common->get_data_distinct('category_id','product_category_map');
            // 移除沒有產品的分類
            if($product_category!='' AND $category_have_product!=''){
                foreach($product_category[1] as $key => $value){
                    if(!in_array($value['id'], $category_have_product)){
                        unset($product_category[1][$key]);
                    }
                }
            }
            $this->data['product_category'] = $product_category;

     $this->load->view('/website/product_list.html',$this->data);
    }

//產品列表-----------------------------------------------------------------------------------------------------------

    public function product_list($path_name='', $page=1){
        $banner = $this->website_model->get_banner_list('product');
        $this->data['banner'] = isset($banner['banner'])?$banner:'';
        
        $res= $this->common->get_data_f1('id', 'product_category',"path_name= ? ", $path_name);
        $category_id= $res!=''? $res: 0;

        // 取得分類介紹
        $res= $this->db->select('pct.*, pc.*')->from('product_category as pc')->
                join('product_category_trans as pct', 'pc.id=pct.category_id','LEFT')->
                where('pc.id',$category_id)->where('pct.language_code',$this->data['_language'])->get()->result_array();
        $this->data['category_info'] = isset($res[0])?$res[0]:'';
         //定義所選分類id
        $this->data['category_id'] = $category_id;

         /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/$category_id";


        // 取得產品分類麵包屑
        // $this->data['bread_data'] = $this->website_product_model->get_product_category_bread($category_id, $this->data['own_pages_url']);
        // muki_printr( $this->data['bread_data']);exit;



        $res= $this->common->get_data_f1('level', 'product_category',"id={$category_id}");
        $level= !empty($res)? $res: 0;
        $this->data['product_category_level']= $level;

        $max_level= $this->common->get_data_f1('max(level)', 'product_category');
    

        // 判斷下一層還有沒有分類
        $count = $this->common->get_data_f1('count(id)', 'product_category',"parent_id={$category_id}");
        $this->data['count']=$count;

        $search_data = array(
            'parent_id'=>$category_id,
        );
        // 判斷下一層還有沒有分類

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 999,                                //每頁顯示筆數
            'uri_segment' => 4,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得列表資料(分類側標)
        // $res = $this->website_product_model->get_product_category_list($search_data, $page_variable);


        //取側標分類
        $res= $this->website_product_model->get_product_category_map($category_id,$this->data['_language']);

        // 紀錄列表資料
        // $this->data['list_num'] = $res['total_rows'];
         // $this->data['product_category_list'] = $res['table_list'];
        $this->data['category_list']=$res['category_list'];

        if($category_id!=0){
            $search_data = array(
                'parent_id'=>$category_id,
            );            
        } else{
            $search_data = array();
        }

        $res = $this->website_product_model->get_product_list($search_data, $page_variable,$this->data['_language']);

        $this->data['pic_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/";

        // 紀錄列表資料
        $this->data['product_list'] = $res['table_list'];        
        $this->data['list_num'] = $res['total_rows'];

        // muki_printr($this->data['product_list']);
        // exit;

        $category_have_product= $this->common->get_data_distinct('category_id','product_category_map');
        for($i=0; $i<=$level; $i++){
            $next_level= $i+1;

            // 未選取產品分類
            if($i==0){
                $search_data = array(
                    'level' => $next_level,
                );    
            } else{
                $parent_id = $this->data['category_list']['category'.$i];
                $search_data = array(
                    'level' => $next_level,
                    'parent_id' => $parent_id,    
                );                
            }

            // 當SQL product_category沒有下一層
            if($next_level>$max_level AND $i!=0){
                break;
            }

            $result = $this->website_product_model->get_product_category_level($search_data,'MULTIPLE',array(),$this->data['_language']);
            $result = $result['result_data'];

            // 移除沒有產品的分類
            if($result!='' AND $category_have_product!=''){
                foreach($result as $key => $value){
                    if(!in_array($value['id'], $category_have_product)){
                        unset($result[$key]);
                    }
                }
            }
            $product_category[$i+1] = $result;
        }

        $this->data['product_category'] = $product_category;


        $this->data['product_picture_src']="{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/";

        $seo_pages_url = "{$this->data['uri_first']}/{$this->data['uri_second']}/";
        $default_seo= $this->website_model->get_seo_list($seo_pages_url);
        $own_pages_seo= $this->website_model->get_seo_list($this->data['own_pages_url']);

        $append = array(
            'title' => '產品種類齊全, 若有需求歡迎與我們聯繫',
            'meta_title' => '產品種類齊全, 若有需求歡迎與我們聯繫',            
            'desc' => '', 
        );

        if($own_pages_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($own_pages_seo,$append);
        } elseif($default_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($default_seo,$append);            
        } else{
            $pages_seo= $this->website_model->arrange_seo_data($append,$this->data['_seo_data']); 
        }
        $this->data['pages_seo']= $pages_seo;

     $this->load->view('/website/product_list.html',$this->data);
    }


//產品明細頁-----------------------------------------------------------------------------------------------------------

    public function product_detailed($path_name)
    {        
        $product_id= $this->common->get_data_f1('id','product_list','path_name= ?',rawurldecode($path_name));

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面
         * search_url : 定義搜尋頁面連結
         * seo_pages_url : 定義SEO頁面群組連結                  
         **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/$product_id";
        $this->data['search_url'] = "/{$this->data['uri_first']}/product_list_search";
        $seo_pages_url = "{$this->data['uri_first']}/{$this->data['uri_second']}/";



        // 取產品Banner資訊
        $banner = $this->website_model->get_banner_list('product');

        $this->data['banner'] = isset($banner['banner'])? $banner: '';
        $search_data = array(
            'product_id' => $product_id,
        );
        // $res = $this->website_product_model->get_product_data($search_data, 'SINGLE');
        $res = $this->website_product_model->get_product_data_simple($search_data, $this->data['_language']);

        // muki_printr('維修中');
        // muki_printr($res);exit;
        $product_detailed=$res;


        //整理JSON格式欄位資料
        $json_col= array('inner_pic','spec','digital_spec','binary_switch','youtube_url','file_url');
        foreach($product_detailed as $col => $data){
            if(in_array($col,$json_col) AND $data!=''){
                $decode_data= json_decode($data,true);
                $product_detailed[$col.'_array']= $decode_data;
                if(is_array($decode_data) AND count($decode_data)>0){
                    foreach($decode_data as $d_col => $d_data){
                        $product_detailed[$d_col]= $d_data;
                    }
                    
                }
                unset($product_detailed[$col]);
            }
        }

        $product_detailed['product_spec_name'] = isset($this->data['_phrase']['product_spec_name'])? $this->data['_phrase']['product_spec_name']:'';

        $this->data['product_detailed'] = $product_detailed;
        // 取出附件
        // $this->data['product_detailed']['product_file'] = $this->common->get_data_f1('files', 'product_files',"product_id = ? ", $product_id);
        // muki_printr($this->data['product_detailed']);exit;

        //將產品內容json轉成陣列
        $this->data['product_detailed']['product_content'] = isset($this->data['product_detailed']['product_content'])? json_decode($this->data['product_detailed']['product_content'],true): "";
        $this->data['product_picture_src']="{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/";


        // 取得統一的建議售價
        // $sql = "SELECT content FROM system_conf
        //         WHERE code = 'CONNECTION_INFO'";

        // $bank = $this->common->get_data($sql, [], 'SINGLE');
        // $this->data['sell'] = json_decode($bank['result_data']['content'], TRUE);



        //加入比較表產品
        $compare_product_id = get_cookie('compare_product_id', TRUE);
        // muki_printr($product_detailed);exit;
        // $this->data['compare_product_id'] = isset($compare_product_id) ? $compare_product_id : array();


        // $img_array=isset($product_detailed['product_picture_data'])?$product_detailed['product_picture_data']:'';
        // if(is_array($img_array)&& count($img_array)>0){
        //     $this->data['product_img1_src']=$img_array[0]['pic_src'];
        // }else{
        //     $this->data['product_img1_src']=isset($product_detailed['default_pic_src'])?$product_detailed['default_pic_src']:'';
        // }

        $this->data['file_src']= "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";

        $product_category_id=$product_detailed['category_node_id'];
        $product_hot = $this->website_product_model->get_product_hot($this->data['_language']);
        $this->data['product_hot'] = $product_hot;

        $res= $this->db->select('category_id')->from('product_category_map')->where('product_id',$product_id)->where('node_type','node')->get()->result_array();
        $product_category_id= array();
        foreach($res as $data){
            $product_category_id[]= $data['category_id'];
        }
        // $product_related =$this->website_product_model->get_product_data(array('product_category_id'=>$product_category_id));

        $product_related= $this->website_product_model->get_product_related($product_category_id[0],$this->data['_language']);
        $this->data['product_related'] = $product_related;
        // muki_printr($product_related);exit;
        // muki_printr($product_category_id);exit;



        //取有產品的所有分類
        $category_all =$this->db->select('pct.category_name, pct.category_id')
            ->from('product_category_map as pcm')
            ->join('product_category as pc', 'pcm.category_id= pc.id','LEFT')
            ->join('product_category_trans as pct', 'pct.category_id= pc.id','LEFT')
            ->where('pc.status',1)
            ->where('pct.language_code', $this->data['_language'])
            ->order_by('pc.id','ASC')
            ->order_by('pc.level','ASC')
            ->distinct()
            ->get()->result_array();
        $this->data['category_all'] = $category_all;
        // muki_printr($this->data['category_all']);exit;

        $max_level= $this->common->get_data_f1('max(level)', 'product_category');

        $level= $this->common->get_data_f1('level', 'product_category',"id={$product_category_id[0]}");
        //取側標分類(主分類)
        $res= $this->website_product_model->get_product_category_map($product_category_id[0],$this->data['_language']);
        $this->data['category_list']=$res['category_list'];

        $category_have_product= $this->common->get_data_distinct('category_id','product_category_map');
        for($i=0; $i<=$level; $i++){
            $next_level= $i+1;

            // 未選取產品分類
            if($i==0){
                $search_data = array(
                    'level' => $next_level,
                );    
            } else{
                $parent_id = $this->data['category_list']['category'.$i];
                $search_data = array(
                    'level' => $next_level,
                    'parent_id' => $parent_id,    
                );                
            }

            // 當SQL product_category沒有下一層
            if($next_level>$max_level AND $i!=0){
                break;
            }

            $result = $this->website_product_model->get_product_category_level($search_data,'MULTIPLE',array(),$this->data['_language']);
            $result = $result['result_data'];

            // 移除沒有產品的分類
            if($result!='' AND $category_have_product!=''){
                foreach($result as $key => $value){
                    if(!in_array($value['id'], $category_have_product)){
                        unset($result[$key]);
                    }
                }
            }
            $product_category[$i+1] = $result;
        }

        // 產品分類側標
        $this->data['product_category'] = $product_category;

        // 取得檔案資訊
        if($this->data['_language']!='tw'){
            $res= $this->db->select('file_type,name,file_url')->from('product_files')
                ->where('product_id', $product_id)
                ->where('language_code',$this->data['_language'])                    
                ->get()->result_array();                
        } else{
            $res= $this->db->select('file_type,name,file_url')->from('product_files')
                ->where('product_id', $product_id)
                ->get()->result_array();                        
        }
        foreach($res as $file_type => $value){
            $this->data['product_detailed']['product_files'][$value['file_type']]= $value;
        }


        //取產品檔案類型
        $product_files_type = $this->data['_phrase']['product_files_type'];
        $this->data['product_files_type'] = $product_files_type;

        // muki_printr($product_detailed['product_files']);exit;


        // $product_belong_category_analysis = explode('###interval###', $product_detailed['product_category_map_group']);

        // $category_list=array();
        // foreach ( $product_belong_category_analysis as $key =>$val){
        //     $category_detailed= explode('###gap###', $val);
        //     $category_id=$category_detailed[3];
        //     $category_name=$category_detailed[5];
        //     $level=$category_detailed[4];
        //     $category_list['category'.$level]=$category_id; 
        //     $category_list['category_name'.$level]=$category_name; 
          
        // }
        // $this->data['category_list']=$category_list;
        // muki_printr($this->data['product_related']);exit;



        $this->data['_seo_data']['title']=$product_detailed['product_name'].'|'.$this->data['_seo_data']['title'];

        $this->data['_seo_data']['meta_title']=$product_detailed['product_name'].'|'.$this->data['_seo_data']['title'];

        $this->data['_seo_data']['desc']= $this->data['_seo_data']['title'].$product_detailed['brief_description'].'|'.$this->data['_seo_data']['desc'];

        $default_seo= $this->website_model->get_seo_list($seo_pages_url);
        $own_pages_seo= $this->website_model->get_seo_list($this->data['own_pages_url']);

        if($product_detailed['default_pic_src']!='' AND $default_seo!=''){
            $default_seo['og_image']= isset($product_detailed['product_picture_data'][0]['pic'])? $product_detailed['product_picture_data'][0]['pic']: '';
        }
        $append = array(
            'title' => $product_detailed['product_model']."-".$product_detailed['product_name'],
            'meta_title' => $product_detailed['product_model']."-".$product_detailed['product_name'],       
            'desc' => $product_detailed['product_name']."| ".strip_tags($product_detailed['brief_description']), 
            'og_image' => isset($product_detailed['product_picture_data'][0]['pic'])? $product_detailed['product_picture_data'][0]['pic']: ''
        );

        if($own_pages_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($own_pages_seo,$append);
        } elseif($default_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($default_seo,$append);            
        } else{
            $pages_seo= $this->website_model->arrange_seo_data($append,$this->data['_seo_data']); 
        }

        $this->data['pages_seo']= $pages_seo;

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
    public function news_list($path_name='', $page = 1)
    {
        $category_id= $this->common->get_data_f1('id','news_category','path_name= ?',rawurldecode($path_name));

        $banner = $this->website_model->get_banner_list('news');

        $this->data['banner'] = isset($banner['banner'])?$banner:'';
        //定義所選分類id
        $this->data['category_id'] = $category_id;
        //取得分類
        $news_category = $this->website_model->get_news_category($this->data['_language']);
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
        if($category_id!=''){
            $res = $this->website_model->get_news($category_id, $page_variable, $this->data['_language']);
        } else{
            $res = $this->website_model->get_all_news($page_variable, $this->data['_language']);            
        }



        foreach($res['table_list'] as $key=> $val){
            if(mb_strlen($val['content'],"utf-8")>20){
                $res['table_list'][$key]['content']= mb_substr($val['content'],0,0,"utf-8")."...";
            } 
        }
        

        $this->data['total_rows'] = $res['total_rows'];
        $this->data['total_page'] = $res['total_page'];
        $this->data['news'] = $res['table_list'];
        // muki_printr($this->data['news']);exit;
        //定義圖片路近
        $this->data['pic_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['news_pic']}/";

        //SEO-----------------------------------------------------------
        $seo_pages_url = "{$this->data['uri_first']}/{$this->data['uri_second']}/";

        $default_seo= $this->website_model->get_seo_list($seo_pages_url);
        $own_pages_seo= $this->website_model->get_seo_list($this->data['own_pages_url']);

        $news_title=""; $news_desc="";
        foreach($this->data['news'] as $value){
            $news_title.= " ".preg_symbol($value['title']);
            $news_desc.= " ".preg_symbol($value['content']);

        }

        $append = array(
            'title' => $news_title,
            'meta_title' => $news_title,
            'desc' => $news_desc,
        );

        if($own_pages_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($own_pages_seo,$append);
        } elseif($default_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($default_seo,$append);            
        } else{
            $pages_seo= $this->website_model->arrange_seo_data($append,$this->data['_seo_data']); 
        }

        $this->data['pages_seo']= $pages_seo;

        $this->load->view('website/news_list.html',$this->data);
    }

    public function news_detailed($path_name)
    {
        $news_id= $this->common->get_data_f1('id','news','path_name= ?',rawurldecode($path_name));

        $banner = $this->website_model->get_banner_list('news');
        $this->data['banner'] = isset($banner['banner'])?$banner:'';
        $search_data = array(
            'id' => $news_id
        );
        $res = $this->website_model->get_news_detailed($search_data, $this->data['_language']);
        $this->data['news_detailed']=$res['result_data'];
        // 定義圖片路徑
        $this->data['news_detailed']['pic_src']=
         ($this->data['news_detailed']['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['news_pic']}/{$this->data['news_detailed']['pic']}" : '';


        //取得分類
        $news_category = $this->website_model->get_news_category();
        $this->data['news_category']= $news_category;

        $res = $this->website_model->get_news_bedore_after($news_id);
        $this->data['before_after'] = $res;



        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$news_id}";
        $seo_pages_url = "{$this->data['uri_first']}/{$this->data['uri_second']}/";
        $default_seo= $this->website_model->get_seo_list($seo_pages_url);
        $own_pages_seo= $this->website_model->get_seo_list($this->data['own_pages_url']);

        $append = array(
            'title' => $this->data['news_detailed']['title'],
            'meta_title' =>  $this->data['news_detailed']['title'],
            'desc' =>  $this->data['news_detailed']['title'],
        );
        if($this->data['news_detailed']['pic']!=''){
            $append['og_image']= $this->data['news_detailed']['pic'];
        }

        if($own_pages_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($own_pages_seo,$append);
        } elseif($default_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($default_seo,$append);            
        } else{
            $pages_seo= $this->website_model->arrange_seo_data($append,$this->data['_seo_data']); 
        }

        $this->data['pages_seo']= $pages_seo;

        // muki_printr($pages_seo);exit;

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
        $banner = $this->website_model->get_banner_list('contact');
        $this->data['banner'] = isset($banner['banner'])?$banner['banner']:'';
        // 定義圖片目錄
        $this->data['pic_pc_src'] = 
            "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['banner_pc']}";

        // muki_printr($this->data['captcha_v3_code']);exit;

        // muki_printr($this->data['banner']);exit;
        //表單型態
        $this->data['form_type'] = 2;//1:洽詢車;2:聯絡我們;

        //reCAPTCHA驗證
        $this->data['captcha_v3_code'] = $this->data['_phrase']['captcha_v3_code']['front_end'];
        
        $this->load->view('website/contact_us.html',$this->data);
    }

    public function contact_us_check()
    {
        //判斷是否重複提交
        if (isset($_COOKIE['formFlag'])) {
            // muki_printr('請勿重複操作');
            // Redirect  page after 3 sec
            // echo "<script type='text/javascript'>setTimeout(function(){ window.location='/website/contact_us'; },3000);</script>";

            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['contact_us_check']['repeat_submit'];

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');
            redirect("/website/contact_us");

        }else{
            // muki_printr('設定時間內沒有送交過');
            setcookie('formFlag', time(), time() + 10000);

            // muki_printr($this->input->post());
            $not_xss_clean_data = array();
            $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
            $url='https://www.google.com/recaptcha/api/siteverify';
            $secret= $this->data['_phrase']['captcha_v3_code']['backend']; 
            $response=$post_data['recaptcha_token'];
            $remoteip=$_SERVER['REMOTE_ADDR'];
            // muki_printr($response);
            // muki_printr($remoteip);

            //取得 google 回傳值
            $request=file_get_contents($url.'?secret='.$secret.'&response='.$response);
            $result_data=json_decode($request,true);
            // muki_printr("REQ".$request);

            // muki_printr("URL".$url);
            // muki_printr("SEQ".$secret);


            // muki_printr($result_data);

            //google recaptcha result_data格式如下：
            // (
            //     [success] => 1
            //     [challenge_ts] => 2022-04-06T08:31:34Z
            //     [hostname] => www.furuide.com
            //     [score] => 0.9
            //     [action] => verify
            // )

            if($result_data['success']){

                $this->contact_us_check_send_mail();
            }else{
                // muki_printr('驗證異常');
                // Redirect  page after 3 sec
                // echo "<script type='text/javascript'>setTimeout(function(){ window.location='/website/contact_us'; },3000);</script>";

                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['contact_us_check']['validation_exception'];
                //設定一次性SESSION
                $this->session->mark_as_flash('WEBSITE_MESSAGE');

                redirect("/website/contact_us");
            }
        }
        exit;


    }

    public function contact_us_check_send_mail()
    {
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 阻擋黑名單
        $black_email= isset($this->data['black_list']['email'])? $this->data['black_list']['email']: array();
        $black_ip= isset($this->data['black_list']['ip'])? $this->data['black_list']['ip']: array();
        if(in_array($post_data['email'],$black_email) OR in_array($this->input->ip_address(),$black_ip)){

            $unset_data = array('recaptcha_token','g-recaptcha-response');
            $input_data = muki_data_arrange($post_data,array(),$unset_data);

            $table_name= 'admin_black_list';
            $res= $this->db->select('id,email,ip')->from($table_name)->where('email =',$post_data['email'])->or_where('ip =',$this->input->ip_address())
                    ->order_by('create_time','ASC')->get()->result_array();
            foreach($res as $key => $black){

                if($key==0){
                    // 修改最早建立的
                    $data = array(
                        'filed_data' => array(
                            'email' => $post_data['email'],
                            'ip' => $this->input->ip_address(),
                            'latest_record' => json_encode($input_data,JSON_UNESCAPED_UNICODE),
                            'modify_time' => date('Y-m-d H:i:s'),
                            'modifier' => 'system_auto'
                        ),
                        'cond' => array('id' => $black['id'])
                    );
                    $this->common->command('update', $table_name, $data);
                } elseif($black['email']!='' AND $black['email']!=$post_data['email']){
                    $data = array(
                        'filed_data' => array(
                            'ip' => $this->input->ip_address(),
                            'latest_record' => json_encode($input_data,JSON_UNESCAPED_UNICODE),
                            'modify_time' => date('Y-m-d H:i:s'),
                            'modifier' => 'system_auto'
                        ),
                        'cond' => array('id' => $black['id'])
                    );
                    $this->common->command('update', $table_name, $data);  
                } elseif($black['ip']!='' AND $black['ip']!=$this->input->ip_address()){
                    $data = array(
                        'filed_data' => array(
                            'email' => $post_data['email'],
                            'latest_record' => json_encode($input_data,JSON_UNESCAPED_UNICODE),
                            'modify_time' => date('Y-m-d H:i:s'),
                            'modifier' => 'system_auto'
                        ),
                        'cond' => array('id' => $black['id'])
                    );
                    $this->common->command('update', $table_name, $data);   
                } else { 
                    //刪除重複資料
                    $data = array(
                        'filed_data' => array(),
                        'cond'       => array('id' => $black['id']),
                    );

                    // 資料刪除
                    $this->common->command('delete', $table_name, $data);
                }
            }
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['contact_us_check_send_mail']['contact_successfully'];
            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');
            redirect("/");            
        }

        // 產品有效即做事後處理，反之導回購物車第1頁並顯示錯誤訊息
        if (true) {
            //會員model
            $this->load->model('website_member_model');
            //找出會員編號，否則建立會員
            $search_data = array(
                'phone' => $post_data['tel'],
                'email' => $post_data['email']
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
                    'member_name' => $post_data['username'],
                    'email' => $post_data['email'],
                    'phone' => $post_data['tel'],
                    'company' => $post_data['company'],
                    'status' => 1,
                    'modifier' => '前台註冊',
                    'create_time' => date('Y-m-d H:i:s')
                );
                $res = $this->website_member_model->insert_member_data($filed_data);
            }

            //組合詢問項目
            // $connection_item = '';
            // foreach ($post_data['inquiry_item'] as $key => $val) {
            //     if ($val == 'others') {
            //         $connection_item .= ($connection_item == '' ? '' : '、') . $post_data['others_text'];
            //     } else {
            //         $connection_item .= ($connection_item == '' ? '' : '、') . $val;
            //     }
            // }
            //寫入洽詢主表
            $filed_data = array(
                'connection_number' => date("YmdHis" . rand(1, 999)),
                'contact_person_number' => $member_number,
                'connection_item' => '',
                'contact_person_name' => $post_data['username'],
                'contact_person_email' => $post_data['email'],
                'contact_person_phone' => $post_data['tel'],
                'contact_person_fax' => '',
                'company' => $post_data['company'],
                'content'=> $post_data['content'],
                'subject'=> $post_data['subject'],
                'company_url' => '',
                'zip_code' => '',
                'city_name' => '',
                'area_name' => '',
                'addres' => '',
                'industry_id' => '',
                'material' => '',
                'surface_treatment' => '',
                'special_comment' =>'',
                'connection_date' => date('Y-m-d H:i:s'),
                'inquire_status' => 0
            );
            $res = $this->website_model->insert_connection_list_data($filed_data);
            $connection_id = $res['value'];

            $send_data=array(
                'name'=>$post_data['username'],
                'email'=>$post_data['email'],
                'company'=>$post_data['company'],
                'tel'=>$post_data['tel'],
                'create_time'=>date("Y-m-d H:i:s"),
                'subject'=>$post_data['subject']
            );
            $this->email_message->contact_us_notice($send_data, $post_data['content']);
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['contact_us_check_send_mail']['contact_successfully'];
            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');
   
            redirect("/");
        } else {

            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['contact_us_check_send_mail']['contact_failed'];

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/contact_us");
        }        
    }



// About ------------------------------------------------------------------------------------------------
    public function about($company_id = 1)
    {
        $banner = $this->website_model->get_banner_list('about');
        $this->data['banner'] = isset($banner['banner'])?$banner:'';

        // 定義圖片目錄
        $this->data['pic_pc_src'] = 
            "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['banner_pc']}";

         //定義所選資料id
        $this->data['company_id'] = $company_id;

        //取得所有公司介紹資料
        $search = array();
        $company_list = $this->website_model->get_company_list_data($search,'MULTIPLE',$this->data['_language']);

        $this->data['company_list'] = $company_list['result_data'];
        //挑出所選資料
        foreach ($this->data['company_list'] as $key => $val) {
            if ($company_id == $val['id']) {
                $this->data['company_detailed'] = $val;
            }
        }
        // muki_printr($this->data['company_list']);exit;
        $this->data['history'] = $this->website_model-> get_company_list_history($this->data['_language']);
        $this->data['history_count'] = count($this->data['history']);




        // 取得聯絡資訊
        $connection_info = $this->common->get_data_f1('content','system_conf',"code = 'CONNECTION_INFO'");
        $connection_info = json_decode($connection_info,TRUE);

        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$company_id}";
        $seo_pages_url = "{$this->data['uri_first']}/{$this->data['uri_second']}/";

        $default_seo= $this->website_model->get_seo_list($seo_pages_url);
        $own_pages_seo= $this->website_model->get_seo_list($this->data['own_pages_url']);

        $append = array(
            'title' => $connection_info['company_name'],
            'meta_title' => $connection_info['company_name'],
            'desc' => "我們是".$connection_info['company_name'].",位於".$connection_info['address'].",歡迎與我們聯繫", 
        );

        if($own_pages_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($own_pages_seo,$append);
        } elseif($default_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($default_seo,$append);            
        } else{
            $pages_seo= $this->website_model->arrange_seo_data($append,$this->data['_seo_data']); 
        }

        $this->data['pages_seo']= $pages_seo;

        $this->load->view('website/about.html',$this->data);
    }

    public function tech($tech_id = 0)
    {
        $banner = $this->website_model->get_banner_list('tech');
        $this->data['banner'] = isset($banner['banner'])?$banner:'';

        //未選定則導流至最小排序,若無tech則導回首頁
        if($tech_id==0){
            $tech_id = $this->website_model->get_tech_default_page();
        }
        if($tech_id==""){
            redirect("/"); exit;
        }



         //定義所選資料id
        $this->data['tech_id'] = $tech_id;





        //取得所有技術支援列表資料
        $search = array();
        $tech_list = $this->website_model->get_tech_list_data($search);
        $this->data['tech_list'] = $tech_list['result_data'];

        //取得所有技術區塊資料
        $search = array('category_id' => $tech_id);
        $tech_block = $this->website_model->get_tech_block_data($search,'MULTIPLE','tech_block',$this->data['_language']);
        // muki_printr($tech_block);exit;
        //挑出所選資料
        foreach ($this->data['tech_list'] as $key => $val) {
            if ($tech_id == $val['id']) {
                $this->data['tech_detailed'] = $val;
                $this->data['tech_detailed']['block_data'] = $tech_block['result_data'];
            }
        }

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['tech_pic'];
        // 定義圖片目錄
        $this->data['tech_detailed']['pic_pc_src'] = 
            "{$this->data['_upload_path']}/ori";




        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$tech_id}";
        $seo_pages_url = "{$this->data['uri_first']}/{$this->data['uri_second']}/";

        $default_seo= $this->website_model->get_seo_list($seo_pages_url);
        $own_pages_seo= $this->website_model->get_seo_list($this->data['own_pages_url']);

        $append = array(
            'title' => $this->data['tech_detailed']['title'],
            'meta_title' => $this->data['tech_detailed']['title'],
            'desc' => $this->data['tech_detailed']['content'], 
        );

        if($own_pages_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($own_pages_seo,$append);
        } elseif($default_seo!=''){
            $pages_seo= $this->website_model->arrange_seo_data($default_seo,$append);            
        } else{
            $pages_seo= $this->website_model->arrange_seo_data($append,$this->data['_seo_data']); 
        }

        $this->data['pages_seo']= $pages_seo;

        // muki_printr($this->data['tech_detailed']);exit;

        $this->load->view('website/tech.html',$this->data);
    }


// Search ------------------------------------------------------------------------------------------------
    // public function search_result()
    // {
    //     $banner = $this->website_model->get_banner_list('product');
    //     $this->data['banner'] = isset($banner['banner'])?$banner:'';
    //     $this->load->view('website/search_result.html',$this->data);
    // }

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
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_permission']['no_login'];

            $this->session->mark_as_flash('WEBSITE_MESSAGE');
            redirect("/{$this->data['uri_first']}/questionnaire_list");
            exit;
        }
        else{
            $member_id = $_SESSION['member_info']['id'];
        }



        //檢查問卷
        if($question_id == 0){
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_permission']['no_questionnaire'];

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
                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_permission']['no_questionnaire'];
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
                        $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_permission']['unopened'];
                        $this->session->mark_as_flash('WEBSITE_MESSAGE');
                        redirect("/{$this->data['uri_first']}/questionnaire_list");
                        exit;
                        break;

                    case 1:
                        //是否填寫
                        if($value['is_complete'] == 1){
                            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_permission']['is_complete'];
                            $this->session->mark_as_flash('WEBSITE_MESSAGE');
                            redirect("/{$this->data['uri_first']}/questionnaire_list");
                            exit;
                        }
                        //是否被代填
                        if($value['is_instead'] == 1){
                            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_permission']['is_instead'];
                            $this->session->mark_as_flash('WEBSITE_MESSAGE');
                            redirect("/{$this->data['uri_first']}/questionnaire_list");
                            exit;
                        }
                        break;

                    case 2:
                        $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_permission']['expired'];                    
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
        $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_check']['completed'];                    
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

        $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_modify_check']['modify_completed'];                    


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


//取得驗證碼---------------------------------------------------------------------------------
    public function get_captcha()
    {
        $config = array('numberOutput' => TRUE, 'session_var' => $this->data['_captcha_name']);
        $this->load->library('captcha',$config);
        $code = $this->captcha->CreateImage();
    }

}
