<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 *
 * 定義產品model
 *
 */

class website_article_model extends CI_Model {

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
        $list_trans_table= $type."_list_trans";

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
            LEFT JOIN {$list_trans_table} AS list_trans ON list.id = list_trans.{$list_foreign_id} 

            WHERE map.{$list_foreign_id} IS NOT NULL AND category.status=1 AND category.id = ? 
            AND (list_trans.public_date IS NULL OR list_trans.public_date <= CURDATE())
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
        $list_trans_table= $type."_list_trans";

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
                LEFT JOIN {$list_trans_table} AS list_trans ON list.id = list_trans.{$list_foreign_id} 
                WHERE map.{$list_foreign_id} IS NOT NULL AND category.status=1 AND list.status>0
                AND (list_trans.public_date IS NULL OR list_trans.public_date <= CURDATE())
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
        $list_foreign_id= $type."_id";

        $sql = "SELECT DISTINCT {$trans_table}.*, {$list_table}.*, 
                CONCAT('/{$type}/pages/',{$list_table}.path_name) as page_url, 
                REPLACE({$trans_table}.page_source, '/application/views', '') as page_source 
                FROM {$list_table} 
                LEFT JOIN {$trans_table} ON {$trans_table}.{$list_foreign_id} = {$list_table}.id AND {$trans_table}.language_code = ? 
                LEFT JOIN {$map_table} ON {$list_table}.id = {$map_table}.{$list_foreign_id} 
                WHERE status = 1 
                AND ({$trans_table}.public_date IS NULL OR {$trans_table}.public_date <= CURDATE())";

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
        elseif(isset($search_data['index_show']) and $search_data['index_show'] !== ''){
        // index_show 搜尋
            $sql .= "AND {$list_table}.index_show = ? ";
            $filter_data[] = $search_data['index_show'];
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

        // 如果是單筆id搜尋, 並且是採用動態生成區塊的頁面, 則取動態區塊的資料
        if(isset($search_data['id']) && $search_data['id'] !== '' && $res['result_data'][0]['style_type']=='dynamic_block'){

            $block_table= $type."_block";
            $block_trans_table= $type."_block_trans";
            $block_foreign_id= $type."_block_id";

            $sql = "SELECT {$block_trans_table}.*, {$block_table}.*  
            FROM {$block_table} 
            LEFT JOIN {$block_trans_table} ON {$block_trans_table}.{$block_foreign_id} = {$block_table}.id AND {$block_trans_table}.language_code = ? 
            WHERE status = 1 AND {$block_table}.{$list_foreign_id} = ? 
            order by {$block_table}.sort_id";

            $filter_data = array($language_code, $search_data['id']);
            $list_data = $this->common->get_data($sql, $filter_data);

            $list_data= $list_data['result_data'];
            foreach($list_data as $key=> $val){
                $decode= json_decode($val['group_row_data'],TRUE);
                $list_data[$key]['group_row_data'] = isset($decode['group_row_data'])? $decode['group_row_data']: '';
            }
            $res['result_data'][0]['list_data']= $list_data;

        }

        return $res;
    }


}
