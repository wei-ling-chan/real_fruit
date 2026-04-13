<?php if (!defined("BASEPATH")) {
    exit("No direct script access allowed");
}

class Cms_album extends CMS_Controller
{
    public function __construct()
    {
        parent::__construct();

        // 定義各表格名稱 
        // *** 注意: 多階層分類需在資料庫端設定預存程序
        $this->category_table= "album_category";
        $this->category_map_table= "album_category_map";
        $this->category_trans_table= "album_category_trans";
        $this->list_table= "album_list";
        $this->list_trans_table= "album_list_trans";
        $this->pic_table = 'album_picture';

        $this->tag_table= "album_tag";
        $this->tag_trans_table= "album_tag_trans";

        // 定義各表格名稱(傳入View用)
        $this->data['table'] = array(
            "category_table" => $this->category_table,
            "category_map_table" => $this->category_map_table,
            "category_trans_table" => $this->category_trans_table,
            "list_table" => $this->list_table,
            "list_trans_table" => $this->list_trans_table,
            "tag_table" => $this->tag_table,
            "tag_trans_table"=> $this->tag_trans_table
        );

        //定義外鍵FK
        $this->category_foreign_id= "category_id";
        $this->list_foreign_id= "album_id";

        //定義主選單
        $_SESSION['left_list_main_class'] = 'cms_album';

        // 定義列表頁類型
        $this->data['list_show_type_label'] = $this->data['_phrase']['list_show_type'];
        $this->data['list_style_type_label'] = $this->data['_phrase']['block_status_type'];
        
        // 定義單一頁面類型
        $this->data['page_style_type_label'] = $this->data['_phrase']['page_style_type'];
        
        // list_pic_style_label 圖片列表格式
        $this->data['list_pic_style_label']   = isset($this->data['_phrase']['pic_style_type'])? $this->data['_phrase']['pic_style_type'] : '' ;

        //定義後臺資料夾名稱
        $this->function_folder= "album";

        //取得所有分類標籤
        $sql="SELECT tag.*, tag_trans.title, tag_trans.description, tag_trans.icon FROM {$this->tag_table} as tag 
                LEFT JOIN {$this->tag_trans_table} as tag_trans ON tag.id = tag_trans.tag_id
                WHERE tag_trans.language_code = ? ORDER BY tag.sort_id";        
        $res = $this->common->get_data($sql, array($this->data['_default_lang']),'MULTIPLE');
        $this->data['topic_tags'] = $res['result_data'];

        // 驗證是否有登入
        $this->is_login('cms/login');
         
    }

	public function album_category($parent_id=0, $page=1, $lang_code='')
	{
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

		// 產品分類初始化處理
		$this->_category_initialize($parent_id, 'list');
		$this->data['show_features'] = $this->show_features;

		// 定義選單		
		$_SESSION['left_list_sub_class'] = $this->category_table;

		//權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($this->data['uri_second']);

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 定義表格資料
        $this->data['table_list'] = array();

        $this->data['list_count'] = $this->common->get_data_f1("count({$this->list_foreign_id})", $this->category_map_table, "{$this->category_foreign_id} = ?", $parent_id);

		/**
		 * 定義頁面參數
		 *
		 * own_pages_url : 定義自身頁面連結
		 * add_pages_url : 定義新增連結
		 * multiple_del_pages_url : 定義多選刪除連結
		 * ajax_table_name : 定義ajax要處理的資料表名稱
		**/
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$parent_id}";
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/{$this->category_table}_add/{$parent_id}";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/{$this->category_table}_multiple_del/{$this->data['uri_second']}";
		$this->data['ajax_table_name'] = $this->category_table;
		$this->data['ajax_sort_cond'] = "parent_id = {$parent_id} ";

		/**
		 * 定義狀態參數
		 * status_label : 定義處理狀態名稱
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];

        // level為1才要移除上一頁
    	if($this->level == 1) {
    		// 定義返回上頁網址
    		$this->history_page->clearHistory();
    		$this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);
    	} else {
    		// 定義子分類的選單標題
    		$menu_topic.= "({$this->category_name})";

    		// 定義返回上頁網址
    		$this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);
    	}

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

		// 定義資料庫搜尋
		$sql = "SELECT {$this->category_trans_table}.*, category_main.*, 
                IFNULL(COUNT(DISTINCT category_detail.id), 0) AS category_num,
                       IFNULL(COUNT(DISTINCT {$this->category_map_table}.{$this->list_foreign_id}), 0) AS list_count
				FROM {$this->category_table} AS category_main
					LEFT JOIN {$this->category_table} AS category_detail ON category_main.id = category_detail.parent_id
                    LEFT JOIN {$this->category_trans_table} ON {$this->category_trans_table}.category_id = category_main.id AND language_code= ?
                    LEFT JOIN {$this->category_map_table} AS {$this->category_map_table} ON category_main.id = {$this->category_map_table}.category_id
				WHERE category_main.parent_id = ? ";
		$filter_data = array($lang_code, $parent_id);

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND ({$this->category_trans_table}.category_name LIKE ? ) ";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= "AND category_main.status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}

		$sql.= "GROUP BY category_main.id ORDER BY category_main.sort_id ";

		// 定義分頁需要的變數
		$page_variable = array(
			'page' => $page,								//當前頁數
			'base_url' => $this->data['own_pages_url'],		//分頁URL
			'per_page' => 30,								//每頁顯示筆數
			'uri_segment' => 4,								//URI哪一段為頁數
			'num_links' => 3,								//頁碼前後連結頁數
		);

		// 取得資料
		$return_data = $this->common->select_pages($sql,$filter_data,$page_variable);
		$this->data['table_list'] = $return_data['table_list'];
		$this->data['total_rows'] = $return_data['total_rows'];
		$this->data['total_page'] = $return_data['total_page'];

		// 整理資料
		foreach ($this->data['table_list'] as $key => $value) {
			// 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

			// 定義每筆資料的管理連結 & 文字
			$value['sub_url'] = "/{$this->data['uri_first']}/{$this->category_table}/{$value['id']}";
			$value['sub_url_title'] = "子分類({$value['category_num']})";
            $value['product_sort_url'] = "/{$this->data['uri_first']}/{$this->category_table}_map_sort/{$value['id']}";
            $value['product_sort_url_title'] = "列表排序({$value['list_count']})";

			// 定義每筆資料的操作連結
			$value['edit_url'] = "/{$this->data['uri_first']}/{$this->category_table}_edit/{$value['id']}";
			$value['del_url'] = "/{$this->data['uri_first']}/{$this->category_table}_del/{$value['id']}";

			$this->data['table_list'][$key] = $value;
		}
        // muki_printr($this->data['table_list']);exit;
		$this->load->view("/cms/{$this->function_folder}/{$this->category_table}.html",$this->data);
	}

	public function album_category_add($parent_id=0)
	{
		// 產品分類初始化處理
		$this->_category_initialize($parent_id, 'add');

		// 定義選單		
		$_SESSION['left_list_sub_class'] = $this->category_table;

		//權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        /**
         * 定義狀態參數
         *
         * pic_size : 圖片尺寸
         **/
        $this->data['pic_size']          = isset($this->data['_pic_size_list']["{$this->category_table}_pic"])? $this->data['_pic_size_list']["{$this->category_table}_pic_pc"] : $this->data['_pic_size_list']["default_md_pic"] ;
        $this->data['pic_mobile_size']   = isset($this->data['_pic_size_list']["{$this->category_table}_pic"])? $this->data['_pic_size_list']["{$this->category_table}_pic_mobile"] : $this->data['_pic_size_list']["default_sm_pic"] ;

		/**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
        **/
		$this->data['own_pages_title'] = "新增{$menu_topic}";
		$this->data['check_pages_url'] = '/'.$this->data['uri_first']."/{$this->category_table}_add_check";

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 紀錄上層ID
        $this->data['parent_id'] = $parent_id;
        // 紀錄層級
        $this->data['level'] = $this->level;

        // 取得最大排序
        $filter_data = array($parent_id);
		$this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1', $this->category_table, 'parent_id = ?', $parent_id);

        $this->data['form_list'] = array(
            'meta_title' => '',
            'meta_description' => '',
            'meta_keyword' => '',
            'head' => '',
        );
        $this->data['seo_page_hint'] = '/album/list/{path_name}';

