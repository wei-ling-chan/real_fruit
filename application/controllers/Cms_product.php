<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_product extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

        //取得所有分類標籤
        $sql="SELECT tag.*, tag_trans.title, tag_trans.description, tag_trans.icon,  CONCAT('/assets/uploads/product/', tag_trans.icon) as icon_url FROM product_tag as tag 
                LEFT JOIN product_tag_trans as tag_trans ON tag.id = tag_trans.tag_id
                WHERE tag_trans.language_code = ? ORDER BY tag.sort_id";        
        $res = $this->common->get_data($sql, array($this->data['_default_lang']),'MULTIPLE');
        $this->data['topic_tags'] = $res['result_data'];

        $this->category_table= "product_category";
        $this->category_map_table= "product_category_map";
        $this->category_trans_table= "product_category_trans";
        $this->list_table= "product_list";
        $this->list_trans_table= "product_list_trans";

        $this->tag_table= "product_tag";
        $this->tag_trans_table= "product_tag_trans";


        //定義外鍵FK
        $this->category_foreign_id= "category_id";
        $this->list_foreign_id= "product_id";        

        //定義後臺資料夾名稱
        $this->function_folder= "product";

		// 驗證是否有登入
		$this->is_login('cms/login');
	}

// 產品分類列表-----------------------------------------------------------------------------------------------------------

	public function product_category($parent_id=0, $page=1, $lang_code='')
	{
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

		// 產品分類初始化處理
		$this->_product_category_initialize($parent_id, 'list');
		$this->data['show_features'] = $this->show_features;

		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_product';
		$_SESSION['left_list_sub_class'] = 'product_category';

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

        $this->data['product_list_count'] = $this->common->get_data_f1('count(product_id)', 'product_category_map', 'category_id = ?', $parent_id);

		/**
		 * 定義頁面參數
		 *
		 * own_pages_url : 定義自身頁面連結
		 * add_pages_url : 定義新增連結
		 * multiple_del_pages_url : 定義多選刪除連結
		 * ajax_table_name : 定義ajax要處理的資料表名稱
		**/
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$parent_id}";
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/product_category_add/{$parent_id}";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/product_category_multiple_del/{$this->data['uri_second']}";
		$this->data['ajax_table_name'] = "product_category";
		$this->data['ajax_sort_cond'] = "parent_id = {$parent_id} ";

		/**
		 * 定義狀態參數
		 *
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
		$sql = "SELECT product_category_trans.*, product_category_main.*, IFNULL(COUNT(DISTINCT product_category_detail.id), 0) AS category_num,
                       IFNULL(COUNT(DISTINCT product_category_map.product_id), 0) AS product_num
				FROM product_category AS product_category_main
					LEFT JOIN product_category AS product_category_detail ON product_category_main.id = product_category_detail.parent_id
                    LEFT JOIN product_category_trans ON product_category_trans.category_id = product_category_main.id AND language_code= ?
                    LEFT JOIN product_category_map AS product_category_map ON product_category_main.id = product_category_map.category_id
				WHERE product_category_main.parent_id = ? ";
		$filter_data = array($lang_code, $parent_id);

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND (product_category_trans.category_name LIKE ? ) ";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= "AND product_category_main.status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}

		$sql.= "GROUP BY product_category_main.id ORDER BY product_category_main.sort_id ";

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
            // 定義圖片位置
            if($parent_id>0){
                $value['pic_src'] = ($value['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_category2_pic']}/{$value['pic']}" : '';
            }else{
                $value['pic_src'] = ($value['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_category_pic']}/{$value['pic']}" : '';
            }

			// 定義每筆資料的管理連結 & 文字
			$value['sub_url'] = "/{$this->data['uri_first']}/product_category/{$value['category_id']}";
			$value['sub_url_title'] = "子分類({$value['category_num']})";
            $value['product_sort_url'] = "/{$this->data['uri_first']}/product_category_map_sort/{$value['category_id']}";
            $value['product_sort_url_title'] = "產品排序({$value['product_num']})";

			// 定義每筆資料的操作連結
			$value['edit_url'] = "/{$this->data['uri_first']}/product_category_edit/{$value['category_id']}";
			$value['del_url'] = "/{$this->data['uri_first']}/product_category_del/{$value['category_id']}";

			$this->data['table_list'][$key] = $value;
		}
        // muki_printr($this->data['table_list']);exit;
		$this->load->view('/cms/product/product_category.html',$this->data);
	}

	public function product_category_add($parent_id=0)
	{
		// 產品分類初始化處理
		$this->_product_category_initialize($parent_id, 'add');

		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_product';
		$_SESSION['left_list_sub_class'] = 'product_category';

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
        if($parent_id>0){
            $this->data['pic_size']      = $this->data['_pic_size_list']['product_category2_pic'];
        }else{
            $this->data['pic_size']      = $this->data['_pic_size_list']['product_category_pic'];
            $this->data['icon_size']      = $this->data['_pic_size_list']['product_category_icon'];
        }


		/**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * own_pages_title : 定義處理頁面連結
        **/
		$this->data['own_pages_title'] = "新增{$menu_topic}";
		$this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/product_category_add_check';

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
		$this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1', 'product_category', 'parent_id = ?', $parent_id);

        $this->data['form_list'] = array(
            'meta_title' => '',
            'meta_description' => '',
            'meta_keyword' => '',
            'head' => '',
        );
        $this->data['seo_page_hint'] = '/product/list/{path_name}';

		$this->load->view('/cms/product/product_category_add.html',$this->data);
	}

	public function product_category_add_check()
	{
		$table_name = 'product_category';
        $trans_table = 'product_category_trans';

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
		$sort_id = $this->sort->sort_add_cond('product_category', 'parent_id', $post_data['parent_id'], $sort_radio, $sort_value);

        //取現有多語系
        $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();   

        if($post_data['parent_id']>0){
            // 記錄上傳資料
            $files_elem_name = 'file';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["file"]["tmp_name"];                   //上傳檔案暫存檔名

            //有上傳檔案
            if (!empty($files_tmp_name)) {

                /** 定義上傳設定
                 * upload_path: 上傳路徑
                 * file_name: 定義檔案名稱
                 * allowed_types: 允許上傳檔類型
                 * max_size: 檔案大小限制
                 *
                 **/

                // 定義存檔路徑
                $save_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";

                // 判斷資料夾是否存在，不存在就建立
                $this->load->helper('file');
                muki_produced_dir($save_path);

                if (isset($post_data['file_name']) && !empty($post_data['file_name'])) {

                    $file_name = $post_data['file_name'];
                } else {
                    $file_name = 'file' . date("YmdHis" . rand(1, 999));
                }

                $upload_config = array(
                    'upload_path' => $save_path,
                    'file_name' => $file_name,
                    'allowed_types' => '*',
                    'max_size' => '102400000',
                );

                $result_data = muki_files_upload($files_elem_name, $files_tmp_name, $upload_config);
            }
        }

		// 整理輸入資料
        $append_data = array(
            "file" => isset($result_data) ? $result_data['file_name'] : '',
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id', 'sort', 'sort_value');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

        $head_raw_pc_add = $this->input->post('head', false);
        unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

        // 取得圖片寬高設定與路徑
        if ($post_data['parent_id'] > 0) {
            $pic_size_pic             = $this->data['_phrase']['pic_size_list']['product_category2_pic'];
        }else{
            $pic_size_pic             = $this->data['_phrase']['pic_size_list']['product_category_pic'];
        }
        $pic_size_pic_detail      = muki_getPicSize($pic_size_pic);

        // 記錄上傳資料
        $files_elem_name = 'pic'; //上傳元素名稱
        $files_tmp_name  = $_FILES["pic"]["tmp_name"]; //上傳檔案暫存檔名
        /** 定義上傳設定
         * upload_path: 上傳路徑
         * file_name: 定義檔案名稱
         * allowed_types: 允許上傳檔類型
         * max_size: 檔案大小限制
         *
         **/
        $upload_config = array(
            'upload_path'   => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
            'file_name'     => 'product_category_' . date("YmdHis" . rand(1, 999999)),
            'allowed_types' => 'jpg|jpeg|png',
            'max_size'      => '102400000',
        );

        $result_data = muki_files_upload($files_elem_name, $files_tmp_name, $upload_config);

        // 有上傳圖片才做圖片處理
        if ($result_data != '') {
            $input_data_all['pic'] = $result_data['file_name'];

            // 判斷縮圖資料夾是否存在，不存在就建立
            $thumb_dir = "assets/uploads/{$pic_size_pic}/";
            $this->load->helper('file');
            muki_produced_dir($thumb_dir);

            muki_ImageResize('assets/uploads/ori/' . $result_data['file_name'], $thumb_dir . $result_data['file_name'], $pic_size_pic_detail['width'], $pic_size_pic_detail['height'], 80);
        }

        if ($post_data['parent_id'] == 0) {
            // 記錄上傳資料
            $files_elem_name = 'icon'; //上傳元素名稱
            $files_tmp_name  = isset($_FILES["icon"]["tmp_name"])?$_FILES["icon"]["tmp_name"]:''; //上傳檔案暫存檔名
            /** 定義上傳設定
             * upload_path: 上傳路徑
             * file_name: 定義檔案名稱
             * allowed_types: 允許上傳檔類型
             * max_size: 檔案大小限制
             *
             **/
            $upload_config = array(
                'upload_path'   => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                'file_name'     => 'product_category_' . date("YmdHis" . rand(1, 999999)),
                'allowed_types' => 'jpg|jpeg|png',
                'max_size'      => '102400000',
            );

            $result_data = muki_files_upload($files_elem_name, $files_tmp_name, $upload_config);

            // 有上傳圖片才做圖片處理
            if ($result_data != '') {
                $input_data_all['icon'] = $result_data['file_name'];

                $icon_size = $this->data['_phrase']['pic_size_list']['product_category_icon'];
                $icon_size_detail      = muki_getPicSize($icon_size);
                // 判斷縮圖資料夾是否存在，不存在就建立
                $thumb_dir = "assets/uploads/{$icon_size}/";
                $this->load->helper('file');
                muki_produced_dir($thumb_dir);

                muki_ImageResize('assets/uploads/ori/' . $result_data['file_name'], $thumb_dir . $result_data['file_name'], $icon_size_detail['width'], $icon_size_detail['height'], 80);
            }
        }


        $input_data_main= $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);

        // 新增資料
        $data = array(
            'filed_data' => $input_data_main,
            'cond' => array()
        );

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        $category_id = $res['value'];

        // 如果路徑名稱為空值則補上預設id
        if($post_data['path_name']==''){
            $data = array(
                'filed_data' => [
                    'path_name' => $res['value']
                ],
                'cond' => array('id' => $res['value'])
            );
            $this->common->command('update',$table_name,$data);
        }


        $input_data_all['category_id']= $category_id;

        $input_data_trans= $this->cms_common->unset_unused_postcolumn($trans_table, $input_data_all);

        foreach($language_code as $code){

            $input_data_trans['language_code']= $code;
            
            // 新增資料
            $data = array(
                'filed_data' => $input_data_trans,
                'cond' => array()
            );

            $this->common->command('insert', $trans_table,$data);

        }

        $path_name_pc_final = $this->common->get_data_f1('path_name', 'product_category', 'id = ?', array($category_id));
        $seo_url_pc = $this->website_common->seo_canonical_path('product/list', $path_name_pc_final);
        $seo_status_pc = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
        foreach ($language_code as $code) {
            $this->website_common->upsert_seo_page_row(
                $seo_url_pc,
                $code,
                array(
                    'name' => isset($post_data['category_name']) ? $post_data['category_name'] : '',
                    'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                    'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                    'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                    'analysis_code' => $head_raw_pc_add !== false ? $head_raw_pc_add : '',
                    'status' => $seo_status_pc,
                ),
                $_SESSION['admin_info']['account']
            );
        }

		redirect($_SESSION['go_back_page']['url']);
	}

	public function product_category_edit($id, $lang_code='')
	{
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_product';
		$_SESSION['left_list_sub_class'] = 'product_category';

		//權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];



		// 定義頁面參數
		$this->data['own_pages_title'] = "修改{$menu_topic}";
		$this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/product_category_edit_check';

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();


        $res = $this->cms_common->get_category_map_data($id, $lang_code,"product");
        $this->data['product_category_map_data'] = $res;
        // muki_printr($id);
        // muki_printr($res);exit;




		// 顯示資料
		$sql = "SELECT pct.*, pc.* FROM product_category as pc 
                    LEFT JOIN product_category_trans as pct ON pc.id = pct.category_id AND pct.language_code= ?
                    WHERE pc.id = ? ";
        $filter_data[] = $lang_code;                    
		$filter_data[] = $id;

		$result_data = $this->common->select_edit($sql,$filter_data);



        $result_data['has_child']= $this->common->get_data_f1('count(id)','product_category',"parent_id = ? ", $result_data['id']);        
        $this->data['form_list'] = $result_data;


        $max_level = $this->common->get_data_f1('max(level)','product_category','id = ?',$id);
        $concat_category_map = $id;
        $current_id = $id;

        for($level = $max_level; $level>1; $level--){
            $parent_id = $this->common->get_data_f1('parent_id','product_category',"level = {$level} AND id = ?",$current_id);
            $concat_category_map = $parent_id.'||'.$concat_category_map;
            $current_id = $parent_id;
        }
        $this->data['form_list']['concat_category_map'] = $concat_category_map;


        $this->data['form_list']['lang_code'] = $lang_code;

        $pn_pc_edit = isset($result_data['path_name']) ? $result_data['path_name'] : '';
        $seo_url_pc_edit = $this->website_common->seo_canonical_path('product/list', $pn_pc_edit);
        $this->data['seo_page_hint'] = $seo_url_pc_edit !== '' ? $seo_url_pc_edit : '/product/list/{path_name}';
        $this->website_common->merge_seo_into_form_meta($this->data['form_list'], $seo_url_pc_edit, $lang_code);

        // 定義圖片路徑
        if($this->data['form_list']['parent_id']>0){
        /**
         * 定義狀態參數
         *
         * pic_size : 圖片尺寸
         **/
            $this->data['pic_size']      = $this->data['_pic_size_list']['product_category2_pic'];
        $this->data['icon_size']      = $this->data['_pic_size_list']['product_category_icon'];
        $this->data['form_list']['pic_src']      = ($this->data['form_list']['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_category2_pic']}/{$this->data['form_list']['pic']}" : '';
        }else{
            /**
             * 定義狀態參數
             *
             * pic_size : 圖片尺寸
             **/
            $this->data['pic_size']      = $this->data['_pic_size_list']['product_category_pic'];
            $this->data['form_list']['pic_src']      = ($this->data['form_list']['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_category_pic']}/{$this->data['form_list']['pic']}" : '';

            $this->data['icon_size']      = $this->data['_pic_size_list']['product_category_icon'];
            $this->data['form_list']['icon_src']      = ($this->data['form_list']['icon'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_category_icon']}/{$this->data['form_list']['icon']}" : '';
        }


		// 產品分類初始化處理
		$this->_product_category_initialize($this->data['form_list']['parent_id'], 'edit');

		$this->load->view('/cms/product/product_category_edit.html',$this->data);
	}

	public function product_category_edit_check()
	{
		$table_name = 'product_category';
        $trans_table = 'product_category_trans';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array('content', 'head');
        $post_data = muki_data_xssclean($this->input->post(),$not_xss_clean_data);

        $old_path_name_pc = $this->common->get_data_f1('path_name', 'product_category', 'id = ?', array($post_data['id']));

        // ===========================================================
        $map_data = $this->cms_common->get_category_map_data($post_data['id'], $post_data['lang_code'],"product");
        $products_in_category = [];

        // 取得修改前原始category_map的串接id及產品id
        foreach($map_data as $val){
            if(empty($val['concat_map_id'])){
                continue;
            }
            $products_in_category[] = $val['product_id']; 
        }
              
        // 取得POST回傳那些產品          
        $post_product_arr = isset($post_data['product_id_in_category'])? $post_data['product_id_in_category']: array();
        
        // 比對回傳被取消選取的項目
        $remove_products_map = array_diff($products_in_category, $post_product_arr);

        if(!empty($remove_products_map)){
            // 如果POST回傳的有map已被取消選取, 則刪除對應map的資料
            foreach($remove_products_map as $p_id){

                // 拆分要刪除的map id
                $map_arr = explode("||", $map_data[$p_id]['concat_map_id']);
                foreach($map_arr as $val){
                    $data = array(
                        'filed_data' => array(),
                        'cond' => array('id' => $val)
                    );
                    $result = $this->common->command('delete','product_category_map',$data);
                }
            }
        }
        
        // 比對回傳被新增的項目
        $add_products_map = array_diff($post_product_arr, $products_in_category);

        if(!empty($add_products_map)){
            // 如果POST回傳的產品要加入
            foreach($add_products_map as $p_id){
                // 拆分要新增的category id
                $category_arr = explode("||", $post_data['concat_category_map']);
                for($level=1; $level<= count($category_arr); $level++){
                    $index = $level-1;

                    $data = array(
                        'filed_data' => array(
                            'product_id'=> $p_id,
                            'node_type' => count($category_arr)==$level?'node': 'folder',
                            'parent_id' => $level>1? $category_arr[$index-1]: 0,
                            'category_id' => $category_arr[$index],
                            'level' => $level,
                            'sort_id' => $this->common->get_data_f1('max(sort_id)+1','product_category_map')
                        ),
                        'cond' => array()
                    );
                    $res = $this->common->command('insert', 'product_category_map', $data);
                }
            }
        }
        // ===================================================================

        // 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

		// 顯示順序處理
		$sort_radio = $post_data['sort'];
		$old_sort = $post_data['old_sort'];
		$new_sort = intval($post_data['sort_value']);
		$sort_id = $this->sort->sort_edit_cond($table_name, 'parent_id', $post_data['parent_id'], $sort_radio, $old_sort, $new_sort);

        if($post_data['parent_id']>0){
            // 記錄上傳資料
            $files_elem_name = 'file';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["file"]["tmp_name"];                   //上傳檔案暫存檔名

            //有上傳檔案
            if (!empty($files_tmp_name)) {

                /** 定義上傳設定
                 * upload_path: 上傳路徑
                 * file_name: 定義檔案名稱
                 * allowed_types: 允許上傳檔類型
                 * max_size: 檔案大小限制
                 *
                 **/

                // 定義存檔路徑
                $save_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";

                // 判斷資料夾是否存在，不存在就建立
                $this->load->helper('file');
                muki_produced_dir($save_path);

                if (isset($post_data['file_name']) && !empty($post_data['file_name'])) {

                    $file_name = $post_data['file_name'];
                } else {
                    $file_name = 'file' . date("YmdHis" . rand(1, 999));
                }

                $upload_config = array(
                    'upload_path' => $save_path,
                    'file_name' => $file_name,
                    'allowed_types' => '*',
                    'max_size' => '102400000',
                );

                $filter_data = array(1);
                $category_file = $this->common->get_data_f1('file', 'product_category', 'id = ?', $post_data['id']);
                $category_file = isset($category_file) ? $save_path . '/' . $category_file : '';
                $result_data = muki_files_upload($files_elem_name, $files_tmp_name, $upload_config, $category_file, '1');
            }

        }
		// 整理輸入資料
		$id = $post_data['id'];
		$append_data = array(
            "file" => isset($result_data) ? $result_data['file_name'] : '',
			'status' => isset($post_data['status']) ? $post_data['status'] : 0,
			'modify_time' => date('Y-m-d H:i:s'),
			'modifier' => $_SESSION['admin_info']['account']
		);

		$unset_data = array('id', 'sort', 'old_sort', 'sort_value', 'path_edit');
        if($post_data['path_name']==''){
            array_push($unset_data,'path_name');
        }
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

        $head_raw_pc_edit = $this->input->post('head', false);
        unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

        // 取得圖片寬高設定與路徑
        if ($post_data['parent_id'] > 0) {
            $pic_size_pic             = $this->data['_phrase']['pic_size_list']['product_category2_pic'];
        }else{
        $pic_size_pic             = $this->data['_phrase']['pic_size_list']['product_category_pic'];
        }

        $pic_size_pic_detail      = muki_getPicSize($pic_size_pic);

        // 定義舊上傳資料
        $filter_data   = array($id,$post_data['lang_code']);
        $old_file      = $this->common->get_data_f1('pic', 'product_category_trans', 'category_id = ? AND language_code = ? ', $filter_data);
        $ori_file_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file}";

        // 記錄上傳資料
        $files_elem_name = 'pic'; //上傳元素名稱
        $files_tmp_name  = $_FILES["pic"]["tmp_name"]; //上傳檔案暫存檔名

        /** 定義上傳設定
         * upload_path: 上傳路徑
         * file_name: 定義檔案名稱
         * allowed_types: 允許上傳檔類型
         * max_size: 檔案大小限制
         *
         **/
        $upload_config = array(
            'upload_path'   => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
            'file_name'     => 'product_category_' . date("YmdHis" . rand(1, 999999)),
            'allowed_types' => 'jpg|jpeg|png',
            'max_size'      => '102400000',
        );

        $result_data = muki_files_upload($files_elem_name, $files_tmp_name, $upload_config, $ori_file_path, 1);


        // 有上傳圖片才做圖片處理
        if ($result_data != '') {
            $input_data_all['pic'] = $result_data['file_name'];

            // 刪除舊縮圖
            muki_file_del('./assets/uploads/' . $pic_size_pic . '/' . $old_file);

            // 做縮圖
            muki_ImageResize('assets/uploads/ori/' . $result_data['file_name'], 'assets/uploads/' . $pic_size_pic . '/' . $result_data['file_name'], $pic_size_pic_detail['width'], $pic_size_pic_detail['height'], 80);
        }

        // print_r($result_data);exit;

        // if ($post_data['parent_id'] == 0) {
        //     // 記錄上傳資料
        //     $files_elem_name = 'icon'; //上傳元素名稱
        //     $files_tmp_name  = isset($_FILES["icon"]["tmp_name"])?$_FILES["icon"]["tmp_name"]:''; //上傳檔案暫存檔名

        //     /** 定義上傳設定
        //      * upload_path: 上傳路徑
        //      * file_name: 定義檔案名稱
        //      * allowed_types: 允許上傳檔類型
        //      * max_size: 檔案大小限制
        //      *
        //      **/
        //     $upload_config = array(
        //         'upload_path'   => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
        //         'file_name'     => 'product_category_' . date("YmdHis" . rand(1, 999999)),
        //         'allowed_types' => 'jpg|jpeg|png',
        //         'max_size'      => '102400000',
        //     );

        //     $result_data = muki_files_upload($files_elem_name, $files_tmp_name, $upload_config, $ori_file_path, 1);

        //     // 有上傳圖片才做圖片處理
        //     if ($result_data != '') {
        //         $input_data_all['icon'] = $result_data['file_name'];

        //         $icon_size_pic             = $this->data['_phrase']['pic_size_list']['product_category_icon'];
        //         $icon_size_pic_detail      = muki_getPicSize($icon_size_pic);

        //         // 刪除舊縮圖
        //         muki_file_del('./assets/uploads/' . $icon_size_pic . '/' . $old_file);

        //         // 做縮圖
        //         muki_ImageResize('assets/uploads/ori/' . $result_data['file_name'], 'assets/uploads/' . $icon_size_pic . '/' . $result_data['file_name'], $icon_size_pic_detail['width'], $icon_size_pic_detail['height'], 80);
        //     }
        // }




        $input_data_main= $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);

		// 修改資料
		$data = array(
			'filed_data' => $input_data_main,
			'cond' => array('id' => $id)
		);

		$this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_CATEGORY_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        $input_data_trans= $this->cms_common->unset_unused_postcolumn($trans_table, $input_data_all);

        // 修改資料
        $data = array(
            'filed_data' => $input_data_trans,
            'cond' => array('category_id' => $id, 'language_code' => $post_data['lang_code'])
        );

        $this->common->command('update',$trans_table,$data);

        $new_path_name_pc = isset($input_data_main['path_name']) ? $input_data_main['path_name'] : $old_path_name_pc;
        if ($old_path_name_pc !== $new_path_name_pc && $old_path_name_pc !== '' && $new_path_name_pc !== '') {
            $this->website_common->rewrite_seo_canonical_url_changed(
                $this->website_common->seo_canonical_path('product/list', $old_path_name_pc),
                $this->website_common->seo_canonical_path('product/list', $new_path_name_pc)
            );
        }
        $seo_status_pc_edit = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
        $this->website_common->upsert_seo_page_row(
            $this->website_common->seo_canonical_path('product/list', $new_path_name_pc),
            $post_data['lang_code'],
            array(
                'name' => isset($post_data['category_name']) ? $post_data['category_name'] : '',
                'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                'analysis_code' => $head_raw_pc_edit !== false ? $head_raw_pc_edit : '',
                'status' => $seo_status_pc_edit,
            ),
            $_SESSION['admin_info']['account']
        );

		redirect($_SESSION['go_back_page']['url']);
	}

	public function product_category_del($id)
	{
		$table_name = 'product_category';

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
            $sql = "SELECT id, parent_id FROM {$table_name} WHERE FIND_IN_SET(id, get_product_category_child(?)) ";
            $filter_data = array($del_value);
            $res = $this->common->get_data($sql, $filter_data);

            foreach ($res['result_data'] as $key => $value) {
                $pn_del = $this->common->get_data_f1('path_name', 'product_category', 'id = ?', array($value['id']));
                if ($pn_del !== '' && $pn_del !== null) {
                    $this->website_common->delete_seo_rows_by_canonical_url(
                        $this->website_common->seo_canonical_path('product/list', $pn_del)
                    );
                }
                $data = array(
                    'filed_data' => array(),
                    'cond' => array('id' => $value['id'])
                );

                // 資料刪除並重新排序
                $send_value = array("{$menu_data['short_name']}_CATEGORY_DEL","刪除{$menu_data['short_topic']} ID: ({$value['id']})",'resort_cond',array($table_name,'parent_id',$value['parent_id']));
                $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
            }
        }

		redirect($_SESSION['go_back_page']['url']);
	}

    /*
     * @param   string  $type               匯出類型(list_all:列表所有資料、list_schema:只匯出列表欄位資訊的空表單)
    */
    public function product_export($type="list_all",$lang_code ='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        $this->load->model('common/cms_common');

        if($type=="list_all" OR $type=="list_schema"){
            $table= array('product_category_trans','product_picture','product_files','product_list', 'product_list_trans'); //,'product_video'
            $table_cond= array(
                'product_category_trans' => 'selected',
                'product_list' => 'escape',
                'product_list_trans' => 'escape',
                'product_picture' => 'selected',
                'product_files' => 'selected'
            ); //            'product_video' => 'selected',

            $cond_col= array(
                'product_category_trans' => array('category_name'),
                'product_list' => array('modifier','create_time','modify_time','create_time'),
                'product_list_trans' => array('id','finish_step','is_finish'),                
                'product_picture' => array('pic'),
                'product_files' => array('files')
            ); //            'product_video' => array('video'),

            $multi_col= array(
                'product_category_trans' => array('category_name' => 4),
                'product_list_trans' => array('inner_pic' => 5, 'spec' => 10, 'digital_spec' => 10, 'binary_switch' => 5)
            );

            // 取得各資料表欄位
            $fields= $this->cms_common->get_DB_field($table,$table_cond, $cond_col,$multi_col);

        } elseif($type=="quote_all" OR $type=="quote_schema"){
            $table= array('product_list','product_auto_quote'); 

            $table_cond= array(
                'product_list' => 'selected',
                'product_auto_quote' => 'escape'
            ); 

            $cond_col= array(
                'product_list' => array('product_name'),
                'product_auto_quote' => array()
            ); 
            $multi_col= array(
                'product_auto_quote' => array('content' => 3)
            );

            // 取得各資料表欄位
            $fields= $this->cms_common->get_DB_field($table, $table_cond, $cond_col,$multi_col);
            // 修改報價內容的欄位名稱
            foreach($fields as $key=> $field_data){
                if($field_data['name']=='content|1'){
                    $fields[$key]['comment']= "最低報價區間(>min)";
                }elseif($field_data['name']=='content|2'){
                    $fields[$key]['comment']= "最高報價區間(<=max)";
                }elseif($field_data['name']=='content|3'){
                    $fields[$key]['comment']= "區間單價";
                }
            }

        } elseif($type=="category_all" OR $type=="category_schema"){
            $table= array('product_list_trans','product_category_trans');  //

            $table_cond= array(
                'product_list_trans' => 'selected',
                'product_category_trans' => 'selected'
            ); 

            $cond_col= array(
                'product_list_trans' => array('product_id', 'product_name'),
                'product_category_trans' => array('category_name')
            ); 
            $multi_col= array(
                'product_category_trans' => array('category_name' => 4)
            );

            // 取得各資料表欄位
            $fields= $this->cms_common->get_DB_field($table, $table_cond, $cond_col,$multi_col);
        }
 


        // ====================== 匯出資料 =====================================================
        $column_letter= array('A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z',
            'AA','AB','AC','AD','AE','AF','AG','AH','AI','AJ','AK','AL','AM','AN','AO','AP','AQ','AR','AS','AT','AU','AV','AW','AX','AY','AZ',
            'BA','BB','BC','BD','BE','BF','BG','BH','BI','BJ','BK','BL','BM','BN','BO','BP','BQ','BR','BS','BT','BU','BV','BW','BX','BY','BZ',
            'CA','CB','CC','CD','CE','CF','CG','CH','CI','CJ','CK','CL','CM','CN','CO','CP','CQ','CR','CS','CT','CU','CV','CW','CX','CY','CZ');

        // 定義EXCEL初始化
        $config = array(
            'file_name' => 'Export_file',
            'Creator' => "",
            'LastModifiedBy' => '',
            'Title' => '',
            'Subject' => '',
            'Description' => '',
            'Keywords' => '',
            'Category' => ''
        );
    
        $this->load->library('excel',$config);

        $this->excel->setActiveSheetIndex(0);
        $this->excel->getActiveSheet()->setTitle('Upload_Sheet');

        if($type=="list_all")
        {
            //取得產品分類
            $sql= "SELECT pl.id as product_id ";
            if(in_array('product_category_trans',$table)){
                for($level=1; $level<=4; $level++){
                    $sql.= ", pc{$level}.category_name as category_name{$level} ";
                }
            }

            $sql.= "FROM product_list AS pl ";
            $filter_data= array();
            if(in_array('product_category_trans',$table)){
                for($level=1; $level<=4; $level++){
                    $sql.= " LEFT JOIN product_category_map AS pcm{$level} ON pl.id= pcm{$level}.product_id AND pcm{$level}.level= {$level} ";
                    $sql.= " LEFT JOIN product_category_trans AS pc{$level} ON (pcm{$level}.category_id= pc{$level}.category_id AND pc{$level}.language_code= ? ) ";
                    $filter_data[] = $lang_code;

                }
            }
            $result_data= $this->common->get_data($sql,$filter_data,"MULTIPLE");
            $result_data= $result_data['result_data'];

            foreach($result_data as $key => $product){
                for($level=1; $level<=4; $level++){
                    $col_name= "product_category_trans||category_name|".$level;
                    $product_category_data[$product['product_id']][$col_name]= $product['category_name'.$level];
                }
            }
          

            //取得產品資料
            $table_name= 'product_list';
            $result_data= $this->cms_common->get_table_all_data($table_name,$table_cond[$table_name], $cond_col[$table_name]);

            //有產品資料
            if(count($result_data)>0){


                foreach($result_data as $key => $product){
                    foreach($product as $col => $col_data){
                        $col_name= $table_name."||".$col;                        
                        $product_list_main[$product['id']][$col_name]= $col_data;
                    }
                }



                //取得產品資料
                $table_name= 'product_list_trans';
                $result_data= $this->cms_common->get_table_all_data($table_name,$table_cond[$table_name], $cond_col[$table_name]);

                $append_data= array('youtube_url'=>5,'file_url'=>3);
                $multi_col[$table_name]= muki_data_arrange($multi_col[$table_name],$append_data);
                $multi_col_name= array_keys($multi_col[$table_name]);

                foreach($result_data as $key => $product){
                    if($product['language_code']== $lang_code){
                        foreach($product as $col => $col_data){
                            if(in_array($col,$multi_col_name)){
                                $json_data= json_decode($col_data,TRUE);
                                for($i=1; $i<=$multi_col[$table_name][$col]; $i++){
                                    $col_name= $table_name."||".$col."|".$i;

                                    if(isset($json_data[$col.$i])){
                                        $product_list_data[$product['product_id']][$col_name]= $json_data[$col.$i];
                                    } else{
                                        $product_list_data[$product['product_id']][$col_name]= "";
                                    }
                                }
                            } else{
                                $col_name= $table_name."||".$col;
                                $product_list_data[$product['product_id']][$col_name]= $col_data;                    
                            }
                        }                        
                    }

                }

                $product_id_arr= array_keys($product_list_data);

                $table_name= 'product_picture';
                $product_picture_data= $this->cms_common->get_table_all_data($table_name,$table_cond[$table_name], $cond_col[$table_name],'product_id');

                $table_name= 'product_files';
                $product_files_data= $this->cms_common->get_table_all_data($table_name,$table_cond[$table_name], $cond_col[$table_name],'product_id');

                // 合併資料表
                foreach($product_id_arr as $p_id){
                    $export_data[$p_id]= muki_data_arrange($product_category_data[$p_id],$product_list_main[$p_id]);
                    $export_data[$p_id]= muki_data_arrange($export_data[$p_id],$product_list_data[$p_id]);

                    if(isset($product_picture_data[$p_id])){
                        $export_data[$p_id]= muki_data_arrange($export_data[$p_id],$product_picture_data[$p_id]);
                    }
                    if(isset($product_files_data[$p_id])){
                        $export_data[$p_id]= muki_data_arrange($export_data[$p_id],$product_files_data[$p_id]);
                    }            
                }

            } else{
                $export_data= array();
            }
        } elseif($type=="quote_all"){ 

            $sql= "Select pl.product_name, paq.* from product_auto_quote AS paq LEFT JOIN product_list AS pl ON pl.id= paq.product_id";
            $res= $this->common->get_data($sql,[],"MULTIPLE");
            $res= $res['result_data'];


            if(isset($res[0])){
                foreach($res as $key => $product){

                    // 處理json格式的content
                    $content_arr= json_decode($product['content'], TRUE);  
                    if(!empty($content_arr)){
                        // 計算該產品的報價區間筆數
                        $cnt= count($content_arr);

                        $key_arr= array_keys($content_arr);
                        for($i=1; $i<=$cnt; $i++){
                            $key_now= $product['product_id']."|".$key_arr[$i-1];
                            // 放入原始資料
                            $product_quote_data[$key_now]= $product;
                            // 替代為報價區間
                            // 分別存入報價區間的max/min/price
                            $product_quote_data[$key_now]['content|1']= $content_arr[$key_arr[$i-1]]['min'];
                            $product_quote_data[$key_now]['content|2']= $content_arr[$key_arr[$i-1]]['max'];
                            $product_quote_data[$key_now]['content|3']= $content_arr[$key_arr[$i-1]]['price'];
                            unset($product_quote_data[$key_now]['content']);
                        }
                    }
                }
                // 為KEY值加上資料表名稱
                foreach($product_quote_data as $key => $data){
                    foreach($data as $col_name => $col_data){
                        if($col_name=='product_name'){
                            $table="product_list";
                            $export_data[$key][$table."||".$col_name]= $col_data; 
                        } else{
                            $table="product_auto_quote";
                            $export_data[$key][$table."||".$col_name]= $col_data; 
                        }
                        
                    }
                }
            } else{
                $export_data= array();                            
            }

        } elseif($type=="quote_schema"){
            $sql= "Select product_name, id as product_id from product_list ";
            $res= $this->common->get_data($sql,[],"MULTIPLE");
            $res= $res['result_data'];
            if(isset($res[0])){
                // 為KEY值加上資料表名稱
                foreach($res as $key => $data){
                    foreach($data as $col_name => $col_data){
                        if($col_name=='product_name'){
                            $table="product_list";
                            $export_data[$key][$table."||".$col_name]= $col_data; 
                        } else{
                            $table="product_auto_quote";
                            $export_data[$key][$table."||".$col_name]= $col_data; 
                        }              
                    }
                }
            } else{
                $export_data= array();                            
            }

        } elseif($type=="category_all"){
            $sql= "Select DISTINCT plt.product_id, plt.product_name ";

            for($level=1; $level<=4; $level++){
                $sql.= ", pc{$level}.category_name as category_name{$level} ";
            }

            $sql.= " FROM product_list_trans as plt";


            for($level=1; $level<=4; $level++){


                if($level>1){
                    $parent_level= $level-1;
                    $sql.= " LEFT JOIN product_category_map AS pcm{$level} ON plt.product_id= pcm{$level}.product_id AND pcm{$level}.level= {$level} AND pcm{$level}.parent_id = pcm{$parent_level}.category_id";
                    $sql.= " LEFT JOIN product_category_trans AS pc{$level} ON (pcm{$level}.category_id= pc{$level}.category_id AND pc{$level}.language_code= ? ) ";        
                } else{
                    $sql.= " LEFT JOIN product_category_map AS pcm{$level} ON plt.product_id= pcm{$level}.product_id AND pcm{$level}.level= {$level} ";
                    $sql.= " LEFT JOIN product_category_trans AS pc{$level} ON (pcm{$level}.category_id= pc{$level}.category_id AND pc{$level}.language_code= ? ) ";                    
                }

                $filter_data[] = $lang_code;

            }

            $sql.= "where plt.language_code = ? ";
            $filter_data[] = $lang_code;


            $res= $this->common->get_data($sql,$filter_data,"MULTIPLE");
            $res= $res['result_data'];
            if(isset($res[0])){

                foreach($res as $key => $data){
                    foreach($data as $col_name => $col_data){
                        if($col_name=='product_id' OR $col_name=='product_name'){
                            $table="product_list_trans";
                            $export_data[$key][$table."||".$col_name]= $col_data; 
                        } else{
                            $table="product_category_trans";

                            $multi_col_num = str_replace("category_name","",$col_name);                            
                            $col_name = "category_name"."|".$multi_col_num;

                            $export_data[$key][$table."||".$col_name]= $col_data; 
                        }              
                    }
                }
            } else{
                $export_data= array();                            
            }            
            // muki_printr($export_data);exit;

        }elseif($type=="category_schema"){
            $sql= "Select plt.product_name, plt.product_id from product_list_trans as plt 
                    where plt.language_code = ? ";
            $res= $this->common->get_data($sql,array($lang_code),"MULTIPLE");
            $res= $res['result_data'];
            if(isset($res[0])){
                // 為KEY值加上資料表名稱
                foreach($res as $key => $data){
                    foreach($data as $col_name => $col_data){
                        $table="product_list_trans";
                        $export_data[$key][$table."||".$col_name]= $col_data; 
                    }
                }
            } else{
                $export_data= array();                            
            }  
            // muki_printr($export_data);exit;


        } else{ //只印出schema,不含資料
            $export_data= array();            
        }

        foreach ($fields as $key=> $field)
        {
            $column_now= $field['table_name']."||".$field['name'];
            // ================ 處理標題列 ===================================
            $this->excel->getActiveSheet()->setCellValue($column_letter[$key]."1", $field['table_name']."||\n".$field['name']);
            $this->excel->getActiveSheet()->setCellValue($column_letter[$key]."2", $field['type']);
            $this->excel->getActiveSheet()->setCellValue($column_letter[$key]."3", $field['comment']);
            // $this->excel->getActiveSheet()->getColumnDimension($column_letter[$key])->setWidth(30); 

            $this->excel->getActiveSheet()->getStyle($column_letter[$key]."1")->getAlignment()->setWrapText(true); 
            $this->excel->getActiveSheet()->getStyle($column_letter[$key]."2")->getAlignment()->setWrapText(true); 
            $this->excel->getActiveSheet()->getStyle($column_letter[$key]."3")->getAlignment()->setWrapText(true); 

            $this->excel->getActiveSheet()->getRowDimension(1)->setVisible(false);
            $this->excel->getActiveSheet()->getRowDimension(2)->setVisible(false);

            // 自動增加的欄位則隱藏
            if($field['EXTRA']=='auto_increment'){
                $this->excel->getActiveSheet()->getColumnDimension($column_letter[$key])->setVisible(false);
            } 
            // PK顯著標示
            if($field['primary_key']=='PRI'){
                $this->excel->getActiveSheet()->getStyle($column_letter[$key]."1")->getFill()
                    ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setRGB('FFC000'); 
            }
            // ================ 處理標題列END ===================================
            // ================ 載入資料 ================================



            if(count($export_data)>0){
                $row_now=4;
                foreach($export_data as $product_id => $product_data){
                    foreach($product_data as $col_name => $col_data){

                        if($col_name==$column_now){
                            $this->excel->getActiveSheet()->setCellValue($column_letter[$key].$row_now, $col_data);
                        }
                    }
                    $row_now++;
                }
            }
        }       

        //待補REF==================================================================
        // $this->excel->createSheet();
        // $this->excel->setActiveSheetIndex(1);
        // $this->excel->getActiveSheet()->setCellValue('A1', 'Something');
        // $this->excel->getActiveSheet()->setTitle('Ref_Sheet');
        //========================================================================

        $this->excel->setActiveSheetIndex(0);
        $this->excel->create_file('xls');

        // $this->cms_common->export_DB_field($fields);
        // $this->cms_common->export_DB_field_data($table,$table_cond, $cond_col,$multi_col);

    }

    public function product_management() // 產品資料管理(匯入及匯出 excel)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_product';
        $_SESSION['left_list_sub_class'] = 'product_management';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/";

        $this->data['own_pages_title'] = "{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/import_excel_check";
        $this->data['quote_check_pages_url'] = "/{$this->data['uri_first']}/import_quote_check";
        $this->data['category_check_pages_url'] = "/{$this->data['uri_first']}/import_category_check";


        // $this->data['category_check_pages_url'] = "/{$this->data['uri_first']}/import_category_check";
        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);



        if(isset($_SESSION['IMPORT_ERROR']) AND $_SESSION['IMPORT_ERROR']!=""){

            $_SESSION['CMS_MESSAGE'] = array(
                'message' => $_SESSION['IMPORT_ERROR'],
                'title' => "資料不完整"
            );

            //設定一次性SESSION
            $this->session->mark_as_flash('CMS_MESSAGE');
            unset($_SESSION['IMPORT_ERROR']);
        } elseif(isset($_SESSION['IMPORT_SUCCESS'])){
             $_SESSION['CMS_MESSAGE'] = array(
                'message' => $_SESSION['IMPORT_SUCCESS'],
                'title' => "資料上傳成功"
            );

            //設定一次性SESSION
            $this->session->mark_as_flash('CMS_MESSAGE');
            unset($_SESSION['IMPORT_SUCCESS']);           
        }



        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
        $this->load->view('/cms/product/product_management.html',$this->data);
    }

    public function import_excel_check()
    { 
        //產品Excel匯入
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        $this->load->library('excel');
        $this->load->model('common/cms_common');

        //以分號存入多值屬性的欄位
        $multi_data= array(
            'product_picture'=> array('pic'),
            'product_video'=> array('video'),
            'product_list_trans'=> array('inner_pic','youtube_url','file_url')
        );



        $excel_data= $this->cms_common->import_from_excel($multi_data);



        $exist_map= $this->cms_common->get_exist_item('product_category_map','product_id');
        $pic_arr= $this->cms_common->get_exist_item('product_picture','product_id');
        // $video_arr= $this->cms_common->get_exist_item('product_video','product_id');

        // muki_printr($excel_data);
        // muki_printr("---------------------");    
        // exit;


        $import_cnt=0;
        $table_name= 'product_list';
        foreach($excel_data[$table_name] as $row => $row_data){

            //整理上傳資料
            $escape_col= array();
            $modify= array( 
                'path_name' => empty($row_data['id'])? $this->common->get_data_f1('max(id)',$table_name) + 1: $row_data['path_name'],        
                'modifier'=> $_SESSION['admin_info']['account'],
                'create_time'=> date('Y-m-d H:i:s')
            );
            $input_data= $this->cms_common->arrange_input($row_data,$escape_col,$modify);

            if(empty($row_data['id'])){              
                $data = array(
                    'filed_data' => $input_data,
                    'cond' => array()
                );  

                $result = $this->common->command('insert',$table_name,$data);
                $product_id[$row] = $result['value']; //取出匯入的產品id  

            } else{
                $data = array(
                    'filed_data' => $input_data,
                    'cond' => array('id'=>$row_data['id'])
                );                

                $result = $this->common->command('update',$table_name,$data);
                $product_id[$row] = $row_data['id'];  
            }
            $import_cnt++;

        }


        $table_name= 'product_list_trans';
        foreach($excel_data[$table_name] as $row => $row_data){

            //整理上傳資料
            $escape_col= array();
            $modify= array( 
                'product_id' => $product_id[$row],
                'product_name' => (isset($excel_data['product_list'][$row]['product_name']) AND $row_data['product_name']=='')? $excel_data['product_list'][$row]['product_name']: $row_data['product_name'],
                'finish_step' => (isset($excel_data['product_picture'][$row]) AND $excel_data['product_picture'][$row]['pic']!='')? 3: 1,
                'is_finish' => (isset($excel_data['product_picture'][$row]) AND $excel_data['product_picture'][$row]['pic']!='')? 1: 0,
                'modifier'=> $_SESSION['admin_info']['account'],
                'create_time'=> date('Y-m-d H:i:s')
            );
            $input_data= $this->cms_common->arrange_input($row_data,$escape_col,$modify);

            if(empty($row_data['product_id'])){              
                $data = array(
                    'filed_data' => $input_data,
                    'cond' => array()
                );  

                $result = $this->common->command('insert',$table_name,$data);

            } else{
                $data = array(
                    'filed_data' => $input_data,
                    'cond' => array('product_id'=>$row_data['product_id'], 'language_code' => $row_data['language_code'])
                );                

                $result = $this->common->command('update',$table_name,$data);
            }
        }

        $table_name= 'product_category';
        $exist_category_data= $this->cms_common->get_category_data($table_name);

        foreach($excel_data['product_category_trans'] as $row => $row_data){

            $row_data['category_name']= str_replace("category_name","",$row_data['category_name']);
            $processed_data= $this->cms_common->set_category($table_name, $row_data['category_name'], $exist_category_data, $row);
            // muki_printr($processed_data);exit;

            $exist_category_data= $processed_data['exist_category_data'];
            $category_id= $processed_data['category_id'];

            if($processed_data['error_message']!=""){
                if(!isset($_SESSION['IMPORT_ERROR'])){
                    $_SESSION['IMPORT_ERROR']= $processed_data['error_message'];
                } else{
                    $_SESSION['IMPORT_ERROR'].= $processed_data['error_message'];
                }
            } 

            // PC Map 若已存在則刪掉重建
            // if(isset($exist_map[$product_id[$row]])){
            if(in_array($product_id[$row], $exist_map)){

                $data = array(
                    'filed_data' => array(),
                    'cond' => array('product_id'=> $product_id[$row])
                );
                $res = $this->common->command('delete', 'product_category_map', $data);

            }


            // 分類map
            for($level=1; $level<= count($category_id); $level++){

                if($level==1){

                    $data = array(
                        'filed_data' => array(
                            'product_id'=> $product_id[$row],
                            'node_type' => count($category_id)==$level?'node': 'folder',
                            'parent_id' => 0,
                            'category_id' => $category_id[$level],
                            'level' => $level,
                            'sort_id' => 1
                        ),
                        'cond' => array()
                    );
                    $res = $this->common->command('insert', 'product_category_map', $data);


                } else{
                    $data = array(
                        'filed_data' => array(
                            'product_id'=> $product_id[$row],
                            'node_type' => count($category_id)==$level?'node': 'folder',
                            'parent_id' => $category_id[$level-1],
                            'category_id' => $category_id[$level],
                            'level' => $level,
                            'sort_id' => 1
                        ),
                        'cond' => array()
                    );
                    $res = $this->common->command('insert', 'product_category_map', $data);
                }
            }
        }

        // Product_picture 若已存在則刪掉重建
        if(in_array($product_id[$row],$pic_arr)){
            $data = array(
                'filed_data' => array(),
                'cond' => array('product_id'=> $product_id[$row])
            );
            $res = $this->common->command('delete', 'product_picture', $data);

        }


        foreach($excel_data['product_picture'] as $row => $row_data){
            $temp_arr= json_decode($row_data['pic'],TRUE);
            if(is_array($temp_arr) AND $temp_arr['pic1']!=""){
                $pic_index=0;
                foreach($temp_arr as $key => $val){

                    $input_data = array(
                        'product_id' => $product_id[$row],
                        'language_code' => $excel_data['product_list_trans'][$row]['language_code'],
                        'pic' => $val,
                        'list_show' => $pic_index==0? 1: 0,
                        'sort_id' => $pic_index,
                        'status' => 1,
                        'modifier' => $_SESSION['admin_info']['account'],
                        'create_time' => date('Y-m-d H:i:s'),
                        'modify_time' => date('Y-m-d H:i:s') 
                    );

                    $data = array(
                        'filed_data' => $input_data,
                        'cond' => array()
                    );  

                    $result = $this->common->command('insert','product_picture',$data);
                    $pic_index++;
                }
            }

        }
        // Product_video 若已存在則刪掉重建
        // if(in_array($product_id[$row],$video_arr)){

        //     $data = array(
        //         'filed_data' => array(),
        //         'cond' => array('product_id'=> $product_id[$row])
        //     );
        //     $res = $this->common->command('delete', 'product_video', $data);

        // }

        // foreach($excel_data['product_video'] as $row => $row_data){

        //     $row_data['video']= str_replace('video',"",$row_data['video']);
        //     $temp_arr= json_decode($row_data['video'],TRUE);
        //     if(is_array($temp_arr) AND $temp_arr[1]!="" ){
        //         $video_index=0;        
        //         foreach($temp_arr as $key => $val){

        //             $input_data = array(
        //                 'product_id' => $product_id[$row],
        //                 'video' => $val,
        //                 'list_show' => $video_index==0? 1: 0,
        //                 'sort_id' => $video_index,
        //                 'status' => 1,
        //                 'modifier' => $_SESSION['admin_info']['account'],
        //                 'create_time' => date('Y-m-d H:i:s'),
        //                 'modify_time' => date('Y-m-d H:i:s') 
        //             );

        //             $data = array(
        //                 'filed_data' => $input_data,
        //                 'cond' => array()
        //             );  
        //             $result = $this->common->command('insert','product_video',$data);
                        // $video_index++;
        //         }

        //     }
        // }
        
        $_SESSION['IMPORT_SUCCESS']= "成功匯入 {$import_cnt} 筆產品!";
            
        redirect('cms_product/product_management');
    }

    public function import_quote_check()
    {
        //產品Excel匯入
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        $this->load->library('excel');
        $this->load->model('common/cms_common');

        $excel_data= $this->cms_common->import_from_excel();





        // muki_printr($excel_data);
        // muki_printr("---------------------");    
        // exit;

        $import_cnt=0;
        $table_name= 'product_auto_quote';
        // 整理匯入資料
        foreach($excel_data[$table_name] as $row => $row_data){
            //若無product_id則由product_name搜尋
            $product_name= $excel_data['product_list'][$row]['product_name'];
            if($row_data['product_id']=='' AND $product_name!=''){
                $product_id= $this->common->get_data_f1('id','product_list','product_name= ? ',$product_name);
                $excel_data[$table_name][$row]['product_id']= $product_id;
            }
            $temp=array(); $json_data=array();
            $replace_content= str_replace('content1','min',$row_data['content']);
            $replace_content= str_replace('content2','max',$replace_content);
            $replace_content= str_replace('content3','price',$replace_content);
            $temp= json_decode($replace_content,TRUE);
            // $json_data[$temp['min']]= $temp;
            
            $excel_data[$table_name][$row]['content']= $temp;



        }
        // muki_printr($excel_data);

        // 合併產品的報價區間
        foreach($excel_data[$table_name] as $row => $row_data){
            if($row_data['product_id']!=''){
                $product_id= $row_data['product_id'];
                foreach($row_data as $col => $col_data){
                    if($col=='content'){
                        if($col_data['max']!="" ){
                            $arrange_data[$table_name][$product_id]['content'][$col_data['min']]= $col_data;
                        } else{
                            // 資料不完整
                            $arrange_data[$table_name][$product_id]['content']= array();
                        }
                        
                    } else{
                        $arrange_data[$table_name][$product_id][$col]= $col_data;
                    }
                }
            } else{
                //找無對應產品, 不處理
            }

        }
        // exit;

        // 將content進行json encode
        foreach($arrange_data[$table_name] as $product_id => $row_data){
            foreach($row_data as $col => $col_data){
                if($col=='content'){
                    if($col_data!=array()){
                        $arrange_data[$table_name][$product_id]['content']= json_encode($col_data,JSON_FORCE_OBJECT);
                    } else{
                        unset($arrange_data[$table_name][$product_id]);
                    }
                }
            }
        }

        $exist_map= $this->cms_common->get_exist_item($table_name,'product_id');

        foreach($arrange_data[$table_name] as $row => $row_data){

            //整理上傳資料
            $escape_col= array();
            $modify= array( 
                'modifier'=> $_SESSION['admin_info']['account'],
                'modify_time'=> date('Y-m-d H:i:s')
            );
            $input_data= $this->cms_common->arrange_input($row_data,$escape_col,$modify);

            // 若已存在則刪除舊資料
            if(in_array($input_data['product_id'],$exist_map)){
                $data = array(
                    'filed_data' => array(),
                    'cond' => array('product_id'=> $row_data['product_id'])
                );
                $res = $this->common->command('delete', $table_name, $data);   
                muki_printr($res);             
            }


            $data = array(
                'filed_data' => $input_data,
                'cond' => array()
            );  
            $result = $this->common->command('insert',$table_name,$data);
                // muki_printr($result);             

            $import_cnt++;

        }
        
        $_SESSION['IMPORT_SUCCESS']= "成功匯入 {$import_cnt} 筆產品!";
        redirect('cms_product/product_management');
    }
    public function import_category_check()
    {
        //產品Excel匯入
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        $this->load->library('excel');
        $this->load->model('common/cms_common');

        $excel_data= $this->cms_common->import_from_excel();

        // muki_printr($excel_data);
        // muki_printr("---------------------");    

        $import_cnt=0;

        $table_name= 'product_category';
        $exist_category_data= $this->cms_common->get_category_data($table_name);
        $exist_map= $this->cms_common->get_exist_item('product_category_map','product_id');


        $table_name= 'product_list';
        foreach($excel_data[$table_name] as $row => $row_data){
            if($row_data['id']!=''){
                $product_id[$row]= $row_data['id'];
            } else{
                $product_id[$row]= $this->common->get_data_f1('id', 'product_list_trans', 'product_name= ? ', $row_data['product_name']);
            }

            // PC Map 若已存在則刪掉重建
            if(is_array($exist_map) && in_array($product_id[$row], $exist_map)){

                $data = array(
                    'filed_data' => array(),
                    'cond' => array('product_id'=> $product_id[$row])
                );
                $res = $this->common->command('delete', 'product_category_map', $data);

            }
        }

        $table_name= 'product_category';
        foreach($excel_data['product_category_trans'] as $row => $row_data){

            $row_data['category_name']= str_replace("category_name","",$row_data['category_name']);
            $processed_data= $this->cms_common->set_category($table_name, $row_data['category_name'], $exist_category_data, $row);

            

            $exist_category_data= $processed_data['exist_category_data'];
            $category_id= $processed_data['category_id'];

            if($processed_data['error_message']!=""){
                if(!isset($_SESSION['IMPORT_ERROR'])){
                    $_SESSION['IMPORT_ERROR']= $processed_data['error_message'];
                } else{
                    $_SESSION['IMPORT_ERROR'].= $processed_data['error_message'];
                }
            } 



            $sql = "SELECT category_id, level FROM product_category_map where product_id = ? ";
            $filter_data = array($product_id[$row]);
            $res = $this->common->get_data($sql,$filter_data,'MULTIPLE');


            foreach($res['result_data'] as $value){
                $map_data[$value['level']][]= $value['category_id'];
            }

            // 分類map
            for($level=1; $level<= count($category_id); $level++){

                if(!isset($map_data[$level]) OR !in_array($category_id[$level], $map_data[$level])){
                    if($level==1){
                        $data = array(
                            'filed_data' => array(
                                'product_id'=> $product_id[$row],
                                'node_type' => count($category_id)==$level?'node': 'folder',
                                'parent_id' => 0,
                                'category_id' => $category_id[$level],
                                'level' => $level,
                                'sort_id' => 1
                            ),
                            'cond' => array()
                        );
                        $res = $this->common->command('insert', 'product_category_map', $data);
                    } else{
                        $data = array(
                            'filed_data' => array(
                                'product_id'=> $product_id[$row],
                                'node_type' => count($category_id)==$level?'node': 'folder',
                                'parent_id' => $category_id[$level-1],
                                'category_id' => $category_id[$level],
                                'level' => $level,
                                'sort_id' => 1
                            ),
                            'cond' => array()
                        );
                        $res = $this->common->command('insert', 'product_category_map', $data);
                    }
                }
            }
        }
        
        $_SESSION['IMPORT_SUCCESS']= "成功匯入產品分類!";
        redirect('cms_product/product_management');
    }

	// 多選刪除處理
    public function product_category_multiple_del($page_name)
    {
    	// 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->product_category_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

//產品排序列表-----------------------------------------------------------------------------------------------------------

    public function product_category_map_sort($id, $page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_product';
        $_SESSION['left_list_sub_class'] = 'product_category';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $filter_data = array($id);
        $menu_sub_name = $this->common->get_data_f1('category_name','product_category','id = ?',$filter_data);

        // 紀錄自身ID
        $this->data['id'] = $id;

        // 定義表格資料
        $this->data['table_list'] = array();

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * own_pages_url : 定義自身頁面連結
         * add_pages_url : 定義新增連結
        **/
        $this->data['own_pages_title'] = "產品排序({$menu_sub_name})";
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$id}";
        $this->data['add_pages_url'] = "";

        /**
         * 定義狀態參數
         *
         * status_label : 定義處理狀態名稱
         * thumb_size : 定義縮圖尺寸
        **/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['thumb_size'] = $this->data['_phrase']['cms_thumb_size'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(),$this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 定義搜尋陣列
        $search_data = array('keyword' => '','status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT product_list.id AS product_id, product_category.id AS product_category_id,
                       product_picture.pic, product_list.product_name, product_category_map.sort_id, product_list.status
                FROM product_category AS product_category
                    INNER JOIN product_category_map AS product_category_map ON product_category.id = product_category_map.category_id
                    LEFT JOIN product_list AS product_list ON product_category_map.product_id = product_list.id
                    LEFT JOIN product_picture AS product_picture ON product_list.id = product_picture.product_id AND product_picture.list_show = 1
                WHERE product_category.id = ? ";
        $filter_data = array($id);

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND product_list.name LIKE ?  ";
            $keyword_data = array(
                "%{$this->data["keyword"]}%"
            );
            $filter_data = array_merge($filter_data,$keyword_data);
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND product_list.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }


        $sql.= "GROUP BY product_list.id ORDER BY product_category_map.sort_id ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 30,                               //每頁顯示筆數
            'uri_segment' => 4,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得資料
        $return_data = $this->common->select_pages($sql,$filter_data,$page_variable);
        $this->data['table_list'] = $return_data['table_list'];
        $this->data['total_rows'] = $return_data['total_rows'];
        $this->data['total_page'] = $return_data['total_page'];

        // 整理資料
        foreach ($this->data['table_list'] as $key => $value) {
            // 定義產品圖片
            $value['pic_src'] = ($value['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/{$value['pic']}" : '';

            // 定義狀態
            $value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];
            $value['status_str'] = $this->data['status_label'][$value['status']];

            // 定義每筆資料的操作連結
            $value['edit_url'] =  "/{$this->data['uri_first']}/product_category_map_sort_edit/{$value['product_category_id']}/{$value['product_id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/product/product_category_map_sort.html',$this->data);
    }

    public function product_category_map_sort_edit($product_category_id, $product_id)
    {
        $_SESSION['left_list_main_class'] = 'cms_product';
        $_SESSION['left_list_sub_class'] = 'product_category';

        // 選單 & 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = '修改子選單';
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/product_category_map_sort_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT product_list.id AS product_id, product_category.id AS product_category_id,
                       product_list.product_name, product_category_map.sort_id, product_list.status
                FROM product_category AS product_category
                    LEFT JOIN product_category_map AS product_category_map ON product_category.id = product_category_map.category_id
                    LEFT JOIN product_list AS product_list ON product_category_map.product_id = product_list.id
                WHERE product_category.id = ? AND product_list.id = ?";
        $filter_data = array($product_category_id, $product_id);
        $result_data = $this->common->select_edit($sql, $filter_data);
        $this->data['form_list'] = $result_data;

        // 定義狀態
        $this->data['form_list']['status_class'] = $this->data['_phrase']['status_class'][$this->data['form_list']['status']];
        $this->data['form_list']['status_str'] = $this->data['_phrase']['status'][$this->data['form_list']['status']];

        $this->load->view('/cms/product/product_category_map_sort_edit.html',$this->data);
    }

    public function product_category_map_sort_edit_check()
    {
        $table_name = 'product_category_map';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        $product_id = $post_data['product_id'];
        $product_category_id = $post_data['product_category_id'];

        //強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit_cond($table_name,'category_id',$product_category_id,$sort_radio,$old_sort,$new_sort);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('product_id','product_category_id','sort','old_sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('product_id' => $product_id, 'category_id' => $product_category_id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array('PRODUCT_CATEGORY_MAP_SORT_EDIT',"修改產品順序 ID: ({$id})"));

        redirect($_SESSION['go_back_page']['url']);
    }

// 產品列表-----------------------------------------------------------------------------------------------------------

    public function product_list($page=1, $lang_code='')
	{
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_product';
		$_SESSION['left_list_sub_class'] = 'product_list';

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
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/";
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/product_add/";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/product_multiple_del/{$this->data['uri_second']}";
		$this->data['ajax_table_name'] = "product_list";

		/**
		 * 定義狀態參數
		 *
		 * status_label : 定義處理狀態名稱
         * thumb_size : 定義縮圖尺寸
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['thumb_size'] = $this->data['_phrase']['cms_thumb_size'];

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','product_category_1' => '','product_category_2' => '','product_category_3' => '','start_date' => '','end_date' => '','status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 取得預設分類最大層數
        $product_info = $this->common->get_system_conf('PRODUCT_INFO');
        $this->data['category_max_level'] = $product_info['category_max_level'];


        for($level=1; $level<=4; $level++)
        {
            $parent_level= $level-1;            
            if($level==1){
                // 取得產品主分類
                $sql = "SELECT pc.id, pct.category_name
                        FROM product_category as pc
                        LEFT JOIN product_category_trans as pct ON pc.id = pct.category_id AND pct.language_code= ? 
                        WHERE level = 1 AND status = 1
                        ORDER BY sort_id";
                $res = $this->common->get_data($sql, array($lang_code));
                $this->data['product_category_1_num'] = $res['num_rows'];
                $this->data['product_category_1_data'] = $res['result_data'];

                // 整理產品主分類資料
                foreach ($this->data['product_category_1_data'] as $key => $value) {
                    // 當前搜尋該分類時紀錄選取
                    $value['selected'] = 0;
                    if($value['id'] == $this->data['product_category_1']) {
                        $value['selected'] = 1;
                    }
                    $this->data['product_category_1_data'][$key] = $value;
                }

            } elseif($level>1 AND $this->data["product_category_{$parent_level}"] != '') {
    
                $this->data["product_category_{$level}_num"] = 0;
                $this->data["product_category_{$level}_data"] = array();

                // 取得產品第N層分類
                $sql = "SELECT pc.id, pct.category_name
                        FROM product_category AS pc
                        LEFT JOIN product_category_trans as pct ON pc.id = pct.category_id AND pct.language_code= ?                         
                        WHERE parent_id = ? AND status = 1
                        ORDER BY sort_id";
                $filter_data = array($lang_code, $this->data["product_category_{$parent_level}"]);
                $res = $this->common->get_data($sql, $filter_data);                        
                $this->data["product_category_{$level}_num"] = $res["num_rows"];
                $this->data["product_category_{$level}_data"] = $res["result_data"];

                // 整理產品分類資料
                foreach ($this->data["product_category_{$level}_data"] as $key => $value) {
                    // 當前搜尋該分類時紀錄選取
                    $value["selected"] = 0;
                    if($value["id"] == $this->data["product_category_{$level}"]) {
                        $value["selected"] = 1;
                    }
                    $this->data["product_category_{$level}_data"][$key] = $value;
                }
            }
        }

        // 定義步驟資料
        $sql = "SELECT name, topic, sort_id FROM product_step WHERE status = 1 ORDER BY sort_id ";
        $filter_data = array();
        $res = $this->common->get_data($sql, $filter_data);

        // 整理步驟資料
        $idx = 1;
        $step_data = array();
        foreach ($res['result_data'] as $key => $value) {
            $step_data[$idx++] = $value;
        }

        // // 建立產品分類地圖暫存表
        // $this->temporary_table_model->create_product_category_map_temporary();

        // // 建立產品分類地圖資料暫存表
        // $this->temporary_table_model->create_product_category_map_data_temporary();

		// 定義資料庫搜尋
		/*$sql = "SELECT product_list.id, product_list.product_name,product_list.stock, product_list.price, product_list.start_date, product_list.end_date,
                       product_list.finish_step, product_list.is_finish, product_picture.pic,
                       product_category_map_arrange.product_category_map_group AS product_belong_category_group,
                       product_list.status,product_list.hot,product_list.sort_id
				FROM product_list AS product_list
                    LEFT JOIN product_picture AS product_picture ON product_list.id = product_picture.product_id AND product_picture.list_show = 1
                    LEFT JOIN product_category_map_temporary AS product_category_map_arrange ON product_list.id = product_category_map_arrange.product_id
                    LEFT JOIN product_category_map_data_temporary AS product_category_map_data ON product_list.id = product_category_map_data.product_id
                    LEFT JOIN product_spec AS ps ON product_list.id = ps.product_id
                WHERE product_list.product_type = 'general' ";*/

        // $sql = "SELECT product_list.id, product_list.path_name, product_list.product_name,product_list.stock, product_list.price, product_list.start_date, product_list.end_date, 
        //                product_list.finish_step, product_list.is_finish, product_picture.pic,
        //                product_category_map_arrange.product_category_map_group AS product_belong_category_group,
        //                product_list.status,product_list.hot,product_list.sort_id
        //         FROM product_list AS product_list
        //             LEFT JOIN product_picture AS product_picture ON product_list.id = product_picture.product_id AND product_picture.list_show = 1
        //             LEFT JOIN product_category_map_temporary AS product_category_map_arrange ON product_list.id = product_category_map_arrange.product_id
        //             LEFT JOIN product_category_map_data_temporary AS product_category_map_data ON product_list.id = product_category_map_data.product_id
        //             LEFT JOIN product_spec AS ps ON product_list.id = ps.product_id
        //         WHERE 1=1 ";

        $sql = "SELECT product_list_trans.*, pl.id, pl.path_name, pl.product_model, pl.stock, pl.price, pl.hot, pl.status, pl.sort_id, product_picture.pic
                FROM product_list AS pl
                    LEFT JOIN product_list_trans ON pl.id= product_list_trans.product_id AND language_code='{$lang_code}'
                    LEFT JOIN product_picture AS product_picture ON pl.id = product_picture.product_id AND product_picture.list_show = 1
                    LEFT JOIN product_category_map ON pl.id = product_category_map.product_id
                    LEFT JOIN product_spec AS ps ON pl.id = ps.product_id
                WHERE 1=1 ";


		$filter_data = array();

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND (pl.product_name LIKE ? ) ";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

        // 定義關鍵字搜尋
        // if($this->data["product_category_3"] != "") {
        //     $sql.= "AND product_category_map_data.category_id = ?  ";
        //     $filter_data[] = array($this->data['product_category_3']);
        // } else if($this->data["product_category_2"] != "") {
        //     $sql.= "AND product_category_map_data.category_id = ?  ";
        //     $filter_data[] = array($this->data['product_category_2']);
        // } else if($this->data["product_category_1"] != "") {
        //     $sql.= "AND product_category_map_data.category_id = ?  ";
        //     $filter_data[] = array($this->data['product_category_1']);
        // }



        // 定義關鍵字搜尋
        if($this->data["product_category_3"] != "") {
            $sql.= "AND product_category_map.category_id = ?  ";
            $filter_data[] = array($this->data['product_category_3']);
        } else if($this->data["product_category_2"] != "") {
            $sql.= "AND product_category_map.category_id = ?  ";
            $filter_data[] = array($this->data['product_category_2']);
        } else if($this->data["product_category_1"] != "") {
            $sql.= "AND product_category_map.category_id = ?  ";
            $filter_data[] = array($this->data['product_category_1']);
        }




        // // 定義開始時間搜尋
        // if($this->data['start_date'] != "") {
        //     $sql.= "AND product_list.start_date >= ? ";
        //     $filter_data[] = $this->data['start_date'];
        // }

        // // 定義結束時間搜尋
        // if($this->data['end_date'] != "") {
        //     $sql.= "AND product_list.end_date <= ? ";
        //     $filter_data[] = $this->data['end_date'];
        // }

		// // 定義狀態搜尋
		// if($this->data["status_sel"] != "") {
		// 	$sql.= "AND product_list.status = ? ";
		// 	$filter_data[] = $this->data["status_sel"];
		// }

		$sql.= "GROUP BY pl.id ORDER BY pl.sort_id ASC ";

		// 定義分頁需要的變數
		$page_variable = array(
			'page' => $page,								//當前頁數
			'base_url' => $this->data['own_pages_url'],		//分頁URL
			'per_page' => 30,								//每頁顯示筆數
			'uri_segment' => 3,								//URI哪一段為頁數
			'num_links' => 3,								//頁碼前後連結頁數
		);

		// 取得資料
		$return_data = $this->common->select_pages($sql,$filter_data,$page_variable);
		$this->data['table_list'] = $return_data['table_list'];
		$this->data['total_rows'] = $return_data['total_rows'];
		$this->data['total_page'] = $return_data['total_page'];

        // muki_printr($return_data);exit;

		// 整理資料
		foreach ($this->data['table_list'] as $key => $value) {
			// 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義產品圖片
            $value['pic_src'] = ($value['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/{$value['pic']}" : '';

            // 定義當前步驟
            $current_step = $value['finish_step'] + 1;
            $value['current_step_str'] = ($value['is_finish'] == 0) ? "未完成，目前步驟{$current_step}：{$step_data[$current_step]['topic']}" : '';

            // 定義上架期間
            // $value['shelf_period'] = "{$value['start_date']} ~ ";
            // $value['shelf_period'].= ($value['end_date'] != '9999-12-31') ? $value['end_date'] : '永久';


            // // 解析產品所屬分類
            // $value['product_belong_category_data'] = array();
            // $belong_category_data = array();
            // if($value['product_belong_category_group']) {
            //     // 定義所屬分類名稱
            //     $belong_category_str = '';

            //     $product_belong_category_analysis = explode('###interval###', $value['product_belong_category_group']);

            //     foreach ($product_belong_category_analysis as $belong_category_key => $belong_category_value) {
            //         $belong_category_expload = explode('###gap###', $belong_category_value);

            //         $belong_category_data[] = array(
            //             'product_id' => $belong_category_expload[0],
            //             'node_type' => $belong_category_expload[1],
            //             'parent_id' => $belong_category_expload[2],
            //             'category_id' => $belong_category_expload[3],
            //             'level' => $belong_category_expload[4],
            //             'category_name' => $belong_category_expload[5],
            //         );
            //     }

            //     // 初始化資料夾名稱
            //     $first_folder_name = '';
            //     $second_folder_name = '';

            //     foreach ($belong_category_data as $belong_category_key => $belong_category_value) {
            //         // 根據節點類型做資料處理
            //         if($belong_category_value['node_type'] == 'folder') {
            //             // 根據層級做處理
            //             if($belong_category_value['level'] == 1) {
            //                 // 初始化資料夾名稱
            //                 $first_folder_name = '';
            //                 $second_folder_name = '';

            //                 // 紀錄第一層資料夾名稱
            //                 $first_folder_name = $belong_category_value['category_name'];
            //             } else {
            //                 // 紀錄第二層資料夾名稱
            //                 $second_folder_name = $belong_category_value['category_name'];
            //             }
            //         } else {
            //             // 定義整理的層級名稱
            //             $arrange_category_name = '';

            //             // 第一層資料夾名稱不為空，且該節點不為第一層就紀錄
            //             if($first_folder_name != '' AND $belong_category_value['level'] != 1) {
            //                 $arrange_category_name.= "{$first_folder_name} → ";
            //             }

            //             // 第二層資料夾名稱不為空，且該節點不為第二層就紀錄
            //             if($second_folder_name != '' AND $belong_category_value['level'] != 2) {
            //                 $arrange_category_name.= "{$second_folder_name} → ";
            //             }

            //             // 紀錄該節點分類名稱
            //             $arrange_category_name.= $belong_category_value['category_name'];

            //             // 將整理的分類名稱紀錄
            //             $belong_category_str = $arrange_category_name;

            //             // 僅記錄最後一層分類資料
            //             $value['product_belong_category_data'][] = $belong_category_str;
            //         }
            //     }
            // }
            // // 定義產品所屬分類數量
            // $value['product_belong_category_num'] = count($value['product_belong_category_data']);



            // 解析產品所屬分類
            // 產品分類
            $product_category_map= $this->cms_common->arrange_category_map("product", array('product_id'=> $value['product_id'])); 
            $category_name_map='';
            foreach($product_category_map as $c_node_id => $map_data){
                $category_label= "<a href='/cms_product/product_category_edit/{$c_node_id}' target='_blank'>{$map_data['category_name_map']}</a>";

                $category_name_map = $category_name_map==''? $category_label: $category_name_map.'<br>'.$category_label;
            }
            $value['category_name_map'] = $category_name_map;

			// 定義每筆資料的操作連結
			$value['edit_url'] = ($value['is_finish'] == 0) ? "/{$this->data['uri_first']}/product_add/{$step_data[$current_step]['name']}/{$value['id']}" : 
                                    "/{$this->data['uri_first']}/product_edit/{$step_data[1]['name']}/{$value['id']}";     
            $value['quote_pages_url'] = "/{$this->data['uri_first']}/product_auto_quote/{$value['id']}";
			$value['copy_url'] = "/{$this->data['uri_first']}/product_copy/{$value['id']}";
			$value['del_url'] = "/{$this->data['uri_first']}/product_del/{$value['id']}";

			$this->data['table_list'][$key] = $value;
		}
            // muki_printr($category_name_map);exit;
		$this->load->view('/cms/product/product_list.html',$this->data);
	}

// 產品新增-----------------------------------------------------------------------------------------------------------

	public function product_add($step_name='', $product_id=0, $lang_code='')
	{
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_product';
		$_SESSION['left_list_sub_class'] = 'product_list';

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

		// 根據最後一筆瀏覽紀錄，判斷上頁網址是否不同，不同才定義返回上頁網址
		$last_history_url = end($_SESSION['history_url']);
		if(!strstr($last_history_url['url'], "/{$this->data['uri_first']}/{$this->data['uri_second']}")) {
			// 定義返回上頁網址
        	$this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);
		}

        // 定義返回頁面
        $_SESSION['go_back_page']['url'] = "/{$this->data['uri_first']}/product_list";

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        if($product_id > 0) {
            $sql = "SELECT finish_step, is_finish FROM product_list_trans WHERE product_id = ?  AND language_code = ? ";
            $filter_data[] = $product_id;               
            $filter_data[] = $lang_code;      
        	$res = $this->common->get_data($sql, $filter_data, 'SINGLE');

            $finish_step = $res['result_data']['finish_step'];
        	$is_finish = $res['result_data']['is_finish'];
        } else {
        	$finish_step = 0;
        	$is_finish = 0;
        }

        // 產品初始化處理
		$this->_product_initialize($step_name, $product_id, $finish_step, $is_finish, 'add');

		// 紀錄是否完成
		$this->data['is_finish'] = $is_finish;

		// 紀錄步驟
		$this->data['step'] = $this->step;

		// 紀錄步驟資料
		$this->data['step_data'] = $this->step_data;
        foreach($this->data['step_data'] as $step => $val){
            $this->data['step_data'][$step]['lang_code'] = $lang_code;
        }

		// 紀錄步驟HTML
        $this->data['product_step_html'] = $this->load->view('/cms/product/includes/product_step.html', $this->data, TRUE);

        // 定義要傳送的資料
        $send_data = array(
        	'product_id' => $product_id,
        	'finish_step' => $finish_step,
            'lang_code' => $lang_code,
        	'is_finish' => $is_finish,
        );

        // 根據步驟名稱，呼叫動態方法
		$step_name = $this->step_name;


		$this->$step_name($send_data);
	}

// 產品修改-----------------------------------------------------------------------------------------------------------

    public function product_edit($step_name='', $product_id=0, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_product';
        $_SESSION['left_list_sub_class'] = 'product_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 
        $lang= $lang_code!=''? $this->data['_language_all'][$lang_code]['cms_name']: '';

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
        **/
        $this->data['own_pages_title'] = "修改{$lang}{$menu_topic}";

        // 根據最後一筆瀏覽紀錄，判斷上頁網址是否不同，不同才定義返回上頁網址
        $last_history_url = end($_SESSION['history_url']);
        if(!strstr($last_history_url['url'], "/{$this->data['uri_first']}/{$this->data['uri_second']}")) {
            // 定義返回上頁網址
            $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);
        }

        // 定義返回頁面
        $_SESSION['go_back_page']['url'] = "/{$this->data['uri_first']}/product_list";

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

            
        $sql = "SELECT finish_step, is_finish FROM product_list_trans WHERE product_id = ?  AND language_code = ? ";
        $filter_data[] = $product_id;               
        $filter_data[] = $lang_code;                

        $res = $this->common->get_data($sql, $filter_data, 'SINGLE');

        if(!empty($res['result_data'])){
            $finish_step = $res['result_data']['finish_step'];
            $is_finish = $res['result_data']['is_finish'];
        } else{
            // 如果多語系沒資料則新增
            $sql = "SELECT * FROM product_list_trans WHERE product_id = ? order by id";
            $res = $this->common->get_data($sql, $product_id, 'SINGLE');
            $res = $res['result_data'];

            if($res!=''){

                // 整理輸入資料
                $append_data = array(
                    'language_code' => $lang_code,
                    'finish_step' => 0,
                    'is_finish' => 0,                
                    'create_time' => date('Y-m-d H:i:s'),
                    'modify_time' => date('Y-m-d H:i:s'),
                    'modifier' => $_SESSION['admin_info']['account']
                );
                $unset_data = array('id');
                $input_data = muki_data_arrange($res,$append_data,$unset_data);

                $data = array(
                    'filed_data' => $input_data,
                    'cond' => array()
                );

                $res = $this->common->command('insert','product_list_trans',$data,'cms_insert_after',array("PRO{$product_id}_{$lang_code}_ADD","新增產品id{$product_id}_{$lang_code}語系"));

            }
            $finish_step = 0;
            $is_finish = 0;

        }
        // muki_printr($res);exit;

        // 產品初始化處理
        $this->_product_initialize($step_name, $product_id, $finish_step, $is_finish, 'edit');

        // 紀錄是否完成
        $this->data['is_finish'] = $is_finish;

        // 紀錄步驟
        $this->data['step'] = $this->step;

        // 紀錄步驟資料
        $this->data['step_data'] = $this->step_data;
        foreach($this->data['step_data'] as $step => $val){
            $this->data['step_data'][$step]['lang_code'] = $lang_code;
        }

        // 紀錄步驟HTML
        $this->data['product_step_html'] = $this->load->view('/cms/product/includes/product_step.html', $this->data, TRUE);

        // 定義要傳送的資料
        $send_data = array(
            'product_id' => $product_id,
            'finish_step' => $finish_step,
            'lang_code' => $lang_code,
            'is_finish' => $is_finish,
        ); 
        // 根據步驟名稱，呼叫動態方法
        $step_name = $this->step_name;
        $this->$step_name($send_data);
    }

// 產品複製-----------------------------------------------------------------------------------------------------------

    public function product_copy($product_id)
    {
        // 讀取陣列輔助函數
        $this->load->helper('array');

        if($product_id == ''){
            redirect($_SESSION['go_back_page']['url']);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        /**
         * 定義要複製的資料表
         *
         * product_list : 產品資料表
         * product_picture : 產品圖片資料表
         * product_description : 產品描述資料表
         * product_category_map : 產品分類對應地圖
         * product_additional_purchase : 產品加購資料表
         * product_recommend : 產品推薦資料表
         *
        **/
        $copy_tables = array(
            'product_list','product_list_trans', 'product_picture', 'product_description', 'product_category_map',
            'product_additional_purchase', 'product_recommend'
        );

        // 預設新產品ID為0
        $new_product_id = 0;

        // 開啟資料庫交易
        $this->db->trans_start();

        // 處理每個複製資料表資料
        foreach ($copy_tables as $tables_key => $table_name) {
            $filed_data = array();
            $where = '';
            $filter_data = array();

            // 如果資料表為產品資料就搜尋ID，反之搜尋產品ID
            if($table_name == 'product_list') {
                $where.= 'AND id = ? ';
                $filter_data[] = $product_id;
            } else {
                $where.= 'AND product_id = ? ';
                $filter_data[] = $product_id;
            }

            // 判斷有沒有status欄位，有就撈取status大於等於0的資料
            if($this->db->field_exists('status', $table_name)) {
                $where.= 'AND status >= 0';
            }

            // 取得資料
            $sql = "SELECT * FROM {$table_name} WHERE 1 {$where}";
            $res = $this->common->get_data($sql, $filter_data);

            // 整理欄位資料
            if($res['num_rows'] > 0) {
                // 根據資料筆數整理欄位資料
                if($res['num_rows'] == 1) {
                    // 紀錄資料
                    $filed_data = $res['result_data'][0];

                    // 複製資料表為產品圖片時的處理
                    if($table_name == 'product_picture') {
                        // 定義圖片來源路徑
                        $pic_soure_path = ".{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/{$filed_data['pic']}";

                        // 取得原檔案圖片的副檔名
                        $file_ext = pathinfo($pic_soure_path, PATHINFO_EXTENSION);

                        // 定義新圖片名稱
                        $new_pic_name = 'product_picture_'.date("YmdHis".rand(1,999999)).'.'.$file_ext;

                        // 定義圖片目標路徑
                        $pic_dest_path = ".{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/{$new_pic_name}";

                        // 複製圖片
                        copy($pic_soure_path, $pic_dest_path);

                        // 紀錄新圖片名稱
                        $filed_data['pic'] = $new_pic_name;
                    }

                    // 如果存在ID欄位，刪除其ID欄位
                    if(isset($filed_data['id'])) {
                        unset($filed_data['id']);
                    }
                    // 如果存在path_name欄位，自動以目前最大的product_id+1生成
                    if(isset($filed_data['path_name'])) {
                        $max_product = $this->common->get_data_f1('max(id)', 'product_list', ' `status` > -2 ');
                        $filed_data['path_name'] = $max_product+1;
                    }

                    // 如果處理的為履歷主表且存在是否公開欄位，將其改為0
                    if(isset($filed_data['status']) AND $table_name == 'product_list') {
                        $filed_data['status'] = 0;
                    }

                    // 將主表排序改為最大值
                    if (isset($filed_data['status']) and $table_name == 'product_list') {
                        // 取得最大排序，處理排序
                        $max_sort = $this->common->get_data_f1('ifnull(count(id),0) + 1', 'product_list', ' `status` > -2 ');
                        $filed_data['sort_id'] = $max_sort;
                    }
                    // 存在求職者履歷ID，就將新的求職者履歷ID帶過去
                    if(isset($filed_data['product_id'])) {
                        $filed_data['product_id'] = $new_product_id;
                    }

                    // 存在編輯者，就將現在登入帳號帶入
                    if(isset($filed_data['modifier'])) {
                        $filed_data['modifier'] = $_SESSION['admin_info']['account'];
                    }

                    // 存在建立時間，就將現在時間帶入
                    if(isset($filed_data['create_time'])) {
                        $filed_data['create_time'] = date('Y-m-d H:i:s');
                    }

                    // 存在修改時間，就將現在時間帶入
                    if(isset($filed_data['modify_time'])) {
                        $filed_data['modify_time'] = '0000-00-00 00:00:00';
                    }
                } else {
                    // 紀錄資料
                    $filed_data = $res['result_data'];

                    foreach ($filed_data as $filed_key => $filed_value) {
                        // 複製資料表為產品圖片時的處理
                        if($table_name == 'product_picture') {
                            // 定義圖片來源路徑
                            $pic_soure_path = ".{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/{$filed_value['pic']}";

                            // 取得原檔案圖片的副檔名
                            $file_ext = pathinfo($pic_soure_path, PATHINFO_EXTENSION);

                            // 定義新圖片名稱
                            $new_pic_name = 'product_picture_'.date("YmdHis".rand(1,999999)).'.'.$file_ext;

                            // 定義圖片目標路徑
                            $pic_dest_path = ".{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/{$new_pic_name}";

                            // 複製圖片
                            copy($pic_soure_path, $pic_dest_path);

                            // 紀錄新圖片名稱
                            $filed_value['pic'] = $new_pic_name;
                        }

                        // 如果存在ID欄位，刪除其ID欄位
                        if(isset($filed_value['id'])) {
                            unset($filed_value['id']);
                        }
                        // 如果存在path_name欄位，自動以目前最大的product_id+1生成
                        if(isset($filed_data['path_name'])) {
                            $max_product = $this->common->get_data_f1('max(id)', 'product_list', ' `status` > -2 ');
                            $filed_data['path_name'] = $max_product+1;
                        }
                        // 存在產品ID，就將新的產品ID帶過去
                        if(isset($filed_value['product_id'])) {
                            $filed_value['product_id'] = $new_product_id;
                        }

                        // 存在編輯者，就將現在登入帳號帶入
                        if(isset($filed_value['modifier'])) {
                            $filed_value['modifier'] = $_SESSION['admin_info']['account'];
                        }

                        // 存在建立時間，就將現在時間帶入
                        if(isset($filed_value['create_time'])) {
                            $filed_value['create_time'] = date('Y-m-d H:i:s');
                        }

                        // 存在修改時間，就將現在時間帶入
                        if(isset($filed_value['modify_time'])) {
                            $filed_value['modify_time'] = '0000-00-00 00:00:00';
                        }

                        $filed_data[$filed_key] = $filed_value;
                    }
                }

                // 整理複製資料
                $copy_data = array(
                    'filed_data' => $filed_data,
                    'cond' => array()
                );

                // 判斷陣列層次，一層直接新增，二層批次新增
                if(muki_array_depth($filed_data) == 1) {
                    $insert_res = $this->common->command('insert', $table_name, $copy_data);
                } else {
                    $insert_res = $this->common->command('insert_batch', $table_name, $copy_data);
                }

                // 如果處理的為產品資料表，紀錄新的產品ID
                if($table_name == 'product_list') {
                    $new_product_id = $insert_res['value'];
                }
            }
        }

        // 執行資料庫交易
        $this->db->trans_complete();

        if($this->db->trans_status()) {
            $_SESSION['SYSTEM_CODE'] = '1';
            $_SESSION['SYSTEM_MESSAGE'] = '資料複製成功!';
            $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));       //設定一次性SESSION

            // 寫後台logs
            muki_logs('admin_logs',$_SESSION['admin_info']['id'],"{$menu_data['short_name']}_COPY","{$menu_data['short_topic']}複製 ID: ({$product_id})");
        } else {
            $_SESSION['SYSTEM_CODE'] = '0';
            $_SESSION['SYSTEM_MESSAGE'] = '資料複製失敗!';
            $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));       //設定一次性SESSION
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    public function product_auto_quote($product_id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_product';
        $_SESSION['left_list_sub_class'] = 'product_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
        **/
        $this->data['own_pages_title'] = "編輯自動報價";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/product_auto_quote_check";

        // 根據最後一筆瀏覽紀錄，判斷上頁網址是否不同，不同才定義返回上頁網址
        $last_history_url = end($_SESSION['history_url']);
        if(!strstr($last_history_url['url'], "/{$this->data['uri_first']}/{$this->data['uri_second']}")) {
            // 定義返回上頁網址
            $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);
        }

        // 定義返回頁面
        $_SESSION['go_back_page']['url'] = "/{$this->data['uri_first']}/product_list";

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $this->data['form_list']['product_id'] = $product_id;

        $res= $this->db->select('*')->from('product_auto_quote')->where('product_id', $product_id)->get()->result_array();
        if(isset($res[0])){
            $res= $res[0];
            $content= json_decode($res['content'],TRUE);
            ksort($content);
            $res['content']= $content;
            $this->data['form_list']= $res;
        } else{
            $this->data['form_list']['product_id'] = $product_id;
            $this->data['form_list']['content'] = '';            
            $this->data['form_list']['modify_time'] = '';
            $this->data['form_list']['modifier'] = $_SESSION['admin_info']['account'];
            $this->data['form_list']['status'] = 1;            
        }

        $this->load->view('/cms/product/product_auto_quote.html',$this->data);
    }

    public function product_auto_quote_check()
    {
        $table_name='product_auto_quote';

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);        



        $res= $this->db->select('*')->from($table_name)->where('product_id', $post_data['product_id'])->where('product_id', $post_data['product_id'])->get()->result_array();

            foreach($post_data['min'] as $key => $val){
                $json_data[$val]= array(
                    'min'=> $val,
                    'max'=> $post_data['max'][$key],
                    'price'=> $post_data['price'][$key]
                );
            }
            $append_data = array(
                'content' => json_encode($json_data, JSON_UNESCAPED_UNICODE),
                'modify_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );
            $unset_data= array('min', 'max', 'price');
            $input_data = muki_data_arrange($post_data, $append_data, $unset_data);

        if(isset($res[0])){

            // 修改資料
            $data = array(
                'filed_data' => $input_data,
                'cond' => array('product_id'=>$post_data['product_id'])
            );

            $this->common->command('update', $table_name, $data, 'cms_update_after', array("{$menu_data['short_name']}_AUTO_QUOTE_SET", "{$menu_data['short_topic']}自動報價設定"));
        } else{
            // 新增資料
            $data = array(
                'filed_data' => $input_data,
                'cond' => array('product_id'=>$post_data['product_id'])
            );
            $this->common->command('insert',$table_name,$data);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

// 產品主要資訊-----------------------------------------------------------------------------------------------------------

	private function product_info($send_data)
	{

		$this->data['product_id'] = $send_data['product_id'];
		$this->data['finish_step'] = $send_data['finish_step'];
        $this->data['lang_code'] = isset($send_data['lang_code'])?$send_data['lang_code']:'';

        $language_code= array_keys($this->data['_language_all']); 
        // muki_printr($send_data);exit;

		/**
         * 定義頁面參數
         *
         * check_pages_url : 定義處理頁面連結
        **/
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/product_info_check";

        /**
         * 定義狀態參數
         *
         * temperature_level_label : 定義溫層名稱
        **/
        // $this->data['temperature_level_label'] = $this->data['_phrase']['temperature_level'];
        //定義產品檔案類型
        $product_files_type = $this->data['_phrase']['product_files_type'];
        $this->data['product_files_type'] = $product_files_type;

        $product_block_position = $this->data['_phrase']['product_block_position'];
        $this->data['product_block_position'] = $product_block_position;

        // 產品分類
        $exist_category_map= $this->cms_common->get_category_map("product_category");
        $this->data['exist_category_map'] = $exist_category_map;



        //設定JSON格式欄位decode後的數量
        $json_col=array('inner_pic','spec','digital_spec','binary_switch','youtube_url','youtube_pos','file_url');
        $col_num=array('inner_pic' =>15,
            'spec'=>10,
            'digital_spec'=>15,
            'binary_switch'=>0,
            'youtube_url'=>5,
            'youtube_pos'=>5,            
            'file_url'=>3);
        
        //已有產品資料
        if($this->data['product_id'] > 0) {
            // 取得產品資訊
            $sql = "SELECT product_list_trans.*, pl.path_name, pl.product_model, pl.stock, pl.price, pl.hot, pl.status, pl.status, pl.sort_id, pl.topic_tags FROM product_list AS pl 
                        LEFT JOIN product_list_trans ON pl.id= product_list_trans.product_id AND language_code= ? WHERE pl.id = ?  ";


            $filter_data[] = $send_data['lang_code'];
            $filter_data[] = $this->data['product_id'];

            // ,pcm.category_id AS category_id1,pcm2.category_id AS category_id2,pcm3.category_id AS category_id3,pcm4.category_id AS category_id4 
            // LEFT JOIN product_category_map AS pcm on pl.id = pcm.product_id AND pcm.level=1
            // LEFT JOIN product_category_map AS pcm2 on pl.id = pcm2.product_id AND pcm2.level=2
            // LEFT JOIN product_category_map AS pcm3 on pl.id = pcm3.product_id AND pcm3.level=3
            // LEFT JOIN product_category_map AS pcm4 on pl.id = pcm4.product_id AND pcm4.level=4            
            //AND pl.product_type = 'general' pf.files as product_file, pf.name as product_file_name
            // LEFT JOIN product_files AS pf on pl.id = pf.product_id AND pf.language_code= '{$this->data['lang_code']}'

            $result_data = $this->common->select_edit($sql,$filter_data);

            // 將JSON編碼欄位decode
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

            // 設定inner_pic預設圖片路徑
            for($i=1; $i<=$col_num['inner_pic']; $i++){
                $result_data['inner_pic'.$i.'_url']= 
                    !empty($result_data['inner_pic'.$i])? "/assets/uploads/ori/{$result_data['inner_pic'.$i]}":'';
            }            

            $this->data['form_list'] = $result_data;
            if($this->data['lang_code']!=$this->data['_default_lang']){
                $this->data['form_list']['path_name']= '';
            }
            $pn_prod = isset($result_data['path_name']) ? $result_data['path_name'] : '';
            $seo_url_prod = $this->website_common->seo_canonical_path('product/detailed', $pn_prod);
            $this->data['seo_page_hint'] = $seo_url_prod !== '' ? $seo_url_prod : '/product/detailed/{path_name}';
            $this->website_common->merge_seo_into_form_meta($this->data['form_list'], $seo_url_prod, $send_data['lang_code']);
            // 取得檔案資訊
            $res= $this->db->select('id,file_type,name,file_url')->from('product_files')
                ->where('product_id', $this->data['product_id'])
                ->where('language_code',$this->data['lang_code'])                    
                ->get()->result_array();                

            $this->data['form_list']['product_files']=[];
            foreach($res as $file_type => $value){
                $this->data['form_list']['product_files'][]= $value;
            }
            // muki_printr($this->data['form_list']['product_files']);exit;
            //編輯產品內容
            if(!isset($this->data['form_list']['product_content']) OR $this->data['form_list']['product_content']==''){
                $this->data['form_list']['product_content'] = array(
                    '0' => array(
                        'topic' => '',
                        'content' => ''
                    )
                    );
            }else{
                $this->data['form_list']['product_content'] = json_decode($this->data['form_list']['product_content'], true);
            }
            // 取得排序
            $this->data['max_sort'] = isset($result_data['sort_id'])?$result_data['sort_id']:'';




            // 產品分類
            $product_category_map= $this->cms_common->arrange_category_map("product", array('product_id'=>$this->data['product_id'])); 

            $this->data['form_list']['product_category_map'] = $product_category_map;


            $this->data['form_list']['topic_tags_array'] = json_decode($result_data['topic_tags'],TRUE);


            // $this->data['form_list']['brief_description'] = nl2br($this->data['form_list']['brief_description']);
            // $this->data['form_list']['specification_ta'] = nl2br($this->data['form_list']['specification_ta']);

            
        } else {
            // 取得最大排序
            $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1', 'product_list', ' `status` > -2 ');
            $this->data['form_list'] = array(
                'id' => 0,
                'product_name' => '',
                'path_name' => '',                 
                'product_model' => '',
                // 'category_id1' => 0,
                // 'category_id2' => 0,
                // 'category_id3' => 0,
                // 'category_id4' => 0,
                'product_category_map' =>array(
                    '0'=> array(
                        'category_id_map'=>'',
                        'category_name_map'=>''                        
                    )
                ),
                'brief_description' => '',
                'des1'=>'',
                'des2'=>'',
                'des3'=>'',
                'des4'=>'',         
                'des5'=>'',
                'des6'=>'',
                'des7'=>'',
                'des8'=>'',   
                'des9'=>'',
                'des10'=>'',                
                'stock' => '',
                'price' => '',
                'product_file' => '',
                'product_file_name' => '',
                'product_content'=>array(
                    '0'=>array(
                        'topic' => '',
                        'content' =>''
                    )
                ),
                'product_files'=>[],
                'topic_tags'=>[],
                'topic_tags_array'=>'',

                // 'temperature_level' => 1,
                'sort_id' => 0,
                'status' => 1,
                'meta_title' => '',
                'meta_description' => '',
                'meta_keyword' => '',
                'head' => '',
            );
            $this->data['seo_page_hint'] = '/product/detailed/{path_name}';

            //給予指定欄位數的欄位預設空值
            foreach($json_col as $col){
                for($num=1; $num<=$col_num[$col]; $num++){
                    $this->data['form_list'][$col.$num]='';
                }
            }
            // 設定inner_pic預設圖片路徑
            for($i=1; $i<=$col_num['inner_pic']; $i++){
                $this->data['form_list']['inner_pic'.$i.'_url']= '';
            } 

        }





        $product_data=$this->data['form_list'];

        // 取得產品主分類
        // $sql = "SELECT id, category_name
        //         FROM product_category
        //         WHERE level = 1 AND status = 1 AND id <> 1
        //         ORDER BY sort_id";
        // $res = $this->common->get_data($sql);
        // $this->data['product_category_1_num'] = $res['num_rows'];
        // $this->data['product_category_1_data'] = $res['result_data'];

        // 取得產品子分類
        // $this->data['product_category_2_data'] = array();
        // $this->data['product_category_2_num'] = 0;
        // $this->data['product_category_3_data'] = array();
        // $this->data['product_category_3_num'] = 0;
        // $this->data['product_category_4_data'] = array();
        // $this->data['product_category_4_num'] = 0;

        // if(isset($product_data['category_id1'])&&$product_data['category_id1']>0){
        //     $sql = "SELECT id, category_name
        //             FROM product_category
        //             WHERE level = 2 AND status = 1 AND parent_id={$product_data['category_id1']}
        //             ORDER BY sort_id";
        //     $res = $this->common->get_data($sql);
        //     $this->data['product_category_2_num'] = $res['num_rows'];
        //     $this->data['product_category_2_data'] = $res['result_data'];
        // }

        // if(isset($product_data['category_id2'])&&$product_data['category_id2']>0){
        //     $sql = "SELECT id, category_name
        //             FROM product_category
        //             WHERE level = 3 AND status = 1 AND parent_id={$product_data['category_id2']}
        //             ORDER BY sort_id";
        //     $res = $this->common->get_data($sql);
        //     $this->data['product_category_3_num'] = $res['num_rows'];
        //     $this->data['product_category_3_data'] = $res['result_data'];
        // }

        // if(isset($product_data['category_id3'])&&$product_data['category_id3']>0){
        //     $sql = "SELECT id, category_name
        //             FROM product_category
        //             WHERE level = 4 AND status = 1 AND parent_id={$product_data['category_id3']}
        //             ORDER BY sort_id";
        //     $res = $this->common->get_data($sql);
        //     $this->data['product_category_4_num'] = $res['num_rows'];
        //     $this->data['product_category_4_data'] = $res['result_data'];
        // }

        // muki_printr($this->data['form_list']);exit;
		$this->load->view('/cms/product/product_info.html',$this->data);
	}

	public function product_info_check()
	{    
		// 輸入資料做XSS處理        
        $not_xss_clean_data = array('brief_description','des1','des2','des3','des4','des5','des6','des7','des8','des9','des10','head');
        $ori_post= $this->input->post();

        foreach($not_xss_clean_data as $key => $col){
            if(!isset($ori_post[$col])){
                unset($not_xss_clean_data[$key]);
            }
        }            
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        $table_name = 'product_list';

        // 取既有產品路徑名稱
        $res= $this->db->select('path_name')->from($table_name)->get()->result_array();
        $path_array= array();        
        if($res!=''){
            foreach($res as $val){
                $path_array[]= $val['path_name'];
            }                
        } 

         
        //取產品檔案類型
        $product_files_type = $this->data['_phrase']['product_files_type'];
        $this->data['product_files_type'] = $product_files_type;

        $product_id = $post_data['product_id'];

        $old_path_name_product = '';
        if ($product_id > 0) {
            $old_path_name_product = $this->common->get_data_f1('path_name', 'product_list', 'id = ?', array($product_id));
        }

        //取現有多語系
        $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();         


        // 將群組欄位轉換為JSON格式
        $formatting_data = array(
            'file_url' => 3,
            'youtube_url' => 5,
            'youtube_pos' => 5,            
            'spec' => 10,
        );
        
        // 如果Youtube_url為空值,則清除對應的Youtube_pos
        for($i=1; $i<= $formatting_data['youtube_pos']; $i++){
            if(isset($post_data['youtube_url'.$i]) AND $post_data['youtube_url'.$i]==''){
                $post_data['youtube_pos'.$i]='';
            }
        }

        $post_data = $this->cms_common->JSON_column_formatting($post_data, $formatting_data);


        unset($post_data['product_content']);

        // muki_printr($post_data);exit;
       	// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_picture');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);


        // 取既有inner_pic圖片資料
        $inner_pic = $this->common->get_data_f1('inner_pic','product_list_trans',"product_id = ? AND language_code = ? ", array($product_id,$post_data['lang_code']));
        $inner_pic = json_decode($inner_pic,TRUE);

        // 處理inner_pic上傳
        for($pic_id=1; $pic_id<=15; $pic_id++)
        {

            // 設定目前的圖片
            $current_inner_pic = "inner_pic{$pic_id}";
            $inner_pic_dir[$current_inner_pic] = isset($inner_pic[$current_inner_pic]) ? "assets/uploads/ori/{$inner_pic[$current_inner_pic]}" : '';


            // 記錄上傳資料
            $files_elem_name = "inner_pic{$pic_id}";                          // 上傳元素名稱
            $files_tmp_name = isset($_FILES[$current_inner_pic]["tmp_name"])? $_FILES[$current_inner_pic]["tmp_name"]: '';      // 上傳檔案暫存檔名   

            if (!empty($files_tmp_name))
            {
                /** 定義上傳設定
                 * upload_path: 上傳路徑
                 * file_name: 定義檔案名稱
                 * allowed_types: 允許上傳檔類型
                 * max_size: 檔案大小限制
                 *
                **/
                $upload_config = array(
                    'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                    'file_name' => 'inner_pic_'.date("YmdHis".rand(1,999999)),
                    'allowed_types' => 'jpg|jpeg|png',
                    'max_size' => '102400000'
                );

                // 處理檔案上傳
                $result_data =  muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$inner_pic_dir[$current_inner_pic],'1');  

                $inner_pic[$current_inner_pic]= $result_data['file_name'];                
            }

            $remove_flag = "remove_inner_pic{$pic_id}";
            if(isset($post_data[$remove_flag]) AND $post_data[$remove_flag]==1){
                //刪除帶有刪除標記的圖片
                if($inner_pic_dir[$current_inner_pic]!=''){
                    $file_path= "./".$inner_pic_dir[$current_inner_pic];
                    unlink($file_path);                    
                }
                $inner_pic[$current_inner_pic]= "";                
            }            
        }
        // 處理inner_pic圖片位置
        $inner_pic_position = $this->common->get_data_f1('digital_spec','product_list_trans',"product_id = ?  AND language_code = ? ", array($product_id,$post_data['lang_code']));
        $inner_pic_position = json_decode($inner_pic_position,TRUE);
        $post_digital_spec=array();
        for($i=1; $i<=15; $i++){
            //判斷沒有圖片則清除圖片位置
            if(isset($inner_pic['inner_pic'.$i]) AND $inner_pic['inner_pic'.$i]!=''){
                $inner_pic_position['digital_spec'.$i] = $post_data['digital_spec'.$i];
            } else{
                $inner_pic_position['digital_spec'.$i]='';
            }
            unset($post_data['digital_spec'.$i]);
        }
        $inner_pic_position= json_encode($inner_pic_position,JSON_UNESCAPED_UNICODE);

        //將inner_pic打包成json格式
        $inner_pic= json_encode($inner_pic,JSON_UNESCAPED_UNICODE);



        // 取既有product_files資料
        $res= $this->common->get_data("SELECT * FROM product_files where product_id = ? AND language_code = ?", [$product_id,$post_data['lang_code']] );
        foreach($res['result_data'] as $val){
            // 如果提交後檔案被刪除則刪除紀錄
            $file_id = $val['id'];

            if(!in_array($file_id,$post_data['product_file_id'])){
                $data = array(
                    'filed_data' => array(),
                    'cond' => array('id' => $file_id)
                );
                $res = $this->common->command('delete', 'product_files', $data);

                // 取得該檔案使用情形, 如果還有其他紀錄有用到則保留, 否則連同檔案也做刪除
                $file_usage = $this->common->get_data_f1('count(id) + 1', 'product_files',"files = ?", $val['files']);

                if($file_usage<=0){
                    $file_path = "./{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}/{$file_name}";

                    // 確認檔案是否存在，並刪除
                    if (file_exists($file_path)) {
                        if (!unlink($file_path)) {
                            // 如果刪除失敗，記錄日誌
                            error_log("Failed to delete file: {$file_path}");
                        }
                    }

                }

            }

        }

        // 處理product_files上傳
        if (!empty($_FILES["product_file"]["tmp_name"])) {

            $has_valid_file = false;

            foreach ($_FILES["product_file"]["tmp_name"] as $tmp_name) {
                if (!empty($tmp_name)) {
                    $has_valid_file = true;
                    break; // 一旦找到有效的檔案，跳出迴圈
                }
            }

            // 如果有有效的檔案，才做後續上傳處理
            if ($has_valid_file) {
                // 記錄上傳資料
                $files_elem_name = 'product_file'; // 上傳元素名稱

                // 記錄上傳路徑
                $save_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";

                // 定義上傳設定
                $upload_config = array(
                    'upload_path' => $save_path,
                    'allowed_types' => '*',
                    'max_size' => '102400000',
                );

                // 以原始檔案名稱上傳
                $result_data =  yc_files_oriname_upload($files_elem_name,$upload_config);

                $sort_id = $this->common->get_data_f1('max(sort_id) + 1', 'product_files',"product_id = ?", $post_data['product_id']);

                foreach ($result_data as $key => $value) {
                    //如果沒有上船的就跳過
                    if (empty($value)) {
                        continue;
                    }
                    $product_files_config[$key] = array(
                        'product_id' => $post_data['product_id'],
                        'language_code' => $post_data['lang_code'],

                        'file_type' => $post_data['file_type'][$key],
                        'name' => isset($post_data['file_display_name'][$key])? $post_data['file_display_name'][$key]:'',

                        'file_url' => isset($value) ? $this->data['_upload_path'] . '/' .$this->data['_upload_dir_list']['files'] .'/'.$value['file_name']:'',
                        'files' => isset($value) ? $value['file_name'] : '',
                        
                        'files_ext' => $value['file_ext'],
                        'files_size' => !empty($value['file_size'])? $value['file_size']/1024: '',                    

                        'modifier' => $_SESSION['admin_info']['account'],
                        'modify_time' => date('Y-m-d H:i:s')
                        
                    );
                }       
            }
        }

        // for($i=0; $i<count($post_data['product_file_id']); $i++)
        // {
        //     // 設定目前的檔案
        //     $current_file = "product_file";

        //     // 記錄上傳資料
        //     $files_elem_name = "product_file";                          // 上傳元素名稱
        //     $files_tmp_name = isset($_FILES[$current_file]["tmp_name"][$i])? $_FILES[$current_file]["tmp_name"][$i]: '';      // 上傳檔案暫存檔名   

        //     if (!empty($files_tmp_name))
        //     {                
        //         // 取得檔案原始資訊
        //         $files_ori_name = isset($_FILES[$current_file]["name"][$i])? $_FILES[$current_file]["name"][$i]: '';      // 上傳檔案暫存檔名
        //         $files_ext = isset($_FILES[$current_file]["type"][$i])? $_FILES[$current_file]["type"][$i]: '';      // 上傳檔案暫存檔名
        //         $files_size = isset($_FILES[$current_file]["size"][$i])? $_FILES[$current_file]["size"][$i]: '';      // 上傳檔案暫存檔名

        //         /** 定義上傳設定
        //          * upload_path: 上傳路徑
        //          * file_name: 定義檔案名稱
        //          * allowed_types: 允許上傳檔類型
        //          * max_size: 檔案大小限制
        //          *
        //         **/                
        //         $upload_config = array(
        //             'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
        //             'file_name' => "pf_{$post_data['product_id']}_{$files_ori_name}_".date('YmdHis'.rand(1,999999)),
        //             'allowed_types' => '*',
        //             'max_size' => '102400000'
        //         );
        //         $upload_config = array(
        //             'upload_path' => $save_path,
        //             'allowed_types' => '*',
        //             'max_size' => '102400000',
        //         );

        //         // 處理檔案上傳
        //         $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);  
        //         muki_printr($result_data);

        //         // 處理存檔資訊
        //         $save_path = "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";

        //         $product_files[$i]= $result_data['file_name'];
        //         /*
        //         * files: 儲入真實檔名
        //         * name: 使用者存入的黨名
        //         * file_url: 檔案儲存路徑
        //         */                
        //         $product_files_config[$i]= array(
        //             'files' => isset($result_data) ? $result_data['file_name'] : '',
        //             'file_type' => $post_data['file_type'][$i],
        //             'language_code' => $post_data['lang_code'],
        //             'name' => isset($files_ori_name)? $files_ori_name:'',
        //             'files_ext' => $files_ext,
        //             'files_size' => !empty($files_size)? $files_size/1024: '',
        //             'file_url' => isset($result_data) ? $save_path.'/'.$result_data['file_name']:'',
        //             'modify_time' => date('Y-m-d H:i:s'),
        //             'modifier' => $_SESSION['admin_info']['account']     
        //         );
        //     }
        // }
        // muki_printr($post_data);

        // muki_printr(count($post_data['product_file_id']));



        /* 新增 */
        if($post_data['product_id'] == 0) {
            // 資料排序
            $sort_radio = $post_data['sort'];               // 排序類型
            $sort_value = $post_data['sort_value'];         // 排序值
            $sort_id = $this->sort->sort_add_command('product_list', ' `status` > -2 ', $sort_radio, $sort_value);

        	// 整理輸入資料
	        $append_data = array(
                'topic_tags' => isset($post_data['topic_tags'])? json_encode($post_data['topic_tags'],JSON_UNESCAPED_UNICODE): '',            
                'inner_pic' => $inner_pic,
                'digital_spec' => $inner_pic_position,
                'sort_id' => $sort_id,
	            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
	            'create_time' => date('Y-m-d H:i:s'),
	            'modifier' => $_SESSION['admin_info']['account']
	        );
	        $unset_data = array('product_id', 'is_forever', 'product_category_1', 'product_category_2','product_category_3','product_category_4','sort', 'sort_value','lang_code','path_edit','product_category_map');
	        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

            unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

            //更新排序
            $res= $this->cms_common->arrange_db_sort('product_list',$input_data_all['sort_id']);

            $input_data_main = $this->cms_common->unset_unused_postcolumn('product_list',$input_data_all);


	        // 新增資料
	        $data = array(
	            'filed_data' => $input_data_main,
	            'cond' => array()
	        );

	        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_INFO_ADD","新增{$menu_data['short_topic']} - {$product_step_topic}"));
        	$product_id = $res['value'];

            // 如果路徑名稱為空值則補上預設id
            if($post_data['path_name']==''){
                $data = array(
                    'filed_data' => [
                        'path_name' => $res['value']
                    ],
                    'cond' => array('id' => $res['value'])
                );
                $this->common->command('update',$table_name,$data);
            }


            $input_data_all['product_id']= $product_id;
            $input_data_trans = $this->cms_common->unset_unused_postcolumn('product_list_trans',$input_data_all);

            foreach($language_code as $code){
                $input_data_trans['language_code']= $code;

                // 新增資料
                $data = array(
                    'filed_data' => $input_data_trans,
                    'cond' => array()
                );                
                $res = $this->common->command('insert','product_list_trans',$data);

                if(isset($product_files_config)){
                    foreach($product_files_config as $file => $file_name){
    
                        $input_data_file= muki_data_arrange($product_files_config[$file],array('product_id' => $product_id));
                        $input_data_file['language_code']= $code;
                        // 新增資料
                        $file_data = array(
                            'filed_data' => $input_data_file,
                            'cond' => array()
                        );
                        $res = $this->common->command('insert','product_files',$file_data);
                    }                
                }


            }

            $path_name_prod_final = $this->common->get_data_f1('path_name', 'product_list', 'id = ?', array($product_id));
            $seo_url_new_prod = $this->website_common->seo_canonical_path('product/detailed', $path_name_prod_final);
            $seo_status_prod = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
            foreach ($language_code as $code) {
                $this->website_common->upsert_seo_page_row(
                    $seo_url_new_prod,
                    $code,
                    array(
                        'name' => isset($post_data['product_name']) ? $post_data['product_name'] : '',
                        'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                        'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                        'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                        'analysis_code' => $this->input->post('head', false) !== false ? $this->input->post('head', false) : '',
                        'status' => $seo_status_prod,
                    ),
                    $_SESSION['admin_info']['account']
                );
            }

        	$next_step_url = $this->_get_product_next_step('product_info', $product_id, 'edit', $post_data['lang_code']);

        /* 編輯 */
        } else {
            // 顯示順序處理
            if(isset($post_data['sort']) AND isset($post_data['old_sort']) AND isset($post_data['sort_value'])){
                $sort_radio = $post_data['sort'];
                $old_sort = $post_data['old_sort'];
                $new_sort = intval($post_data['sort_value']);
                $sort_id = $this->sort->sort_edit_command($table_name, ' `status` > -2 ', $sort_radio, $old_sort, $new_sort);
            }


        // ===== 檔案上傳處理 =====================================================

            // 初始化資料
            $product_file_ids = $post_data['product_file_id']; // 從 POST 接收的檔案 ID
            $file_display_names = $post_data['file_display_name']; // 檔案顯示名稱
            $file_types = $post_data['file_type']; // 檔案類型

            foreach ($product_file_ids as $key => $file_id) {


                if (isset($product_files_config[$key]) && !empty($product_files_config[$key])) {
                    // 如果有上傳檔案，且有對應的 product_file_id，執行更新
                    if (!empty($file_id)) {
                        $data = array(
                            'filed_data' => $product_files_config[$key],
                            'cond' => array('id' => $file_id)
                        );
                        $res= $this->common->command('update','product_files',$data);

                    } else {
                        // 如果沒有 product_file_id，表示是新增

                        if($post_data['lang_code']==$this->data['_default_lang']){
                            $input_data_file= $product_files_config[$key];

                            foreach($language_code as $code){
                                $input_data_file['language_code']= $code;
                                // 新增資料
                                $file_data = array(
                                    'filed_data' => $input_data_file,
                                    'cond' => array()
                                );
                                $res = $this->common->command('insert','product_files',$file_data);            
                            }
                        } else{
                            // 新增資料
                            $file_data = array(
                                'filed_data' => $input_data_file,
                                'cond' => array()
                            );
                            $res = $this->common->command('insert','product_files',$file_data);    
                        }
                        
                    }
                } else {
                    // 如果沒有上傳檔案，但有 product_file_id，僅更新非檔案的欄位
                    if (!empty($file_id)) {

                        $data = array(
                            'filed_data' => [
                                'file_type' => $file_types[$key],
                                'name' => $file_display_names[$key],
                                'modifier' => $_SESSION['admin_info']['account'],
                                'modify_time' => date('Y-m-d H:i:s')
                            ],
                            'cond' => array('id' => $file_id)
                        );
                        $res = $this->common->command('update','product_files',$data);

                    } else {
                        // 如果沒有 product_file_id 且沒有上傳檔案，跳過處理
                        continue;
                    }
                }
            }
        // ==========================================================


            $append_data = array(
                'topic_tags' => isset($post_data['topic_tags'])? json_encode($post_data['topic_tags'],JSON_UNESCAPED_UNICODE): '',            

                'inner_pic' => $inner_pic,
                'digital_spec' => $inner_pic_position,                
                'sort_id' => $sort_id,
                'status' => isset($post_data['status']) ? $post_data['status'] : 0,
                'modify_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );

	        $unset_data = array('product_id', 'is_forever', 'product_category_1', 'product_category_2', 'product_category_3', 'product_category_4','sort', 'old_sort' ,'sort_value','lang_code','path_edit','product_category_map');
            if($post_data['path_name']==''){
                array_push($unset_data,'path_name');
            }
	        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

            unset($input_data_all['meta_title'], $input_data_all['meta_description'], $input_data_all['meta_keyword'], $input_data_all['head']);

            //更新排序
            $res= $this->cms_common->arrange_db_sort('product_list',$input_data_all['sort_id']);

            $input_data_main = $this->cms_common->unset_unused_postcolumn('product_list',$input_data_all);


            if($post_data['lang_code']== $this->data['_default_lang']){
                // 修改資料
         
                $data = array(
                    'filed_data' => $input_data_main,
                    'cond' => array('id' => $post_data['product_id'])
                );

                $res = $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_INFO_EDIT","修改{$menu_data['short_topic']} - {$product_step_topic} ID: ({$post_data['product_id']})"));
            }


            $input_data_trans = $this->cms_common->unset_unused_postcolumn('product_list_trans',$input_data_all);

            // 修改資料
            $data = array(
                'filed_data' => $input_data_trans,
                'cond' => array('product_id' => $post_data['product_id'], 'language_code' => $post_data['lang_code'])
            );
            $res = $this->common->command('update','product_list_trans',$data);

            $new_path_name_product = isset($input_data_main['path_name']) ? $input_data_main['path_name'] : $old_path_name_product;
            if ($old_path_name_product !== $new_path_name_product && $old_path_name_product !== '' && $new_path_name_product !== '') {
                $this->website_common->rewrite_seo_canonical_url_changed(
                    $this->website_common->seo_canonical_path('product/detailed', $old_path_name_product),
                    $this->website_common->seo_canonical_path('product/detailed', $new_path_name_product)
                );
            }
            $seo_status_prod_edit = (isset($post_data['status']) && (int) $post_data['status'] > 0) ? 1 : 0;
            $this->website_common->upsert_seo_page_row(
                $this->website_common->seo_canonical_path('product/detailed', $new_path_name_product),
                $post_data['lang_code'],
                array(
                    'name' => isset($post_data['product_name']) ? $post_data['product_name'] : '',
                    'title' => isset($post_data['meta_title']) ? $post_data['meta_title'] : '',
                    'desc' => isset($post_data['meta_description']) ? $post_data['meta_description'] : '',
                    'keyword' => isset($post_data['meta_keyword']) ? $post_data['meta_keyword'] : '',
                    'analysis_code' => $this->input->post('head', false) !== false ? $this->input->post('head', false) : '',
                    'status' => $seo_status_prod_edit,
                ),
                $_SESSION['admin_info']['account']
            );

            // 取得產品下一步驟網址
        	$next_step_url = $this->_get_product_next_step('product_info', $product_id, 'edit', $post_data['lang_code']);

        } 

        if($post_data['lang_code']== $this->data['_default_lang'])
        {
            $data = array(
                'filed_data' => array(),
                'cond' => array('product_id'=> $product_id)
            );
            $res = $this->common->command('delete', 'product_category_map', $data);

            if(isset($post_data['product_category_map']) AND !empty($post_data['product_category_map'][0])){

                foreach($post_data['product_category_map'] as $key => $category_data)
                {
                    // 切分出各層id
                    $res = explode('||', $category_data);
                    $product_category_map=array();
                    foreach($res as $key => $val){
                        $product_category_map[$key+1] = $val;
                    }
                    for($level=1; $level<=count($product_category_map); $level++){

                        // 第N層分類
                        $data = array(
                            'filed_data' => array(
                                'product_id'=> $product_id,
                                'node_type' => $level<count($product_category_map)? 'folder': 'node',
                                'parent_id' => $level==1? 0: $product_category_map[$level-1],
                                'category_id' => $product_category_map[$level], //$post_data['product_category_1']
                                'level' => $level,
                                'sort_id' => 1
                            ),
                            'cond' => array()
                        );
                        $res = $this->common->command('insert', 'product_category_map', $data);

                    }

                }

            } 
        }

        redirect($next_step_url);
	}

// 產品圖片-----------------------------------------------------------------------------------------------------------

	public function product_picture($send_data)
	{
		$this->data['product_id'] = $send_data['product_id'];
        $this->data['lang_code'] = $send_data['lang_code'];
		$this->data['finish_step'] = $send_data['finish_step'];
		$this->data['is_finish'] = $send_data['is_finish'];

		/**
		 * 定義頁面參數
		 *
		 * upload_check_pages_url : 定義上傳處理頁面連結
		 * picture_check_pages_url : 定義處理頁面連結
		 * ajax_table_name : 定義ajax要處理的資料表名稱
         * ajax_table_name : 定義ajax要處理的資料表名稱
		**/
		$this->data['upload_check_pages_url'] = "/{$this->data['uri_first']}/product_picture_upload";
		$this->data['picture_check_pages_url'] = "/{$this->data['uri_first']}/product_picture_check";
		$this->data['ajax_table_name'] = "product_picture";
        $this->data['ajax_sort_cond'] = "product_id = {$this->data['product_id']} ";

		/**
         * 定義狀態參數
         *
         * pic_size : 圖片尺寸
        **/
        $this->data['pic_size'] = $this->data['_pic_size_list']['product_picture_pic'];

        // 取得產品圖片
        $sql = "SELECT product_picture.id, product_picture.product_id, product_picture.pic, product_picture.list_show,
        			   product_picture.sort_id, product_picture.status
        		FROM product_list AS product_list
        			INNER JOIN product_picture AS product_picture ON product_list.id = product_picture.product_id
        		WHERE product_list.id = ? AND product_picture.language_code = ?
        		ORDER BY product_picture.sort_id ";
        $filter_data = array($this->data['product_id'], $this->data['lang_code']);
        $res = $this->common->get_data($sql, $filter_data);
        $this->data['picture_num'] = $res['num_rows'];
        $this->data['picture_data'] = $res['result_data'];

        // 整理資料
        foreach ($this->data['picture_data'] as $key => $value) {
        	// 定義圖片路徑
        	$value['pic_src'] = "{$this->data['_upload_path']}/{$this->data['_phrase']['pic_size_list']['product_picture_pic']}/{$value['pic']}";

        	// 定義每筆資料的操作連結
        	$value['set_list_show_url'] = "/{$this->data['uri_first']}/product_picture_set_list_show/{$value['product_id']}/{$value['id']}/{$this->data['lang_code']}";
        	$value['del_url'] = "/{$this->data['uri_first']}/product_picture_del/{$value['id']}";

        	$this->data['picture_data'][$key] = $value;
        }

		$this->load->view('/cms/product/product_picture.html',$this->data);
	}

	// 產品圖片上傳
	public function product_picture_upload()
	{
		$table_name = 'product_picture';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

       	// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_picture');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

        // 取得產品圖片數量
        $filter_data = array($post_data['product_id']);
        $picture_num = $this->common->get_data_f1('COUNT(id)', $table_name, 'product_id = ?', $filter_data);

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
			'file_name' => 'product_picture_'.date("YmdHis".rand(1,999999)),
			'allowed_types' => '*',
			'max_size' => '102400000',
			'multi' => 'all'
		);

        $result_data =  muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

        // 資料排序，放最後一筆
	    $sort_id = $this->sort->sort_add_cond($table_name,'product_id',$post_data['product_id'], 2, 1);

        foreach ($result_data as $key => $value) {
        	// 取得圖片寬高設定
        	$size_name = $this->data['_phrase']['pic_size_list']['product_picture_pic'];
        	$pic_data = muki_getPicSize($size_name);

        	// 定議原檔路徑
        	$ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";

        	// 定義存檔路徑
        	$save_path = ".{$this->data['_upload_path']}/{$size_name}";

        	// 判斷資料夾是否存在，不存在就建立
        	$this->load->helper('file');
        	muki_produced_dir($save_path);

	        // 做縮圖
	        muki_ImageResize("{$ori_path}/{$value['file_name']}", "{$save_path}/{$value['file_name']}", $pic_data['width'], $pic_data['height'], 80);


            // 排除不能壓縮的圖檔類型
            $parts = explode('.', $value['file_name']);
            $file_type = end($parts);

            // 由於GIF縮圖會有問題, 直接轉存原檔
            if($file_type=='gif' || $file_type=='webp'){
                copy("{$ori_path}/{$value['file_name']}", "{$save_path}/{$value['file_name']}");
            } else {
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
        $this->common->command('insert_batch',$table_name,$data,'cms_insert_batch_after',
            array("{$menu_data['short_name']}_PICTURE_ADD","新增{$menu_data['short_topic']}{$product_step_topic} ID: ({$post_data['product_id']})"));
        


	}

	// 設定圖片顯示於列表
	// 設定圖片顯示於列表
	public function product_picture_set_list_show($product_id, $id, $lang_code)
	{
		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_picture');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

		// 定義資料表名稱
		$table_name = 'product_picture';

		if($product_id == '' OR $id == ''){
			redirect("/{$this->data['uri_first']}/product_list");
		}

		$data = array(
			'filed_data' => array(
				'list_show' => 0
			),
			'cond' => array('product_id' => $product_id, 'language_code' => $lang_code)
		);

		$this->db->trans_start();

		$this->common->command('update', $table_name, $data);

		$data = array(
			'filed_data' => array(
				'list_show' => 1
			),
			'cond' => array('id' => $id)
		);

		$this->common->command('update', $table_name, $data,'cms_update_after',array("{$menu_data['short_name']}_PICTURE_BY_LIST_SHOW_EDIT","修改{$menu_data['short_topic']}{$product_step_topic}列表顯示狀態 產品ID: ({$product_id}) 圖片ID: {$id}"));

		$this->db->trans_complete();

		redirect("/{$this->data['uri_first']}/product_edit/product_picture/{$product_id}/{$lang_code}");
	}

	// 產品圖片刪除
	public function product_picture_del($id)
	{
		// 定義資料表名稱
		$table_name = 'product_picture';

		if($id == ''){
			redirect("/{$this->data['uri_first']}/product_list");
		}

		// 不是陣列就轉為陣列
        if(!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_picture');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

        // 取得要刪除的檔案（含 language_code 供導向用）
		$sql = "SELECT id, product_id, language_code, pic FROM {$table_name} WHERE id IN ? ";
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
        		".{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/{$value['pic']}"
        	);

            // 資料刪除
            $send_value = array("{$menu_data['short_name']}_PICTURE_DEL","刪除{$menu_data['short_topic']}{$product_step_topic} 產品ID: ({$value['product_id']}) 圖片ID: ({$value['id']})",'resort_cond',array($table_name,'product_id',$value['product_id']),$del_file_path);
            $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
        }

		$first = isset($res['result_data'][0]) ? $res['result_data'][0] : null;
		$redirect_path = $first ? "/{$this->data['uri_first']}/product_edit/product_picture/{$first['product_id']}/{$first['language_code']}" : "/{$this->data['uri_first']}/product_list";
		redirect($redirect_path);
	}

	public function product_picture_check()
	{
		$table_name = 'product_list';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

       	// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_picture');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

        // 紀錄產品ID
        $product_id = $post_data['product_id'];

        // 將預設語系的圖同步到其他語系
        if(isset($post_data['sync_pic'])){

            //取現有多語系
            $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();   
            $res= $this->db->select('*')->from('product_picture')->where('product_id',$post_data['product_id'])->where('language_code', $this->data['_default_lang'])->get()->result_array();

            if(isset($res[0])){
                foreach($language_code as $code){
                    if($code!= $this->data['_default_lang']){

                        //取該語系的圖片
                        $exist= $this->db->select('pic')->from('product_picture')->where('product_id',$post_data['product_id'])->where('language_code',$code)->get()->result_array();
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
                                    $this->common->command('insert','product_picture',$data);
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

                                $this->common->command('insert','product_picture',$data);
                            }
                        }
                    }
                }                
            }
        }



        // 產品儲存步驟
        $save_step_data = array(
            'product_id' => $product_id,
            'finish_step' => $post_data['finish_step'],
            'lang_code' => $post_data['lang_code'],
            'is_finish' => $post_data['is_finish'],
            'admin_logs_data' => array("{$menu_data['short_name']}_PICTURE_EDIT","修改{$menu_data['short_topic']}{$product_step_topic} ID: ({$product_id})")
        );
        $this->_product_save_step($save_step_data);

        // 取得產品下一步驟網址
        $next_step_url = $this->_get_product_next_step('product_picture', $product_id, 'edit', $post_data['lang_code']);

        redirect($next_step_url);
	}


//分類標籤-----------------------------------------------------------------------------------------------------------
    public function product_tag($page=1, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_product';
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
        $this->data['product_tag_type_label'] = $this->data['_phrase']['product_tag_type'];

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

            $value['product_tag_type_label'] = isset($this->data['_phrase']['product_tag_type'][$value['type']])? $this->data['_phrase']['product_tag_type'][$value['type']]: '';

            $this->data['table_list'][$key] = $value;
            $list[$value['id']] = $value;

        }

        $this->data['table_list'] = $list;
        $this->data['language_code'] = $lang_code;

        $this->load->view("/cms/{$this->function_folder}/{$this->tag_table}.html",$this->data);
    }

    public function product_tag_add()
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
        $input_data_main= $this->cms_common->unset_unused_postcolumn($table_name, $input_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data_main,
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
            $input_data_trans= $this->cms_common->unset_unused_postcolumn($trans_table_name, $input_data);

            $data = array(
                'filed_data' => $input_data_trans,
                'cond' => array()
            );
            $this->common->command('insert', $trans_table_name,$data);                
        }
        redirect("/cms_{$this->function_folder}/{$this->tag_table}");        
    }


    public function product_tag_edit($id, $lang_code='')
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

        $this->data['product_tag_type_label'] = $this->data['_phrase']['product_tag_type'];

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

    public function product_tag_edit_check()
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

    public function product_tag_del($id)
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
    public function product_tag_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->product_tag_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

