<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * 訂單函式庫
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

class Orders
{
    protected $CI;

    /**
     * 預設變數
     *
     * session_name : session名稱
     * debug_mode : debug模式
     * member_id : 會員ID
     *
    **/
    public $session_name = 'orders_fileds';
    public $debug_mode = FALSE;
    public $member_id = 0;

	function __construct(array $config = array())
	{
		// 分配 CodeIgniter 的資源
	    $this->CI =& get_instance();

		// 取得片語集資料
		$phrase_list = $this->CI->config->item('phrase');

		/**
         * 基本資料定義
         *
         * now_date : 現在日期
         * now_time : 現在日期時間
         * modifier : 預設編輯者
         * data : 回傳資料(result: 結果、message:訊息)
         *
        **/
		$this->now_date = date('Y-m-d');
		$this->now_time = date('Y-m-d H:i:s');
        $this->modifier = 'system';
		$this->data = array('result' => 1, 'message' => '');

        // 載入訂單model
        $this->CI->load->model('shopping/orders_model');
        $this->orders_model = $this->CI->orders_model;

		// 載入database
		$this->db = $this->CI->db;

        // 載入輸入類方法
        $this->input = $this->CI->input;

        // 預設控制項
        $default_config = array(
            'session_name' => $this->session_name,
            'debug_mode' => $this->debug_mode,
            'member_id' => $this->member_id
        );

        // 合併控制項
        $config = array_merge($default_config,$config);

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
        // 不存在訂單欄位資料就將其建立
        if(!isset($_SESSION[$this->session_name])) {
            $_SESSION[$this->session_name] = array();
        }

        // 根據config資料設定預設變數
        foreach ($config as $key => $val) {
            if (isset($this->$key)) {
                $this->$key = $val;
            }
        }

        return $this;
    }

/**
 * 建立訂單
 *
 * @return  array
 */

    public function create_orders()
    {
        // 讀取購物車函式庫
        $this->CI->load->library('shopping/shopping_cart');
        $this->shopping_cart = $this->CI->shopping_cart;

        // 讀取產品庫存函式庫
        $this->CI->load->library('shopping/product_stock');
        $this->product_stock = $this->CI->product_stock;

        // 載入會員model
        $this->CI->load->model('website_member_model');
        $this->website_member_model = $this->CI->website_member_model;

        // 取得取得訂單欄位
        $orders_fileds = $this->get_orders_fileds();

        // 取得購物車資料
        $res = $this->shopping_cart->get_items('check_checkout', $orders_fileds['check_checkout_data']);
        muki_printr($orders_fileds);
        muki_printr($res);

        if($res['num_rows'] > 0) {
            // 紀錄購物車項目
            $shopping_cart_items = $res['result_data'];

            // 計算各項金額
            $various_price = $this->calculation_various_price();

            // 取得會員資料
            $search_data = array(
                'id' => $this->member_id
            );
            $res = $this->website_member_model->get_member_data($search_data);
            $member_data = $res['result_data'];
            if($res['num_rows'] == 1) {
                ####################################### 1. 處理訂單資料新增 #######################################
                // 整理訂單資料
                $orders_data = array(
                    'member_id' => $member_data['id'],
                    'member_account' => $member_data['account'],
                    'coupon_id' => 0,
                    'coupon_code' => '',
                    'ori_total' => $various_price['ori_total'],
                    'discount_coupon' => (isset($various_price['discount_coupon']) ? $various_price['discount_coupon'] : 0),
                    'discount_coin' => (isset($various_price['discount_coin']) ? $various_price['discount_coin'] : 0),
                    'normal_temperature_freight' => $various_price['normal_temperature_freight'],
                    'refrigerated_freight' => $various_price['refrigerated_freight'],
                    'frozen_freight' => $various_price['frozen_freight'],
                    'freight_total' => $various_price['freight_total'],
                    'orders_total' => $various_price['orders_total'],
                    'orders_memo' => $orders_fileds['orders_memo'],
                    'orders_date' => $this->now_date,
                    'orders_time' => $this->now_time,
                    'payment_method' => $orders_fileds['payment_method'],
                    'delivery_method' => $orders_fileds['delivery_method'],
                    'ip_address' => $this->input->ip_address(),
                    'modifier' => $member_data['account'],
                    'create_time' => $this->now_time
                );

                // 開啟資料庫交易
                $this->db->trans_start($this->debug_mode);

                // 新增訂單資料
                $res = $this->orders_model->insert_orders_data($orders_data);

                // 錯誤代碼為0(正常執行)，才處理其他訂單資料寫入
                if($res['error_code'] == 0) {
                    // 紀錄訂單資料
                    $orders_data = $res['filed_data'];
                    $orders_id = $res['value'];

                    // 使用coupon
                    if (isset($orders_fileds['coupon_id']) && $orders_fileds['coupon_id'] >0){
                        $use_coupon_data = array(
                            'coupon_id' => $orders_fileds['coupon_id'],
                            'common_coupon_code' => $orders_fileds['common_coupon_code']
                        );
                        $res = $this->_use_coupon($use_coupon_data, $member_data['id'], $orders_id, $various_price['discount_coupon_before']);

                        // 成功寫入coupon就紀錄coupon ID、代碼
                        if($res['result']) {
                            $orders_data['coupon_id'] = $res['coupon_data']['coupon_id'];
                            $orders_data['coupon_code'] = $res['coupon_data']['coupon_code'];
                        }
                    }

                    // 使用紅利
                    if (isset($orders_fileds['is_use_coin']) && $orders_fileds['is_use_coin'] == 1){
                        $use_coin_data = array(
                            'is_use_coin' => $orders_fileds['is_use_coin'],
                            'use_coin' => $orders_fileds['use_coin']
                        );
                        $res = $this->_use_coin($use_coin_data, $member_data['id'], $orders_id, $orders_data['orders_number'], $various_price['discount_coin_before']);
                    }
                    ####################################### 2. 處理訂單明細資料新增 #######################################

                    // 整理訂單明細資料
                    foreach ($shopping_cart_items as $key => $value) {
                        // 紀錄要新增的產品明細資料
                        $orders_detail_data[] = array(
                            'orders_id' => $orders_id,
                            'product_category_id' => $value['product_category_id'],
                            'product_id' => $value['product_id'],
                            'product_spec_id' => $value['product_spec_id'],
                            'product_name' => $value['product_name'],
                            'temperature_level' => $value['temperature_level'],
                            'product_spec_main_name_1' =>(isset($value['spec_main_name_1']) AND $value['spec_main_name_1'] != '') ? $value['spec_main_name_1'] : '',
                            'product_spec_main_name_2' => (isset($value['spec_main_name_2']) AND $value['spec_main_name_2'] != '') ? $value['spec_main_name_2'] : '',
                            'product_spec_detail_name_1' => (isset($value['spec_detail_name_1']) AND $value['spec_detail_name_1'] != '') ? $value['spec_detail_name_1'] : '',
                            'product_spec_detail_name_2' => (isset($value['spec_detail_name_2']) AND $value['spec_detail_name_2'] != '') ? $value['spec_detail_name_2'] : '',
                            'ori_price' => $value['ori_price'],
                            'sales_price' => $value['sales_price'],
                            'real_price' => $value['sales_price'],
                            'amount' => $value['amount'],
                            'total_price' => $value['sub_total'],
                            'product_type' => 1,
                            'status' => 1,
                            'modifier' => $member_data['account'],
                            'create_time' => $this->now_time
                        );
                    }

                    // 新增訂單明細資料
                    $res = $this->orders_model->insert_orders_detail_data($orders_detail_data);

                    ####################################### 3. 處理訂單會員資料新增 #######################################

                    // 整理訂單會員資訊
                    $orders_member_info = array(
                        'orders_id' => $orders_id,
                        'member_id' => $member_data['id'],
                        'member_name' => $member_data['member_name'],
                        'member_mobile' => $member_data['mobile'],
                        'member_email' => $member_data['email'],
                        'member_zip_code' => $member_data['zip_code'],
                        'member_city_name' => $member_data['city_name'],
                        'member_area_name' => $member_data['area_name'],
                        'member_address' => $member_data['address'],
                        'recipient_name' => $orders_fileds['recipient_name'],
                        'recipient_mobile' => $orders_fileds['recipient_mobile'],
                        'recipient_email' => $orders_fileds['recipient_email'],
                        'recipient_zip_code' => $orders_fileds['recipient_zip_code'],
                        'recipient_city_name' => $orders_fileds['recipient_city_name'],
                        'recipient_area_name' => $orders_fileds['recipient_area_name'],
                        'recipient_address' => $orders_fileds['recipient_address'],
                        'modifier' => $member_data['account'],
                        'create_time' => $this->now_time
                    );

                    // 新增訂單明細資料
                    $res = $this->orders_model->insert_orders_member_info_data($orders_member_info);

                    ####################################### 4. 處理訂單紀錄 #######################################

                    // 訂單異動庫存
                    $res = $this->product_stock->orders_change_stock($orders_id, 'orders_sales');

                    // 訂單資料皆正常，才新增訂單紀錄
                    if($orders_data AND $orders_detail_data AND $orders_member_info) {
                        // 整理更新的訂單紀錄資料
                        $new_order_data = array(
                            'orders_data' => $orders_data,
                            'orders_detail_data' => $orders_detail_data,
                            'orders_member_info' => $orders_member_info,
                        );

                        // 寫訂單紀錄
                        muki_orders_logs($orders_id,'',$new_order_data,'前台訂購','add');
                    }

                    // 執行資料庫交易
                    $this->db->trans_complete();

                    if($this->db->trans_status()) {
                        $this->data = array(
                            'result' => 1,
                            'result_data' => $new_order_data,
                            'message' => '訂單建立成功'
                        );
                    } else {
                        $this->data = array(
                            'result' => -999,
                            'message' => '資料庫異動失敗'
                        );
                    }
                } else {
                    // 執行資料庫交易
                    $this->db->trans_complete();

                    $this->data = array(
                        'result' => -3,
                        'message' => '訂單編號重複'
                    );
                }
            } else {
                $this->data = array(
                    'result' => -2,
                    'message' => '查無此會員'
                );
            }

        } else {
            $this->data = array(
                'result' => -1,
                'message' => '購物車沒有資料'
            );
        }

        return $this->data;
    }

/**
 * 建立測試訂單
 *
 * @return  array
 */

