<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

/**
 * 訂單相關ajax定義於此
 *
 */

class Ajax_orders extends AJAX_Controller {

    public function __construct()
    {
        parent::__construct();
    }

/**
 * 取得計算用資料
 *
 * @return  JSON
 */

    public function ajax_get_calculation_data()
    {
        // 讀取購物車程式庫
        $this->load->library('shopping/shopping_cart');

        // 載入訂單model
        $this->load->model('shopping/orders_model');

        // 載入coupon model
        $this->load->model('shopping/coupon_model');

        // 載入coin程式庫
        $this->load->library('shopping/coin');

        // 載入運費 model
        $this->load->model('shopping/freight_model');

        /**
         * 預設變數
         *
         * calculation_data : 計算用資料
         *      shopping_cart_data : 購物車資料
         *      orders_various_price : 訂單各項費用資料
         *      orders_freight_discount_priority : 訂單運費折扣優先資料
         *      coupon_data : coupon資料(可用之自、手動coupon)
         *      common_coupon_data : 通用coupon資料
         *      coin_data : 紅利資料
         *      freight_data : 運費資料
         *
        **/
        $calculation_data = array(
            'shopping_cart_data' => array(),
            'orders_various_price' => array(),
            'orders_freight_discount_priority' => array(),
            'coupon_data' => array(),
            'common_coupon_data' => array(),
            'coin_data' => array(),
            'freight_data' => array()
        );

        // 取得購物車資料
        $calculation_data['shopping_cart_data'] = $this->shopping_cart->get_items();

        // 取得訂單各項金額資料
        $search_data = array();
        $res = $this->orders_model->get_orders_various_price($search_data);
        $calculation_data['orders_various_price'] = $res['result_data'];

        // 取得運費折扣優先資料
        $search_data = array();
        $res = $this->orders_model->get_orders_freight_discount_priority($search_data);
        $calculation_data['orders_freight_discount_priority'] = $res['result_data'];

        // coupon資料、通用coupon資料、紅利資料需要登入會員後才可取得
        if(isset($_SESSION['member_info']['id'])) {
            // 取得當前可使用coupon資料
            $search_data = array();
            $res = $this->coupon_model->get_available_coupon($_SESSION['member_info']['id'], $search_data);
            $calculation_data['coupon_data'] = $res['result_data'];

            // 取得當前可使用通用coupon資料
            $search_data = array(
                'memeber_id' => $_SESSION['member_info']['id']
            );
            $res = $this->coupon_model->get_available_common_coupon_data($search_data);
            $calculation_data['common_coupon_data'] = $res['result_data'];

            // 取得紅利計算資料
            $calculation_data['coin_data'] = $this->coin->get_coin_calculation_data($_SESSION['member_info']['id']);
        }

        // 取得運費級距
        $search_data = array();
        $res = $this->freight_model->get_freight_class_interval($search_data);
        foreach ($res['result_data'] as $key => $value) {
            $calculation_data['freight_data'][$value['freight_location_id']][$value['temperature_level']][] = $value;
        }

        // 紀錄計算用資料
        $this->data['response_data']['result'] = 1;
        $this->data['response_data']['calculation_data'] = $calculation_data;

        // 回傳回應資料
        echo json_encode($this->data['response_data'], JSON_UNESCAPED_UNICODE);
    }
}