<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * TCPDF - 常用方法
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

class Notice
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
		$this->CI->load->model('notice_model');
		$this->notice_model = $this->CI->notice_model;

		// 載入common model
		$this->common = $this->CI->common;

		// 載入database
		$this->db = $this->CI->db;

		$this->android_list = array();//andorid 推播列表
		$this->ios_list = array();//ios 推播列表

		$this->fcm_url = 'https://fcm.googleapis.com/fcm/send';
        $this->fcm_key = 'AAAAKFOHEKE:APA91bFrGb8FF_HKfapnaHgX1NCp57Z9UurBgidRP1sYnauch4mEyFal9Pp5VdDs-MKXX3CB37yiT4XtVyHzhlyhVaCPiJa7ZdQn1aBReVAjnHbhxXnAzYu2eEa8l9ANmBruK3pU4L3r';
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

		$res = $this->notice_model->get_send_member_data($member_id_list);

		if($res['num_rows'] > 0) {
			$data['result_data'] = $res['result_data'];
			$data['result'] = 1;
		} else {
			$data['result'] = 0;
			$data['message'] = '查無會員資料';
		}

		return $data;
	}

	public function notice_fcm($limit){
		//取得要推播的
		$member_ids = '';
		$list = array();
		$sql = "SELECT `a`.*
				FROM `notice_fcm` AS `a`
				INNER JOIN `notice` AS `b` ON `b`.`id` = `a`.`notice_id`
				WHERE `b`.`status` = 1 AND `a`.`is_send` = 0 AND `a`.`status` = 1 AND `a`.`public_time` <= '".$this->now_time."'
				LIMIT 0,".$limit;
		$result_data = $this->CI->common->get_data($sql);
		if ($result_data['num_rows'] > 0){
			foreach ($result_data['result_data'] as $key1 => $val1){
				$update_sql = "UPDATE `notice_fcm` SET `is_send` = 1, `send_time` = NOW() WHERE `notice_id` = ".$val1['notice_id']." AND `member_id` = ".$val1['member_id'].";";
				$this->db->query($update_sql);

				if (!isset($list[$val1['notice_id']])) $list[$val1['notice_id']]= array('member_list'=>array());
				$list[$val1['notice_id']]['member_list'][$val1['member_id']] = $val1;

				$member_ids .= ($member_ids == "" ? "" : ",").$val1['member_id'];
			}
		}

		if($member_ids != ''){
			//取得推播數字
			$badge_list = array();
			$sql = "SELECT `member_id`, COUNT(`notice_id`) AS `badge`
					FROM `notice_website` AS `a`
					INNER JOIN `notice` AS `b` ON `b`.`id` = `a`.`notice_id` AND `b`.`status` = 1
					WHERE `a`.`status` = 1 AND `a`.`is_read` = 0 AND `a`.`public_time` <= NOW() AND `a`.`member_id` IN (".$member_ids.")
					GROUP BY `member_id`
					HAVING COUNT(`notice_id`) > 0";
			$result_data = $this->common->get_data($sql);
			if ($result_data['num_rows'] > 0){
				foreach ($result_data['result_data'] as $key1 => $val1){
					$badge_list[$val1['member_id']] = $val1['badge'];
				}
			}

			//取得裝置
			$device_list = array();
			$sql = "SELECT `b`.*
					FROM `member_list` AS `a`
					INNER JOIN (
						SELECT member_id, GROUP_CONCAT(
	                            CONCAT(
	                                id, '###gap###',
	                                mobile_type, '###gap###',
	                                mobile_code
	                            )
	                            ORDER BY id
	                            SEPARATOR '###interval###'
	                       ) AS mobile_group
	                    FROM mobile_info
	                    GROUP BY member_id
					) AS `b` ON `b`.`member_id` = `a`.`id`
					WHERE `a`.`status` = 1 AND `a`.`id` IN (".$member_ids.") ";
			$result_data = $this->common->get_data($sql);
			if ($result_data['num_rows'] > 0){
				foreach ($result_data['result_data'] as $key1 => $val1){
					// 解析裝置群組
                    $mobile_data = array();
                    if($val1['mobile_group']) {
                        $mobile_analysis = explode('###interval###', $val1['mobile_group']);

                        foreach ($mobile_analysis as $mobile_key => $mobile_value) {
                            $mobile_expload = explode('###gap###', $mobile_value);

                            $mobile_type = $mobile_expload[1];
                            $mobile_code = $mobile_expload[2];

                            $mobile_data[$mobile_expload[0]] = array(
                                'id' => $mobile_expload[0],
                                'mobile_type' => $mobile_type,
                                'mobile_code' => $mobile_code
                            );

                            if (!isset($device_list[$val1['member_id']])) $device_list[$val1['member_id']] = array('device_list'=>array());
							if (!isset($device_list[$val1['member_id']][$mobile_type])) $device_list[$val1['member_id']][$mobile_type] = array();

							$device_list[$val1['member_id']]['device_list'][$mobile_type][] = $mobile_code;
                        }
                    }
				}
			}

			foreach ($list as $key1 => $val1){
				foreach ($val1['member_list'] as $key2 => $val2){
					if (!isset($device_list[$val2['member_id']])) continue;
					$badge = 0;
					if (isset($badge_list[$val2['member_id']])) $badge = $badge_list[$val2['member_id']];

					foreach ($device_list[$val2['member_id']]['device_list'] as $key3 => $val3){
						$info = array(
							'mobile_type'=>$key3,
							'device_list'=>$val3,
							'title'=>$val2['topic'],
							'body'=>$val2['content'],
							'url_link' => base_url(),
							'badge'=>$badge
						);

						$this->push_action($info);
					}
				}
			}
		}
	}

	/**
	 * 重設小紅點
	 * @param  [type] $info [description]
	 * @return [type]       [description]
	 */
	public function reset_badge($info){
		if ($info['mobile_type'] == 1){
			$fields = array(
				'priority'=>'high',
				'registration_ids'=>$info['device_list'],
				'data'=>array(
					'badge'=>$info['badge']
				)
			);

		}
		else{
			$fields = array(
				'priority'          => 'high',
			    'registration_ids'  => $info['device_list'],
			    'notification'      => array(
				    'badge'		=> $info['badge']
			    )
			);
		}

        if (version_compare(phpversion(), '5.4.0', '>=')) {
            $fields = json_encode($fields,JSON_UNESCAPED_UNICODE);
        } else {
            $fields = json_encode($fields);
        }

		$headers = array('Authorization: key='.$this->fcm_key , 'Content-Type: application/json');

		//curl connection
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $this->fcm_url);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);

		$result = curl_exec($ch);
        $errno = curl_errno($ch);
        $info = curl_getinfo($ch);
        curl_close($ch);

        if($result === FALSE) {
            return FALSE;
        } else {
            return TRUE;
        }

	}

	/**
	 * 發送推播
	 * @param  [type] $info [description]
	 * @return [type]       [description]
	 */
	public function push_action($info){
		$tmp = array(
			'title'     => $info['title'],
            'body'      => $info['body'],
            'url_link'  => (isset($info['url_link'])?$info['url_link']:''),
            'sound'   => 1,
            'vibrate'   => 1,
            'badge'     => $info['badge']
		);
        $fields = array(
            'priority'          => 'high',
            'registration_ids'  => $info['device_list']
        );
        if ($info['mobile_type'] == 2){//IOS
        	$fields['notification'] = $tmp;
        }
        else{// Andorid
        	$fields['data'] = $tmp;
        }

        if (version_compare(phpversion(), '5.4.0', '>=')) {
            $fields = json_encode($fields,JSON_UNESCAPED_UNICODE);
        } else {
            $fields = json_encode($fields);
        }

        $headers = array('Authorization: key='.$this->fcm_key , 'Content-Type: application/json');

        //curl connection
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->fcm_url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);

        $result = curl_exec($ch);
        $errno = curl_errno($ch);
        $info = curl_getinfo($ch);
        curl_close($ch);

        if($result === FALSE) {
            return FALSE;
        } else {
            return TRUE;
        }
	}
}
?>