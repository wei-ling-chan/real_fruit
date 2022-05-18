<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * Coupon資料庫處理
 *
 * @package     CodeIgniter
 * @subpackage  model
 * @category    model
 * @author      沐奇資訊
 */

class Coupon_model extends CI_Model
{
    protected $code_num = 8;                // 定義coupon序號長度

    function __construct()
    {
        // 呼叫模型(Model)的建構函數
        parent::__construct();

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
        $this->data = array('res' => 0, 'message' => '');
    }

// 自動coupon處理------------------------------------------------------------------------------------

/**
 * 取得符合生日coupon條件的會員
 *
 * @param   array   $search_data        搜尋資料
 * @return  array
 */

    public function get_conform_birthday_coupon($coupon_id)
    {
        // 定義基本資料
        $birthday_month = date('m');                // 當月生日
        $start_date = date('Y-01-01');              // 年初
        $end_date = date('Y-12-31');                // 年尾

        // 取得當月生日但今年未取得當月生日coupon的會員資料
        $sql = "SELECT member_conform_birthday.*
                FROM (
                    SELECT id, member_name, email, mobile, date_format(birthday, '%m') AS birthday_month
                    FROM member_list AS member_list
                    WHERE not EXISTS(
                        SELECT member_coupon.member_id
                        FROM coupon AS coupon
                            INNER JOIN member_coupon AS member_coupon ON coupon.id = member_coupon.coupon_id
                        WHERE member_list.id = member_coupon.member_id AND coupon.id = {$coupon_id} AND coupon.status = 1 AND
                              member_coupon.get_date BETWEEN '{$start_date}' AND '{$end_date}'
                    ) AND member_list.status = 1
                ) member_conform_birthday
                WHERE birthday_month = ? ";
        $filter_data = array($birthday_month);

        $res = $this->common->get_data($sql, $filter_data);

        return $res;
    }

/**
 * 取得符合首購coupon條件的會員
 *
 * @param   array   $search_data        搜尋資料
 * @return  array
 */
    public function get_conform_first_purchase_coupon($coupon_id)
    {
        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        // 取得有建立訂單但尚未取得首購coupon的會員資料
        $sql = "SELECT member_list.id, member_list.member_name, member_list.email, member_list.mobile, orders.first_orders_date
                FROM (
                    SELECT member_id, min(orders_date) AS first_orders_date
                    FROM orders
                    WHERE orders_status = 3
                    GROUP BY member_id
                ) AS orders
                    LEFT JOIN member_analysis_temporary AS member_list ON orders.member_id = member_list.id
                WHERE NOT EXISTS (
                    SELECT member_coupon.member_id
                    FROM coupon AS coupon
                        INNER JOIN member_coupon AS member_coupon ON coupon.id = member_coupon.coupon_id
                    WHERE orders.member_id = member_coupon.member_id AND coupon.id = {$coupon_id} AND coupon.status = 1
                ) AND member_list.status = 1";
        $filter_data = array();
        $res = $this->common->get_data($sql, $filter_data);

        return $res;
    }

// 手動coupon處理------------------------------------------------------------------------------------

/**
 * 取得符合條件手動coupon資料
 *
 * @param   int     $process_num        處理數量
 * @return  array
 */

    public function get_conform_manual_coupon_data($process_num)
    {
        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        // 取得尚未發送的會員資料
        $sql = "SELECT coupon_send_list.coupon_id, coupon_send_list.member_id, coupon.topic, coupon.prefix_code,
                       coupon.achieve_price, coupon.discount_price, coupon.start_date, coupon.end_date,
                       coupon.email_subject, coupon.email_content, coupon.sms_send_status,
                       coupon.sms_content, coupon.coupon_type, coupon.discount_type, coupon.modifier, coupon.is_send,
                       member_list.member_name, member_list.email, member_list.mobile
                FROM coupon AS coupon
                    LEFT JOIN coupon_send_list AS coupon_send_list ON coupon.id = coupon_send_list.coupon_id
                    LEFT JOIN member_coupon AS member_coupon ON coupon.id = member_coupon.coupon_id AND coupon_send_list.member_id = member_coupon.member_id
                    RIGHT JOIN member_analysis_temporary AS member_list ON coupon_send_list.member_id = member_list.id
                WHERE coupon.send_time <= '{$this->now_time}' AND coupon.is_send < 2 AND member_coupon.member_id IS NULL AND
                      coupon.coupon_type = 2 AND coupon.status = 1 ORDER BY coupon.send_time LIMIT 0, {$process_num} ";
        $filter_data = array();
        $res = $this->common->get_data($sql, $filter_data);

        // 整理資料
        foreach ($res['result_data'] as $key => $value) {
            // 整理門檻金額與折扣
            $value['achieve_price']+= 0;
            $value['discount_price']+= 0;

            // 格式化門檻金額與折扣
            $value['achieve_price_format'] = number_format($value['achieve_price']);
            $value['discount_price_format'] = number_format($value['discount_price']);

            $res['result_data'][$key] = $value;
        }

        return $res;
    }

/**
 * 取得手動coupon發送資料
 *
 * @return  array
 */

