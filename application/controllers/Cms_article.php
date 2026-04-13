<?php if (!defined("BASEPATH")) {
    exit("No direct script access allowed");
}

class Cms_article extends CMS_Controller
{
    public function __construct()
    {
        parent::__construct();

        // 定義各表格名稱 
        // *** 注意: 多階層分類需在資料庫端設定預存程序
        $this->category_table= "article_category";
        $this->category_map_table= "article_category_map";
        $this->category_trans_table= "article_category_trans";
        $this->list_table= "article_list";
        $this->list_trans_table= "article_list_trans";

        $this->block_table= "article_block";
        $this->block_trans_table= "article_block_trans";

        $this->tag_table= "article_tag";
        $this->tag_trans_table= "article_tag_trans";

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
        $this->list_foreign_id= "article_id";
        $this->block_foreign_id= "article_block_id";
        
        //定義主選單
        $_SESSION['left_list_main_class'] = 'cms_article';

        // 定義列表頁類型
        $this->data['list_show_type_label'] = $this->data['_phrase']['list_show_type'];
        $this->data['list_style_type_label'] = $this->data['_phrase']['block_status_type'];
        
        // 定義單一頁面類型
        $this->data['page_style_type_label'] = $this->data['_phrase']['page_style_type'];
        // 定義單一區塊類型
        $this->data['block_style_type_label'] = $this->data['_phrase']['block_style_type'];
        // 定義標題類型(H2~6或不做為標題)
        $this->data['block_head_type_label'] = $this->data['_phrase']['block_head_type'];

        $this->block_group_length = 5; // 群組資料的數量

        //定義後臺資料夾名稱
        $this->function_folder= "article";

        //取得所有分類標籤
        $sql="SELECT tag.*, tag_trans.title, tag_trans.description, tag_trans.icon FROM {$this->tag_table} as tag 
                LEFT JOIN {$this->tag_trans_table} as tag_trans ON tag.id = tag_trans.tag_id
                WHERE tag_trans.language_code = ? ORDER BY tag.sort_id";        
        $res = $this->common->get_data($sql, array($this->data['_default_lang']),'MULTIPLE');
        $this->data['topic_tags'] = $res['result_data'];


        //取得靜態頁
        $file_path = "./application/views/website/static";
        $this->data['static_files'] = [];
        foreach (scandir($file_path) as $key => $item) {
            if (is_dir($item) OR $item=='.ftpquota') {
                continue;//是目錄就跳過
            } else {

                $file_extension =  pathinfo($item, PATHINFO_EXTENSION);
                if (strtolower($file_extension) == 'html') {
                    $this->data['static_files'][] = [
                        'file_name' => $item,
                        'page_source' => '/application/views/website/static/' . $item
                    ];
                }
            }
        }

        // 驗證是否有登入
        $this->is_login('cms/login');
         
    }

	public function article_category($parent_id=0, $page=1, $lang_code='')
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

	public function article_category_add($parent_id=0)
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
        $this->data['seo_page_hint'] = '/article/list/{path_name}';

