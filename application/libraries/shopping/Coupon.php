<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * Coupon函式庫
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

class Coupon
{
    protected $code_num = 8;                // 定義coupon序號長度

    function __construct()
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
         * modifier : 預設編輯者
         * data : 回傳資料(res: 結果、message:訊息)
         *
        **/
        $this->now_date = date('Y-m-d');
        $this->now_time = date('Y-m-d H:i:s');
        $this->modifier = 'system';
        $this->data = array('result' => 1, 'message' => '');

        // 載入coupon model
        $this->CI->load->model('shopping/coupon_model');
        $this->coupon_model = $this->CI->coupon_model;

        // 載入member model
        $this->CI->load->model('website_member_model');
        $this->website_member_model = $this->CI->website_member_model;

        // 載入common model
        $this->common = $this->CI->common;

        // 載入database
        $this->db = $this->CI->db;
    }

// 自動coupon處理------------------------------------------------------------------------------------

/**
 * 加入會員coupon處理
 *
 * @param   string  $member_id          會員ID
 *
 * @return  array   res                 -1 : 查無此會員
 *                                      -2 : 查無此coupon
 *                                      -3 : 會員已發送過coupon
 *                                      -4 : 會員coupon寫入失敗
 *                                      0 : coupon發送失敗
 *                                      1 : coupon發送成功
 *
 *                  message             回傳訊息
 */

    public function join_member_coupon($member_id)
    {
        $data = $this->data;

        // 取得會員資料
        $search_data = array('id' => $member_id);
        $member_res = $this->website_member_model->get_member_data($search_data);

        // 取得自動coupon(加入會員)資料
        $search_data = array('auro_coupon_code' => 'join_member');
        $coupon_res = $this->coupon_model->get_coupon_data($search_data);

        // 有找到會員資料與自動coupon(加入會員)資料才處理
        if($member_res['num_rows'] == 1 AND $member_res['num_rows'] == 1) {
            // 紀錄會員資料
            $member_data = $member_res['result_data'];

            // 紀錄自動coupon(加入會員)資料
            $coupon_data = $coupon_res['result_data'];

            // 檢查是否發過coupon
            $coupon_isset = $this->coupon_model->member_coupon_isset($coupon_data['id'], $member_data['id']);

            // 有發過會員加入coupon就不再發
            if($coupon_isset['num_rows'] == 0) {
                // 取得該coupon的全部序號
                $search_data = array('coupon_id' => $coupon_data['id']);
                $coupon_code_res = $this->coupon_model->get_member_coupon_data($search_data);

                // 產生coupon序號
                $coupon_code = $this->_produce_coupon_code($coupon_code_res);

                // 新增會員coupon
                $member_coupon_data = array(
                    'member_id' => $member_id,
                    'coupon_id' => $coupon_data['id'],
                    'topic' => $coupon_data['topic'],
                    'prefix_code' => $coupon_data['prefix_code'],
                    'code' => $coupon_code,
                    'full_code' => $coupon_data['prefix_code'].$coupon_code,
                    'achieve_price' => $coupon_data['achieve_price'],
                    'discount_price' => $coupon_data['discount_price'],
                    'get_date' => $this->now_date,
                    'start_date' => $this->now_date,
                    'end_date' => date('Y-m-d',strtotime("+ {$coupon_data['effect_day']} days",strtotime($this->now_date))),
                    'coupon_type' => $coupon_data['coupon_type'],
                    'discount_type' => $coupon_data['discount_type'],
                    'status' => 1,
                    'modifier' => $this->modifier,
                    'create_time' => $this->now_time,
                );

                // 寫入會員coupon
                $res = $this->coupon_model->write_member_coupon($member_coupon_data);

                // 寫入會員coupon成功就寄發訊息
                if($res['result']) {
                    // 整理會用到的替換標籤資料
                    $replace_data[] = array(
                        'name' => $member_data['member_name'],
                        'coupon' => $coupon_data['prefix_code'].$coupon_code,
                        'dateline' => $coupon_data['effect_day'],
                        'discount' => $coupon_data['discount_price']
                    );

                    // 整理傳送資訊
                    $send_data[] = array(
                        'email' => $member_data['email'],
                        'mobile' => $member_data['mobile'],
                        'email_subject' => $coupon_data['email_subject'],
                        'email_content' => $coupon_data['email_content'],
                        'sms_send_status' => $coupon_data['sms_send_status'],
                        'sms_content' => $coupon_data['sms_content']
                    );

                    // 寄送coupon
                    $this->_coupon_send($send_data,$replace_data);

                    $data = array(
                        'result' => 1,
                        'message' => '成功發送coupon'
                    );
                } else {
                    $data = array(
                        'result' => -4,
                        'message' =>'會員coupon寫入失敗'
                    );
                }
            } else {        // 已存在加入會員coupon
                $data = array(
                    'result' => -3,
                    'message' =>'會員已發送過coupon'
                );

            }
        } else {
            // 查無會員時回傳資料
            if($member_res['num_rows'] == 0) {
                $data = array(
                    'result' => -1,
                    'message' =>'查無此會員'
                );
            } else if($coupon_res['num_rows'] == 0) {       // // 查無coupon時回傳資料
                $data = array(
                    'result' => -2,
                    'message' =>'查無此coupon'
                );
            }
        }

        return $data;
    }

