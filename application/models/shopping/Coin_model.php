<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * 紅利資料庫處理
 *
 * @package     CodeIgniter
 * @subpackage  model
 * @category    model
 * @author      沐奇資訊
 */

class Coin_model extends CI_Model
{
    function __construct()
    {
        // 呼叫模型(Model)的建構函數
        parent::__construct();

        // 基本資料定義
        $this->now_date = date('Y-m-d');
        $this->now_time = date('Y-m-d H:i:s');
    }

// 自動紅利處理------------------------------------------------------------------------------------

/**
 * 取得自動紅利
 *
 * @param   array       $search_data    搜尋資料
 * @return  array
 */

    public function get_coin_auto($search_data)
    {
        $sql = "SELECT id, code, topic, effect_day, get_coin, email_subject, email_content, sms_send_status, sms_content
                FROM coin_auto
                WHERE status = 1 ";
        $filter_data = array();

        // ID搜尋
        if(isset($search_data['id']) AND $search_data['id'] != '') {
            $sql.= 'AND id = ? ';

            $filter_data[] = $id;
        }

        // 代碼搜尋
        if(isset($search_data['code']) AND $search_data['code'] != '') {
            $sql.= 'AND code = ? ';

            $filter_data[] = $search_data['code'];
        }

        $res = $this->common->get_data($sql, $filter_data, 'SINGEL');

        return $res;
    }


/**
 * 取得符合自動紅利(生日禮)條件的會員
 *
 * @param   int     $coin_auto_id        自動紅利ID
 * @return  array
 */

    public function get_conform_birthday_coin($coin_auto_id)
    {
        // 定義基本資料
        $birthday_month = date('m');                // 當月生日
        $start_date = date('Y-01-01');              // 年初
        $end_date = date('Y-12-31');                // 年尾

        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        // 取得當月生日但今年未取得自動紅利(生日禮)的會員資料
        $sql = "SELECT member_conform_birthday.*
                FROM (
                    SELECT member_list.id, member_list.member_name, member_list.email, member_list.mobile,
                           DATE_FORMAT(member_list.birthday, '%m') AS birthday_month
                    FROM member_analysis_temporary AS member_list
                    WHERE not EXISTS(
                        SELECT member_coin.member_id
                        FROM coin_auto AS coin_auto
                            INNER JOIN member_coin AS member_coin ON coin_auto.id = member_coin.coin_auto_id
                        WHERE member_list.id = member_coin.member_id AND coin_auto.id = {$coin_auto_id} AND coin_auto.status = 1 AND
                              member_coin.effective_date BETWEEN '{$start_date}' AND '{$end_date}'
                    ) AND member_list.status = 1
                ) member_conform_birthday
                WHERE birthday_month = ? ";
        $filter_data = array($birthday_month);

        $res = $this->common->get_data($sql, $filter_data);

        return $res;
    }

/**
 * 取得符合自動紅利(首購禮)條件的會員
 *
 * @param   int     $coin_auto_id        自動紅利ID
 * @return  array
 */
    public function get_conform_first_purchase_coin($coin_auto_id)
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
                    SELECT member_coin.member_id
                    FROM coin_auto AS coin_auto
                        INNER JOIN member_coin AS member_coin ON coin_auto.id = member_coin.coin_auto_id
                    WHERE orders.member_id = member_coin.member_id AND coin_auto.id = {$coin_auto_id} AND coin_auto.status = 1
                ) AND member_list.status = 1";
        $filter_data = array();
        $res = $this->common->get_data($sql, $filter_data);

        return $res;
    }

// 紅利使用處理------------------------------------------------------------------------------------

/**
 * 新增會員紅利資料
 *
 * @param   array   $member_coin_data   要新增的會員紅利資料
 *                      member_id           會員ID
 *                      orders_id           訂單ID
 *                      orders_number       訂單編號
 *                      get_coin            取得紅利
 *                      use_coin            使用紅利
 *                      effective_date      生效日期
 *                      failure_date        失效日期
 * @return  array
 */

    public function insert_member_coin($member_coin_data)
    {
        // 讀取陣列輔助函數
        $this->load->helper('array');

        $arrange_data = array();

        // 定義要追加新增的資料
        $append_data = array(
            'create_time' => $this->now_time
        );

        // 判斷陣列層次，一層直接新增，二層批次新增
        if(muki_array_depth($member_coin_data) == 1) {
            // 將會員紅利資料做整理
            $arrange_data = muki_data_arrange($member_coin_data, $append_data);

            $data = array(
                'filed_data' => $arrange_data,
                'cond' => array()
            );

            $res = $this->common->command('insert', 'member_coin', $data);
        } else {
            foreach ($member_coin_data as $key => $value) {
                // 將會員紅利資料做整理
                $arrange_data[] = muki_data_arrange($value, $append_data);
            }

            $data = array(
                'filed_data' => $arrange_data,
                'cond' => array()
            );

            $res = $this->common->command('insert_batch', 'member_coin', $data);
        }


        return $res;
    }