        $this->load->view("/cms/{$this->function_folder}/{$this->category_table}_add.html",$this->data);
	}

	public function article_category_add_check()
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
        $seo_url = $this->website_common->seo_canonical_path('article/list', $path_name_final);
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

	public function article_category_edit($id, $lang_code='')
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
        $seo_url_cat = $this->website_common->seo_canonical_path('article/list', $pn_cat);
        $this->data['seo_page_hint'] = $seo_url_cat !== '' ? $seo_url_cat : '/article/list/{path_name}';
        $this->website_common->merge_seo_into_form_meta($this->data['form_list'], $seo_url_cat, $lang_code);

        $this->data['pic_size']          = isset($this->data['_pic_size_list']["{$this->category_table}_pic"])? $this->data['_pic_size_list']["{$this->category_table}_pic_pc"] : $this->data['_pic_size_list']["default_md_pic"] ;
        $this->data['pic_mobile_size']   = isset($this->data['_pic_size_list']["{$this->category_table}_pic"])? $this->data['_pic_size_list']["{$this->category_table}_pic_mobile"] : $this->data['_pic_size_list']["default_sm_pic"] ;

        // $this->data['form_list']['pic_src']      = ($this->data['form_list']['pic_pc'] != '') ? "{$this->data['_upload_path']}/{$this->function_folder}/{$this->data['form_list']['pic_pc']}" : '';
        // $this->data['form_list']['pic_mobile_src']      = ($this->data['form_list']['pic_mobile'] != '') ? "{$this->data['_upload_path']}/{$this->function_folder}/{$this->data['form_list']['pic_mobile']}" : '';

		// 產品分類初始化處理
		$this->_category_initialize($this->data['form_list']['parent_id'], 'edit');

		$this->load->view("/cms/{$this->function_folder}/{$this->category_table}_edit.html",$this->data);
	}

	public function article_category_edit_check()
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

        // // 定義電腦版舊上傳資料
        // $filter_data   = array($id,$post_data['lang_code']);
        // $old_file_pic_pc      = $this->common->get_data_f1('pic_pc', $this->category_trans_table, 'category_id = ? AND language_code = ? ', $filter_data);
        // $pic_pc_ori_file = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file_pic_pc}";

        // // 定義手機版舊上傳資料
        // $filter_data   = array($id,$post_data['lang_code']);
        // $old_file_pic_mobile      = $this->common->get_data_f1('pic_mobile', $this->category_trans_table, 'category_id = ? AND language_code = ? ', $filter_data);
        // $pic_mobile_ori_file = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file_pic_mobile}";

        // $upload_files['pic_pc'] = [
        //     'files_elem_name' => 'pic_pc',
        //     'files_tmp_name' => $_FILES["pic_pc"]["tmp_name"],
        //     'pic_size' => isset($this->data['_pic_size_list']["{$this->category_table}_pic"])? $this->data['_pic_size_list']["{$this->category_table}_pic_pc"] : $this->data['_pic_size_list']["default_md_pic"],
        //     'upload_folder' => $this->function_folder,
        //     'filename_prefix' => $this->category_table,
        //     'ori_file' => $old_file_pic_pc
        // ]; 
        // $upload_files['pic_mobile'] = [
        //     'files_elem_name' => 'pic_mobile',
        //     'files_tmp_name' => $_FILES["pic_mobile"]["tmp_name"],
        //     'pic_size' => isset($this->data['_pic_size_list']["{$this->category_table}_pic_mobile"])? $this->data['_pic_size_list']["{$this->category_table}_pic_pc"] : $this->data['_pic_size_list']["default_sm_pic"],
        //     'upload_folder' => $this->function_folder,
        //     'filename_prefix' => $this->category_table,
        //     'ori_file' => $old_file_pic_mobile
        // ]; 

        // // 圖檔上傳
        // $res= $this->_upload_file_process($upload_files);
        // if(!empty($res)){
        //     $input_data_all = array_merge($input_data_all, $res);
        // }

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
                $this->website_common->seo_canonical_path('article/list', $old_path_name_cat),
                $this->website_common->seo_canonical_path('article/list', $new_path_name_cat)
            );
        }
        $seo_status_cat = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
        $this->website_common->upsert_seo_page_row(
            $this->website_common->seo_canonical_path('article/list', $new_path_name_cat),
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

	public function article_category_del($id)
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
                        $this->website_common->seo_canonical_path('article/list', $pn_del)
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
    public function article_list($page=1, $lang_code='')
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
        $sql = "SELECT list_trans.*, list.style_type, list.topic_tags, list.id, list.path_name, list.index_show, list.status, list.sort_id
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

        $this->load->view("/cms/{$this->function_folder}/{$this->list_table}.html",$this->data);
    }

    public function article_list_info($id='', $lang_code='')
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
                'article_id' => '',
                'path_name'=> '',
                'style_type'=> '',
                'topic_tags'=> '',
                'topic_tags_array'=>'',
                'status'=> 1,
                'sort_id'=> '',
                'pic_src'=>'',
                'pic_mobile_src'=>'',
                'meta_title' => '',
                'meta_description' => '',
                'meta_keyword' => '',
                'head' => '',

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

            $this->data['seo_page_hint'] = '/article/pages/{path_name}';

        } else{ //編輯

            // 定義頁面參數
            $this->data['own_pages_title'] = "修改{$menu_topic}分類";                                                   //定義自身頁面標題
            $this->data['check_pages_url'] = "/{$this->data['uri_first']}/{$this->list_table}_info_check";                  //定義處理頁面連結

            // 定義返回上頁網址
            $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

            $sql = "SELECT list_trans.*, list.path_name, list.status, list.status, list.sort_id, list.style_type, list.topic_tags, 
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
            $seo_url_list = $this->website_common->seo_canonical_path('article/pages', $pn_list);
            $this->data['seo_page_hint'] = $seo_url_list !== '' ? $seo_url_list : '/article/pages/{path_name}';
            $this->website_common->merge_seo_into_form_meta($this->data['form_list'], $seo_url_list, $lang_code);

        }

        $this->load->view("/cms/{$this->function_folder}/{$this->list_table}_info.html",$this->data);
    }

    public function article_list_info_check()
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
                'topic_tags' => isset($post_data['topic_tags'])? json_encode($post_data['topic_tags'],JSON_UNESCAPED_UNICODE): '',            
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
            $seo_url_list_add = $this->website_common->seo_canonical_path('article/pages', $path_name_final_list);
            $seo_status_list_add = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
            foreach ($language_code as $code) {
                $this->website_common->upsert_seo_page_row(
                    $seo_url_list_add,
                    $code,
                    array(
                        'name' => isset($post_data['article_name']) ? $post_data['article_name'] : '',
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

            $append_data = array(
                'topic_tags' => isset($post_data['topic_tags'])? json_encode($post_data['topic_tags'],JSON_UNESCAPED_UNICODE): '',            
                'sort_id' => $sort_id,
                'status' => isset($post_data['status']) ? $post_data['status'] : 0,
                'create_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );

            $submitted_path_name = isset($post_data['path_name']) ? trim((string) $post_data['path_name']) : '';
	        $unset_data = array($this->list_foreign_id,'sort', 'old_sort' ,'sort_value','lang_code','path_edit','category_map');
            if($submitted_path_name === ''){
                array_push($unset_data,'path_name');
            }
	        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

            $head_raw_list_edit = $this->input->post('head', false);
            unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

            //更新排序
            $res= $this->cms_common->arrange_db_sort($this->list_table,$input_data_all['sort_id']);

            $input_data_main = $this->cms_common->unset_unused_postcolumn($this->list_table,$input_data_all);


            if($post_data['lang_code']==$this->data['_default_lang']){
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
                'cond' => array($this->list_foreign_id => $post_data[$this->list_foreign_id], 'language_code' => $post_data['lang_code'])
            );
            $res = $this->common->command('update',$this->list_trans_table,$data);

            $new_path_name_list = $submitted_path_name !== '' ? $submitted_path_name : $old_path_name_list;
            if ($new_path_name_list === '') {
                $new_path_name_list = $this->common->get_data_f1('path_name', $this->list_table, 'id = ?', array($post_data[$this->list_foreign_id]));
            }
            if ($old_path_name_list !== $new_path_name_list && $old_path_name_list !== '' && $new_path_name_list !== '') {
                $this->website_common->rewrite_seo_canonical_url_changed(
                    $this->website_common->seo_canonical_path('article/pages', $old_path_name_list),
                    $this->website_common->seo_canonical_path('article/pages', $new_path_name_list)
                );
            }
            $seo_status_list_edit = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
            $this->website_common->upsert_seo_page_row(
                $this->website_common->seo_canonical_path('article/pages', $new_path_name_list),
                $post_data['lang_code'],
                array(
                    'name' => isset($post_data['article_name']) ? $post_data['article_name'] : '',
                    'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                    'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                    'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                    'analysis_code' => $head_raw_list_edit !== false ? $head_raw_list_edit : '',
                    'status' => $seo_status_list_edit,
                ),
                $_SESSION['admin_info']['account']
            );

        }

        if($post_data['lang_code']==$this->data['_default_lang']){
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
                                'category_id' => $category_map[$level], //$post_data['article_category_1']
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

    public function article_list_del($id)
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

        // 取得要刪除的檔案（含 path_name 以刪除對應 seo）
        $sql         = "SELECT id, path_name FROM {$this->list_table} WHERE id IN ? ";
        $filter_data = array($id);
        $res         = $this->common->get_data($sql, $filter_data);

        foreach ($res['result_data'] as $key => $value) {
            if (isset($value['path_name']) && $value['path_name'] !== '' && $value['path_name'] !== null) {
                $this->website_common->delete_seo_rows_by_canonical_url(
                    $this->website_common->seo_canonical_path('article/pages', $value['path_name'])
                );
            }
            $data = array(
                'filed_data' => array(),
                'cond'       => array('id' => $value['id']),
            );

            // 資料刪除
            $this->common->command('delete', $this->list_table, $data);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function article_list_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->article_list_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }




//區塊內容-----------------------------------------------------------------------------------------------------------
    public function article_block($id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_sub_class'] = $this->list_table;

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $this->common->get_data_f1('article_name','article_list_trans',"{$this->list_foreign_id}={$id}");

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
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$id}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/{$this->block_table}_info?{$this->list_foreign_id}={$id}";
        $this->data['go_back_page'] = "/{$this->data['uri_first']}/{$this->block_table}/{$id}";

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/{$this->block_table}_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = $this->block_table;

        /**
         * 定義狀態參數
         *
         * status_label : 定義處理狀態名稱
        **/
        $this->data['status_label'] = $this->data['_phrase']['status'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), '區塊內容');

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();


        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword' => '','status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);



        // 定義資料庫搜尋
        $sql = "SELECT block_trans.*, {$this->block_table}.id, {$this->block_table}.style_type, {$this->block_table}.head_type, 
                {$this->block_table}.sort_id, {$this->block_table}.`status`
                FROM {$this->block_table} 
                    LEFT JOIN {$this->list_table} as list ON list.id= {$this->block_table}.{$this->list_foreign_id} 
                    LEFT JOIN {$this->block_trans_table} as block_trans ON {$this->block_table}.id= block_trans.{$this->block_table}_id AND block_trans.language_code = '{$lang_code}'
                WHERE 1=1 AND {$this->block_table}.{$this->list_foreign_id} = {$id} ";

        $filter_data=[];
        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= " AND ({$this->block_trans_table}.title LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= " AND {$this->block_table}.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= " ORDER BY {$this->block_table}.sort_id ";

        // 取得資料
        $return_data = $this->common->get_data($sql,$filter_data);

        $this->data['table_list'] = $return_data['result_data'];
        $this->data['total_rows'] = $return_data['num_rows'];

        // 整理資料
        $list = array();
        foreach ($this->data['table_list'] as $key => $value) {

            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/{$this->block_table}_info/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/{$this->block_table}_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;
        }

        $this->data['table_list'] = $list;

        $this->load->view("/cms/{$this->function_folder}/{$this->block_table}.html",$this->data);
    }

    public function article_block_info($id='', $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_sub_class'] = $this->list_table;

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $id!=''? $this->common->get_data_f1('title','article_block_trans',"{$this->block_table}_id={$id}"): '';

        $this->data['lang_code'] = $lang_code;

        // muki_printr($_SESSION['menu_name_list']);exit;
        // muki_printr($_SESSION['go_back_page']['url']);exit;

        $this->data['own_pages_title'] = $id==''?'新增區塊':'修改區塊';
        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);
        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 圖片尺寸
        $this->data['pic_size']          = isset($this->data['_pic_size_list']["{$this->block_table}_pic"])? $this->data['_pic_size_list']["{$this->block_table}_pic_pc"] : $this->data['_pic_size_list']["default_md_pic"] ;
        $this->data['pic_mobile_size']   = isset($this->data['_pic_size_list']["{$this->block_table}_pic"])? $this->data['_pic_size_list']["{$this->block_table}_pic_mobile"] : $this->data['_pic_size_list']["default_sm_pic"] ;

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1',$this->block_table, ' `status` > -2 ');

        $this->data['upload_check_pages_url'] = "/cms/{$this->function_folder}/{$this->block_table}_picture";

        if($id==''){ // 新增
            // 定義頁面參數
            $this->data['own_pages_title'] = "新增{$menu_topic}區塊";                                                               //定義自身頁面標題
            $this->data['check_pages_url'] = '/'.$this->data['uri_first']."/{$this->block_table}_info_check";                   //定義處理頁面連結

            // 設定預設欄位值

            // 設定預設欄位值
            $this->data['form_list']= [
                // $this->list_foreign_id => $
                'style_type'=> '',
                'head_type'=> 1,
                'status'=> 1,
                'sort_id'=> '',
                'pic_src'=>'',
                'pic_mobile_src'=>'',
            ];

            $this->data['form_list']['group_length']= $this->block_group_length;

            for($i=0; $i<$this->block_group_length; $i++){
                $this->data['form_list']['group_block'][$i] = [
                    // 'group_index' => '',
                    'group_title' => '',
                    'group_sub_title' => '',
                    'pic_pc_group_'.$i => '',
                    'pic_mobile_group_'.$i => '',
                    'group_content' => '',
                    'group_iframe_code' => '',
                    'group_ref_url' => ''
                ];
            }
        
            // 取得多語系資料表欄位
            $fields= $this->cms_common->get_DB_field($this->block_trans_table);
            foreach($fields as $val){
                $this->data['form_list'][$val['name']]= '';
            }
            $this->data['form_list'][$this->list_foreign_id] = isset($_GET[$this->list_foreign_id])? $_GET[$this->list_foreign_id]: '';
            $this->data['form_list']['language_code'] = $lang_code;


        } else{ //編輯
            // 定義頁面參數
            $this->data['own_pages_title'] = "修改{$menu_topic}區塊";                //定義自身頁面標題
            $this->data['check_pages_url'] = "/{$this->data['uri_first']}/{$this->block_table}_info_check";                  //定義處理頁面連結



            $sql = "SELECT block_trans.*, block_tb.{$this->list_foreign_id}, block_tb.style_type, block_tb.head_type, block_tb.sort_id, block_tb.status,
                        IF(block_trans.pic_pc IS NOT NULL, CONCAT('{$this->data['_upload_path']}/{$this->function_folder}/', block_trans.pic_pc), '') AS pic_src, 
                        IF(block_trans.pic_mobile IS NOT NULL, CONCAT('{$this->data['_upload_path']}/{$this->function_folder}/', block_trans.pic_mobile), '') AS pic_mobile_src 
                        FROM {$this->block_table} AS block_tb 
                        LEFT JOIN {$this->block_trans_table} as block_trans ON block_tb.id= block_trans.{$this->block_table}_id AND language_code= ? 
                        WHERE block_tb.id = ?  ";

            $filter_data = array($lang_code, $id);
            $result_data = $this->common->select_edit($sql,$filter_data);
            
            $this->data['form_list'] = $result_data;

            $json_data= json_decode($result_data['group_row_data'], TRUE);
            $group_row_data = isset($json_data['group_row_data'])? $json_data['group_row_data']: '';

            for($i=0; $i< $this->block_group_length; $i++){
                $this->data['form_list']['group_block'][$i] = [
                    // 'group_index' => isset($group_row_data[$i]['group_index'])? $group_row_data[$i]['group_index']: '',
                    'group_title' => isset($group_row_data[$i]['group_title'])? $group_row_data[$i]['group_title']: '',
                    'group_sub_title' => isset($group_row_data[$i]['group_sub_title'])? $group_row_data[$i]['group_sub_title']: '',
                    'pic_pc_group_'.$i => isset($group_row_data[$i]['pic_pc_group_'.$i])? $group_row_data[$i]['pic_pc_group_'.$i]: '',
                    'pic_mobile_group_'.$i => isset($group_row_data[$i]['pic_mobile_group_'.$i])? $group_row_data[$i]['pic_mobile_group_'.$i]: '',
                    'group_content' => isset($group_row_data[$i]['group_content'])? $group_row_data[$i]['group_content']: '',
                    'group_iframe_code' => isset($group_row_data[$i]['group_iframe_code'])? $group_row_data[$i]['group_iframe_code']: '',
                    'group_ref_url' => isset($group_row_data[$i]['group_ref_url'])? $group_row_data[$i]['group_ref_url']: ''
                ];
            }
            $this->data['form_list']['group_length']= $this->block_group_length;


            // muki_printr($this->data['form_list']);exit;

            $this->data['form_list']['pic_src']      = ($this->data['form_list']['pic_pc'] != '') ? "{$this->data['_upload_path']}/{$this->function_folder}/{$this->data['form_list']['pic_pc']}" : '';
            $this->data['form_list']['pic_mobile_src']      = ($this->data['form_list']['pic_mobile'] != '') ? "{$this->data['_upload_path']}/{$this->function_folder}/{$this->data['form_list']['pic_mobile']}" : '';
    

        }

        $this->load->view("/cms/{$this->function_folder}/{$this->block_table}_info.html",$this->data);
    }

    public function article_block_info_check()
    {

        //取現有多語系
        $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();  

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
        // muki_printr($post_data);exit;
        // exit;
        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得舊圖檔, 沒有則設為空值
        // $old_file_pic_pc= $this->common->get_data_f1("ifnull(pic_pc,'')",$this->block_trans_table,"{$this->block_table}_id = ? ",$post_data['id']);
        // $old_file_pic_mobile= $this->common->get_data_f1("ifnull(pic_mobile,'')",$this->block_trans_table,"{$this->block_table}_id = ? ",$post_data['id']);

        // $upload_files['pic_pc'] = [
        //     'files_elem_name' => 'pic_pc',
        //     'files_tmp_name' => $_FILES["pic_pc"]["tmp_name"],
        //     'pic_size' => isset($this->data['_pic_size_list']["{$this->category_table}_pic"])? $this->data['_pic_size_list']["{$this->category_table}_pic_pc"] : $this->data['_pic_size_list']["default_md_pic"],
        //     'upload_folder' => $this->function_folder,
        //     'filename_prefix' => $this->block_table,
        //     'ori_file' => $old_file_pic_pc
        // ]; 
        // $upload_files['pic_mobile'] = [
        //     'files_elem_name' => 'pic_mobile',
        //     'files_tmp_name' => $_FILES["pic_mobile"]["tmp_name"],
        //     'pic_size' => isset($this->data['_pic_size_list']["{$this->category_table}_pic_mobile"])? $this->data['_pic_size_list']["{$this->category_table}_pic_pc"] : $this->data['_pic_size_list']["default_sm_pic"],
        //     'upload_folder' => $this->function_folder,
        //     'filename_prefix' => $this->block_table,
        //     'ori_file' => $old_file_pic_mobile
        // ]; 

        // // 圖檔上傳
        // $res= $this->_upload_file_process($upload_files);
        // if(!empty($res)){
        //     $post_data = array_merge($post_data, $res);
        // }
            


        $new_index=0;
        for($i=0; $i< $this->block_group_length; $i++){
            if(!isset($post_data['group_title'][$i]) || empty($post_data['group_title'][$i])){
                continue;
            }
            $group_row_data['group_row_data'][] = [
                // 'group_index' => isset($post_data['group_index'][$i])? $post_data['group_index'][$i]: '',
                'group_title' => isset($post_data['group_title'][$i])? $post_data['group_title'][$i]: '',
                'group_sub_title' => isset($post_data['group_sub_title'][$i])? $post_data['group_sub_title'][$i]: '',
                'pic_pc_group_'.$new_index => isset($post_data['pic_pc_group_'.$i])? $post_data['pic_pc_group_'.$i]: '',
                'pic_mobile_group_'.$new_index => isset($post_data['pic_mobile_group_'.$i])? $post_data['pic_mobile_group_'.$i]: '',
                'group_content' => isset($post_data['group_content'][$i])? $post_data['group_content'][$i]: '',
                'group_iframe_code' => isset($post_data['group_iframe_code'][$i])? $post_data['group_iframe_code'][$i]: '',
                'group_ref_url' => isset($post_data['group_ref_url'][$i])? $post_data['group_ref_url'][$i]: ''
            ];
            $new_index++;

        }
        


        if($post_data['id']==''){ // 新增

            // 資料排序
            $sort_radio = $post_data['sort'];               // 排序類型
            $sort_value = $post_data['sort_value'];         // 排序值
            $sort_id = $this->sort->sort_add_command($this->block_table,' `status` > -2 ',$sort_radio,$sort_value);

            // 整理輸入資料
            $append_data = array(
                'group_row_data' => isset($group_row_data)? json_encode($group_row_data,JSON_UNESCAPED_UNICODE): '',
                'sort_id' => $sort_id,
                'status' => isset($post_data['status']) ? $post_data['status'] : 0,
                'create_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );

            $unset_data = array('id','sort','sort_value');
            $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

            $input_data_main= $this->cms_common->unset_unused_postcolumn($this->block_table, $input_data_all);
            
            // 新增資料
            $data = array(
                'filed_data' => $input_data_main,
                'cond' => array()
            );

            $res = $this->common->command('insert',$this->block_table,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}分類"));

            $block_id = $res['value'];
            $input_data_all[$this->block_table.'_id']= $block_id;

            $input_data_trans= $this->cms_common->unset_unused_postcolumn($this->block_trans_table, $input_data_all);

            foreach($language_code as $code){

                $input_data_trans['language_code']= $code;
                // 新增資料
                $data = array(
                    'filed_data' => $input_data_trans,
                    'cond' => array()
                );
                $this->common->command('insert',$this->block_trans_table,$data);
            }

            //整理順序
            $this->sort->resort_command($this->block_table, ' `status` > -2 ');

        } else{ // 編輯

            // 顯示順序處理
            $sort_radio = $post_data['sort'];
            $old_sort = isset($post_data['old_sort'])? $post_data['old_sort']: 0;
            $new_sort = intval($post_data['sort_value']);
            $sort_id = $this->sort->sort_edit_command($this->block_table, ' `status` > -2 ',$sort_radio,$old_sort,$new_sort);

            $list_id = $post_data[$this->list_foreign_id];

            $append_data = array(
                'group_row_data' => json_encode($group_row_data,JSON_UNESCAPED_UNICODE),
                'sort_id' => $sort_id,
                'status' => isset($post_data['status']) ? $post_data['status'] : 0,
                'create_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );
            // muki_printr($append_data);
            $unset_data = array('id',$this->list_foreign_id,'sort', 'old_sort' ,'sort_value','lang_code','path_edit','category_map');

            $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

            //更新排序
            $res= $this->cms_common->arrange_db_sort($this->block_table,$input_data_all['sort_id']);

            $input_data_main = $this->cms_common->unset_unused_postcolumn($this->block_table,$input_data_all);

            if($post_data['lang_code']== $this->data['_default_lang']){
                // 修改資料
                $data = array(
                    'filed_data' => $input_data_main,
                    'cond' => array('id' => $post_data[$this->block_foreign_id])
                );
                $res = $this->common->command('update',$this->block_table,$data,'cms_update_after',array("{$menu_data['short_name']}_INFO_EDIT","修改{$menu_data['short_topic']} - ID: ({$post_data[$this->block_foreign_id]})"));

            }

            $input_data_trans = $this->cms_common->unset_unused_postcolumn($this->block_trans_table,$input_data_all);

            // 修改資料
            $data = array(
                'filed_data' => $input_data_trans,
                'cond' => array('id' => $post_data['id'], 'language_code' => $post_data['lang_code'])
            );
            $res = $this->common->command('update',$this->block_trans_table,$data);

        }
        redirect($_SESSION['go_back_page']['url']);
    }

    public function article_block_del($id)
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
        $sql         = "SELECT id FROM {$this->block_table} WHERE id IN ? ";
        $filter_data = array($id);
        $res         = $this->common->get_data($sql, $filter_data);

        foreach ($res['result_data'] as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond'       => array('id' => $value['id']),
            );

            // 資料刪除
            $this->common->command('delete', $this->block_table, $data);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function article_block_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->article_block_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }


//分類標籤-----------------------------------------------------------------------------------------------------------
    public function article_tag($page=1, $lang_code='')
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

    public function article_tag_add()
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


    public function article_tag_edit($id, $lang_code='')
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

    public function article_tag_edit_check()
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

    public function article_tag_del($id)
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
    public function article_tag_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->article_tag_del($delete_data);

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
