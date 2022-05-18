<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

/**
 * LinePay相關ajax定義於此
 *
 */

class Ajax_linepay extends AJAX_Controller {

    public function __construct()
    {
        parent::__construct();

        // 載入lib
        $this->load->library('cash_flow/cash_linepay');

        // 讀取購物車程式庫
        $this->load->library('shopping/shopping_cart');
        $this->load->library('shopping/orders');
    }

    // LINEPay訂單
    public function ajax_line_pay_test()
    {
        // 生成測試訂單
        $res = $this->orders->create_orders_test();

        $orders_data = $res['result_data']['orders_data'];
        $orders_total_amount = 0;
        $orders_detail_data = $res['result_data']['orders_detail_data'];
        foreach($orders_detail_data as $k => $v){
            $orders_total_amount += $v['amount'];
        }
        $orders_data['orders_total_amount'] = $orders_total_amount;
        // $orders_data = array(
        //     'id'=> '20308',
        //     'orders_total' => '1',
        //     'discount_price' => '90',
        //     'orders_number' => 'T'.time(),
        // );

        // $orders_detail_data = array();
        // $orders_detail_data[] = array(
        //     'product_id' => 40,
        //     'product_name' => '經典原味 一斤',
        //     'product_img' => '',
        //     'amount' => 1,
        //     'sales_price' => 1,
        // );

        $url_data = array(
            'confirmUrl' =>'muki3://linePayConfirm',
            'cancelUrl' =>  'muki3://linePayCancel',
        );
        // muki_printr($orders_data);
        // muki_printr($orders_detail_data);
        // exit;
        $res = $this->cash_linepay->create_cash_orders($orders_data,$orders_detail_data,$url_data);

        $this->data['response_data']['result'] = $res['result'];
        $this->data['response_data']['data'] = $res['data'];
        $this->data['response_data']['error_message'] = $res['error_message'];

        echo json_encode($this->data['response_data'], JSON_UNESCAPED_UNICODE);
    }

    // LINEPay訂單狀態查詢
    public function ajax_line_pay_confirm_test()
    {
        // 做XSS驗證
        $post_data = $this->security->xss_clean($this->input->post());

        $res = $this->cash_linepay->confirm_orders($post_data);

        $this->data['response_data']['result'] = $res['result'];
        $this->data['response_data']['data'] = $res['data'];
        $this->data['response_data']['error_message'] = $res['error_message'];

        echo json_encode($this->data['response_data'], JSON_UNESCAPED_UNICODE);
    }

    // LINEPay取消授權
    public function ajax_line_pay_void_test()
    {
        $transactionId = "2021062300677323610";
        $res = $this->cash_linepay->void($transactionId);

        $this->data['response_data']['result'] = $res['result'];
        $this->data['response_data']['data'] = $res['data'];
        $this->data['response_data']['error_message'] = $res['error_message'];

        echo json_encode($this->data['response_data'], JSON_UNESCAPED_UNICODE);
    }

    // LINEPay退款
    public function ajax_line_pay_refund_test()
    {
        $transactionId = "2021062300677323610";
        $res = $this->cash_linepay->refund($transactionId);

        $this->data['response_data']['result'] = $res['result'];
        $this->data['response_data']['data'] = $res['data'];
        $this->data['response_data']['error_message'] = $res['error_message'];

        echo json_encode($this->data['response_data'], JSON_UNESCAPED_UNICODE);
    }
    // LINEPay訂單狀態查詢
    public function ajax_line_pay_payment_status_test()
    {
        $transactionId = "2021062400677473000";
        $res = $this->cash_linepay->payment_status_check($transactionId);

        $this->data['response_data']['result'] = $res['result'];
        $this->data['response_data']['data'] = $res['data'];
        $this->data['response_data']['error_message'] = $res['error_message'];

        echo json_encode($this->data['response_data'], JSON_UNESCAPED_UNICODE);
    }


}