/**
 * 新增會員紅利使用紀錄資料
 *
 * @param   array   $member_coin_use_logs_data      要新增的會員紅利使用紀錄資料
 *                      member_id                       會員ID
 *                      orders_id                       訂單ID
 *                      member_coin_id                  會員紅利ID
 *                      coin                            紅利
 * @return  array
 */

    public function insert_member_coin_use_logs($member_coin_use_logs_data)
    {
        $arrange_data = array();

        // 定義要追加新增的資料
        $append_data = array(
            'modifier' => 'system',
            'create_time' => $this->now_time
        );

        // 將會員紅利使用紀錄資料做整理
        foreach ($member_coin_use_logs_data as $key => $value) {
            $arrange_data[] = muki_data_arrange($value,$append_data);
        }

        $data = array(
            'filed_data' => $arrange_data,
            'cond' => array()
        );

        $res = $this->common->command('insert_batch', 'member_coin_use_logs', $data);

        return $res;
    }

// 共用function------------------------------------------------------------------------------------

/**
 * 取得紅利資訊
 *
 * @return  array
 */

    public function get_coin_info()
    {
        $coin_info = $this->common->get_system_conf('COIN_INFO');

        // 定義結算日期
        $coin_info['settlement_date'] = date('Y').'-'.$coin_info['settlement_date'];

        // 定義結算前延長日期
        $coin_info['settlement_extended_date'] = date('Y-m-d', strtotime("- {$coin_info['deadline_extended']} days", strtotime($coin_info['settlement_date'])));

        return $coin_info;
    }

/**
 * 取得自訂紅利規則
 *
 * @return  array
 */

    public function get_custom_coin_rules()
    {
        $sql = "SELECT id, topic, achieve_price, effect_day, coin, use_limit, get_type
                FROM coin_rules
                WHERE start_date <= ? AND end_date >= ? AND rules_type = 1 AND status = 1
                ORDER BY start_date ";
        $filter_data = array($this->now_date, $this->now_date);
        $res = $this->common->get_data($sql, $filter_data, 'SINGEL');

        if($res['num_rows'] > 0) {
            // 整理紅利(類型為固定紅利為整數，類型為折數紅利以%計算)
            $res['result_data']['coin'] = ($res['result_data']['get_type'] == 0) ? $res['result_data']['coin'] : ($res['result_data']['coin'] / 100);

            // 整理紅利使用上限
            $res['result_data']['use_limit'] = $res['result_data']['use_limit'] / 100;
        }

        return $res;
    }

/**
 * 取得預設紅利規則
 *
 * @return  array
 */

    public function get_default_coin_rules()
    {
        $sql = "SELECT id, topic, achieve_price, effect_day, coin, use_limit, get_type
                FROM coin_rules
                WHERE rules_type = 0 ";
        $filter_data = array();
        $res = $this->common->get_data($sql, $filter_data, 'SINGEL');

        // 整理紅利(類型為固定紅利為整數，類型為折數紅利以%計算)
        $res['result_data']['coin'] = ($res['result_data']['get_type'] == 0) ? $res['result_data']['coin'] : ($res['result_data']['coin'] / 100);

        // 整理紅利使用上限
        $res['result_data']['use_limit'] = $res['result_data']['use_limit'] / 100;

        return $res;
    }

