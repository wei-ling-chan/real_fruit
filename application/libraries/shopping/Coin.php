<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * 紅利函式庫
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

class Coin
{
    function __construct(array $config = array())
    {

        // 分配 CodeIgniter 的資源
        $this->CI =& get_instance();

        // 取得片語集資料
        $this->phrase_list = $this->CI->config->item('phrase');

        /**
         * 基本資料定義
         *
         * now_date : 現在日期
         * now_time : 現在日期時間
         * coin_info : 紅利資訊
         * data : 回傳資料(result: 結果、message:訊息)
         *
        **/
        $this->now_date = date('Y-m-d');
        $this->now_time = date('Y-m-d H:i:s');
        $this->coin_info = array();
        $this->data = array('result' => 1, 'message' => '');

        // 載入紅利 model
        $this->CI->load->model('shopping/coin_model');
        $this->coin_model = $this->CI->coin_model;

        // 預設控制項
        $default_config = array( );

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
        // 取得紅利資訊
        $this->coin_info = $this->coin_model->get_coin_info();

        // 根據config資料設定預設變數
        foreach ($config as $key => $val) {
            if (isset($this->$key)) {
                $this->$key = $val;
            }
        }

        return $this;
    }

// 自動紅利------------------------------------------------------------------------------------

/**
 * 寫入加入會員紅利
 *
 * @param   int     $member_id      會員ID
 * @return  array
 */

    public function join_member_coin($member_id)
    {
        $data = $this->data;

        // 取得自動紅利(加入會員)資料
        $search_data = array('code' => 'join_member');
        $res = $this->coin_model->get_coin_auto($search_data);

        // 如果有找到自動紅利資料才處理
        if($res['num_rows'] == 1) {
            // 紀錄結果資料
            $result_data = $res['result_data'];

            // 紀錄取得點數
            $get_coin = $result_data['get_coin'] + 0;

            // 計算生效日期(今天)
            $effective_date = date('Y-m-d');

            // 計算失效日期
            $failure_date = $this->_failure_date_calculation($effective_date, $result_data['effect_day']);

            $member_coin_data = array(
                'member_id' => $member_id,
                'coin_auto_id' => $result_data['id'],
                'orders_id' => 0,
                'orders_number' => '',
                'get_coin' => $get_coin,
                'use_coin' => 0,
                'effective_date' => $effective_date,
                'failure_date' => $failure_date,
                'topic' => $result_data['topic'],
                'produce_status' => 2,                  // 自動紅利產生
                'modifier' => 'system'
            );

            // 寫入會員紅利
            $res = $this->coin_model->insert_member_coin($member_coin_data);
            $data['result'] = $res['result'];

            // 寫入會員coin成功就寄發訊息
            if($res['result']) {
                $data['message'] = "自動紅利({$result_data['topic']})寫入成功";
            } else {
                $data['message'] = "自動紅利({$result_data['topic']})寫入失敗";
            }
        } else {
            $data = array(
                'result' => 0,
                'message' => "查無此自動紅利(加入會員)"
            );
        }

        return $data;
    }

/**
 * 當月生日紅利處理
 *
 * @return  array   res                 -1 : 查無此紅利
 *                                      -2 : 目前沒有符合資格的會員要發送
 *                                      -3 : 會員紅利寫入失敗
 *                                       0 : 紅利發送失敗
 *                                       1 : 紅利發送成功
 *
 *                  message             回傳訊息
 */