/**
 * 當月生日coupon處理
 *
 * @return  array   res                 -1 : 查無此coupon
 *                                      -2 : 目前沒有符合資格的會員要發送
 *                                      -3 : 會員coupon寫入失敗
 *                                       0 : coupon發送失敗
 *                                       1 : coupon發送成功
 *
 *                  message             回傳訊息
 */

    public function birthday_coupon()
    {
        $data = $this->data;

        /**
         * 定義初始資料
         *
         * member_coupon_data : 會員coupon資料
         * replace_data : 替換標籤資料
         * send_data : 傳送資訊
         *
        **/
        $member_coupon_data = array();
        $replace_data = array();
        $send_data = array();

        // 取得自動coupon(生日禮)資料
        $search_data = array('auro_coupon_code' => 'birthday');
        $coupon_res = $this->coupon_model->get_coupon_data($search_data);

        if($coupon_res['num_rows'] == 1) {
            // 紀錄自動coupon(生日禮)資料
            $coupon_data = $coupon_res['result_data'];

            $conform_birthday_coupon_res = $this->coupon_model->get_conform_birthday_coupon($coupon_data['id']);

            if($conform_birthday_coupon_res['num_rows'] > 0) {
                // 紀錄要發送的生日禮coupon會員資料
                $send_member_data = $conform_birthday_coupon_res['result_data'];

                // 取得該coupon的全部序號
                $search_data = array('coupon_id' => $coupon_data['id']);
                $coupon_code_res = $this->coupon_model->get_member_coupon_data($search_data);
                $coupon_code_data = $this->_arrange_coupon_code($coupon_code_res);

                foreach ($send_member_data as $key => $value) {
                    // 存在該coupon序號資料就依照取得的coupon序號來產生，反之直接產生並做紀錄
                    if(isset($coupon_code_data[$coupon_data['id']])) {
                        // 產生coupon序號
                        $coupon_code = $this->_produce_coupon_code($coupon_code_data[$coupon_data['id']]);
                    } else {
                        // 產生coupon序號
                        $coupon_code = $this->_produce_coupon_code();

                        $coupon_code_res[$coupon_data['id']] = array();
                    }

                    // 紀錄coupon序號，以防產生出重複序號
                    $coupon_code_data[$coupon_data['id']][] = $coupon_code;

                    // 紀錄
                    // 新增會員coupon
                    $member_coupon_data[] = array(
                        'member_id' => $value['id'],
                        'coupon_id' => $coupon_data['id'],
                        'topic' => $coupon_data['topic'],
                        'prefix_code' => $coupon_data['prefix_code'],
                        'code' => $coupon_code,
                        'full_code' => $coupon_data['prefix_code'].$coupon_code,
                        'achieve_price' => $coupon_data['achieve_price'],
                        'discount_price' => $coupon_data['discount_price'],
                        'get_date' => $this->now_date,
                        'start_date' => $this->now_date,
                        'end_date' => date('Y-m-d',strtotime("+ {$coupon_data['effect_day']} days", strtotime($this->now_date))),
                        'coupon_type' => $coupon_data['coupon_type'],
                        'discount_type' => $coupon_data['discount_type'],
                        'status' => 1,
                        'modifier' => $this->modifier,
                        'create_time' => $this->now_time,
                    );

                    // 整理會用到的替換標籤資料
                    $replace_data[] = array(
                        'name' => $value['member_name'],
                        'coupon' => $coupon_data['prefix_code'].$coupon_code,
                        'dateline' => $coupon_data['effect_day'],
                        'discount' => $coupon_data['discount_price']
                    );

                    // 整理傳送資訊
                    $send_data[] = array(
                        'email' => $value['email'],
                        'mobile' => $value['mobile'],
                        'email_subject' => $coupon_data['email_subject'],
                        'email_content' => $coupon_data['email_content'],
                        'sms_send_status' => $coupon_data['sms_send_status'],
                        'sms_content' => $coupon_data['sms_content']
                    );
                }

                // 寫入會員coupon
                $res = $this->coupon_model->write_member_coupon($member_coupon_data);

                // 寫入會員coupon成功就寄發訊息
                if($res['result']) {
                    // 寄送coupon
                    $this->_coupon_send($send_data, $replace_data);

                    $data = array(
                        'result' => 1,
                        'message' => '成功發送coupon'
                    );
                } else {
                    $data = array(
                        'result' => -999,
                        'message' =>'會員coupon寫入失敗'
                    );
                }
            } else {
                $data = array(
                    'result' => -2,
                    'message' =>"目前沒有符合{$coupon_data['topic']}資格的會員要發送"
                );
            }
        } else {
            $data = array(
                'result' => -1,
                'message' =>'查無此coupon'
            );
        }
        return $data;
    }