//產品全域配置資料-----------------------------------------------------------------------------------------------------------
    public function product_config($page=1, $lang_code=''){

        $lang_code = $lang_code!=''? $lang_code: $this->data['_default_lang'];

		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_product';
		$_SESSION['left_list_sub_class'] = 'product_config';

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
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/";
		$this->data['ajax_table_name'] = "product_config";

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

		// 定義資料庫搜尋
		$sql = "SELECT p_config.code, p_config.topic, p_config.type, p_config.group_code, p_config.status, p_config_t.*
                FROM product_config as p_config
                LEFT JOIN product_config_trans p_config_t ON p_config.id = p_config_t.foreign_id AND p_config_t.language_code = ? ";
		$filter_data = array($lang_code);

		$sql.= " ORDER BY p_config.sort_id ";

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

			// 定義每筆資料的操作連結

            $value['edit_url'] = "/{$this->data['uri_first']}/product_config_edit/{$value['id']}";
            $value['product_config_type_label'] = isset($this->data['_phrase']['product_config_type'][$value['type']])? $this->data['_phrase']['product_config_type'][$value['type']]: '預設';

			$this->data['table_list'][$key] = $value;
		}
        // muki_printr($this->data['table_list']);exit;
		$this->load->view('/cms/product/product_config.html',$this->data);
    }

	public function product_config_edit($id, $lang_code='')
	{
        $lang_code = $lang_code!=''? $lang_code: $this->data['_default_lang'];

        // 定義選單
		$_SESSION['left_list_main_class'] = 'cms_product';
		$_SESSION['left_list_sub_class'] = 'product_config';

		//權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

		// 定義頁面參數
		$this->data['own_pages_title'] = "修改{$menu_topic}";
		$this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/product_config_edit_check';

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
        
        $this->data['lang_root_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$id}";

        // 圖片尺寸
        $this->data['pic_size'] = $this->data['_pic_size_list']['default_fhd_pic'];

		// 顯示資料
        $sql = "SELECT p_config.code, p_config.topic, p_config.type, p_config.group_code, p_config.status, p_config_t.*
                FROM product_config as p_config
                LEFT JOIN product_config_trans p_config_t ON p_config.id = p_config_t.foreign_id AND p_config_t.language_code= ? 
                where p_config.id = ? ";

        $filter_data[] = $lang_code;                    
		$filter_data[] = $id;

        $result_data = $this->common->select_edit($sql,$filter_data);

        // 假設 $result_data['type'] 是資料類型
        $type = $result_data['type'];
        $result_data['product_config_type_label'] = isset($this->data['_phrase']['product_config_type'][$type])? $this->data['_phrase']['product_config_type'][$type]: '預設';

        // 根據不同類型，設定要顯示的欄位
        switch ($type) {
            case 'field':
                $result_data['hidden_field'] = ['sub_title','content','pic','pic2','url_link'];
                break;
            case 'block':
                $result_data['hidden_field'] = ['pic','pic2','url_link'];
                break;                   
            case 'pic':
                $result_data['hidden_field'] = ['content'];
                break;
            case 'textarea':
                $result_data['hidden_field'] = ['title','sub_title','pic','pic2','url_link'];
                break;             
            default:
                $result_data['hidden_field'] = []; // 預設顯示任何欄位
                break;
        }
        
        $this->data['form_list'] = $result_data;
        $this->data['form_list']['lang_code'] = $lang_code;

		$this->load->view('/cms/product/product_config_edit.html',$this->data);
	}

	public function product_config_edit_check()
	{
		$table_name = 'product_config';
        $trans_table = 'product_config_trans';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(),$not_xss_clean_data);

        // 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

		// 整理輸入資料
		$id = $post_data['id'];
		$append_data = array(
			'status' => isset($post_data['status']) ? $post_data['status'] : 0,
			'modify_time' => date('Y-m-d H:i:s'),
			'modifier' => $_SESSION['admin_info']['account']
		);

        $input_data_all = muki_data_arrange($post_data,$append_data);
        $input_data_main= $this->cms_common->unset_unused_postcolumn($table_name, $input_data_all);

		// 修改資料
		$data = array(
			'filed_data' => $input_data_main,
			'cond' => array('id' => $id)
		);

		$this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_CATEGORY_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        $input_data_trans= $this->cms_common->unset_unused_postcolumn($trans_table, $input_data_all);

        // 修改資料
        $data = array(
            'filed_data' => $input_data_trans,
            'cond' => array('id' => $id, 'language_code' => $post_data['lang_code'])
        );

        $this->common->command('update',$trans_table,$data);

		redirect($_SESSION['go_back_page']['url']);
	}


