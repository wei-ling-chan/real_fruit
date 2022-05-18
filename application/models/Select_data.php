<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
/**
 *
 * 這邊可以定義常用到的下拉選單取得值
 *
 */
class Select_data extends CI_Model
{
	function __construct()
	{
		// 呼叫模型(Model)的建構函數
		parent::__construct();
	}

/**
 * 取得分類下拉選單內容
 *
 * @param	string	$table			資料表名稱
 * @param	string	$filed_name		欄位名稱
 * @param	mixed	$selected_id	選中的ID(array:多值選中，string OR int: 單一選中)
 * @param	string	$type			類型(general:一般用(預設)、search:搜尋用、edit:編輯用)
 * @return	array
 */

	public function get_class_data($table,$filed_name,$selected_id='',$type='general')
	{
		$data = array();

		// 根據類型來決定預設值
		switch ($type) {
			case 'search':
				$data[''] = array(
					'id' => '',
					$filed_name => '全部',
					'selected' => ''
				);
			break;

			case 'edit':
				$data[''] = array(
					'id' => '',
					$filed_name => '請選擇',
					'selected' => ''
				);
			break;
		}

		$sql = "SELECT id,{$filed_name} FROM {$table} WHERE status = 1 ORDER BY sort_id ";
		$filter_data = array();
		$res = $this->common->get_data($sql,$filter_data);

		if($res['num_rows'] > 0) {
			foreach ($res['result_data'] as $key => $item) {
				$data[$key] = array(
					'id' => $item['id'],
					$filed_name => $item[$filed_name],
					'selected' => ''
				);

				// 根據傳進來的selected_id，判斷類型來做選中處理
				if(is_array($selected_id)) {
					$data[$key]['selected'] = (isset($selected_id[$item['id']])) ? 'selected' : '';
				} else {
					$data[$key]['selected'] = ($selected_id == $item['id']) ? 'selected' : '';
				}
			}
		}

		return $data;
	}

/**
 * 取得常用回覆下拉選單內容
 *
 * @param	int		$type			類型: 1: email、2: sms
 * @param	string	$selected_id	選中的ID
 * @return	array
 */

	public function get_message_common_reply($type='1', $selected_id='') {
		$data = array();

		$sql = "SELECT id, topic FROM message_common_reply WHERE type = ? ORDER BY modify_time DESC, create_time DESC";
		$filter_data = array($type);
		$res = $this->common->get_data($sql,$filter_data);
		if($res['num_rows'] > 0) {
			foreach ($res['result_data'] as $item) {
				$data[] = array(
					'id' => $item['id'],
					'topic' => $item['topic'],
					'selected' => ($selected_id != '' AND $selected_id == $item['id']) ? 'selected' : ''
				);
			}
		}

		return $data;
	}
}
?>