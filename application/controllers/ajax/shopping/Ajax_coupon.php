<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

/**
 * coupon相關ajax定義於此
 *
 */

class Ajax_coupon extends AJAX_Controller {

    public function __construct()
    {
        parent::__construct();

        // 載入coupon library
        $this->load->library('shopping/coupon');
    }

    public function get_common_coupon_data()
    {
        $member_id = $this->data['input_data']['member_id'];
        $coupon_code = $this->data['input_data']['coupon_code'];
        $orders_total = $this->data['input_data']['orders_total'];

        // 取得通用coupon資料
        $common_coupon_dara = $this->coupon->common_coupon($member_id, $coupon_code, $orders_total);

        // 紀錄通用coupon回傳資料
        $this->data['response_data']['result'] = $common_coupon_dara['result'];
        $this->data['response_data']['message'] = $common_coupon_dara['message'];

        // 通用coupon資料有成功找到資料才紀錄資料
        if($common_coupon_dara['result'] == 1) {
            $this->data['response_data']['common_coupon_data'] = $common_coupon_dara['result_data'];
        }

        echo json_encode($this->data['response_data']);
    }
}