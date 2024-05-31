<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 *
 * 定義產品model
 *
 */

class website_album_model extends CI_Model {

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
    public function get_selected_category_map($category_id='', $type = '', $language_code='tw'){    

        $list_table= $type."_list";
        $category_table= $type."_category";
        $trans_table= $category_table."_trans";
        $map_table= $category_table."_map";
        $list_foreign_id= $type."_id";

        $category_list= array();

        if(!$this->db->table_exists($map_table) || empty($category_id)){ return; }

        $max_level= $this->common->get_data_f1('max(level)', $category_table);

        $current_category_id= $category_id;

        for($level= $max_level; $level>0; $level--){
            $sql = "SELECT category.id as category_id, category.parent_id, category.level, {$trans_table}.category_name, CONCAT('/{$type}/list/',category.path_name) as category_url 
            FROM {$category_table} AS category 
            LEFT JOIN {$trans_table} ON {$trans_table}.category_id = category.id AND {$trans_table}.language_code = ?
            LEFT JOIN {$map_table} AS map ON category.id = map.category_id 
            LEFT JOIN {$list_table} AS list ON map.{$list_foreign_id} = list.id 
            WHERE map.{$list_foreign_id} IS NOT NULL AND category.status=1 AND category.id = ? 
            group by list.id having count(list.id)>0
            order by category.sort_id";

            $filter_data = array($language_code,$current_category_id);
            
            $res = $this->common->get_data($sql, $filter_data,'SINGLE');

            if($res['num_rows']>0){
                $res = $res['result_data'];
                $current_category_id= $res['parent_id'];

                $category_list['category'.$res['level']]= $res['category_id'];
                $category_list['category_name'.$res['level']]=$res['category_name'];
                $category_list['category_path'.$res['level']]=$res['category_url'];    
            }

            if(!isset($category_list['category'.$level])){
                $category_list['category'.$level]= 0;
                $category_list['category_name'.$level]='';
                $category_list['category_path'.$level]='';   
            }

        }

        return $category_list;
    }

    public function get_category_map_list($search_data, $type = '', $language_code='tw'){

        $list_table= $type."_list";
        $category_table= $type."_category";
        $trans_table= $category_table."_trans";
        $map_table= $category_table."_map";
        $list_foreign_id= $type."_id";

        if(!$this->db->table_exists($map_table)){ return; }

        $max_level= $this->common->get_data_f1('max(level)', $category_table);

        $sql = "SELECT DISTINCT category.*, {$trans_table}.category_name, CONCAT('/{$type}/list/',category.path_name) as category_url 
                FROM {$category_table} AS category 
                LEFT JOIN {$trans_table} ON {$trans_table}.category_id = category.id AND {$trans_table}.language_code = ?
                LEFT JOIN {$map_table} AS map ON category.id = map.category_id 
                LEFT JOIN {$list_table} AS list ON map.{$list_foreign_id} = list.id 
                WHERE map.{$list_foreign_id} IS NOT NULL AND category.status=1 AND list.status>0
                order by category.sort_id";
            
        $filter_data = array($language_code);

        $res = $this->common->get_data($sql, $filter_data);
        $res = $res['result_data'];
    

        $category_list= array();
        
        foreach($res as $val){
            $category_list[$val['level']][]= $val;
        }
        ksort($category_list);
        
        return $category_list;
    }


    public function get_list_data($search_data, $type = '', $language_code='tw',$page_variable=array())
    {
        $list_table= $type."_list";
        if(!$this->db->table_exists($list_table)){ return; }

        $trans_table= $list_table."_trans";
        $map_table= $type."_category_map";
        $pic_table= $type."_picture";

        $list_foreign_id= $type."_id";

        $sql = "SELECT DISTINCT {$trans_table}.*, {$list_table}.*, CONCAT('/assets/uploads/{$type}/',{$pic_table}.pic) as pic, {$pic_table}.alt, 
                CONCAT('/{$type}/detailed/',{$list_table}.path_name) as page_url  
                FROM {$list_table} 
                LEFT JOIN {$trans_table} ON {$trans_table}.{$list_foreign_id} = {$list_table}.id AND {$trans_table}.language_code = ? 
                LEFT JOIN {$map_table} ON {$list_table}.id = {$map_table}.{$list_foreign_id} 
                LEFT JOIN {$pic_table} ON {$list_table}.id = {$pic_table}.{$list_foreign_id} AND {$pic_table}.list_show = 1 AND {$pic_table}.status = 1 
                WHERE {$list_table}.status = 1 ";

        $filter_data = array($language_code);

        // category_id 搜尋
        if (isset($search_data['category_id']) and $search_data['category_id'] !== '') {
            $sql .= "AND {$map_table}.category_id = ? ";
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

        // 是單筆詳細頁則取出圖片陣列
        if(isset($res['num_rows']) && $res['num_rows']==1){
            $id = $res['result_data'][0]['album_id'];
            
            $pic = $this->db->select("pic, alt")
                    ->from('album_picture')->where('album_id',$id)->where('status > 0')->order_by('sort_id', 'ASC')->get()->result_array();
            $res['result_data'][0]['pic_arr'] = [];
            foreach($pic as $item){
                $res['result_data'][0]['pic_arr'][] = $item;
            }
        }

        return $res;
    }


}