    public function get_manual_coupon_send_data()
    {
        // 取得coupon發信會員數量與已發數量
        $sql = "SELECT coupon.id AS coupon_id, coupon_send_list.send_num, member_coupon.member_coupon_num
                FROM coupon AS coupon
                    LEFT JOIN (
                        SELECT coupon_id, COUNT(member_id) AS send_num
                        FROM coupon_send_list
                        GROUP BY coupon_id
                    ) AS coupon_send_list ON coupon.id = coupon_send_list.coupon_id
                    LEFT JOIN (
                        SELECT coupon_id,COUNT(member_id) AS member_coupon_num
                        FROM member_coupon
                        GROUP BY coupon_id
                    ) AS member_coupon ON coupon.id = member_coupon.coupon_id
                WHERE coupon.send_time <= '{$this->now_time}' AND is_send < 2 AND
                      coupon.coupon_type = 2 AND coupon.status = 1
                GROUP BY coupon.id
                ORDER BY coupon.send_time ";
        $filter_data = array();
        $res = $this->common->get_data($sql);

        return $res;
    }

// 通用coupon處理------------------------------------------------------------------------------------

/**
 * 取得通用coupon資料
 *
 * @param   string  $coupon_code        通用coupon code
 * @param   int     $order_price        訂單金額
 * @return  array
 */

    public function get_common_coupon_data($coupon_code, $order_price)
    {
        $sql = "SELECT id, topic, fixed_code, achieve_price, discount_price, discount_type, use_num,
                       end_date, DATE_FORMAT(end_date, '%Y/%m/%d') AS end_date_format
                FROM coupon
                WHERE fixed_code = ? AND start_date <= '{$this->now_date}' AND end_date >= '{$this->now_date}' AND
                      achieve_price <= ? AND status = 1 AND coupon_type = 3 ";
        $filter_data = array($coupon_code, $order_price);
        $res = $this->common->get_data($sql, $filter_data, 'SINGEL');

        // 整理資料
        if($res['num_rows'] == 1) {
            // 整理門檻金額與折扣
            $res['result_data']['achieve_price']+= 0;
            $res['result_data']['discount_price']+= 0;

            // 格式化門檻金額與折扣
            $res['result_data']['achieve_price_format'] = number_format($res['result_data']['achieve_price']);
            $res['result_data']['discount_price_format'] = number_format($res['result_data']['discount_price']);

            // 定義折扣內容
            if($res['result_data']['discount_type'] == 1) {
                //$res['result_data']['discount_content'] = ((is_int(intval($res['result_data']['discount_price'] / 10))) ? substr($res['result_data']['discount_price'],0, 1) : $res['result_data']['discount_price']).'折';
                $discount_value = 100 - $res['result_data']['discount_price'];
                $res['result_data']['discount_content'] = "{$discount_value}% OFF";
            } else {
                $res['result_data']['discount_content'] = $res['result_data']['discount_price_format'];
            }
        }

        return $res;
    }

/**
 * 取得當前可用通用coupon資料
 *
 * @param   string  $coupon_code        通用coupon code
 * @param   int     $order_price        訂單金額
 * @return  array
 */