    public function create_orders_test()
    {
        // 讀取購物車函式庫
        $this->CI->load->library('shopping/shopping_cart');
        $this->shopping_cart = $this->CI->shopping_cart;

        // 讀取產品庫存函式庫
        $this->CI->load->library('shopping/product_stock');
        $this->product_stock = $this->CI->product_stock;

        // 載入會員model
        $this->CI->load->model('website_member_model');
        $this->website_member_model = $this->CI->website_member_model;

        // 取得取得訂單欄位
        $orders_fileds = [
            'check_checkout_data' => [
                '145' => 145
            ],
            'item_amt' => 1,
            'delivery_method' => 'home_delivery',
            'freight_location' => 1,
            'use_coin' => 0,
            'coupon_id' => 0,
            'is_use_coin' => 0,
            'member_name' => '測試會員',
            'member_mobile' => '0911123456',
            'member_email' => 'mukiluo@gmail.com',
            'member_zip_code' => '407',
            'member_city_name' => '台中市',
            'member_area_name' => '西屯區',
            'member_address' => '100號',
            'recipient_name' => '賴昱銘',
            'recipient_mobile' => '0933651392',
            'recipient_email' => 'mukicorn@gmail.com',
            'recipient_zip_code' => '400',
            'recipient_city_name' => '臺中市',
            'recipient_area_name' => '中區',
            'recipient_address' => '臺中市西屯區台灣大道',
            'get_coin' => 16,
            'payment_method' => 'credit',
            'invoice_type' => 1,
            'invoice_title' => '',
            'invoice_number' => '',
            'orders_memo' => '',
        ];

        // 取得購物車資料
        $res = [
            'result_data' => [
                '0' => [
                    'product_category_id' => 6,
                    'product_id' => 17,
                    'product_spec_id' => 145,
                    'product_category_name' => '產品分類1-2',
                    'product_name' => '測試產品123',
                    'temperature_level' => 1,
                    'spec_main_name_1' => '尺寸',
                    'spec_main_name_2' => '顏色',
                    'spec_detail_name_1' => 'S',
                    'spec_detail_name_2' => '黑色',
                    'ori_price' => 100,
                    'sales_price' => 50,
                    'amount' => 1,
                    'sub_total' => 50,
                    'stock' => 995,
                    'ori_price_format' => 100,
                    'sales_price_format' => 50,
                    'sub_total_format' => 50,
                    'stock_format' => 995
                ],
            ],
            'num_rows' => 1,
            'total_price' => 50,
            'total_price_format' => 50,
        ];

        if($res['num_rows'] > 0) {
            // 紀錄購物車項目
            $shopping_cart_items = $res['result_data'];

            // 計算各項金額
            $various_price = [
                'ori_total' => 50,
                'discount_coupon_before' => 50,
                'discount_coupon' => 0,
                'discount_coin_before' => 50,
                'discount_coin' => 0,
                'freight_total_before' => 50,
                'normal_temperature_freight' => 0,
                'refrigerated_freight' => 0,
                'frozen_freight' => 0,
                'freight_total' => 0,
                'orders_total' => 50,
                'get_coin' => 16
            ];

            $res = [
                'num_rows' => 1,
                'result_data' => [
                    'id' => 1,
                    'category_id' => 1,
                    'category_name' => '一般會員',
                    'account' => 'mukitest',
                    'password' => 'e10adc3949ba59abbe56e057f20f883e',
                    'member_name' => '測試會員',
                    'pic' => 'member_20180904151754123658.jpg',
                    'gender' => 0,
                    'birthday' => '1988-10-10',
                    'phone' => '0423305214',
                    'mobile' => '0911123456',
                    'email' => 'mukiluo@gmail.com',
                    'zip_code' => '407',
                    'city_name' => '台中市',
                    'area_name' => '西屯區',
                    'address' => '100號',
                    'full_address' => '407台中市西屯區100號',
                    'discount_percent' => 80,
                    'discount_percent_by_calculation' => 0.8000,
                    'epaper_subscribe_status' => 3,
                    'create_time' => '2018-05-03 14:32:26',
                    'pic_src' => '/assets/uploads/200x200/member_20180904151754123658.jpg'
                ],
            ];

            $member_data = $res['result_data'];

            if($res['num_rows'] == 1) {
                ####################################### 1. 處理訂單資料新增 #######################################
                // 整理訂單資料
                $orders_data = array(
                    'member_id' => $member_data['id'],
                    'member_account' => $member_data['account'],
                    'coupon_id' => 0,
                    'coupon_code' => '',
                    'ori_total' => $various_price['ori_total'],
                    'discount_coupon' => $various_price['discount_coupon'],
                    'discount_coin' => $various_price['discount_coin'],
                    'normal_temperature_freight' => $various_price['normal_temperature_freight'],
                    'refrigerated_freight' => $various_price['refrigerated_freight'],
                    'frozen_freight' => $various_price['frozen_freight'],
                    'freight_total' => $various_price['freight_total'],
                    'orders_total' => $various_price['orders_total'],
                    'orders_memo' => $orders_fileds['orders_memo'],
                    'orders_date' => $this->now_date,
                    'orders_time' => $this->now_time,
                    'payment_method' => $orders_fileds['payment_method'],
                    'delivery_method' => $orders_fileds['delivery_method'],
                    'ip_address' => $this->input->ip_address(),
                    'modifier' => $member_data['account'],
                    'create_time' => $this->now_time
                );

                // 開啟資料庫交易
                $this->db->trans_start($this->debug_mode);

                // 新增訂單資料
                $res = $this->orders_model->insert_orders_data($orders_data);

                // 錯誤代碼為0(正常執行)，才處理其他訂單資料寫入
                if($res['error_code'] == 0) {
                    // 紀錄訂單資料
                    $orders_data = $res['filed_data'];
                    $orders_id = $res['value'];

                    // 使用coupon
                    if (!empty($orders_fileds['coupon_id']) &&!empty($orders_fileds['common_coupon_code'])  ) {
                        $use_coupon_data = array(
                            'coupon_id' => $orders_fileds['coupon_id'],
                            'common_coupon_code' => $orders_fileds['common_coupon_code']
                        );
                        $res = $this->_use_coupon($use_coupon_data, $member_data['id'], $orders_id, $various_price['discount_coupon_before']);

                        // 成功寫入coupon就紀錄coupon ID、代碼
                        if($res['result']) {
                            $orders_data['coupon_id'] = $res['coupon_data']['coupon_id'];
                            $orders_data['coupon_code'] = $res['coupon_data']['coupon_code'];
                        }
                    }

                    // 使用紅利
                    $use_coin_data = array(
                        'is_use_coin' => $orders_fileds['is_use_coin'],
                        'use_coin' => $orders_fileds['use_coin']
                    );
                    $res = $this->_use_coin($use_coin_data, $member_data['id'], $orders_id, $orders_data['orders_number'], $various_price['discount_coin_before']);

                    ####################################### 2. 處理訂單明細資料新增 #######################################

                    // 整理訂單明細資料
                    foreach ($shopping_cart_items as $key => $value) {
                        // 紀錄要新增的產品明細資料
                        $orders_detail_data[] = array(
                            'orders_id' => $orders_id,
                            'product_category_id' => $value['product_category_id'],
                            'product_id' => $value['product_id'],
                            'product_spec_id' => $value['product_spec_id'],
                            'product_name' => $value['product_name'],
                            'temperature_level' => $value['temperature_level'],
                            'product_spec_main_name_1' =>(isset($value['spec_main_name_1']) AND $value['spec_main_name_1'] != '') ? $value['spec_main_name_1'] : '',
                            'product_spec_main_name_2' => (isset($value['spec_main_name_2']) AND $value['spec_main_name_2'] != '') ? $value['spec_main_name_2'] : '',
                            'product_spec_detail_name_1' => (isset($value['spec_detail_name_1']) AND $value['spec_detail_name_1'] != '') ? $value['spec_detail_name_1'] : '',
                            'product_spec_detail_name_2' => (isset($value['spec_detail_name_2']) AND $value['spec_detail_name_2'] != '') ? $value['spec_detail_name_2'] : '',
                            'ori_price' => $value['ori_price'],
                            'sales_price' => $value['sales_price'],
                            'real_price' => $value['sales_price'],
                            'amount' => $value['amount'],
                            'total_price' => $value['sub_total'],
                            'product_type' => 1,
                            'status' => 1,
                            'modifier' => $member_data['account'],
                            'create_time' => $this->now_time
                        );
                    }

                    // 新增訂單明細資料
                    $res = $this->orders_model->insert_orders_detail_data($orders_detail_data);

                    ####################################### 3. 處理訂單會員資料新增 #######################################

                    // 整理訂單會員資訊
                    $orders_member_info = array(
                        'orders_id' => $orders_id,
                        'member_id' => $member_data['id'],
                        'member_name' => $member_data['member_name'],
                        'member_mobile' => $member_data['mobile'],
                        'member_email' => $member_data['email'],
                        'member_zip_code' => $member_data['zip_code'],
                        'member_city_name' => $member_data['city_name'],
                        'member_area_name' => $member_data['area_name'],
                        'member_address' => $member_data['address'],
                        'recipient_name' => $orders_fileds['recipient_name'],
                        'recipient_mobile' => $orders_fileds['recipient_mobile'],
                        'recipient_email' => $orders_fileds['recipient_email'],
                        'recipient_zip_code' => $orders_fileds['recipient_zip_code'],
                        'recipient_city_name' => $orders_fileds['recipient_city_name'],
                        'recipient_area_name' => $orders_fileds['recipient_area_name'],
                        'recipient_address' => $orders_fileds['recipient_address'],
                        'modifier' => $member_data['account'],
                        'create_time' => $this->now_time
                    );

                    // 新增訂單明細資料
                    $res = $this->orders_model->insert_orders_member_info_data($orders_member_info);

                    ####################################### 4. 處理訂單紀錄 #######################################

                    // 訂單異動庫存
                    $res = $this->product_stock->orders_change_stock($orders_id, 'orders_sales');

                    // 訂單資料皆正常，才新增訂單紀錄
                    if($orders_data AND $orders_detail_data AND $orders_member_info) {
                        // 整理更新的訂單紀錄資料
                        $new_order_data = array(
                            'orders_data' => $orders_data,
                            'orders_detail_data' => $orders_detail_data,
                            'orders_member_info' => $orders_member_info,
                        );

                        // 寫訂單紀錄
                        muki_orders_logs($orders_id,'',$new_order_data,'前台訂購','add');
                    }

                    // 執行資料庫交易
                    $this->db->trans_complete();

                    if($this->db->trans_status()) {
                        $this->data = array(
                            'result' => 1,
                            'result_data' => $new_order_data,
                            'message' => '訂單建立成功'
                        );
                    } else {
                        $this->data = array(
                            'result' => -999,
                            'message' => '資料庫異動失敗'
                        );
                    }
                } else {
                    // 執行資料庫交易
                    $this->db->trans_complete();

                    $this->data = array(
                        'result' => -3,
                        'message' => '訂單編號重複'
                    );
                }
            } else {
                $this->data = array(
                    'result' => -2,
                    'message' => '查無此會員'
                );
            }

        } else {
            $this->data = array(
                'result' => -1,
                'message' => '購物車沒有資料'
            );
        }

        return $this->data;
    }

/**
* 建立訂單(20211212)
* 客製言青訂單
*
* @return  array
*/
    public function create_yc_orders()
    {
        // 讀取購物車函式庫
        $this->CI->load->library('shopping/shopping_cart');
        $this->shopping_cart = $this->CI->shopping_cart;

        // 讀取產品庫存函式庫
        $this->CI->load->library('shopping/product_stock');
        $this->product_stock = $this->CI->product_stock;

        // 載入會員model
        $this->CI->load->model('website_member_model');
        $this->website_member_model = $this->CI->website_member_model;

        if(isset($_SESSION['buy_array']) && count($_SESSION['buy_array']) > 0) {


            // 取得會員資料
            $search_data = array(
                'id' => $this->member_id
            );
            $res = $this->website_member_model->get_member_data($search_data);
            $member_data = $res['result_data'];

            // 取得取得訂單欄位
            $orders_fileds = $this->get_orders_fileds();
        
            if($res['num_rows'] == 1) {
            
                ####################################### 1. 處理訂單資料新增 #######################################
                // 整理訂單資料
                $orders_data = array(
                    'member_id' => $member_data['id'],
                    'member_account' => $member_data['account'],
                    'coupon_id' => $_SESSION['cart_array']['coupon_id'],
                    'coupon_code' => $_SESSION['cart_array']['common_coupon_code'],
                    'ori_total' => $_SESSION['cart_array']['total'] + $_SESSION['cart_array']['premium'] - $_SESSION['cart_array']['fare'] + $_SESSION['cart_array']['dealer_fold_money'],
                    'discount_coupon' => $_SESSION['cart_array']['premium'],
                    'discount_coin' => 0,
                    'normal_temperature_freight' => $_SESSION['cart_array']['fare'],
                    'refrigerated_freight' => 0,
                    'frozen_freight' => 0,
                    'freight_total' => $_SESSION['cart_array']['fare'],
                    // 'dealer_fold_total' => $_SESSION['cart_array']['dealer_fold_money'],
                    'orders_total' =>$_SESSION['cart_array']['total'],
                    'orders_memo' => $orders_fileds['orders_memo'],
                    'orders_date' => $this->now_date,
                    'orders_time' => $this->now_time,
                    'payment_method' => $orders_fileds['payment_method'],
                    'delivery_method' => 'home_delivery', //宅配
                    'ip_address' => $this->input->ip_address(),
                    'modifier' => $member_data['account'],
                    'create_time' => $this->now_time
                );

                // 開啟資料庫交易
                $this->db->trans_start($this->debug_mode);

                // 新增訂單資料
                $res = $this->orders_model->insert_orders_data($orders_data);

                // 錯誤代碼為0(正常執行)，才處理其他訂單資料寫入
                if($res['error_code'] == 0) {
                    // 紀錄訂單資料
                    $orders_data = $res['filed_data']; 
                    $orders_id = $res['value'];

                    // 使用coupon
                    if ($_SESSION['cart_array']['premium'] >0){
                        $use_coupon_data = array(
                            'coupon_id' => $_SESSION['cart_array']['coupon_id'],
                            'member_id' => $member_data['id'],
                            'orders_id' => $orders_id,
                            'full_code' =>$_SESSION['cart_array']['common_coupon_code'],
                            'discount_price' => $_SESSION['cart_array']['premium'],
                            'coupon_type' => 2,
                            'discount_type' => $_SESSION['other_array']['discount_type'],
                            'use_status' => 1,
                            'use_date' => $this->now_date,
                            'status' => 1,
                            'modifier' => $member_data['account'],
                            'create_time' => $this->now_time
                        );

                        $data = array(
                            'filed_data' => $use_coupon_data,
                            'cond' => array()
                        );
                
                        // 載入common model
                        $this->common = $this->CI->common;
                        $res = $this->common->command('insert', 'member_coupon', $data);
                    }

                    ####################################### 2. 處理訂單明細資料新增 #######################################
                    // 整理訂單明細資料
                    foreach ($_SESSION['buy_array'] as $key => $value) {
                        // 紀錄要新增的產品明細資料
                        $orders_detail_data[] = array(
                            'orders_id' => $orders_id,
                            'product_category_id' => $value['category_id'],
                            'product_id' => $key,
                            'product_spec_id' => $value['product_spec_id'],
                            'product_name' => $value['product_name'],
                            'temperature_level' => 1,
                            'product_spec_main_name_1' => '',
                            'product_spec_main_name_2' => '',
                            'product_spec_detail_name_1' => '',
                            'product_spec_detail_name_2' => '',
                            'ori_price' => $value['price'],
                            'sales_price' => $value['price'],
                            'real_price' => $value['price'],
                            'amount' => $value['amount'],
                            'total_price' => $value['price'] * $value['amount'],
                            'product_type' => 1,
                            'status' => 1,
                            'modifier' => $member_data['account'],
                            'create_time' => $this->now_time
                        );
                    }



                    // 'orders_id' => $orders_id,
                    // 'product_category_id' => $value['category_id'],
                    // 'product_id' => $key,
                    // 'product_spec_id' => $value['product_spec_id'],
                    // 'product_name' => $value['product_name'],
                    // 'temperature_level' => 1,
                    // 'product_spec_main_name_1' => '',
                    // 'product_spec_main_name_2' => '',
                    // 'product_spec_detail_name_1' => '',
                    // 'product_spec_detail_name_2' => '',
                    // 'ori_price' => $value['price'],
                    // 'sales_price' => $value['price'],
                    // 'real_price' => $value['price'],
                    // 'amount' => $value['amount'],
                    // 'total_price' => $value['price'] * $value['amount'],
                    // 'product_type' => 1,
                    // 'status' => 1,
                    // 'modifier' => $member_data['account'],
                    // 'create_time' => $this->now_time

                    // 'modify_time' => $this->now_time

                    
                    
                    
                    
                    
                    
                    
                    
                    
                    
                    
                    
                    
                    
                    
                    
                    
                    
                    
                    






                    // 新增訂單明細資料
                    $res = $this->orders_model->insert_orders_detail_data($orders_detail_data);

                    ####################################### 3. 處理訂單會員資料新增 #######################################

                    // 整理訂單會員資訊
                    $orders_member_info = array(
                        'orders_id' => $orders_id,
                        'member_id' => $member_data['id'],
                        'member_name' => $member_data['member_name'],
                        'member_mobile' => $member_data['mobile'],
                        'member_email' => $member_data['email'],
                        'member_zip_code' => $member_data['zip_code'],
                        'member_city_name' => $member_data['city_name'],
                        'member_area_name' => $member_data['area_name'],
                        'member_address' => $member_data['address'],
                        'recipient_name' => $orders_fileds['recipient_name'],
                        'recipient_mobile' => $orders_fileds['recipient_mobile'],
                        'recipient_email' => $orders_fileds['recipient_email'],
                        'recipient_zip_code' => $orders_fileds['recipient_zip_code'],
                        'recipient_city_name' => $orders_fileds['recipient_city_name'],
                        'recipient_area_name' => $orders_fileds['recipient_area_name'],
                        'recipient_address' => $orders_fileds['recipient_address'],
                        'modifier' => $member_data['account'],
                        'create_time' => $this->now_time
                    );

                    // 新增訂單明細資料
                    $res = $this->orders_model->insert_orders_member_info_data($orders_member_info);

                    ####################################### 4. 處理訂單紀錄 #######################################

                    // 訂單異動庫存
                    $res = $this->product_stock->orders_change_stock($orders_id, 'orders_sales');

                    // 訂單資料皆正常，才新增訂單紀錄
                    if($orders_data AND $orders_detail_data AND $orders_member_info) {
                        // 整理更新的訂單紀錄資料
                        $new_order_data = array(
                            'orders_data' => $orders_data,
                            'orders_detail_data' => $orders_detail_data,
                            'orders_member_info' => $orders_member_info,
                        );

                        // 寫訂單紀錄
                        muki_orders_logs($orders_id,'',$new_order_data,'前台訂購','add');
                    }

                    // 執行資料庫交易
                    $this->db->trans_complete();

                    if($this->db->trans_status()) {
                        $this->data = array(
                            'result' => 1,
                            'result_data' => $new_order_data,
                            'message' => '訂單建立成功'
                        );
                    } else {
                        $this->data = array(
                            'result' => -999,
                            'message' => '資料庫異動失敗'
                        );
                    }
    
                }else{
                    // 執行資料庫交易
                    $this->db->trans_complete();

                    $this->data = array(
                        'result' => -3,
                        'message' => '訂單編號重複'
                    );
                }

            }else{
                $this->data = array(
                    'result' => -2,
                    'message' => '查無此會員'
                );
            }

        } else {
            $this->data = array(
                'result' => -1,
                'message' => '購物車沒有資料'
            );
        }

        return $this->data;
    }



/**
 * 寫入訂單欄位
 *
 * @param   array       $send_data          傳入資料(傳甚麼資料就記錄甚麼資料)
 */