/**
 * 首購coupon處理
 *
 * @return  array   res                 -1 : 查無此coupon
 *                                      -2 : 目前沒有符合資格的會員要發送
 *                                      -3 : 會員coupon寫入失敗
 *                                       0 : coupon發送失敗
 *                                       1 : coupon發送成功
 *
 *                  message             回傳訊息
 */

    public function first_purchase_coupon()
    {
        $data = $this->data;

        /**
         * 定義初始資料
         *
         * member_coupon_data : 會員coupon資料
         * replace_data : 替換標籤資料
         * send_data : 傳送資訊
         *
        **/
        $member_coupon_data = array();
        $replace_data = array();
        $send_data = array();

        // 取得自動coupon(首購禮)資料
        $search_data = array('auro_coupon_code' => 'first_purchase');
        $coupon_res = $this->coupon_model->get_coupon_data($search_data);

        if($coupon_res['num_rows'] == 1) {
            // 紀錄自動coupon(首購禮)資料
            $coupon_data = $coupon_res['result_data'];

            $conform_first_purchase_coupon_res = $this->coupon_model->get_conform_first_purchase_coupon($coupon_data['id']);

            if($conform_first_purchase_coupon_res['num_rows'] > 0) {
                // 紀錄要發送的首購禮coupon會員資料
                $send_member_data = $conform_first_purchase_coupon_res['result_data'];

                // 取得該coupon的全部序號
                $search_data = array('coupon_id' => $coupon_data['id']);
                $coupon_code_res = $this->coupon_model->get_member_coupon_data($search_data);
                $coupon_code_data = $this->_arrange_coupon_code($coupon_code_res);

                foreach ($send_member_data as $key => $value) {
                    // 存在該coupon序號資料就依照取得的coupon序號來產生，反之直接產生並做紀錄
                    if(isset($coupon_code_data[$coupon_data['id']])) {
                        // 產生coupon序號
                        $coupon_code = $this->_produce_coupon_code($coupon_code_data[$coupon_data['id']]);
                    } else {
                        // 產生coupon序號
                        $coupon_code = $this->_produce_coupon_code();

                        $coupon_code_res[$coupon_data['id']] = array();
                    }

                    // 紀錄coupon序號，以防產生出重複序號
                    $coupon_code_data[$coupon_data['id']][] = $coupon_code;

                    // 新增會員coupon
                    $member_coupon_data[] = array(
                        'member_id' => $value['id'],
                        'coupon_id' => $coupon_data['id'],
                        'topic' => $coupon_data['topic'],
                        'prefix_code' => $coupon_data['prefix_code'],
                        'code' => $coupon_code,
                        'full_code' => $coupon_data['prefix_code'].$coupon_code,
                        'achieve_price' => $coupon_data['achieve_price'],
                        'discount_price' => $coupon_data['discount_price'],
                        'get_date' => $this->now_date,
                        'start_date' => $this->now_date,
                        'end_date' => date('Y-m-d',strtotime("+ {$coupon_data['effect_day']} days", strtotime($this->now_date))),
                        'coupon_type' => $coupon_data['coupon_type'],
                        'discount_type' => $coupon_data['discount_type'],
                        'status' => 1,
                        'modifier' => $this->modifier,
                        'create_time' => $this->now_time,
                    );

                    // 整理會用到的替換標籤資料
                    $replace_data[] = array(
                        'name' => $value['member_name'],
                        'coupon' => $coupon_data['prefix_code'].$coupon_code,
                        'dateline' => $coupon_data['effect_day'],
                        'discount' => $coupon_data['discount_price']
                    );

                    // 整理傳送資訊
                    $send_data[] = array(
                        'email' => $value['email'],
                        'mobile' => $value['mobile'],
                        'email_subject' => $coupon_data['email_subject'],
                        'email_content' => $coupon_data['email_content'],
                        'sms_send_status' => $coupon_data['sms_send_status'],
                        'sms_content' => $coupon_data['sms_content']
                    );
                }

                // 寫入會員coupon
                $res = $this->coupon_model->write_member_coupon($member_coupon_data);

                // 寫入會員coupon成功就寄發訊息
                if($res['result']) {
                    // 寄送coupon
                    $this->_coupon_send($send_data, $replace_data);

                    $data = array(
                        'result' => 1,
                        'message' => '成功發送coupon'
                    );
                } else {
                    $data = array(
                        'result' => -3,
                        'message' =>'會員coupon寫入失敗'
                    );
                }
            } else {
                $data = array(
                    'result' => -2,
                    'message' =>"目前沒有符合{$coupon_data['topic']}資格的會員要發送"
                );
            }
        } else {
            $data = array(
                'result' => -1,
                'message' =>'查無此coupon'
            );
        }
        return $data;
    }