    public function get_available_common_coupon_data($search_data, $type='MULTIPLE')
    {
        $sql = "SELECT coupon.id, coupon.topic, coupon.fixed_code, coupon.achieve_price, coupon.discount_price, coupon.discount_type, coupon.use_num,
                       coupon.end_date, DATE_FORMAT(coupon.end_date, '%Y/%m/%d') AS end_date_format,
                       (coupon.use_num - IFNULL(COUNT(member_coupon.id), 0)) AS available_use_num,
                       IF(coupon.use_num > IFNULL(COUNT(member_coupon.id), 0), 1, 0) AS is_available_status
                FROM coupon
                    LEFT JOIN member_coupon AS member_coupon ON coupon.id = member_coupon.coupon_id
                WHERE coupon.start_date <= '{$this->now_date}' AND coupon.end_date >= '{$this->now_date}' AND
                      coupon.status = 1 AND coupon.coupon_type = 3 ";
        $filter_data = array();

        // coupon ID搜尋
        if(isset($search_data['coupon_id']) AND $search_data['coupon_id'] !== '') {
            $sql.= "AND coupon.id = ? ";
            $filter_data[] = $search_data['coupon_id'];
        }

        // 會員coupon ID搜尋
        if(isset($search_data['member_coupon_id']) AND $search_data['member_coupon_id'] !== '') {
            $sql.= "AND member_coupon.id = ? ";
            $filter_data[] = $search_data['member_coupon_id'];
        }

        // Coupon固定代碼搜尋
        if(isset($search_data['fixed_code']) AND $search_data['fixed_code'] !== '') {
            $sql.= "AND member_coupon.fixed_code = ? ";
            $filter_data[] = $search_data['fixed_code'];
        }

        $sql.= 'GROUP BY coupon.id ORDER BY coupon.start_date ASC ';

        $res = $this->common->get_data($sql, $filter_data, $type);

        // 整理資料
        if($res['num_rows'] == 1) {
             // 根據傳回類型整理資料
            if($type == 'MULTIPLE') {
                foreach ($res['result_data'] as $key => $value) {
                    // 整理門檻金額與折扣
                    $value['achieve_price']+= 0;
                    $value['discount_price']+= 0;

                    // 格式化門檻金額與折扣
                    $value['achieve_price_format'] = number_format($value['achieve_price']);
                    $value['discount_price_format'] = number_format($value['discount_price']);

                    // 定義折扣內容
                    if($value['discount_type'] == 1) {
                        //$value['discount_content'] = ((is_int(intval($value['discount_price'] / 10))) ? substr($value['discount_price'],0, 1) : $value['discount_price']).'折';
                        $discount_value = 100 - $value['discount_price'];
                        $value['discount_content'] = "{$discount_value}% OFF";
                    } else {
                        $value['discount_content'] = $value['discount_price_format'];
                    }

                    $res['result_data'][$key] = $value;
                }
            } else {
                // 整理門檻金額與折扣
                $res['result_data']['achieve_price']+= 0;
                $res['result_data']['discount_price']+= 0;

                // 格式化門檻金額與折扣
                $res['result_data']['achieve_price_format'] = number_format($res['result_data']['achieve_price']);
                $res['result_data']['discount_price_format'] = number_format($res['result_data']['discount_price']);

                // 定義折扣內容
                if($res['result_data']['discount_type'] == 1) {
                    //$res['result_data']['discount_content'] = ((is_int(intval($res['result_data']['discount_price'] / 10))) ? substr($res['result_data']['discount_price'],0, 1) : $res['result_data']['discount_price']).'折';
                    $discount_value = 100 - $res['result_data']['discount_price'];
                    $res['result_data']['discount_content'] = "{$discount_value}% OFF";
                } else {
                    $res['result_data']['discount_content'] = $res['result_data']['discount_price_format'];
                }
            }
        }

        return $res;
    }

/**
 * 取得通用coupon使用次數資料
 *
 * @param   int     $member_id              會員id
 * @param   int     $coupon_id              coupon id
 * @return  array
 */

    public function get_common_coupon_num($member_id, $coupon_id)
    {
        $sql = "SELECT IFNULL(COUNT(member_coupon.id), 0) AS num
                FROM coupon AS coupon
                    LEFT JOIN member_coupon AS member_coupon ON coupon.id = member_coupon.coupon_id
                WHERE member_coupon.member_id = ? AND member_coupon.coupon_id = ? AND coupon.status = 1 AND
                      member_coupon.use_status = 1 ";
        $filter_data = array($member_id, $coupon_id);

        $res = $this->common->get_data($sql, $filter_data, 'SINGEL');

        return $res['result_data']['num'];
    }

/**
 * 寫入通用coupon使用記錄
 *
 * @param   int $coupon_id     活動coupon id
 * @param   int $member_id              會員id
 * @param   int $orders_id              訂單id
 * @param   int $order_price            訂單金額
 * @return  array
 */