    public function write_orders_fileds($send_data)
    {
        $_SESSION[$this->session_name] = array_merge($_SESSION[$this->session_name], $send_data);

        // 不存在coupon_id時預設為0
        if(!isset($_SESSION[$this->session_name]['coupon_id']) OR !isset($send_data['is_use_coin'])) {
            $_SESSION[$this->session_name]['coupon_id'] = 0;
        }

        // 不存在is_use_coin時預設為0
        if(!isset($_SESSION[$this->session_name]['is_use_coin']) OR !isset($send_data['is_use_coin'])) {
            $_SESSION[$this->session_name]['is_use_coin'] = 0;
        }
    }

/**
 * 取得訂單欄位
 *
 * @return  mixed       有資料就回傳，反之回傳FALSE
 */

    public function get_orders_fileds()
    {
        if(isset($_SESSION[$this->session_name])) {
            return $_SESSION[$this->session_name];
        } else {
            return FALSE;
        }
    }

/**
 * 清空訂單欄位
 *
 * @return  array
 */

    public function destroy_orders_fileds($is_destroy_shopping_cart=TRUE)
    {
        // 讀取購物車函式庫
        $this->CI->load->library('shopping/shopping_cart');
        $this->shopping_cart = $this->CI->shopping_cart;

        // 未開啟測試模式時才做清空
        if(!$this->debug_mode) {
            // 是否要清空購物車資料，是才要清
            if($is_destroy_shopping_cart) {
                $res = $this->shopping_cart->destroy_items();

                if($res['result']) {
                    // 清空
                    unset($_SESSION[$this->session_name]);

                    $this->data = array(
                        'result' => 1,
                        'message' => '訂單項目清空成功',
                    );
                } else {
                    $this->data['result'] = 0;
                    $this->data['message'] = '訂單項目清空失敗';
                }
            } else {
                $this->data = array(
                    'result' => 1,
                    'message' => '訂單項目清空成功',
                );
            }
        }

        return $this->data;
    }

/**
 * 編輯訂單 - 後台用
 *
 * @param   array       $update_data                   更新資料
 * @return  array
 */

