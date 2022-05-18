<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * 購物車函式庫
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

class Shopping_cart
{
    protected $CI;

/**
 * 預設變數
 *
 * save_driver : 儲存裝置(session、cookie)
 * driver_name : 裝置名稱
 * debug_mode : debug模式
 *
**/
    public $save_driver = 'session';
    public $driver_name = 'shopping_cart';
    public $debug_mode = FALSE;

	public function __construct(array $config = array())
	{
		// 分配 CodeIgniter 的資源
	    $this->CI =& get_instance();

		// 取得片語集資料
		$phrase_list = $this->CI->config->item('phrase');

		/**
         * 基本資料定義
         *
         * cart_code : 購物車代碼
         * now_date : 現在日期
         * now_time : 現在日期時間
         * data : 回傳資料(result: 結果、message:訊息)
         *
        **/
        $this->cart_code = md5(uniqid(mt_rand(), TRUE));
		$this->now_date = date('Y-m-d');
        $this->modifier = 'system';
		$this->data = array('result' => 1, 'message' => '');

        // 載入輸入類方法
        $this->input = $this->CI->input;

        // 載入Cookie 輔助函式
        $this->CI->load->helper('cookie');

        // 載入database
        $this->db = $this->CI->db;

        // 載入產品model
        $this->CI->load->model('website_product_model');
        $this->website_product_model = $this->CI->website_product_model;

        // 載入購物車model
        $this->CI->load->model('shopping/shopping_cart_model');
        $this->shopping_cart_model = $this->CI->shopping_cart_model;

        // 預設控制項
        $default_config = array(
            'save_driver' => $this->save_driver,
            'driver_name' => $this->driver_name,
            'debug_mode' => $this->debug_mode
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
        // 取得當前購物車代碼
        $current_cart_code = get_cookie('cart_code', TRUE);

        // 當前購物車代碼不為空值即紀錄，反之設定購物車代碼
        if($current_cart_code != '') {
            $this->cart_code = $current_cart_code;
        } else {
            // 有效時間為30天
            set_cookie('cart_code', $this->cart_code, 2592000, '', '/', '', NULL, TRUE);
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
 * 異動購物車產品
 *
 * @param   array     $send_data            傳入資料
 *                      product_category_id      產品分類ID
 *                      product_id               產品ID
 *                      product_spec_id          產品規格ID
 *                      amount                   數量
 *                      type                     類型: rewrite: 複寫、addition: 增加
 * @return  array
 */

    public function change_items($send_data=array())
    {
        // 判斷傳入資料是否有值
        if (!is_array($send_data) OR count($send_data) === 0) {
            $this->data['result'] = -1;
            $this->data['message'] = '傳入資料必須為陣列，且陣列需有值';

            return $this->data;
        }

        // 判斷需必填的欄位
        if (!isset($send_data['product_category_id'], $send_data['product_id'], $send_data['product_spec_id'], $send_data['amount'], $send_data['type'])) {
            $this->data['result'] = -2;
            $this->data['message'] = '傳入資料必須包含「product_category_id」、「product_id」、「product_spec_id」、「amount」、「type」';

            return $this->data;
        }

        // 判斷需傳入大於0的欄位
        if ($send_data['product_category_id'] <= 0 OR $send_data['product_id'] <= 0 OR $send_data['product_spec_id'] <= 0 OR $send_data['amount'] <= 0){
            $this->data['result'] = -3;
            $this->data['message'] ='輸入數量必須大於0'; //'傳入資料「product_category_id」、「product_id」、「product_spec_id」、「amount」必須大於0';

            return $this->data;
        }

        /**
         * 預設變數
         *
         * product_category_id : 產品分類ID
         * product_id : 產品ID
         * product_spec_id : 產品規格ID
         * amount : 數量
         * type : 類型: rewrite: 複寫、addition: 增加
         *
        **/
        $product_category_id = 0;
        $product_id = 0;
        $product_spec_id = 0;
        $amount = 0;
        $type = 'rewrite';

        // 將輸入的變數帶進各個預設變數中
        foreach ($send_data as $key => $value) {
            ${$key} = $value;
        }

        // 取出欲加入購物車的產品資料
        $search_data = array(
            'product_category_id' => $product_category_id,
            'product_id' => $product_id,
            'product_spec_id' => $product_spec_id
        );
        $res = $this->website_product_model->get_product_data($search_data, 'SINGLE');

        // 有取得產品資料後的處理
        if($res['num_rows'] == 1) {
            // 紀錄產品資料
            $product_data = $res['result_data'];

            // 取得購物車資料至指定裝置
            $res = $this->_get_items_to_driver('all', array(), TRUE);
            $items_data = $res['result_data'];

            // 類型為新增且已新增過產品，就將數量累積上去
            if($type == 'addition' AND isset($items_data[$product_id][$product_spec_id])) {
                $amount = $items_data[$product_id][$product_spec_id]['amount'] + $amount;
            }

            // if($product_data['product_spec_data'][$product_spec_id]['stock'] >= $amount) {
                // 寫入購物車資料
                $filed_data = array(
                    'cart_code' => $this->cart_code,
                    'product_category_id' => $product_category_id,
                    'product_id' => $product_id,
                    'product_spec_id' => $product_spec_id,
                    'amount' => $amount,
                    'ip_address' => $this->input->ip_address()
                );

                // 開啟資料庫交易
                $this->db->trans_start($this->debug_mode);

                $res = $this->shopping_cart_model->write_shopping_cart($filed_data);

                // 執行資料庫交易
                $this->db->trans_complete();

                if($res['result']) {
                    // 儲存購物車資料至指定裝置
                    $this->_save_items_to_driver();

                    $this->data = array(
                        'result' => 1,
                        'message' => '洽詢車項目異動成功',
                    );
                } else {
                    $this->data['result'] = -999;
                    $this->data['message'] = '資料庫異動失敗';
                }
            // } else {
            //     $this->data['result'] = -4;
            //     $this->data['message'] = '庫存不足';
            // }
        } else {
            $this->data['result'] = 0;
            $this->data['message'] = '查無此產品資料';
        }

        return $this->data;
    }

/**
 * 刪除購物車產品
 *
 * @param   array     $send_data            傳入資料
 *                      product_id               產品ID
 *                      product_spec_id          產品規格ID
 * @return  array
 */

    public function delete_items($send_data)
    {
        // 判斷傳入資料是否有值
        if (!is_array($send_data) OR count($send_data) === 0) {
            $this->data['result'] = -1;
            $this->data['message'] = '傳入資料必須為陣列，且陣列需有值';

            return $this->data;
        }

        // 判斷需必填的欄位
        if (!isset($send_data['product_id'], $send_data['product_spec_id'])) {
            $this->data['result'] = -2;
            $this->data['message'] = '傳入資料必須包含「product_id」、「product_spec_id」、「product_spec_id」、「amount」';

            return $this->data;
        }

        // 判斷需傳入大於0的欄位
        if ($send_data['product_id'] <= 0 OR $send_data['product_spec_id'] <= 0){
            $this->data['result'] = -3;
            $this->data['message'] = '傳入資料「product_id」、「product_spec_id」必須大於0';

            return $this->data;
        }

        /**
         * 預設變數
         *
         * product_id : 產品ID
         * product_spec_id : 產品規格ID
         *
        **/
        $product_id = 0;
        $product_spec_id = 0;

        // 將輸入的變數帶進各個預設變數中
        foreach ($send_data as $key => $value) {
            ${$key} = $value;
        }

        // 取得購物車資料至指定裝置
        $res = $this->_get_items_to_driver('all', array(), TRUE);
        $items_data = $res['result_data'];

        // 存在要刪除的產品資料才處理
        if(isset($items_data[$product_id][$product_spec_id])) {
            // 開啟資料庫交易
            $this->db->trans_start($this->debug_mode);

            // 刪除購物車資料
            $cond = array(
                'cart_code' => $this->cart_code,
                'product_id' => $product_id,
                'product_spec_id' => $product_spec_id,
            );

            $res = $this->shopping_cart_model->delete_shopping_cart($cond);

            // 執行資料庫交易
            $this->db->trans_complete();

            if($res['result']) {
                // 儲存購物車資料至指定裝置
                $this->_save_items_to_driver();

                $this->data = array(
                    'result' => 1,
                    'message' => '購物車項目刪除成功',
                );
            } else {
                $this->data['result'] = -999;
                $this->data['message'] = '資料庫刪除失敗';
            }
        } else {
            $this->data['result'] = 0;
            $this->data['message'] = '此產品未加入購物車';
        }

        return $this->data;
    }

/**
 * 取得購物車產品
 *
 * @param   string   $get_type                  取得類型: all: 全部、check_checkout: 選取結帳
 * @param   array    $check_checkout_data       選取結帳資料
 * @param   boolen   $arrange_status            整理狀態
 * @return  array
 */

    public function get_items($get_type='all', $check_checkout_data=array(), $arrange_status=FALSE)
    {
        // 取得購物車資料至指定裝置
        $res = $this->_get_items_to_driver($get_type, $check_checkout_data, $arrange_status);

        return $res;
    }

/**
 * 檢查購物車產品有效性
 *
 * @param   array    $check_checkout_data       選取結帳資料
 * @param   array    $send_data                 傳入資料
 * @return  array
 */

    public function check_item($check_checkout_data=array())
    {
        /**
         * 預設變數
         *
         * items_product_ids: 購物車項目產品ID集合
         * error_message : 錯誤訊息
        **/
        $items_product_ids = array();
        $error_message = '';

        // 取得購物車資料至指定裝置
        $res = $this->_get_items_to_driver('check_checkout', $check_checkout_data, TRUE);
        $items_data = $res['result_data'];
        $items_rows = count($items_data);

        // 購物車項目不為空才處理
        if($items_rows > 0) {
            // 紀錄購物車項目產品ID集合
            foreach ($items_data as $key => $value) {
                $items_product_ids[] = $key;
            }

            // 取出產品資料
            $search_data = array('product_id' => $items_product_ids);
            $res = $this->website_product_model->get_product_data($search_data);

            // 整理產品資料
            $product_data = array();
            if($res['num_rows'] > 0) {
                foreach ($res['result_data'] as $key => $value) {
                    $product_data[$value['id']] = $value;
                }
            }

            // 檢查各產品有效性及庫存數量是否足夠
            foreach ($items_data as $product_id => $product_value) {
                foreach ($product_value as $product_spec_id => $product_spec_value) {
                    // 定義產品名稱
                    $product_name = $product_spec_value['product_name'];

                    // 規格主表名稱1不為空值，顯示一層規格名稱
                    if($product_spec_value['spec_main_name_1'] != '') {
                        $product_name.= "{product_spec_value['spec_main_name_1']}: {$product_spec_value['spec_detail_name_1']}";
                    }

                    // 規格主表名稱2不為空值，顯示二層規格名稱
                    if($product_spec_value['spec_main_name_2'] != '') {
                        $product_name.= "、{product_spec_value['spec_main_name_2']}: {$product_spec_value['spec_detail_name_2']}";
                    }


                    /**
                     * 錯誤訊息判斷條件
                     *
                     * 1. 判斷是否存在該產品規格
                     * 2. 判斷該產品即時庫存是否小於當前選購數量
                    **/
                    if(!isset($product_data[$product_id]['product_spec_data'][$product_spec_id])) {
                        // 定義錯誤訊息
                        $error_message.= "<p>{$product_name}，此產品已關閉</p>";
                    } else if($product_data[$product_id]['product_spec_data'][$product_spec_id]['stock'] < $product_spec_value['amount']) {
                        // 定義產品庫存
                        $product_stock = $product_data[$product_id]['product_spec_data'][$product_spec_id]['stock_format'];

                        // 定義錯誤訊息
                        $error_message.= "<p>{$product_name}，產品最大庫存為{$product_stock}，您已選購{$product_spec_value['amount']}，請先修正數量</p>";
                    }
                }
            }

            // 錯誤訊息不為空值時定義回傳資料
            if($error_message != '') {
                $this->data = array(
                    'result' => -1,
                    'message' => $error_message
                );
            }
        } else {
            $this->data = array(
                'result' => 0,
                'message' => '沒有結帳產品'
            );
        }


        return $this->data;
    }

/**
 * 清空購物車產品
 *
 * @return  array
 */

    public function destroy_items()
    {
        // 開啟資料庫交易
        $this->db->trans_start($this->debug_mode);

        // 刪除購物車資料
        $cond = array(
            'cart_code' => $this->cart_code
        );

        $res = $this->shopping_cart_model->delete_shopping_cart($cond);

        // 執行資料庫交易
        $this->db->trans_complete();

        if($res['result']) {
            // 儲存購物車資料至指定裝置
            $this->_save_items_to_driver();

            $this->data = array(
                'result' => 1,
                'message' => '購物車清空成功',
            );
        } else {
            $this->data['result'] = 0;
            $this->data['message'] = '購物車清空失敗';
        }

        return $this->data;
    }

// 以下定義私有方法-----------------------------------------------------------------------------------------------------------

/**
 * 取得購物車產品 - 從資料庫
 *
 * @return  array
 */

    public function _get_items_for_database()
    {
        $search_data = array(
            'cart_code' => $this->cart_code
        );
        $res = $this->shopping_cart_model->get_shopping_cart($search_data);

        // 計算購物車總金額
        $total_price = 0;
        foreach ($res['result_data'] as $key => $value) {
            $total_price+= $value['sub_total'];
        }

        $res['total_price'] = $total_price;
        $res['total_price_format'] = number_format($total_price);

        return $res;
    }

/**
 * 取得購物車資料至指定裝置
 *
 * @param  string   $get_type               取得類型: all: 全部、check_checkout: 選取結帳
 * @param  array    $check_checkout_data    選取結帳資料
 * @param  boolen   $arrange_status         整理狀態
 * @return  array   $items_data             項目資料
 */

    private function _get_items_to_driver($get_type='all', $check_checkout_data=array(), $arrange_status=FALSE)
    {
        $items_data = array();

        // 根據儲存裝置來取得購物車資料
        switch ($this->save_driver) {
            case 'session':
                if(isset($_SESSION[$this->driver_name])) {
                    $items_data = $_SESSION[$this->driver_name];
                }

                break;

            case 'cookie':
                $items_data = json_decode(get_cookie($this->driver_name, TRUE), TRUE);
                break;
        }

        // 如果儲存裝置沒有資料的話，從資料庫中取得
        if(!$items_data) {
            $get_items_res = $this->_get_items_for_database();
            $items_data = $get_items_res;
        }


        // 取得類型為check_checkout(選取結帳)且有選取結帳資料才處理
        if($get_type == 'check_checkout') {
            // 定義購物車總金額
            $total_price = 0;

            // 整理購物車項目資料
            foreach ($items_data['result_data'] as $key => $value) {
                // 不是被選取結帳的產品就將其刪除
                if(!isset($check_checkout_data[$value['product_spec_id']]) OR (isset($check_checkout_data[$value['product_spec_id']]) AND $check_checkout_data[$value['product_spec_id']] == 0)) {
                    unset($items_data['result_data'][$key]);
                } else {
                    // 加總有選取結帳的產品金額
                    $total_price+= $value['sub_total'];
                }
            }

            // 計算購物車總金額
            $items_data['total_price'] = $total_price;
            $items_data['total_price_format'] = number_format($total_price);
        }

        // 根據整理狀態來整理資料
        if($arrange_status) {
            $arrange_items_data = array();
            foreach ($items_data['result_data'] as $key => $value) {
                // 將資料建立為product_id、product_spec_id兩個為key值，方便搜尋
                $arrange_items_data[$value['product_id']][$value['product_spec_id']] = $value;
            }

            $items_data['result_data'] = $arrange_items_data;
        }

        return $items_data;
    }

/**
 * 儲存購物車資料至指定裝置
 *
 */

    private function _save_items_to_driver()
    {
        // 從資料庫取得最新資料庫資料
        $get_items_res = $this->_get_items_for_database();

        // 根據儲存裝置來記錄購物車資料
        switch ($this->save_driver) {
            case 'session':
                $_SESSION[$this->driver_name] = $get_items_res;

                break;

            case 'cookie':
                $cookie_value = json_encode($get_items_res, JSON_UNESCAPED_UNICODE);

                // 有效時間為30天
                set_cookie($this->driver_name, $cookie_value, 2592000, '', '/', '', NULL, TRUE);

                break;
        }
    }
}

?>