        $this->load->view("/cms/{$this->function_folder}/{$this->category_table}_add.html",$this->data);
	}

	public function album_category_add_check()
	{
		// 輸入資料做XSS處理
        $not_xss_clean_data = array('content', 'head');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		// 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

		// 資料排序
		$sort_radio = $post_data['sort'];				// 排序類型
		$sort_value = $post_data['sort_value'];			// 排序值
		$sort_id = $this->sort->sort_add_cond($this->category_table, 'parent_id', $post_data['parent_id'], $sort_radio, $sort_value);

        //取現有多語系
        $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();   

		// 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id', 'sort', 'sort_value');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

        $head_raw_cat_add = $this->input->post('head', false);
        unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

        // $upload_files['pic_pc'] = [
        //     'files_elem_name' => 'pic_pc',
        //     'files_tmp_name' => $_FILES["pic_pc"]["tmp_name"],
        //     'pic_size' => isset($this->data['_pic_size_list']["{$this->category_table}_pic"])? $this->data['_pic_size_list']["{$this->category_table}_pic_pc"] : $this->data['_pic_size_list']["default_md_pic"],
        //     'upload_folder' => $this->function_folder,
        //     'ori_file_path' =>''
        // ]; 
        // $upload_files['pic_mobile'] = [
        //     'files_elem_name' => 'pic_mobile',
        //     'files_tmp_name' => $_FILES["pic_mobile"]["tmp_name"],
        //     'pic_size' => isset($this->data['_pic_size_list']["{$this->category_table}_pic_mobile"])? $this->data['_pic_size_list']["{$this->category_table}_pic_pc"] : $this->data['_pic_size_list']["default_sm_pic"],
        //     'upload_folder' => $this->function_folder,
        //     'ori_file_path' =>''
        // ]; 

        // // 圖檔上傳
        // $res= $this->_upload_file_process($upload_files);
        // if(!empty($res)){
        //     $input_data_all = array_merge($input_data_all, $res);
        // }

        // 取category_table欄位資料新增
        $input_data_main= $this->cms_common->unset_unused_postcolumn($this->category_table, $input_data_all);

        // 新增資料
        $data = array(
            'filed_data' => $input_data_main,
            'cond' => array()
        );

        $res = $this->common->command('insert',$this->category_table,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        // 如果路徑名稱為空值則補上預設id
        if($post_data['path_name']==''){
            $data = array(
                'filed_data' => [
                    'path_name' => $res['value']
                ],
                'cond' => array('id' => $res['value'])
            );
            $this->common->command('update',$this->category_table,$data);
        }

        $category_id = $res['value'];
        $input_data_all['category_id']= $category_id;

        $input_data_trans= $this->cms_common->unset_unused_postcolumn($this->category_trans_table, $input_data_all);

        foreach($language_code as $code){

            $input_data_trans['language_code']= $code;
            
            // 新增資料
            $data = array(
                'filed_data' => $input_data_trans,
                'cond' => array()
            );

            $this->common->command('insert', $this->category_trans_table,$data);

        }

        $path_name_final = $this->common->get_data_f1('path_name', $this->category_table, 'id = ?', array($category_id));
        $seo_url = $this->website_common->seo_canonical_path('album/list', $path_name_final);
        $seo_status = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
        foreach ($language_code as $code) {
            $this->website_common->upsert_seo_page_row(
                $seo_url,
                $code,
                array(
                    'name' => isset($post_data['category_name']) ? $post_data['category_name'] : '',
                    'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                    'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                    'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                    'analysis_code' => $head_raw_cat_add !== false ? $head_raw_cat_add : '',
                    'status' => $seo_status,
                ),
                $_SESSION['admin_info']['account']
            );
        }

		redirect($_SESSION['go_back_page']['url']);
	}

	public function album_category_edit($id, $lang_code='')
	{
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;
		// 定義選單		
		$_SESSION['left_list_sub_class'] = $this->category_table;

		//權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

		// 定義頁面參數
		$this->data['own_pages_title'] = "修改{$menu_topic}";
		$this->data['check_pages_url'] = '/'.$this->data['uri_first']."/{$this->category_table}_edit_check";

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();


        $res = $this->cms_common->get_category_map_data($id, $lang_code,$this->function_folder);
        $this->data['category_map_data'] = $res;
        // muki_printr($res);exit;

		// 顯示資料
		$sql = "SELECT category_trans.*, category.* FROM {$this->category_table} as category 
                    LEFT JOIN {$this->category_trans_table} as category_trans ON category.id = category_trans.category_id AND category_trans.language_code= ?
                    WHERE category.id = ? ";
        $filter_data[] = $lang_code;                    
		$filter_data[] = $id;

		$result_data = $this->common->select_edit($sql,$filter_data);

        $result_data['has_child']= $this->common->get_data_f1('count(id)', $this->category_table, "parent_id = ? ", $result_data['id']);        
        $this->data['form_list'] = $result_data;


        $max_level = $this->common->get_data_f1('max(level)', $this->category_table,'id = ?',$id);
        $concat_category_map = $id;
        $current_id = $id;

        for($level = $max_level; $level>1; $level--){
            $parent_id = $this->common->get_data_f1('parent_id', $this->category_table, "level = {$level} AND id = ?",$current_id);
            $concat_category_map = $parent_id.'||'.$concat_category_map;
            $current_id = $parent_id;
        }
        $this->data['form_list']['concat_category_map'] = $concat_category_map;

        $this->data['form_list']['lang_code'] = $lang_code;

        $pn_cat = isset($result_data['path_name']) ? $result_data['path_name'] : '';
        $seo_url_cat = $this->website_common->seo_canonical_path('album/list', $pn_cat);
        $this->data['seo_page_hint'] = $seo_url_cat !== '' ? $seo_url_cat : '/album/list/{path_name}';
        $this->website_common->merge_seo_into_form_meta($this->data['form_list'], $seo_url_cat, $lang_code);

        $this->data['pic_size']          = isset($this->data['_pic_size_list']["{$this->category_table}_pic"])? $this->data['_pic_size_list']["{$this->category_table}_pic_pc"] : $this->data['_pic_size_list']["default_md_pic"] ;
        $this->data['pic_mobile_size']   = isset($this->data['_pic_size_list']["{$this->category_table}_pic"])? $this->data['_pic_size_list']["{$this->category_table}_pic_mobile"] : $this->data['_pic_size_list']["default_sm_pic"] ;

        // $this->data['form_list']['pic_src']      = ($this->data['form_list']['pic_pc'] != '') ? "{$this->data['_upload_path']}/{$this->function_folder}/{$this->data['form_list']['pic_pc']}" : '';
        // $this->data['form_list']['pic_mobile_src']      = ($this->data['form_list']['pic_mobile'] != '') ? "{$this->data['_upload_path']}/{$this->function_folder}/{$this->data['form_list']['pic_mobile']}" : '';

		// 產品分類初始化處理
		$this->_category_initialize($this->data['form_list']['parent_id'], 'edit');

		$this->load->view("/cms/{$this->function_folder}/{$this->category_table}_edit.html",$this->data);
	}

	public function album_category_edit_check()
	{

		// 輸入資料做XSS處理
        $not_xss_clean_data = array('content', 'head');
        $post_data = muki_data_xssclean($this->input->post(),$not_xss_clean_data);

        // ===========================================================
        $map_data = $this->cms_common->get_category_map_data($post_data['id'], $post_data['lang_code'],$this->function_folder);
        $map_data = !empty($map_data)? $map_data: [];
        $list_data_in_category = [];
        
        // 取得修改前原始category_map的串接id及產品id
        foreach($map_data as $val){
            if(empty($val['concat_map_id'])){
                continue;
            }
            $list_data_in_category[] = $val[$this->list_foreign_id]; 
        }
              
        // 取得POST回傳那些產品          
        $post_list_data_arr = isset($post_data['list_id_in_category'])? $post_data['list_id_in_category']: array();
        
        // 比對回傳被取消選取的項目
        $remove_list_data_map = array_diff($list_data_in_category, $post_list_data_arr);

        if(!empty($remove_list_data_map)){
            // 如果POST回傳的有map已被取消選取, 則刪除對應map的資料
            foreach($remove_list_data_map as $p_id){

                // 拆分要刪除的map id
                $map_arr = explode("||", $map_data[$p_id]['concat_map_id']);
                foreach($map_arr as $val){
                    $data = array(
                        'filed_data' => array(),
                        'cond' => array('id' => $val)
                    );
                    $result = $this->common->command('delete',$this->category_map_table,$data);
                }
            }
        }
        
        // 比對回傳被新增的項目
        $add_list_data_map = array_diff($post_list_data_arr, $list_data_in_category);

        if(!empty($add_list_data_map)){
            // 如果POST回傳的產品要加入
            foreach($add_list_data_map as $p_id){
                // 拆分要新增的category id
                $category_arr = explode("||", $post_data['concat_category_map']);
                for($level=1; $level<= count($category_arr); $level++){
                    $index = $level-1;

                    $data = array(
                        'filed_data' => array(
                            $this->list_foreign_id => $p_id,
                            'node_type' => count($category_arr)==$level?'node': 'folder',
                            'parent_id' => $level>1? $category_arr[$index-1]: 0,
                            'category_id' => $category_arr[$index],
                            'level' => $level,
                            'sort_id' => $this->common->get_data_f1('max(sort_id)+1',$this->category_map_table)
                        ),
                        'cond' => array()
                    );
                    $res = $this->common->command('insert', $this->category_map_table, $data);
                }
            }
        }
        // ===================================================================

        // 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $old_path_name_cat = $this->common->get_data_f1('path_name', $this->category_table, 'id = ?', array($post_data['id']));

		// 顯示順序處理
		$sort_radio = $post_data['sort'];
		$old_sort = $post_data['old_sort'];
		$new_sort = intval($post_data['sort_value']);
		$sort_id = $this->sort->sort_edit_cond($this->category_table, 'parent_id', $post_data['parent_id'], $sort_radio, $old_sort, $new_sort);

		// 整理輸入資料
		$id = $post_data['id'];
		$append_data = array(
			'status' => isset($post_data['status']) ? $post_data['status'] : 0,
			'modify_time' => date('Y-m-d H:i:s'),
			'modifier' => $_SESSION['admin_info']['account']
		);

		$unset_data = array('id', 'sort', 'old_sort', 'sort_value', 'path_edit');
        if($post_data['path_name']==''){
            array_push($unset_data,'path_name');
        }

        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

        $head_raw_cat_edit = $this->input->post('head', false);
        unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

        // 定義電腦版舊上傳資料
        $filter_data   = array($id,$post_data['lang_code']);
        $old_file_pic_pc      = $this->common->get_data_f1('pic_pc', $this->category_trans_table, 'category_id = ? AND language_code = ? ', $filter_data);
        $pic_pc_ori_file = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file_pic_pc}";

        // 定義手機版舊上傳資料
        $filter_data   = array($id,$post_data['lang_code']);
        $old_file_pic_mobile      = $this->common->get_data_f1('pic_mobile', $this->category_trans_table, 'category_id = ? AND language_code = ? ', $filter_data);
        $pic_mobile_ori_file = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file_pic_mobile}";

        $upload_files['pic_pc'] = [
            'files_elem_name' => 'pic_pc',
            'files_tmp_name' => $_FILES["pic_pc"]["tmp_name"],
            'pic_size' => isset($this->data['_pic_size_list']["{$this->category_table}_pic"])? $this->data['_pic_size_list']["{$this->category_table}_pic_pc"] : $this->data['_pic_size_list']["default_md_pic"],
            'upload_folder' => $this->function_folder,
            'filename_prefix' => $this->category_table,
            'ori_file' => $old_file_pic_pc
        ]; 
        $upload_files['pic_mobile'] = [
            'files_elem_name' => 'pic_mobile',
            'files_tmp_name' => $_FILES["pic_mobile"]["tmp_name"],
            'pic_size' => isset($this->data['_pic_size_list']["{$this->category_table}_pic_mobile"])? $this->data['_pic_size_list']["{$this->category_table}_pic_pc"] : $this->data['_pic_size_list']["default_sm_pic"],
            'upload_folder' => $this->function_folder,
            'filename_prefix' => $this->category_table,
            'ori_file' => $old_file_pic_mobile
        ]; 

        // 圖檔上傳
        $res= $this->_upload_file_process($upload_files);
        if(!empty($res)){
            $input_data_all = array_merge($input_data_all, $res);
        }

        $input_data_main= $this->cms_common->unset_unused_postcolumn($this->category_table, $input_data_all);

		// 修改資料
		$data = array(
			'filed_data' => $input_data_main,
			'cond' => array('id' => $id)
		);

		$this->common->command('update', $this->category_table,$data,'cms_update_after',array("{$menu_data['short_name']}_CATEGORY_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        $input_data_trans= $this->cms_common->unset_unused_postcolumn($this->category_trans_table, $input_data_all);

        // 修改資料
        $data = array(
            'filed_data' => $input_data_trans,
            'cond' => array('category_id' => $id, 'language_code' => $post_data['lang_code'])
        );

        $this->common->command('update',$this->category_trans_table,$data);

        $new_path_name_cat = isset($input_data_main['path_name']) ? $input_data_main['path_name'] : $old_path_name_cat;
        if ($old_path_name_cat !== $new_path_name_cat && $old_path_name_cat !== '' && $new_path_name_cat !== '') {
            $this->website_common->rewrite_seo_canonical_url_changed(
                $this->website_common->seo_canonical_path('album/list', $old_path_name_cat),
                $this->website_common->seo_canonical_path('album/list', $new_path_name_cat)
            );
        }
        $seo_status_cat = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
        $this->website_common->upsert_seo_page_row(
            $this->website_common->seo_canonical_path('album/list', $new_path_name_cat),
            $post_data['lang_code'],
            array(
                'name' => isset($post_data['category_name']) ? $post_data['category_name'] : '',
                'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                'analysis_code' => $head_raw_cat_edit !== false ? $head_raw_cat_edit : '',
                'status' => $seo_status_cat,
            ),
            $_SESSION['admin_info']['account']
        );

		redirect($_SESSION['go_back_page']['url']);
	}

	public function album_category_del($id)
	{

		if($id == ''){
			redirect($_SESSION['go_back_page']['url']);
		}

		// 不是陣列就轉為陣列
        if(!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        foreach ($id as $del_key => $del_value) {
            // 取得要刪除的分類及其底下的子分類
            $sql = "SELECT id, parent_id FROM {$this->category_table} WHERE FIND_IN_SET(id, get_{$this->category_table}_child(?)) ";
            $filter_data = array($del_value);
            $res = $this->common->get_data($sql, $filter_data);

            foreach ($res['result_data'] as $key => $value) {
                $pn_del = $this->common->get_data_f1('path_name', $this->category_table, 'id = ?', array($value['id']));
                if ($pn_del !== '' && $pn_del !== null) {
                    $this->website_common->delete_seo_rows_by_canonical_url(
                        $this->website_common->seo_canonical_path('album/list', $pn_del)
                    );
                }
                $data = array(
                    'filed_data' => array(),
                    'cond' => array('id' => $value['id'])
                );

                // 資料刪除並重新排序
                $send_value = array("{$menu_data['short_name']}_CATEGORY_DEL","刪除{$menu_data['short_topic']} ID: ({$value['id']})",'resort_cond',array($this->category_table,'parent_id',$value['parent_id']));
                $this->common->command('delete',$this->category_table,$data,'cms_delete_after',$send_value);
            }
        }

		redirect($_SESSION['go_back_page']['url']);
	}

//列表-----------------------------------------------------------------------------------------------------------
    public function album_list($page=1, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_sub_class'] = $this->list_table;

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($this->data['uri_second']);

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 定義表格資料
        $this->data['table_list'] = array();

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * add_pages_url : 定義新增連結
         * multiple_del_pages_url : 定義多選刪除連結
         * ajax_table_name : 定義ajax要處理的資料表名稱
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/{$this->list_table}_info/";
        
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/{$this->list_table}_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = $this->list_table;

        /**
         * 定義狀態參數
         *
         * status_label : 定義處理狀態名稱
        **/
        $this->data['status_label'] = $this->data['_phrase']['status'];

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword' => '','status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 取得分類最大階層
        $this->data['category_max_level'] = $this->common->get_data_f1("ifnull(max(level),1)", $this->category_map_table);

        for($level=1; $level<=4; $level++)
        {

            $this->data["{$this->category_table}_{$level}"] = isset($post_data["{$this->category_table}_{$level}"])? $post_data["{$this->category_table}_{$level}"]: '' ;

            $parent_level= $level-1;            
            if($level==1){
                // 取得產品主分類
                $sql = "SELECT category.id, category_trans.category_name
                        FROM {$this->category_table} as category
                        LEFT JOIN {$this->category_trans_table} as category_trans ON category.id = category_trans.category_id AND category_trans.language_code= ? 
                        WHERE level = 1 AND status = 1
                        ORDER BY sort_id";
                $res = $this->common->get_data($sql, array($lang_code));
                $this->data["{$this->category_table}_1_num"] = $res['num_rows'];
                $this->data["{$this->category_table}_1_data"] = $res['result_data'];

                // 整理產品主分類資料
                foreach ($this->data["{$this->category_table}_1_data"] as $key => $value) {
                    // 當前搜尋該分類時紀錄選取
                    $value['selected'] = 0;
                    if($value['id'] == $this->data["{$this->category_table}_1"]) {
                        $value['selected'] = 1;
                    }
                    $this->data["{$this->category_table}_1_data"][$key] = $value;
                }

            } elseif($level>1 AND $this->data["{$this->category_table}_{$parent_level}"] != '') {
    
                $this->data["{$this->category_table}_{$level}_num"] = 0;
                $this->data["{$this->category_table}_{$level}_data"] = array();

                // 取得產品第N層分類
                $sql = "SELECT category.id, category_trans.category_name
                        FROM {$this->category_table} AS pc
                        LEFT JOIN {$this->category_trans_table} as category_trans ON category.id = category_trans.category_id AND category_trans.language_code= ?                         
                        WHERE parent_id = ? AND status = 1
                        ORDER BY sort_id";
                $filter_data = array($lang_code, $this->data["{$this->category_table}_{$parent_level}"]);
                $res = $this->common->get_data($sql, $filter_data);                        
                $this->data["{$this->category_table}_{$level}_num"] = $res["num_rows"];
                $this->data["{$this->category_table}_{$level}_data"] = $res["result_data"];

                // 整理產品分類資料
                foreach ($this->data["{$this->category_table}_{$level}_data"] as $key => $value) {
                    // 當前搜尋該分類時紀錄選取
                    $value["selected"] = 0;
                    if($value["id"] == $this->data["{$this->category_table}_{$level}"]) {
                        $value["selected"] = 1;
                    }
                    $this->data["{$this->category_table}_{$level}_data"][$key] = $value;
                }
            }
        }


        // 定義資料庫搜尋
        $sql = "SELECT list_trans.*, list.topic_tags, list.id, list.path_name, list.status, list.sort_id
                FROM {$this->list_table} AS list
                    LEFT JOIN {$this->list_trans_table} as list_trans ON list.id= list_trans.{$this->list_foreign_id} AND language_code='{$lang_code}'
                    LEFT JOIN {$this->category_map_table} as category_map ON list.id = category_map.{$this->list_foreign_id}
                WHERE 1=1 ";

        $filter_data=[];
        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= " AND (list_trans.{$this->function_folder}_name LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= " AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= " ORDER BY list.sort_id ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 30,                               //每頁顯示筆數
            'uri_segment' => 3,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得資料
        $return_data = $this->common->select_pages($sql,$filter_data,$page_variable);

        $this->data['table_list'] = $return_data['table_list'];
        $this->data['total_rows'] = $return_data['total_rows'];
        $this->data['total_page'] = $return_data['total_page'];

        // 整理資料
        $list = array();
        foreach ($this->data['table_list'] as $key => $value) {

            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 取出首次載入的圖片
            // 定義要載入的資料筆數
            $limit= 3;

            $res = $this->db->select('pic')->from('album_picture')
                    ->where('album_id', $value['id'])
                    ->where('status > 0')
                    ->order_by('sort_id', 'ASC')
                    ->limit($limit)
                    ->get()->result_array();
            $value['pic_arr'] = [];

            $pic_count =  $this->db->from('album_picture')
                    ->where('album_id', $value['id'])
                    ->where('status > 0')
                    ->order_by('sort_id', 'ASC')
                    ->count_all_results();

            $value['pic_limit'] = $limit;
            $value['pic_has_more'] = $pic_count>$limit? TRUE: FALSE;

            foreach($res as $item){
                $value['pic_arr'][]= $item['pic'];
            }

            // 解析產品所屬分類
            // 產品分類
            $category_map= $this->cms_common->arrange_category_map($this->function_folder, array($this->list_foreign_id=> $value[$this->list_foreign_id])); 
            $category_name_map='';
            foreach($category_map as $c_node_id => $map_data){
                $category_label= "<a href='/cms_{$this->function_folder}/{$this->category_table}_edit/{$c_node_id}' target='_blank'>{$map_data['category_name_map']}</a>";

                $category_name_map = $category_name_map==''? $category_label: $category_name_map.'<br>'.$category_label;
            }
            $value['category_name_map'] = $category_name_map;

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/{$this->list_table}_info/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/{$this->list_table}_del/{$value['id']}";

            $value['block_url'] = "/{$this->data['uri_first']}/{$this->function_folder}_block/{$value['id']}";


            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

            // 加上 分類標籤
            $tags = '';
            if($value['topic_tags']!='null' && !empty($value['topic_tags'])){
                $tags_arr = json_decode($value['topic_tags'],TRUE);

                foreach($tags_arr as $tag){
                    $tag_name = $this->common->get_data_f1('title',$this->tag_trans_table,'tag_id = ? AND language_code = ? ', array($tag,$lang_code));
                    $tags.= $tag_name.',';
                }
            }
            $list[$value['id']]['tag_name']= $tags!=''? $tags: '';

        }

        $this->data['table_list'] = $list;
        // muki_printr($this->data['table_list']);exit;

        $this->load->view("/cms/{$this->function_folder}/{$this->list_table}.html",$this->data);
    }

    public function album_list_info($id='', $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_sub_class'] = $this->list_table;

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        $this->data['lang_code'] = $lang_code;
        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size']          = isset($this->data['_pic_size_list']["{$this->list_table}_pic"])? $this->data['_pic_size_list']["{$this->list_table}_pic_pc"] : $this->data['_pic_size_list']["default_md_pic"] ;
        $this->data['pic_mobile_size']   = isset($this->data['_pic_size_list']["{$this->list_table}_pic"])? $this->data['_pic_size_list']["{$this->list_table}_pic_mobile"] : $this->data['_pic_size_list']["default_sm_pic"] ;

        // 產品分類
        $exist_category_map= $this->cms_common->get_category_map($this->category_table);
        $this->data['exist_category_map'] = $exist_category_map;

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1',$this->list_table, ' `status` > -2 ');

        if($id==''){ // 新增
            // 定義頁面參數
            $this->data['own_pages_title'] = "新增{$menu_topic}";                                                               //定義自身頁面標題
            $this->data['check_pages_url'] = '/'.$this->data['uri_first']."/{$this->list_table}_info_check";                   //定義處理頁面連結

            // 定義返回上頁網址
            $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

            // 設定預設欄位值
            $this->data['form_list']= [
                'album_id' => '',
                'path_name'=> $this->common->get_data_f1('ifnull(max(id),0) + 1',$this->list_table),
                'topic_tags'=> '',
                'topic_tags_array'=>'',
                'status'=> 1,
                'sort_id'=> $this->common->get_data_f1('ifnull(max(id),0) + 1',$this->list_table),
                'pic_src'=>'',
                'pic_mobile_src'=>'',

                'meta_title'=>'',
                'meta_description'=>'',
                'meta_keyword'=>'',
                'head'=>'',

                'category_map' =>array(
                    '0'=> array(
                        'category_id_map'=>'',
                        'category_name_map'=>''                        
                    )
                )
            ];

            // 取得多語系資料表欄位
            $fields= $this->cms_common->get_DB_field($this->list_trans_table,'escape', array('id'));
            foreach($fields as $val){
                $this->data['form_list'][$val['name']]= '';
            }

            $this->data['seo_page_hint'] = '/album/detailed/{path_name}';

        } else{ //編輯

            // 定義頁面參數
            $this->data['own_pages_title'] = "修改{$menu_topic}分類";                                                   //定義自身頁面標題
            $this->data['check_pages_url'] = "/{$this->data['uri_first']}/{$this->list_table}_info_check";                  //定義處理頁面連結

            // 定義返回上頁網址
            $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

            $sql = "SELECT list_trans.*, list.path_name, list.status, list.sort_id, list.topic_tags, 
                        IF(list_trans.pic_pc IS NOT NULL, CONCAT('{$this->data['_upload_path']}/{$this->function_folder}/', list_trans.pic_pc), '') AS pic_src, 
                        IF(list_trans.pic_mobile IS NOT NULL, CONCAT('{$this->data['_upload_path']}/{$this->function_folder}/', list_trans.pic_mobile), '') AS pic_mobile_src 

                        FROM {$this->list_table} AS list 
                        LEFT JOIN {$this->list_trans_table} as list_trans ON list.id= list_trans.{$this->list_foreign_id} AND language_code= ? WHERE list.id = ?  ";

            $filter_data = array($lang_code, $id);
            $result_data = $this->common->select_edit($sql,$filter_data);

            // 將JSON編碼欄位decode
            //設定JSON格式欄位decode後的數量
            $json_col=array();
            $col_num=array();

            foreach($result_data as $col => $value){
                if(in_array($col,$json_col)){
                    if($value!=''){
                        $json_data= json_decode($value, TRUE);
                        if($json_data!=''){
                            foreach($json_data as $key => $data){
                                $result_data[$key]= $data;
                            }                               
                        }
                    } 
                    unset($result_data[$col]);  

                    //給予指定欄位數的欄位預設空值
                    for($num=1;$num<=$col_num[$col]; $num++){
                        if(!isset($result_data[$col.$num])){
                            $result_data[$col.$num]='';
                        }
                    }  
               
                } 
            }
            $this->data['form_list'] = $result_data;

            $this->data['form_list']['topic_tags_array'] = json_decode($result_data['topic_tags'],TRUE);


            $res= $this->cms_common->arrange_category_map($this->function_folder, array($this->list_foreign_id=> $id)); 
            $this->data['form_list']['category_map'] = $res;

            $pn_list = isset($result_data['path_name']) ? $result_data['path_name'] : '';
            $seo_url_list = $this->website_common->seo_canonical_path('album/detailed', $pn_list);
            $this->data['seo_page_hint'] = $seo_url_list !== '' ? $seo_url_list : '/album/detailed/{path_name}';
            $this->website_common->merge_seo_into_form_meta($this->data['form_list'], $seo_url_list, $lang_code);

            $send_data =array(
                'album_id' => $id,
                'lang_code' => $lang_code
            );
    // muki_printr($this->data['form_list']);exit;
            $this->album_picture($send_data);


        }
        $this->load->view("/cms/{$this->function_folder}/{$this->list_table}_info.html",$this->data);
    }

    public function album_list_info_check()
    {

        //取現有多語系
        $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();  

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content', 'head');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        
        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $old_path_name_list = '';
        if ($post_data[$this->list_foreign_id] != '') {
            $old_path_name_list = $this->common->get_data_f1('path_name', $this->list_table, 'id = ?', array($post_data[$this->list_foreign_id]));
        }

        // // 取得舊圖檔, 沒有則設為空值
        // $old_file_pic_pc= $this->common->get_data_f1("ifnull(pic_pc,'')",$this->list_trans_table,"{$this->list_foreign_id} = ? ",$post_data[$this->list_foreign_id]);
        // $old_file_pic_mobile= $this->common->get_data_f1("ifnull(pic_mobile,'')",$this->list_trans_table,"{$this->list_foreign_id} = ? ",$post_data[$this->list_foreign_id]);

        // $upload_files['pic_pc'] = [
        //     'files_elem_name' => 'pic_pc',
        //     'files_tmp_name' => $_FILES["pic_pc"]["tmp_name"],
        //     'pic_size' => isset($this->data['_pic_size_list']["{$this->category_table}_pic"])? $this->data['_pic_size_list']["{$this->category_table}_pic_pc"] : $this->data['_pic_size_list']["default_md_pic"],
        //     'upload_folder' => $this->function_folder,
        //     'filename_prefix' => $this->list_table,
        //     'ori_file' => $old_file_pic_pc
        // ]; 
        // $upload_files['pic_mobile'] = [
        //     'files_elem_name' => 'pic_mobile',
        //     'files_tmp_name' => $_FILES["pic_mobile"]["tmp_name"],
        //     'pic_size' => isset($this->data['_pic_size_list']["{$this->category_table}_pic_mobile"])? $this->data['_pic_size_list']["{$this->category_table}_pic_pc"] : $this->data['_pic_size_list']["default_sm_pic"],
        //     'upload_folder' => $this->function_folder,
        //     'filename_prefix' => $this->list_table,
        //     'ori_file' => $old_file_pic_mobile
        // ]; 

        // // 圖檔上傳
        // $res= $this->_upload_file_process($upload_files);
        // if(!empty($res)){
        //     $post_data = array_merge($post_data, $res);
        // }
            
        if($post_data[$this->list_foreign_id]==''){ // 新增

            // 資料排序
            $sort_radio = $post_data['sort'];               // 排序類型
            $sort_value = $post_data['sort_value'];         // 排序值
            $sort_id = $this->sort->sort_add_command($this->list_table,' `status` > -2 ',$sort_radio,$sort_value);

            // 整理輸入資料
            $append_data = array( 
                'title' => isset($post_data['album_name']) ? $post_data['album_name'] : '', //預設title與 album_name相同
                'topic_tags' => json_encode($post_data['topic_tags'],JSON_UNESCAPED_UNICODE),
                'sort_id' => $sort_id,
                'status' => isset($post_data['status']) ? $post_data['status'] : 0,
                'create_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );

            $unset_data = array('id','sort','sort_value');
            $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

            $head_raw_list_add = $this->input->post('head', false);
            unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

            $input_data_main= $this->cms_common->unset_unused_postcolumn($this->list_table, $input_data_all);

            
            // 新增資料
            $data = array(
                'filed_data' => $input_data_main,
                'cond' => array()
            );

            $res = $this->common->command('insert',$this->list_table,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}分類"));

            // 如果路徑名稱為空值則補上預設id
            if($post_data['path_name']==''){
                $data = array(
                    'filed_data' => [
                        'path_name' => $res['value']
                    ],
                    'cond' => array('id' => $res['value'])
                );
                $this->common->command('update',$this->list_table,$data);
            }

            $list_id = $res['value'];
            $input_data_all[$this->list_foreign_id]= $list_id;

            $input_data_trans= $this->cms_common->unset_unused_postcolumn($this->list_trans_table, $input_data_all);

            foreach($language_code as $code){

                $input_data_trans['language_code']= $code;
                // 新增資料
                $data = array(
                    'filed_data' => $input_data_trans,
                    'cond' => array()
                );
                $this->common->command('insert',$this->list_trans_table,$data);
            }

            $path_name_final_list = $this->common->get_data_f1('path_name', $this->list_table, 'id = ?', array($list_id));
            $seo_url_list_add = $this->website_common->seo_canonical_path('album/detailed', $path_name_final_list);
            $seo_status_list_add = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
            foreach ($language_code as $code) {
                $this->website_common->upsert_seo_page_row(
                    $seo_url_list_add,
                    $code,
                    array(
                        'name' => isset($post_data['album_name']) ? $post_data['album_name'] : '',
                        'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                        'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                        'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                        'analysis_code' => $head_raw_list_add !== false ? $head_raw_list_add : '',
                        'status' => $seo_status_list_add,
                    ),
                    $_SESSION['admin_info']['account']
                );
            }

            //整理順序
            $this->sort->resort_command($this->list_table, ' `status` > -2 ');

        } else{ // 編輯

            // 顯示順序處理
            $sort_radio = $post_data['sort'];
            $old_sort = $post_data['old_sort'];
            $new_sort = intval($post_data['sort_value']);
            $sort_id = $this->sort->sort_edit_command($this->list_table, ' `status` > -2 ',$sort_radio,$old_sort,$new_sort);

            $list_id = $post_data[$this->list_foreign_id];
            // muki_printr($post_data);exit;

            $append_data = array(
                'title' => isset($post_data['album_name']) ? $post_data['album_name'] : '', //預設title與 album_name相同
                'topic_tags' => isset($post_data['topic_tags'])? json_encode($post_data['topic_tags'],JSON_UNESCAPED_UNICODE): '',            
                'sort_id' => $sort_id,
                'status' => isset($post_data['status']) ? $post_data['status'] : 0,
                'create_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );

            $submitted_path_name = isset($post_data['path_name']) ? trim((string) $post_data['path_name']) : '';
	        $unset_data = array($this->list_foreign_id,'sort', 'old_sort' ,'sort_value','language_code','path_edit','category_map');
            if($submitted_path_name === ''){
                array_push($unset_data,'path_name');
            }
	        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

            $head_raw_list_edit = $this->input->post('head', false);
            unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

            //更新排序
            $res= $this->cms_common->arrange_db_sort($this->list_table,$input_data_all['sort_id']);

            $input_data_main = $this->cms_common->unset_unused_postcolumn($this->list_table,$input_data_all);


            if($post_data['language_code']== $this->data['_default_lang']){
                // 路徑名稱屬於主表欄位；未開啟修改時必須保留舊值，避免被寫成空字串
                if ($submitted_path_name === '') {
                    $input_data_main['path_name'] = $old_path_name_list;
                } else {
                    $input_data_main['path_name'] = $submitted_path_name;
                }
                // 修改資料
                $data = array(
                    'filed_data' => $input_data_main,
                    'cond' => array('id' => $post_data[$this->list_foreign_id])
                );
                $res = $this->common->command('update',$this->list_table,$data,'cms_update_after',array("{$menu_data['short_name']}_INFO_EDIT","修改{$menu_data['short_topic']} - ID: ({$post_data[$this->list_foreign_id]})"));
            }


            $input_data_trans = $this->cms_common->unset_unused_postcolumn($this->list_trans_table,$input_data_all);

            // 修改資料
            $data = array(
                'filed_data' => $input_data_trans,
                'cond' => array($this->list_foreign_id => $post_data[$this->list_foreign_id], 'language_code' => $post_data['language_code'])
            );
            $res = $this->common->command('update',$this->list_trans_table,$data);

            // path_name 屬於主表欄位，SEO 改寫以本次送出的值為準，避免再查 DB 取值不一致
            $new_path_name_list = $submitted_path_name !== '' ? $submitted_path_name : $old_path_name_list;
            if ($new_path_name_list === '') {
                $new_path_name_list = $this->common->get_data_f1('path_name', $this->list_table, 'id = ?', array($post_data[$this->list_foreign_id]));
            }
            if ($old_path_name_list !== $new_path_name_list && $old_path_name_list !== '' && $new_path_name_list !== '') {
                $old_seo_url = $this->website_common->seo_canonical_path('album/detailed', $old_path_name_list);
                $new_seo_url = $this->website_common->seo_canonical_path('album/detailed', $new_path_name_list);
                // 主表 path_name 變更需同步所有語系 URL：直接批次改寫 seo.url
                $parsed_old = $this->website_common->resolve_seo_url_variants($old_seo_url);
                if (!empty($parsed_old['variants'])) {
                    $this->db->where_in('url', $parsed_old['variants'])->update('seo', array(
                        'url' => $new_seo_url,
                        'type' => $this->website_common->seo_page_type_from_canonical_url($new_seo_url),
                        'modify_time' => date('Y-m-d H:i:s'),
                        'modifier' => $_SESSION['admin_info']['account']
                    ));
                }
                // 若歷史資料是完整網址格式（含網域），再做一次片段替換，避免漏改
                $old_simple = 'album/detailed/' . $old_path_name_list;
                $new_simple = 'album/detailed/' . $new_path_name_list;
                $this->db->query(
                    "UPDATE seo SET url = REPLACE(url, ?, ?), type = ?, modify_time = ?, modifier = ? WHERE url LIKE ?",
                    array($old_simple, $new_simple, $this->website_common->seo_page_type_from_canonical_url($new_seo_url), date('Y-m-d H:i:s'), $_SESSION['admin_info']['account'], '%' . $old_simple . '%')
                );
            }

            // 補強同步：若 seo 仍停在初始 /album/detailed/{album_id}，強制改寫到目前 path_name
            if ($new_path_name_list !== '') {
                $target_seo_url = $this->website_common->seo_canonical_path('album/detailed', $new_path_name_list);
                $legacy_id_url = $this->website_common->seo_canonical_path('album/detailed', $post_data[$this->list_foreign_id]);
                if ($legacy_id_url !== '' && $legacy_id_url !== $target_seo_url) {
                    $legacy_parsed = $this->website_common->resolve_seo_url_variants($legacy_id_url);
                    if (!empty($legacy_parsed['variants'])) {
                        $this->db->where_in('url', $legacy_parsed['variants'])->update('seo', array(
                            'url' => $target_seo_url,
                            'type' => $this->website_common->seo_page_type_from_canonical_url($target_seo_url),
                            'modify_time' => date('Y-m-d H:i:s'),
                            'modifier' => $_SESSION['admin_info']['account']
                        ));
                    }
                }
            }
            $seo_status_list_edit = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
            $this->website_common->upsert_seo_page_row(
                $this->website_common->seo_canonical_path('album/detailed', $new_path_name_list),
                $post_data['language_code'],
                array(
                    'name' => isset($post_data['album_name']) ? $post_data['album_name'] : '',
                    'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                    'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                    'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                    'analysis_code' => $head_raw_list_edit !== false ? $head_raw_list_edit : '',
                    'status' => $seo_status_list_edit,
                ),
                $_SESSION['admin_info']['account']
            );

        }

        if($post_data['language_code']== $this->data['_default_lang']){
            $data = array(
                'filed_data' => array(),
                'cond' => array($this->list_foreign_id=> $list_id)
            );
            $res = $this->common->command('delete', $this->category_map_table, $data);
            if(isset($post_data['category_map']) AND !empty($post_data['category_map'][0])){

                foreach($post_data['category_map'] as $key => $category_data)
                {
                    // 切分出各層id
                    $res = explode('||', $category_data);
                    $category_map=array();
                    foreach($res as $key => $val){
                        $category_map[$key+1] = $val;
                    }
                    for($level=1; $level<=count($category_map); $level++){

                        // 第N層分類
                        $data = array(
                            'filed_data' => array(
                                $this->list_foreign_id=> $list_id,
                                'node_type' => $level<count($category_map)? 'folder': 'node',
                                'parent_id' => $level==1? 0: $category_map[$level-1],
                                'category_id' => $category_map[$level], //$post_data['album_category_1']
                                'level' => $level,
                                'sort_id' => 1
                            ),
                            'cond' => array()
                        );
                        $res = $this->common->command('insert', $this->category_map_table, $data);

                    }

                }

            } 
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    public function album_list_del($id)
    {

        if ($id == '') {
            redirect($_SESSION['go_back_page']['url']);
        }

        // 不是陣列就轉為陣列
        if (!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data      = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得要刪除的檔案
        $sql         = "SELECT {$this->list_table}.id, {$this->list_table}.path_name, {$this->pic_table}.pic FROM {$this->list_table} 
                        LEFT JOIN {$this->pic_table} ON {$this->list_table}.id = {$this->pic_table}.album_id 
                        WHERE {$this->list_table}.id IN ? ";        $filter_data = array($id);
        $res         = $this->common->get_data($sql, $filter_data);
        foreach ($res['result_data'] as $key => $value) {
            if (isset($value['path_name']) && $value['path_name'] !== '' && $value['path_name'] !== null) {
                $this->website_common->delete_seo_rows_by_canonical_url(
                    $this->website_common->seo_canonical_path('album/detailed', $value['path_name'])
                );
            }
            $data = array(
                'filed_data' => array(),
                'cond'       => array('id' => $value['id']),
            );

            // 定義刪除檔案路徑
            $del_file_path = array(
                ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$value['pic']}",
                ".{$this->data['_upload_path']}/album/{$value['pic']}",
            );

            // 資料刪除
            $send_value = array("{$menu_data['short_name']}_DEL", "刪除{$menu_data['short_topic']} ID: ({$value['id']})", '', array(), $del_file_path);
            $res = $this->common->command('delete', $this->list_table, $data, 'cms_delete_after', $send_value);
        }
        //整理順序
        $this->sort->resort_command($this->list_table, ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function album_list_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->album_list_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

//圖片上傳-----------------------------------------------------------------------------------------------------------
    private function album_picture($send_data)
    {
        $this->data['album_id'] = $send_data['album_id'];
        $this->data['lang_code'] = $send_data['lang_code'];

        /**
         * 定義頁面參數
         *
         * upload_check_pages_url : 定義上傳處理頁面連結
         * picture_check_pages_url : 定義處理頁面連結
         * ajax_table_name : 定義ajax要處理的資料表名稱
         * ajax_table_name : 定義ajax要處理的資料表名稱
        **/
        $this->data['upload_check_pages_url'] = "/{$this->data['uri_first']}/album_picture_upload";
        $this->data['picture_check_pages_url'] = "/{$this->data['uri_first']}/album_picture_check";
        $this->data['ajax_table_name'] = "album_picture";
        $this->data['ajax_sort_cond'] = "album_id = {$this->data['album_id']} ";

        // 取得產品圖片
        $sql = "SELECT album_picture.id, album_picture.album_id, album_picture.pic, album_picture.alt, album_picture.list_show,
                    album_picture.sort_id, album_picture.status
                FROM album_list AS album_list
                    INNER JOIN album_picture AS album_picture ON album_list.id = album_picture.album_id
                WHERE album_list.id = ? 
                ORDER BY album_picture.sort_id ";
        $filter_data = array($this->data['album_id']);
        $res = $this->common->get_data($sql, $filter_data);
        $this->data['picture_num'] = $res['num_rows'];
        $this->data['picture_data'] = $res['result_data'];

        // 整理資料
        foreach ($this->data['picture_data'] as $key => $value) {
            // 定義圖片路徑
            $value['pic_src'] = "{$this->data['_upload_path']}/album/{$value['pic']}";

            // 定義每筆資料的操作連結
            $value['set_list_show_url'] = "/{$this->data['uri_first']}/album_picture_set_list_show/{$value['album_id']}/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/album_picture_del/{$value['id']}";

            $this->data['picture_data'][$key] = $value;
        }

        return;
    }

    public function album_picture_upload()
    {
        $table_name = 'album_picture';
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品圖片數量
        $filter_data = array($post_data['album_id']);
        $picture_num = $this->common->get_data_f1('COUNT(id)', $table_name, 'album_id = ?', $filter_data);

        // 記錄上傳資料
        $files_elem_name = 'pic';							//上傳元素名稱
        $files_tmp_name = $_FILES["pic"]["tmp_name"];		//上傳檔案暫存檔名

        /** 定義上傳設定
         * upload_path: 上傳路徑
         * file_name: 定義檔案名稱
         * allowed_types: 允許上傳檔類型
         * max_size: 檔案大小限制
         * multi: 多檔上傳設定
         *		=> all : 僅在上傳所有文件時才上傳
        *		=> halt : 第一次遇到錯誤後暫停上傳
        *		=> ignore : 忽略錯誤並繼續上傳剩餘的文件
        *
        **/
        $upload_config = array(
            'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
            'file_name' => 'album_picture_'.date("YmdHis".rand(1,999999)),
            'allowed_types' => '*',
            'max_size' => '102400000',
            'multi' => 'all'
        );

        $result_data =  muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

        // 資料排序，放最後一筆
        $sort_id = $this->sort->sort_add_cond($table_name,'album_id',$post_data['album_id'], 2, 1);

        foreach ($result_data as $key => $value) {
            // 取得圖片寬高設定
            $size_name = $this->data['_phrase']['pic_size_list']['album_pic'];
            $pic_data = muki_getPicSize($size_name);

            // 定議原檔路徑
            $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

            // 定義存檔路徑
            $save_path = ".{$this->data['_upload_path']}/album";

            // 判斷資料夾是否存在，不存在就建立
            $this->load->helper('file');
            muki_produced_dir($save_path);

            // 做縮圖
            // webp無法壓縮寬高則使用預設寬高
            if($_FILES["pic"]['type']=='image/webp'){
                copy("{$ori_path}/{$value['file_name']}", "{$save_path}/{$value['file_name']}");
            } else{
                muki_ImageResize("{$ori_path}/{$value['file_name']}", "{$save_path}/{$value['file_name']}", $pic_data['width'], $pic_data['height'], 80);
            }

            // 產品圖片為0，且是上傳的第一張產品圖片，預設其為列表圖片
            if($picture_num == 0 AND $key == 0) {
                $list_show = 1;
            } else {
                $list_show = 0;
            }

            // 整理輸入資料
            $append_data = array(
                'pic' => $value['file_name'],
                'list_show' => $list_show,
                'sort_id' => $sort_id++,
                'status' => 1,
                'create_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );
            $unset_data = array();
            $input_data[] = muki_data_arrange($post_data,$append_data,$unset_data);
        }


        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );
        $this->common->command('insert_batch',$table_name,$data,'cms_insert_batch_after');
        


    }

    // 設定圖片顯示於列表
    public function album_picture_set_list_show($album_id, $id)
    {
        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 定義資料表名稱
        $table_name = 'album_picture';

        if($album_id == '' OR $id == ''){
            redirect(!empty($_SESSION['go_back_page']['url']) ? $_SESSION['go_back_page']['url'] : site_url('cms_album'));
        }

        $data = array(
            'filed_data' => array(
                'list_show' => 0
            ),
            'cond' => array('album_id' => $album_id)
        );

        $this->db->trans_start();

        $this->common->command('update', $table_name, $data);

        $data = array(
            'filed_data' => array(
                'list_show' => 1
            ),
            'cond' => array('id' => $id)
        );

        $this->common->command('update', $table_name, $data,'cms_update_after',array("{$menu_data['short_name']}_PICTURE_BY_LIST_SHOW_EDIT","修改{$menu_data['short_topic']}{$album_step_topic}列表顯示狀態 產品ID: ({$album_id}) 圖片ID: {$id}"));

        $this->db->trans_complete();

        redirect(!empty($_SESSION['go_back_page']['url']) ? $_SESSION['go_back_page']['url'] : site_url('cms_album'));
    }

    // 產品圖片刪除
    public function album_picture_del($id)
    {
        // 定義資料表名稱
        $table_name = 'album_picture';

        if($id == ''){
            redirect(!empty($_SESSION['go_back_page']['url']) ? $_SESSION['go_back_page']['url'] : site_url('cms_album'));
        }

        // 不是陣列就轉為陣列
        if(!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得要刪除的檔案
        $sql = "SELECT id, album_id, pic FROM {$table_name} WHERE id IN ? ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql,$filter_data);

        foreach ($res['result_data'] as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value['id'])
            );

            // 定義刪除檔案路徑
            $del_file_path = array(
                ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$value['pic']}",
                ".{$this->data['_upload_path']}/{$this->data['_pic_size_list']['album_picture_pic']}/{$value['pic']}"
            );

            // 資料刪除
            $send_value = array("{$menu_data['short_name']}_PICTURE_DEL","刪除{$menu_data['short_topic']}{$album_step_topic} 產品ID: ({$value['album_id']}) 圖片ID: ({$value['id']})",'resort_cond',array($table_name,'album_id',$value['album_id']),$del_file_path);
            $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
        }

        redirect(!empty($_SESSION['go_back_page']['url']) ? $_SESSION['go_back_page']['url'] : site_url('cms_album'));
    }

    public function album_picture_check()
    {
        $table_name = 'album_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('album_picture');
        $album_step_topic = $this->common->get_data_f1('topic', 'album_step', 'name = ? ', $filter_data);

        // 紀錄產品ID
        $album_id = $post_data['album_id'];

        // 將預設語系的圖同步到其他語系
        if(isset($post_data['sync_pic'])){

            //取現有多語系
            $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();   
            $res= $this->db->select('*')->from('album_picture')->where('album_id',$post_data['album_id'])->where('language_code',$this->data['_default_lang'])->get()->result_array();

            if(isset($res[0])){
                foreach($language_code as $code){
                    if($code!=$this->data['_default_lang']){

                        //取該語系的圖片
                        $exist= $this->db->select('pic')->from('album_picture')->where('album_id',$post_data['album_id'])->where('language_code',$code)->get()->result_array();
                        if(isset($exist[0]['pic'])){
                            foreach($exist as $val){
                                $exist_pic[]= $val['pic'];
                            }
                            
                            foreach($res as $key => $pic_data){
                                if(!in_array($pic_data['pic'], $exist_pic)){
                                    // 新增未重複的圖片
                                    $append_data= array(
                                        'language_code' => $code,
                                        'modifier' => $_SESSION['admin_info']['account'],
                                        'create_time' => date('Y-m-d H:i:s'),
                                        'modify_time' => date('Y-m-d H:i:s'),
                                    );
                                    $unset_data= array('id');
                                    $input_data= muki_data_arrange($pic_data,$append_data, $unset_data);

                                    $data = array(
                                        'filed_data' => $input_data,
                                        'cond' => array()
                                    );
                                    $this->common->command('insert','album_picture',$data);
                                }
                            }

                        } else{
                            // 該語系無圖片,全部新增圖片
                            foreach($res as $key => $pic_data){

                                $append_data= array(
                                    'language_code' => $code,
                                    'modifier' => $_SESSION['admin_info']['account'],
                                    'create_time' => date('Y-m-d H:i:s'),
                                    'modify_time' => date('Y-m-d H:i:s'),
                                );
                                $unset_data= array('id');
                                $input_data= muki_data_arrange($pic_data,$append_data, $unset_data);

                                $data = array(
                                    'filed_data' => $input_data,
                                    'cond' => array()
                                );

                                $this->common->command('insert','album_picture',$data);
                            }
                        }
                    }
                }                
            }
        }



        // 產品儲存步驟
        $save_step_data = array(
            'album_id' => $album_id,
            'finish_step' => $post_data['finish_step'],
            'lang_code' => $post_data['lang_code'],
            'is_finish' => $post_data['is_finish'],
            'admin_logs_data' => array("{$menu_data['short_name']}_PICTURE_EDIT","修改{$menu_data['short_topic']}{$album_step_topic} ID: ({$album_id})")
        );
        $this->_album_save_step($save_step_data);

        // 取得產品下一步驟網址
        $next_step_url = $this->_get_album_next_step('album_picture', $album_id, 'edit', $post_data['lang_code']);

        redirect($next_step_url);
    }



//分類標籤-----------------------------------------------------------------------------------------------------------
    public function album_tag($page=1, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_sub_class'] = $this->tag_table;

        $table_name = $this->tag_table;
        $trans_table_name = $this->tag_trans_table;

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($this->data['uri_second']);

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 定義表格資料
        $this->data['table_list'] = array();

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * add_pages_url : 定義新增連結
         * multiple_del_pages_url : 定義多選刪除連結
         * ajax_table_name : 定義ajax要處理的資料表名稱
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/{$this->tag_table}_add/";

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/{$this->tag_table}_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = $this->tag_table;
        
        /**
         * 定義狀態參數
         *
         * status_label : 定義處理狀態名稱
        **/
        $this->data['status_label'] = $this->data['_phrase']['status'];

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        //取得所有技術支援列表資料
        $this->load->model('website_model');

        // 定義資料庫搜尋
        $sql = "SELECT tag.*, tag_trans.title, tag_trans.description, tag_trans.icon FROM {$table_name} AS tag
                LEFT JOIN {$trans_table_name} AS tag_trans ON tag.id = tag_trans.tag_id
                WHERE tag_trans.language_code = ? AND tag.status > -2 ";
        $filter_data = array($lang_code);

        $sql.= " ORDER BY sort_id ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 30,                               //每頁顯示筆數
            'uri_segment' => 3,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得資料
        $return_data = $this->common->select_pages($sql,$filter_data,$page_variable);

        $this->data['table_list'] = $return_data['table_list'];
        $this->data['total_rows'] = $return_data['total_rows'];
        $this->data['total_page'] = $return_data['total_page'];

        // 整理資料
        $list = array();
        $list_ids = '';
        $size_name = $this->data['_phrase']['pic_size_list']['default_icon'];

        foreach ($this->data['table_list'] as $key => $value) {

            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/{$this->tag_table}_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/{$this->tag_table}_del/{$value['id']}";

            // 定義圖示連結
            $value['pic_src'] = "{$this->data['_upload_path']}/{$this->function_folder}/{$value['icon']}";


            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

        }

        $this->data['table_list'] = $list;
        $this->data['language_code'] = $lang_code;

        $this->load->view("/cms/{$this->function_folder}/{$this->tag_table}.html",$this->data);
    }

    public function album_tag_add()
    {
        $table_name = $this->tag_table;
        $trans_table_name = $this->tag_trans_table;


        //取現有多語系
        $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();  

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['default_icon'];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // // 強制移除最後1筆記錄
        // $this->history_page->removeHistoryDesc();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1',$this->tag_table, ' `status` > -2 ');

        $old_file_pic_icon='';
        $upload_files['icon'] = [
            'files_elem_name' => 'icon',
            'files_tmp_name' => $_FILES["icon"]["tmp_name"],
            'pic_size' => isset($this->data['_pic_size_list']["{$this->tag_table}_icon"])? $this->data['_pic_size_list']["{$this->tag_table}_icon"] : $this->data['_pic_size_list']["default_icon"],
            'upload_folder' => $this->function_folder,
            'filename_prefix' => $this->list_table,
            'ori_file' => $old_file_pic_icon
        ]; 

        // 圖檔上傳
        $res= $this->_upload_file_process($upload_files);
        if(!empty($res)){
            $icon = $res['icon'];
        }

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $this->data['max_sort'],            
            'create_time' => date('Y-m-d H:i:s'),
            'modify_time' => date('Y-m-d H:i:s'),            
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data= array("check_all","language_code", "title", "description");
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$this->tag_table}_ADD","新增技術分類標籤"));
        $tag_id = $res['value'];

        // 同步新增多語系
        foreach($language_code as $code){

            // 新增資料
            // 整理輸入資料
            $append_data = array(
                'tag_id' => $tag_id,
                'language_code' => $code,
                'icon' =>$icon,
                'create_time' => date('Y-m-d H:i:s'),
                'modify_time' => date('Y-m-d H:i:s'),            
                'modifier' => $_SESSION['admin_info']['account']
            );
            $unset_data= array("check_all", "sort_id", "status");
            $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

            $data = array(
                'filed_data' => $input_data,
                'cond' => array()
            );
            $this->common->command('insert', $trans_table_name,$data);                
        }
        redirect("/cms_{$this->function_folder}/{$this->tag_table}");        
    }


    public function album_tag_edit($id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        $table_name = $this->tag_table;
        $trans_table_name = $this->tag_trans_table;

        // 定義選單
        $_SESSION['left_list_sub_class'] = $this->tag_table;

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}分類";                                                                   //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first']."/{$this->tag_table}_edit_check";                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        //取得所有技術支援列表資料
        $this->load->model('website_model');


        // 顯示資料
        $sql = "SELECT tag.*, tag_trans.title, tag_trans.description, tag_trans.icon FROM {$table_name} AS tag
        LEFT JOIN {$trans_table_name} AS tag_trans ON tag.id = tag_trans.tag_id
        WHERE tag_trans.language_code = ? AND tag.id = ? ";




        $filter_data = array($lang_code,$id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['default_icon'];
        // 定義圖片路徑
        $this->data['form_list']['icon_src'] = 
            ($this->data['form_list']['icon'] != '') ? 
            "{$this->data['_upload_path']}/{$this->function_folder}/{$this->data['form_list']['icon']}" : '';

        $this->data['form_list']['lang_code'] = $lang_code;

        $this->load->view("/cms/{$this->function_folder}/{$this->tag_table}_edit.html",$this->data);
    }

    public function album_tag_edit_check()
    {
        $table_name = $this->tag_table;
        $trans_table_name = $this->tag_trans_table;

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('description');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit_command($table_name, ' `status` > -2 ',$sort_radio,$old_sort,$new_sort);

        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','old_sort','sort_value');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);



        $filter_data = array($id,$post_data['lang_code']);
        $old_file_pic_icon= $this->common->get_data_f1('icon',$trans_table_name,'id = ? AND language_code = ? ',$filter_data);
        $upload_files['icon'] = [
            'files_elem_name' => 'icon',
            'files_tmp_name' => $_FILES["icon"]["tmp_name"],
            'pic_size' => isset($this->data['_pic_size_list']["{$this->tag_table}_icon"])? $this->data['_pic_size_list']["{$this->tag_table}_icon"] : $this->data['_pic_size_list']["default_icon"],
            'upload_folder' => $this->function_folder,
            'filename_prefix' => $this->list_table,
            'ori_file' => $old_file_pic_icon
        ]; 

        // 圖檔上傳
        $res= $this->_upload_file_process($upload_files);
        if(!empty($res)){
            $icon = $res;
            $input_data_all['icon'] = $res['icon'];
        }

        $input_data_main= $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);

        // 修改資料
        $data = array(
            'filed_data' => $input_data_main,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        $input_data_trans= $this->cms_common->unset_unused_postcolumn($trans_table_name, $input_data_all);

        // 修改資料
        $data = array(
            'filed_data' => $input_data_trans,
            'cond' => array('tag_id' => $id, 'language_code' => $post_data['lang_code'])
        );

        $this->common->command('update',$trans_table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        
        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2 ');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function album_tag_del($id)
    {
        $table_name = $this->tag_table;

        if ($id == '') {
            redirect($_SESSION['go_back_page']['url']);
        }

        // 不是陣列就轉為陣列
        if (!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data      = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得要刪除的檔案
        $sql         = "SELECT id FROM {$table_name} WHERE id IN ? ";
        $filter_data = array($id);
        $res         = $this->common->get_data($sql, $filter_data);

        foreach ($res['result_data'] as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond'       => array('id' => $value['id']),
            );

            // 資料刪除
            $this->common->command('delete', $table_name, $data);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function album_tag_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->album_tag_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    public function static($file_name=''){
        $this->data['file_name'] = $file_name;
        $this->load->view("/cms/static_demo.html",$this->data);
    }

/** ============================= 共用方法 ========================================== */

    /**
     * 分類初始化
     *
     * @param	int		$parent_id			上層ID
     * @param	string	$page_type			頁面類型(list:列表、add:新增頁面、edit:修改頁面)
     *
     */
    private function _category_initialize($parent_id, $page_type="list", $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        /**
         * 定義預設參數
        *
        * category_name : 定義分類名稱
        * level : 定義層級
        * category_max_level : 定義分類最大層級
        * show_features : 定義新增與管理功能是否開啟
        **/
        $this->category_name = '';
        $this->level = 1;
        $this->category_max_level = 4;
        $this->show_features = 1;

        // 上層ID不為0時執行
        if ($parent_id > 0){
            // 取得上層ID資料

            $sql = "SELECT c_trans.category_name, (IFNULL(level, 0) + 1) AS level
                    FROM {$this->category_table} as c
                    LEFT JOIN {$this->category_trans_table} as c_trans ON c.id= c_trans.category_id AND c_trans.language_code= ?
                    WHERE c.id = ? AND level < ? ";
            $filter_data = array($lang_code,$parent_id, $this->category_max_level);
            $res = $this->common->get_data($sql, $filter_data, 'SINGLE');

            // 有取得資料時紀錄上層ID的分類名稱與層級，反之限制其進入
            if($res['num_rows'] == 1) {
                $this->category_name = $res['result_data']['category_name'];
                $this->level = $res['result_data']['level'];
            } else {
                $_SESSION['SYSTEM_CODE'] = '0';
                $_SESSION['SYSTEM_MESSAGE'] = "系統僅支援{$this->category_max_level}層分類!";
                $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));     //設定一次性SESSION

                redirect($_SESSION['go_back_page']['url']);
            }
        }
        // 當前層級與最大層級相同時就關閉功能
        if($this->level == $this->category_max_level) {
            $this->show_features = 0;
        }

    }
    /**
     * 檔案上傳
     *
     * @param	int		$upload_files	    上傳檔案資訊
     * @param	string	$type			    檔案類型(pic:圖片、file:檔案)
     * @param	string	$lang_code			語系
     *
     */
    private function _upload_file_process($upload_files=[], $type="pic", $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        if(empty($upload_files)){
            return [];
        }

        $return_data= [];
        if($type=='pic'){

            // 圖檔上傳
            foreach($upload_files as $key => $file){
                $pic_size_pic_detail      = muki_getPicSize($file['pic_size']);

                /** 定義上傳設定
                 * upload_path: 上傳路徑
                 * file_name: 定義檔案名稱
                 * allowed_types: 允許上傳檔類型
                 * max_size: 檔案大小限制
                 **/
                $upload_config = array(
                    'upload_path'   => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                    'file_name'     => (isset($file['filename_prefix'])? $file['filename_prefix'].'_':'') .$file['files_elem_name'].'_'.date("YmdHis" . rand(1, 999999)),
                    'allowed_types' => '*',
                    'max_size'      => '102400000',
                );
                if(isset($file['ori_file']) && $file['ori_file']!=''){
                    $result_data = muki_files_upload($file['files_elem_name'], $file['files_tmp_name'], $upload_config, 
                                    ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}" . $file['ori_file'], 1);
                } else{
                    $result_data = muki_files_upload($file['files_elem_name'], $file['files_tmp_name'], $upload_config);
                }

                // 有上傳圖片才做圖片處理
                if ($result_data != '') {
                    $return_data[$file['files_elem_name']] = $result_data['file_name'];

                    // 判斷縮圖資料夾是否存在，不存在就建立
                    $thumb_dir = "assets/uploads/{$file['upload_folder']}/";
                    $this->load->helper('file');
                    muki_produced_dir($thumb_dir);

                    // 有就刪除舊縮圖
                    if(isset($file['ori_file']) && $file['ori_file']!=''){
                        muki_file_del('./assets/uploads/' . $file['upload_folder'] . '/' . $file['ori_file']);
                    }

                    // 排除不能壓縮的圖檔類型
                    $parts = explode('.', $result_data['file_name']);
                    $file_type = end($parts);

                    // 由於GIF縮圖會有問題, 直接轉存原檔
                    if($file_type=='gif' || $file_type=='webp'){
                        $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";
                        $save_path = './assets/uploads/' . $file['upload_folder'];
                        copy("{$ori_path}/{$result_data['file_name']}", "{$save_path}/{$result_data['file_name']}");

                    } else {
                        muki_ImageResize('assets/uploads/ori/' . $result_data['file_name'], $thumb_dir . $result_data['file_name'], $pic_size_pic_detail['width'], $pic_size_pic_detail['height'], 80);
                    }

                } 

            }


        } elseif($type=='file'){

            foreach($upload_files as $key => $file){
                $upload_config = array(
                    'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                    'file_name' => (isset($file['filename_prefix'])? $file['filename_prefix'].'_':'') .$file['files_elem_name'].'_'.date('YmdHis'.rand(1,999999)),
                    'allowed_types' => '*',
                    'max_size' => '102400000'
                );
    
                // 處理檔案上傳
                $product_file_dir = "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";
    
                $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$product_file_dir,'1');  
    
                // 處理存檔資訊
                $files_name = $_FILES['product_file']["name"]; //檔案原始名稱
                $product_files= $result_data['file_name']; // 上傳後儲存名稱

                $return_data[$file['files_elem_name']] = [
                    'file_name' => $files_name,
                    'product_files' => $product_files
                ];

            }
        } 

        return $return_data;
    }
}