    public function birthday_coupon()
    {
        $data = $this->data;

        /**
         * 定義初始資料
         *
         * member_coin_data : 會員紅利資料
         * replace_data : 替換標籤資料
         * send_data : 傳送資訊
         *
        **/
        $member_coin_data = array();
        $replace_data = array();
        $send_data = array();

        // 取得自動紅利(生日禮)資料
        $search_data = array('code' => 'birthday');
        $res = $this->coin_model->get_coin_auto($search_data);

        if($res['num_rows'] == 1) {
            // 紀錄結果資料
            $coin_auto_data = $res['result_data'];

            // 紀錄取得點數
            $get_coin = $coin_auto_data['get_coin'] + 0;

            // 計算生效日期(今天)
            $effective_date = date('Y-m-d');

            // 計算失效日期
            $failure_date = $this->_failure_date_calculation($effective_date, $coin_auto_data['effect_day']);

            // 取得要發送生日禮紅利資料
            $conform_birthday_coin_res = $this->coin_model->get_conform_birthday_coin($coin_auto_data['id']);

            if($conform_birthday_coin_res['num_rows'] > 0) {
                // 紀錄要發送的生日禮紅利會員資料
                $send_member_data = $conform_birthday_coin_res['result_data'];

                foreach ($send_member_data as $key => $value) {
                    // 新增會員紅利
                    $member_coin_data[] = array(
                        'member_id' => $value['id'],
                        'coin_auto_id' => $coin_auto_data['id'],
                        'orders_id' => 0,
                        'orders_number' => '',
                        'get_coin' => $get_coin,
                        'use_coin' => 0,
                        'effective_date' => $effective_date,
                        'failure_date' => $failure_date,
                        'topic' => $coin_auto_data['topic'],
                        'produce_status' => 2,                  // 自動紅利產生
                        'modifier' => 'system'
                    );

                    // 整理會用到的替換標籤資料
                    $replace_data[] = array(
                        'name' => $value['member_name'],
                        'coin' => $get_coin
                    );

                    // 整理傳送資訊
                    $send_data[] = array(
                        'email' => $value['email'],
                        'mobile' => $value['mobile'],
                        'email_subject' => $coin_auto_data['email_subject'],
                        'email_content' => $coin_auto_data['email_content'],
                        'sms_send_status' => $coin_auto_data['sms_send_status'],
                        'sms_content' => $coin_auto_data['sms_content']
                    );
                }

                // 寫入會員紅利
                $res = $this->coin_model->insert_member_coin($member_coin_data);

                // 寫入會員紅利成功就寄發訊息
                if($res['result']) {
                    // 寄送紅利通知信
                    $this->_coin_send($send_data, $replace_data);

                    $data = array(
                        'result' => 1,
                        'message' => "成功發送自動紅利({$coin_auto_data['topic']})"
                    );
                } else {
                    $data = array(
                        'result' => -999,
                        'message' =>"自動紅利({$coin_auto_data['topic']})寫入失敗"
                    );
                }
            } else {
                $data = array(
                    'result' => -2,
                    'message' =>"目前沒有符合{$coin_auto_data['topic']}資格的會員要發送"
                );
            }
        } else {
            $data = array(
                'result' => -1,
                'message' =>'查無此紅利'
            );
        }
        return $data;
    }

/**
 * 首購禮紅利處理
 *
 * @return  array   res                 -1 : 查無此紅利
 *                                      -2 : 目前沒有符合資格的會員要發送
 *                                      -3 : 會員紅利寫入失敗
 *                                       0 : 紅利發送失敗
 *                                       1 : 紅利發送成功
 *
 *                  message             回傳訊息
 */

