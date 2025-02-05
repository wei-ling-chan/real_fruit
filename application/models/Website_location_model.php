<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 *
 * 定義產品model
 *
 */

class website_location_model extends CI_Model {

	public function __construct()
	{
		parent::__construct();

		$phrase_list = $this->config->item('phrase');
		$this->upload_path = $phrase_list['upload_path'];			// 定義預設上傳路徑
		$this->upload_dir_list = $phrase_list['upload_dir_list'];	// 定義上傳資料夾列表
		$this->pic_size_list = $phrase_list['pic_size_list'];		// 定義圖片尺寸列表
	}

    public function get_id($table_name="",$path_name='')
    {
        if($table_name==''){ return; }

        $this->db->select('id')->from($table_name);

        if($path_name!=''){
            $this->db->where('path_name',$path_name);
        }

        $this->db->where('status = 1')->limit(1)->order_by('id');
        $res = $this->db->get()->result_array();  
        $res = isset($res[0]['id'])? $res[0]['id']: '';

        return $res;
    }

    public function get_list_data($search_data, $type = '', $language_code='tw',$page_variable=array())
    {
        $list_table= "company_list_location";
        $category_table= "location_category";
        if(!$this->db->table_exists($list_table)){ return; }

        $sql = "SELECT {$list_table}.*, {$category_table}.area, {$category_table}.district, 
                CONCAT('/{$type}/pages/',{$list_table}.path_name) as page_url
                FROM {$list_table} 
                LEFT JOIN {$category_table} 
                    ON {$category_table}.id = {$list_table}.category_id 
                      AND {$list_table}.category_id IS NOT NULL
                      AND {$list_table}.category_id != 0
                WHERE {$list_table}.status = 1 AND language_code = ? ";

        $filter_data = array($language_code);

        if(isset($search_data['id']) and $search_data['id'] !== ''){
        // ID 搜尋
            $sql .= "AND {$list_table}.id = ? ";
            $filter_data[] = $search_data['id'];
        }
        if(isset($search_data['category_id']) and $search_data['category_id'] !== ''){
        // ID 搜尋
            $sql .= "AND {$list_table}.category_id = ? ";
            $filter_data[] = $search_data['category_id'];
        }
        if(isset($search_data['area']) and $search_data['area'] !== ''){
        // ID 搜尋
            $sql .= "AND {$category_table}.area = ? ";
            $filter_data[] = $search_data['area'];
        }

        $sql .= "ORDER BY {$list_table}.sort_id ASC";

        if(!empty($page_variable)){

            $res = $this->common->select_pages($sql, $filter_data, $page_variable, 'Website');

        } else{
            $res = $this->common->get_data($sql, $filter_data);
        }

        return $res;
    }


}