    public function write_use_common_coupon($coupon_id, $member_id, $orders_id, $order_price)
    {
        $data = $this->data;

        // 取得該coupon的全部序號
        $search_data = array('id' => $coupon_id);
        $coupon_res = $this->get_coupon_data($coupon_id);

        if($coupon_res['num_rows'] > 0) {
            $coupon_data = $coupon_res['result_data'];

            // 取得當前使用該coupun次數
            $coupon_use_num = $this->get_common_coupon_num($member_id, $coupon_id);

            if($coupon_data['use_num'] > $coupon_use_num) {
                $member_coupon_data = array(
                    'member_id' => $member_id,
                    'coupon_id' => $coupon_id,
                    'code' => $coupon_data['fixed_code'],
                    'achieve_price' => $coupon_data['achieve_price'],
                    'discount_price' => ($coupon_data['discount_type'] == 1) ? $coupon_data['discount_price'] : floor($order_price -  ($order_price * ($coupon_data['discount_price'] / 100))),
                    'get_date' => $this->now_date,
                    'start_date' => $coupon_data['start_date'],
                    'end_date' => $coupon_data['end_date'],
                    'use_status' => 1,
                    'use_date' => $this->now_date,
                    'orders_id' => $orders_id,
                    'status' => 1,
                    'modifier' => $this->modifier,
                    'create_time' => $this->now_time,
                );

                // 新增資料
                $data = array(
                    'filed_data' => $member_coupon_data,
                    'cond' => array()
                );

                $res = $this->common->command('insert', 'member_coupon', $data);

                $data['res'] = $res['result'];

                if($res['result']) {
                    // 紀錄coupon id
                    $data['member_coupon_id'] = $res['value'];

                    // 紀錄coupon代碼
                    $data['code'] = $member_coupon_data['code'];

                    $data['message'] = '成功寫入會員coupon';
                } else {
                    $data['message'] = '失敗寫入會員coupon';
                }
            } else {
                $data['res'] = 0;
                $data['message'] = '此通用coupon已達使用上限，不可使用';
            }
        } else {
            $data['res'] = 0;
            $data['message'] = '查無此coupon資料';
        }

        return $data;
    }

// 共用function------------------------------------------------------------------------------------

/**
 * 取得coupon資料
 *
 * @param   array   $search_data        搜尋資料
 * @return  array
 */

    public function get_coupon_data($search_data)
    {
        $sql = "SELECT * FROM coupon WHERE status = 1 ";
        $filter_data = array();

        // ID搜尋
        if(isset($search_data['id']) AND $search_data['id'] !== '') {
            $sql.= "AND id = ? ";
            $filter_data[] = $search_data['id'];
        }

        // 自動coupon代碼搜尋
        if(isset($search_data['auro_coupon_code']) AND $search_data['auro_coupon_code'] !== '') {
            $sql.= "AND auro_coupon_code = ? ";
            $filter_data[] = $search_data['auro_coupon_code'];
        }

        // 序號前綴搜尋
        if(isset($search_data['prefix_code']) AND $search_data['prefix_code'] !== '') {
            $sql.= "AND prefix_code = ? ";
            $filter_data[] = $search_data['prefix_code'];
        }

        // 固定代碼(活動coupon使用)搜尋
        if(isset($search_data['fixed_code']) AND $search_data['fixed_code'] !== '') {
            $sql.= "AND fixed_code = ? ";
            $filter_data[] = $search_data['fixed_code'];
        }

        $res = $this->common->get_data($sql, $filter_data, 'SINGEL');

        // 整理資料
        if($res['num_rows'] == 1) {
            // 整理門檻金額與折扣
            $res['result_data']['achieve_price']+= 0;
            $res['result_data']['discount_price']+= 0;

            // 格式化門檻金額與折扣
            $res['result_data']['achieve_price_format'] = number_format($res['result_data']['achieve_price']);
            $res['result_data']['discount_price_format'] = number_format($res['result_data']['discount_price']);
        }

        return $res;
    }

/**
 * 取得member_coupon資料
 *
 * @param   array       $search_data        搜尋資料
 * @param   string      $type               傳回類型，MULTIPLE(預設):多筆，SINGLE:單一筆
 * @return  array
 */