    public function modify_orders_by_cms($update_data)
    {
        // 讀取產品庫存函式庫
        $this->CI->load->library('shopping/product_stock');
        $this->product_stock = $this->CI->product_stock;

        // 取得舊訂單資料
        $res = $this->orders_model->get_orders_all_data($update_data['id']);
        $old_orders_data = $res['result_data'];

        // 取得舊訂單明細資料
        $res = $this->orders_model->get_orders_detail_all_data($update_data['id']);
        $old_orders_detail_data = $res['result_data'];

        // 取得舊訂單會員資訊資料
        $res = $this->orders_model->get_orders_member_info_all_data($update_data['id']);
        $old_orders_member_info_data = $res['result_data'];

        // 記錄舊資料
        $old_orders_group_data = array(
            'orders_data' => $old_orders_data,
            'orders_detail_data' => $old_orders_detail_data,
            'orders_member_info' => $old_orders_member_info_data
        );

        // 整理訂單資料
        $orders_data = array(
            'payment_time' => $update_data['payment_time'],
            'customer_memo' => $update_data['customer_memo'],
            'payment_status' => $update_data['payment_status'],
            'orders_status' => $update_data['orders_status'],
            'modifier' => $_SESSION['admin_info']['account'],
            'modify_time' => $this->now_time
        );
        $orders_cond = array('id' => $update_data['id']);

        // 開啟資料庫交易
        $this->db->trans_start($this->debug_mode);

        // 取消訂單時的處理
        if($old_orders_data['orders_status'] != $update_data['orders_status'] AND ($update_data['orders_status'] == 5 || $update_data['orders_status'] == 9)) {
            // 處理退回使用coupon
            if($old_orders_data['discount_coupon'] > 0) {
                $res = $this->coupon->return_coupon($update_data['id'], $old_orders_data['coupon_id']);

                // 同時將coupon欄位初始化
                $orders_data['coupon_id'] = 0;
                $orders_data['coupon_code'] = '';
            }

            // 訂單異動庫存
            $res = $this->product_stock->orders_change_stock($update_data['id'], 'orders_replenish');
        }

        // 修改訂單資料
        $res = $this->orders_model->update_orders_data($orders_data, $orders_cond);

        // 整理訂單會員資訊
        $orders_member_info = array(
            'member_name' => $update_data['member_name'],
            'member_mobile' => $update_data['member_mobile'],
            'member_email' => $update_data['member_email'],
            'member_zip_code' => $update_data['member_zip_code'],
            'member_city_name' => $update_data['member_city_name'],
            'member_area_name' => $update_data['member_area_name'],
            'member_address' => $update_data['member_address'],
            'recipient_name' => $update_data['recipient_name'],
            'recipient_mobile' => $update_data['recipient_mobile'],
            'recipient_email' => $update_data['recipient_email'],
            'recipient_zip_code' => $update_data['recipient_zip_code'],
            'recipient_city_name' => $update_data['recipient_city_name'],
            'recipient_area_name' => $update_data['recipient_area_name'],
            'recipient_address' => $update_data['recipient_address'],
            'modifier' => $_SESSION['admin_info']['account'],
            'modify_time' => $this->now_time
        );
        $orders_member_info_cond = array('orders_id' => $update_data['id']);

        // 更新訂單會員資訊資料
        $res = $this->orders_model->update_orders_member_info_data($orders_member_info, $orders_member_info_cond);

        // 訂單資料皆正常，才新增訂單紀錄
        if($orders_data AND $old_orders_detail_data AND $orders_member_info) {
            // 整理更新的訂單紀錄資料
            $new_order_data = array(
                'orders_data' => array_merge($old_orders_data, $orders_data),
                'orders_detail_data' => $old_orders_detail_data,
                'orders_member_info' => $orders_member_info,
            );

            // 寫訂單紀錄
            muki_orders_logs($update_data['id'],$old_orders_group_data,$new_order_data,$_SESSION['admin_info']['account'],'edit');
        }

        // 執行資料庫交易
        $this->db->trans_complete();

        if($this->db->trans_status()) {
            $this->data = array(
                'result' => 1,
                'result_data' => $new_order_data,
                'message' => '訂單修改成功'
            );
        } else {
            $this->data = array(
                'result' => 0,
                'message' => '訂單修改失敗'
            );
        }

        return $this->data;
    }

/**
 * 計算各項金額
 *
 * @return  array       $various_price          各項金額
 *                          ori_total               原始總價
 *                          discount_coupon         折扣coupon
 *                          discount_coin           折扣紅利
 *                          freight                 運費
 *                          orders_total            訂單總價
 *                          get_coin                取得紅利
 */