// 手動coupon處理------------------------------------------------------------------------------------

/**
 * 取得手動coupon資料
 *
 * @param   string  $process_num    處理數量
 *
 * @return  array   res                 -1 : 目前無需要發送的coupon
 *                                      -2 : 新增會員coupon資料失敗
 *                                      -3 : 更新coupon資料失敗
 *                                       0 : coupon發送失敗
 *                                       1 : coupon發送成功
 *
 *                  message             回傳訊息
 */

    public function manual_coupon($process_num)
    {
        //
        $coupon_ids = array();

        // 取得尚未發送的會員資料
        $res = $this->coupon_model->get_conform_manual_coupon_data($process_num);

        if($res['num_rows'] > 0) {
            // 紀錄手動coupon資料
            $manual_coupon_data = $res['result_data'];

            // 整理要取得的coupon序號之ids集合
            foreach ($manual_coupon_data as $key => $value) {
                $coupon_ids[$value['coupon_id']] = $value['coupon_id'];
            }

            // 取得多coupon的全部序號
            $search_data = array('coupon_ids' => $coupon_ids);
            $coupon_code_res = $this->coupon_model->get_member_coupon_data($search_data);
            $coupon_code_data = $this->_arrange_coupon_code($coupon_code_res);

            foreach ($res['result_data'] as $key => $value) {
                // 存在該coupon序號資料就依照取得的coupon序號來產生，反之直接產生並做紀錄
                if(isset($coupon_code_data[$value['coupon_id']])) {
                    // 產生coupon序號
                    $coupon_code = $this->_produce_coupon_code($coupon_code_data[$value['coupon_id']]);
                } else {
                    // 產生coupon序號
                    $coupon_code = $this->_produce_coupon_code();

                    $coupon_code_res[$value['coupon_id']] = array();
                }

                // 紀錄coupon序號，以防產生出重複序號
                $coupon_code_data[$value['coupon_id']][] = $coupon_code;

                // 整理會員coupon資料
                $member_coupon_data[] = array(
                    'member_id' => $value['member_id'],
                    'coupon_id' => $value['coupon_id'],
                    'topic' => $value['topic'],
                    'prefix_code' => $value['prefix_code'],
                    'code' => $coupon_code,
                    'full_code' => $value['prefix_code'].$coupon_code,
                    'achieve_price' => $value['achieve_price'],
                    'discount_price' => $value['discount_price'],
                    'get_date' => $this->now_date,
                    'start_date' => $value['start_date'],
                    'end_date' => $value['end_date'],
                    'coupon_type' => $value['coupon_type'],
                    'discount_type' => $value['discount_type'],
                    'status' => 1,
                    'modifier' => $value['modifier'],
                    'create_time' => $this->now_time
                );

                // 整理會用到的替換標籤資料
                $replace_data[] = array(
                    'name' => $value['member_name'],
                    'coupon' => $value['prefix_code'].$coupon_code,
                    'dateline' => $value['start_date'].' ~ '.$value['end_date'],
                    'discount' => $value['discount_price']
                );

                // 整理傳送資訊
                $send_data[] = array(
                    'email' => $value['email'],
                    'mobile' => $value['mobile'],
                    'email_subject' => $value['email_subject'],
                    'email_content' => $value['email_content'],
                    'sms_send_status' => $value['sms_send_status'],
                    'sms_content' => $value['sms_content']
                );
            }

            // 開啟資料庫交易
            $this->db->trans_start();

            // 寫入會員coupon
            $res = $this->coupon_model->write_member_coupon($member_coupon_data);

            // 寫入會員coupon成功就開始判斷coupon的狀態更新
            if($res['result']) {
                // 批次更新會員coupon發送資料
                foreach ($member_coupon_data as $key => $value) {
                    $update_coupon_send_data = array(
                        'filed_data' => array(
                            'is_send'   => 1,
                            'send_time' => $this->now_time
                        ),
                        'cond' => array(
                            'coupon_id'  => $value['coupon_id'],
                            'member_id' => $value['member_id']
                        )
                    );

                    $this->common->command('update','coupon_send_list', $update_coupon_send_data);
                }

                // 取得手動coupon發送資料
                $res = $this->coupon_model->get_manual_coupon_send_data();

                if($res['num_rows'] > 0) {
                    foreach ($res['result_data'] as $key => $value) {
                        // 要發送coupon的會員數大於已發送coupon的會員數的話發送狀態設為發送中，反之為已發送
                        if($value['send_num'] > $value['member_coupon_num']) {
                            $coupon_is_send = 1;
                        } elseif($value['send_num'] == $value['member_coupon_num']) {
                            $coupon_is_send = 2;
                        }

                        // 整理coupon更新資料
                        $coupon_data[] = array(
                            'id' => $value['coupon_id'],
                            'is_send' => $coupon_is_send,
                            'modify_time' => $this->now_time
                        );
                    }

                    // 更新coupon資料
                    $res = $this->coupon_model->update_coupon_data($coupon_data, 'id');
                }

                $this->db->trans_complete();

                // 更新coupon發送狀態成功就寄發訊息
                if($this->db->trans_status()) {
                    $this->_coupon_send($send_data, $replace_data);

                    $data = array(
                        'result' => 1,
                        'message' =>'成功發送coupon'
                    );
                } else {
                    $data = array(
                        'result' => -3,
                        'message' =>'更新coupon資料失敗'
                    );
                }
            } else {
                $data = array(
                    'result' => -2,
                    'message' =>'新增會員coupon資料失敗'
                );
            }
        } else {
            $data = array(
                'result' => -1,
                'message' =>'目前無需要發送的coupon'
            );
        }

        return $data;
    }