    public function get_member_coupon_data($search_data, $type='MULTIPLE')
    {
        /**
         * SQL說明
         *
         * 特殊SELECT說明 :
         *
         * use_status: 根據各項條件定義出新的狀態，2: 已逾期
         *
        **/
        $sql = "SELECT member_coupon.*,
                       (
                            CASE
                                WHEN member_coupon.end_date <= CURDATE() THEN 2
                                ELSE member_coupon.use_status
                            END
                       ) AS use_status
                FROM coupon AS coupon
                    LEFT JOIN member_coupon AS member_coupon ON coupon.id = member_coupon.coupon_id
                WHERE coupon.status = 1 AND member_coupon.status = 1 ";
        $filter_data = array();

        // coupon ID搜尋
        if(isset($search_data['coupon_id']) AND $search_data['coupon_id'] !== '') {
            $sql.= "AND coupon.id = ? ";
            $filter_data[] = $search_data['coupon_id'];
        }

        // coupon IDs搜尋
        if(isset($search_data['coupon_ids']) AND $search_data['coupon_ids'] !== '') {
            $sql.= "AND coupon.id IN ? ";
            $filter_data[] = $search_data['coupon_ids'];
        }

        // 會員coupon ID搜尋
        if(isset($search_data['member_coupon_id']) AND $search_data['member_coupon_id'] !== '') {
            $sql.= "AND member_coupon.id = ? ";
            $filter_data[] = $search_data['member_coupon_id'];
        }

        // 會員ID搜尋
        if(isset($search_data['member_id']) AND $search_data['member_id'] !== '') {
            $sql.= "AND member_coupon.member_id = ? ";
            $filter_data[] = $search_data['member_id'];
        }

        // 訂單ID搜尋
        if(isset($search_data['orders_id']) AND $search_data['orders_id'] !== '') {
            $sql.= "AND member_coupon.orders_id = ? ";
            $filter_data[] = $search_data['orders_id'];
        }

        // Coupon號碼搜尋
        if(isset($search_data['coupon_code']) AND $search_data['coupon_code'] !== '') {
            $sql.= "AND member_coupon.full_code = ? ";
            $filter_data[] = $search_data['code'];
        }

        // 門檻金額搜尋
        if(isset($search_data['achieve_price']) AND $search_data['achieve_price'] !== '') {
            $sql.= "AND member_coupon.achieve_price <= ? ";
            $filter_data[] = $search_data['achieve_price'];
        }

        // coupon類型搜尋(1:自動coupon、2:手動coupon、3:通用coupon)
        if(isset($search_data['coupon_type']) AND $search_data['coupon_type'] !== '') {
            $sql.= "AND member_coupon.coupon_type = ? ";
            $filter_data[] = $search_data['coupon_type'];
        }

        // 使用狀態搜尋(0未使用、1:已使用)
        if(isset($search_data['use_status']) AND $search_data['use_status'] !== '') {
            $sql.= "AND member_coupon.use_status = ? ";
            $filter_data[] = $search_data['use_status'];
        }

        $res = $this->common->get_data($sql, $filter_data, $type);

        if($res['num_rows'] > 0) {
            // 根據傳回類型整理資料
            if($type == 'MULTIPLE') {
                foreach ($res['result_data'] as $key => $value) {
                    // 整理門檻金額與折扣
                    $value['achieve_price']+= 0;
                    $value['discount_price']+= 0;

                    // 格式化門檻金額與折扣
                    $value['achieve_price_format'] = number_format($value['achieve_price']);
                    $value['discount_price_format'] = number_format($value['discount_price']);

                    $res['result_data'][$key] = $value;
                }
            } else {
                // 整理門檻金額與折扣
                $res['result_data']['achieve_price']+= 0;
                $res['result_data']['discount_price']+= 0;

                // 格式化門檻金額與折扣
                $res['result_data']['achieve_price_format'] = number_format($res['result_data']['achieve_price']);
                $res['result_data']['discount_price_format'] = number_format($res['result_data']['discount_price']);
            }
        }

        return $res;
    }

/**
 * 取得當前可用coupon資料
 *
 * @param   int         $member_id          會員 id
 * @param   array       $search_data        搜尋資料
 * @param   string      $type               傳回類型，MULTIPLE(預設):多筆，SINGLE:單一筆
 * @return  array
 */