    public function calculation_various_price()
    {
        // 載入會員model
        $this->CI->load->model('website_member_model');
        $this->website_member_model = $this->CI->website_member_model;

        // 讀取購物車函式庫
        $this->CI->load->library('shopping/shopping_cart');
        $this->shopping_cart = $this->CI->shopping_cart;

        // 讀取購物車函式庫
        $this->CI->load->library('shopping/coin');
        $this->coin = $this->CI->coin;

        /**
         * 定義預設變數
         *
         * various_price : 各項金額資料
         * get_coin : 取得紅利
         * discount_total : 折扣總金額
         * orders_total : 訂單總價
        **/
        $various_price = array();
        $get_coin = 0;
        $discount_total = 0;
        $orders_total = 0;

        // 取得會員資料
        $search_data = array(
            'id' => $this->member_id
        );
        $res = $this->website_member_model->get_member_data($search_data);
        $member_data = $res['result_data'];

        // 取得訂單各項金額資料
        $search_data = array();
        $res = $this->orders_model->get_orders_various_price($search_data);

        // 取得訂單欄位資料
        $orders_fileds = $this->get_orders_fileds();

        // 有取得資料對各項金額做處理
        if($res['num_rows'] > 0) {
            foreach ($res['result_data'] as $key => $value) {
                // 根據不同的變數名稱，計算各項金額
                switch ($value['variable_name']) {
                    // 原始總價
                    case 'ori_total':
                        // 取得購物車資料
                        $shopping_cart_items_res = $this->shopping_cart->get_items('check_checkout', $orders_fileds['check_checkout_data']);

                        // 紀錄原始總價
                        $various_price[$value['variable_name']] = $shopping_cart_items_res['total_price'];
                        break;

                    // 折扣coupon
                    case 'discount_coupon':
                        // 計算折扣coupon價錢
                        $discount_price = $this->_calculation_discount_coupon($member_data['id'], $orders_fileds['coupon_id'], $orders_total);

                        // 紀錄折扣coupon之前價錢
                        $various_price["{$value['variable_name']}_before"] = $orders_total;

                        // 紀錄折扣coupon價錢
                        $various_price[$value['variable_name']] = $discount_price;

                        // 紀錄折扣總金額
                        $discount_total+= $discount_price;
                        break;

                    // 折扣紅利
                    case 'discount_coin':
                        // 計算折扣紅利價錢
                        $discount_price = $this->_calculation_discount_coin($member_data['id'], $orders_fileds['is_use_coin'], $orders_fileds['use_coin'], $orders_total);

                        // 紀錄折扣紅利之前價錢
                        $various_price["{$value['variable_name']}_before"] = $orders_total;

                        // 紀錄折扣紅利價錢
                        $various_price[$value['variable_name']] = $discount_price;

                        // 紀錄折扣總金額
                        $discount_total+= $discount_price;
                        break;

                    // 運費
                    case 'freight':
                        // 取得購物車資料
                        $shopping_cart_items_res = $this->shopping_cart->get_items('check_checkout', $orders_fileds['check_checkout_data']);

                        // 計算運費
                        $various_freight = $this->_calculation_freight($orders_fileds['freight_location'], $shopping_cart_items_res['result_data'], $discount_total);

                        // 紀錄運費之前價錢
                        $various_price["freight_total_before"] = $orders_total;

                        // 紀錄運費
                        foreach ($various_freight as $freight_name => $freight) {
                           $various_price[$freight_name] = $freight;
                        }

                        break;
                }

                // 根據運算子做訂單金額計算
                switch ($value['operator']) {
                    case '+':
                        if($value['variable_name'] == 'freight') {
                            $orders_total+= $various_price['freight_total'];
                        } else {
                            $orders_total+= $various_price[$value['variable_name']];
                        }

                        break;

                    case '-':
                        $orders_total-= $various_price[$value['variable_name']];
                        break;
                }
            }

            // 取得紅利計算結果，並記錄取得紅利
            $get_coin = 0;
            if($this->member_id > 0) {
                $res = $this->coin->coin_info_calculation($this->member_id, $orders_total);
                $get_coin = $res['get_coin'];
            }

            // 紀錄訂單總價
            $various_price['orders_total'] = $orders_total;

            // 紀錄取得紅利
            $various_price['get_coin'] = $get_coin;
        }

        return $various_price;
    }

// 以下定義私有方法-----------------------------------------------------------------------------------------------------------

/**
 * 編輯訂單 - LINEPay付款用
 *
 * @param   array       $update_data                   更新資料
 * @return  array
 */

public function modify_orders_payment($update_data)
{
    // 讀取產品庫存函式庫
    $this->CI->load->library('shopping/product_stock');
    $this->product_stock = $this->CI->product_stock;

    // 取得舊訂單資料
    $res = $this->orders_model->get_orders_all_data($update_data['id']);
    $old_orders_data = $res['result_data'];

    // 取得舊訂單明細資料
    $res = $this->orders_model->get_orders_detail_all_data($update_data['id']);
    $old_orders_detail_data = $res['result_data'];


    // 取得舊訂單會員資訊資料
    $res = $this->orders_model->get_orders_member_info_all_data($update_data['id']);
    $old_orders_member_info_data = $res['result_data'];

    // 記錄舊資料
    $old_orders_group_data = array(
        'orders_data' => $old_orders_data,
        'orders_detail_data' => $old_orders_detail_data,
        'orders_member_info' => $old_orders_member_info_data
    );

    // 整理訂單資料
    $orders_data = array(
        'payment_time' => $this->now_time,
        'orders_memo' => "客戶已完成LINEPAY付款!!",
        'payment_status' => 1,
        // 'orders_status' => $update_data['orders_status'],
        'modifier' => $_SESSION['admin_info']['account'],
        'modify_time' => $this->now_time
    );
    $orders_cond = array('id' => $update_data['id']);

    // 開啟資料庫交易
    $this->db->trans_start($this->debug_mode);

    // 修改訂單資料
    $res = $this->orders_model->update_orders_data($orders_data, $orders_cond);

    // 訂單資料皆正常，才新增訂單紀錄
    if($orders_data) { //AND $old_orders_detail_data
        // 整理更新的訂單紀錄資料
        $new_order_data = array(
            'orders_data' => array_merge($old_orders_data, $orders_data),
            'orders_detail_data' => $old_orders_detail_data,
            'orders_member_info' => $old_orders_member_info_data,
        );

        // 寫訂單紀錄
        muki_orders_logs($update_data['id'],$old_orders_group_data,$new_order_data,$_SESSION['admin_info']['account'],'edit');
    }

    // 執行資料庫交易
    $this->db->trans_complete();

    if($this->db->trans_status()) {
        $this->data = array(
            'result' => 1,
            'result_data' => $new_order_data,
            'message' => '訂單修改成功'
        );
    } else {
        $this->data = array(
            'result' => 0,
            'message' => '訂單修改失敗'
        );
    }

    return $this->data;
}






/**
 * 使用coupon
 *
 * @param   array       $use_coupon_data            使用coupon資料
 *                          coupon_id                   coupon ID(數字表示自、手動coupon，common為通用coupon)
 *                          common_coupon_code          通用coupon代碼，使用通用coupon才會有值
 * @param   int         $member_id                  會員ID
 * @param   int         $orders_id                  訂單ID
 * @param   int         $discount_after_price       折扣後金額
 * @return  int
 */

