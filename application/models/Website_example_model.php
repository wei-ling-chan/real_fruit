<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Website_example_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();

		$phrase_list = $this->config->item('phrase');
		$this->upload_path = $phrase_list['upload_path'];			// 定義預設上傳路徑
		$this->upload_dir_list = $phrase_list['upload_dir_list'];	// 定義上傳資料夾列表
		$this->pic_size_list = $phrase_list['pic_size_list'];		// 定義圖片尺寸列表
	}

// 關於我們相關--------------------------------------------------------------------------------------

/**
 * 取得第一筆關於我們ID
 *
 * @return	int
 */

	public function get_about_us_first()
	{
		$filter_data = array();
		$first_id = $this->common->get_data_f1('id','about_us','status = 1');

		return $first_id;
	}

/**
 * 取得關於我們選單
 *
 * @param	int		$selected_id		選中的ID
 * @return	array
 */

	public function get_about_us_menu($selected_id='')
	{
		$sql = "SELECT id, topic FROM about_us WHERE status = 1 ORDER BY sort_id ";
		$filter_data = array();
		$res = $this->common->get_data($sql,$filter_data);

		if($res['num_rows'] > 0) {
			foreach ($res['result_data'] as $key => $value) {
				$value['url'] = "/website/about_us/{$value['id']}";
				$value['selected'] = ($selected_id != '' AND $selected_id == $value['id']) ? 1 : 0;

				$res['result_data'][$key] = $value;
			}
		}

		return $res;
	}

/**
 * 取得關於我們資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆，pages:分頁式
 * @param   array       $page_variable  分頁參數
 * @return  array
 */

    public function get_about_us_data($search_data, $type='MULTIPLE', $page_variable=array())
    {
        $sql = "SELECT id, topic, content
                FROM about_us
                WHERE status = 1 ";
        $filter_data = array();

        // ID搜尋
        if(isset($search_data['id']) AND $search_data['id'] !== '') {
            $sql.= "AND id = ? ";
            $filter_data[] = $search_data['id'];
        }

        $sql.= 'ORDER BY sort_id ';

        if($type == 'MULTIPLE' OR $type == 'SINGLE') {
            $res = $this->common->get_data($sql, $filter_data, $type);
        } else {
            $res = $this->common->select_pages($sql, $filter_data, $page_variable, 'website');
        }

        return $res;
    }

// 最新消息相關--------------------------------------------------------------------------------------

/**
 * 取得第一筆最新消息ID
 *
 * @param	int		$language_id		語系ID
 * @return	int
 */

	public function get_news_first()
	{
		$filter_data = array();
		$first_id = $this->common->get_data_f1('id', 'news', 'status = 1');

		return $first_id;
	}

/**
 * 取得最新消息選單
 *
 * @param	int		$selected_id		選中的ID
 * @return	array
 */

	public function get_news_menu($selected_id='')
	{
		$sql = "SELECT id, topic, pic, introduction
				FROM news
				WHERE status = 1
				ORDER BY sort_id ";
		$filter_data = array();
		$res = $this->common->get_data($sql,$filter_data);

		if($res['num_rows'] > 0) {
			foreach ($res['result_data'] as $key => $value) {
				// 定義圖片路徑
				$value['pic_src'] = "{$this->upload_path}/{$this->pic_size_list['news_pic']}/{$value['pic']}";

				// 定義連結
				$value['url'] = "/website/news/{$value['id']}";
				$value['selected'] = ($selected_id != '' AND $selected_id == $value['id']) ? 1 : 0;

				$res['result_data'][$key] = $value;
			}
		}

		return $res;
	}

/**
 * 取得最新消息資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆，pages:分頁式
 * @param   array       $page_variable  分頁參數
 * @return  array
 */

    public function get_news_data($search_data, $type='MULTIPLE', $page_variable=array())
    {
        $sql = "SELECT id, topic, public_date, content
                FROM news
                WHERE status = 1 ";
        $filter_data = array();

        // ID搜尋
        if(isset($search_data['id']) AND $search_data['id'] !== '') {
            $sql.= "AND id = ? ";
            $filter_data[] = $search_data['id'];
        }

        $sql.= 'ORDER BY public_date DESC ';

        if($type == 'MULTIPLE' OR $type == 'SINGLE') {
            $res = $this->common->get_data($sql, $filter_data, $type);
        } else {
            $res = $this->common->select_pages($sql, $filter_data, $page_variable, 'website');
        }

        return $res;
    }

// 檔案相關--------------------------------------------------------------------------------------

/**
 * 取得檔案資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆，pages:分頁式
 * @param   array       $page_variable  分頁參數
 * @return  array
 */

    public function get_files_data($search_data, $type='MULTIPLE', $page_variable=array())
    {
        // 查詢資料
        $sql = "SELECT id, name, files, files_ext, files_size, down_num,
        			   format(down_num,0) AS down_num_format
                FROM files_singel
                WHERE status = 1 ";

        $filter_data = array();

        // ID搜尋
        if(isset($search_data['id']) AND $search_data['id'] !== '') {
            $sql.= "AND id = ? ";
            $filter_data[] = $search_data['id'];
        }

        $sql.= "ORDER BY sort_id ";

        if($type == 'MULTIPLE' OR $type == 'SINGLE') {
            $res = $this->common->get_data($sql, $filter_data, $type);
        } else {
            $res = $this->common->select_pages($sql, $filter_data, $page_variable, 'website');
        }

        return $res;
    }

// 地圖相關--------------------------------------------------------------------------------------

/**
 * 取得座標資料
 *
 * @param   array       $search_data    搜尋資料
 * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆
 * @return  array
 */

    public function get_coordinate_data($search_data=array())
    {
        // 查詢加入收藏資料
        $is_favorite = '';
        $favorite_sql = '';
        if(isset($search_data['favorite_id']) AND $search_data['favorite_id'] != '') {
            $is_favorite = ", IF(favorite.member_id!=0,1,0) AS is_favorite";
            $favorite_sql = "LEFT JOIN member_favorite AS favorite ON favorite.favorite_id = main.id AND favorite.member_id = {$search_data['favorite_id']} ";
        }

        // 查詢資料
        $sql = "SELECT main.id, main.category_id, main.topic, main.zip_code, main.city_name, main.area_name, main.address,
                       main.latitude, main.longitude, main.sort_id,
                       CONCAT(main.zip_code, main.city_name, main.area_name, main.address) AS full_address {$is_favorite}
                FROM coordinate_list AS main
                    {$favorite_sql}
                WHERE main.status = 1 ";

        $filter_data = array();

        // 分類搜尋
        if(isset($search_data['category_id']) AND $search_data['category_id'] !== '' AND $search_data['category_id'] !== 0) {
            $sql.= "AND main.category_id = ? ";
            $filter_data[] = $search_data['category_id'];
        }

        // 定義關鍵字搜尋
        if(isset($search_data['keyword']) AND $search_data["keyword"] !== "") {
            $sql.= "AND (main.topic LIKE ? ) ";
            $filter_data[] = "%{$search_data["keyword"]}%";
        }

        $sql.= " GROUP BY main.id ORDER BY main.sort_id ASC ";

        $res = $this->common->get_data($sql, $filter_data);

        return $res;
    }
}