// 產品檔案-----------------------------------------------------------------------------------------------------------

    private function product_file($send_data)
    {
        $this->data['product_id'] = $send_data['product_id'];
        $this->data['lang_code'] = $send_data['lang_code'];        
        $this->data['finish_step'] = $send_data['finish_step'];
        $this->data['is_finish'] = $send_data['is_finish'];

        /**
         * 定義頁面參數
         *
         * add_pages_url : 定義新增連結
         * check_pages_url : 定義處理頁面連結
         * ajax_table_name : 定義ajax要處理的資料表名稱
        **/
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/product_file_add/{$this->data['product_id']}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/product_file_check";
        $this->data['ajax_table_name'] = "product_files";
        $this->data['ajax_sort_cond'] = "product_id = {$this->data['product_id']} ";

        // 取得產品檔案
        $sql = "SELECT *
                FROM product_files
                WHERE product_id = ? 
                ORDER BY sort_id ";
        $filter_data = array($this->data['product_id']);
        $res = $this->common->get_data($sql, $filter_data);
        $this->data['files_num'] = $res['num_rows'];
        $this->data['files_data'] = $res['result_data'];

        $this->load->helper('file');

        // 整理資料
        foreach ($this->data['files_data'] as $key => $value) {
            //將檔案大小以實際大小顯示
            $value['files_size'] = muki_get_filesize($value['files_size']);

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/product_file_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/product_file_del/{$value['id']}";
            $value['down_url'] = "/{$this->data['uri_first']}/product_file_download/{$value['id']}";

            $this->data['files_data'][$key] = $value;
        }

        $this->load->view('/cms/product/product_file.html',$this->data);
    }

    // 新增產品檔案
    public function product_file_add($product_id)
    {
        $table_name = 'product_files';

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = "新增產品檔案";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/product_file_add_check";

        // 紀錄產品ID
        $this->data['product_id'] = $product_id;

        // 取得最大排序
        $filter_data = array($product_id);
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1', $table_name, 'product_id = ?', $filter_data);

        $this->load->view('/cms/product/product_file_add.html',$this->data);
    }

    public function product_file_add_check()
    {
        $table_name = 'product_files';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // muki_printr($post_data);exit;

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_file');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

        // 紀錄產品ID
        $product_id = $post_data['product_id'];

        // 資料排序
        $sort_radio = $post_data['sort'];               //排序類型
        $sort_value = $post_data['sort_value'];         //排序值
        $sort_id = $this->sort->sort_add_cond($table_name, 'product_id', $post_data['product_id'], $sort_radio, $sort_value);

        // 記錄上傳資料
        // $files_elem_name = 'files';                                     //上傳元素名稱
        // $files_tmp_name = $_FILES["files"]["tmp_name"];                 //上傳檔案暫存檔名

        /** 定義上傳設定
         * upload_path: 上傳路徑
         * file_name: 定義檔案名稱
         * allowed_types: 允許上傳檔類型
         * max_size: 檔案大小限制
         * multi: 多檔上傳設定
         *      => all : 僅在上傳所有文件時才上傳
         *      => halt : 第一次遇到錯誤後暫停上傳
         *      => ignore : 忽略錯誤並繼續上傳剩餘的文件
         *
        **/
        // $upload_config = array(
        //     'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
        //     'file_name' => date("YmdHis".rand(1,999999)),
        //     'allowed_types' => '*',
        //     'max_size' => '102400000',
        //     'multi' => 'all'
        // );

        // $result_data =  muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

        // 整理輸入資料
        $append_data = array(
            'product_id' => $product_id,
            // 'name' => ($post_data['name'] != '') ? $post_data['name'] : str_replace($result_data["file_ext"], '', $result_data['client_name']),
            // 'files' => $result_data['file_name'],
            // 'files_ext' => substr($result_data["file_ext"],1),
            // 'files_size' => $_FILES["files"]["size"],
            'language_code' => isset($post_data['lang_code']) ? $post_data['lang_code'] : '',
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_FILE_ADD","新增{$product_step_topic} 產品ID: ({$product_id}) {$product_step_topic}"));


        echo '<script>parent.$.fancybox.close(); parent.location.reload();</script>';
    }

    // 修改產品檔案
    public function product_file_edit($id)
    {
        $table_name = 'product_files';

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = "修改產品檔案";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/product_file_edit_check";

        // 顯示資料
        $sql = "SELECT * FROM {$table_name} WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        // 整理資料
        $this->data['form_list']['files'] = "/{$this->data['uri_first']}/product_file_download/{$id}";

        $this->load->view('/cms/product/product_file_edit.html',$this->data);
    }

    public function product_file_edit_check()
    {
        $table_name = 'product_files';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_file');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

        // 紀錄產品ID
        $product_id = $post_data['product_id'];
        $id = $post_data['id'];

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit_cond($table_name, 'product_id', $product_id, $sort_radio, $old_sort, $new_sort);

        // 定義舊上傳資料
        $filter_data = array($id);
        $old_file = $this->common->get_data_f1('files',$table_name,'id = ? ',$filter_data);
        $ori_file_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}/{$old_file}";

        // 記錄上傳資料
        $files_elem_name = 'files';                         //上傳元素名稱
        $files_tmp_name = $_FILES['files']['tmp_name'];     //上傳檔案暫存檔名

        /** 定義上傳設定
         * upload_path: 上傳路徑
         * file_name: 定義檔案名稱
         * allowed_types: 允許上傳檔類型
         * max_size: 檔案大小限制
         * multi: 多檔上傳設定
         *      => all : 僅在上傳所有文件時才上傳
         *      => halt : 第一次遇到錯誤後暫停上傳
         *      => ignore : 忽略錯誤並繼續上傳剩餘的文件
         *
        **/
        $upload_config = array(
            'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
            'file_name' => date("YmdHis".rand(1,999999)),
            'allowed_types' => '*',
            'max_size' => '102400000',
            'multi' => 'all'
        );

        $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$ori_file_path,'1');

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );

        // 有上傳檔案就將上傳資訊合併
        if($result_data != '') {
            $files_data = array(
                'name' => ($post_data['name'] != '') ? $post_data['name'] : str_replace($result_data["file_ext"], '', $result_data['client_name']),
                'files' => $result_data['file_name'],
                'files_ext' => substr($result_data["file_ext"],1),
                'files_size' => $_FILES["files"]["size"]
            );
            $append_data = array_merge($append_data,$files_data);
        }

        $unset_data = array('id','product_id','sort','old_sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $res = $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_FILE_EDIT","修改{$product_step_topic} 產品ID: ({$product_id}) {$product_step_topic} ID: ({$post_data['id']})"));

        echo '<script>parent.$.fancybox.close(); parent.location.reload();</script>';
    }

    // 刪除產品檔案
    public function product_file_del($id)
    {
        // 定義資料表名稱
        $table_name = 'product_files';

        if($id == ''){
            redirect("/{$this->data['uri_first']}/product_list");
        }

        // 不是陣列就轉為陣列
        if(!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_file');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

        // 取得要刪除的檔案
        $sql = "SELECT id, product_id, files FROM {$table_name} WHERE id IN ? ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql,$filter_data);

        foreach ($res['result_data'] as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value['id'])
            );

            $del_file_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}/{$value['files']}";

            // 資料刪除
            $send_value = array("{$menu_data['short_name']}_FILE_DEL","刪除{$product_step_topic} 產品ID: ({$value['product_id']}) {$product_step_topic}ID: ({$value['id']})",'resort_cond',array($table_name,'product_id',$value['product_id']),$del_file_path);
            $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
        }

        $first = isset($res['result_data'][0]) ? $res['result_data'][0] : null;
        $redirect_path = $first ? "/{$this->data['uri_first']}/product_edit/product_file/{$first['product_id']}" : "/{$this->data['uri_first']}/product_list";
        redirect($redirect_path);
    }

    // 下載產品檔案
    public function product_file_download($id)
    {
        // 定義資料表名稱
        $table_name = 'product_files';

        // 取得檔案
        $sql = "SELECT name, files, files_ext FROM {$table_name} WHERE id = ? ";
        $filter_data = array($id);
        $data = $this->common->get_data($sql,$filter_data,'SINGLE');

        /** 定義檔案資訊
         *
         * files_path : 檔案路徑
         * files_name : 檔案名稱
         * files_ext : 檔案副檔名
         *
        **/
        $files_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}/{$data['result_data']['files']}";
        $files_name = $data['result_data']['name'];
        $files_ext = $data['result_data']['files_ext'];

        muki_files_download($files_path,$files_name,$files_ext);
    }

    // 產品檔案送出處理
    public function product_file_check()
    {
        $table_name = 'product_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_file');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

        // 紀錄產品ID
        $product_id = $post_data['product_id'];

        // 產品儲存步驟
        $save_step_data = array(
            'product_id' => $product_id,
            'lang_code' => $post_data['lang_code'],            
            'finish_step' => $post_data['finish_step'],
            'is_finish' => $post_data['is_finish'],
            'admin_logs_data' => array("{$menu_data['short_name']}_FILE_EDIT","修改{$product_step_topic} ID: ({$product_id})")
        );
        $this->_product_save_step($save_step_data);

        // 取得產品下一步驟網址
        $next_step_url = $this->_get_product_next_step('product_file', $product_id, 'edit', $post_data['lang_code']);

        redirect($next_step_url);
    }

