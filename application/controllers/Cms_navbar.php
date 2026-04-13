<?php if (!defined("BASEPATH")) {
    exit("No direct script access allowed");
}

class Cms_navbar extends CMS_Controller
{
    public function __construct()
    {
        parent::__construct();

        // 定義各表格名稱 
        // *** 注意: 多階層分類需在資料庫端設定預存程序
        $this->category_table= "navbar_category";
        $this->category_trans_table= "navbar_category_trans";

        // 定義各表格名稱(傳入View用)
        $this->data['table'] = array(
            "category_table" => $this->category_table,
            "category_trans_table" => $this->category_trans_table,
        );

        //定義外鍵FK
        $this->category_foreign_id= "category_id";


        // 取得頁面類別
        $this->data['navbar_type'] =  $this->data['_phrase']['navbar_type'];         
        $this->data['sub_nav_type']= $this->data['_phrase']['sub_nav_type'];
        $this->data['nav_page_type']= $this->data['_phrase']['nav_page_type'];

        // 選單對應列表頁
        $this->data['nav_page_list_type']= array('news_category','product_category','tech_list','article_category', 'news','product_list', 'album_category');
        // 選單對應單頁
        $this->data['nav_page_single_type']= array('about','news','product','tech_block','contact', 'article','album');

        //定義主選單
        $_SESSION['left_list_main_class'] = 'cms_navbar';

        //定義後臺資料夾名稱
        $this->function_folder= "navbar";

        // 驗證是否有登入
        $this->is_login('cms/login');
         
    }

	public function navbar_category($parent_id=0, $page=1, $lang_code='')
	{
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

		// 產品分類初始化處理
		$this->_category_initialize($parent_id, 'list');
		$this->data['show_features'] = $this->show_features;

        //排除已是單筆資料節點的子分類管理
        $node_data = array('news','product_list','article_list');
        $nav_page_type = $this->common->get_data_f1('nav_page_type',$this->category_table,'parent_id = ? ',$parent_id);
        if(in_array($nav_page_type, $node_data)){
            $this->data['show_features'] = 0;
        }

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

		/**
		 * 定義頁面參數
		 *
		 * own_pages_url : 定義自身頁面連結
		 * add_pages_url : 定義新增連結
		 * multiple_del_pages_url : 定義多選刪除連結
		 * ajax_table_name : 定義ajax要處理的資料表名稱
		**/
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$parent_id}";



        if($parent_id!=0){
            $sql = "SELECT category.* FROM {$this->category_table} as category 
            WHERE id = ? ";
            $filter_data = array($parent_id);
            $res = $this->common->get_data($sql, $filter_data);

            $parent_root_category_id = isset($res['result_data'][0])? $res['result_data'][0]['root_category_id']: '';
            $parent_nav_page_type = isset($res['result_data'][0])? $res['result_data'][0]['nav_page_type']: '';


            if(in_array($parent_nav_page_type, $this->data['nav_page_list_type'])){
                $this->data['select_child_pages_url'] = "/{$this->data['uri_first']}/{$this->category_table}_select_child/{$parent_id}";

            }else{
        		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/{$this->category_table}_add/{$parent_id}";
            }
        } else{
            $this->data['add_pages_url'] = "/{$this->data['uri_first']}/{$this->category_table}_add/{$parent_id}";
        }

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
                IFNULL(COUNT(DISTINCT category_detail.id), 0) AS category_num
				FROM {$this->category_table} AS category_main
					LEFT JOIN {$this->category_table} AS category_detail ON category_main.id = category_detail.parent_id
                    LEFT JOIN {$this->category_trans_table} ON {$this->category_trans_table}.category_id = category_main.id AND language_code= ?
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
            
            if(!in_array($value['nav_page_type'], $this->data['nav_page_single_type'])){
                // 定義每筆資料的管理連結 & 文字
                $value['sub_url'] = "/{$this->data['uri_first']}/{$this->category_table}/{$value['id']}";
                $value['sub_url_title'] = "子分類({$value['category_num']})";
            }

			// 定義每筆資料的操作連結
			$value['edit_url'] = "/{$this->data['uri_first']}/{$this->category_table}_edit/{$value['id']}";
			$value['del_url'] = "/{$this->data['uri_first']}/{$this->category_table}_del/{$value['id']}";

