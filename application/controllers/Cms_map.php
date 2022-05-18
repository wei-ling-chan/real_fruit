<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_map extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

		// 驗證是否有登入
		$this->is_login('cms/login');
	}

//座標分類列表-----------------------------------------------------------------------------------------------------------

	public function coordinate_category($page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_map';
		$_SESSION['left_list_sub_class'] = 'coordinate_category';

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
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/coordinate_category_add/";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/coordinate_category_multiple_del/{$this->data['uri_second']}";
		$this->data['ajax_table_name'] = "coordinate_category";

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

		// 定義資料庫搜尋
		$sql = "SELECT coordinate_category.id, coordinate_category.category_name, coordinate_category.status,
					   coordinate_category.sort_id, ifnull(count(coordinate_list.id),0) as num
				FROM coordinate_category AS coordinate_category
					LEFT JOIN coordinate_list AS coordinate_list ON coordinate_category.id = coordinate_list.category_id
				WHERE 1 ";
		$filter_data = array();

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND (coordinate_category.category_name LIKE ? ) ";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= "AND coordinate_category.status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}

		$sql.= "GROUP BY coordinate_category.id ORDER BY coordinate_category.sort_id ";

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

		// 整理資料
		foreach ($this->data['table_list'] as $key => $value) {
			// 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

			// 定義每筆資料的管理連結 & 文字
			$value['sub_url'] = "/{$this->data['uri_first']}/coordinate_list/{$value['id']}";
			$value['sub_url_title'] = "座標列表({$value['num']})";

			// 定義每筆資料的操作連結
			$value['edit_url'] = "/{$this->data['uri_first']}/coordinate_category_edit/{$value['id']}";
			$value['del_url'] = "/{$this->data['uri_first']}/coordinate_category_del/{$value['id']}";

			$this->data['table_list'][$key] = $value;
		}

		$this->load->view('/cms/map/coordinate_category.html',$this->data);
	}

	public function coordinate_category_add()
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_map';
		$_SESSION['left_list_sub_class'] = 'coordinate_category';

		//權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

		// 定義頁面參數
		$this->data['own_pages_title'] = "新增{$menu_topic}分類";																//定義自身頁面標題
		$this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/coordinate_category_add_check';					//定義處理頁面連結

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
		$this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','coordinate_category');

		$this->load->view('/cms/map/coordinate_category_add.html',$this->data);
	}

	public function coordinate_category_add_check()
	{
		$table_name = 'coordinate_category';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		// 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

		// 資料排序
		$sort_radio = $post_data['sort'];				// 排序類型
		$sort_value = $post_data['sort_value'];			// 排序值
		$sort_id = $this->sort->sort_add('coordinate_category',$sort_radio,$sort_value);

		// 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}分類"));

		redirect($_SESSION['go_back_page']['url']);
	}

	public function coordinate_category_edit($id)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_map';
		$_SESSION['left_list_sub_class'] = 'coordinate_category';

		//權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

		// 定義頁面參數
		$this->data['own_pages_title'] = "修改{$menu_topic}分類";																	//定義自身頁面標題
		$this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/coordinate_category_edit_check';					//定義處理頁面連結

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 顯示資料
		$sql = "SELECT * FROM coordinate_category WHERE id = ? ";
		$filter_data = array($id);
		$result_data = $this->common->select_edit($sql,$filter_data);
		$this->data['form_list'] = $result_data;

		$this->load->view('/cms/map/coordinate_category_edit.html',$this->data);
	}

	public function coordinate_category_edit_check()
	{
		$table_name = 'coordinate_category';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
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
		$sort_id = $this->sort->sort_edit($table_name,$sort_radio,$old_sort,$new_sort);

		// 整理輸入資料
		$id = $post_data['id'];
		$append_data = array(
			'sort_id' => $sort_id,
			'status' => isset($post_data['status']) ? $post_data['status'] : 0,
			'modify_time' => date('Y-m-d H:i:s'),
			'modifier' => $_SESSION['admin_info']['account']
		);
		$unset_data = array('id','sort','old_sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

		// 修改資料
		$data = array(
			'filed_data' => $input_data,
			'cond' => array('id' => $id)
		);

		$this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_CATEGORY_EDIT","修改{$menu_data['short_topic']}分類 ID: ({$id})"));

		redirect($_SESSION['go_back_page']['url']);
	}

	public function coordinate_category_del($id)
	{
		$table_name = 'coordinate_category';
		$table_sub_name = 'coordinate_list';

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

		foreach ($id as $key => $value) {
        	$data = array(
				'filed_data' => array(),
				'cond' => array('id' => $value)
			);

			// 資料刪除並重新排序且刪除相應檔案
			$send_value = array("{$menu_data['short_name']}_CATEGORY_DEL","刪除{$menu_data['short_topic']}分類 ID: ({$value})",'resort',array($table_name));
			$this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
        }

		redirect($_SESSION['go_back_page']['url']);
	}

	// 多選刪除處理
    public function coordinate_category_multiple_del($page_name)
    {
    	// 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->coordinate_category_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

//座標列表-----------------------------------------------------------------------------------------------------------

	public function coordinate_list($category_id,$page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_map';
		$_SESSION['left_list_sub_class'] = 'coordinate_category';

		//權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 取得選單名稱
        $filter_data = array($category_id);
        $menu_topic = $this->common->get_data_f1('category_name','coordinate_category','id = ?',$filter_data);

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
		 * own_pages_url : 定義自身頁面連結
		 * add_pages_url : 定義新增連結
		 * multiple_del_pages_url : 定義多選刪除連結
		 * ajax_table_name : 定義ajax要處理的資料表名稱
		 * ajax_sort_cond : 定義ajax排序條件
		**/
		$this->data['own_pages_title'] = "座標列表({$menu_topic})";
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$category_id}";
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/coordinate_add/{$category_id}";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/coordinate_multiple_del/{$this->data['uri_second']}";
		$this->data['ajax_table_name'] = "coordinate_list";
		$this->data['ajax_sort_cond'] = "category_id = {$category_id} ";

		/**
		 * 定義狀態參數
		 *
		 * status_label : 定義處理狀態名稱
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(),$this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 定義搜尋陣列
		$search_data = array('keyword' => '','status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

		// 定義資料庫搜尋
		$sql = "SELECT coordinate_list.id, coordinate_list.category_id, coordinate_list.topic,
			  		   coordinate_list.status, coordinate_list.sort_id,
			  		   IF(coordinate_list.modify_time != '0000-00-00 00:00:00', coordinate_list.modify_time, coordinate_list.create_time) AS modify_time
				FROM coordinate_list AS coordinate_list
					LEFT JOIN coordinate_category AS coordinate_category ON coordinate_list.category_id = coordinate_category.id
				WHERE coordinate_category.id = ? ";

		$filter_data = array($category_id);

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND (coordinate_list.topic LIKE ?) ";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= "AND coordinate_list.status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}

		$sql.= "ORDER BY coordinate_list.sort_id ";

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
		$this->load->helper('file');
		foreach ($this->data['table_list'] as $key => $value) {
			// 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

			// 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/coordinate_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/coordinate_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
		}

		$this->load->view('/cms/map/coordinate_list.html',$this->data);
	}

	public function coordinate_add($category_id)
	{
		$_SESSION['left_list_main_class'] = 'cms_map';
		$_SESSION['left_list_sub_class'] = 'coordinate_category';

		// 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

		/**
		 * 定義頁面參數
		 *
		 * own_pages_title : 定義自身頁面標題
		 * check_pages_url : 定義處理頁面連結
		**/
		$this->data['own_pages_title'] = "新增{$menu_topic}";
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/coordinate_add_check";

		//權限判斷
		auth_check($_SESSION['left_list_sub_class']);				//權限判斷

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		$this->data['category_id'] = $category_id;

		// 取得最大排序
		$filter_data = array($category_id);
		$this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','coordinate_list',"category_id = ?",$filter_data);

		$this->load->view('/cms/map/coordinate_add.html',$this->data);
	}

	public function coordinate_add_check()
	{
		$table_name = 'coordinate_list';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		// 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

		$category_id = $post_data['category_id'];

		// 資料排序
		$sort_radio = $post_data['sort'];			//排序類型
		$sort_value = $post_data['sort_value'];		//排序值
		$sort_id = $this->sort->sort_add_cond($table_name,'category_id',$category_id,$sort_radio,$sort_value);

		$latitude = $longitude = 0;
		if($post_data['city_name'] != '' && $post_data['area_name'] != '' && $post_data['address'] != ''){
			$coordinates = muki_get_coordinates($post_data['city_name'].$post_data['area_name'].$post_data['address']);
			if(isset($coordinates['lat'])){
				$latitude = $coordinates['lat'];
			}
			if(isset($coordinates['lng'])){
				$longitude = $coordinates['lng'];
			}
		}

		// 整理輸入資料
        $append_data = array(
        	'category_id' => $category_id,
        	'latitude' => $latitude,
        	'longitude' => $longitude,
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

        $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));

		redirect($_SESSION['go_back_page']['url']);
	}

	public function coordinate_edit($id)
	{
		$_SESSION['left_list_main_class'] = 'cms_map';
		$_SESSION['left_list_sub_class'] = 'coordinate_category';

		//權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

		/**
		 * 定義頁面參數
		 *
		 * own_pages_title : 定義自身頁面標題
		 * check_pages_url : 定義處理頁面連結
		**/
		$this->data['own_pages_title'] = "修改{$menu_topic}";
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/coordinate_edit_check";

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 顯示資料
		$sql = "SELECT id, category_id, topic, zip_code, city_name, area_name, address, latitude, longitude, sort_id, status,
		               CONCAT(zip_code, city_name, area_name, address) AS full_address
				FROM coordinate_list
				WHERE id = ? ";
		$filter_data = array($id);
		$result_data = $this->common->select_edit($sql,$filter_data);
		$this->data['form_list'] = $result_data;

		$this->load->view('/cms/map/coordinate_edit.html',$this->data);
	}

	public function coordinate_edit_check()
	{
		$table_name = 'coordinate_list';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		$id = $post_data['id'];
		$category_id = $post_data['category_id'];

		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

		//強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

		// 顯示順序處理
		$sort_radio = $post_data['sort'];
		$old_sort = $post_data['old_sort'];
		$new_sort = intval($post_data['sort_value']);
		$sort_id = $this->sort->sort_edit_cond($table_name,'category_id',$category_id,$sort_radio,$old_sort,$new_sort);

		$latitude = $longitude = 0;
		if($post_data['city_name'] != '' && $post_data['area_name'] != '' && $post_data['address'] != ''){
			$coordinates = muki_get_coordinates($post_data['city_name'].$post_data['area_name'].$post_data['address']);
			if(isset($coordinates['lat'])){
				$latitude = $coordinates['lat'];
			}
			if(isset($coordinates['lng'])){
				$longitude = $coordinates['lng'];
			}
		}

		// 整理輸入資料
		$append_data = array(
			'latitude' => $latitude,
        	'longitude' => $longitude,
			'sort_id' => $sort_id,
			'status' => isset($post_data['status']) ? $post_data['status'] : 0,
			'modify_time' => date('Y-m-d H:i:s'),
			'modifier' => $_SESSION['admin_info']['account']
		);

		$unset_data = array('id','category_id','sort','old_sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

		// 修改資料
		$data = array(
			'filed_data' => $input_data,
			'cond' => array('id' => $id)
		);

		$this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

		redirect($_SESSION['go_back_page']['url']);
	}

	public function coordinate_del($id)
	{
		// 定義資料表名稱
		$table_name = 'coordinate_list';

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

        //取得要刪除的資料
		$sql = "SELECT id, category_id FROM {$table_name} WHERE id IN ? ";
		$filter_data = array($id);
		$res = $this->common->get_data($sql,$filter_data);

		foreach ($res['result_data'] as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value['id'])
            );

            // 資料刪除並重新排序
            $send_value = array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})",'resort_cond',array($table_name,"category_id",$value['category_id']));
            $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
        }

		redirect($_SESSION['go_back_page']['url']);
	}

	// 多選刪除處理
    public function coordinate_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->coordinate_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

}