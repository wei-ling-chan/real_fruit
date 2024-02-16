<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 *
 * 定義產品model
 *
 */

class website_video_model extends CI_Model {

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
    
    public function get_category_list($search_data, $type = '', $language_code='tw')
    {
        $category_table= $type."_category";
        $trans_table= $category_table."_trans";
        if(!$this->db->table_exists($category_table)){ return; }

        $sql = "SELECT {$trans_table}.*,{$category_table}.* , CONCAT('/{$type}/list/',{$category_table}.path_name) as category_url 
        FROM {$category_table} 
        LEFT JOIN {$trans_table} ON {$trans_table}.category_id= {$category_table}.id AND {$trans_table}.language_code = ? 
        WHERE status = 1 ";

        $filter_data = array($language_code);

        // ID搜尋
        if (isset($search_data['id']) and $search_data['id'] !== '') {
            $sql .= "AND {$category_table}.id = ? ";
            $filter_data[] = $search_data['id'];
        }
        $sql .= "ORDER BY {$category_table}.sort_id ASC";

        $res = $this->common->get_data($sql, $filter_data, 'MULTIPLE');
        $res = $res['result_data'];

        foreach($res as $key =>$val){
            $res['category_url']= "/{$type}/list/{$val['path_name']}";
        }   

        return $res;
    }

    public function get_list_data($search_data, $type = '', $language_code='tw',$page_variable=array())
    {
        $list_table= $type."_list";
        if(!$this->db->table_exists($list_table)){ return; }

        $trans_table= $list_table."_trans";
        $list_foreign_id= $type."_id";

        $sql = "SELECT DISTINCT {$trans_table}.*, {$list_table}.*, 
                CONCAT('/{$type}/pages/',{$list_table}.path_name) as page_url 
                FROM {$list_table} 
                LEFT JOIN {$trans_table} ON {$trans_table}.{$list_foreign_id} = {$list_table}.id AND {$trans_table}.language_code = ? 
                WHERE status = 1 ";

        $filter_data = array($language_code);

        // category_id 搜尋
        if (isset($search_data['category_id']) and $search_data['category_id'] !== '') {
            $sql .= "AND {$list_table}.category_id = ? ";
            $filter_data[] = $search_data['category_id'];
        } 
        elseif(isset($search_data['id']) and $search_data['id'] !== ''){
        // ID 搜尋
            $sql .= "AND {$list_table}.id = ? ";
            $filter_data[] = $search_data['id'];
        }
        
        // 分類標籤搜尋,選填
        if(isset($search_data['tag_id']) and $search_data['tag_id'] != ''){
            // 篩選json閣室內的tags id
            $sql .= "AND {$list_table}.topic_tags LIKE ? ";
            $filter_data[] = "%\"".$search_data['tag_id']."\"%";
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