/**
 * 取得可用紅利列表
 *
 * @param   int     $member_id          會員ID
 * @param   int     $member_coin_id     會員紅利ID
 * @return  array
 */

    public function get_available_coin_list($member_id, $member_coin_id)
    {
        /**
         * 資料庫說明
         *
         * 子查詢說明 :
         *
         * SELECT :
         * get_coin : 取得紅利
         * used_coin : 使用紅利、統計member_coin_use_logs的使用紅利
         *
         * FROM :
         * member_coin : 會員紅利資料表
         * member_coin_use_logs : 會員紅利使用紀錄表
         * orders : 訂單資料表
         *
         * WHERE 條件:
         * 生效日期小於等於現在日期
         * 失效日期大於現在日期
         * 產生狀態為1(手動調整) 或是 產生日期為0(訂單產生)，訂單狀態為已出貨，訂單付款狀態為已付款
        **/
        $sql = "SELECT member_available_coin.id, member_available_coin.get_coin, member_available_coin.used_coin,
                       (member_available_coin.get_coin - member_available_coin.used_coin) AS available_coin
                FROM (
                    SELECT member_coin.id, member_coin.get_coin, IFNULL(SUM(member_coin_use_logs.coin), 0) AS used_coin
                    FROM member_coin AS member_coin
                        LEFT JOIN member_coin_use_logs AS member_coin_use_logs ON member_coin.id = member_coin_use_logs.member_coin_id
                        LEFT JOIN orders AS orders ON member_coin.orders_id = orders.id
                    WHERE member_coin.member_id = ? AND member_coin.id != ? AND
                          member_coin.effective_date <= '{$this->now_date}' AND member_coin.failure_date > '{$this->now_date}' AND
                          (member_coin.produce_status >= 1 OR (member_coin.produce_status = 0 AND orders.orders_status = 3 AND orders.payment_status = 1))
                    GROUP BY member_coin.id HAVING member_coin.get_coin > used_coin
                    ORDER BY member_coin.effective_date ASC, member_coin.create_time ASC
                ) AS member_available_coin";

        $filter_data = array($member_id, $member_coin_id);
        $res = $this->common->get_data($sql, $filter_data);

        return $res;
    }

/**
 * 取得計算完成的紅利列表
 *
 * @param   int         $member_id          會員ID
 * @return  array       $data               回傳資料
 *                          total_coin              所有取得紅利的總和、
 *                          expired_not_used_coin   已過期且未使用的取得紅利總和、
 *                          used_coin               所有已使用紅利的總和
 */

    public function get_calc_coin_list($member_id)
    {
        $data = array();

        /**
         * 資料庫說明
         *
         * FROM 說明:
         * total_coin: 所有取得紅利的總和
         * expired_not_used_coin: 已過期且未使用的取得紅利總和
         * used_coin: 所有已使用紅利的總和
         *
         * WHERE 條件 :
         *
         * 皆須滿足產生狀態為1(手動調整) 或是 產生日期為0(訂單產生)，訂單狀態為已出貨，訂單付款狀態為已付款
        **/
        $sql = "SELECT IFNULL(SUM(get_coin), 0) AS coin, 'total_coin' AS type
                FROM member_coin AS member_coin
                    LEFT JOIN orders AS orders ON member_coin.orders_id = orders.id
                WHERE member_coin.member_id = ? AND member_coin.get_coin > 0 AND member_coin.effective_date <= '{$this->now_date}' AND
                      (member_coin.produce_status >= 1 OR (member_coin.produce_status = 0 AND orders.orders_status = 3 AND orders.payment_status = 1))

                UNION ALL

                SELECT sum(member_coin_failure.get_coin - member_coin_failure.used_coin) AS coin, 'expired_not_used_coin' AS type
                FROM (
                    SELECT member_coin.id, member_coin.get_coin, IFNULL(SUM(member_coin_use_logs.coin), 0) AS used_coin
                    FROM member_coin AS member_coin
                        LEFT JOIN member_coin_use_logs AS member_coin_use_logs ON member_coin.id = member_coin_use_logs.member_coin_id
                        LEFT JOIN orders AS orders ON member_coin.orders_id = orders.id
                    WHERE member_coin.member_id = ? AND member_coin.get_coin > 0 AND
                          member_coin.effective_date <= '{$this->now_date}' AND member_coin.failure_date < '{$this->now_date}' AND
                         (member_coin.produce_status >= 1 OR (member_coin.produce_status = 0 AND orders.orders_status = 3 AND orders.payment_status = 1))
                    GROUP BY member_coin.id
                ) AS member_coin_failure

                UNION ALL

                SELECT IFNULL(SUM(member_coin_use_logs.coin), 0) AS coin, 'used_coin' AS type
                FROM member_coin AS member_coin
                    LEFT JOIN member_coin_use_logs AS member_coin_use_logs ON member_coin.id = member_coin_use_logs.member_coin_id
                    LEFT JOIN orders AS orders ON member_coin.orders_id = orders.id
                WHERE member_coin.member_id = ? AND member_coin.effective_date <= '{$this->now_date}' AND
                      (member_coin.produce_status >= 1 OR (member_coin.produce_status = 0 AND orders.orders_status = 3 AND orders.payment_status = 1)) ";

        $filter_data = array($member_id, $member_id, $member_id);
        $res = $this->common->get_data($sql,$filter_data);

        foreach ($res['result_data'] as $key => $value) {
            $data[$value['type']] = $value['coin'];
        }

        return $data;
    }

