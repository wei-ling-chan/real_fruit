<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_question extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

		// 驗證是否有登入
		$this->is_login('cms/login');

		// 讀取問卷model
        $this->load->model('question_model');
	}

//問卷管理-----------------------------------------------------------------------------------------------------------

	public function question_list($page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_question';
		$_SESSION['left_list_sub_class'] = 'question_list';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        // 取得勾選選項記錄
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
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/question_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/question_multiple_del/{$this->data['uri_second']}";
		$this->data['ajax_table_name'] = "question_list";

        /**
		 * 定義狀態參數
		 *
		 * status_label : 定義處理狀態名稱
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['period_status_label'] = $this->data['_phrase']['period_status'];
        $this->data['period_status_class'] = $this->data['_phrase']['period_status_class'];

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','status_sel' => '','period_status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

		// 定義資料庫搜尋
		$sql = "SELECT main.id, main.topic, main.pic, main.status, main.sort_id, main.start_date, main.end_date,
					   IF(main.modify_time != '0000-00-00 00:00:00', main.modify_time, main.create_time) AS modify_time,
					   IFNULL(COUNT(sub.member_id),0) AS sub_num
				FROM question_list AS main
					LEFT JOIN question_reply_related AS sub ON sub.question_id = main.id
				WHERE 1 ";

		$filter_data = array();

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND (main.topic like ?) ";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

		// 定義狀態搜尋
		if($this->data["period_status_sel"] != "") {
			if($this->data["period_status_sel"] == 0){
				$sql.= "AND CURRENT_DATE() <= main.start_date ";
			}
			else if($this->data["period_status_sel"] == 1){
				$sql.= "AND CURRENT_DATE() BETWEEN main.start_date AND main.end_date ";
			}
			else if($this->data["period_status_sel"] == 2){
				$sql.= "AND CURRENT_DATE() >= main.end_date ";
			}
		}

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= "AND main.status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}

		$sql.= "GROUP BY main.id ORDER BY main.id DESC ";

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
			// 如果有勾選記錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的管理連結 & 文字
			$value['sub_url'] = "/{$this->data['uri_first']}/question_reply_list/{$value['id']}";
			$value['sub_url_title'] = "問卷統計({$value['sub_num']})";

			// 定義每筆資料的操作連結
			$value['edit_url'] = "/{$this->data['uri_first']}/question_edit/{$value['id']}";
			$value['del_url'] = "/{$this->data['uri_first']}/question_del/{$value['id']}";

			// 定義圖片位置
            $value['pic_src'] = ($value['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['question_pic']}/{$value['pic']}" : '';

			//問卷有效期間
			$start_date = explode(' ', $value['start_date']);
			$end_date = explode(' ', $value['end_date']);
			$value['date_label'] = $start_date[0].' ~ '.$end_date[0];

			$value['period_status'] = $this->question_model->get_period_status($value['start_date'], $value['end_date']);

			$this->data['table_list'][$key] = $value;
		}

		$this->load->view('/cms/question/question_list.html',$this->data);
	}

	public function question_add()
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_question';
		$_SESSION['left_list_sub_class'] = 'question_list';

		// 權限判斷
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
		$this->data['own_pages_title'] = "新增{$menu_topic}";
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/question_add_check";

		/**
         * 定義狀態參數
         *
         * pic_size : 圖片尺寸
        **/
        $this->data['pic_size'] = $this->data['_pic_size_list']['question_pic'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
		$max_sort = 0;
		$sql = "SELECT ifnull(count(main.id),0) + 1 AS max_sort
				FROM question_list AS main
				WHERE 1 ";
		$res = $this->common->get_data($sql, array(), 'SINGLE');
		if($res['num_rows'] > 0){
			$max_sort = $res['result_data']['max_sort'];
		}
		$this->data['max_sort'] = $max_sort;

		$this->load->view('/cms/question/question_add.html',$this->data);
	}

	public function question_add_check()
	{
		$table_name = 'question_list';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		// 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

		// 資料排序
		$sort_radio = $post_data['sort'];				//排序類型
		$sort_value = $post_data['sort_value'];			//排序值
		$sort_id = $this->sort->sort_add($table_name,$sort_radio,$sort_value);

		// 記錄上傳資料
        $files_elem_name = 'pic';                                       //上傳元素名稱
        $files_tmp_name = $_FILES["pic"]["tmp_name"];                   //上傳檔案暫存檔名

        /** 定義上傳設定
		 * upload_path: 上傳路徑
		 * file_name: 定義檔案名稱
		 * allowed_types: 允許上傳檔類型
		 * max_size: 檔案大小限制
		 *
		**/
		$upload_config = array(
			'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
			'file_name' => 'question_'.date("YmdHis".rand(1,999999)),
			'allowed_types' => 'jpg|jpeg|png',
			'max_size' => '102400000',
		);

        $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

        // 有上傳圖片才做圖片處理
        if($result_data != '') {
        	// 取得圖片寬高設定
        	$size_name = $this->data['_phrase']['pic_size_list']['question_pic'];
        	$event_pic_data = muki_getPicSize($size_name);

	        // 做縮圖
	        muki_ImageResize('assets/uploads/ori/'.$result_data['file_name'], "assets/uploads/{$size_name}/".$result_data['file_name'], $event_pic_data['width'], $event_pic_data['height'], 80);
        }

		// 整理輸入資料
        $append_data = array(
        	'pic' => $result_data['file_name'],
        	'is_serial_number' => ($post_data['is_serial_number'] != '') ? $post_data['is_serial_number'] : 0,
        	'clicked_count' => 0,
            'sort_id' => $sort_id,
            'status' => ($post_data['status'] != '') ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','sort_value','block_list','item_list','related_list');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));

        if($res['result']){
        	$id = $res['value'];

        	$block_list = isset($post_data['block_list'])?$post_data['block_list']:array();
			$item_list = isset($post_data['item_list'])?$post_data['item_list']:array();
			$related_list = isset($post_data['related_list'])?$post_data['related_list']:array();
	    	$this->question_model->set_block_list($id, $block_list, $item_list, $related_list);
        }
		redirect($_SESSION['go_back_page']['url']);
	}

	public function question_edit($id)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_question';
		$_SESSION['left_list_sub_class'] = 'question_list';

		// 權限判斷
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
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/question_edit_check";

		/**
         * 定義狀態參數
         *
         * pic_size : 圖片尺寸
        **/
        $this->data['pic_size'] = $this->data['_pic_size_list']['question_pic'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
		$sql = "SELECT * FROM question_list WHERE id = ? ";
		$filter_data = array($id);
		$result_data = $this->common->select_edit($sql,$filter_data);
		$result_data['period_status'] = $this->question_model->get_period_status($result_data['start_date'], $result_data['end_date']);
		$this->data['form_list'] = $result_data;

		// 定義圖片路徑
        $this->data['form_list']['pic_src'] = ($this->data['form_list']['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['question_pic']}/{$this->data['form_list']['pic']}" : '';

		//-----------------------------------------------------------------------------------------------------------
		/**
		 * 步驟選單
		 */
		$step_list = array(
			1 => array(
				'title' => '問卷資訊',
				'url_link' => "/{$this->data['uri_first']}/question_edit/{$id}",
			),
			2 => array(
				'title' => '設定問卷內容',
				'url_link' => "/{$this->data['uri_first']}/question_edit_block/{$id}",
			),
			3 => array(
				'title' => '預覽問卷表單',
				'url_link' => "/{$this->data['uri_first']}/question_edit_preview/{$id}",
			)
		);
		$this->data['own_step_list'] = $step_list;

		$this->load->view('/cms/question/question_edit.html',$this->data);
	}

	public function question_edit_check()
	{
		$table_name = 'question_list';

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
			'is_serial_number' => ($post_data['is_serial_number'] != '') ? $post_data['is_serial_number'] : 0,
			'sort_id' => $sort_id,
			'status' => ($post_data['status'] != '') ? $post_data['status'] : 0,
			'modify_time' => date('Y-m-d H:i:s'),
			'modifier' => $_SESSION['admin_info']['account']
		);
		$unset_data = array('id','sort','old_sort','sort_value','is_next_step');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 定義舊上傳資料
        $filter_data = array($id);
        $old_file = $this->common->get_data_f1('pic',$table_name,'id = ? ',$filter_data);
        $ori_file_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$old_file}";

        // 記錄上傳資料
        $files_elem_name = 'pic';                                       //上傳元素名稱
        $files_tmp_name = $_FILES["pic"]["tmp_name"];                   //上傳檔案暫存檔名

        /** 定義上傳設定
		 * upload_path: 上傳路徑
		 * file_name: 定義檔案名稱
		 * allowed_types: 允許上傳檔類型
		 * max_size: 檔案大小限制
		 *
		**/
		$upload_config = array(
			'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
			'file_name' => 'question_'.date("YmdHis".rand(1,999999)),
			'allowed_types' => 'jpg|jpeg|png',
			'max_size' => '102400000',
		);

        $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$ori_file_path,1);

        // 有上傳圖片才做圖片處理
        if($result_data != '') {
        	// 取得圖片寬高設定
        	$size_name = $this->data['_phrase']['pic_size_list']['question_pic'];
        	$event_pic_data = muki_getPicSize($size_name);

        	$input_data['pic'] = $result_data['file_name'];

        	// 刪除舊縮圖
	        muki_file_del("./assets/uploads/{$size_name}/{$old_file}");

	        // 做縮圖
	        muki_ImageResize('assets/uploads/ori/'.$result_data['file_name'], "assets/uploads/{$size_name}/".$result_data['file_name'], $event_pic_data['width'], $event_pic_data['height'], 80);
        }

		// 修改資料
		$data = array(
			'filed_data' => $input_data,
			'cond' => array('id' => $id)
		);

		$this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

		if($post_data['is_next_step'] == 1){
			redirect("/{$this->data['uri_first']}/question_edit_block/{$id}");
		}
		else{
			redirect("/{$this->data['uri_first']}/question_list");
		}
	}

	public function question_edit_block($id)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_question';
		$_SESSION['left_list_sub_class'] = 'question_list';

		// 權限判斷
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
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/question_edit_block_check";

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $this->data['question_id'] = $id;
        $this->data['is_serial_number'] = $is_serial_number = $this->common->get_data_f1('is_serial_number','question_list',"id='{$id}'");

        //取得問卷內容
        $block_list = $this->question_model->get_question_block_list($id);
		if (version_compare(phpversion(), '5.4.0', '>=')) {
            $block_json = json_encode($block_list,JSON_UNESCAPED_UNICODE);
        } else {
            $block_json = json_encode($block_list);
        }
		$this->data['block_json'] = $block_json;

		//-----------------------------------------------------------------------------------------------------------
		/**
		 * 步驟選單
		 */
		$step_list = array(
			1 => array(
				'title' => '問卷資訊',
				'url_link' => "/{$this->data['uri_first']}/question_edit/{$id}",
			),
			2 => array(
				'title' => '設定問卷內容',
				'url_link' => "/{$this->data['uri_first']}/question_edit_block/{$id}",
			),
			3 => array(
				'title' => '預覽問卷表單',
				'url_link' => "/{$this->data['uri_first']}/question_edit_preview/{$id}",
			)
		);
		$this->data['own_step_list'] = $step_list;

		$this->load->view('/cms/question/question_edit_block.html',$this->data);
	}

	public function question_edit_preview($id)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_question';
		$_SESSION['left_list_sub_class'] = 'question_list';

		// 權限判斷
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
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/question_edit_block_check";

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $this->data['question_id'] = $id;
        $this->data['is_serial_number'] = $is_serial_number = $this->common->get_data_f1('is_serial_number','question_list',"id='{$id}'");

        //取得問卷內容
        $block_list = $this->question_model->get_question_block_list($id);
		if (version_compare(phpversion(), '5.4.0', '>=')) {
            $block_json = json_encode($block_list,JSON_UNESCAPED_UNICODE);
        } else {
            $block_json = json_encode($block_list);
        }
		$this->data['block_json'] = $block_json;

		//-----------------------------------------------------------------------------------------------------------
		/**
		 * 步驟選單
		 */
		$step_list = array(
			1 => array(
				'title' => '問卷資訊',
				'url_link' => "/{$this->data['uri_first']}/question_edit/{$id}",
			),
			2 => array(
				'title' => '設定問卷內容',
				'url_link' => "/{$this->data['uri_first']}/question_edit_block/{$id}",
			),
			3 => array(
				'title' => '預覽問卷表單',
				'url_link' => "/{$this->data['uri_first']}/question_edit_preview/{$id}",
			)
		);
		$this->data['own_step_list'] = $step_list;

		$this->load->view('/cms/question/question_edit_preview.html',$this->data);
	}

	public function question_edit_block_check()
	{
		$table_name = 'question_list';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		// 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

		// 整理輸入資料
		$id = $post_data['id'];
		$append_data = array(
			'modify_time' => date('Y-m-d H:i:s'),
			'modifier' => $_SESSION['admin_info']['account']
		);
		$unset_data = array('id','block_list','item_list','related_list');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

		// 修改資料
		$data = array(
			'filed_data' => $input_data,
			'cond' => array('id' => $id)
		);

		$this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

		$block_list = isset($post_data['block_list'])?$post_data['block_list']:array();
		$item_list = isset($post_data['item_list'])?$post_data['item_list']:array();
		$related_list = isset($post_data['related_list'])?$post_data['related_list']:array();
    	$this->question_model->set_block_list($id, $block_list, $item_list, $related_list);

		redirect("/{$this->data['uri_first']}/question_list");
	}

	public function question_del($id)
	{
		$table_name = 'question_list';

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

			// 資料刪除
			$this->common->command('delete',$table_name,$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})",'resort',array($table_name)));
        }

		redirect($_SESSION['go_back_page']['url']);
	}

	// 多選刪除處理
    public function question_multiple_del($page_name)
    {
    	// 取得勾選選項記錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->question_del($delete_data);

            // 清空該頁面勾選選項記錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

//複製問卷-----------------------------------------------------------------------------------------------------------

	public function question_copy($id)
	{
		// 讀取陣列輔助函數
        $this->load->helper('array');

        /**
         * 定義要複製的資料表
         *
         * question_list : 問卷資料表
         * question_block : 問卷 - 區塊資料表
         * question_block_item : 問卷 - 區塊項目資料表
         * question_block_related : 問卷 - 項目關聯區塊資料表
         *
        **/
        $copy_tables = array(
            'question_list', 'question_block'
        );

        // 預設新問卷ID為0
        $new_question_id = 0;
        $new_block_id = 0;
        $block_list = array();

        // 開啟資料庫交易
        $this->db->trans_start();

        // 處理每個複製資料表資料
        foreach ($copy_tables as $tables_key => $table_name) {
            $filed_data = array();
            $where = '';
            $filter_data = array();

            // 如果資料表為問卷主表就搜尋ID，反之搜尋求職者履歷ID
            if($table_name == 'question_list') {
                $where.= 'AND id = ? ';
                $filter_data[] = $id;
            } else {
                $where.= 'AND question_id = ? ';
                $filter_data[] = $id;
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
            	if($table_name == 'question_block'){
            		foreach ($res['result_data'] as $key => $value) {
            			$old_block_id = $value['id'];

            			// 紀錄資料
	                    $filed_data = $value;

	                    // 如果存在ID欄位，刪除其ID欄位
	                    if(isset($filed_data['id'])) {
	                        unset($filed_data['id']);
	                    }

	                    // 存在問卷ID，就將新的問卷ID帶過去
	                    if(isset($filed_data['question_id'])) {
	                        $filed_data['question_id'] = $new_question_id;
	                    }

	                    // 存在建立時間，就將現在時間帶入
	                    if(isset($filed_data['create_time'])) {
	                        $filed_data['create_time'] = date('Y-m-d H:i:s');
	                    }

	                    // 存在修改時間，就將現在時間帶入
	                    if(isset($filed_data['modify_time'])) {
	                        $filed_data['modify_time'] = date('Y-m-d H:i:s');
	                    }

	                    // 整理複製資料
		                $copy_data = array(
		                    'filed_data' => $filed_data,
		                    'cond' => array()
		                );

		                $insert_res = $this->common->command('insert', $table_name, $copy_data);

	                    $new_block_id = $insert_res['value'];

	                    $block_list[$old_block_id] = array(
	                    	'old' => $old_block_id,
	                    	'new' => $new_block_id,
	                    );
            		}
            	}
            	else{
	                // 根據資料筆數整理欄位資料
	                if($res['num_rows'] == 1) {
	                    // 紀錄資料
	                    $filed_data = $res['result_data'][0];

	                    // 如果存在ID欄位，刪除其ID欄位
	                    if(isset($filed_data['id'])) {
	                        unset($filed_data['id']);
	                    }

	                    // 存在問卷ID，就將新的問卷ID帶過去
	                    if(isset($filed_data['question_id'])) {
	                        $filed_data['question_id'] = $new_question_id;
	                    }

	                    // 存在建立時間，就將現在時間帶入
	                    if(isset($filed_data['create_time'])) {
	                        $filed_data['create_time'] = date('Y-m-d H:i:s');
	                    }

	                    // 存在修改時間，就將現在時間帶入
	                    if(isset($filed_data['modify_time'])) {
	                        $filed_data['modify_time'] = date('Y-m-d H:i:s');
	                    }
	                } else {
	                    // 紀錄資料
	                    $filed_data = $res['result_data'];

	                    foreach ($filed_data as $filed_key => $filed_value) {
	                        // 如果存在ID欄位，刪除其ID欄位
	                        if(isset($filed_value['id'])) {
	                            unset($filed_value['id']);
	                        }

	                        // 存在問卷ID，就將新的問卷ID帶過去
		                    if(isset($filed_value['question_id'])) {
		                        $filed_value['question_id'] = $new_question_id;
		                    }

	                        // 存在建立時間，就將現在時間帶入
	                        if(isset($filed_value['create_time'])) {
	                            $filed_value['create_time'] = date('Y-m-d H:i:s');
	                        }

	                        // 存在修改時間，就將現在時間帶入
	                        if(isset($filed_value['modify_time'])) {
	                            $filed_value['modify_time'] = date('Y-m-d H:i:s');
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

	                // 如果處理的為問卷主表，紀錄新的問卷主表ID
	                if($table_name == 'question_list') {
	                    $new_question_id = $insert_res['value'];
	                }
	            }
            }
        }

        if(count($block_list) > 0){
        	$block_ids = '';
        	foreach ($block_list as $key => $value) {
        		$block_ids.=($block_ids != ''?',':'').$value['old'];
        	}

        	$question_block_related_list = array();
        	$sql = "SELECT * FROM question_block_related WHERE question_id = '{$id}' AND block_id IN ({$block_ids}) ";
        	$res = $this->common->get_data($sql);
        	if($res['num_rows'] > 0){
        		foreach ($res['result_data'] as $key => $value) {
        			$question_block_related_list[$value['block_id']][$value['block_item_id']] = $value;
        		}
        	}

        	$sql = "SELECT * FROM question_block_item WHERE block_id IN ({$block_ids}) AND status >= 0 ";
        	$res = $this->common->get_data($sql);
        	if($res['num_rows'] > 0){
        		foreach ($res['result_data'] as $key => $value) {
        			$old_block_id = $value['block_id'];
        			$old_block_item_id = $value['id'];
        			$new_block_id = $block_list[$value['block_id']]['new'];

        			// 紀錄資料
                    $filed_data = $value;

                    // 如果存在ID欄位，刪除其ID欄位
                    if(isset($filed_data['id'])) {
                        unset($filed_data['id']);
                    }

                    // 存在問卷ID，就將新的問卷ID帶過去
                    if(isset($filed_data['question_id'])) {
                        $filed_data['question_id'] = $new_question_id;
                    }
                    if(isset($filed_data['block_id'])) {
                        $filed_data['block_id'] = $new_block_id;
                    }

                    // 存在建立時間，就將現在時間帶入
                    if(isset($filed_data['create_time'])) {
                        $filed_data['create_time'] = date('Y-m-d H:i:s');
                    }

                    // 存在修改時間，就將現在時間帶入
                    if(isset($filed_data['modify_time'])) {
                        $filed_data['modify_time'] = date('Y-m-d H:i:s');
                    }

                    // 整理複製資料
	                $copy_data = array(
	                    'filed_data' => $filed_data,
	                    'cond' => array()
	                );

	                $insert_res = $this->common->command('insert', 'question_block_item', $copy_data);

                    $new_block_item_id = $insert_res['value'];

                    if(isset($question_block_related_list[$old_block_id])){
                    	if(isset($question_block_related_list[$old_block_id][$old_block_item_id])){
                    		$data = $question_block_related_list[$old_block_id][$old_block_item_id];
                    		$data['question_id'] = $new_question_id;
                    		$data['block_id'] = $new_block_id;
                    		$data['block_item_id'] = $new_block_item_id;

                    		$insert_data = array(
                    			'filed_data' => $data,
                    			'cond' => array()
                    		);
                    		$this->common->command('insert', 'question_block_related', $insert_data);
                    	}
                    }
        		}
        	}
        }

        // 執行資料庫交易
        $this->db->trans_complete();

        if($this->db->trans_status()) {
            $res = array(
                'result' => $this->db->trans_status(),
                'message' => '複製資料成功',
                'question_id' => $new_question_id
            );
        } else {
            $res = array(
                'result' => $this->db->trans_status(),
                'message' => '複製資料失敗'
            );
        }

        return $res;
	}

//問卷回覆統計列表-----------------------------------------------------------------------------------------------------------

	public function question_reply_list($question_id,$page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_question';
		$_SESSION['left_list_sub_class'] = 'question_list';

		//權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 取得選單名稱
        $filter_data = array($question_id);
        $menu_topic = $this->common->get_data_f1('topic','question_list','id = ?',$filter_data);

		// 取得勾選選項記錄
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
		**/
		$this->data['own_pages_title'] = "問卷 ({$menu_topic})";
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$question_id}";
		$this->data['add_pages_url'] = '';
        $this->data['multiple_del_pages_url'] = '';
        $this->data['export_pages_url'] = '';//"/{$this->data['uri_first']}/question_reply_export/{$question_id}";
		$this->data['ajax_table_name'] = "question_reply";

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

        //回覆
        $tmp_list = array();
        $reply_list = array();
        $sql = "SELECT * FROM question_reply WHERE question_id = '{$question_id}' AND status = '1' ORDER BY id ASC ";
		$res = $this->common->get_data($sql);
		if($res['num_rows'] > 0){
			foreach ($res['result_data'] as $key => $value) {
				$tmp_list[$value['serial_number']] = $value['member_id'];

				//多行文字
				if($value['block_type'] == 'textarea'){
					$value['answer'] = urlencode(nl2br($value['answer']));
				}

				//項目排序 選擇順位
				$value['reply_item_sort_id'] = 0;

				//「其他」文字方塊
				$value['is_other'] = 0;

				$reply_list[$value['question_block_id']][$value['serial_number']][$value['id']] = $value;
			}
		}
		$this->data['reply_total'] = count($tmp_list);

		$count_list = array('member'=>array(),'visitor'=>array());
		foreach ($tmp_list as $key => $value) {
			if($value == 0){
				$count_list['visitor'][$key] = $value;
			}
			else{
				$count_list['member'][$key] = $value;
			}
		}
		$this->data['member_total'] = count($count_list['member']);
		$this->data['view_member_url'] = "/{$this->data['uri_first']}/question_member_logs/{$question_id}";
		$this->data['visitor_total'] = count($count_list['visitor']);

        //區塊
        $block_ids = '';
		$block_list = array();
		$sql = "SELECT * FROM question_block WHERE question_id = '{$question_id}' AND block_type != 'topic' AND block_type != 'hr' AND status = '1' ORDER BY sort_id ASC ";
		$res = $this->common->get_data($sql);
		if($res['num_rows'] > 0){
			foreach ($res['result_data'] as $key => $value) {
				$value['block_description'] = urlencode(str_replace('\n','', $value['block_description']));

				$value['item_list'] = array();
				$value['reply_list'] = array();

				$block_list[$value['id']] = $value;
				$block_ids .= ($block_ids != ''?',':'').$value['id'];
			}
		}

		if($block_ids != ''){
			//選項
			$item_list = array();
			$sql = "SELECT * FROM question_block_item WHERE block_id IN ({$block_ids}) AND status = '1' ORDER BY sort_id ASC ";
			$res = $this->common->get_data($sql);
			if($res['num_rows'] > 0){
				foreach ($res['result_data'] as $key => $value) {
					$item_list[$value['block_id']][$value['id']] = $value;
				}
			}

			foreach ($block_list as $key => $value) {
				if(isset($item_list[$value['id']])){
					$value['item_list'] = $item_list[$value['id']];
				}

				if(isset($reply_list[$value['id']])){
					$reply_sort_id = 0;
					foreach ($reply_list[$value['id']] as $key1 => $val1) {
						$reply_item_sort_id = 0;
						foreach ($val1 as $key2 => $val2) {
							//項目排序 選擇順位
							$val2['reply_item_sort_id'] = $reply_item_sort_id + 1;

							//「其他」文字方塊
							$val2['is_other'] = isset($item_list[$value['id']][$val2['question_block_item_id']])?$item_list[$value['id']][$val2['question_block_item_id']]['is_other']:0;

							if($val2['block_type'] == 'checkbox'){
								$val2['answer'] = json_decode($val2['answer'], true);
							}
							else if($val2['block_type'] == 'address'){
								$val2['answer'] = json_decode($val2['answer'], true);
							}

							$value['reply_list'][$reply_sort_id][$key2] = $val2;
							$reply_item_sort_id++;
						}
						$reply_sort_id++;
					}
				}

				$block_list[$key] = $value;
			}
		}

		$main_list = array();
		foreach ($block_list as $key1 => $val1) {
			$val1['sub_list'] = array();
			foreach ($val1['item_list'] as $key2 => $val2) {
				$val2['answer_sum'] = 0; //總和數
				$val2['answer_average'] = 0; //平均數
				$val2['answer_median'] = 0; //中位數
				$val2['answer_mode'] = 0; //眾數
				$mode = array();

				$val2['item_count'] = 0;
				$val2['item_total'] = 0;
				foreach ($val1['reply_list'] as $key3 => $val3) {
					foreach ($val3 as $key4 => $val4) {
						if($val1['block_type'] == 'slider' || $val1['block_type'] == 'star'){
							$val2['answer_sum'] += $val4['answer'];
							$mode[] = $val4['answer'];
						}
						else if($val1['block_type'] == 'checkbox'){
							if(array_key_exists($val2['id'], $val4['answer'])){
								$val2['item_count']++;
							}
						}

						if($val2['id'] == $val4['question_block_item_id']){
							$val2['item_count']++;
						}
						$val2['item_total']++;
					}
				}
				$val2['percentage'] = $val2['item_total'] > 0 ? $val2['item_count'] / $val2['item_total'] * 100: 0;

				if($val1['block_type'] == 'slider' || $val1['block_type'] == 'star'){
					//計算平均數
					$val2['answer_average'] = $val2['answer_sum'] > 0 ? $val2['answer_sum'] / count($val1['reply_list']) : 0;

					//計算中位數
					if(count($val1['reply_list']) % 2 == 0){
						$median_list1 = isset($val1['reply_list'][count($val1['reply_list']) / 2])?$val1['reply_list'][count($val1['reply_list']) / 2]:array();
						$median_list2 = isset($val1['reply_list'][count($val1['reply_list']) / 2 - 1])?$val1['reply_list'][count($val1['reply_list']) / 2 - 1]:array();
						$median1 = 0;
						$median2 = 0;
						foreach ($median_list1 as $key3 => $val3) {
							$median1 = $val3['answer'];
						}
						foreach ($median_list2 as $key3 => $val3) {
							$median2 = $val3['answer'];
						}
						$val2['answer_median'] = ($median1 + $median2) / 2;
					}
					else{
						$median_list = $val1['reply_list'][(count($val1['reply_list']) - 1) / 2];
						$median = 0;
						foreach ($median_list as $key3 => $val3) {
							$median = $val3['answer'];
						}
						$val2['answer_median'] = $median;
					}

					//計算眾數
					$answer_mode = '無眾數';
					if(count($mode) > 0){
						if(max(array_count_values($mode)) > 1){
							$answer_mode = array();
							foreach ($mode as $key3 => $val3) {
								if($val3 == max(array_count_values($mode))){
									$answer_mode[] = $key3;
								}
							}
						}
					}
					$val2['answer_mode'] = $answer_mode;
				}

				$val1['sub_list'][$val1['sort_id'].'_'.$val2['sort_id']] = $val2;
			}
			unset($val1['item_list']);
			$main_list[$val1['sort_id']] = $val1;
		}

		$this->data['block_list'] = $main_list;
		if (version_compare(phpversion(), '5.4.0', '>=')) {
            $main_json = json_encode($main_list,JSON_UNESCAPED_UNICODE);
        } else {
            $main_json = json_encode($main_list);
        }
		$this->data['block_json'] = $main_json;

		$this->load->view('/cms/question/question_reply_list.html',$this->data);
	}

	public function question_member_logs($question_id)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_question';
		$_SESSION['left_list_sub_class'] = 'question_list';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

		// 顯示資料
		$list = array();
		$sql = "SELECT reply.*
				FROM question_reply AS reply
				WHERE reply.question_id = '{$question_id}' AND reply.status = '1' AND reply.member_id != '0'
				ORDER BY reply.id ASC ";
		$res = $this->common->get_data($sql);
		if($res['num_rows'] > 0){
			foreach ($res['result_data'] as $key => $value) {
				$list[$value['serial_number']] = $value;
			}
		}

		// 整理資料
		$this->data['form_list'] = $list;
		$result = '※ 作答會員資訊：<br><br>';
		$result .= '<table width="100%">';
			$result .= '<thead>';
				$result .= '<tr>';
					$result .= '<th></th>';
				$result .= '</tr>';
			$result .= '</thead>';
			$result .= '<tbody>';
			foreach ($list as $key => $value) {
				$result .= '<tr>';
					$result .= '<td></td>';
				$result .= '</tr>';
			}
			$result .= '</tbody>';
		$result .= '</table>';

		echo $result;
	}

	// 匯出結果報表
	public function question_reply_export($question_id)
	{
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_question';
        $_SESSION['left_list_sub_class'] = 'question_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 定義搜尋頁面值
        $search_pages = 'question_list';

        // 定義檔案名稱
        $files_name = '問卷統計報表';

        // 定義欄位資料
        $column_label = array(
            array('topic' => '員工姓名', 'width' => 10),
            array('topic' => '性別', 'width' => 5),
            array('topic' => '手機', 'width' => 15),
            array('topic' => '工號', 'width' => 15),
            array('topic' => '分機', 'width' => 10),
            array('topic' => '廠別', 'width' => 20),
            array('topic' => '信箱', 'width' => 30),
            array('topic' => '報名時間', 'width' => 20),
        );
        if($question_id != 0){
			$question_column_list = $this->question_model->get_question_column_label($question_id);
			$column_label = array_merge($column_label, $question_column_list);
		}

        // 定義EXCEL初始化
        $config = array(
            'file_name' => $files_name,
            'Creator' => $_SESSION['admin_info']['account'],
            'LastModifiedBy' => $_SESSION['admin_info']['account'],
            'Title' => $files_name,
            'Subject' => '',
            'Description' => '',
            'Keywords' => '',
            'Category' => ''
        );

        $this->load->library('excel',$config);
        $this->excel->getDefaultStyle()->getFont()->setName('微軟正黑體')->setSize(12);   // 預設字型
        $this->excel->getDefaultStyle()->getNumberFormat()->setFormatCode(PHPExcel_Style_NumberFormat::FORMAT_TEXT);    // 全部儲存格：文字

        // 設置當前工作表資訊 (自定義函式)
        $sheet = $this->excel->setWorkSheet(0,$files_name);

        // 設置工作表欄位標頭 (自定義函式)
        $this->excel->setSheetColumnHeader($column_label);

        $staff_set_data = array();
		// 查詢資料
		$sql = "SELECT *
                FROM staff_select_set
                WHERE status = 1 ORDER BY sort_id asc";
		$filter_data = array();
		$res = $this->common->get_data($sql,$filter_data);

		if ($res['num_rows'] > 0) {
			foreach ($res['result_data'] as $key => $value) {
				$staff_set_data[$value['code']][$value['id']] = $value;
			}
		}

    	/**
		 * 定義狀態參數
		 *
		 * gender_label : 定義處理性別
		 * qualified_label : 定義處理正取/備取
		**/
        $this->data['gender_label'] = array(''=>'全部')+$this->data['_phrase']['gender'];
        //廠別下拉
		$factory_list = array();
		if(isset($staff_set_data['factory'])){
			foreach ($staff_set_data['factory'] as $key => $value) {
				$factory_list[$value['id']] = $value;
			}
		}
		$this->data['factory_label'] = $factory_list;

        // 定義資料庫搜尋
        $sql = "SELECT application.*
        		FROM staff_list AS application
        		INNER JOIN question_reply AS question_reply ON question_reply.member_id = application.id
        		WHERE question_reply.question_id = ? ";

        $filter_data = array($question_id);

        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($search_pages);

        // 存在要匯出的多選資料，就會出這些資料，反之依照搜尋結果匯出
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $ids[] = $key;
            }

            $sql.= "AND question_reply.id IN ? ";
            $filter_data[] = $ids;
        } else if(isset($_SESSION['cms_search_data'])) {
            // 定義搜尋陣列
            $search_data = json_decode($_SESSION['cms_search_data'],TRUE);
            $search_data = $search_data[$search_pages];
        }

        $sql.= "GROUP BY application.id ORDER BY question_reply.create_time ASC ";

        // 取得資料
        $res = $this->common->get_data($sql,$filter_data);

        if($res['num_rows'] > 0) {
            // 整理資料
            $export_list = array();
            $ids = '';
            foreach ($res['result_data'] as $key => $value) {
                //性別
	            $value['gender_str'] = $this->data['gender_label'][$value['gender']];

	            //廠別
            	$value['factory_str'] = $value['factory']!=''?$this->data['factory_label'][$value['factory']]['select_item']:'';

                //整理匯出內容
                $export_info = array(
					'員工姓名' => $value['staff_name'],
					'性別'   => $value['gender_str'],
					'手機'   => $value['mobile'],
					'工號'   => $value['job_num'],
					'分機'   => $value['extension'],
					'廠別'   => $value['factory_str'],
					'信箱'   => $value['email'],
					'填寫時間' => $value['create_time'],
                );

                $export_list[$value['id']] = $export_info;
                $ids.=($ids != ''?',':'').$value['id'];
            }

            //處理表單內容
			if($ids != ''){
				$reply_list = $this->question_model->get_question_reply_export_data($question_id, $ids);
				foreach ($export_list as $key => $value) {
					if(isset($reply_list[$key])){
						$export_list[$key] = array_merge($export_list[$key], $reply_list[$key]);
					}
				}
			}

            // 設置工作表內容 (自定義函式)
            $this->excel->setSheetColumnBody($export_list);

            // 下載檔案 (自定義函式)
            $this->excel->create_file('xlsx');
        } else {
            $_SESSION['SYSTEM_CODE'] = 0;
            $_SESSION['SYSTEM_MESSAGE'] = "查無相關資料";

            $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));     //設定一次性SESSION
            redirect($_SESSION['go_back_page']['url']);
        }
	}

}