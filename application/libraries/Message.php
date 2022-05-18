<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * TCPDF - 常用方法
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

class Message
{
	function __construct()
	{

		// 分配 CodeIgniter 的資源
	    $this->CI =& get_instance();

		// 取得片語集資料
		$this->phrase_list = $this->CI->config->item('phrase');

		// 基本資料定義
		$this->now_date = date('Y-m-d');
		$this->now_time = date('Y-m-d H:i:s');
		$this->data = array('result' => 1, 'message' => '');

		// 載入phpemailer library
	    $this->CI->load->library('phpemailer');
	    $this->phpemailer = $this->CI->phpemailer;

		// 載入訊息model
		$this->CI->load->model('message_model');
		$this->message_model = $this->CI->message_model;

		// 載入common model
		$this->common = $this->CI->common;

		// 載入database
		$this->db = $this->CI->db;
	}

/**
 * 訊息發送
 *
 * @param	string	$process_num	處理數量
 * @return	array
 */

	public function message_send($process_num)
	{

		// 取得尚未發送的會員資料
		$res = $this->message_model->get_message_unsend_data($process_num);

		if($res['num_rows'] > 0) {
			foreach ($res['result_data'] as $key => $value) {
        		// 整理會員訊息資料
        		$message_member_data[] = array(
					'member_id'  => $value['member_id'],
					'message_id' => $value['message_id'],
					'is_send'    => 1,
					'send_time'  => $this->now_time
		    	);

		    	// 整理會用到的替換標籤資料
				$replace_data[] = array(
					'name' => $value['member_name']
				);

				// 整理傳送資訊
				$send_data[] = array(
					'email'           => $value['email'],
					'mobile'          => $value['mobile'],
					'email_subject'   => $value['email_subject'],
					'email_content'   => $value['email_content'],
					'sms_send_status' => $value['sms_send_status'],
					'sms_content'     => $value['sms_content'],
					'send_method'     => $value['send_method']
				);
			}

			// 開啟資料庫交易
			$this->CI->db->trans_start();

			foreach ($message_member_data as $key => $value) {
				// 新增會員訊息資料
				$update_message_send_data = array(
					'filed_data' => array(
						'is_send'   => $value['is_send'],
						'send_time' => $value['send_time']
					),
					'cond' => array(
						'member_id'  => $value['member_id'],
						'message_id' => $value['message_id']
					)
				);

				$res = $this->common->command('update', 'message_send_list', $update_message_send_data);
			}

			// 更新訊息發送資料就開始判斷訊息的狀態更新
			if($res['result']) {
				// 取得訊息發信會員總數量與已發數量
				$res = $this->message_model->get_message_send_num_data();

				if($res['num_rows'] > 0) {
					foreach ($res['result_data'] as $key => $value) {
						// 要發送訊息的會員數大於已發送訊息的會員數的話發送狀態設為發送中，反之為已發送
						if($value['send_total_num'] > $value['message_sended_num']) {
	        				$message_send_status = 1;
						} elseif($value['send_total_num'] == $value['message_sended_num']) {
							$message_send_status = 2;
						}

						// 整理訊息更新資料
						$message_data[] = array(
							'id'          => $value['message_id'],
							'send_status' => $message_send_status,
							'modify_time' => $this->now_time
						);
					}
				}

				// 更新message資料
				$update_message_data = array(
					'filed_data' => $message_data,
					'cond' => 'id'
				);

				$res = $this->common->command('update_batch', 'message', $update_message_data);

				$this->db->trans_complete();
				// 更新訊息發送狀態成功就寄發訊息
				if($res['result']) {
					$this->_send_action($send_data, $replace_data);
					$data['message'] = '成功發送訊息';
				} else {
					$data['result'] = 0; $data['message'] = '更新訊息資料失敗';
				}
			} else {
				$data['result'] = 0;
				$data['message'] = '更新訊息發送資料失敗';
			}
		} else {
			$data['result'] = 0;
			$data['message'] = '目前無需要發送的訊息';
		}
	}

// 共用function------------------------------------------------------------------------------------

/**
 * 取得訊息資料
 *
 * @param	int	$message_id			訊息id
 * @return	array
 */

	public function get_message_data($message_id)
	{
		$data = $this->data;

		$res = $this->message_model->get_message_data($message_id);

		if($res['num_rows'] == 1) {
			if($res['result_data']['status'] == 1) {
				$data['result_data'] = $res['result_data'];
			} else {
				$data['result'] = 0;
			}
		} else {
			$data['result'] = 0;
			$data['message'] = '查無此訊息';
		}

		return $data;
	}

/**
 * 取得要傳送的會員資料
 *
 * @param	int	$message_id			訊息id
 * @return	array
 */
	public function get_send_member_data($member_id_list=array())
	{
		$data = $this->data;

		$res = $this->message_model->get_send_member_data($member_id_list);

		if($res['num_rows'] > 0) {
			$data['result_data'] = $res['result_data'];
			$data['result'] = 1;
		} else {
			$data['result'] = 0;
			$data['message'] = '查無會員資料';
		}

		return $data;
	}

// 以下定義共用方法-----------------------------------------------------------------------------------------------------------

/**
 * 寄送處理
 *
 * @param	string	$send_data			(傳送資料:email、mobile、email_subject:信件主旨、email_content:信件內容、sms_content:簡訊內容)
 * @param	string	$replace_data		(替換資料:name:會員名稱)
 * @return	array
 */

	private function _send_action($send_data, $replace_data)
	{
		$mail_label = $this->phrase_list['message_label']['mail'];		// 定義郵件內容可使用標籤
		$sms_label = $this->phrase_list['message_label']['sms'];		// 定義簡訊內容可使用標籤

		// 替換郵件標籤
		foreach ($send_data as $key => $value) {
			// 發送方式為僅信件或兩者皆有，就發信件
			if($value['send_method'] == 1 OR $value['send_method'] == 3) {
				$new_email_content = $value['email_content'];

				// 替換信件標籤
				$new_email_content = str_replace('[name]', $replace_data[$key]['name'], $new_email_content);

		        // 寄送郵件
				$this->phpemailer->send_mail($value['email'], $value['email_subject'], $new_email_content);
			}

			// 簡訊內容不為空值就發簡訊
			if($value['sms_send_status'] == 1 AND $value['mobile'] != '') {
				// 發送方式為僅簡訊或兩者皆有，就發簡訊
				if($value['send_method'] == 2 OR $value['send_method'] == 3) {
					$new_sms_content = $value['sms_content'];

					// 替換簡訊標籤
					$new_sms_content = str_replace('[name]', $replace_data[$key]['name'], $new_sms_content);

					$this->CI->load->library('sms/sms_sayan');
					$this->CI->sms_sayan->send($value['mobile'], $new_sms_content);
				}
			}
		}

	}
}

?>