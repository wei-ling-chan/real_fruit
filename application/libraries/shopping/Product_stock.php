<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * 產品庫存函式庫
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

class Product_stock
{
    protected $CI;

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

        // 載入database
        $this->db = $this->CI->db;

        // 載入產品model
        $this->CI->load->model('website_product_model');
        $this->website_product_model = $this->CI->website_product_model;

        // 預設控制項
        $default_config = array();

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
        // 根據config資料設定預設變數
        foreach ($config as $key => $val) {
            if (isset($this->$key)) {
                $this->$key = $val;
            }
        }

        return $this;
    }

/**
 * 訂單異動庫存
 *
 * @param   array     $product_id            產品ID
 * @param   array     $change_type           異動類型: orders_sales: 訂單銷售、orders_replenish: 訂單回補
 * @return  array
 */

    public function orders_change_stock($orders_id, $change_type="orders_sales")
    {
        // 載入訂單model
        $this->CI->load->model('shopping/orders_model');
        $this->orders_model = $this->CI->orders_model;

        /**
         * 預設變數
         * product_spec_data : 產品規格資料
         * stock_logs_data : 庫存紀錄資料
        **/
        $product_spec_data = array();
        $stock_logs_data = array();

        // 取出訂單明細全資料
        $res = $this->orders_model->get_orders_detail_all_data($orders_id);

        // 有取得訂單明細後的處理
        if($res['num_rows'] > 0) {
            // 紀錄訂單明細資料
            $orders_detail_data = $res['result_data'];

            // 紀錄訂單明細產品ID
            foreach ($orders_detail_data as $key => $value) {
                $orders_detail_product_ids[] = $value['product_id'];
            }

            // 取出產品資料
            $search_data = array('product_id' => $orders_detail_product_ids);
            $res = $this->website_product_model->get_product_data($search_data);

            // 整理產品資料
            $product_data = array();
            if($res['num_rows'] > 0) {
                foreach ($res['result_data'] as $key => $value) {
                    $product_data[$value['id']] = $value;
                }
            }

            // 整理訂單明細資料
            foreach ($orders_detail_data as $key => $value) {
                if(isset($product_data[$value['product_id']]['product_spec_data'][$value['product_spec_id']])) {
                    $orders_detail_stock = $product_data[$value['product_id']]['product_spec_data'][$value['product_spec_id']]['stock'];

                    // 根據異動類型定義運算子與庫存
                    switch ($change_type) {
                        case 'orders_sales':
                            $operator = '-';
                            $stock = $orders_detail_stock - $value['amount'];
                            break;

                        case 'orders_replenish':
                            $operator = '+';
                            $stock = $orders_detail_stock + $value['amount'];
                            break;
                    }

                    // 紀錄要修改的產品規格資料 --- 修改庫存
                    $product_spec_data[] = array(
                        'id' => $value['product_spec_id'],
                        'stock' => $stock
                    );

                    // 紀錄要新增的庫存紀錄資料
                    $stock_logs_data[] = array(
                        'product_id' => $value['product_id'],
                        'product_spec_id' => $value['product_spec_id'],
                        'orders_id' => $orders_id,
                        'operator' => $operator,
                        'amount' => $value['amount'],
                        'change_type' => $change_type,
                        'modifier' => '前台訂購'
                    );
                }
            }

            // 有要更新的產品規格資料才處理
            if($product_spec_data) {
                // 修改產品規格資料 --- 修改庫存
                $this->website_product_model->update_product_spec_data($product_spec_data, 'id');
            }

            // 有要寫入的庫存紀錄資料才處理
            if($stock_logs_data) {
                // 寫入庫存紀錄
                $this->write_stock_logs($stock_logs_data);
            }

            $this->data['result'] = 1;
            $this->data['message'] = '庫存更新成功';
        } else {
            $this->data['result'] = 0;
            $this->data['message'] = '查無此產品明細資料';
        }

        return $this->data;
    }

/**
 * 寫入庫存紀錄
 *
 * @param   array     $send_data                傳入資料
 *                          product_id              產品ID
 *                          product_spec_id         產品規格ID
 *                          orders_id               訂單ID
 *                          operator                運算子: +、-、=
 *                          amount                  數量
 *                          change_type             異動類型: product_edit: 產品編輯、orders_sales: 訂單銷售、orders_replenish: 訂單回補
 * @return  array
 */

    public function write_stock_logs($send_data)
    {
        // 載入輸入類方法
        $this->input = $this->CI->input;

        // 判斷傳入資料是否有值
        if (!is_array($send_data) OR count($send_data) === 0) {
            $this->data['result'] = -1;
            $this->data['message'] = '傳入資料必須為陣列，且陣列需有值';

            return $this->data;
        }

        foreach ($send_data as $key => $value) {
            // 判斷需必填的欄位
            if (!isset($value['product_id'], $value['product_spec_id'], $value['orders_id'], $value['operator'], $value['amount'], $value['change_type'])) {
                $this->data['result'] = -2;
                $this->data['message'] = '傳入資料必須包含「product_id」、「product_spec_id」、「orders_id」、「operator」、「amount」、「change_type」';

                return $this->data;
            }

            // 判斷需傳入大於0的欄位
            if ($value['product_id'] <= 0 OR $value['product_spec_id'] <= 0 OR $value['amount'] <= 0){
                $this->data['result'] = -3;
                $this->data['message'] = '傳入資料「product_id」、「product_spec_id」、「amount」必須大於0';

                return $this->data;
            }
        }


        $filed_data = array();
        $append_data = array(
            'ip_address' => $this->input->ip_address(),
            'create_time' => DATE('Y-m-d H:i:s')
        );

        // 整理欄位資料
        foreach ($send_data as $key => $value) {
            $filed_data[] = muki_data_arrange($value, $append_data);
        }

        $res = $this->website_product_model->write_product_spec_stock_logs($filed_data);

        if($res['result']) {
            $this->data = array(
                'result' => 1,
                'message' => '產品規格庫存異動紀錄寫入成功',
            );
        } else {
            $this->data['result'] = 0;
            $this->data['message'] = '產品規格庫存異動紀錄寫入失敗';
        }

        return $this->data;
    }

// 以下定義私有方法-----------------------------------------------------------------------------------------------------------


}

?>