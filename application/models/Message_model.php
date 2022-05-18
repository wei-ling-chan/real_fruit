<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Message_model extends CI_Model
{
	function __construct()
	{
		// 呼叫模型(Model)的建構函數
		parent::__construct();

		// 取得片語集資料
		$this->phrase_list = $this->config->item('phrase');

		// 基本資料定義
		$this->now_date = date('Y-m-d');
		$this->now_time = date('Y-m-d H:i:s');
		$this->data = array('res' => 1,'message' => '');
	}

// 訊息處理------------------------------------------------------------------------------------

/**
 * 取得訊息未發送資料
 *
 * @param	string	$process_num		處理數量
 * @return	array
 */

	public function get_message_unsend_data($process_num)
	{
        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

		// 取得尚未發送的會員資料
		$sql = "SELECT message.id AS message_id, message_send_list.member_id,
					   message.email_subject, message.email_content, message.sms_send_status,
					   message.sms_content, message.modifier, message.send_status, message_send_list.send_method,
					   member_list.member_name, member_list.email, member_list.mobile
				FROM message AS message
					LEFT JOIN message_send_list AS message_send_list ON message.id = message_send_list.message_id
					RIGHT JOIN member_analysis_temporary AS member_list ON message_send_list.member_id = member_list.id
				WHERE message.send_time <= '{$this->now_time}' AND message.send_status <= 1 AND message_send_list.is_send = 0 AND
					  message.status = 1 ORDER BY message.send_time LIMIT 0, {$process_num} ";
		$res = $this->common->get_data($sql);

		return $res;
	}

/**
 * 取得訊息發信資料
 *
 * @return	array
 */

	public function get_message_send_num_data()
	{
		/** 取得訊息發信會員總數量與已發數量 - SQL說明
		 *
		 * FROM 說明 :
		 * message : 訊息資料表
		 * message_send_total : 發送訊息總數量資料表
		 * message_sended : 已發送訊息總數量資料表
		**/
		$sql = "SELECT message.id AS message_id,
		               ifnull(message_send_total.send_total_num, 0) AS send_total_num,
		               ifnull(message_sended.message_sended_num, 0) AS message_sended_num
				FROM message AS message
					LEFT JOIN (
						SELECT message_id,count(member_id) AS send_total_num FROM message_send_list
						GROUP BY message_id
					) AS message_send_total ON message.id = message_send_total.message_id
					LEFT JOIN (
						SELECT message_id,count(member_id) AS message_sended_num FROM message_send_list
						WHERE is_send = 1
						GROUP BY message_id
					) AS message_sended ON message.id = message_sended.message_id
				WHERE message.send_time <= '{$this->now_time}' AND message.send_status <= 1 AND message.status = 1
				GROUP BY message.id
				ORDER BY message.send_time ";
		$res = $this->common->get_data($sql);

		return $res;
	}

/**
 * 取得訊息資料
 *
 * @param	int	$message_id			訊息id
 * @return	array
 */

	public function get_message_data($message_id)
	{
		$sql = "SELECT * FROM message WHERE id = ? ";
		$filter_data = array($message_id);
		$res = $this->common->get_data($sql, $filter_data, 'SINGEL');

		return $res;
	}


/**
 * 取得要送的會員資料
 *
 * @param	array		$member_id_list			會員id列表
 * @return	array
 */

	public function get_send_member_data($member_id_list = array())
	{
		$member_list = array();

		// 取得可送電子報的會員資料
		$sql = "SELECT id, epaper_subscribe_status
		        FROM member_list
		        WHERE status >= 0 AND epaper_subscribe_status >= 1 ";
		$filter_data = array();
		if($member_id_list != FALSE) {
        	$sql.= "AND id in ? ";
        	$filter_data[] = $member_id_list;
		}

		$res = $this->common->get_data($sql,$filter_data);

		return $res;
	}
}

?>