    public function get_available_coupon($member_id, $search_data, $type='MULTIPLE')
    {
        /** SQL說明
         *
         * 第一張表 : 查詢非活動coupon且未使用的coupon
         * 第二張表 : 查詢活動coupon且使用次數未達上限
         *
        **/
        $sql = "SELECT * FROM (
                    SELECT member_coupon.id, coupon.topic, member_coupon.full_code AS coupon_code, member_coupon.end_date,
                           DATE_FORMAT(member_coupon.end_date, '%Y/%m/%d') AS end_date_format,
                           member_coupon.achieve_price, member_coupon.discount_price,
                           member_coupon.coupon_type,  member_coupon.discount_type, IFNULL(coupon.use_num, 0) AS use_num,
                           0 AS used_num
                    FROM coupon AS coupon
                        LEFT JOIN member_coupon AS member_coupon ON coupon.id = member_coupon.coupon_id
                    WHERE member_coupon.member_id = ? AND
                          member_coupon.start_date <= '{$this->now_date}' AND member_coupon.end_date >= '{$this->now_date}' AND
                          coupon.status = 1 AND member_coupon.status = 1 AND member_coupon.use_status = 0 AND
                          member_coupon.coupon_type <= 2

                    UNION ALL

                    SELECT member_coupon.id, coupon.topic, member_coupon.full_code AS coupon_code, member_coupon.end_date,
                           DATE_FORMAT(member_coupon.end_date, '%Y/%m/%d') AS end_date_format,
                           member_coupon.achieve_price, member_coupon.discount_price,
                           member_coupon.coupon_type, member_coupon.discount_type, coupon.use_num,
                           COUNT(member_coupon.id) AS used_num
                    FROM coupon AS coupon
                        LEFT JOIN member_coupon AS member_coupon ON coupon.id = member_coupon.coupon_id
                    WHERE member_coupon.member_id = ? AND
                          member_coupon.start_date <= '{$this->now_date}' AND member_coupon.end_date >= '{$this->now_date}' AND
                          member_coupon.status = 1 AND member_coupon.status = 1 AND member_coupon.coupon_type = 3
                    GROUP BY member_coupon.id HAVING coupon.use_num > used_num
                ) AS available_coupon
                WHERE 1 ";

        $filter_data = array($member_id, $member_id);

        // coupon ID搜尋
        if(isset($search_data['coupon_id']) AND $search_data['coupon_id'] !== '') {
            $sql.= "AND coupon.id = ? ";
            $filter_data[] = $search_data['coupon_id'];
        }

        // 會員coupon ID搜尋
        if(isset($search_data['member_coupon_id']) AND $search_data['member_coupon_id'] !== '') {
            $sql.= "AND member_coupon.id = ? ";
            $filter_data[] = $search_data['member_coupon_id'];
        }

        // Coupon號碼搜尋
        if(isset($search_data['code']) AND $search_data['code'] !== '') {
            $sql.= "AND member_coupon.code = ? ";
            $filter_data[] = $search_data['code'];
        }

        $res = $this->common->get_data($sql, $filter_data, $type);