    private function _use_coupon($use_coupon_data, $member_id, $orders_id, $discount_after_price)
    {
        // 載入coupon程式庫
        $this->CI->load->library('shopping/coupon');
        $this->coupon = $this->CI->coupon;

        // 預設回傳資料
        $return_data = array(
            'result' => 0,
            'coupon_data' => array(
                'coupon_id' => 0,
                'coupon_code' => ''
            ),
            'message' => ''
        );

        // 處理coupon使用
        if($use_coupon_data['coupon_id'] > 0 OR $use_coupon_data['coupon_id'] === 'common') {
            // coupon ID大於0，處理一般coupon使用，反之處理通用coupon使用
            if($use_coupon_data['coupon_id'] > 0) {
                $res = $this->coupon->use_coupon($member_id, $use_coupon_data['coupon_id'], $orders_id, $discount_after_price);
            } else if($use_coupon_data['coupon_id'] == 'common' AND $use_coupon_data['common_coupon_code'] != '') {
                $res = $this->coupon->use_coupon($member_id, $use_coupon_data['coupon_id'], $orders_id, $discount_after_price, $use_coupon_data['common_coupon_code'], 'common_coupon');
            }

            // 紀錄使用coupon結果
            $use_coupon_res = $res;

            // 更新訂單資料
            $update_filed_data = array(
                'coupon_id' => $use_coupon_res['member_coupon_id'],
                'coupon_code' => $use_coupon_res['member_coupon_code']
            );
            $update_cond_data = array('id' => $orders_id);
            $res = $this->orders_model->update_orders_data($update_filed_data, $update_cond_data);

            if($res['result']) {
                $return_data = array(
                    'result' => 1,
                    'coupon_data' => array(
                        'coupon_id' => $use_coupon_res['member_coupon_id'],
                        'coupon_code' => $use_coupon_res['member_coupon_code']
                    ),
                    'message' => '成功使用coupon'
                );
            } else {
                $return_data['result'] = -999;
                $return_data['message'] = '使用coupon寫入失敗';
            }
        } else {
            $return_data['result'] = 0;
            $return_data['message'] = '沒有使用coupon，不做處理';
        }

        return $return_data;
    }

/**
 * 使用紅利
 *
 * @param   array       $use_coin_data              使用紅利資料
 *                          is_use_coin                 是否使用紅利
 *                          use_coin                    使用紅利
 * @param   int         $member_id                  會員ID
 * @param   int         $orders_id                  訂單ID
 * @param   string      $orders_number              訂單編號
 * @param   int         $discount_after_price       折扣後金額
 * @return  int
 */
    public function _use_coin($use_coin_data, $member_id, $orders_id, $orders_number, $discount_after_price)
    {
        // 載入coin程式庫
        $this->CI->load->library('shopping/coin');
        $this->coin = $this->CI->coin;

        // 預設回傳資料
        $return_data = array(
            'result' => 0,
            'message' => ''
        );

        // 處理紅利使用折扣金額計算
        if($use_coin_data['is_use_coin'] == 1) {
            // 紅利資訊計算
            $coin_result = $this->coin->coin_info_calculation($member_id, $discount_after_price, $use_coin_data['use_coin']);

            // 折扣紅利
            $discount_coin = $coin_result['use_coin_discount_price'];

            // 處理紅利使用
            if($discount_coin > 0) {
                // 寫入會員紅利
                $res = $this->coin->write_member_coin($member_id, $orders_id, $orders_number, $discount_after_price, $coin_result['use_coin']);
            } else {
                // 寫入會員紅利
                $res = $this->coin->write_member_coin($member_id, $orders_id, $orders_number, $discount_after_price);
            }

            if($res['result']) {
                $return_data = array(
                    'result' => $res['result'],
                    'message' => '紅利紀錄寫入成功'
                );
            } else {
                $return_data['result'] = $res['result'];
                $return_data['message'] = $res['message'];
            }
        }

        return $return_data;
    }


/**
 * 計算折扣coupon價錢
 *
 * @param   int     $member_id                  會員ID
 * @param   mixed   $coupon_id                  coupon ID(數字表示自、手動coupon，common為通用coupon)
 * @param   int     $discount_after_price       折扣後金額
 * @return  int
 */

