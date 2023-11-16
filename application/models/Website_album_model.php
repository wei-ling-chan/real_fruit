<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 *
 * 定義產品model
 *
 */

class website_industry_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();

		$phrase_list = $this->config->item('phrase');
		$this->upload_path = $phrase_list['upload_path'];			// 定義預設上傳路徑
		$this->upload_dir_list = $phrase_list['upload_dir_list'];	// 定義上傳資料夾列表
		$this->pic_size_list = $phrase_list['pic_size_list'];		// 定義圖片尺寸列表
	}
    /**
     * 取得產品資料
     *
     * @param   array       $search_data    搜尋資料
     * @param   string      $type           傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆，pages:分頁式
     * @return  array
     */

    public function get_industry_data($search_data=array(), $type='MULTIPLE')
    {

        $sql = "SELECT *
        FROM industry_list 
        WHERE industry_list.status > 0 ";
        
        $filter_data = array();

        if(isset($search_data['industry_id']) AND $search_data['industry_id']!=''){
            $sql .= " AND id = ? ";
            $filter_data[] = $search_data['industry_id'];
        }

        $sql .= " ORDER BY sort_id";

        $res = $this->common->get_data($sql, $filter_data);

        return $res;
    }

    public function get_industry_list()
    {

        $sql = "SELECT id, title, pic
        FROM industry_list 
        WHERE industry_list.status > 0 
        ORDER BY sort_id";

        $res = $this->common->get_data($sql);
        $res = $res['result_data'];


        return $res;
    }

}
