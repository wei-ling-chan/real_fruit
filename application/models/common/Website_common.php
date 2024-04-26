<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Website_common extends CI_Model {

	public function __construct()
	{
		parent::__construct();

		$phrase_list = $this->config->item('phrase');
		$this->upload_path = $phrase_list['upload_path'];			// 定義預設上傳路徑
		$this->upload_dir_list = $phrase_list['upload_dir_list'];	// 定義上傳資料夾列表
		$this->pic_size_list = $phrase_list['pic_size_list'];		// 定義圖片尺寸列表
	}

/**
 * 取得個別頁面自訂SEO資訊
 *
 * @param	string		$url		頁面網址
 * @return	array
 */

	public function get_custom_seo($url,$lang='')
	{
		$data = array();

		$sql = "SELECT url, title, keyword, `desc`, analysis_code, body_content
				FROM seo
				WHERE url = ? AND status = 1 ";
		$filter_data = array('url' => $url);

		if($lang!=''){
			$sql.= " AND language_code = ? ";
			$filter_data[] = $lang;

		}


		$data = $this->common->get_data($sql,$filter_data,'SINGEL');

		return $data;
	}

/**
 * 取得首頁區塊資料
 *
 * @param	string	$code				區塊代碼
 * @return	array
 */

	public function get_index_block_data($code)
	{
		$info = array();

		$sql = "SELECT index_block.*
				FROM index_block AS index_block
				WHERE index_block.status = 1 ";
		$filter_data = array();

		// 根據區域代碼類型來取資料
		if(!is_array($code)) {
			$sql.= 'AND index_block.code = ?';
			$filter_data[] = $code;

			$res = $this->common->get_data($sql,$filter_data,'SINGLE');
		} else {
			$sql.= 'AND index_block.code IN ?';
			$filter_data[] = $code;

			$res = $this->common->get_data($sql,$filter_data,'MULTIPLE');

			// 整理資料
			$tmp_data = array();
			foreach ($res['result_data'] as $key => $value) {
				$tmp_data[$value['code']] = $value;
			}
			$res['result_data'] = $tmp_data;
		}

		return $res;
	}

/**
 * 取得首頁橫幅
 *
 * @return	array
 */

	public function get_index_banner()
	{
		$code = 'index_banner';

		$sql = "SELECT index_block_picture.id, index_block_picture.pic_pc, index_block_picture.url_link,
					   index_block_picture.is_open_another
				FROM index_block AS index_block
					LEFT JOIN index_block_picture AS index_block_picture ON index_block.id = index_block_picture.index_block_id
				WHERE index_block.code = ? AND index_block.status = 1 AND
					  index_block_picture.status = 1
				ORDER BY index_block_picture.sort_id ";
		$filter_data = array($code);
		$res = $this->common->get_data($sql,$filter_data);

		// 整理資料
		if ($res['num_rows'] > 0) {
			foreach ($res['result_data'] as $key => $value) {
				// 定義第一筆資料為預設選中
				$value['default_selected'] = ($key == 0) ? 1 : 0;

				// 定義圖片
				$value['pic_src_pc'] = ($value['pic_pc'] != '') ? "{$this->upload_path}/{$this->pic_size_list['index_banner_pc']}/{$value['pic_pc']}" : '';

				$res['result_data'][$key] = $value;
			}
		}


		return $res;
	}
}