/**
 * 建立會員剩餘紅利暫存資料表
 *
 */

    public function create_member_coin_available()
    {
        // 先判斷該暫存表是否存在，存在就刪除
        $sql = "DROP TEMPORARY TABLE IF EXISTS member_coin_available;";
        $this->db->query($sql);

        /**
         * 資料庫說明
         *
         * FROM 說明:
         * total_coin: 所有取得紅利的總和
         * expired_not_used_coin: 已過期且未使用的取得紅利總和
         * used_coin: 所有已使用紅利的總和
         *
         * WHERE 條件 :
         *
         * 皆須滿足產生狀態為1(手動調整) 或是 產生日期為0(訂單產生)，訂單狀態為已出貨，訂單付款狀態為已付款
        **/

        $sql = "CREATE TEMPORARY TABLE member_coin_available (
                    member_id INT(11) NOT NULL,
                    available_coin DECIMAL(19,4) NOT NULL,
                    PRIMARY KEY(member_id)
                ) ENGINE=MEMORY
                SELECT member_coin_available.member_id,SUM(member_coin_available.coin) AS available_coin
                FROM (
                    SELECT member_coin.member_id, IFNULL(SUM(member_coin.get_coin), 0) AS coin, 'total_coin' AS type
                    FROM member_coin AS member_coin
                        LEFT JOIN orders AS orders ON member_coin.orders_id = orders.id
                    WHERE member_coin.get_coin > 0 AND member_coin.effective_date <= '{$this->now_date}' AND
                         (member_coin.produce_status >= 1 OR (member_coin.produce_status = 0 AND orders.orders_status = 3 AND orders.payment_status = 1))
                    GROUP BY member_coin.member_id

                    UNION ALL

                    SELECT member_coin_failure.member_id, SUM(member_coin_failure.get_coin - member_coin_failure.used_coin) * -1 AS coin, 'expired_not_used_coin' AS type
                    FROM (
                        SELECT member_coin.member_id, member_coin.id, member_coin.get_coin, IFNULL(SUM(member_coin_use_logs.coin), 0) AS used_coin
                        FROM member_coin AS member_coin
                            LEFT JOIN member_coin_use_logs AS member_coin_use_logs ON member_coin.id = member_coin_use_logs.member_coin_id
                            LEFT JOIN orders AS orders ON member_coin.orders_id = orders.id
                        WHERE member_coin.get_coin > 0 AND
                              member_coin.effective_date <= '{$this->now_date}' AND member_coin.failure_date < '{$this->now_date}' AND
                              (member_coin.produce_status >= 1 OR (member_coin.produce_status = 0 AND orders.orders_status = 3 AND orders.payment_status = 1))
                        GROUP BY member_coin.member_id, member_coin.id
                    ) AS member_coin_failure
                    GROUP BY member_coin_failure.member_id

                    UNION ALL

                    SELECT member_coin.member_id, IFNULL(SUM(member_coin_use_logs.coin), 0) * -1 AS coin, 'used_coin' AS type
                    FROM member_coin AS member_coin
                        LEFT JOIN member_coin_use_logs AS member_coin_use_logs ON member_coin.id = member_coin_use_logs.member_coin_id
                        LEFT JOIN orders AS orders ON member_coin.orders_id = orders.id
                    WHERE member_coin.effective_date <= '{$this->now_date}' AND
                         (member_coin.produce_status >= 1 OR (member_coin.produce_status = 0 AND orders.orders_status = 3 AND orders.payment_status = 1))
                    GROUP BY member_coin.member_id
                ) AS member_coin_available
                GROUP BY member_coin_available.member_id";
        $this->db->query($sql);
    }
}
?>