// 通用coupon處理------------------------------------------------------------------------------------

/**
 * 取得通用coupon資料
 *
 * @param   int     $member_id      會員ID
 * @param   string  $coupon_code    coupon 代碼
 * @param   int     $orders_price   訂單金額
 *
 * @return  array   res                 -1 : 此通用coupon已達使用上限
 *                                       0 : 查無此通用coupon
 *                                       1 : 成功取得通用coupon
 *
 *                  message             回傳訊息
 */
    public function common_coupon($member_id, $coupon_code, $orders_price)
    {
        // 取得通用coupon資料
        $coupon_res = $this->coupon_model->get_common_coupon_data($coupon_code, $orders_price);

        if($coupon_res['num_rows'] == 1) {
            // 紀錄通用coupon資料
            $coupon_data = $coupon_res['result_data'];

            // 取得通用coupon已使用幾次
            $coupon_used_num = $this->coupon_model->get_common_coupon_num($member_id, $coupon_data['id']);

            if($coupon_data['use_num'] > $coupon_used_num) {
                $data = array(
                    'result' => 1,
                    'result_data' => $coupon_data,
                    'message' =>'成功取得通用coupon'
                );
            } else {
                $data = array(
                    'result' => -1,
                    'message' =>'此通用coupon已達使用上限'
                );
            }
        } else {
            $data = array(
                'result' => 0,
                'message' =>'查無此通用coupon'
            );
        }

        return $data;
    }