// 產品描述-----------------------------------------------------------------------------------------------------------

	private function product_description($send_data)
	{
        
		$this->data['product_id'] = $send_data['product_id'];
		$this->data['finish_step'] = $send_data['finish_step'];
		$this->data['is_finish'] = $send_data['is_finish'];
        $this->data['lang_code'] = $send_data['lang_code'];

        // //沒有就用預設語系
        // $lang_code = $lang_code!=''? $lang_code: $this->data['_default_lang'];

        /**
		 * 定義頁面參數
		 *
		 * add_pages_url : 定義新增連結
		 * check_pages_url : 定義處理頁面連結
		 * ajax_table_name : 定義ajax要處理的資料表名稱
         * ajax_sort_cond : 定義ajax排序條件
		**/
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/product_description_add/{$this->data['product_id']}/{$this->data['lang_code']}";
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/product_description_check";
		$this->data['ajax_table_name'] = "product_description";
        $this->data['ajax_sort_cond'] = "product_id = {$this->data['product_id']} ";

		// 取得產品描述
        $sql = "SELECT product_description.id, product_description.product_id, product_description.topic,
                       product_description.pic, product_description.pic_icon,
        			   product_description.content, product_description.sort_id, product_description.status,
        			   IF(product_description.modify_time != '0000-00-00 00:00:00', product_description.create_time, product_description.modify_time) AS modify_time
        		FROM product_list AS product_list
        			INNER JOIN product_description AS product_description ON product_list.id = product_description.product_id
        		WHERE product_list.id = ? AND product_description.language_code = ? 
        		ORDER BY product_description.sort_id ";
        $filter_data = array($this->data['product_id'],$this->data['lang_code']);
        $res = $this->common->get_data($sql, $filter_data);
        $this->data['description_num'] = $res['num_rows'];
        $this->data['description_data'] = $res['result_data'];

        // 整理資料
        foreach ($this->data['description_data'] as $key => $value) {
        	// 定義每筆資料的操作連結
        	$value['edit_url'] = "/{$this->data['uri_first']}/product_description_edit/{$value['id']}/{$this->data['lang_code']}";
        	$value['del_url'] = "/{$this->data['uri_first']}/product_description_del/{$value['id']}";

        	$this->data['description_data'][$key] = $value;
        }

        // 紀錄產品描述最大數量
		$this->description_max_num = $this->product_info['description_max_num'];

		// 判斷已達產品描述最大數量，不顯示新增連結
        if($this->data['description_num'] == $this->description_max_num) {
        	$this->data['add_pages_url'] = '';
        }

		$this->load->view('/cms/product/product_description.html',$this->data);
	}

	// 新增產品描述
	public function product_description_add($product_id,$lang_code='')
	{
        //沒有就用預設語系
        $lang_code = $lang_code!=''? $lang_code: $this->data['_default_lang'];
		$table_name = 'product_description';

		/**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
		 * check_pages_url : 定義處理頁面連結
        **/
		$this->data['own_pages_title'] = "新增產品描述";																//定義自身頁面標題
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/product_description_add_check";

		// 紀錄產品ID
		$this->data['product_id'] = $product_id;
        // 將語言代碼傳遞到頁面
        $this->data['language_code'] = $lang_code; // 語言代碼

		// 取得最大排序
		$filter_data = array($product_id);
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1', $table_name, 'product_id = ?', $filter_data);

		$this->load->view('/cms/product/product_description_add.html',$this->data);
	}

	public function product_description_add_check()
	{
		$table_name = 'product_description';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

       	// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_description');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

        // 紀錄產品ID
        $product_id = $post_data['product_id'];
        
        // 資料排序
        $sort_radio = $post_data['sort'];               //排序類型
        $sort_value = $post_data['sort_value'];         //排序值
        $sort_id = $this->sort->sort_add_cond($table_name, 'product_id', $post_data['product_id'], $sort_radio, $sort_value);

        // 是在主語系新增則同時幫其他語系建立對應預設資料
        if($post_data['language_code']==$this->data['_default_lang']){

            //取現有多語系
            $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();         

            foreach($language_code as $lang){
                // 整理輸入資料
                $append_data = array(
                    'language_code' => $lang,
                    'sort_id' => $sort_id,
                    'status' => isset($post_data['status']) ? $post_data['status'] : 0,
                    'create_time' => date('Y-m-d H:i:s'),
                    'modifier' => $_SESSION['admin_info']['account']
                );
                $unset_data = array('sort', 'sort_value');
                $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

                // 新增資料
                $data = array(
                    'filed_data' => $input_data,
                    'cond' => array()
                );

                $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_DESCRIPTION_ADD","新增{$product_step_topic}_{$lang} 產品ID: ({$product_id})"));

            }
        } else{
            // 整理輸入資料
            $append_data = array(
                'sort_id' => $sort_id,
                'status' => isset($post_data['status']) ? $post_data['status'] : 0,
                'create_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );
            $unset_data = array('sort', 'sort_value');
            $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

            // 新增資料
            $data = array(
                'filed_data' => $input_data,
                'cond' => array()
            );

            $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_DESCRIPTION_ADD","新增{$product_step_topic} 產品ID: ({$product_id})"));
        }

        echo '<script>parent.$.fancybox.close(); parent.location.reload();</script>';
	}

	// 修改產品描述
	public function product_description_edit($id,$lang_code='')
	{

        $lang_code = $lang_code!=''? $lang_code: $this->data['_default_lang'];

		$table_name = 'product_description';

        // 確認是否有對應資料, 沒有則對應新增
        // $query = $this->db->get_where($table_name, ['id' => $id, 'language_code' => $lang_code]);

        // if ($query->num_rows() == 0) {
        //     // 如果資料不存在，使用 GET 方法帶參數跳轉到新增頁面
        //     $add_url = "/{$this->data['uri_first']}/product_description_add/{$id}/{$lang_code}";
        //     // muki_printr($add_url);exit;
        //     redirect($add_url); 
        // }

		/**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
		 * check_pages_url : 定義處理頁面連結
        **/
		$this->data['own_pages_title'] = "修改產品描述";																//定義自身頁面標題
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/product_description_edit_check";

		// 顯示資料
		$sql = "SELECT * FROM {$table_name} WHERE id = ? AND language_code = ?";
		$filter_data = array($id,$lang_code);
		$result_data = $this->common->select_edit($sql,$filter_data);
		$this->data['form_list'] = $result_data;

		$this->load->view('/cms/product/product_description_edit.html',$this->data);
	}

	public function product_description_edit_check()
	{
		$table_name = 'product_description';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

       	// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_description');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

        // 紀錄產品ID
        $product_id = $post_data['product_id'];

        // 顯示順序處理
		$sort_radio = $post_data['sort'];
		$old_sort = $post_data['old_sort'];
		$new_sort = intval($post_data['sort_value']);
		$sort_id = $this->sort->sort_edit_cond($table_name, 'product_id', $product_id, $sort_radio, $old_sort, $new_sort);

    	// 整理輸入資料
        $append_data = array(
        	'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id', 'old_sort', 'sort', 'sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $post_data['id'])
        );

        $res = $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_DESCRIPTION_EDIT","修改{$product_step_topic} 產品ID: ({$product_id}) {$product_step_topic} ID: ({$post_data['id']})"));

        echo '<script>parent.$.fancybox.close(); parent.location.reload();</script>';
	}

	// 刪除產品描述
	public function product_description_del($id)
	{
		// 定義資料表名稱
		$table_name = 'product_description';

		if($id == ''){
			redirect("/{$this->data['uri_first']}/product_list");
		}

		// 不是陣列就轉為陣列
        if(!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_description');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

        // 取得要刪除的資料
		$sql = "SELECT id, product_id FROM {$table_name} WHERE id IN ? ";
		$filter_data = array($id);
		$res = $this->common->get_data($sql,$filter_data);

		foreach ($res['result_data'] as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value['id'])
            );

            // 資料刪除
            $send_value = array("{$menu_data['short_name']}_DESCRIPTION_DEL","刪除{$product_step_topic} 產品ID: ({$value['product_id']}) {$product_step_topic}ID: ({$value['id']})",'resort_cond',array($table_name,'product_id',$value['product_id']));
            $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
        }

		$first = isset($res['result_data'][0]) ? $res['result_data'][0] : null;
		$redirect_path = $first ? "/{$this->data['uri_first']}/product_edit/product_description/{$first['product_id']}" : "/{$this->data['uri_first']}/product_list";
		redirect($redirect_path);
	}

	// 產品描述送出處理
	public function product_description_check()
	{
		$table_name = 'product_list_trans';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

       	// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_description');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

        // 紀錄產品ID
        $product_id = $post_data['product_id'];

        // 產品儲存步驟
        $save_step_data = array(
            'product_id' => $product_id,
            'lang_code' => $post_data['lang_code'],            
            'finish_step' => $post_data['finish_step'],
            'is_finish' => $post_data['is_finish'],
            'admin_logs_data' => array("{$menu_data['short_name']}_DESCRIPTION_EDIT","修改{$product_step_topic} ID: ({$product_id})")
        );
        $this->_product_save_step($save_step_data);

        // 取得產品下一步驟網址
        $next_step_url = $this->_get_product_next_step('product_description', $product_id, 'edit', $post_data['lang_code']);

        redirect($next_step_url);
	}

