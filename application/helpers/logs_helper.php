<?php

defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 自定義儲存記錄輔助函式
 *
 * @package		CodeIgniter
 * @subpackage	Helpers
 * @category	Helpers
 * @author		沐奇資訊
 */

// ------------------------------------------------------------------------

/**
 * 寫logs
 *
 * @param	string	$tablename		資料表名稱
 * @param	int		$user_id		使用者ID
 * @param	string	$op_code		代碼
 * @param	string	$op_content		內容
 */

if ( ! function_exists('muki_logs')) {

	function muki_logs($tablename,$user_id,$op_code,$op_content) {
		$CI =& get_instance();

		$logs = array(
		    'user_id' => $user_id,
		    'op_code' => $op_code,
		    'op_content' => $op_content,
		    'op_ip' => $CI->input->ip_address(),
		    'status' => 1,
		    'create_time' => date('Y-m-d H:i:s')
		);

		$CI->db->insert($tablename,$logs);
	}

}

/**
 * 寫訂單logs
 *
 * @param   int     $order_id       訂單ID
 * @param   array   $old_data       先前的資料
 * @param   array   $new_data       更新的資料
 * @param   string  $modifier       編輯者
 * @param   string  $modify_type    編輯類型(add:新增、edit:修改)
 */

if ( ! function_exists('muki_orders_logs')) {

    function muki_orders_logs($orders_id,$old_data,$new_data,$modifier,$modify_type) {
        $CI =& get_instance();

        // 編輯類型為add就將更新資料與變動資料都帶入更新資料的陣列內容寫入，編輯類型為edit才要做比對
        if($modify_type == 'add') {
            $update_data = json_encode($new_data);
            $different_data = $new_data;
        } else {
            $update_data = json_encode($new_data);

            // 比對資料
            $different_data = array();
            foreach ($new_data as $class_key => $class_value) {
                $different_data[$class_key] = array();

                foreach ($class_value as $key => $value) {
                    // 處理訂單資料與訂單會員資料的比對
                    if($class_key != 'orders_detail_data') {
                        /* 不處理跳過的條件
                         * 1. 修改時間
                         * 2. 資料日期為0000-00-00變動資料日期為空值視為相同資料
                         * 3. 資料日期時間為0000-00-00 00:00:00變動資料日期為空值視為相同資料
                         * 4. 舊資料為0且變動資料為空值視為相同資料
                        */
                        if($key == 'modify_time' OR ($old_data[$class_key][$key] == '0000-00-00' AND $value == '') OR ($old_data[$class_key][$key] == '0000-00-00 00:00:00' AND $value == '') OR ($old_data[$class_key][$key] == '0' and $value == '')) {
                            continue;
                        }

                        // 比對後資料不同就加入變動資料陣列
                        if(isset($old_data[$class_key][$key]) AND $old_data[$class_key][$key] != $value) {
                            $different_data[$class_key][$key] = $value;
                        }
                    } else {    // 處理訂單明細資料的比對
                        foreach ($value as $detail_key => $detail_value) {
                            // 修改時間不處理跳過
                            if($detail_key == 'modify_time') {
                                continue;
                            }

                            // 比對後資料不同就加入變動資料陣列
                            if(isset($old_data[$class_key][$key][$detail_key]) AND $old_data[$class_key][$key][$detail_key] != $detail_value) {
                                $different_data[$class_key][$key][$detail_key] = $detail_value;
                            }
                        }
                    }
                }
            }
        }

        // 紀錄更動資料的陣列內容是否有資料
        $different_data_num = 0;
        foreach ($different_data as $key => $value) {
            if($value != FALSE) {
                $different_data_num++;
            }
        }

        // 如果完全沒有變動資料就不寫入資料庫
        if($different_data_num > 0) {
            $different_data = json_encode($different_data);

            $orders_logs = array(
                'orders_id' => $orders_id,
                'update_data' => $update_data,
                'different_data' => $different_data,
                'ip_address' => $CI->input->ip_address(),
                'modifier' => $modifier,
                'create_time' => date('Y-m-d H:i:s')
            );

            $CI->db->insert('orders_logs',$orders_logs);
        }
    }
}