// 共用function------------------------------------------------------------------------------------

/**
 * 使用coupon
 *
 * @param   int     $member_id      會員ID
 * @param   int     $coupon_id      coupon ID
 * @param   int     $orders_id      訂單金額
 * @param   int     $orders_price   訂單金額
 * @param   string  $coupon_code    coupon 代碼
 * @param   int     $coupon_type    coupon 類型
 *
 * @return  array   res                 -1 : 查無此coupon
 *                                       0 : 寫入使用coupon失敗
 *                                       1 : 寫入使用coupon成功
 *
 *                  message             回傳訊息
 */
    public function use_coupon($member_id, $coupon_id, $orders_id, $orders_price, $coupon_code='', $coupon_type='')
    {
        switch ($coupon_type) {
            // 通用coupon
            case 'common_coupon':
                // 取得要使用的coupon資料
                $coupon_res = $this->common_coupon($member_id, $coupon_code, $orders_price);

                if($coupon_res['result']) {
                    // 紀錄coupon資料
                    $coupon_data = $coupon_res['result_data'];

                    $res = $this->coupon_model->write_use_common_coupon($coupon_data['id'], $member_id, $orders_id, $orders_price);

                    if($res['result']) {
                        $data = array(
                            'result' => 1,
                            'member_coupon_id' => $res['member_coupon_id'],
                            'member_coupon_code' => $res['fixed_code'],
                            'message' =>'寫入使用coupon成功'
                        );
                    } else {
                        $data = array(
                            'result' => 0,
                            'message' =>'寫入使用coupon失敗'
                        );
                    }
                } else {
                    $data = array(
                        'result' => -1,
                        'message' =>'查無此coupon'
                    );
                }
                break;

            // 自動coupon、手動coupon
            default:
                // 取得要使用的coupon資料
                $search_data = array(
                    'member_id' => $member_id,
                    'member_coupon_id' => $coupon_id,
                    'achieve_price' => $orders_price,
                    'use_status' => 0
                );
                $coupon_res = $this->coupon_model->get_member_coupon_data($search_data, 'SINGLE');

                if($coupon_res['num_rows'] == 1) {
                    // 紀錄coupon資料
                    $coupon_data = $coupon_res['result_data'];

                    $res = $this->coupon_model->write_use_coupon($coupon_data['id'], $orders_id);

                    if($res['result']) {
                        $data = array(
                            'result' => 1,
                            'member_coupon_id' => $coupon_data['id'],
                            'member_coupon_code' => $coupon_data['full_code'],
                            'message' =>'寫入使用coupon成功'
                        );
                    } else {
                        $data = array(
                            'result' => 0,
                            'message' =>'寫入使用coupon失敗'
                        );
                    }
                } else {
                    $data = array(
                        'result' => -1,
                        'message' =>'查無此coupon'
                    );
                }
                break;
        }

        return $data;
    }

/**
 * 退回coupon
 *
 * @param   int     $orders_id          訂單ID
 * @param   int     $member_coupon_id   會員coupon ID
 *
 * @return  array   res                 -1 : 查無要退回的coupon資料
 *                                       0 : 退回使用coupon失敗
 *                                       1 : 退回使用coupon成功
 *
 *                  message             回傳訊息
 */
    public function return_coupon($orders_id, $member_coupon_id)
    {
        // 取得coupon資料
        $search_data = array('member_coupon_id' => $member_coupon_id);
        $res = $this->coupon_model->get_member_coupon_data($search_data, 'SINGLE');

        if($res['num_rows'] == 1) {
            $member_coupon_data = $res['result_data'];

            $res = $this->coupon_model->return_use_coupon($orders_id, $member_coupon_data['coupon_id']);

            if($res['result']) {
                $data = array(
                    'result' => 1,
                    'message' =>'退回使用coupon成功'
                );
            } else {
                $data = array(
                    'result' => 0,
                    'message' =>'退回使用coupon失敗'
                );
            }
        } else {
            $data = array(
                'result' => -1,
                'message' =>'查無要退回的coupon資料'
            );
        }

        return $data;
    }