        if($res['num_rows'] > 0) {
            // 根據傳回類型整理資料
            if($type == 'MULTIPLE') {
                foreach ($res['result_data'] as $key => $value) {
                    // 整理門檻金額與折扣
                    $value['achieve_price']+= 0;
                    $value['discount_price']+= 0;

                    // 格式化門檻金額與折扣
                    $value['achieve_price_format'] = number_format($value['achieve_price']);
                    $value['discount_price_format'] = number_format($value['discount_price']);

                    // 定義折扣內容
                    if($value['discount_type'] == 1) {
                        //$value['discount_content'] = ((is_int(intval($value['discount_price'] / 10))) ? substr($value['discount_price'],0, 1) : $value['discount_price']).'折';
                        $discount_value = 100 - $value['discount_price'];
                        $value['discount_content'] = "{$discount_value}% OFF";
                    } else {
                        $value['discount_content'] = $value['discount_price_format'];
                    }

                    $res['result_data'][$key] = $value;
                }
            } else {
                // 整理門檻金額與折扣
                $res['result_data']['achieve_price']+= 0;
                $res['result_data']['discount_price']+= 0;

                // 格式化門檻金額與折扣
                $res['result_data']['achieve_price_format'] = number_format($value['achieve_price']);
                $res['result_data']['discount_price_format'] = number_format($value['discount_price']);

                // 定義折扣內容
                if($res['result_data']['discount_type'] == 1) {
                    //$res['result_data']['discount_content'] = ((is_int(intval($res['result_data']['discount_price'] / 10))) ? substr($res['result_data']['discount_price'],0, 1) : $res['result_data']['discount_price']).'折';
                    $discount_value = 100 - $res['result_data']['discount_price'];
                    $res['result_data']['discount_content'] = "{$discount_value}% OFF";
                } else {
                    $res['result_data']['discount_content'] = $res['result_data']['discount_price_format'];
                }
            }
        }

        return $res;
    }

/**
 * 會員coupon是否發送過
 *
 * @param   int     $coupon_id          coupon id
 * @param   int     $member_id          會員id
 * @return  array
 */

    public function member_coupon_isset($coupon_id, $member_id)
    {
        $sql = "SELECT member_coupon.id
                FROM coupon AS coupon
                    LEFT JOIN member_coupon AS member_coupon ON coupon.id = member_coupon.coupon_id
                WHERE coupon.id = ? AND member_coupon.member_id = ? ";
        $filter_data = array($coupon_id, $member_id);
        $res = $this->common->get_data($sql, $filter_data);

        return $res;
    }

/**
 * 寫入使用coupon
 *
 * @param   int $member_coupon_id       member coupon id
 * @param   int $orders_id              訂單id
 * @return  array
 */

    public function write_use_coupon($member_coupon_id, $orders_id)
    {
        $data = array(
            'filed_data' => array('orders_id' => $orders_id, 'use_status' => 1, 'use_date' => $this->now_date),
            'cond' => array('id' => $member_coupon_id)
        );

        $res = $this->common->command('update','member_coupon',$data);

        return $res;
    }

/**
 * 退回使用coupon
 *
 * @param   int     $orders_id       使用的訂單ID
 * @return  array
 */
    public function return_use_coupon($orders_id, $coupon_type) {

        if($coupon_type != 3) {
            $data = array(
                'filed_data' => array(
                    'orders_id' => 0,
                    'use_status' => 0,
                    'use_date' => '0000-00-00',
                    'modifier' => $_SESSION['admin_info']['account'],
                    'modify_time' => $this->now_time
                ),
                'cond' => array('orders_id' => $orders_id)
            );
        } else {
            $data = array(
                'filed_data' => array(
                    'status' => -2
                ),
                'cond' => array('orders_id' => $orders_id)
            );
        }

        $res = $this->common->command('update','member_coupon',$data);

        return $res;
    }

/**
 * 寫入會員coupon
 *
 * @param   int         $filed_data          要寫入的欄位資料
 * @return  string
 */

    public function write_member_coupon($filed_data)
    {
        // 新增資料
        $data = array(
            'filed_data' => $filed_data,
            'cond' => array()
        );

        // 判斷陣列層數
        $this->load->helper('array');
        $array_depth = muki_array_depth($filed_data);

        // 一層就直接新增，二層就批次新增
        if($array_depth == 1) {
            $res = $this->common->command('insert', 'member_coupon', $data);
        } else {
            $res = $this->common->command('insert_batch', 'member_coupon', $data);
        }


        return $res;
    }

/**
 * 更新coupon資料
 *
 * @param   int         $coupon_id          coupon id
 * @param   int         $member_id          會員id
 * @return  string
 */

    public function update_coupon_data($filed_data, $cond)
    {
        // 新增資料
        $data = array(
            'filed_data' => $filed_data,
            'cond' => $cond
        );

        // 判斷陣列層數
        $this->load->helper('array');
        $array_depth = muki_array_depth($filed_data);

        // 一層就直接更新，二層就批次更新
        if($array_depth == 1) {
            $res = $this->common->command('update', 'coupon', $data);
        } else {
            $res = $this->common->command('update_batch', 'coupon', $data);
        }

        return $res;
    }

}

?>