// 產品規格-----------------------------------------------------------------------------------------------------------

	private function product_spec($send_data)
	{
		$this->data['product_id'] = $send_data['product_id'];
		$this->data['finish_step'] = $send_data['finish_step'];
		$this->data['is_finish'] = $send_data['is_finish'];

		/**
		 * 定義預設參數
		 *
		 * spec_level : 定義當前規格層級
		 * spec_allow_data : 取得產品資訊 - 允許規格層級
		 * spec_title_data : 產品規格標題資料
		 * spec_level_data : 產品規格層級資料
		**/
		$this->data['spec_level'] = 0;
		$this->data['spec_allow_data'] = $this->product_info['spec_allow_data'];
		$spec_title_data = array();
		$spec_level_data = array();

		/**
		 * 定義頁面參數
		 *
		 * create_spec_pages_url : 定義建立產品規格處理頁面連結
		 * modify_spec_pages_url : 定義編輯產品規格處理頁面連結
		 * ajax_table_name : 定義ajax要處理的資料表名稱
		**/
		$this->data['create_spec_pages_url'] = "/{$this->data['uri_first']}/product_spec_create_check";
		$this->data['modify_spec_pages_url'] = "/{$this->data['uri_first']}/product_spec_modify_check";
		$this->data['ajax_table_name'] = "product_spec";

		// 取得規格資料
		$sql = "SELECT id, spec_code, spec_main_id_1, spec_main_id_2, spec_detail_id_1, spec_detail_id_2,
					   spec_detail_name_1, spec_detail_name_2,
					   ROUND(ori_price, 0) AS ori_price, ROUND(sales_price, 0) AS sales_price, stock,
					   sort_id, status
				FROM product_spec
				WHERE product_id = ?
				ORDER BY sort_id ";
		$filter_data = array($this->data['product_id']);
		$res = $this->common->get_data($sql, $filter_data);
        $this->data['spec_num'] = $res['num_rows'];
        $this->data['spec_data'] = $res['result_data'];

        foreach ($this->data['spec_data'] as $key => $value) {
            if(!isset($this->data['spec_rowspan_data'][$value['spec_detail_id_1']])) {
                $this->data['spec_rowspan_data'][$value['spec_detail_id_1']] = 1;
            } else {
                $this->data['spec_rowspan_data'][$value['spec_detail_id_1']]++;
            }
        }

		//取得規格詳細資料
		$sql = "SELECT product_spec_main.id AS spec_main_id, product_spec_detail.id AS spec_detail_id,
					   product_spec_main.topic AS spec_main_topic, product_spec_detail.topic AS spec_detail_topic,
					   product_spec_main.sort_id AS spec_main_sort_id,
					   product_spec_detail.sort_id AS spec_detail_sort_id, product_spec_detail.status AS spec_detail_status
				FROM product_spec_main AS product_spec_main
    				LEFT JOIN product_spec_detail AS product_spec_detail ON product_spec_main.id = product_spec_detail.spec_main_id
				WHERE product_spec_main.product_id = ?
        		ORDER BY product_spec_main.sort_id, product_spec_detail.sort_id ";
        $filter_data = array($this->data['product_id']);
        $res = $this->common->get_data($sql, $filter_data);
        $this->data['spec_detail_num'] = $res['num_rows'];
        $this->data['spec_detail_data'] = $res['result_data'];

        // 預設規格層級資料
		for ($i=1;$i<=2;$i++){
            $spec_level_data[$i] = array(
            	'id'=>0,
            	'topic'=>'',
            	'sub_list'=>array()
            );
            for ($j=1;$j<=1;$j++) {
            	$spec_level_data[$i]['sub_list'][$j] = array(
            		'id'=>0,
            		'topic'=>'',
            		'sort_id'=>$j,
            		'status'=>1
            	);
            }
		}

        //整理規格資料
        if($this->data['spec_num'] > 0) {
        	// 定義當前為第幾層規格
        	if($this->data['spec_data'][0]['spec_main_id_2'] > 0) {
        		$this->data['spec_level'] = 2;
        	} else if($this->data['spec_data'][0]['spec_main_id_1'] > 0) {
        		$this->data['spec_level'] = 1;
        	}

        	// 整理規格層級資料
        	foreach ($this->data['spec_detail_data'] as $key => $value) {
        		if(!isset($spec_level_data[$value['spec_main_sort_id']]) OR isset($spec_level_data[$value['spec_main_sort_id']]) AND $spec_level_data[$value['spec_main_sort_id']]['id'] == 0) {
        			$spec_level_data[$value['spec_main_sort_id']] = array(
		            	'id' => $value['spec_main_id'],
		            	'topic' => $value['spec_main_topic'],
		            	'sub_list'=>array()
		            );
        		}

	            $spec_level_data[$value['spec_main_sort_id']]['sub_list'][$value['spec_detail_sort_id']] = array(
            		'id' => $value['spec_detail_id'],
            		'topic' => $value['spec_detail_topic'],
            		'sort_id' => $value['spec_detail_sort_id'],
            		'status' => $value['spec_detail_status']
            	);

            	// 紀錄標題資料
	            $spec_title_data[$value['spec_main_id']] = $value['spec_main_topic'];
        	}
        }

        // 紀錄規格層級資料
        $this->data['spec_level_data'] = $spec_level_data;

        // 紀錄規格標題資料
        $this->data['spec_title_num'] = count($spec_title_data);
        $this->data['spec_title_data'] = $spec_title_data;

		$this->load->view('/cms/product/product_spec.html',$this->data);
	}

	// 產品規格 - 建立規格
	public function product_spec_create_check()
	{
		$table_name = 'product_spec';

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_spec');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        $this->db->trans_start();

        // 取得產品規格數量
        $filter_data = array($post_data['product_id']);
        $product_spec_isset = $this->common->get_data_f1('COUNT(id)', $table_name, 'product_id = ?', $filter_data);

        // 產品規格層級有改變，必須刪除當前的產品規格
        if($post_data['ori_spec_level'] != $post_data['spec_level']) {
	        // 有找到產品規格的話，先全部刪除
	        if($product_spec_isset) {
	        	// 刪除規格資料
	        	$delete_data = array(
	        		'filed_data' => array(),
	        		'cond' => array('product_id' => $post_data['product_id'])
	        	);

	        	$this->common->command('delete', $table_name, $delete_data);

	        	// 刪除規格主表資料
	        	$delete_data = array(
	        		'filed_data' => array(),
	        		'cond' => array('product_id' => $post_data['product_id'])
	        	);

	        	$this->common->command('delete', 'product_spec_main', $delete_data);
	        }
	    }

        // 依據規格層級做資料新增
        switch ($post_data['spec_level']) {
        	// 無規格
        	case 0:
                if(!$product_spec_isset) {
            		// 整理輸入資料
    		        $input_data = array(
    		        	'product_id' => $post_data['product_id'],
    		        	'sort_id' => 1,
    		            'status' => 1,
    		            'create_time' => date('Y-m-d H:i:s'),
    		            'modifier' => $_SESSION['admin_info']['account']
    		        );

    		        // 新增資料
    		        $data = array(
    		            'filed_data' => $input_data,
    		            'cond' => array()
    		        );

    		        $res = $this->common->command('insert',$table_name,$data);
                }

        		break;

        	// 一層規格
        	case 1:
        		foreach ($post_data['spec_list'] as $main_key => $main_value) {
                    // 未輸入主標題的話就不處理
        			if($main_value['topic'] != '') {
                        // 產品規格主表ID為0或產品規格層級有改變時為新增，反之為修改
                        if($main_value['id'] == 0 OR $post_data['ori_spec_level'] != $post_data['spec_level']) {
	        				// 新增規格主表資料
					        $data = array(
					            'filed_data' => array(
						        	'product_id' => $post_data['product_id'],
						        	'topic' => $main_value['topic'],
						        	'sort_id' => $main_key,
						            'status' => 1,
						            'create_time' => date('Y-m-d H:i:s'),
						            'modifier' => $_SESSION['admin_info']['account']
						        ),
					            'cond' => array()
					        );

	        				$res = $this->common->command('insert', 'product_spec_main', $data);
	        				$product_spec_main_id = $res['value'];

                            // 處理規格明細資料
	        				foreach ($post_data["sub_list_{$main_key}"] as $detail_key => $detail_value) {
                                // 未輸入標題就不處理且沒有勾選刪除才處理
                                if($detail_value['topic'] != '' AND !isset($detail_value['is_del'])) {
    	        					$data = array(
    						            'filed_data' => array(
    		        						'spec_main_id' => $product_spec_main_id,
    							        	'topic' => $detail_value['topic'],
    							        	'sort_id' => $detail_value['sort_id'],
    							            'status' => 1,
    							            'create_time' => date('Y-m-d H:i:s'),
    							            'modifier' => $_SESSION['admin_info']['account']
    		        					),
    						            'cond' => array()
    						        );

    		        				$res = $this->common->command('insert', 'product_spec_detail', $data);
    		        				$product_spec_detail_id = $res['value'];

    		        				$product_spec_filed_data[] = array(
    		        					'product_id' => $post_data['product_id'],
    						        	'spec_main_id_1' => $product_spec_main_id,
    						        	'spec_detail_id_1' => $product_spec_detail_id,
    						        	'spec_detail_name_1' => $detail_value['topic'],
    						        	'sort_id' => $detail_value['sort_id'],
    						            'status' => 1,
    						            'create_time' => date('Y-m-d H:i:s'),
    						            'modifier' => $_SESSION['admin_info']['account']
    		        				);
                                }
	        				}

	        				if($product_spec_filed_data) {
	        					$data = array(
						            'filed_data' => $product_spec_filed_data,
						            'cond' => array()
						        );

	        					$res = $this->common->command('insert_batch', $table_name, $data,'cms_insert_batch_after',array("PRODUCT_SPEC_CREATE_ADD","新增產品 - 建立規格{$post_data['product_id']}"));
	        				}
	        			} else {
                            // 新增規格主表資料
                            $data = array(
                                'filed_data' => array(
                                    'topic' => $main_value['topic'],
                                    'modify_time' => date('Y-m-d H:i:s'),
                                    'modifier' => $_SESSION['admin_info']['account']
                                ),
                                'cond' => array('id' => $main_value['id'])
                            );

                            $res = $this->common->command('update', 'product_spec_main', $data);

                            // 處理規格明細資料
                            foreach ($post_data["sub_list_{$main_key}"] as $detail_key => $detail_value) {
                                // 有勾選刪除就刪除其規格
                                if(isset($detail_value['is_del'])) {
                                    $data = array(
                                        'filed_data' => array(),
                                        'cond' => array('id' => $detail_value['id'])
                                    );

                                    $res = $this->common->command('delete', 'product_spec_detail', $data);

                                    $data = array(
                                        'filed_data' => array(),
                                        'cond' => array(
                                            'product_id' => $post_data['product_id'],
                                            'spec_main_id_1' => $main_value['id'],
                                            'spec_detail_id_1' => $detail_value['id']
                                        )
                                    );

                                    $res = $this->common->command('delete', 'product_spec', $data);
                                }

                                // 未輸入標題就不處理
                                if($detail_value['topic'] != '') {
                                    // id為0就代表新增資料，反之為修改資料
                                    if($detail_value['id'] == 0) {
                                        $data = array(
                                            'filed_data' => array(
                                                'spec_main_id' => $main_value['id'],
                                                'topic' => $detail_value['topic'],
                                                'sort_id' => $detail_value['sort_id'],
                                                'status' => 1,
                                                'create_time' => date('Y-m-d H:i:s'),
                                                'modifier' => $_SESSION['admin_info']['account']
                                            ),
                                            'cond' => array()
                                        );

                                        $res = $this->common->command('insert', 'product_spec_detail', $data);
                                        $product_spec_detail_id = $res['value'];

                                        $data = array(
                                            'filed_data' => array(
                                                'product_id' => $post_data['product_id'],
                                                'spec_main_id_1' => $main_value['id'],
                                                'spec_detail_id_1' => $product_spec_detail_id,
                                                'spec_detail_name_1' => $detail_value['topic'],
                                                'sort_id' => $detail_value['sort_id'],
                                                'status' => 1,
                                                'create_time' => date('Y-m-d H:i:s'),
                                                'modifier' => $_SESSION['admin_info']['account']
                                            ),
                                            'cond' => array()
                                        );

                                        $res = $this->common->command('insert', 'product_spec', $data);

                                        if($product_spec_filed_data) {
                                            $data = array(
                                                'filed_data' => $product_spec_filed_data,
                                                'cond' => array()
                                            );

                                            $res = $this->common->command('insert', $table_name, $data);
                                        }
                                    } else {
                                        $data = array(
                                            'filed_data' => array(
                                                'topic' => $detail_value['topic'],
                                                'sort_id' => $detail_value['sort_id'],
                                                'modify_time' => date('Y-m-d H:i:s'),
                                                'modifier' => $_SESSION['admin_info']['account']
                                            ),
                                            'cond' => array('id' => $detail_value['id'])
                                        );

                                        $res = $this->common->command('update', 'product_spec_detail', $data);

                                        $data = array(
                                            'filed_data' => array(
                                                'spec_detail_name_1' => $detail_value['topic'],
                                                'sort_id' => $detail_value['sort_id'],
                                                'modify_time' => date('Y-m-d H:i:s'),
                                                'modifier' => $_SESSION['admin_info']['account']
                                            ),
                                            'cond' => array(
                                                'product_id' => $post_data['product_id'],
                                                'spec_main_id_1' => $main_value['id'],
                                                'spec_detail_id_1' => $detail_value['id']
                                            )
                                        );

                                        $res = $this->common->command('update', 'product_spec', $data);
                                    }
                                }
                            }

                            $_SESSION['SYSTEM_CODE'] = '1';
                            $_SESSION['SYSTEM_MESSAGE'] = '資料修改成功!';
                            $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));       //設定一次性SESSION

                            // 寫後台logs
                            muki_logs('admin_logs',$_SESSION['admin_info']['id'],"{$menu_data['short_name']}_SPEC_CREATE","{$menu_data['short_topic']}{$product_step_topic} ID: ({$post_data['product_id']})");
                        }
	        		}

                    // 只跑第一層規格
                    break;
        		}
        		break;

            // 二層規格
        	case 2:
        		$temp_product_spec_main_ids = array();
        		$temp_product_spec_detail_ids_1 = array();
        		$temp_product_spec_detail_ids_2 = array();

        		foreach ($post_data['spec_list'] as $main_key => $main_value) {
        			// 有輸入規格主標題，才做資料更動
        			if($main_value['topic'] != '') {
        				// 產品規格主表ID為0或產品規格層級有改變時為新增，反之為修改
        				if($main_value['id'] == 0 OR $post_data['ori_spec_level'] != $post_data['spec_level']) {
        					// 新增規格主表資料
					        $data = array(
					            'filed_data' => array(
						        	'product_id' => $post_data['product_id'],
						        	'topic' => $main_value['topic'],
						        	'sort_id' => $main_key,
						            'status' => 1,
						            'create_time' => date('Y-m-d H:i:s'),
						            'modifier' => $_SESSION['admin_info']['account']
						        ),
					            'cond' => array()
					        );
							$res = $this->common->command('insert', 'product_spec_main', $data);
							$product_spec_main_id = $res['value'];

							// 記錄暫存產品規格主表ID
							$temp_product_spec_main_ids[] = $product_spec_main_id;
        				} else {
        					// 修改規格主表資料
					        $data = array(
					            'filed_data' => array(
						        	'topic' => $main_value['topic'],
						            'modify_time' => date('Y-m-d H:i:s'),
						            'modifier' => $_SESSION['admin_info']['account']
						        ),
					            'cond' => array('id' => $main_value['id'])
					        );
							$res = $this->common->command('update', 'product_spec_main', $data);
							$product_spec_main_id = $main_value['id'];

							// 記錄暫存產品規格主表ID
							$temp_product_spec_main_ids[] = $product_spec_main_id;
        				}


						foreach ($post_data["sub_list_{$main_key}"] as $detail_key => $detail_value) {
							// 有輸入規格明細標題，才做資料更動
							if($detail_value['topic']) {
								// 產品規格主表ID為0或產品規格層級有改變時為新增，反之為修改
        						if($detail_value['id'] == 0 OR $post_data['ori_spec_level'] != $post_data['spec_level']) {
									$data = array(
							            'filed_data' => array(
				    						'spec_main_id' => $product_spec_main_id,
								        	'topic' => $detail_value['topic'],
								        	'sort_id' => $detail_value['sort_id'],
								            'status' => 1,
								            'create_time' => date('Y-m-d H:i:s'),
								            'modifier' => $_SESSION['admin_info']['account']
				    					),
							            'cond' => array()
							        );

				    				$res = $this->common->command('insert', 'product_spec_detail', $data);
				    				$product_spec_detail_id = $res['value'];

				    				if($main_key == 1) {
				    					$temp_product_spec_detail_ids_1[] = array(
											'id' => $product_spec_detail_id,
											'topic' => $detail_value['topic'],
                                            'sort_id' => $detail_value['sort_id'],
                                            'is_del' => (isset($detail_value['is_del'])) ? $detail_value['is_del'] : 0,
                                            'type' => 'new'
										);
				    				} else {
				    					$temp_product_spec_detail_ids_2[] = array(
											'id' => $product_spec_detail_id,
											'topic' => $detail_value['topic'],
                                            'sort_id' => $detail_value['sort_id'],
                                            'is_del' => (isset($detail_value['is_del'])) ? $detail_value['is_del'] : 0,
                                            'type' => 'new'
										);
				    				}
				    			} else {
				    				$data = array(
							            'filed_data' => array(
								        	'topic' => $detail_value['topic'],
								        	'sort_id' => $detail_value['sort_id'],
								            'modify_time' => date('Y-m-d H:i:s'),
								            'modifier' => $_SESSION['admin_info']['account']
				    					),
							            'cond' => array('id' => $detail_value['id'])
							        );

				    				$res = $this->common->command('update', 'product_spec_detail', $data);
				    				$product_spec_detail_id = $res['value'];

				    				if($main_key == 1) {
				    					$temp_product_spec_detail_ids_1[] = array(
											'id' => $detail_value['id'],
											'topic' => $detail_value['topic'],
                                            'sort_id' => $detail_value['sort_id'],
                                            'is_del' => (isset($detail_value['is_del'])) ? $detail_value['is_del'] : 0,
                                            'type' => 'old'
										);
				    				} else {
				    					$temp_product_spec_detail_ids_2[] = array(
											'id' => $detail_value['id'],
											'topic' => $detail_value['topic'],
                                            'sort_id' => $detail_value['sort_id'],
                                            'is_del' => (isset($detail_value['is_del'])) ? $detail_value['is_del'] : 0,
                                            'type' => 'old'
										);
				    				}
				    			}
			    			}
		    			}
					}
				}

				// #####尚需撰寫編輯部分，修改格式為[spec_detail_id_1] = spec_detail_name_1，[spec_detail_id_2] = spec_detail_name_2 #####

				// 資料排序
		        $sort_radio = 2;               	//排序類型
		        $sort_value = 1;         		//排序值
		        $sort_id = $this->sort->sort_add_cond($table_name,'product_id',$post_data['product_id'],$sort_radio,$sort_value);

				foreach ($temp_product_spec_detail_ids_1 as $detail_key_1 => $detail_value_1) {
                    // 有勾選刪除就刪除其規格
                    if($detail_value_1['is_del'] == 1) {
                        $data = array(
                            'filed_data' => array(),
                            'cond' => array('id' => $detail_value_1['id'])
                        );

                        $res = $this->common->command('delete', 'product_spec_detail', $data);

                        $data = array(
                            'filed_data' => array(),
                            'cond' => array(
                                'product_id' => $post_data['product_id'],
                                'spec_main_id_1' => $temp_product_spec_main_ids[0],
                                'spec_detail_id_1' => $detail_value_1['id'],
                            )
                        );

                        $res = $this->common->command('delete', 'product_spec', $data);
                    }

					foreach ($temp_product_spec_detail_ids_2 as $detail_key_2 => $detail_value_2) {
                        // 有勾選刪除就刪除其規格
                        if($detail_value_2['is_del'] == 1) {
                            $data = array(
                                'filed_data' => array(),
                                'cond' => array('id' => $detail_value_2['id'])
                            );

                            $res = $this->common->command('delete', 'product_spec_detail', $data);

                            $data = array(
                                'filed_data' => array(),
                                'cond' => array(
                                    'product_id' => $post_data['product_id'],
                                    'spec_main_id_1' => $temp_product_spec_main_ids[0],
                                    'spec_main_id_2' => $temp_product_spec_main_ids[1],
                                    'spec_detail_id_1' => $detail_value_1['id'],
                                    'spec_detail_id_2' => $detail_value_2['id']
                                )
                            );

                            $res = $this->common->command('delete', 'product_spec', $data);
                        }

                        if($detail_value_1['type'] == 'new' OR $detail_value_2['type'] == 'new') {
                            $product_spec_filed_data = array(
                                'product_id' => $post_data['product_id'],
                                'spec_main_id_1' => $temp_product_spec_main_ids[0],
                                'spec_main_id_2' => $temp_product_spec_main_ids[1],
                                'spec_detail_id_1' => $detail_value_1['id'],
                                'spec_detail_id_2' => $detail_value_2['id'],
                                'spec_detail_name_1' => $detail_value_1['topic'],
                                'spec_detail_name_2' => $detail_value_2['topic'],
                                'sort_id' => $detail_value_2['sort_id'] + ($detail_key_1 * count($temp_product_spec_detail_ids_1)) - 1,
                                'status' => 1,
                                'create_time' => date('Y-m-d H:i:s'),
                                'modifier' => $_SESSION['admin_info']['account']
                            );

                            $data = array(
                                'filed_data' => $product_spec_filed_data,
                                'cond' => array()
                            );

                            $res = $this->common->command('insert', $table_name, $data);
                        } else {
                            $product_spec_filed_data = array(
                                'spec_detail_name_1' => $detail_value_1['topic'],
                                'spec_detail_name_2' => $detail_value_2['topic'],
                                'sort_id' => $detail_value_2['sort_id'] + ($detail_key_1 * count($temp_product_spec_detail_ids_1)),
                                'modify_time' => date('Y-m-d H:i:s'),
                                'modifier' => $_SESSION['admin_info']['account']
                            );

                            $data = array(
                                'filed_data' => $product_spec_filed_data,
                                'cond' => array(
                                    'product_id' => $post_data['product_id'],
                                    'spec_main_id_1' => $temp_product_spec_main_ids[0],
                                    'spec_main_id_2' => $temp_product_spec_main_ids[1],
                                    'spec_detail_id_1' => $detail_value_1['id'],
                                    'spec_detail_id_2' => $detail_value_2['id']
                                )
                            );

                            $res = $this->common->command('update', $table_name, $data);
                        }

					}
				}

                // 重整排序
                $this->sort->resort_cond($table_name,'product_id',$post_data['product_id'],$sort_radio,$sort_value);

        		break;

        }


        $this->db->trans_complete();

        if($this->db->trans_status()) {
            $_SESSION['SYSTEM_CODE'] = '1';
            $_SESSION['SYSTEM_MESSAGE'] = '資料修改成功!';
            $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));       //設定一次性SESSION

            // 寫後台logs
            muki_logs('admin_logs',$_SESSION['admin_info']['id'],"{$menu_data['short_name']}_SPEC_CREATE","{$menu_data['short_topic']}{$product_step_topic} ID: ({$post_data['product_id']})");
        } else {
            $_SESSION['SYSTEM_CODE'] = '0';
            $_SESSION['SYSTEM_MESSAGE'] = '資料修改失敗!';
            $this->CI->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));       //設定一次性SESSION
        }

        $product_id = isset($post_data['product_id']) ? $post_data['product_id'] : '';
        $redirect_path = $product_id ? "/{$this->data['uri_first']}/product_edit/product_spec/{$product_id}" : "/{$this->data['uri_first']}/product_list";
        redirect($redirect_path);
	}

	// 產品規格 - 修改規格
	public function product_spec_modify_check()
	{
        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 取得產品步驟名稱
        $filter_data = array('product_spec');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

        // 紀錄產品ID
        $product_id = $post_data['product_id'];

        // 整理產品規格修改資料
        $input_data = array();
        $stock_logs_data = array();
        foreach ($post_data['spec_data'] as $key => $value) {
	        $append_data = array(
	        	'id' => $key,
	            //'status' => isset($post_data['status']) ? $post_data['status'] : 0,
	            'modify_time' => date('Y-m-d H:i:s'),
	            'modifier' => $_SESSION['admin_info']['account']
	        );
	        $unset_data = array('spec_data', 'old_stock', 'product_id', 'finish_step', 'is_finish');
	        $input_data[] = muki_data_arrange($value, $append_data, $unset_data);

            // 庫存有變動時加入庫存修改紀錄資料
            if($value['old_stock'] != $value['stock']) {
                $stock_logs_data[] = array(
                    'product_id' => $product_id,
                    'product_spec_id' => $key,
                    'orders_id' => 0,
                    'operator' => '=',
                    'amount' => $value['stock'],
                    'change_type' => 'product_edit',
                    'modifier' => $_SESSION['admin_info']['account']
                );
            }
        }

        // 有產品規格修改資料就更新產品規格資料
        if($input_data) {
            // 開啟資料庫交易
            $this->db->trans_start();

	        // 批次修改產品規格資料
	        $data = array(
	            'filed_data' => $input_data,
	            'cond' => 'id'
	        );

            // 更新產品規格資料
		    $res = $this->common->command('update_batch','product_spec',$data);

            // 有庫存修改資料才處理
            if($stock_logs_data) {
                // 寫入庫存紀錄
                $this->load->library('shopping/product_stock');
                $res = $this->product_stock->write_stock_logs($stock_logs_data);
            }

            // 執行資料庫交易
            $this->db->trans_complete();

		    // // 整理產品主表資料
	     //    $append_data = array(
	     //        'modify_time' => date('Y-m-d H:i:s'),
	     //        'modifier' => $_SESSION['admin_info']['account']
	     //    );
	     //    $unset_data = array('product_id', 'is_finish', 'spec_data');

	     //    // 完成產品新增，不要寫入產品階段欄位
	     //    if($post_data['is_finish'] == 1) {
	     //    	$unset_data[] = 'finish_step';
	     //    }

	     //    $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

	     //    // 新增資料
	     //    $data = array(
	     //        'filed_data' => $input_data,
	     //        'cond' => array('id' => $post_data['product_id'])
	     //    );

	     //    $res = $this->common->command('update','product_list',$data,'cms_update_batch_after',array("PRODUCT_SPEC_MODIFY_ADD","新增產品 - 修改規格{$post_data['product_id']}"));
	    	// $product_id = $post_data['product_id'];
		}



        // 產品儲存步驟
        $save_step_data = array(
            'product_id' => $product_id,
            'finish_step' => $post_data['finish_step'],
            'is_finish' => $post_data['is_finish'],
            'admin_logs_data' => array("{$menu_data['short_name']}_SPEC_MODIFY_EDIT","修改{$menu_data['short_topic']}{$product_step_topic} ID: ({$product_id}) - 修改規格")
        );
        $this->_product_save_step($save_step_data);

        // 取得產品下一步驟網址
        $next_step_url = $this->_get_product_next_step('product_spec', $product_id, 'edit');

        redirect($next_step_url);
	}