// 以下定義共用方法-----------------------------------------------------------------------------------------------------------

/**
 * 整理coupon序號
 *
 * @param   array     $coupon_code_data          coupon codes
 * @return  array
 */

    private function _arrange_coupon_code($coupon_code_data)
    {
        if($coupon_code_data['num_rows'] > 0) {
            foreach ($coupon_code_data['result_data'] as $key => $value) {
                $coupon_code_data[$value['coupon_id']][] = $value['code'];
            }
        }

        return $coupon_code_data;
    }

/**
 * 產生coupon序號
 *
 * @param   int     $coupon_code_data          coupon code資料
 * @return  string
 */

    private function _produce_coupon_code($coupon_code_data=array())
    {
        // 取得Coupon序號:8碼
        $rand_number = mt_rand(0, date('U'));
        $rand_code = str_pad(substr($rand_number, 0, $this->code_num), 8, 0, STR_PAD_LEFT);

        $num_rows = count($coupon_code_data);

        if($num_rows > 0) {
            foreach ($coupon_code_data as $key => $value) {
                $coupon_data[$value] = 1;
            }

            // 做coupon序號重複驗證
            $rand_code = $this->_coupon_code_verify($coupon_data, $rand_code);
        }

        return $rand_code;
    }

/**
 * coupon序號重複驗證
 *
 * @param   array   $coupon_data    coupon序號資料
 * @param   string  $rand_code      隨機8碼coupon序號
 * @return  array
 */

    private function _coupon_code_verify($coupon_data, $rand_code)
    {
        // 有存在此coupon序號就一直取到不存在的序號為止
        if(isset($coupon_data[$rand_code])) {
            // 取得Coupon序號:8碼
            $rand_number = mt_rand(0, date('U'));
            $rand_code = str_pad(substr($rand_number, 0, $this->code_num), $this->code_num, 0, STR_PAD_LEFT);

            return $this->_coupon_code_verify($coupon_data, $rand_code);
        } else {
            return $rand_code;
        }
    }

/**
 * coupon發送
 *
 * @param   array  $send_data          傳送資料
 *                      $email               E-mail
 *                      $mobile              手機
 *                      $email_subject       信件主旨
 *                      $email_content       信件內容
 *                      $sms_content         簡訊內容
 * @param   array  $replace_data       替換資料
 *                      $name               會員名稱
 *                      $coupon:Coupon      Coupon序號
 *                      $dateline           使用期限
 *                      $discount           折扣
 * @return  array
 */

    private function _coupon_send($send_data, $replace_data)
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
            $new_email_content = str_replace('[coupon]', $replace_data[$key]['coupon'], $new_email_content);
            $new_email_content = str_replace('[dateline]', $replace_data[$key]['dateline'], $new_email_content);
            $new_email_content = str_replace('[discount]', $replace_data[$key]['discount'], $new_email_content);

            // 寄送郵件
            $this->phpemailer->send_mail($value['email'], $value['email_subject'], $new_email_content,'html');

            // 簡訊內容不為空值就發簡訊
            if($value['sms_send_status'] == 1 AND $value['mobile'] != '') {
                $new_sms_content = $value['sms_content'];

                // 替換簡訊標籤
                $new_sms_content = str_replace('[name]', $replace_data[$key]['name'], $new_sms_content);
                $new_sms_content = str_replace('[coupon]', $replace_data[$key]['coupon'], $new_sms_content);
                $new_sms_content = str_replace('[dateline]', $replace_data[$key]['dateline'], $new_sms_content);
                $new_sms_content = str_replace('[discount]', $replace_data[$key]['discount'], $new_sms_content);

                $this->load->library('sms/sms_hk');
                $this->sms_hk->send($value['mobile'],'',$new_sms_content);
            }
        }

    }
}

?>