    public function first_purchase_coin()
    {
        $data = $this->data;

        /**
         * 定義初始資料
         *
         * member_coin_data : 會員紅利資料
         * replace_data : 替換標籤資料
         * send_data : 傳送資訊
         *
        **/
        $member_coin_data = array();
        $replace_data = array();
        $send_data = array();

        // 取得自動紅利(首購禮)資料
        $search_data = array('code' => 'first_purchase');
        $res = $this->coin_model->get_coin_auto($search_data);

        if($res['num_rows'] == 1) {
            // 紀錄結果資料
            $coin_auto_data = $res['result_data'];

            // 紀錄紅利資訊
            $coin_info = $this->coin_info;

            // 取得當前紅利規則
            $current_coin_rules = $this->_get_current_coin_rules();

            // 紀錄取得點數
            $get_coin = $coin_auto_data['get_coin'] + 0;

            // 計算生效日期(今天 + 紅利資訊中設定的生效天數)
            $effective_date = date('Y-m-d', strtotime("+ {$coin_info['effect_day']} days"));

            // 計算失效日期
            $failure_date = $this->_failure_date_calculation($effective_date, $coin_auto_data['effect_day']);

            // 取得要發送的首購禮紅利會員資料
            $conform_first_purchase_coin_res = $this->coin_model->get_conform_first_purchase_coin($coin_auto_data['id']);

            if($conform_first_purchase_coin_res['num_rows'] > 0) {
                // 紀錄要發送的首購禮紅利會員資料
                $send_member_data = $conform_first_purchase_coin_res['result_data'];

                foreach ($send_member_data as $key => $value) {
                    // 新增會員紅利
                    $member_coin_data[] = array(
                        'member_id' => $value['id'],
                        'coin_auto_id' => $coin_auto_data['id'],
                        'orders_id' => 0,
                        'orders_number' => '',
                        'get_coin' => $get_coin,
                        'use_coin' => 0,
                        'effective_date' => $effective_date,
                        'failure_date' => $failure_date,
                        'topic' => $coin_auto_data['topic'],
                        'produce_status' => 2,                  // 自動紅利產生
                        'modifier' => 'system'
                    );

                    // 整理會用到的替換標籤資料
                    $replace_data[] = array(
                        'name' => $value['member_name'],
                        'coin' => $get_coin
                    );

                    // 整理傳送資訊
                    $send_data[] = array(
                        'email' => $value['email'],
                        'mobile' => $value['mobile'],
                        'email_subject' => $coin_auto_data['email_subject'],
                        'email_content' => $coin_auto_data['email_content'],
                        'sms_send_status' => $coin_auto_data['sms_send_status'],
                        'sms_content' => $coin_auto_data['sms_content']
                    );
                }

                // 寫入會員紅利
                $res = $this->coin_model->insert_member_coin($member_coin_data);

                // 寫入會員紅利成功就寄發訊息
                if($res['result']) {
                    // 寄送紅利通知信
                    $this->_coin_send($send_data, $replace_data);

                    $data = array(
                        'result' => 1,
                        'message' => "成功發送自動紅利({$coin_auto_data['topic']})"
                    );
                } else {
                    $data = array(
                        'result' => -3,
                        'message' =>"自動紅利({$coin_auto_data['topic']})寫入失敗"
                    );
                }
            } else {
                $data = array(
                    'result' => -2,
                    'message' =>"目前沒有符合{$coin_auto_data['topic']}資格的會員要發送"
                );
            }
        } else {
            $data = array(
                'result' => -1,
                'message' =>'查無此紅利'
            );
        }
        return $data;
    }

// 一般紅利------------------------------------------------------------------------------------

/**
 * 紅利資訊計算
 *
 * @param   int     $member_id      會員ID
 * @param   int     $orders_price   訂單金額
 * @return  array
 */

    public function coin_info_calculation($member_id, $orders_price, $actual_use_coin=0)
    {
        /**
         * 預設變數
         *
         * get_coin : 取得紅利
         * use_coin : 使用紅利
         * use_coin_discount_price : 使用紅利折扣金額
         *
        **/
        $data = array(
            'get_coin' => 0,
            'use_coin' => 0,
            'use_coin_discount_price' => 0
        );

        // 紀錄紅利資訊
        $coin_info = $this->coin_info;

        // 取得當前紅利規則
        $current_coin_rules = $this->_get_current_coin_rules();

        // 取得會員當前有效紅利
        $member_available_coin = $this->get_member_available_coin($member_id);

        // 定義取得紅利初始值
        $data['get_coin'] = 0;

        // 訂單建立後是否產生紅利為1，才處理取得紅利、生效日期、失效日期計算
        if($coin_info['is_produce_coin'] == 1) {
            // 如果訂單金額有超過當前紅利規則的門檻金額才寫入紅利
            if($orders_price >= $current_coin_rules['achieve_price']) {
                if($current_coin_rules['get_type'] == 0) {
                    // 計算取得點數(訂單金額 / 門檻金額，無條件捨去取整數)
                    $data['get_coin'] = floor($orders_price / $current_coin_rules['achieve_price']) * $current_coin_rules['coin'];
                } else {
                    // 計算取得點數(訂單金額 * 可獲得紅利(%)，無條件捨去取整數)
                    $data['get_coin'] = floor($orders_price * $current_coin_rules['coin']);
                }
            }
        }

        // 計算最大使用紅利
        $use_coin_limit = floor($orders_price * $current_coin_rules['use_limit']) * $coin_info['coin_ratio'];

        // 計算會員當前紅利(依照比率)
        $member_available_coin = floor($member_available_coin / $coin_info['coin_ratio']);

        // 計算最大使用紅利，會員當前紅利大於等於最大使用紅利，以最大使用紅利為主，反之以會員當前紅利
        $max_use_coin = ($member_available_coin >= $use_coin_limit) ? $use_coin_limit : $member_available_coin;

        // 計算使用紅利，實際使用紅利大於等於0且實際使用紅利小於等於最大使用紅利，以實際使用紅利為主，反之以最大使用紅利
        $data['use_coin'] = ($actual_use_coin >= 0 AND $actual_use_coin <= $max_use_coin) ? $actual_use_coin : $max_use_coin;

        // 計算使用紅利可折抵多少錢
        $data['use_coin_discount_price'] = $data['use_coin'] / $coin_info['coin_ratio'];

        return $data;
    }

/**
 * 寫入會員紅利
 *
 * @param   int     $member_id      會員ID
 * @param   int     $orders_id      訂單ID
 * @param   string  $orders_number  訂單編號
 * @param   int     $orders_price   訂單金額
 * @param   int     $use_coin       使用點數
 * @return  array
 */

