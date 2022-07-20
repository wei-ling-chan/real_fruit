<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Website_shopping extends WEBSITE_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}

        // 讀取購物車程式庫
        $this->load->library('shopping/shopping_cart');

        // 紀錄會員ID
        $this->member_id = isset($_SESSION['member_info'])? $_SESSION['member_info']['id'] : 0;

        // 讀取訂單程式庫
        $config = array(
            /*'debug_mode' => TRUE,*/
            'member_id' => $this->member_id
        );
        $this->load->library('shopping/orders', $config);
	}

//首頁-----------------------------------------------------------------------------------------------------------

	public function index()
	{
		redirect("/{$this->data['uri_first']}/cart_step1");
	}

// 購物車 - 第一步------------------------------------------------------------------------------------------------

    public function cart_step1()
    {
        /**
         * 定義頁面參數
         *
         * prev_pages_url : 定義前一頁頁面連結
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['prev_pages_url'] = "/{$this->data['uri_first']}/cart_step1";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/cart_step1_check";

// muki_printr($_SESSION['buy_array']);exit;


        // muki_printr($_SESSION);exit;
        if(isset($_SESSION['member_info']))
        {
            $member_id= $_SESSION['member_info']['id'];
            $sql= "Select category_id from member_list where id= ? ";
            $filter_data= array($member_id);
            $res= $this->common->get_data($sql, $filter_data, 'SINGLE');
            $_SESSION['member_info']['category_id']= $res['result_data']['category_id'];
            // $this->dara['category_id']= $category_id;
        }



        /**
         * 定義步驟用變數
         *
         * current_step : 當前步驟
         * is_finish : 是否最後一步
        **/
        $this->data['current_step'] = 1;
        $this->data['is_finish'] = 0;

        // 取得購物車資料
        // $res = $this->shopping_cart->get_items();
        // if($res['num_rows'] > 0) {

        if(isset($_SESSION['buy_array']) && count($_SESSION['buy_array']) > 0){
            
            // 清空訂單欄位，不清除購物車資料
            $this->orders->destroy_orders_fileds(FALSE);

            // 紀錄購物車內容
            // $this->data['shopping_cart_num'] = $res['num_rows'];
            // $this->data['shopping_cart_list'] = $res['result_data'];

            // 紀錄購物車內容
            $this->data['shopping_cart_num'] = count($_SESSION['buy_array']);
            $this->data['shopping_cart_list'] = $_SESSION['buy_array'];



            // 整理購物車資料
            foreach ($this->data['shopping_cart_list'] as $key => $value) {
                // 定義產品詳細頁連結
                $value['product_detail_url'] = "/website/product_detailed/{$value['product_id']}";

                // 小計
                $value['sub_total_format'] = $value['price'] * $value['amount'];



                $this->data['shopping_cart_list'][$key] = $value;
                $product_id_ary[] = $value['product_id'];

            }
            //取得產品圖片
            $this->load->model('website_product_model');
            $search_data = array('product_id'=> $product_id_ary);
            $product_picture = $this->website_product_model->get_product_picture_list($search_data);
            foreach ($this->data['shopping_cart_list'] as $key => $val) {
                foreach($product_picture['result_data'] as $key2 => $val2){
                    if($val['product_id'] == $val2['product_id']){
                        $this->data['shopping_cart_list'][$key]['pic']
                        = ($val2['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/{$val2['pic']}" : '';
                    }
                }
            }

            // 取得運費和經銷商折數
            $sql = "SELECT content FROM system_conf
            WHERE code = 'CONNECTION_INFO'";

            $bank = $this->common->get_data($sql, [], 'SINGLE');
            $this->data['freight_data'] = json_decode($bank['result_data']['content'], TRUE);

            // 經銷商折數
            $this->data['dealer_fold'] = 0;
            if(isset($_SESSION['member_info']['category_id']) && $_SESSION['member_info']['category_id'] == '4'){
                $this->data['dealer_fold'] = $this->data['freight_data']['dealer_fold'];
            }

            //取得行業分類
            $this->load->model('website_inquire_model');
            $search_data = array();
            $trade_category = $this->website_inquire_model->get_trade_category_data($search_data);
            $this->data['trade_category'] = $trade_category['result_data'];

            //取得洽詢分類
            $this->load->model('website_inquire_model');
            $search_data = array();
            $inquire_category = $this->website_inquire_model->get_inquire_category_data($search_data);
            $this->data['inquire_category'] = $inquire_category['result_data'];

            //表單型態
            $this->data['form_type'] = 1;//1:洽詢車;2:聯絡我們;
            $this->load->view('website/shopping/cart_step1.html',$this->data);
        } else {
            $_SESSION['WEBSITE_TYPE'] = 'error';
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['shopping']['no_product'];

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_TYPE');
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/");
        }

    }

    public function cart_step1_check()
    {
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
        $this->load->library('shopping/orders');
        $this->orders->destroy_orders_fileds();


        if(!isset($_SESSION['member_info'])){
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['shopping']['un_login'];

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/cart_step1");
        }

        // 產品有效即做事後處理，反之導回購物車第1頁並顯示錯誤訊息
        if(true) {

            // 紀錄第一頁資訊
            $_SESSION['cart_array']['total'] = $post_data['total'];
            $_SESSION['cart_array']['fare'] = $post_data['fare'];
            $_SESSION['cart_array']['dealer_fold_money'] = $post_data['dealer_fold_money'];
            $_SESSION['cart_array']['premium'] = $post_data['premium'];
            $_SESSION['cart_array']['coupon_id'] = $post_data['coupon_id'];
            $_SESSION['cart_array']['common_coupon_code'] = (isset($post_data['common_coupon_code']))?$post_data['common_coupon_code']:'';

            // // 更新SESSION
            $in = '';
            $i = 0;
            foreach($_SESSION['buy_array'] as $key =>$data){
                $_SESSION['buy_array'][$key]['amount'] = $post_data['quantity'][$i];
                $in .= $key.','; 
                $i++;
            }

            // 取得庫存
            $in = rtrim($in, ",");
            $in = '('.$in.')';

            // 取得庫存
            $sql = "SELECT stock FROM product_list
            WHERE id IN {$in}";

            $stock = $this->common->get_data($sql, [], 'MULTIPLE');
            $stock_data = $stock['result_data'];

            // muki_printr($_SESSION['buy_array']);exit;

            // 庫存比對
            $i = 0;
            foreach($_SESSION['buy_array'] as $key =>$data){
                //有沒有庫存
                $stock=$this->common->get_data_f1('stock','product_list',"id={$data['product_id']}");
                // $is_hold=$this->common->get_data_f1('is_hold','product_list',"id={$data['product_id']}");  
                $status=$this->common->get_data_f1('status','product_list',"id={$data['product_id']}");  
                if($stock<1 OR $status==0){
                    $_SESSION['buy_array'][$key]['amount'] = 1;
                    $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['shopping']['sold_out'];

                    //設定一次性SESSION
                    $this->session->mark_as_flash('WEBSITE_MESSAGE');
                    // unset($_SESSION['buy_array'][$key]);
                    redirect("/{$this->data['uri_first']}/cart_step1");  
                } elseif($data['amount'] > $stock_data[$i]['stock']){
                    $_SESSION['buy_array'][$key]['amount'] = 1;
                    $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['shopping']['shortage'];


                    //設定一次性SESSION
                    $this->session->mark_as_flash('WEBSITE_MESSAGE');
                    redirect("/{$this->data['uri_first']}/cart_step1");   
                }
                $i++;
            }

                            // muki_printr($is_stock);exit;
                // 數量大於庫存
                // if($data['amount'] > $stock_data[$i]['stock']){
                //     $_SESSION['buy_array'][$key]['amount'] = 1;
                // $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['shopping']['shortage'];
                //     //設定一次性SESSION
                //     $this->session->mark_as_flash('WEBSITE_MESSAGE');
                //     redirect("/{$this->data['uri_first']}/cart_step1");   
                // }
            

            redirect("/website_shopping/cart_step2");
        } else {
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['shopping']['no_product'];

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/cart_step1");
        }
    }

// 購物車 - 第二步------------------------------------------------------------------------------------------------

    public function cart_step2()
    {
        // 載入會員 model
        $this->load->model('website_member_model');

        /**
         * 定義頁面參數
         *
         * prev_pages_url : 定義前一頁頁面連結
         * login_pages_url : 定義登入頁面連結
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['prev_pages_url'] = "/{$this->data['uri_first']}/cart_step1";
        $this->data['login_pages_url'] = "/website/login_by_cart";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/cart_step2_check";

        /**
         * 定義狀態參數
         *
         * payment_method_label : 定義付款方式
         * invoice_type_label : 定義發票類型
        **/
        $this->data['payment_method_label'] = $this->data['_phrase']['orders_payment_method'];
        $this->data['invoice_type_label'] = $this->data['_phrase']['orders_invoice_type'];

        /**
         * 定義步驟用變數
         *
         * current_step : 當前步驟
         * is_finish : 是否最後一步
        **/
        $this->data['current_step'] = 2;
        $this->data['is_finish'] = 0;

        // 尚未登入會員就倒回第一步
        if(!isset($_SESSION['member_info'])){
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['shopping']['un_login'];
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/cart_step1");
        }

        // 取得訂單欄位
        // $this->data['orders_fileds'] = $this->orders->get_orders_fileds();

        if(isset($_SESSION['cart_array'])) {
            // 取得產品資訊
            $product_info = $this->common->get_system_conf('PRODUCT_INFO');

            // 紀錄溫層是否開啟
            $this->data['temperature_level_status'] = $product_info['temperature_level_status'];

            // 預設會員初始資料
            $this->data['member_data'] = array(
                'member_name' => '',
                'mobile' => '',
                'email' => '',
                'zip_code' => '',
                'city_name' => '',
                'area_name' => '',
                'address' => ''
            );

            // 預設會員初始地址資料
            $this->data['default_address'] = array(
                'id' =>0,
                'name' => '',
                'mobile' => '',
                'email' => '',
                'zip_code' => '',
                'city_name' => '',
                'area_name' => '',
                'address' => '',
                'full_address' => ''
            );

            // 取得會員資料
            if(isset($_SESSION['member_info'])) {
                $search_data = array('id' => $_SESSION['member_info']['id']);
                $res = $this->website_member_model->get_member_data($search_data, 'SINGLE');

                $this->data['member_data'] = $res['result_data'];

                // 取得會員地址資料
                $search_data = array('member_id' => $_SESSION['member_info']['id']);
                $res = $this->website_member_model->get_member_recipient_address_data($search_data);

                // 紀錄會員地址資料
                $this->data['member_recipient_address_num'] = $res['num_rows'];
                $this->data['member_recipient_address_data'] = $res['result_data'];

                if($this->data['member_recipient_address_num'] > 0) {
                    $key = key($this->data['member_recipient_address_data']);

                    // 紀錄會員地址
                    $this->data['default_address'] = array(
                        'id' => $this->data['member_recipient_address_data'][$key]['id'],
                        'name' => $this->data['member_recipient_address_data'][$key]['name'],
                        'mobile' => $this->data['member_recipient_address_data'][$key]['mobile'],
                        'email' => $this->data['member_recipient_address_data'][$key]['email'],
                        'zip_code' => $this->data['member_recipient_address_data'][$key]['zip_code'],
                        'city_name' => $this->data['member_recipient_address_data'][$key]['city_name'],
                        'area_name' => $this->data['member_recipient_address_data'][$key]['area_name'],
                        'address' => $this->data['member_recipient_address_data'][$key]['address'],
                        'full_address' => $this->data['member_recipient_address_data'][$key]['full_address']
                    );
                }

            }

            // 取得購物車資料
            // $res = $this->shopping_cart->get_items('check_checkout', $this->data['orders_fileds']['check_checkout_data']);

            if(isset($_SESSION['buy_array']) && count($_SESSION['buy_array']) > 0) {
                // 紀錄購物車內容
               
                $this->data['shopping_cart_num'] = count($_SESSION['buy_array']);
                $this->data['shopping_cart_list'] = $_SESSION['buy_array'];

                $this->load->view('website/shopping/cart_step2.html',$this->data);
            } else {
                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['shopping']['no_product'];

                //設定一次性SESSION
                $this->session->mark_as_flash('WEBSITE_MESSAGE');

                redirect("/");
            }


        } else {
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['shopping']['abnormal_operation'];

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/cart_step1");
        }

    }

    public function cart_step2_check()
    {
        // muki_printr($_SESSION['buy_array']);exit;

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 取得選單資料
        // $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        // $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];        

            foreach($_SESSION['buy_array'] as $key =>$data){
                //有沒有庫存
                $stock=$this->common->get_data_f1('stock','product_list',"id={$data['product_id']}");
                // $is_hold=$this->common->get_data_f1('is_hold','product_list',"id={$data['product_id']}");     
                $status=$this->common->get_data_f1('status','product_list',"id={$data['product_id']}");  

                if($stock<1 OR $status==0){
                    //  $_SESSION['buy_array'][$key]['amount'] = 1;
                    $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['shopping']['sold_out'];

                    //設定一次性SESSION
                    $this->session->mark_as_flash('WEBSITE_MESSAGE');
                    // unset($_SESSION['buy_array'][$key]);
                    redirect("/{$this->data['uri_first']}/cart_step1");  
                } 
            }

      

        // 產品有效即做事後處理，反之導回購物車第2頁並顯示錯誤訊息
        if(isset($_SESSION['cart_array'])) {
            // 寫入訂單欄位
            $this->orders->write_orders_fileds($post_data);
            // 建立訂單
            $res = $this->orders->create_yc_orders();
            // 根據建立訂單結果處理，成功做後續處理，失敗就顯示錯誤訊息

            if($res['result']) {
                // 紀錄訂單結果資料
                $orders_result_data = $res['result_data'];


                // 訂單扣庫 
                foreach($_SESSION['buy_array'] as $key =>$data){

                    $updated_stock= $stock-$data['amount'];
                    $sqldata = array(
                        'filed_data' => array('stock' => $updated_stock),
                        'cond' => array('id' => $data['product_id'])
                    );
                    $this->common->command('update', 'product_list',$sqldata,'cms_insert_after',
                        array("ORDERS_SHOPPING_ORDER", "訂單成立 PRODUCT_ID: ({$data['product_id']})"));
                }

                // 清空訂單欄位，購物車資料也清除
                // $this->orders->destroy_orders_fileds(TRUE);
                unset($_SESSION['cart_array']);
                unset($_SESSION['buy_array']);
                unset($_SESSION['other_array']);

                // 記錄暫存訂單資料
                $_SESSION['temp_orders_data'] = array(
                    'orders_number' => $orders_result_data['orders_data']['orders_number'],
                    'orders_id' => $orders_result_data['orders_data']['id']
                );

                //設定一次性SESSION
                $this->session->mark_as_flash('temp_orders_data');

                redirect("/{$this->data['uri_first']}/cart_step3");
            } else {
                $_SESSION['WEBSITE_MESSAGE'] = $res['message'];

                //設定一次性SESSION
                $this->session->mark_as_flash('WEBSITE_MESSAGE');

                redirect("/{$this->data['uri_first']}/cart_step2");
            }
        } else {
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['shopping']['order_error'];

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/cart_step2");
        }
    }

// 購物車 - 第三步------------------------------------------------------------------------------------------------

    public function cart_step3()
    {
        /**
         * 定義頁面參數
         *
         * prev_pages_url : 定義前一頁頁面連結
        **/
        $this->data['prev_pages_url'] = "/{$this->data['uri_first']}/cart_step1";

        /**
         * 定義步驟用變數
         *
         * current_step : 當前步驟
         * is_finish : 是否最後一步
        **/
        $this->data['current_step'] = 3;
        $this->data['is_finish'] = 1;








        // 存在暫存訂單資料即顯示訂單結果頁面，反之顯示錯誤訊息
        if(isset($_SESSION['temp_orders_data'])) {
            // 記錄暫存訂單資料
            $orders_data = $_SESSION['temp_orders_data'];

            // 取得付款方式
            $sql = "select payment_method from orders where id= ? ";
            $filter_data= $orders_data['orders_id'];
            $res = $this->common->get_data($sql, $filter_data, 'SINGLE');
            $this->data['payment_method']= $res['result_data']['payment_method'];


            // 紀錄要顯示於頁面的資料
            $this->data['orders_number'] = $orders_data['orders_number'];
            $this->data['member_center_url'] = "/website_member";
            //$this->data['member_orders_url'] = "/website_member/member_orders/{$orders_data['orders_id']}";
            $this->data['member_orders_url'] = "/website_member/member_orders_list";

            $this->load->view('website/shopping/cart_step3.html',$this->data);
        } else {
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['shopping']['unfinished'];

             $this->session->mark_as_flash('WEBSITE_MESSAGE');     //設定一次性SESSION

             redirect("/");
        }


    }
// 刪除購物車資料------------------------------------------------------------------------------------------------
    public function cart_del($cart_key)
    {

        unset($_SESSION['buy_array'][$cart_key]);
        $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['shopping']['delete_succeeded'];

        $this->session->mark_as_flash('WEBSITE_MESSAGE');     //設定一次性SESSION
        redirect('/website_shopping/cart_step1');
    }

    public function line_pay($orders_number)
    {

        $sql= "select id, orders_total, discount_coupon, discount_coin from orders 
        where orders_number= ? ";
        $filter_data= $orders_number;
        $res= $this->common->get_data($sql, $filter_data, 'SINGLE');
        $orders_data= $res['result_data'];
        $orders_data['orders_number']= $orders_number;
        $orders_id= $orders_data['id']; 

        // $orders_data = array(
        //     'id'=> '20308',
        //     'orders_total' => '1',
        //     'discount_price' => '90',
        //     'orders_number' => 'T'.time(),
        // );
        // muki_printr($orders_data);
        // muki_printr("======================");

        $sql= "select product_id, product_name, amount, sales_price from orders_detail 
        where orders_id= ? ";
        $filter_data= $orders_id;
        $res= $this->common->get_data($sql, $filter_data, 'MULTIPLE');

        // muki_printr("======================");
        // muki_printr($res);


        $orders_detail_data = array();

        foreach($res['result_data'] as $key => $val)
        {   
            // amount和sales_price必須+0強制轉型為數字
            $orders_detail_data[$key]['product_id'] = $val['product_id'];
            $orders_detail_data[$key]['product_name'] = $val['product_name'];
            $orders_detail_data[$key]['product_img'] = "";
            $orders_detail_data[$key]['amount'] = $val['amount']+0;
            $orders_detail_data[$key]['sales_price'] = $val['sales_price']+0;

            // array(
            //     'product_id' => $res['result_data']['product_id'],
            //     'product_name' => $res['result_data']['product_name'],
            //     'product_img' => '',
            //     'amount' =>  $res['result_data']['amount'],
            //     'sales_price' => 1,
            // );            
        }


        // muki_printr($orders_detail_data);
        // muki_printr("====================");

        // $orders_detail_data[] = array(
        //     'product_id' => 40,
        //     'product_name' => '經典原味 一斤',
        //     'product_img' => '',
        //     'amount' => 1,
        //     'sales_price' => 1,
        // );

        $url_data = array(
            'confirmUrl' =>'http://yc.ycseo.com.tw/Website_shopping/line_pay_confirm', //muki3
            'cancelUrl' =>  'muki3',
        );
        $this->load->library('cash_flow/cash_linepay');
        $linepay_return = $this->cash_linepay->create_cash_orders($orders_data,$orders_detail_data,$url_data);

        //接收Linepay回傳 returnCode/paymentUrl/transactionId/paymentAccessToken/error_message
        $returnCode= $linepay_return['data']['returnCode'];


        if($returnCode=='0000')
        {
            $paymentUrl_web= $linepay_return['data']['info']['paymentUrl']['web'];
            $paymentUrl_app= $linepay_return['data']['info']['paymentUrl']['app'];        
            $transactionId= $linepay_return['data']['info']['transactionId'];
            $paymentAccessToken= $linepay_return['data']['info']['paymentAccessToken'];

            $data = array(
                'filed_data' => array('transaction_id' => $transactionId),
                'cond' => array('id' => $orders_id)//WHRE條件 比對type
            );
            $result = $this->common->command('update','orders',$data);

            //確認linepay request則做後續處理
            $this->data['returnCode']= $returnCode;
            $this->data['paymentUrl_web']= $paymentUrl_web;
            $this->data['message_title']="即將帶您前往LINE Pay付款連結";
            $this->data['message_des']="執行付款前請確認商品及金額是否正確";

        } else{

            $error_message= $linepay_return['error_message'];
            
            $this->data['message_title']="訂單發生錯誤，請稍後再試";
            $this->data['message_des']= $error_message;

        }
        $this->data['member_center_url'] = "/website_member";
        $this->load->view('website/shopping/linepay.html',$this->data);
    }

    public function line_pay_confirm($transactionId='',$orderId='')
    {

        $this->data['member_center_url'] = "/website_member";

        $confirm_data= array();
        $confirm_data['order_id']=  $this->input->get("orderId");
        $confirm_data['transactionId']= $this->input->get("transactionId");

        $this->load->library('cash_flow/cash_linepay');
        $confirm_res=$this->cash_linepay->confirm_orders($confirm_data);

        $confirmCode= $confirm_res['data']['returnCode'];
        if($confirmCode=="0000")
        {
            $this->data['message_title']="付款完成";
            $this->data['message_des']="您可以到會員中心查詢訂單";

            $sql="Select id from orders where orders_number= ? ";
            $filter_data= $confirm_data['order_id'];
            $res= $this->common->get_data($sql, $filter_data, 'SINGLE');
    
            $update_data= array();
            $update_data['id']= $res['result_data']['id'];

        // 編輯包裹
            $res = $this->orders->modify_orders_payment($update_data);
            // muki_printr($res);exit;


        } else{
            $this->data['message_title']="付款失敗";
            $this->data['message_des']="付款發生錯誤，請稍後再試";
        }
        // muki_printr($confirm_res);exit;
        $this->load->view('website/shopping/linepay.html',$this->data);
    }

}