// 所在分類-----------------------------------------------------------------------------------------------------------

	private function product_belong_category($send_data)
	{
		$this->data['product_id'] = $send_data['product_id'];
		$this->data['finish_step'] = $send_data['finish_step'];
		$this->data['is_finish'] = $send_data['is_finish'];

		/**
		 * 定義頁面參數
		 *
		 * check_pages_url : 定義處理頁面連結
		**/
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/product_belong_category_check";

        /**
         * 定義預設參數
         *
         * tree_data : 定義樹資料
         * tree_json : 定義樹json資料
         * product_category_maps : 定義產品分類地圖集合資料
        **/
        $tree_data = array();
        $this->data['tree_json'] = array();
        $this->data['product_category_maps'] = '';


        // 取得分類資料
        // $sql = "SELECT product_category.id, IFNULL(product_category_map.category_id, 0) AS map_category_id, product_category.parent_id,
        //                product_category.level, product_category.category_name,
        //                product_category.sort_id, product_category.status, IF(locate(',',get_product_category_child(product_category.id)) > 0, 1, 0) AS is_folder
        //         FROM product_category AS product_category
        //             LEFT JOIN product_category_map AS product_category_map ON product_category.id = product_category_map.category_id AND product_category_map.product_id = ?
        //         WHERE 1
        //         GROUP BY product_category.id
        //         ORDER BY get_product_category_priority(product_category.id) ";
        $sql = "SELECT product_category.id, IFNULL(product_category_map.category_id, 0) AS map_category_id, product_category.parent_id,
                       product_category.level, product_category.category_name,
                       product_category.sort_id, product_category.status, IF(locate(',',get_product_category_child(product_category.id)) > 0, 1, 0) AS is_folder
                FROM product_category AS product_category
                    LEFT JOIN product_category_map AS product_category_map ON product_category.id = product_category_map.category_id AND product_category_map.product_id = ?
                WHERE 1
                GROUP BY product_category.id
                 ";
        $filter_data = array($this->data['product_id']);
        $res = $this->common->get_data($sql, $filter_data);


        // 整理資料
        foreach ($res['result_data'] as $key => $value) {
            // 紀錄已以選分類ID
            if($value['map_category_id'] > 0 AND $value['is_folder'] == 0) {
                if($this->data['product_category_maps'] == '') {
                    $this->data['product_category_maps'] = $value['map_category_id'];
                } else {
                    $this->data['product_category_maps'].= ",{$value['map_category_id']}";
                }
            }

            // 定義節點名稱
            $node_text = $value['category_name'];

            // 當狀態為0(關閉)時，增加顯示文字
            if ($value['status'] == 0) {
                $node_text .= '<label style="color:red;padding-left:10px;">(狀態關閉)</label>';
            }

            $tree_data_content = array(
                'text' => $node_text,
                'type' => ($value['is_folder'] == 1) ? 'folder' : 'item',
                'additionalParameters' => array(
                    'id' => $value['id'],
                    'item-selected' => ($value['map_category_id'] > 0) ? true : false,
                )
            );

            if($value['level'] == 1) {
                $first_parent_id = $value['id'];
                $tree_data[$value['id']] = $tree_data_content;
            } else if($value['level'] == 2) {
                $tree_data[$value['parent_id']]['additionalParameters']['children'][$value['id']] = $tree_data_content;
            } else {
                $tree_data[$first_parent_id]['additionalParameters']['children'][$value['parent_id']]['additionalParameters']['children'][$value['id']] = $tree_data_content;
            }
        }

        //輸出資料
        $this->data['tree_json'] =  json_encode($tree_data);

		$this->load->view('/cms/product/product_belong_category.html',$this->data);
	}

    public function product_belong_category_check()
    {
        $table_name = 'product_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_belong_category');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

        // 紀錄產品ID
        $product_id = $post_data['product_id'];

        // 解析所屬分類
        $belong_category = array();
        if($post_data['belong_category'] != '') {
            $belong_category = explode(',', $post_data['belong_category']);
        }

        // 取得當前所屬分類地圖
        $current_category = array();
        $sql = "SELECT product_category_map.category_id
                FROM product_category AS product_category
                    INNER JOIN product_category_map AS product_category_map ON product_category.parent_id = product_category_map.parent_id
                WHERE product_category_map.product_id = ?  AND product_category_map.node_type = 'node'
                GROUP BY product_category_map.category_id ";
        $filter_data = array($product_id);
        $res = $this->common->get_data($sql,$filter_data);
        $num_rows = $res['num_rows'];
        if($num_rows > 0) {
            foreach ($res['result_data'] as $item) {
                $current_category[] = $item['category_id'];
            }
        }

        // 所屬分類地圖比對
        sort($current_category);
        sort($belong_category);
        $diff_arr_left = array_diff_assoc($current_category, $belong_category);
        $diff_arr_right = array_diff_assoc($belong_category, $current_category);
        $diff_arr_left_num = count($diff_arr_left);
        $diff_arr_right_num = count($diff_arr_right);

        // 如果有異動所屬分類才處理
        if($diff_arr_left_num > 0 or $diff_arr_right_num > 0) {
            // 先清空該產品底下的分類資料
            $delete_data = array(
                'filed_data' => array(),
                'cond' => array('product_id' => $product_id)
            );
            $this->common->command('delete', 'product_category_map', $delete_data);

            // 取得全部產品分類及其個對應的父親
            $sql = "SELECT product_category.id, product_category.parent_id, product_category.level,
                           IFNULL(max(product_category_map.sort_id), 0) AS max_sort_id,
                           get_product_category_father(product_category.id) AS category_fathers,
                           IF(locate(',',get_product_category_child(product_category.id)) > 0, 1, 0) AS is_folder
                    FROM product_category AS product_category
                        LEFT JOIN product_category_map AS product_category_map ON product_category.id = product_category_map.category_id
                    WHERE 1
                    GROUP BY product_category.id ";
            $filter_data = array();
            $res = $this->common->get_data($sql, $filter_data);

            // 整理全部產品分類資料
            $product_category_data = array();
            foreach ($res['result_data'] as $key => $value) {
                $product_category_data[$value['id']] = $value;
            }

            // 整理要寫入的資料
            $first_sort_id = $second_sort_id = $third_sort_id = 0;
            $sort_ids = array();

            foreach ($belong_category as $category_key => $category_value) {
                // 定義順序ID集合
                if(!isset($sort_ids[$product_category_data[$category_value]['id']])) {
                    $sort_ids[$product_category_data[$category_value]['id']] = $product_category_data[$category_value]['max_sort_id'] + 1;
                }

                if($product_category_data[$category_value]['category_fathers'] != '') {
                    $category_father_data = explode(',', $product_category_data[$category_value]['category_fathers']);

                    foreach ($category_father_data as $key => $value) {
                        $product_category_father = $product_category_data[$value];

                        // 定義順序ID集合
                        if(!isset($sort_ids[$product_category_father['id']])) {
                            $sort_ids[$product_category_father['id']] = $product_category_father['max_sort_id'] + 1;
                        }

                        // 定義父親分類資料
                        if(!isset($insert_filed_data[$product_category_data[$value]['id']])) {
                            $insert_filed_data[$product_category_data[$value]['id']] = array(
                                'product_id' => $product_id,
                                'node_type' => ($product_category_father['is_folder'] == 1) ? 'folder' : 'node',
                                'parent_id' => $product_category_father['parent_id'],
                                'category_id' => $product_category_father['id'],
                                'level' => $product_category_father['level'],
                                'sort_id' => $sort_ids[$product_category_father['id']]++,
                                'modifier' => $_SESSION['admin_info']['account'],
                                'create_time' => date('Y-m-d H:i:s'),
                                'modify_time' => date('Y-m-d H:i:s'),
                            );
                        }

                    }
                }

                // 定義自身分類資料
                $insert_filed_data[$product_category_data[$category_value]['id']] = array(
                    'product_id' => $product_id,
                    'node_type' => ($product_category_data[$category_value]['is_folder'] == 1) ? 'folder' : 'node',
                    'parent_id' => $product_category_data[$category_value]['parent_id'],
                    'category_id' => $product_category_data[$category_value]['id'],
                    'level' => $product_category_data[$category_value]['level'],
                    'sort_id' => $sort_ids[$product_category_data[$category_value]['id']]++,
                    'modifier' => $_SESSION['admin_info']['account'],
                    'create_time' => date('Y-m-d H:i:s'),
                    'modify_time' => date('Y-m-d H:i:s'),
                );

            }

            // 有要新增的資料才處理
            if($insert_filed_data) {
                // 新增所屬分類資料
                $insert_data = array(
                    'filed_data' => $insert_filed_data,
                    'cond' => array()
                );
                $this->common->command('insert_batch', 'product_category_map', $insert_data);
            }
        }

        // 產品儲存步驟
        $save_step_data = array(
            'product_id' => $product_id,
            'finish_step' => $post_data['finish_step'],
            'is_finish' => $post_data['is_finish'],
            'admin_logs_data' => array("{$menu_data['short_name']}_BELONG_CATEGORY_EDIT","修改{$menu_data['short_topic']}{$product_step_topic} ID: ({$product_id})")
        );
        $this->_product_save_step($save_step_data);

        // 取得產品下一步驟網址
        $next_step_url = $this->_get_product_next_step('product_belong_category', $product_id, 'edit');

        redirect($next_step_url);
    }