    public function write_member_coin($member_id, $orders_id, $orders_number, $orders_price, $use_coin=0)
    {
        $data = $this->data;

        // 紀錄紅利資訊
        $coin_info = $this->coin_info;

        // 取得當前紅利規則
        $current_coin_rules = $this->_get_current_coin_rules();

        echo $orders_price.'///'.$current_coin_rules['achieve_price'];
        // 如果訂單金額有超過當前紅利規則的門檻金額才寫入紅利
        if($orders_price >= $current_coin_rules['achieve_price']) {
            // 定義取得紅利、生效日期、失效日期初始值
            $get_coin = 0;
            $effective_date = '0000-00-00';
            $failure_date = '0000-00-00';

            // 訂單建立後是否產生紅利為1，才處理取得紅利、生效日期、失效日期計算
            if($coin_info['is_produce_coin'] == 1) {
                if($current_coin_rules['get_type'] == 0) {
                    // 計算取得點數(訂單金額 / 門檻金額，無條件捨去取整數)
                    $get_coin = floor($orders_price / $current_coin_rules['achieve_price']) * $current_coin_rules['coin'];
                } else {
                    // 計算取得點數(訂單金額 * 可獲得紅利(%)，無條件捨去取整數)
                    $get_coin = floor($orders_price * $current_coin_rules['coin']);
                }

                // 計算生效日期(今天 + 紅利資訊中設定的生效天數)
                $effective_date = date('Y-m-d', strtotime("+ {$coin_info['effect_day']} days"));

                // 計算失效日期
                $failure_date = $this->_failure_date_calculation($effective_date, $current_coin_rules['effect_day']);
            }

            if($get_coin > 0 OR $use_coin > 0) {
                $member_coin_data = array(
                    'member_id' => $member_id,
                    'orders_id' => $orders_id,
                    'orders_number' => $orders_number,
                    'get_coin' => $get_coin,
                    'use_coin' => $use_coin,
                    'effective_date' => $effective_date,
                    'failure_date' => $failure_date,
                    'topic' => '訂單紅利',
                    'produce_status' => 0,              // 訂單產生
                    'modifier' => 'system'
                );

                $res = $this->coin_model->insert_member_coin($member_coin_data);
                $data['result'] = $res['result'];

                if($res['result']) {
                    $data['message'] = '新增會員紅利成功';

                    if($use_coin > 0) {
                        $this->_write_member_coin_use_logs($member_id, $orders_id, $res['value'], $use_coin);
                    }
                } else {
                    $data['message'] = '新增會員紅利資料失敗，請聯絡網站管理員，謝謝!';
                }
            } else {
                $data = array(
                    'result' => -1,
                    'message' => '未使用紅利且未取得紅利，不寫入會員紅利'
                );
            }
        } else {
            $data = array(
                'result' => 0,
                'message' => "訂單金額({$orders_price})小於當前紅利規則的門檻金額({$current_coin_rules['achieve_price']})，不寫入會員紅利"
            );
        }

        return $data;
    }

/**
 * 寫入會員手動紅利
 *
 * @param   int         $member_id          會員ID
 * @param   string      $topic              標題
 * @param   date        $effective_date     生效日期
 * @param   int         $effect_day         有效天數
 * @param   string      $modifier           編輯者
 * @param   int         $get_coin           取得點數
 * @param   int         $use_coin           使用點數
 * @return  array
 */

