<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

/**
 * 購物車相關ajax定義於此
 *
 */

class Ajax_shopping_cart extends AJAX_Controller {

    public function __construct()
    {
        parent::__construct();

        // 載入購物車library
        $this->load->library('shopping/shopping_cart');
    }

/**
 * 購物車項目處理
 *
 * @return  JSON
 */

    public function ajax_cart_items_process()
    {
        /**
         * 預設變數
         *
         * product_category_id : 產品分類ID
         * product_id : 產品ID
         * product_spec_id : 產品規格ID
         * amount : 數量
         * action_type : 處理類型(change: 異動、delete: 刪除)
         *
        **/
        $product_category_id = 0;
        $product_id = 0;
        $product_spec_id = 0;
        $amount = 0;
        $action_type = '';

        // 將輸入的變數帶進各個預設變數中
        foreach ($this->data['input_data'] as $key => $value) {
            ${$key} = $value;
        }

        // 根據處理類型做不同的動作
        switch ($action_type) {
            // 異動購物車資料 - 複寫資料
            case 'change_rewrite':
                $items_data = array(
                    'product_category_id' => $product_category_id,
                    'product_id' => $product_id,
                    'product_spec_id' => $product_spec_id,
                    'amount' => $amount,
                    'type' => 'rewrite'
                );
                $res = $this->shopping_cart->change_items($items_data);
                break;

            // 異動購物車資料 - 增加資料
            case 'change_addition':
                $items_data = array(
                    'product_category_id' => $product_category_id,
                    'product_id' => $product_id,
                    'product_spec_id' => $product_spec_id,
                    'amount' => $amount,
                    'type' => 'addition'
                );
                $res = $this->shopping_cart->change_items($items_data);
                break;

            // 刪除購物車資料
            case 'delete':
                $items_data = array(
                    'product_id' => $product_id,
                    'product_spec_id' => $product_spec_id
                );
                $res = $this->shopping_cart->delete_items($items_data);
                break;
        }

        // 紀錄其結果
        $this->data['response_data']['result'] = $res['result'];
        $this->data['response_data']['message'] = $res['message'];

        // 取得原始購物車資料
        $ori_result_data = $this->shopping_cart->get_items();

        // 取得整理後購物車資料
        $arrange_result_data = $this->shopping_cart->get_items(TRUE);

        // 紀錄購物車數量
        $this->data['response_data']['num_rows'] = $ori_result_data['num_rows'];

        // 紀錄購物車結果
        $this->data['response_data']['result_data'] = $ori_result_data['result_data'];

        // 紀錄異動後的產品項目資料
        $this->data['response_data']['change_data'] = array();
        if(isset($arrange_result_data['result_data'][$product_id][$product_spec_id])) {
            $this->data['response_data']['change_data'] = $arrange_result_data['result_data'][$product_id][$product_spec_id];
        }

        // 紀錄購物車總金額
        $this->data['response_data']['total_price'] = $ori_result_data['total_price'];
        $this->data['response_data']['total_price_format'] = $ori_result_data['total_price_format'];

        // 回傳回應資料
        echo json_encode($this->data['response_data'], JSON_UNESCAPED_UNICODE);
    }
}