<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

/**
 * 紅利相關ajax定義於此
 *
 */

class Ajax_coin extends AJAX_Controller {

    public function __construct()
    {
        parent::__construct();

        // 載入紅利library
        $this->load->library('shopping/coin');
    }

//檢查紅利手動規則日期區間是否有重疊-----------------------------------------------------------------------------------------------------------

    public function check_coin_rules_daterange()
    {
        $start_date = $this->data['input_data']['start_date'];
        $end_date = $this->data['input_data']['end_date'];
        $id = isset($this->data['input_data']['id']) ? $this->data['input_data']['id'] : '';

        // 取得資料
        $sql = "SELECT id, start_date, end_date
                FROM coin_rules
                WHERE rules_type = 1 AND ((? BETWEEN start_date AND end_date) OR (? BETWEEN start_date AND end_date)) ";
        $filter_data = array($start_date, $end_date);

        // id不為空值就不搜尋該ID資料
        if($id != "") {
            $sql.= "AND id != ? ";
            $filter_data[] = $id;
        }

        $res = $this->common->get_data($sql,$filter_data);

        // 紀錄結果為成功
        $this->data['response_data']['result'] = 1;

        // 紀錄搜尋筆數
        $this->data['response_data']['num_rows'] = $res['num_rows'];

        // 紀錄錯誤訊息
        $error_message = '';
        if($res['num_rows'] > 0) {
            $error_message = "重複的日期區間為:";
            foreach ($res['result_data'] as $key => $value) {
                if($key > 0) {
                    $error_message.= '、';
                }

                $error_message.= "{$value['start_date']} ~ {$value['end_date']}";
            }
        }
        $this->data['response_data']['error_message'] = $error_message;

        echo json_encode($this->data['response_data']);
    }

//紅利可使用最大值驗證-----------------------------------------------------------------------------------------------------------

    public function available_coin_validate()
    {
        $member_id = $this->data['input_data']['member_id'];
        $use_coin = $this->data['input_data']['use_coin'];

        // 取得可用紅利
        $member_available_coin = $this->coin->get_member_available_coin($member_id);

        // 使用紅利大於可用紅利回傳錯誤訊息，反之回傳成功
        if($use_coin > $member_available_coin) {
            // 紀錄錯誤訊息
            $this->data['response_data']['error_message'] = "您欲使用的紅利({$use_coin})大於該會員剩餘紅利({$member_available_coin})";
        } else {
            // 紀錄結果為成功
            $this->data['response_data']['result'] = 1;
        }

        echo json_encode($this->data['response_data']);
    }

//確認紅利資訊計算-----------------------------------------------------------------------------------------------------------

    public function check_coin_info_calculation()
    {
        $member_id = $this->data['input_data']['member_id'];
        $orders_total = $this->data['input_data']['orders_total'];

        // 紀錄結果為成功
        $this->data['response_data']['result'] = 1;

        // 紅利資訊計算
        $this->data['response_data']['coin_result'] = $this->coin->coin_info_calculation($member_id, $orders_total);

        echo json_encode($this->data['response_data']);
    }
}