// 推薦產品-----------------------------------------------------------------------------------------------------------

    private function product_recommend($send_data)
    {
        $this->data['product_id'] = $send_data['product_id'];
        $this->data['finish_step'] = $send_data['finish_step'];
        $this->data['is_finish'] = $send_data['is_finish'];

        /**
         * 定義頁面參數
         *
         * add_pages_url : 定義新增連結
         * check_pages_url : 定義處理頁面連結
         * ajax_table_name : 定義ajax要處理的資料表名稱
         * ajax_sort_cond : 定義ajax排序條件
        **/
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/product_recommend_add/{$this->data['product_id']}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/product_recommend_check";
        $this->data['ajax_table_name'] = "product_recommend";
        $this->data['ajax_sort_cond'] = "product_id = {$this->data['product_id']} ";

        // 建立產品分類地圖資料暫存表
        $this->temporary_table_model->create_product_category_map_temporary();

        // 取得推薦產品
        $sql = "SELECT product_recommend.id, product_recommend.recommend_product_id, product_recommend.recommend_category_id,
                       recommend_product_list.product_name,
                       product_category_map.product_category_map_group AS recommend_product_categorys_group,
                       product_recommend.sort_id, product_recommend.status,
                       IF(product_recommend.modify_time != '0000-00-00 00:00:00', product_recommend.modify_time, product_recommend.create_time) AS modify_time
                FROM product_list AS product_list
                    LEFT JOIN product_recommend AS product_recommend ON product_list.id = product_recommend.product_id
                    LEFT JOIN product_list AS recommend_product_list ON product_recommend.recommend_product_id = recommend_product_list.id
                    LEFT JOIN product_category_map_temporary AS product_category_map ON product_recommend.recommend_product_id = product_category_map.product_id
                WHERE product_list.id = ? AND product_recommend.status >= 0
                GROUP BY product_recommend.id
                ORDER BY product_recommend.sort_id";
        $filter_data = array($this->data['product_id']);
        $res = $this->common->get_data($sql, $filter_data);
        $this->data['recommend_num'] = $res['num_rows'];
        $this->data['recommend_data'] = $res['result_data'];

        // 整理資料
        foreach ($this->data['recommend_data'] as $key => $value) {
            // 解析推薦產品所屬分類
            $value['recommend_product_categorys_data'] = array();
            $recommend_product_categorys_data = array();
            if($value['recommend_product_categorys_group']) {
                $product_belong_category_analysis = explode('###interval###', $value['recommend_product_categorys_group']);

                // 定義資料夾名稱
                $first_folder_name = '';
                $second_folder_name = '';

                // 整理推薦產品所屬分類
                foreach ($product_belong_category_analysis as $belong_category_key => $belong_category_value) {
                    $recommend_product_categorys_expload = explode('###gap###', $belong_category_value);

                    // 暫存推薦產品所屬分類
                    $temporary_data = array(
                        'product_id' => $recommend_product_categorys_expload[0],
                        'node_type' => $recommend_product_categorys_expload[1],
                        'parent_id' => $recommend_product_categorys_expload[2],
                        'category_id' => $recommend_product_categorys_expload[3],
                        'level' => $recommend_product_categorys_expload[4],
                        'category_name' => $recommend_product_categorys_expload[5],
                    );

                    // 根據節點類型做資料處理
                    if($temporary_data['node_type'] == 'folder') {
                        // 根據層級做處理
                        if($temporary_data['level'] == 1) {
                            // 初始化資料夾名稱
                            $first_folder_name = '';
                            $second_folder_name = '';

                            // 紀錄第一層資料夾名稱
                            $first_folder_name = $temporary_data['category_name'];
                        } else {
                            // 紀錄第二層資料夾名稱
                            $second_folder_name = $temporary_data['category_name'];
                        }
                    } else {
                        // 定義整理的層級名稱
                        $arrange_category_name = '';

                        // 第一層資料夾名稱不為空，且該節點不為第一層就紀錄
                        if($first_folder_name != '' AND $temporary_data['level'] != 1) {
                            $arrange_category_name.= "{$first_folder_name} → ";
                        }

                        // 第二層資料夾名稱不為空，且該節點不為第二層就紀錄
                        if($second_folder_name != '' AND $temporary_data['level'] != 2) {
                            $arrange_category_name.= "{$second_folder_name} → ";
                        }

                        // 紀錄該節點分類名稱
                        $arrange_category_name.= $temporary_data['category_name'];

                        // 將整理的分類名稱紀錄
                        $temporary_data['category_name'] = $arrange_category_name;

                        // 僅記錄最後一層分類資料
                        $value['recommend_product_categorys_data'][] = $temporary_data;
                    }
                }
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/product_recommend_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/product_recommend_del/{$value['id']}";

            $this->data['recommend_data'][$key] = $value;
        }

        $this->load->view('/cms/product/product_recommend.html',$this->data);
    }

    // 新增推薦產品
    public function product_recommend_add($product_id, $page=1)
    {
        $table_name = 'product_recommend';

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$product_id}";
        $this->data['own_pages_title'] = "新增推薦產品";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/product_recommend_add_check";

        /**
         * 定義狀態參數
         *
         * status_label : 定義處理狀態名稱
         * thumb_size : 定義縮圖尺寸
        **/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['thumb_size'] = $this->data['_phrase']['cms_thumb_size'];

        // 紀錄產品ID
        $this->data['product_id'] = $product_id;

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 定義表格資料
        $this->data['table_list'] = array();

        // 定義搜尋陣列
        $search_data = array('keyword' => '','product_category_1' => '','product_category_2' => '','product_category_3' => '','product_category_4' => '','start_date' => '','end_date' => '','status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 建立產品分類地圖暫存表
        $this->temporary_table_model->create_product_category_map_temporary();

        // 建立產品分類地圖資料暫存表
        $this->temporary_table_model->create_product_category_map_data_temporary();

        // 定義資料庫搜尋
        $sql = "SELECT product_list.id, product_list.product_name, product_list.start_date, product_list.end_date,
                       product_list.finish_step, product_list.is_finish, product_picture.pic,
                       product_category_map_arrange.product_category_map_group AS product_belong_category_group,
                       product_list.status
                FROM product_list AS product_list
                    LEFT JOIN product_picture AS product_picture ON product_list.id = product_picture.product_id AND product_picture.list_show = 1
                    LEFT JOIN product_category_map_temporary AS product_category_map_arrange ON product_list.id = product_category_map_arrange.product_id
                    LEFT JOIN product_category_map_data_temporary AS product_category_map_data ON product_list.id = product_category_map_data.product_id
                WHERE product_list.id != ? AND product_category_map_arrange.product_category_map_group != '' AND
                      NOT EXISTS( SELECT id FROM product_recommend WHERE product_list.id = product_recommend.recommend_product_id AND product_recommend.product_id = ?)";//product_list.product_type = 'general' AND
        $filter_data = array($this->data['product_id'], $this->data['product_id']);

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (product_list.product_name LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義關鍵字搜尋
        if($this->data["product_category_3"] != "") {
            $sql.= "AND product_category_map_data.category_id = ?  ";
            $filter_data[] = array($this->data['product_category_3']);
        } else if($this->data["product_category_2"] != "") {
            $sql.= "AND product_category_map_data.category_id = ?  ";
            $filter_data[] = array($this->data['product_category_2']);
        } else if($this->data["product_category_1"] != "") {
            $sql.= "AND product_category_map_data.category_id = ?  ";
            $filter_data[] = array($this->data['product_category_1']);
        }

        // 定義開始時間搜尋
        if($this->data['start_date'] != "") {
            $sql.= "AND product_list.start_date >= ? ";
            $filter_data[] = $this->data['start_date'];
        }

        // 定義結束時間搜尋
        if($this->data['end_date'] != "") {
            $sql.= "AND product_list.end_date <= ? ";
            $filter_data[] = $this->data['end_date'];
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND product_list.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "GROUP BY product_list.id ORDER BY IF(product_list.modify_time != '0000-00-00 00:00:00', product_list.modify_time, product_list.create_time) DESC ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 30,                               //每頁顯示筆數
            'uri_segment' => 4,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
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

            // 定義產品圖片
            $value['pic_src'] = ($value['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/{$value['pic']}" : '';

            // 定義當前步驟
            $current_step = $value['finish_step'] + 1;
            $value['current_step_str'] = ($value['is_finish'] == 0) ? "未完成，目前步驟{$current_step}：{$step_data[$current_step]['topic']}" : '';

            // 定義上架期間
            $value['shelf_period'] = "{$value['start_date']} ~ ";
            $value['shelf_period'].= ($value['end_date'] != '9999-12-31') ? $value['end_date'] : '永久';

            // 解析產品所屬分類
            $value['product_belong_category_data'] = array();
            $belong_category_data = array();
            if($value['product_belong_category_group']) {
                // 定義所屬分類名稱
                $belong_category_str = '';

                $product_belong_category_analysis = explode('###interval###', $value['product_belong_category_group']);

                foreach ($product_belong_category_analysis as $belong_category_key => $belong_category_value) {
                    $belong_category_expload = explode('###gap###', $belong_category_value);

                    $belong_category_data[] = array(
                        'product_id' => $belong_category_expload[0],
                        'node_type' => $belong_category_expload[1],
                        'parent_id' => $belong_category_expload[2],
                        'category_id' => $belong_category_expload[3],
                        'level' => $belong_category_expload[4],
                        'category_name' => $belong_category_expload[5],
                    );
                }

                // 定義資料夾名稱
                $first_folder_name = '';
                $second_folder_name = '';

                foreach ($belong_category_data as $belong_category_key => $belong_category_value) {
                    // 根據節點類型做資料處理
                    if($belong_category_value['node_type'] == 'folder') {
                        // 根據層級做處理
                        if($belong_category_value['level'] == 1) {
                            // 初始化資料夾名稱
                            $first_folder_name = '';
                            $second_folder_name = '';

                            // 紀錄第一層資料夾名稱
                            $first_folder_name = $belong_category_value['category_name'];
                        } else {
                            // 紀錄第二層資料夾名稱
                            $second_folder_name = $belong_category_value['category_name'];
                        }
                    } else {
                        // 定義整理的層級名稱
                        $arrange_category_name = '';

                        // 第一層資料夾名稱不為空，且該節點不為第一層就紀錄
                        if($first_folder_name != '' AND $belong_category_value['level'] != 1) {
                            $arrange_category_name.= "{$first_folder_name} → ";
                        }

                        // 第二層資料夾名稱不為空，且該節點不為第二層就紀錄
                        if($second_folder_name != '' AND $belong_category_value['level'] != 2) {
                            $arrange_category_name.= "{$second_folder_name} → ";
                        }

                        // 紀錄該節點分類名稱
                        $arrange_category_name.= $belong_category_value['category_name'];

                        // 將整理的分類名稱紀錄
                        $belong_category_value['category_name'] = $arrange_category_name;

                        // 僅記錄最後一層分類資料
                        $value['product_belong_category_data'][] = $belong_category_value;
                    }
                }
            }

            // 定義狀態
            $value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];
            $value['status_str'] = $this->data['_phrase']['status'][$value['status']];

            $this->data['table_list'][$key] = $value;
        }

        // 存在推薦產品資料就紀錄
        if(isset($_SESSION['recommend_product_data'][$this->data['product_id']])) {
            $this->data['recommend_product_data'] = $_SESSION['recommend_product_data'][$this->data['product_id']];
        }

        $this->load->view('/cms/product/product_recommend_add.html',$this->data);
    }

    public function product_recommend_add_check()
    {
        $table_name = 'product_recommend';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_recommend');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

        // 紀錄產品ID
        $product_id = $post_data['product_id'];

        if(isset($_SESSION['recommend_product_data'][$product_id])) {
            // 資料排序
            $sort_radio = 2;                                //排序類型
            $sort_value = '';                               //排序值
            $sort_id = $this->sort->sort_add_cond($table_name, 'product_id', $post_data['product_id'], $sort_radio, $sort_value);

            $input_data = array();

            foreach ($_SESSION['recommend_product_data'][$product_id] as $key => $value) {
                // 整理輸入資料
                $input_data[] = array(
                    'product_id' => $product_id,
                    'recommend_product_id' => $value['recommend_product_id'],
                    'recommend_category_id' => $value['recommend_category_id'],
                    'sort_id' => $sort_id++,
                    'status' => 1,
                    'modifier' => $_SESSION['admin_info']['account'],
                    'create_time' => date('Y-m-d H:i:s')
                );
            }


            // 新增資料
            $data = array(
                'filed_data' => $input_data,
                'cond' => array()
            );

            $res = $this->common->command('insert_batch',$table_name,$data,'cms_insert_batch_after',array("{$menu_data['short_name']}_DESCRIPTION_ADD","新增{$product_step_topic} 產品ID: ({$product_id})"));

        }

        // 判斷是否有紀錄過推薦產品，有就將'其移除
        if(isset($_SESSION['recommend_product_data'])) {
            unset($_SESSION['recommend_product_data']);
        }

        echo '<script>parent.$.fancybox.close(); parent.location.reload();</script>';
        exit;
    }

    // 刪除推薦產品
    public function product_recommend_del($id)
    {
        // 定義資料表名稱
        $table_name = 'product_recommend';

        if($id == ''){
            redirect("/{$this->data['uri_first']}/product_list");
        }

        // 不是陣列就轉為陣列
        if(!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_recommend');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

        // 取得要刪除的資料
        $sql = "SELECT id, product_id FROM {$table_name} WHERE id IN ? ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql,$filter_data);

        foreach ($res['result_data'] as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value['id'])
            );

            // 資料刪除
            $send_value = array("{$menu_data['short_name']}_RECOMMEND_DEL","刪除{$product_step_topic} 產品ID: ({$value['product_id']}) {$product_step_topic}ID: ({$value['id']})",'resort_cond',array($table_name,'product_id',$value['product_id']));
            $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
        }

        $first = isset($res['result_data'][0]) ? $res['result_data'][0] : null;
        $redirect_path = $first ? "/{$this->data['uri_first']}/product_edit/product_recommend/{$first['product_id']}" : "/{$this->data['uri_first']}/product_list";
        redirect($redirect_path);
    }

    // 推薦產品送出處理
    public function product_recommend_check()
    {
        $table_name = 'product_recommend';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得產品步驟名稱
        $filter_data = array('product_description');
        $product_step_topic = $this->common->get_data_f1('topic', 'product_step', 'name = ? ', $filter_data);

        // 紀錄產品ID
        $product_id = $post_data['product_id'];

        // 處理推薦產品分類修改
        if(isset($post_data['recommend_category_id'])) {
            $filed_data = array();
            foreach ($post_data['recommend_category_id'] as $key => $value) {
                $filed_data[] = array(
                    'id' => $key,
                    'recommend_category_id' => $value,
                    'modifier' => $_SESSION['admin_info']['account'],
                    'modify_time' => date('Y-m-d H:i:s')
                );
            }

            if($filed_data) {
                muki_printr($filed_data);
                $update_data = array(
                    'filed_data' => $filed_data,
                    'cond' => 'id'
                );
                $this->common->command('update_batch', $table_name, $update_data);
            }
        }

        // 產品儲存步驟
        $save_step_data = array(
            'product_id' => $product_id,
            'finish_step' => $post_data['finish_step'],
            'is_finish' => $post_data['is_finish'],
            'admin_logs_data' => array("{$menu_data['short_name']}_RECOMMEND_EDIT","修改{$product_step_topic} ID: ({$product_id})")
        );
        $this->_product_save_step($save_step_data);

        // 取得產品下一步驟網址
        $next_step_url = $this->_get_product_next_step('product_recommend', $product_id, 'edit');

        redirect($next_step_url);
    }


// 產品刪除-----------------------------------------------------------------------------------------------------------

    public function product_del($id)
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

        // 取得要刪除的檔案
        $sql = "SELECT id, product_id, pic FROM product_picture WHERE product_id IN ? ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql,$filter_data);

        // 整理要刪除的檔案路徑
        $del_file_path = array();
        foreach ($res['result_data'] as $key => $value) {
            // 定義刪除檔案路徑
            $del_file_path[] = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$value['pic']}";
            $del_file_path[] = ".{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/{$value['pic']}";
        }

        foreach ($id as $key => $value) {
            $pn_pdel = $this->common->get_data_f1('path_name', 'product_list', 'id = ?', array($value));
            if ($pn_pdel !== '' && $pn_pdel !== null) {
                $this->website_common->delete_seo_rows_by_canonical_url(
                    $this->website_common->seo_canonical_path('product/detailed', $pn_pdel)
                );
            }
            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value)
            );

            // 資料刪除
            $send_value = array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})",'',array(),$del_file_path);
            $this->common->command('delete','product_list',$data,'cms_delete_after',$send_value);
        }
        //整理順序
        $this->sort->resort_command('product_list', ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function product_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->product_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

// 共用方法-----------------------------------------------------------------------------------------------------------

/**
 * 產品分類初始化
 *
 * @param	int		$parent_id			上層ID
 * @param	string	$page_type			頁面類型(list:列表、add:新增頁面、edit:修改頁面)
 *
 */

    private function _product_category_initialize($parent_id, $page_type, $lang_code='')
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
        $this->category_max_level = 5;
        $this->show_features = 1;

        // 取得預設分類最大層數
        $product_info = $this->common->get_system_conf('PRODUCT_INFO');
        // $this->category_max_level = $product_info['category_max_level'];

		// 上層ID不為0時執行
        if ($parent_id > 0){
        	// 取得上層ID資料

        	$sql = "SELECT pct.category_name, (IFNULL(level, 0) + 1) AS level
        			FROM product_category as pc
                    LEFT JOIN product_category_trans as pct ON pc.id= pct.category_id AND pct.language_code= ?
                    WHERE pc.id = ? AND level < ? ";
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

        //         print_r($this->show_features);
        // exit;
    }

/**
 * 產品初始化
 *
 * @param	string	$step_name			步驟名稱
 * @param   string  $product_id         產品ID
 * @param	string	$finish_step		完成到第幾步
 * @param	string	$is_finish			是否完成(0:否、1:是)
 * @param	string	$page_type			頁面類型(add:新增頁面、edit:修改頁面)
 *
 */
   	private function _product_initialize($step_name, $product_id, $finish_step, $is_finish, $page_type)
   	{
   		/**
		 * 定義預設參數
		 *
		 * step_data : 定義步驟資料
         * step_name : 定義步驟名稱
         * step_topic : 定義步驟標題
         * step : 定義步驟
		**/
        $this->step_data = array();
        $this->step_name = $step_name;
        $this->step_topic = '';
        $this->step = 0;

        // 取得產品資訊
        $product_info = $this->common->get_system_conf('PRODUCT_INFO');
        $this->product_info = $product_info;

        // 整理規格層級
        foreach ($this->product_info['spec_allow_data'] as $key => $value) {
        	$this->product_info['spec_allow_data'][$key] = array(
        		'id' => $value,
        		'topic' => $this->data['_phrase']['product_spec_level'][$value],
        	);
        }

        // 定義步驟資料
   		$sql = "SELECT name, topic, sort_id FROM product_step WHERE status = 1 ORDER BY sort_id ";
   		$filter_data = array();
   		$res = $this->common->get_data($sql, $filter_data);

   		// 整理步驟資料
   		if($res['num_rows'] > 0) {
            // 整理步驟資料
            $step_data = array();
            foreach ($res['result_data'] as $key => $value) {
                $step_data[$value['name']] = $value['sort_id'];
            }

            // 整理步驟連結資料
   			foreach ($res['result_data'] as $key => $value) {
   				// 定義步驟
   				$value['step'] = $key + 1;

   				// 定義連結
   				$value['url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$value['name']}";

                if($product_id > 0) {
                    $value['url'].= "/{$product_id}";
                }

   				// 定義是否有連結功能
   				if($page_type == 'add') {
   					$value['is_url'] = 0;
   				} else {
   					$value['is_url'] = 1;
   				}

   				// 根據是否完成決定高亮的結果
   				if($is_finish == 1) {
   					// 步驟名稱為空預設從第一個步驟高亮，不為空以該步驟高亮
   					if($step_name == '' AND $key == 0) {
	   					$value['is_active'] = 1;
	   				} else if($step_name == $value['name']) {
	   					$value['is_active'] = 1;
	   				} else {
                        $value['is_active'] = 0;
                    }

                    // 步驟
                    if($step_data[$step_name] >= $value['sort_id']) {
                        $value['is_complete'] = 1;
                    } else {
                        $value['is_complete'] = 0;
                    }
   				} else {
   					// 依據目前完成步驟，顯示哪一個步驟高亮
   					if($value['step'] == ($finish_step + 1)) {
	   					$value['is_active'] = 1;
	   				} else {
	   					$value['is_active'] = 0;
	   				}

                    // 依據目前完成步驟，已做過的步驟顯示完成
                    if($finish_step >= $value['step']) {
                        $value['is_complete'] = 1;
                    } else {
                        $value['is_complete'] = 0;
                    }
   				}

   				// 步驟名稱為空預設從第一個步驟開始，不為空以該步驟開始
   				/*$value['selected'] = 0;
   				if($step_name == '' AND $key == 0) {
   					$value['selected'] = 1;
   				} else if($step_name == $value['name']) {
   					$value['selected'] = 1;
   				}*/

   				$this->step_data[] = $value;
   			}
   		}

   		if($step_name == '') {
   			$this->step_name = $this->step_data[0]['name'];
            $this->step_topic = $this->step_data[0]['topic'];
   			$this->step = $this->step_data[0]['step'];
   		} else {
   			foreach ($this->step_data as $key => $value) {
   				if($value['name'] == $this->step_name) {
   					$this->step_name = $value['name'];
                    $this->step_topic = $value['topic'];
   					$this->step = $value['step'];
   				}
   			}
   		}
   	}

/**
 * 取得產品下一步驟網址
 *
 * @param	string	$step_name			步驟名稱
 * @param	int		$product_id			產品ID
 * @param	string	$page_type			頁面類型(add:新增頁面、edit:修改頁面)
 * @return  string  $next_step_url      下一步驟網址
 *
 */
   	private function _get_product_next_step($step_name, $product_id, $page_type, $lang_code='')
   	{
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

   		// 定義步驟網址
   		if($page_type == 'add') {
   			$next_step_url = "/{$this->data['uri_first']}/product_add";
   		} else {
   			$next_step_url = "/{$this->data['uri_first']}/product_edit";
   		}

   		// 定義步驟資料
   		$sql = "SELECT name, topic, sort_id FROM product_step WHERE status = 1 ORDER BY sort_id ";
   		$filter_data = array();

   		$res = $this->common->get_data($sql, $filter_data);

   		// 整理步驟資料
   		if($res['num_rows'] > 0) {
   			foreach ($res['result_data'] as $key => $value) {
   				// 定義步驟
   				$value['step'] = $key + 1;

   				// 定義連結
   				$value['url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$value['name']}/{$product_id}";

   				// 紀錄步驟資料，以名稱為主key
   				$this->step_data_by_name[$value['name']] = $value;

   				// 紀錄步驟資料，以步驟數為主key
   				$this->step_data_by_step[$value['step']] = $value;
   			}
   		}

   		// 找步驟名稱的資料是否存在
   		if(isset($this->step_data_by_name[$step_name])) {
   			// 紀錄當前步驟
   			$current_step = $this->step_data_by_name[$step_name]['step'];

   			// 定義下一步驟
   			$next_step = $current_step + 1;

   			// 找不到下一步驟，表示為最後一步驟，回到列表頁
   			if(!isset($this->step_data_by_step[$next_step])) {
   				$next_step_url = "/{$this->data['uri_first']}/product_list";
   			} else {
                // 記錄下一步驟的名稱
                $next_step_name = $this->step_data_by_step[$next_step]['name'];

                // 定義下一步驟網址
                $next_step_url.= "/{$next_step_name}/{$product_id}/{$lang_code}";
            }
   		}

   		return $next_step_url;
   	}

/**
 * 產品儲存步驟
 *
 * @param   array  $send_data          傳送資料
 *                      product_id          產品ID
 *                      finish_step         最後步驟
 *                      is_finish           是否結束
 *                      admin_logs_data     管理員操作紀錄
 *
 */
    private function _product_save_step($send_data)
    {
        if($send_data['is_finish'] == 0) {
            // 定義步驟資料
            $sql = "SELECT name, topic, sort_id FROM product_step WHERE status = 1 ORDER BY sort_id ";
            $filter_data = array();
            $res = $this->common->get_data($sql, $filter_data);

            // 整理步驟資料
            $step_key = 1;
            foreach ($res['result_data'] as $key => $value) {
                $step_data[$step_key++] = $value;
            }

            // 定義最大步驟
            $max_step = max(array_keys($step_data));

            $input_data = array(
                'finish_step' => $send_data['finish_step'],
                'is_finish' => ($send_data['finish_step'] == $max_step) ? 1 : 0
            );
        }

        // 定義修改時間
        $input_data['modify_time'] = date('Y-m-d H:i:s');
        $input_data['modifier'] = $_SESSION['admin_info']['account'];

        // 更新資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('product_id' => $send_data['product_id'], 'language_code' => $send_data['lang_code'])
        );
        $res = $this->common->command('update','product_list_trans',$data,'cms_update_after',$send_data['admin_logs_data']);
        // muki_printr($data);

        // muki_printr($res);
        // muki_printr($res);exit;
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