    private function _calculation_discount_coupon($member_id, $coupon_id, $discount_after_price)
    {
        // 載入coupon程式庫
        $this->CI->load->library('shopping/coupon');
        $this->CI->load->model('shopping/coupon_model');
        $this->coupon = $this->CI->coupon;
        $this->coupon_model = $this->CI->coupon_model;

        /**
         * 定義預設變數
         *
         * discount_coupon : coupon折扣金額
        **/
        $discount_coupon = 0;

        if($coupon_id > 0) {
            // 取得要使用的coupon資料
            $search_data = array(
                'member_id' => $member_id,
                'member_coupon_id' => $coupon_id,
                'achieve_price' => $discount_after_price,
                'use_status' => 0
            );
            $coupon_res = $this->coupon_model->get_member_coupon_data($search_data, 'SINGLE');

            if($coupon_res['num_rows'] == 1) {
                // 紀錄coupon資料
                $coupon_data = $coupon_res['result_data'];

                if($coupon_data['discount_type'] == 1) {
                    $discount_coupon = $discount_after_price - (ceil($discount_after_price * ($coupon_data['discount_price'] / 100)));
                } else {
                    $discount_coupon = $coupon_data['discount_price'];
                }
            }
        }

        // 處理共用coupon折扣金額計算
        if(isset($create_data['coupon_common_id']) AND $create_data['coupon_common_id'] > 0 AND $create_data['common_coupon_code'] != '') {
            // 取得要使用的coupon資料
            $coupon_res = $this->coupon->common_coupon($member_data['id'], $create_data['common_coupon_code'], $discount_after_price);

            if($coupon_res['result']) {
                // 紀錄coupon資料
                $coupon_data = $coupon_res['result_data'];

                if($coupon_data['discount_type'] == 1) {
                    $discount_coupon = $discount_after_price - (ceil($discount_after_price * ($coupon_data['discount_price'] / 100)));
                } else {
                    $discount_coupon = $coupon_data['discount_price'];
                }
            }
        }

        return $discount_coupon;
    }

/**
 * 計算折扣紅利價錢
 *
 * @param   int     $member_id                  會員ID
 * @param   int     $is_use_coin                是否使用紅利
 * @param   int     $use_coin                   使用紅利
 * @param   int     $discount_after_price       折扣後金額
 * @return  int
 */