    public function write_member_manual_coin($member_id, $topic, $effective_date, $effect_day, $modifier, $get_coin=0, $use_coin=0)
    {
        $data = $this->data;

        // 計算失效日期
        $failure_date = $this->_failure_date_calculation($effective_date, $effect_day);

        $member_coin_data = array(
            'member_id' => $member_id,
            'orders_id' => 0,
            'orders_number' => '',
            'get_coin' => $get_coin,
            'use_coin' => $use_coin,
            'effective_date' => $effective_date,
            'failure_date' => $failure_date,
            'topic' => $topic,
            'produce_status' => 1,              // 手動建立
            'modifier' => $modifier
        );

        $res = $this->coin_model->insert_member_coin($member_coin_data);
        $data['result'] = $res['result'];
        $data['value'] = $res['value'];

        if($res['result']) {
            $data['message'] = '新增會員紅利成功';

            if($use_coin > 0) {
                $this->_write_member_coin_use_logs($member_id, 0, $res['value'], $use_coin);
            }
        } else {
            $data['message'] = '新增會員紅利資料失敗，請聯絡網站管理員，謝謝!';
        }

        return $data;
    }

/**
 * 取得可用紅利
 *
 * @param   int     $member_id      會員ID
 * @return  int
 */

    public function get_member_available_coin($member_id)
    {
        $available_coin = 0;

        // 取得紅利集合
        $member_coin_set = $this->coin_model->get_calc_coin_list($member_id);

        if($member_coin_set) {
            $available_coin = $member_coin_set['total_coin'] - $member_coin_set['expired_not_used_coin'] - $member_coin_set['used_coin'];
        }

        return $available_coin;
    }


/**
 * 取得紅利計算資料
 *
 * @param   int     $member_id      會員ID
 * @return  int
 */

    public function get_coin_calculation_data($member_id)
    {
        /**
         * 預設變數
         *
         * available_coin : 剩餘紅利
         * coin_ratio : 紅利比率
         * use_limit : 紅利使用上限(%)
         *
        **/
        $data = array(
            'available_coin' => 0,
            'coin_ratio' => 0,
            'use_limit' => 0
        );

        // 取得可用紅利
        $available_coin = $this->get_member_available_coin($member_id);

        // 紀錄紅利資訊
        $coin_info = $this->coin_info;

        // 取得當前紅利規則
        $current_coin_rules = $this->_get_current_coin_rules();

        $data = array(
            'available_coin' => $available_coin,
            'coin_ratio' => $coin_info['coin_ratio'],
            'use_limit' => $current_coin_rules['use_limit']
        );

        return $data;
    }


// 以下定義共用方法-----------------------------------------------------------------------------------------------------------

/**
 * 取得當前紅利規則
 *
 * @param   string  $process_num    處理數量
 * @return  array
 */

    private function _get_current_coin_rules()
    {
        $coin_rules = array();

        // 取得紅利自訂規則
        $custom_coin_rules_res = $this->coin_model->get_custom_coin_rules();

        // 有找到符合的紅利自訂規則就紀錄，反之取得預設紅利並記錄
        if($custom_coin_rules_res['num_rows'] > 0) {
            $coin_rules = $custom_coin_rules_res['result_data'];
        } else {
            $default_coin_rules_res = $this->coin_model->get_default_coin_rules();
            $coin_rules = $default_coin_rules_res['result_data'];
        }

        return $coin_rules;
    }

/**
 * 寫入會員紅利使用紀錄
 *
 * @param   int     $member_id                  會員ID
 * @param   int     $orders_id                   訂單ID
 * @param   string  $current_member_coin_id     當前會員紅利ID
 * @param   int     $use_coin                   使用點數
 * @return  array
 */