			$this->data['table_list'][$key] = $value;
		}

        // muki_printr($this->data['table_list']);exit;
		$this->load->view("/cms/{$this->function_folder}/{$this->category_table}.html",$this->data);
	}

	public function navbar_category_add($parent_id=0)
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

        // 取得最大排序
        $filter_data = array($parent_id);
		$this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1', $this->category_table, 'parent_id = ?', $parent_id);

        // 設定預設欄位值
        $this->data['form_list']= [
            'id'=> '',
            'lang_code'=> '',
            'parent_id'=> $parent_id,
            'level'=> $this->level,
            'source_type'=> '1',
            'page_url'=> '',
            'position'=> '',
            'type'=>'user_defined',
            'sub_nav_type'=>'0',
            'nav_page_type'=> 'user_defined',
            'root_category_id'=>'0',
            'is_open_another'=>'0',
            'title'=>'',
            'sub_title'=>'',
            'status'=> 1,
            'sort_id'=> $this->data['max_sort'],
        ];

        $this->load->view("/cms/{$this->function_folder}/{$this->category_table}_info.html",$this->data);
	}

	public function navbar_category_add_check()
	{
		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
        // muki_printr($post_data);exit;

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
            'type' => 'user_defined',
            'page_url' => isset($post_data['internal_link']) ? $post_data['internal_link'] : (isset($post_data['url_link']) ? $post_data['url_link']:''),
            'source_type' => isset($post_data['source_type']) ? 1 : 0,
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id', 'sort', 'sort_value');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

        // 取category_table欄位資料新增
        $input_data_main= $this->cms_common->unset_unused_postcolumn($this->category_table, $input_data_all);

        // 新增資料
        $data = array(
            'filed_data' => $input_data_main,
            'cond' => array()
        );
        
        $res = $this->common->command('insert',$this->category_table,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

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

		redirect($_SESSION['go_back_page']['url']);
	}

	public function navbar_category_edit($id, $lang_code='')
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

		// 顯示資料
		$sql = "SELECT category_trans.*, category.* FROM {$this->category_table} as category 
                    LEFT JOIN {$this->category_trans_table} as category_trans ON category.id = category_trans.category_id AND category_trans.language_code= ?
                    WHERE category.id = ? ";
        $filter_data[] = $lang_code;                    
		$filter_data[] = $id;

		$result_data = $this->common->select_edit($sql,$filter_data);

        $result_data['has_child']= $this->common->get_data_f1('count(id)', $this->category_table, "parent_id = ? ", $result_data['id']);        
        $this->data['form_list'] = $result_data;
        $this->data['form_list']['id'] = $id;

        // muki_printr($this->data['form_list']);exit;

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

		// 產品分類初始化處理
		$this->_category_initialize($this->data['form_list']['parent_id'], 'edit');

		$this->load->view("/cms/{$this->function_folder}/{$this->category_table}_info.html",$this->data);
	}

	public function navbar_category_edit_check()
	{

		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(),$not_xss_clean_data);
        
        // 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

		// 顯示順序處理
		$sort_radio = $post_data['sort'];
		$old_sort = $post_data['old_sort'];
		$new_sort = intval($post_data['sort_value']);
		$sort_id = $this->sort->sort_edit_cond($this->category_table, 'parent_id', $post_data['parent_id'], $sort_radio, $old_sort, $new_sort);

		// 整理輸入資料
		$id = $post_data['id'];
		$append_data = array(
            'source_type' => isset($post_data['source_type']) ? 1 : 0,
            'page_url' => isset($post_data['internal_link']) ? $post_data['internal_link'] : (isset($post_data['url_link']) ? $post_data['url_link']:''),
			'status' => isset($post_data['status']) ? $post_data['status'] : 0,
			'modify_time' => date('Y-m-d H:i:s'),
			'modifier' => $_SESSION['admin_info']['account']
		);

		$unset_data = array('id', 'sort', 'old_sort', 'sort_value', 'path_edit');

        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

        $input_data_main= $this->cms_common->unset_unused_postcolumn($this->category_table, $input_data_all);

		// 修改資料
		$data = array(
			'filed_data' => $input_data_main,
			'cond' => array('id' => $id)
		);
        
		$res = $this->common->command('update', $this->category_table,$data,'cms_update_after',array("{$menu_data['short_name']}_CATEGORY_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));   

        $input_data_trans= $this->cms_common->unset_unused_postcolumn($this->category_trans_table, $input_data_all);

        // 修改資料
        $data = array(
            'filed_data' => $input_data_trans,
            'cond' => array('category_id' => $id, 'language_code' => $post_data['lang_code'])
        );
        $res = $this->common->command('update',$this->category_trans_table,$data);

		redirect($_SESSION['go_back_page']['url']);
	}

    public function navbar_category_select_child($parent_id=0){

        if($parent_id==0){
            return;
        }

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
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
        **/
		$this->data['own_pages_title'] = "選擇{$menu_topic}";
		$this->data['check_pages_url'] = '/'.$this->data['uri_first']."/{$this->category_table}_select_child_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
        $filter_data = array($parent_id);
		$this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1', $this->category_table, 'parent_id = ?', $parent_id);

        // 設定預設欄位值
        $this->data['form_list']= [
            'id'=> '',
            'lang_code'=> '',
            'parent_id'=> $parent_id,
            'level'=> $this->level,
            'source_type'=> 'internal',
            'page_url'=> '',
            'position'=> '',
            'type'=>'user_defined',
            'sub_nav_type'=>'0',
            'nav_page_type'=> '',
            'root_category_id'=>'0',
            'is_open_another'=>'0',
            'title'=>'',
            'sub_title'=>'',
            'status'=> 1,
            'sort_id'=> $this->data['max_sort'],
        ];


        $sql = "SELECT category.* FROM {$this->category_table} as category 
                WHERE id = ? ";
        $filter_data = array($parent_id);
        $res = $this->common->get_data($sql, $filter_data);

        $parent_root_category_id = isset($res['result_data'][0])? $res['result_data'][0]['root_category_id']: '';
        $parent_nav_page_type = isset($res['result_data'][0])? $res['result_data'][0]['nav_page_type']: '';

        // 取得已存在的子層選單
        $sql = "SELECT category.root_category_id FROM {$this->category_table} as category 
                WHERE parent_id = ? ";
        $filter_data = array($parent_id);
        $res = $this->common->get_data($sql, $filter_data);
        $exist_category_id= [];
        foreach($res['result_data'] as $key=> $val){
            $exist_category_id[] = $val['root_category_id'];
        }

        // 列表類型則取所有下層分類或列表頁
        $child_group = [];
        if($parent_nav_page_type=='news_category'){
            $list_table= 'news';
            $sql = "SELECT list.id, CONCAT('/news/detailed/', list.path_name) as path_name ,list_trans.title FROM {$list_table} as list
                    LEFT JOIN {$list_table}_trans as list_trans ON list.id = list_trans.news_id AND list_trans.language_code = ? 
                    WHERE list.status>0 ";
            $filter_data = array($this->data['_default_lang']);
            $res = $this->common->get_data($sql, $filter_data);
            $current_nav_page_type= 'news';
            $child_group = $res['result_data'];
        } elseif($parent_nav_page_type=='product_category'){
            $list_table= 'product_list';

            $category_table= 'product_category';
            $category_map_table= 'product_category_map';

            // 取下層分類
            $sql = "SELECT category.id, CONCAT('/product/list/', category.path_name) as path_name, category_trans.category_name as title 
                    FROM {$category_table} as category
                    LEFT JOIN {$category_table}_trans as category_trans ON category.id = category_trans.category_id AND category_trans.language_code = ? 
                    WHERE category.status>0 AND category.parent_id = ? ";

            $filter_data = array($this->data['_default_lang'],$parent_root_category_id);
            $res = $this->common->get_data($sql, $filter_data);

            // 沒有下層分類則取列表資料
            if($res['num_rows']==0){

                $current_nav_page_type= 'product_list';

                $sql = "SELECT map.product_id as id, CONCAT('/product/detailed/', list.path_name) as path_name, list_trans.product_name as title  
                FROM {$category_map_table} as map
                LEFT JOIN {$list_table} as list ON map.product_id = list.id
                LEFT JOIN {$list_table}_trans as list_trans ON list.id = list_trans.product_id AND list_trans.language_code = ? 
                WHERE list.status>0 AND map.category_id = ? ";
                $filter_data = array($this->data['_default_lang'],$parent_root_category_id);
                $res = $this->common->get_data($sql, $filter_data);
            } else{
                $current_nav_page_type= 'product_category';
            }

            $child_group = $res['result_data'];
        } elseif($parent_nav_page_type=='tech_list'){
            $list_table= 'tech_block';
            $category_table= 'tech_list';


            // 取下層分類(只有單層)
            if($parent_id==0){
                $sql = "SELECT category.id, CONCAT('/support/resources/', category.path_name) as path_name, category_trans.title as title 
                FROM {$category_table} as category
                LEFT JOIN {$category_table}_trans as category_trans ON category.id = category_trans.category_id AND category_trans.language_code = ? 
                WHERE category.status>0 AND category.category_id = ? ";

                $filter_data = array($this->data['_default_lang'],$parent_root_category_id);
                $res = $this->common->get_data($sql, $filter_data);

            } else{
                $current_nav_page_type= 'tech_block';
                $sql = "SELECT list.id as id, CONCAT('/support/detailed/', list.path_name) as path_name, list_trans.title as title  
                FROM {$list_table} as list
                LEFT JOIN {$list_table}_trans as list_trans ON list.id = list_trans.tech_id AND list_trans.language_code = ? 
                WHERE list.status>0 AND list.category_id = ? ";
                $filter_data = array($this->data['_default_lang'],$parent_root_category_id);
                $res = $this->common->get_data($sql, $filter_data);
            }

            $child_group = $res['result_data'];
        } elseif($parent_nav_page_type=='article_category'){
            $list_table= 'article_list';
            $category_table= 'article_category';
            $category_map_table= 'article_category_map';

            // 取下層分類
            $sql = "SELECT category.id, CONCAT('/article/list/', category.path_name) as path_name, category_trans.category_name as title 
                    FROM {$category_table} as category
                    LEFT JOIN {$category_table}_trans as category_trans ON category.id = category_trans.category_id AND category_trans.language_code = ? 
                    WHERE category.status>0 AND category.parent_id = ? ";

            $filter_data = array($this->data['_default_lang'],$parent_root_category_id);
            $res = $this->common->get_data($sql, $filter_data);

            // 沒有下層分類則取列表資料
            if($res['num_rows']==0){

                $current_nav_page_type= 'article_list';

                $sql = "SELECT map.article_id as id, CONCAT('/article/pages/', list.path_name) as path_name, list_trans.article_name as title  
                FROM {$category_map_table} as map
                LEFT JOIN {$list_table} as list ON map.article_id = list.id
                LEFT JOIN {$list_table}_trans as list_trans ON list.id = list_trans.article_id AND list_trans.language_code = ? 
                WHERE list.status>0 AND map.category_id = ? ";
                $filter_data = array($this->data['_default_lang'],$parent_root_category_id);
                $res = $this->common->get_data($sql, $filter_data);
            } else{
                $current_nav_page_type= 'article_category';
            }

            $child_group = $res['result_data'];

        } elseif($parent_nav_page_type=='album_category'){
            $list_table= 'album_list';
            $category_table= 'album_category';
            $category_map_table= 'album_category_map';

            // 取下層分類
            $sql = "SELECT category.id, CONCAT('/album/list/', category.path_name) as path_name, category_trans.category_name as title 
                    FROM {$category_table} as category
                    LEFT JOIN {$category_table}_trans as category_trans ON category.id = category_trans.category_id AND category_trans.language_code = ? 
                    WHERE category.status>0 AND category.parent_id = ? ";

            $filter_data = array($this->data['_default_lang'],$parent_root_category_id);
            $res = $this->common->get_data($sql, $filter_data);

            // 沒有下層分類則取列表資料
            if($res['num_rows']==0){

                $current_nav_page_type= 'album_list';

                $sql = "SELECT map.album_id as id, CONCAT('/album/detailed/', list.path_name) as path_name, list_trans.album_name as title
                FROM {$category_map_table} as map
                LEFT JOIN {$list_table} as list ON map.album_id = list.id
                LEFT JOIN {$list_table}_trans as list_trans ON list.id = list_trans.album_id AND list_trans.language_code = ? 
                WHERE list.status>0 AND map.category_id = ? ";
                $filter_data = array($this->data['_default_lang'],$parent_root_category_id);
                $res = $this->common->get_data($sql, $filter_data);
            } else{
                $current_nav_page_type= 'album_category';
            }

            $child_group = $res['result_data'];
        }





    // 'nav_page_type'=>array('user_defined'=>'自定義','about'=>'關於我們','news_category'=>'消息列表','news'=>'消息-單頁','product_category'=>'產品列表',
    //     'product'=>'產品-單頁','tech_list'=>'其他/支援 列表', 'tech_block'=>'其他/支援-單頁','contact'=>'聯絡我們','article_category'=>'文章列表',
    //     'article'=>'文章-單頁'),




        foreach($child_group as $key=> $val){
            if(in_array($val['id'],$exist_category_id)){
                $child_group[$key]['selected'] = 'selected';                    
            } else{
                $child_group[$key]['selected'] = '';                    
            }
        }

        $this->data['form_list']['child_group'] = $child_group;
        $this->data['form_list']['nav_page_list_type'] = $current_nav_page_type;


        // muki_printr($this->data['form_list']['child_group']);exit;
        $this->load->view("/cms/{$this->function_folder}/{$this->category_table}_info.html",$this->data);
    }

	public function navbar_category_select_child_check(){

		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 取得已存在的子層選單
        $sql = "SELECT category.root_category_id FROM {$this->category_table} as category 
                WHERE parent_id = ? ";
        $filter_data = array($post_data['parent_id']);
        $res = $this->common->get_data($sql, $filter_data);
        $exist_category_id= [];
        foreach($res['result_data'] as $key=> $val){
            $exist_category_id[] = $val['root_category_id'];
        }

        //取現有多語系
        $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();   

        $current_selected_id = [];

        foreach($post_data['child_group'] as $key => $val){
            $temp = explode('||CONCAT||', $val);
            if(!isset($temp[1])){ continue; }
            $root_id = $temp[0];
            $page_url = $temp[1];
            $current_selected_id[] = $root_id;

            // 提交前已存在則跳過
            if(in_array($root_id,$exist_category_id)){
                continue;
            }

            // 提交前未存在則新增資料
            $input_data_main = [
                'parent_id' => $post_data['parent_id'],
                'level' => $post_data['level'],
                'nav_page_type' => $post_data['nav_page_list_type'],
                'root_category_id' => $root_id,
                'page_url' => $page_url,
                'sort_id' => $this->common->get_data_f1('ifnull(count(id),0) + 1', $this->category_table, 'parent_id = ?', $post_data['parent_id']),
                'status' => 1,
                'modifier' => $_SESSION['admin_info']['account'],
                'create_time' => date('Y-m-d H:i:s'),
                'modify_time' => date('Y-m-d H:i:s')
            ];

            $data = array(
                'filed_data' => $input_data_main,
                'cond' => array()
            );

            $res = $this->common->command('insert',$this->category_table,$data);

            foreach($language_code as $code){                    
                $title_col_name = [
                    'product_category'=>'category_name',
                    'product_list'=>'product_name',
                    'news_category'=>'title',
                    'news'=>'title',
                    'tech_list'=>'title',
                    'article_category'=>'category_name',
                    'article_list'=>'article_name',
                    'album_category'=>'category_name',
                    'album_list'=>'album_name',

                ];
                $title_foreign_key = [
                    'product_category'=>'category_id',
                    'product_list'=>'product_id',
                    'news_category'=>'news_id',
                    'news'=>'news_id',
                    'tech_list'=>'tech_id',
                    'article_category'=>'category_id',
                    'article_list'=>'article_id',
                    'album_category'=>'category_id',
                    'album_list'=>'album_id',
                ];                    
                $trans_table= $post_data['nav_page_list_type'].'_trans';
                $title = $this->common->get_data_f1($title_col_name[$post_data['nav_page_list_type']], $trans_table, " {$title_foreign_key[$post_data['nav_page_list_type']]} = ? AND language_code = ? ", array($root_id,$code));

                $input_data_trans = [
                    'category_id' => $res['value'],
                    'language_code' => $code,
                    'category_name' => $title,
                    'title' => $title,
                    'modifier' => $_SESSION['admin_info']['account'],
                    'create_time' => date('Y-m-d H:i:s'),
                    'modify_time' => date('Y-m-d H:i:s')      
                ];

                // 新增資料
                $data = array(
                    'filed_data' => $input_data_trans,
                    'cond' => array()
                );
                $this->common->command('insert', $this->category_trans_table,$data);
            }                
        }
        // 提交前存在但未出現在本次提交則刪除
        foreach($exist_category_id as $key => $val){
            if(!in_array($val,$current_selected_id)){
                
                $deleted_id = $this->common->get_data_f1('id', $this->category_table, 'root_category_id = ? ', $val);


                $this->navbar_category_del($deleted_id);
            }
        }
        redirect($_SESSION['go_back_page']['url']);
    }


	public function navbar_category_del($id)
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

}