    private function _calculation_discount_coin($member_id, $is_use_coin, $use_coin, $discount_after_price)
    {
        // 載入紅利程式庫
        $this->CI->load->library('shopping/coin');
        $this->CI->load->model('shopping/coin_model');
        $this->coin = $this->CI->coin;
        $this->coin_model = $this->CI->coin_model;

        /**
         * 定義預設變數
         *
         * discount_coin : 紅利折扣金額
        **/
        $discount_coin = 0;

        // 處理紅利使用折扣金額計算
        if($is_use_coin == 1 AND $use_coin > 0) {
            // 紅利資訊計算
            $coin_result = $this->coin->coin_info_calculation($member_id, $discount_after_price, $use_coin);

            $discount_coin = $coin_result['use_coin_discount_price'];
        }

        return $discount_coin;
    }

/**
 * 計算運費
 *
 * @param   int         $freight_location_id       運費區域ID
 * @param   array       $shopping_cart_items       購物車項目
 * @param   int         $discount_total            折扣總金額
 * @return  int
 */

    private function _calculation_freight($freight_location_id, $shopping_cart_items, $discount_total)
    {
        // 載入運費 model
        $this->CI->load->model('shopping/freight_model');
        $this->freight_model = $this->CI->freight_model;

        /**
         * 定義預設變數
         *
         * temperature_level_prices : 各溫層預設金額
         * temperature_freight_name : 溫層運費對應名稱資料
         * freight_data : 運費資料
         * calculation_discount_status : 計算折扣狀態
        **/
        $temperature_level_prices = array();
        $temperature_freight_name = array(
            1 => 'normal_temperature_freight',
            2 => 'refrigerated_freight',
            3 => 'frozen_freight'
        );
        $freight_data = array(
            'normal_temperature_freight' => 0,
            'refrigerated_freight' => 0,
            'frozen_freight' => 0,
            'freight_total' => 0,
        );
        $calculation_discount_status = 0;

        // 取得訂單運費折扣優先資料
        $search_data = array();
        $res = $this->orders_model->get_orders_freight_discount_priority($search_data);

        foreach ($res['result_data'] as $key => $value) {
            $temperature_level_prices[$value['temperature_level']] = 0;
        }

        // 計算購物車中各溫層金額
        foreach ($shopping_cart_items as $key => $value) {
            $temperature_level_prices[$value['temperature_level']]+= $value['sub_total'];
        }

        foreach ($temperature_level_prices as $temperature_level => $price) {
            if($price > 0) {
                // 計算折扣狀態為0代表未計算則處理
                if($calculation_discount_status == 0) {
                    // 該溫層金額扣掉折扣金額，如折扣金額大於溫層金額就將溫層金額設定為0
                    $price = ($price >= $discount_total) ? $price-$discount_total : 0;

                    // 計算折扣狀態改為1，只計算一次
                    $calculation_discount_status++;
                }

                // 取得運費級距
                $search_data = array(
                    'freight_location_id' => $freight_location_id,
                    'temperature_level' => $temperature_level,
                    'achieve_price' => $price
                );
                $res = $this->freight_model->get_freight_class_interval($search_data, 'SINGLE');

                // 紀錄運費級距結果
                $freight_class_interval = $res['result_data'];

                // 紀錄該溫層運費
                $freight_data[$temperature_freight_name[$temperature_level]] = $freight_class_interval['freight'];

                // 加總運費
                $freight_data['freight_total']+= $freight_class_interval['freight'];
            }
        }

        return $freight_data;
    }
}

?>