    private function _write_member_coin_use_logs($member_id, $orders_id, $current_member_coin_id, $use_coin)
    {
        // 取得可用點數列表
        $available_coin_res = $this->coin_model->get_available_coin_list($member_id,$current_member_coin_id);

        if($available_coin_res['num_rows'] > 0) {
            $available_coin_list = $available_coin_res['result_data'];
            $member_coin_use_logs_data = array();

            // 紀錄使用點數
            $remaining_coin = $use_coin;

            foreach ($available_coin_list as $key => $value) {
                // 如果使用點數大於可用點數，就將當前可用點數紀錄並使用點數-可用點數，反之點數為可用點數
                if($remaining_coin >= $value['available_coin']) {
                    $coin = $value['available_coin'];
                    $remaining_coin-= $value['available_coin'];
                } else {
                    $coin = $remaining_coin;
                    $remaining_coin -= $coin;
                }

                $member_coin_use_logs_data[] = array(
                    'member_id' => $member_id,
                    'orders_id' => $orders_id,
                    'member_coin_id' => $value['id'],
                    'coin' => $coin
                );

                // 剩餘點數為0，跳出迴圈
                if($remaining_coin == 0) {
                    break;
                }
            }

            $res = $this->coin_model->insert_member_coin_use_logs($member_coin_use_logs_data);

            if($res['result']) {
                $data['message'] = '新增會員紅利使用紀錄成功';
            } else {
                $data['message'] = '新增會員紅利使用紀錄資料失敗，請聯絡網站管理員，謝謝!';
            }
        } else {
            $data = array(
                'result' => 0,
                'message' => "沒有可用紅利，不寫入會員紅利使用紀錄"
            );
        }

        return $data;
    }

/**
 * 失效日期計算
 *
 * @param   date    $effective_date               生效日期
 * @param   int     $effect_day                   有效天數
 * @return  date    failure_date                  失效日期
 */
    private function _failure_date_calculation($effective_date, $effect_day)
    {
        // 紀錄紅利資訊
        $coin_info = $this->coin_info;

        // 根據有效類型的不同來計算失效日期
        if($coin_info['effective_type'] == 1) {
            // 計算失效日期(生效日期 + 有效天數)
            $failure_date = date('Y-m-d', strtotime("+ {$effect_day} days", strtotime($effective_date)));
        } else {
            // 當結算日期與結算前延長日期都大於當前日期，失效日期就定義為結算日期，反之失效日期就定義為結算日期加一年
            if($coin_info['settlement_date'] >= $this->now_date AND $coin_info['settlement_extended_date'] >= $this->now_date) {
                $failure_date = $coin_info['settlement_date'];
            } else {
                $failure_date = date('Y-m-d', strtotime("+ 1 years", strtotime($coin_info['settlement_date'])));
            }
        }

        return $failure_date;
    }

/**
 * 紅利發送
 *
 * @param   array  $send_data          傳送資料
 *                      email               E-mail
 *                      mobile              手機
 *                      email_subject       信件主旨
 *                      email_content       信件內容
 *                      sms_content         簡訊內容
 * @param   array  $replace_data       替換資料
 *                      name               會員名稱
 *                      coin               取得紅利
 *
 * @return  array
 */

    private function _coin_send($send_data, $replace_data)
    {
        // 讀取phpemailer library
        $this->CI->load->library('phpemailer');
        $this->phpemailer = $this->CI->phpemailer;

        $mail_label = $this->phrase_list['coupon_label']['mail'];   // 定義郵件內容可使用標籤
        $sms_label = $this->phrase_list['coupon_label']['sms'];     // 定義簡訊內容可使用標籤

        // 替換郵件標籤
        foreach ($send_data as $key => $value) {
            $new_email_content = $value['email_content'];
            $new_email_content = str_replace('[name]', $replace_data[$key]['name'], $new_email_content);
            $new_email_content = str_replace('[coin]', $replace_data[$key]['coin'], $new_email_content);

            // 寄送郵件
            $this->phpemailer->send_mail($value['email'], $value['email_subject'], $new_email_content,'html');

            // 簡訊內容不為空值就發簡訊
            if($value['sms_send_status'] == 1 AND $value['mobile'] != '') {
                $new_sms_content = $value['sms_content'];

                // 替換簡訊標籤
                $new_sms_content = str_replace('[name]', $replace_data[$key]['name'], $new_sms_content);
                $new_sms_content = str_replace('[coin]', $replace_data[$key]['coin'], $new_sms_content);

                $this->load->library('sms/sms_hk');
                $this->sms_hk->send($value['mobile'],'',$new_sms_content);
            }
        }

    }
}

?>