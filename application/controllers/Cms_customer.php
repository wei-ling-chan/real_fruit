<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_customer extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();
        $this->data['admin_info']=$_SESSION['admin_info'];
        $this->data['customer_source'] = $this->data['_phrase']['customer_source'];
        $this->data['customer_level'] = $this->data['_phrase']['customer_level'];
        $this->data['customer_want_product'] = $this->data['_phrase']['customer_want_product'];
        $this->data['customer_contact_status'] = $this->data['_phrase']['customer_contact_status'];
        $this->data['customer_visit_status'] = $this->data['_phrase']['customer_visit_status'];
        $this->data['customer_price_status'] = $this->data['_phrase']['customer_price_status'];

		// 驗證是否有登入
		$this->is_login('cms/login');
	}
	/*
	*客戶列表
	*/
	public function customer_list($page=1){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_customer';
        $_SESSION['left_list_sub_class'] = 'customer_list';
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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/customer_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/admin_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "customer_user";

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
		
		// $id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
		// if ($id_array){
		// 	$ids=implode(",",$id_array);
		// }else{
		// 	echo "ID ERROR";
		// 	exit();
		// }
        // 定義資料庫搜尋
        $sql = "SELECT *
        	   FROM customer
        	   "; // WHERE customer_admin_id in (".$ids.")

        $filter_data = array();

        
        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (customer_name like ? OR customer_phone like ?)";
            $keyword_data = array(
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%"
            );
            $filter_data = array_merge($filter_data,$keyword_data);
        }
        
        $sql.= "ORDER BY id DESC ";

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
        foreach ($this->data['table_list'] as $key => $value) {
            // 定義狀態
            // $value['source'] = $this->data['_phrase']['customer_source'][$value['customer_source']];
            // $value['level'] = $this->data['_phrase']['customer_level'][$value['customer_level']];
            // $value['admin_name'] = $this->cms_admin->get_name($value["customer_admin_id"]);
			//統計數量
			// $sql="select count(*) as count_id from customer_visit where customer_id=".$value["id"];
			// $temp=$this->common->get_data($sql);
			// $value["visit_count"]=$temp["result_data"][0]["count_id"];
			// $sql="select count(*) as count_id from customer_contact where customer_id=".$value["id"];
			// $temp=$this->common->get_data($sql);
			// $value["contact_count"]=$temp["result_data"][0]["count_id"];
			// $sql="select count(*) as count_id from customer_quoted_price where customer_id=".$value["id"];
			// $temp=$this->common->get_data($sql);
			// $value["price_count"]=$temp["result_data"][0]["count_id"];
			$sql="select count(*) as count_id from customer_case where customer_id=".$value["id"];
			$temp=$this->common->get_data($sql);
			$value["case_count"]=$temp["result_data"][0]["count_id"];

            // 定義每筆資料的操作連結
            $value['edit_url'] =  "/{$this->data['uri_first']}/customer_edit/{$value['id']}";
            $value['del_url'] =  "/{$this->data['uri_first']}/customer_del/{$value['id']}";
            // $value['detail_url'] =  "/{$this->data['uri_first']}/customer_detail/{$value['id']}";
            // $value['contact_url'] =  "/{$this->data['uri_first']}/contact_add/{$value['id']}";
            // $value['visit_url'] =  "/{$this->data['uri_first']}/visit_add/{$value['id']}";
            // $value['price_url'] =  "/{$this->data['uri_first']}/price_add/{$value['id']}";

            // 線上挑片
            $value['case_list_url'] =  "/{$this->data['uri_first']}/case_list/{$value['id']}";
            $value['case_add_url'] =  "/{$this->data['uri_first']}/case_add/{$value['id']}";

            // 電子喜帖
            $value['wedding_list_url'] =  "/{$this->data['uri_first']}/wedding_list/{$value['id']}";
            $value['wedding_add_url'] =  "/{$this->data['uri_first']}/wedding_add/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }
        $this->load->view('/cms/customer/customer_list.html',$this->data);
	}
	/*
	* 案例列表 ============== START =============================
	*/
	public function case_list($customer_id='',$page=1){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_customer';
        $_SESSION['left_list_sub_class'] = 'case_list';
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
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$customer_id}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/case_add/{$customer_id}";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/admin_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "customer_user";
		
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
		
		// $id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
		// if ($id_array){
		// 	$ids=implode(",",$id_array);
		// }else{
		// 	echo "ID ERROR";
		// 	exit();
		// }
        // 定義資料庫搜尋
        $sql = "SELECT a.*,b.customer_name
        	   FROM customer_case a left join customer b on a.customer_id=b.id
        	   WHERE 1=1 ";

        $filter_data = array();

        if($customer_id != "") {
            $sql.= "AND (a.customer_id = ? )";
            $filter_data[] = $customer_id;
        }
        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (a.case_title like ? OR b.customer_name like ?)";
            $keyword_data = array(
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%"
            );
            $filter_data = array_merge($filter_data,$keyword_data);
        }
        
        $sql.= "ORDER BY a.id DESC ";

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
            // 定義狀態
            $value['status_name'] = $this->data['_phrase']['customer_case_status'][$value['status']];

            // 定義每筆資料的操作連結
            $value['edit_url'] =  "/{$this->data['uri_first']}/case_edit/{$value['id']}";
            $value['del_url'] =  "/{$this->data['uri_first']}/case_del/{$value['id']}";
            $value['detail_url'] =  "/{$this->data['uri_first']}/case_detail/{$value['id']}";
            $value['front_url'] =  "/{$this->data['uri_first']}/front_redirect/case/{$value['customer_id']}/{$value['id']}";

            $this->data['table_list'][$key] = $value;
            
            // 定義案例圖存檔路徑
            $save_path = ".{$this->data['_upload_path']}/customer_case/{$value['id']}";

            // 判斷資料夾是否存在，不存在就建立
            $this->load->helper('file');
            muki_produced_dir($save_path);

        }
        $this->load->view('/cms/customer/case_list.html',$this->data);
	}
	/*
	*添加案例
	*/
	public function case_add($id=""){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_customer';
        $_SESSION['left_list_sub_class'] = 'case_list';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);
        $this->data['own_pages_title'] = "新增攝影案例";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/case_add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
		// $id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
		// if ($id_array){
		// 	$ids=implode(",",$id_array);
		// }else{
		// 	echo "ID ERROR";
		// 	exit();
		// }
        
        // 定義案例圖存檔路徑
        $save_path = ".{$this->data['_upload_path']}/customer_case/{$id}";

        // 判斷資料夾是否存在，不存在就建立
        $this->load->helper('file');
        muki_produced_dir($save_path);


		if ($id){
			$this->data['customer_id']=$id;
		}else{
			$this->data['customer_id']=0;
		}
		$sql = "SELECT id,customer_name from customer "; //where customer_admin_id in (".$ids.")
		$return_data = $this->common->get_data($sql);
		$this->data['customer_list'] = $return_data['result_data'];
		$this->data['status_label'] = $this->data['_phrase']['customer_case_status'];
        $this->load->view('/cms/customer/case_add.html',$this->data);
	}
	/*
	*案例存貯
	*/
	public function case_add_check(){
		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $unset_data = array('auth', 'ci_csrf_token');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );
        $res = $this->common->command('insert','customer_case',$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));
		$_SESSION['CMS_MESSAGE'] = '新增成功';

        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');
        redirect($_SESSION['go_back_page']['url']);
	}
	/*
	*編輯案例
	*/
	public function case_edit($id){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_customer';
        $_SESSION['left_list_sub_class'] = 'case_list';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];
		//定義自身頁面標題
        $this->data['own_pages_title'] = "修改案件";                                                               
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/case_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM customer_case WHERE id = ? ";
        $filter_data = array($id);

        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;
		// muki_printr($this->data['form_list']);exit;

        // $id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
		// if ($id_array){
		// 	$ids=implode(",",$id_array);
		// }else{
		// 	echo "ID ERROR";
		// 	exit();
		// }
		// if ($id){
		// 	$this->data['customer_id']=$id;
		// }else{
		// 	$this->data['customer_id']=0;
		// }
		$sql = "SELECT id,customer_name from customer where id= {$this->data['form_list']['customer_id']}"; //customer_admin_id in (".$ids.")

		$return_data = $this->common->get_data($sql);
		$this->data['customer_list'] = $return_data['result_data'];
		$this->data['status_label'] = $this->data['_phrase']['customer_case_status'];
		
        $this->load->view('/cms/customer/case_edit.html',$this->data);
	}
	/*
	*案例修改保存
	*/
	public function case_edit_check(){
		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];
		$id = $post_data['id'];
       
        $unset_data = array('id','auth', 'ci_csrf_token');
        $append_data = array();
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);
		
        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );
        $res = $this->common->command('update','customer_case',$data,'cms_update_after',array("{$menu_data['short_name']}_ADD","修改{$menu_data['short_topic']} ID: ({$id})"));

        redirect($_SESSION['go_back_page']['url']);
	}
	/*
	*刪除案例
	*/
	public function case_del($id){
		$table_name = 'customer_case';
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

            // 定義刪除檔案路徑
            $del_file_path = "assets/uploads/customer_case/{$value}";

            // 刪除檔案
            if (file_exists($del_file_path)) {
                $this->deleteDirectory($del_file_path);
            }

            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value)
            );
            // 資料刪除
            $this->common->command('delete',$table_name,$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));

        }
        redirect($_SESSION['go_back_page']['url']);
	}


	/*
	*案例详情
	*/
	public function case_detail($id="",$page=1){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_customer';
        $_SESSION['left_list_sub_class'] = 'case_list';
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

        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['is_select_label'] = $this->data['_phrase']['whether'];

        // muki_printr($this->data);exit;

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/case_photo_add/".$id;
        $this->data['ftp_pages_url'] = "/{$this->data['uri_first']}/photo_ftp_update/".$id;

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/admin_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "customer_case_photos";

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
		$info=array();
		$temp=array();
		$temp["url"]="/cms_customer/case_list";
		$temp["name"]="攝影案例列表";
		$info[]=$temp;
		$temp=array();
		$temp["url"]="/cms_customer/case_detail/".$id;
		$temp["name"]="圖片管理";
		$info[]=$temp;
		$_SESSION['history_url']=$info;

        // 取得客戶資訊
		$sql = "SELECT customer.* from customer LEFT JOIN customer_case ON customer.id= customer_case.customer_id where customer_case.id= {$id}"; //customer_admin_id in (".$ids.")
        $res = $this->common->get_data($sql);
        $this->data['customer_info']= $res['num_rows']==1? $res['result_data'][0]: '';

        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','status_sel' => '','is_select_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);
		
        // 定義資料庫搜尋
        $sql = "SELECT * FROM customer_case_photos WHERE case_id= {$id} ";

        $filter_data = array();

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND ({$this->category_trans_table}.category_name LIKE ? ) ";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= "AND customer_case_photos.status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}
		// 定義選擇搜尋
		if($this->data["is_select_sel"] != "") {
			$sql.= "AND customer_case_photos.is_select = ? ";
			$filter_data[] = $this->data["is_select_sel"];
		}

        $sql.= " ORDER BY id DESC ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 100,                               //每頁顯示筆數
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
            // 定義狀態
            $value['status_name'] = $this->data['_phrase']['customer_photo_status'][$value['status']];
            // 定義每筆資料的操作連結
            $value['edit_url'] =  "/{$this->data['uri_first']}/case_photo_edit/{$value['id']}";
            $value['delete_url'] = "/cms_customer/case_photo_delete/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }
        $this->load->view('/cms/customer/case_detail.html',$this->data);
	}
	/*
	*批量新增圖片
	*/
	public function case_photo_add($id=""){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_customer';
        $_SESSION['left_list_sub_class'] = 'customer_list';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);
        $this->data['own_pages_title'] = "批量新增";
        $this->data['save_pages_url'] = "/{$this->data['uri_first']}/photo_save";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/photo_add_check";

        $this->data['ajax_table_name'] = "customer_case_photos";
        $this->data['ajax_sort_cond'] = "case_id = {$id} ";

		// if (!$id){
		// 	echo "ID ERROR";
		// 	exit();
		// }else{
			 $this->data['case_id'] = $id;
		// }
        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
		
        // 取得上傳圖片
        $sql = "SELECT * FROM customer_case_photos where case_id = ? AND `status`>0 ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql, $filter_data);

        foreach($res['result_data'] as $key=> $value){
            $res['result_data'][$key]['del_url'] = "/{$this->data['uri_first']}/case_photo_delete/{$value['id']}";

        }


        $this->data['picture_num'] = $res['num_rows'];
        $this->data['picture_data'] = $res['result_data'];

        $this->load->view('/cms/customer/case_photo_add.html',$this->data);
	}

    public function photo_save() {
        $table_name = 'customer_case_photos';
    
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 記錄上傳資料
        $files_elem_name = 'pic'; // 上傳元素名稱
    
        // 記錄上傳路徑
        $save_path = ".{$this->data['_upload_path']}/customer_case/{$post_data['case_id']}";

        // 定義上傳設定
        $upload_config = array(
            'upload_path' => $save_path,
            'allowed_types' => '*',
            'max_size' => '102400000',
        );

        // 以原始檔案名稱上傳
        $result_data =  yc_files_oriname_upload($files_elem_name,$upload_config);

        foreach ($result_data as $key => $value) {
        	
            $sort_id = $this->sort->sort_add_cond($table_name, 'case_id', $post_data['case_id'], 2, 1);

            // 整理輸入資料
            $append_data = array(
                'url' => "{$this->data['_upload_path']}/customer_case/{$post_data['case_id']}/" . $value['file_name'],
                'file_name' => $value['file_name'],
                'status' => 1,
                'sort_id' => $sort_id++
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
            array("CUSTOMER_PICTURE_ADD","新增攝影案件圖"));
    

    }
    
    public function photo_ftp_update($id) {
        $table_name = 'customer_case_photos';
    
        // 記錄上傳路徑
        $save_path = ".{$this->data['_upload_path']}/customer_case/{$id}";

        $res = $this->db->select('file_name')->from($table_name)->where('case_id',$id)->get()->result_array();
        $files_in_data = array_column($res, 'file_name');


        // 獲取目錄下的所有檔案和目錄
        $files_and_dirs = scandir($save_path);

        // 過濾掉 '.' 和 '..' 以及其他不需要的子目錄
        $current_files = array_filter($files_and_dirs, function($item) use ($save_path) {
            return !is_dir("{$save_path}/{$item}");
        });

        // 1. 刪除資料庫中有但目錄中沒有的檔案紀錄
        foreach ($files_in_data as $file_name) {
            if (!in_array($file_name, $current_files)) {
                // 檔案在資料庫中但不在目錄中，刪除資料庫紀錄
                $this->db->where('case_id', $id)->where('file_name', $file_name)->delete($table_name);
            }
        }
        $current_sort = $this->common->get_data_f1('max(sort_id)',$table_name);

        $input_data= []; 
        $insert_file = '';
        $insert_file_cnt = 0;

        // 2. 新增目錄中有但資料庫中沒有的檔案紀錄
        foreach ($current_files as $file_name) {
            if (!in_array($file_name, $files_in_data)) {
                // 檔案在目錄中但不在資料庫中，新增資料庫紀錄
                $input_data[] = [
                    'case_id' => $id,
                    'file_name' => $file_name,
                    'url' => "{$this->data['_upload_path']}/customer_case/{$id}/" . $file_name,
                    'is_select' => 0,
                    'status' => 1,
                    'sort_id' => $current_sort++
                ];
                $insert_file.= $file_name.'; ';
                $insert_file_cnt++;
            }
        }

        if(!empty($input_data)){
            // 新增資料
            $data = array(
                'filed_data' => $input_data,
                'cond' => array()
            );
            $this->common->command('insert_batch',$table_name,$data,'cms_insert_batch_after',
                array("CUSTOMER_PICTURE_ADD","新增攝影案件圖"));

                $_SESSION['CMS_MESSAGE'] = "已透過FTP新增 {$insert_file_cnt}張 攝影案件圖, 上傳檔案: {$insert_file}";

                //設定一次性SESSION
                $this->session->mark_as_flash('CMS_MESSAGE');
        } else{
            $_SESSION['CMS_MESSAGE'] = '並未找到新增的檔案';

            //設定一次性SESSION
            $this->session->mark_as_flash('CMS_MESSAGE');
        }
                
        redirect(!empty($_SESSION['go_back_page']['url']) ? $_SESSION['go_back_page']['url'] : site_url('cms_customer'));
    }


	public function case_photo_edit($id){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_customer';
        $_SESSION['left_list_sub_class'] = 'case_list';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];
		//定義自身頁面標題
        $this->data['own_pages_title'] = "修改案件";                                                               
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/case_photo_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM customer_case_photos WHERE id = ? ";
        $filter_data = array($id);

        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;
		
		// $id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
		// if ($id_array){
		// 	$ids=implode(",",$id_array);
		// }else{
		// 	echo "ID ERROR";
		// 	exit();
		// }
		// if ($id){
		// 	$this->data['customer_id']=$id;
		// }else{
		// 	$this->data['customer_id']=0;
		// }
		$sql = "SELECT id,customer_name from customer "; // where customer_admin_id in (".$ids.")
		$return_data = $this->common->get_data($sql);
		$this->data['customer_list'] = $return_data['result_data'];
		$this->data['status_label'] = $this->data['_phrase']['customer_photo_status'];
        $this->load->view('/cms/customer/case_photo_edit.html',$this->data);
	}
	public function case_photo_check(){
		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];
		$id = $post_data['id'];
       
        $unset_data = array('id','auth', 'ci_csrf_token');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);
		
        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );
        $res = $this->common->command('update','customer_case_photos',$data,'cms_update_after',array("{$menu_data['short_name']}_ADD","修改{$menu_data['short_topic']} ID: ({$id})"));
        redirect($_SESSION['go_back_page']['url']);
	}
	
	public function case_photo_delete($id){
        		// 定義資料表名稱
		$table_name = 'customer_case_photos';

		if($id == ''){
			redirect(!empty($_SESSION['go_back_page']['url']) ? $_SESSION['go_back_page']['url'] : site_url('cms_customer'));
		}

		// 不是陣列就轉為陣列
        if(!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得要刪除的檔案
		$sql = "SELECT id, case_id, `url` FROM {$table_name} WHERE id IN ? ";
		$filter_data = array($id);
		$res = $this->common->get_data($sql,$filter_data);

		foreach ($res['result_data'] as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value['id'])
            );

            // 定義刪除檔案路徑
            $del_file_path = ltrim($value['url'], '/') ;

            // 刪除檔案
            if (file_exists($del_file_path)) {

                unlink($del_file_path);
            }
            // 資料刪除
            $send_value = array("{$menu_data['short_name']}_PICTURE_DEL","刪除{$menu_data['short_topic']}{$product_step_topic} ID: ({$value['product_id']}) 圖片ID: ({$value['id']})");
            $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
        }
		redirect(!empty($_SESSION['go_back_page']['url']) ? $_SESSION['go_back_page']['url'] : site_url('cms_customer'));
    }

    /*	* 案例列表 ============== END =============================    */

	public function wedding_list($customer_id='',$page=1){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_customer';
        $_SESSION['left_list_sub_class'] = 'wedding_list';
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
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$customer_id}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/wedding_add/{$customer_id}";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/admin_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "customer_user";
		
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
		
		// $id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
		// if ($id_array){
		// 	$ids=implode(",",$id_array);
		// }else{
		// 	echo "ID ERROR";
		// 	exit();
		// }
        // 定義資料庫搜尋
        $sql = "SELECT a.*,b.customer_name
        	   FROM customer_wedding a left join customer b on a.customer_id=b.id
        	   WHERE 1=1 ";

        $filter_data = array();

        if($customer_id != "") {
            $sql.= "AND (a.customer_id = ? )";
            $filter_data[] = $customer_id;
        }
        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND ( b.customer_name like ?)";
            $keyword_data = array(
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%"
            );
            $filter_data = array_merge($filter_data,$keyword_data);
        }
        
        $sql.= "ORDER BY a.id DESC ";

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
            // 定義狀態
            $value['status_name'] = $this->data['_phrase']['customer_case_status'][$value['status']];

            // 定義每筆資料的操作連結
            $value['edit_url'] =  "/{$this->data['uri_first']}/wedding_edit/{$value['id']}";
            $value['del_url'] =  "/{$this->data['uri_first']}/wedding_del/{$value['id']}";
            $value['detail_url'] =  "/{$this->data['uri_first']}/wedding_detail/{$value['id']}";
            $value['front_url'] =  "/{$this->data['uri_first']}/front_redirect/wedding/{$value['customer_id']}/{$value['id']}";

            $this->data['table_list'][$key] = $value;
            
            // 定義案例圖存檔路徑
            $save_path = ".{$this->data['_upload_path']}/wedding/{$value['id']}";

            // 判斷資料夾是否存在，不存在就建立
            $this->load->helper('file');
            muki_produced_dir($save_path);

        }
        $this->load->view('/cms/customer/wedding_list.html',$this->data);
	}
	public function wedding_add($id=""){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_customer';
        $_SESSION['left_list_sub_class'] = 'wedding_list';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);
        $this->data['own_pages_title'] = "新增電子喜帖";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/wedding_add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
		// $id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
		// if ($id_array){
		// 	$ids=implode(",",$id_array);
		// }else{
		// 	echo "ID ERROR";
		// 	exit();
		// }
        
        // 設定預設欄位值
        $this->data['form_list'] = [
            'id' => '', // 留空，讓資料庫自動生成
            'customer_id' => '',
            'bridegroom' => '',
            'bride' => '',
            'restaurant' => '',
            'wedding_time' => '',
            'title' => '',
            'content' => '',
            'restaurant_address' => '',
            'restaurant_iframe' => '',
            'bridegroom_father' => '',
            'bridegroom_mother' => '',
            'wedding_date' => '',
            'title2' => '',
            'content2' => '',
            'bride_father' => '',
            'bride_mother' => '',
            'restaurant_phone' => '',
            'bridegroom_grade' => '',
            'bride_grade' => '',

            'thumb1' => '',
            'thumb2' => '',

            'status' => 1, // 預設啟用
        ];



        // 定義案例圖存檔路徑
        $save_path = ".{$this->data['_upload_path']}/wedding/{$id}";

        // 判斷資料夾是否存在，不存在就建立
        $this->load->helper('file');
        muki_produced_dir($save_path);


		if ($id){
			$this->data['customer_id']=$id;
		}else{
			$this->data['customer_id']=0;
		}
		$sql = "SELECT id,customer_name from customer "; //where customer_admin_id in (".$ids.")
		$return_data = $this->common->get_data($sql);
		$this->data['customer_list'] = $return_data['result_data'];
		$this->data['status_label'] = $this->data['_phrase']['customer_case_status'];
        $this->load->view('/cms/customer/wedding_info.html',$this->data);
	}
	/*
	*案例存貯
	*/
	public function wedding_add_check(){
		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

		//图片库存
		$uploadPath = "assets/uploads/wedding/{$post_data["customer_id"]}/";
        $this->load->helper('file');
        muki_produced_dir(".{$this->data['_upload_path']}/wedding/{$post_data["customer_id"]}");

		if (!empty($_FILES['thumb1']['name'])) {
	        $config['upload_path'] = $uploadPath;
	        $config['allowed_types'] = 'jpg|png|gif|jpeg|bmp';
	        $this->load->library('upload', $config);
	        $this->upload->initialize($config);
	        if ($this->upload->do_upload('thumb1')) {
	            $fileData = $this->upload->data();
	            $post_data["thumb1"]="/assets/uploads/wedding/{$post_data["customer_id"]}/".$fileData['file_name'];
	        }
		}
		if (!empty($_FILES['thumb2']['name'])) {
	        $config['upload_path'] = $uploadPath;
	        $config['allowed_types'] = 'jpg|png|gif|jpeg|bmp';
	        $this->load->library('upload', $config);
	        $this->upload->initialize($config);
	        if ($this->upload->do_upload('thumb2')) {
	            $fileData = $this->upload->data();
	            $post_data["thumb2"]="/assets/uploads/wedding/{$post_data["customer_id"]}/".$fileData['file_name'];
	        }
		}



        $groom_members = [];
		foreach ($post_data['groom_member_title'] as $index => $title) {
			if(empty($title)&& empty($post_data['groom_member_name'][$index])){
				continue;
			}
			$groom_members[] = [
				'title' => $title,
				'name' => $post_data['groom_member_name'][$index]
			];
		}

		// 組合女方成員資料
		$bride_members = [];
		foreach ($post_data['bride_member_title'] as $index => $title) {
			if(empty($title)&& empty($post_data['bride_member_name'][$index])){
				continue;
			}
			$bride_members[] = [
				'title' => $title,
				'name' => $post_data['bride_member_name'][$index]
			];
		}

		// 將資料轉換為 JSON 格式
		$groom_members_json = json_encode($groom_members, JSON_UNESCAPED_UNICODE);
		$bride_members_json = json_encode($bride_members, JSON_UNESCAPED_UNICODE);

        // 整理輸入資料
        $post_data['groom_member'] = !empty($groom_members)? $groom_members_json: '';
        $post_data['bride_member'] = !empty($bride_members)? $bride_members_json: '';
        
        $unset_data = array('auth', 'ci_csrf_token');
        $append_data = array();
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);
        $input_data = $this->cms_common->unset_unused_postcolumn('customer_wedding',$input_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );
        $res = $this->common->command('insert','customer_wedding',$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));
		$_SESSION['CMS_MESSAGE'] = '新增成功';

        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');
        redirect($_SESSION['go_back_page']['url']);
	}
	/*
	*編輯案例
	*/
	public function wedding_edit($id){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_customer';
        $_SESSION['left_list_sub_class'] = 'wedding_list';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];
		//定義自身頁面標題
        $this->data['own_pages_title'] = "修改案件";                                                               
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/wedding_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM customer_wedding WHERE id = ? ";
        $filter_data = array($id);

        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;


        $this->data['form_list']['groom_member'] = json_decode($this->data['form_list']['groom_member'],TRUE);
        $this->data['form_list']['bride_member'] = json_decode($this->data['form_list']['bride_member'],TRUE);

		// muki_printr($this->data['form_list']);exit;

        // $id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
		// if ($id_array){
		// 	$ids=implode(",",$id_array);
		// }else{
		// 	echo "ID ERROR";
		// 	exit();
		// }
		// if ($id){
		// 	$this->data['customer_id']=$id;
		// }else{
		// 	$this->data['customer_id']=0;
		// }
		$sql = "SELECT id,customer_name from customer where id= {$this->data['form_list']['customer_id']}"; //customer_admin_id in (".$ids.")

		$return_data = $this->common->get_data($sql);
		$this->data['customer_list'] = $return_data['result_data'];
		$this->data['status_label'] = $this->data['_phrase']['customer_case_status'];
		
        $this->load->view('/cms/customer/wedding_info.html',$this->data);
	}
	/*
	*案例修改保存
	*/
	public function wedding_edit_check(){
		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];
		$id = $post_data['id'];
       
		//图片库存
		$uploadPath = "assets/uploads/wedding/{$post_data["customer_id"]}/";
        $this->load->helper('file');
        muki_produced_dir(".{$this->data['_upload_path']}/wedding/{$post_data["customer_id"]}");
        
		if (!empty($_FILES['thumb1']['name'])) {
	        $config['upload_path'] = $uploadPath;
	        $config['allowed_types'] = 'jpg|png|gif|jpeg|bmp';
	        $this->load->library('upload', $config);
	        $this->upload->initialize($config);

	        if ($this->upload->do_upload('thumb1')) {
	            $fileData = $this->upload->data();
	            $post_data["thumb1"]="/assets/uploads/wedding/{$post_data["customer_id"]}/".$fileData['file_name'];
	        }
		}
		if (!empty($_FILES['thumb2']['name'])) {
	        $config['upload_path'] = $uploadPath;
	        $config['allowed_types'] = 'jpg|png|gif|jpeg|bmp';
	        $this->load->library('upload', $config);
	        $this->upload->initialize($config);
	        if ($this->upload->do_upload('thumb2')) {
	            $fileData = $this->upload->data();
	            $post_data["thumb2"]="/assets/uploads/wedding/{$post_data["customer_id"]}/".$fileData['file_name'];
	        }
		}
        
        $groom_members = [];
		foreach ($post_data['groom_member_title'] as $index => $title) {
			if(empty($title)&& empty($post_data['groom_member_name'][$index])){
				continue;
			}
			$groom_members[] = [
				'title' => $title,
				'name' => $post_data['groom_member_name'][$index]
			];
		}

		// 組合女方成員資料
		$bride_members = [];
		foreach ($post_data['bride_member_title'] as $index => $title) {
			if(empty($title)&& empty($post_data['bride_member_name'][$index])){
				continue;
			}
			$bride_members[] = [
				'title' => $title,
				'name' => $post_data['bride_member_name'][$index]
			];
		}

		// 將資料轉換為 JSON 格式
		$groom_members_json = json_encode($groom_members, JSON_UNESCAPED_UNICODE);
		$bride_members_json = json_encode($bride_members, JSON_UNESCAPED_UNICODE);

        // 整理輸入資料
        $post_data['groom_member'] = !empty($groom_members)? $groom_members_json: '';
        $post_data['bride_member'] = !empty($bride_members)? $bride_members_json: '';
        
        $unset_data = array('id','auth', 'ci_csrf_token');        
        $append_data = array();
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        $input_data = $this->cms_common->unset_unused_postcolumn('customer_wedding',$input_data);
        
        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );
        $res = $this->common->command('update','customer_wedding',$data,'cms_update_after',array("{$menu_data['short_name']}_ADD","修改{$menu_data['short_topic']} ID: ({$id})"));

        redirect($_SESSION['go_back_page']['url']);
	}
	
	public function wedding_del($id){
		$table_name = 'customer_wedding';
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

            // 定義刪除檔案路徑
            $del_file_path = "assets/uploads/wedding/{$value}";

            // 刪除檔案
            if (file_exists($del_file_path)) {
                $this->deleteDirectory($del_file_path);
            }

            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value)
            );
            // 資料刪除
            $this->common->command('delete',$table_name,$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));

        }
        redirect($_SESSION['go_back_page']['url']);
	}


	public function wedding_detail($id="",$page=1){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_customer';
        $_SESSION['left_list_sub_class'] = 'wedding_list';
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

        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['is_select_label'] = $this->data['_phrase']['whether'];

        // muki_printr($this->data);exit;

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/wedding_photo_add/".$id;

        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/admin_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "customer_wedding_album";

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
		$info=array();
		$temp=array();
		$temp["url"]="/cms_customer/wedding_list";
		$temp["name"]="電子喜帖列表";
		$info[]=$temp;
		$temp=array();
		$temp["url"]="/cms_customer/wedding_detail/".$id;
		$temp["name"]="圖片管理";
		$info[]=$temp;
		$_SESSION['history_url']=$info;

        // 取得客戶資訊
		$sql = "SELECT customer.* from customer LEFT JOIN customer_wedding ON customer.id= customer_wedding.customer_id where customer_wedding.id= {$id}"; //customer_admin_id in (".$ids.")
        $res = $this->common->get_data($sql);
        $this->data['customer_info']= $res['num_rows']==1? $res['result_data'][0]: '';

        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','status_sel' => '','is_select_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);
		
        // 定義資料庫搜尋
        $sql = "SELECT * FROM customer_wedding_album WHERE wedding_id= {$id} ";

        $filter_data = array();

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND ({$this->category_trans_table}.category_name LIKE ? ) ";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= "AND customer_wedding_album.status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}
		// 定義選擇搜尋
		if($this->data["is_select_sel"] != "") {
			$sql.= "AND customer_wedding_album.is_select = ? ";
			$filter_data[] = $this->data["is_select_sel"];
		}

        $sql.= " ORDER BY id DESC ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $this->data['own_pages_url'],     //分頁URL
            'per_page' => 100,                               //每頁顯示筆數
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
            // 定義狀態
            $value['status_name'] = $this->data['_phrase']['customer_photo_status'][$value['status']];
            // 定義每筆資料的操作連結
            $value['edit_url'] =  "/{$this->data['uri_first']}/wedding_photo_edit/{$value['id']}";
            $value['delete_url'] = "/cms_customer/wedding_photo_delete/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }
        $this->load->view('/cms/customer/wedding_detail.html',$this->data);
	}
	public function wedding_photo_add($id=""){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_customer';
        $_SESSION['left_list_sub_class'] = 'customer_list';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);
        $this->data['own_pages_title'] = "批量新增";
        $this->data['save_pages_url'] = "/{$this->data['uri_first']}/wedding_photo_save";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/photo_add_check";

        $this->data['ajax_table_name'] = "customer_wedding_album";
        $this->data['ajax_sort_cond'] = "wedding_id = {$id} ";

		// if (!$id){
		// 	echo "ID ERROR";
		// 	exit();
		// }else{
			 $this->data['wedding_id'] = $id;
		// }
        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
		
        // 取得上傳圖片
        $sql = "SELECT * FROM customer_wedding_album where wedding_id = ? AND `status`>0 ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql, $filter_data);

        foreach($res['result_data'] as $key=> $value){
            $res['result_data'][$key]['del_url'] = "/{$this->data['uri_first']}/wedding_photo_delete/{$value['id']}";

        }


        $this->data['picture_num'] = $res['num_rows'];
        $this->data['picture_data'] = $res['result_data'];

        $this->load->view('/cms/customer/wedding_photo_add.html',$this->data);
	}

    public function wedding_photo_save() {
        $table_name = 'customer_wedding_album';
    
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 記錄上傳資料
        $files_elem_name = 'pic'; // 上傳元素名稱
    
        // 記錄上傳路徑
        $save_path = ".{$this->data['_upload_path']}/wedding/{$post_data['wedding_id']}";

        // 定義上傳設定
        $upload_config = array(
            'upload_path' => $save_path,
            'allowed_types' => '*',
            'max_size' => '102400000',
        );

        // 以原始檔案名稱上傳
        $result_data =  yc_files_oriname_upload($files_elem_name,$upload_config);

        foreach ($result_data as $key => $value) {
        	
            $sort_id = $this->sort->sort_add_cond($table_name, 'wedding_id', $post_data['wedding_id'], 2, 1);

            // 整理輸入資料
            $append_data = array(
                'images' => "{$this->data['_upload_path']}/wedding/{$post_data['wedding_id']}/" . $value['file_name'],
                'status' => 1,
                'sort_id' => $sort_id++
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
            array("CUSTOMER_PICTURE_ADD","新增電子喜帖輪播圖"));
    

    }
	public function wedding_photo_delete($id){
        // 定義資料表名稱
        $table_name = 'customer_wedding_album';

        if($id == ''){
            redirect(!empty($_SESSION['go_back_page']['url']) ? $_SESSION['go_back_page']['url'] : site_url('cms_customer'));
        }

        // 不是陣列就轉為陣列
        if(!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得要刪除的檔案
        $sql = "SELECT id, wedding_id, `images` FROM {$table_name} WHERE id IN ? ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql,$filter_data);

        foreach ($res['result_data'] as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value['id'])
            );

            // 定義刪除檔案路徑
            $del_file_path = ltrim($value['images'], '/') ;

            // 刪除檔案
            if (file_exists($del_file_path)) {

                unlink($del_file_path);
            }
            // 資料刪除
            $send_value = array("{$menu_data['short_name']}_PICTURE_DEL","刪除{$menu_data['short_topic']}{$product_step_topic} ID: ({$value['product_id']}) 圖片ID: ({$value['id']})");
            $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
        }
        redirect(!empty($_SESSION['go_back_page']['url']) ? $_SESSION['go_back_page']['url'] : site_url('cms_customer'));
    }





	/*
	*增加客戶
	*/
	public function customer_add(){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_customer';
        $_SESSION['left_list_sub_class'] = 'customer_list';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);
        $this->data['own_pages_title'] = "新增客戶";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/customer_add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
		
        $this->load->view('/cms/customer/customer_add.html',$this->data);
	}
	public function customer_add_check(){
		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 整理輸入資料
        $append_data = array(
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('auth', 'ci_csrf_token');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );
        $res = $this->common->command('insert','customer',$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));
		$_SESSION['CMS_MESSAGE'] = '新增成功';

        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');
        redirect($_SESSION['go_back_page']['url']);
	}
	/*
	*編輯客戶
	*/
	public function customer_edit($id){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_customer';
        $_SESSION['left_list_sub_class'] = 'customer_list';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];
		//定義自身頁面標題
        $this->data['own_pages_title'] = "修改{$menu_topic}";                                                               
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/customer_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM customer WHERE id = ? ";
        $filter_data = array($id);

        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;
		
        $this->load->view('/cms/customer/customer_edit.html',$this->data);
	}
	public function customer_edit_check(){
		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];
		$id = $post_data['id'];
       
        $unset_data = array('id','auth', 'ci_csrf_token');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);
		//密碼重新設置
		if ($input_data["customer_password"]){
			$input_data["customer_password"]=md5($input_data["customer_password"]);
		}else{
			unset($input_data["customer_password"]);
		}

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );
        $res = $this->common->command('update','customer',$data,'cms_update_after',array("{$menu_data['short_name']}_ADD","修改{$menu_data['short_topic']} ID: ({$id})"));
        redirect($_SESSION['go_back_page']['url']);
	}
	/*
	*刪除客戶
	*/
	public function customer_del($id){
		$table_name = 'customer';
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
            $this->common->command('delete',$table_name,$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
        }
        redirect($_SESSION['go_back_page']['url']);
	}



    
	// /*
	// *電訪
	// */
	// public function customer_phone_contact($page=1){
	// 	// 定義選單
    //     $_SESSION['left_list_main_class'] = 'cms_customer';
    //     $_SESSION['left_list_sub_class'] = 'customer_phone_contact';
    //     //權限判斷
    //     auth_check($_SESSION['left_list_sub_class']);
    //     // 取得選單名稱
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

    //     // 取得勾選選項紀錄
    //     $options_record = $this->options_record->get_options_data($this->data['uri_second']);

    //     // 輸入資料做XSS處理
    //     $not_xss_clean_data = array();
    //     $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

    //     // 定義表格資料
    //     $this->data['table_list'] = array();

    //     /**
    //      * 定義頁面參數
    //      *
    //      * own_pages_url : 定義自身頁面連結
    //      * add_pages_url : 定義新增連結
    //      * multiple_del_pages_url : 定義多選刪除連結
    //      * ajax_table_name : 定義ajax要處理的資料表名稱
    //     **/
    //     $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
    //     $this->data['add_pages_url'] = "/{$this->data['uri_first']}/contact_add";
    //     $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/admin_multiple_del/{$this->data['uri_second']}";
    //     $this->data['ajax_table_name'] = "customer_contact";

    //     /**
    //      * 定義狀態參數
    //      *
    //      * status_label : 定義處理狀態名稱
    //     **/
    //     $this->data['status_label'] = $this->data['_phrase']['customer_contact_status'];

    //     // 定義返回上頁網址
    //     $this->history_page->clearHistory();
    //     $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

    //     // 取得麵包屑
    //     $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

    //     // 清除搜尋資料
    //     $this->search_session->clearSearch($this->data['uri_second']);

    //     // 定義搜尋陣列
    //     $search_data = array('keyword' => '','status_sel' => '');
    //     $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);
		
	// 	$id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
	// 	if ($id_array){
	// 		$ids=implode(",",$id_array);
	// 	}else{
	// 		echo "ID ERROR";
	// 		exit();
	// 	}
    //     // 定義資料庫搜尋
    //     $sql = "SELECT a.*,b.customer_name,c.name
    //     	   FROM customer_contact as a left join customer as b on a.customer_id=b.id left join admin_user as c on a.admin_id=c.id
    //     	   WHERE a.admin_id in (".$ids.")";

    //     $filter_data = array();

        
    //     // 定義關鍵字搜尋
    //     if($this->data["keyword"] != "") {
    //         $sql.= "AND (b.customer_name like ? OR a.content like ?)";
    //         $keyword_data = array(
    //             "%{$this->data["keyword"]}%",
    //             "%{$this->data["keyword"]}%"
    //         );
    //         $filter_data = array_merge($filter_data,$keyword_data);
    //     }
        
    //     $sql.= "ORDER BY a.id DESC ";

    //     // 定義分頁需要的變數
    //     $page_variable = array(
    //         'page' => $page,                                //當前頁數
    //         'base_url' => $this->data['own_pages_url'],     //分頁URL
    //         'per_page' => 30,                               //每頁顯示筆數
    //         'uri_segment' => 3,                             //URI哪一段為頁數
    //         'num_links' => 3,                               //頁碼前後連結頁數
    //     );

    //     // 取得資料
    //     $return_data = $this->common->select_pages($sql,$filter_data,$page_variable);
    //     $this->data['table_list'] = $return_data['table_list'];
    //     $this->data['total_rows'] = $return_data['total_rows'];
    //     $this->data['total_page'] = $return_data['total_page'];

    //     // 整理資料
    //     foreach ($this->data['table_list'] as $key => $value) {
    //         // 定義每筆資料的操作連結
    //         $value['edit_url'] =  "/{$this->data['uri_first']}/contact_edit/{$value['id']}";
    //         $value['del_url'] =  "/{$this->data['uri_first']}/contact_del/{$value['id']}";
    //         $this->data['table_list'][$key] = $value;
    //     }
    //     $this->load->view('/cms/customer/contact_list.html',$this->data);
	// }
	// /*
	// *添加電訪
	// */
	// public function contact_add($id=""){
	// 	// 定義選單
    //     $_SESSION['left_list_main_class'] = 'cms_customer';
    //     $_SESSION['left_list_sub_class'] = 'customer_phone_contact';
    //     //權限判斷
    //     auth_check($_SESSION['left_list_sub_class']);
    //     $this->data['own_pages_title'] = "新增電訪";
    //     $this->data['check_pages_url'] = "/{$this->data['uri_first']}/contact_add_check";

    //     // 定義返回上頁網址
    //     $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

    //     // 取得麵包屑
    //     $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
	// 	// 定義資料庫搜尋
	// 	$id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
	// 	if ($id_array){
	// 		$ids=implode(",",$id_array);
	// 	}else{
	// 		echo "ID ERROR";
	// 		exit();
	// 	}
	// 	if ($id){
	// 		$this->data['customer_id']=$id;
	// 	}else{
	// 		$this->data['customer_id']=0;
	// 	}
    //     $sql = "SELECT id,customer_name from customer where customer_admin_id in (".$ids.")";
	// 	$return_data = $this->common->get_data($sql);
	// 	$this->data['customer_list'] = $return_data['result_data'];
    //     $this->load->view('/cms/customer/contact_add.html',$this->data);
	// }
	// public function contact_add_check(){
	// 	// 輸入資料做XSS處理
    //     $not_xss_clean_data = array();
    //     $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
	// 	//自動增加新客戶
	// 	$customer_id = $this->auto_add_customer($post_data);
	// 	if ($customer_id){
	// 		$post_data["customer_id"]=$customer_id;
	// 	}
    //     // 強制移除最後1筆記錄
    //     $this->history_page->removeHistoryDesc();

    //     // 取得選單資料
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

    //     // 整理輸入資料
    //     $append_data = array(
    //         'create_time' => date('Y-m-d H:i:s'),
    //         'modifier' => $_SESSION['admin_info']['account']
    //     );
	// 	$sql = "SELECT customer_admin_id from customer where id =".intval($post_data["customer_id"]);
	// 	$admin_info=$this->common->get_data($sql);
	// 	$post_data["admin_id"]=$admin_info["result_data"][0]["customer_admin_id"];
	// 	$post_data["contact_time"]=strtotime($post_data["contact_time"]);
	// 	$post_data["end_time"]=strtotime($post_data["end_time"]);
    //     $unset_data = array('auth', 'ci_csrf_token','customer_name');
    //     $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

    //     // 新增資料
    //     $data = array(
    //         'filed_data' => $input_data,
    //         'cond' => array()
    //     );
    //     $res = $this->common->command('insert','customer_contact',$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));
	// 	$_SESSION['CMS_MESSAGE'] = '新增成功';

    //     //設定一次性SESSION
    //     $this->session->mark_as_flash('CMS_MESSAGE');
    //     redirect($_SESSION['go_back_page']['url']);
	// }
	// /*
	// *編輯電訪
	// */
	// public function contact_edit($id){
	// 	// 定義選單
    //     $_SESSION['left_list_main_class'] = 'cms_customer';
    //     $_SESSION['left_list_sub_class'] = 'customer_phone_contact';
    //     //權限判斷
    //     auth_check($_SESSION['left_list_sub_class']);

    //     // 取得選單名稱
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];
	// 	//定義自身頁面標題
    //     $this->data['own_pages_title'] = "修改{$menu_topic}";                                                               
    //     $this->data['check_pages_url'] = "/{$this->data['uri_first']}/contact_edit_check";

    //     // 定義返回上頁網址
    //     $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

    //     // 取得麵包屑
    //     $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
	// 	$id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
	// 	if ($id_array){
	// 		$ids=implode(",",$id_array);
	// 	}else{
	// 		echo "ID ERROR";
	// 		exit();
	// 	}
	// 	$sql = "SELECT id,customer_name from customer where customer_admin_id in (".$ids.")";
	// 	$return_data = $this->common->get_data($sql);
	// 	$this->data['customer_list'] = $return_data['result_data'];

    //     // 顯示資料
    //     $sql = "SELECT * FROM customer_contact WHERE id = ? ";
    //     $filter_data = array($id);
    //     $result_data = $this->common->select_edit($sql,$filter_data);
    //     $this->data['form_list'] = $result_data;
    //     $this->load->view('/cms/customer/contact_edit.html',$this->data);
	// }
	// public function contact_edit_check(){
	// 	// 輸入資料做XSS處理
    //     $not_xss_clean_data = array();
    //     $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

    //     // 強制移除最後1筆記錄
    //     $this->history_page->removeHistoryDesc();

    //     // 取得選單資料
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];
	// 	$id = $post_data['id'];
		
	// 	$sql = "SELECT customer_admin_id from customer where id =".intval($post_data["customer_id"]);
	// 	$admin_info=$this->common->get_data($sql);
	// 	$post_data["admin_id"]=$admin_info["result_data"][0]["customer_admin_id"];
	// 	$post_data["contact_time"]=strtotime($post_data["contact_time"]);
	// 	$post_data["end_time"]=strtotime($post_data["end_time"]);
       
    //     $unset_data = array('id','auth', 'ci_csrf_token');
    //     $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

    //     // 修改資料
    //     $data = array(
    //         'filed_data' => $input_data,
    //         'cond' => array('id' => $id)
    //     );
    //     $res = $this->common->command('update','customer_contact',$data,'cms_update_after',array("{$menu_data['short_name']}_ADD","修改{$menu_data['short_topic']} ID: ({$id})"));
    //     redirect($_SESSION['go_back_page']['url']);
	// }
	// public function contact_del($id){
	// 	$table_name = 'customer_contact';
    //     if($id == ''){
    //         redirect($_SESSION['go_back_page']['url']);
    //     }
    //     // 不是陣列就轉為陣列
    //     if(!is_array($id)) {
    //         $id = array($id);
    //     }

    //     // 取得選單資料
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

    //     foreach ($id as $key => $value) {
    //         $data = array(
    //             'filed_data' => array(),
    //             'cond' => array('id' => $value)
    //         );
    //         // 資料刪除
    //         $this->common->command('delete',$table_name,$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
    //     }
    //     redirect($_SESSION['go_back_page']['url']);
	// }
	// /*
	// *拜訪記錄
	// */
	// public function customer_visit_list($page=1){
	// 	// 定義選單
    //     $_SESSION['left_list_main_class'] = 'cms_customer';
    //     $_SESSION['left_list_sub_class'] = 'customer_visit_list';
    //     //權限判斷
    //     auth_check($_SESSION['left_list_sub_class']);
    //     // 取得選單名稱
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

    //     // 取得勾選選項紀錄
    //     $options_record = $this->options_record->get_options_data($this->data['uri_second']);

    //     // 輸入資料做XSS處理
    //     $not_xss_clean_data = array();
    //     $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

    //     // 定義表格資料
    //     $this->data['table_list'] = array();

    //     /**
    //      * 定義頁面參數
    //      *
    //      * own_pages_url : 定義自身頁面連結
    //      * add_pages_url : 定義新增連結
    //      * multiple_del_pages_url : 定義多選刪除連結
    //      * ajax_table_name : 定義ajax要處理的資料表名稱
    //     **/
    //     $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
    //     $this->data['add_pages_url'] = "/{$this->data['uri_first']}/visit_add";
    //     $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/admin_multiple_del/{$this->data['uri_second']}";
    //     $this->data['ajax_table_name'] = "customer_visit";

    //     /**
    //      * 定義狀態參數
    //      *
    //      * status_label : 定義處理狀態名稱
    //     **/
    //     $this->data['status_label'] = $this->data['_phrase']['customer_visit_status'];

    //     // 定義返回上頁網址
    //     $this->history_page->clearHistory();
    //     $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

    //     // 取得麵包屑
    //     $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

    //     // 清除搜尋資料
    //     $this->search_session->clearSearch($this->data['uri_second']);

    //     // 定義搜尋陣列
    //     $search_data = array('keyword' => '','status_sel' => '');
    //     $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);
		
	// 	$id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
	// 	if ($id_array){
	// 		$ids=implode(",",$id_array);
	// 	}else{
	// 		echo "ID ERROR";
	// 		exit();
	// 	}
    //     // 定義資料庫搜尋
    //     $sql = "SELECT a.*,b.customer_name,c.name
    //     	   FROM customer_visit as a left join customer as b on a.customer_id=b.id left join admin_user as c on a.admin_id=c.id
    //     	   WHERE a.admin_id in (".$ids.")";

    //     $filter_data = array();

        
    //     // 定義關鍵字搜尋
    //     if($this->data["keyword"] != "") {
    //         $sql.= "AND (b.customer_name like ? OR a.content like ?)";
    //         $keyword_data = array(
    //             "%{$this->data["keyword"]}%",
    //             "%{$this->data["keyword"]}%"
    //         );
    //         $filter_data = array_merge($filter_data,$keyword_data);
    //     }
        
    //     $sql.= "ORDER BY a.id DESC ";

    //     // 定義分頁需要的變數
    //     $page_variable = array(
    //         'page' => $page,                                //當前頁數
    //         'base_url' => $this->data['own_pages_url'],     //分頁URL
    //         'per_page' => 30,                               //每頁顯示筆數
    //         'uri_segment' => 3,                             //URI哪一段為頁數
    //         'num_links' => 3,                               //頁碼前後連結頁數
    //     );

    //     // 取得資料
    //     $return_data = $this->common->select_pages($sql,$filter_data,$page_variable);
    //     $this->data['table_list'] = $return_data['table_list'];
    //     $this->data['total_rows'] = $return_data['total_rows'];
    //     $this->data['total_page'] = $return_data['total_page'];

    //     // 整理資料
    //     foreach ($this->data['table_list'] as $key => $value) {
    //         // 定義每筆資料的操作連結
    //         $value['edit_url'] =  "/{$this->data['uri_first']}/visit_edit/{$value['id']}";
    //         $value['del_url'] =  "/{$this->data['uri_first']}/visit_del/{$value['id']}";
    //         $this->data['table_list'][$key] = $value;
    //     }
    //     $this->load->view('/cms/customer/visit_list.html',$this->data);
	// }
	// /*
	// *添加拜訪
	// */
	// public function visit_add($id=""){
	// 	// 定義選單
    //     $_SESSION['left_list_main_class'] = 'cms_customer';
    //     $_SESSION['left_list_sub_class'] = 'customer_visit_list';
    //     //權限判斷
    //     auth_check($_SESSION['left_list_sub_class']);
    //     $this->data['own_pages_title'] = "新增拜訪";
    //     $this->data['check_pages_url'] = "/{$this->data['uri_first']}/visit_add_check";

    //     // 定義返回上頁網址
    //     $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

    //     // 取得麵包屑
    //     $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
	// 	// 定義資料庫搜尋
	// 	$id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
	// 	if ($id_array){
	// 		$ids=implode(",",$id_array);
	// 	}else{
	// 		echo "ID ERROR";
	// 		exit();
	// 	}
	// 	if ($id){
	// 		$this->data['customer_id']=$id;
	// 	}else{
	// 		$this->data['customer_id']=0;
	// 	}
	// 	//新增默認明天時間
	// 	$start=mktime(10,0,0,date("m"),date("d")+1,date("Y"));
	// 	$end=mktime(11,0,0,date("m"),date("d")+1,date("Y"));
	// 	$this->data["start"]=$start;
	// 	$this->data["end"]=$end;
		
    //     $sql = "SELECT id,customer_name from customer where customer_admin_id in (".$ids.")";
	// 	$return_data = $this->common->get_data($sql);
	// 	$this->data['customer_list'] = $return_data['result_data'];
    //     $this->load->view('/cms/customer/visit_add.html',$this->data);
	// }
	// public function visit_add_check(){
	// 	// 輸入資料做XSS處理
    //     $not_xss_clean_data = array();
    //     $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
	// 	//自動增加新客戶
	// 	$customer_id = $this->auto_add_customer($post_data);
	// 	if ($customer_id){
	// 		$post_data["customer_id"]=$customer_id;
	// 	}

    //     // 強制移除最後1筆記錄
    //     $this->history_page->removeHistoryDesc();

    //     // 取得選單資料
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

    //     // 整理輸入資料
    //     $append_data = array(
    //         'create_time' => date('Y-m-d H:i:s'),
    //         'modifier' => $_SESSION['admin_info']['account']
    //     );
	// 	$sql = "SELECT customer_admin_id from customer where id =".intval($post_data["customer_id"]);
	// 	$admin_info=$this->common->get_data($sql);
	// 	$post_data["admin_id"]=$admin_info["result_data"][0]["customer_admin_id"];
	// 	$post_data["visit_time"]=strtotime($post_data["visit_time"]);
	// 	$post_data["end_time"]=strtotime($post_data["end_time"]);
    //     $unset_data = array('auth', 'ci_csrf_token','customer_name');
    //     $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

    //     // 新增資料
    //     $data = array(
    //         'filed_data' => $input_data,
    //         'cond' => array()
    //     );
    //     $res = $this->common->command('insert','customer_visit',$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));
	// 	$_SESSION['CMS_MESSAGE'] = '新增成功';

    //     //設定一次性SESSION
    //     $this->session->mark_as_flash('CMS_MESSAGE');
    //     redirect($_SESSION['go_back_page']['url']);
	// }
	// public function visit_add_ajax_check(){
	// 	// 輸入資料做XSS處理
    //     $not_xss_clean_data = array();
    //     $post_data = $this->input->post();

    //     // 強制移除最後1筆記錄
    //     $this->history_page->removeHistoryDesc();

    //     // 取得選單資料
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

    //     // 整理輸入資料
    //     $append_data = array(
    //         'create_time' => date('Y-m-d H:i:s'),
    //         'modifier' => $_SESSION['admin_info']['account']
    //     );
	// 	$sql = "SELECT customer_admin_id from customer where id =".intval($post_data["customer_id"]);
	// 	$admin_info=$this->common->get_data($sql);
	// 	$post_data["admin_id"]=$admin_info["result_data"][0]["customer_admin_id"];
	// 	$post_data["visit_time"]=strtotime($post_data["visit_time"]);
	// 	$post_data["end_time"]=strtotime($post_data["end_time"]);
    //     $unset_data = array('auth', 'ci_csrf_token','customer_name');
    //     $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

    //     // 新增資料
    //     $data = array(
    //         'filed_data' => $input_data,
    //         'cond' => array()
    //     );
    //     $res = $this->common->command('insert','customer_visit',$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));
	// 	if ($res["result"]){
	// 		$sql = "SELECT a.*,b.customer_name,c.name
    //     	   FROM customer_visit as a left join customer as b on a.customer_id=b.id left join admin_user as c on a.admin_id=c.id
    //     	   WHERE a.id=".$res["value"];
	// 		$return_data = $this->common->get_data($sql);
	// 		$item=$return_data["result_data"][0];
	// 		$info["id"]=$item["id"];
	// 		$info["start"]=date("Y-m-d H:i:s",$item["visit_time"]);
	// 		$info["end"]=date("Y-m-d H:i:s",$item["end_time"]);
	// 		$info["title"]="拜訪".$item["customer_name"]."(".$item["name"].")";
	// 		$info["backgroundColor"]="#23b7e5";
	// 		$info["borderColor"]="#23b7e5";
	// 		$info["description"]=$item["content"];
	// 		$info["url"]="/cms_customer/visit_edit/".$item["id"];
	// 		echo json_encode($info);
	// 	}
	// 	exit();
	// }
	// public function contact_add_ajax_check(){
	// 	// 輸入資料做XSS處理
    //     $not_xss_clean_data = array();
    //     $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

    //     // 強制移除最後1筆記錄
    //     $this->history_page->removeHistoryDesc();

    //     // 取得選單資料
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

    //     // 整理輸入資料
    //     $append_data = array(
    //         'create_time' => date('Y-m-d H:i:s'),
    //         'modifier' => $_SESSION['admin_info']['account']
    //     );
	// 	$sql = "SELECT customer_admin_id from customer where id =".intval($post_data["customer_id"]);
	// 	$admin_info=$this->common->get_data($sql);
	// 	$post_data["admin_id"]=$admin_info["result_data"][0]["customer_admin_id"];
	// 	$post_data["contact_time"]=strtotime($post_data["contact_time"]);
	// 	$post_data["end_time"]=strtotime($post_data["end_time"]);
    //     $unset_data = array('auth', 'ci_csrf_token');
    //     $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

    //     // 新增資料
    //     $data = array(
    //         'filed_data' => $input_data,
    //         'cond' => array()
    //     );
    //     $res = $this->common->command('insert','customer_contact',$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));
	// 	if ($res["result"]){
	// 		$sql = "SELECT a.*,b.customer_name,c.name
    //     	   FROM customer_contact as a left join customer as b on a.customer_id=b.id left join admin_user as c on a.admin_id=c.id
    //     	   WHERE a.id=".$res["value"];
	// 		$return_data = $this->common->get_data($sql);
	// 		$item=$return_data["result_data"][0];
	// 		$info["id"]=$item["id"];
	// 		$info["start"]=date("Y-m-d H:i:s",$item["contact_time"]);
	// 		$info["end"]=date("Y-m-d H:i:s",$item["end_time"]);
	// 		$info["title"]="電訪".$item["customer_name"]."(".$item["name"].")";
	// 		$info["backgroundColor"]="#23b7e5";
	// 		$info["borderColor"]="#23b7e5";
	// 		$info["description"]=$item["content"];
	// 		$info["url"]="/cms_customer/contact_edit/".$item["id"];
	// 		echo json_encode($info);
	// 	}
	// 	exit();
	// }
	// public function ajax_drop_check(){
	// 	$post_data = $_POST;
	// 	if ($post_data["type"]=="visit"){
	// 		$sql = "SELECT * FROM customer_visit WHERE id = ? ";
	// 		$filter_data = array($post_data["id"]);
	// 		$result_data = $this->common->select_edit($sql,$filter_data);
	// 		$msec=$post_data["msec"]/1000;
	// 		$new_visit_time=mktime(date("H",$result_data["visit_time"]),date("i",$result_data["visit_time"]),date("s",$result_data["visit_time"])+$msec,date("m",$result_data["visit_time"]),date("d",$result_data["visit_time"])+$post_data["days"],date("Y",$result_data["visit_time"]));
	// 		$new_end_time=mktime(date("H",$result_data["end_time"]),date("i",$result_data["end_time"]),date("s",$result_data["end_time"])+$msec,date("m",$result_data["end_time"]),date("d",$result_data["end_time"])+$post_data["days"],date("Y",$result_data["end_time"]));
	// 		// 修改資料
	// 		$input_data=array();
	// 		$input_data["visit_time"]=$new_visit_time;
	// 		$input_data["end_time"]=$new_end_time;
	// 		$data = array(
	// 			'filed_data' => $input_data,
	// 			'cond' => array('id' => $post_data["id"])
	// 		);
	// 		$menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
	// 		$menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];
	// 		$res = $this->common->command('update','customer_visit',$data,'cms_update_after',array("{$menu_data['short_name']}_ADD","修改{$menu_data['short_topic']} ID: ({$post_data['id']})"));
	// 	}else{
	// 		$sql = "SELECT * FROM customer_contact WHERE id = ? ";
	// 		$filter_data = array($post_data["id"]);
	// 		$result_data = $this->common->select_edit($sql,$filter_data);
	// 		$msec=$post_data["msec"]/1000;
	// 		$new_contact_time=mktime(date("H",$result_data["contact_time"]),date("i",$result_data["contact_time"]),date("s",$result_data["contact_time"])+$msec,date("m",$result_data["contact_time"]),date("d",$result_data["contact_time"])+$post_data["days"],date("Y",$result_data["contact_time"]));
	// 		$new_end_time=mktime(date("H",$result_data["end_time"]),date("i",$result_data["end_time"]),date("s",$result_data["end_time"])+$msec,date("m",$result_data["end_time"]),date("d",$result_data["end_time"])+$post_data["days"],date("Y",$result_data["end_time"]));
	// 		// 修改資料
	// 		$input_data=array();
	// 		$input_data["contact_time"]=$new_contact_time;
	// 		$input_data["end_time"]=$new_end_time;
	// 		$data = array(
	// 			'filed_data' => $input_data,
	// 			'cond' => array('id' => $post_data["id"])
	// 		);
	// 		$menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
	// 		$menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];
	// 		$res = $this->common->command('update','customer_contact',$data,'cms_update_after',array("{$menu_data['short_name']}_ADD","修改{$menu_data['short_topic']} ID: ({$post_data['id']})"));
	// 	}
	// }
	// public function ajax_resize_check(){
	// 	$post_data = $_POST;
	// 	if ($post_data["type"]=="visit"){
	// 		$sql = "SELECT * FROM customer_visit WHERE id = ? ";
	// 		$filter_data = array($post_data["id"]);
	// 		$result_data = $this->common->select_edit($sql,$filter_data);
	// 		if ($post_data["start"]){
	// 			$msec=$post_data["start"]/1000;
	// 			$new_visit_time=mktime(date("H",$result_data["visit_time"]),date("i",$result_data["visit_time"]),date("s",$result_data["visit_time"])+$msec,date("m",$result_data["visit_time"]),date("d",$result_data["visit_time"]),date("Y",$result_data["visit_time"]));
	// 			$new_end_time=$result_data["end_time"];
	// 		}else{
	// 			$msec=$post_data["end"]/1000;
	// 			$new_end_time=mktime(date("H",$result_data["end_time"]),date("i",$result_data["end_time"]),date("s",$result_data["end_time"])+$msec,date("m",$result_data["end_time"]),date("d",$result_data["end_time"]),date("Y",$result_data["end_time"]));
	// 			$new_visit_time=$result_data["visit_time"];
	// 		}
	// 		// 修改資料
	// 		$input_data=array();
	// 		$input_data["visit_time"]=$new_visit_time;
	// 		$input_data["end_time"]=$new_end_time;
	// 		$data = array(
	// 			'filed_data' => $input_data,
	// 			'cond' => array('id' => $post_data["id"])
	// 		);
	// 		$menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
	// 		$menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];
	// 		$res = $this->common->command('update','customer_visit',$data,'cms_update_after',array("{$menu_data['short_name']}_ADD","修改{$menu_data['short_topic']} ID: ({$post_data['id']})"));
	// 	}else{
	// 		$sql = "SELECT * FROM customer_contact WHERE id = ? ";
	// 		$filter_data = array($post_data["id"]);
	// 		$result_data = $this->common->select_edit($sql,$filter_data);
	// 		if ($post_data["start"]){
	// 			$msec=$post_data["start"]/1000;
	// 			$new_contact_time=mktime(date("H",$result_data["contact_time"]),date("i",$result_data["contact_time"]),date("s",$result_data["contact_time"])+$msec,date("m",$result_data["contact_time"]),date("d",$result_data["contact_time"]),date("Y",$result_data["contact_time"]));
	// 			$new_end_time=$result_data["end_time"];
	// 		}else{
	// 			$msec=$post_data["end"]/1000;
	// 			$new_end_time=mktime(date("H",$result_data["end_time"]),date("i",$result_data["end_time"]),date("s",$result_data["end_time"])+$msec,date("m",$result_data["end_time"]),date("d",$result_data["end_time"]),date("Y",$result_data["end_time"]));
	// 			$new_contact_time=$result_data["contact_time"];
	// 		}
	// 		// 修改資料
	// 		$input_data=array();
	// 		$input_data["contact_time"]=$new_contact_time;
	// 		$input_data["end_time"]=$new_end_time;
	// 		$data = array(
	// 			'filed_data' => $input_data,
	// 			'cond' => array('id' => $post_data["id"])
	// 		);
	// 		$menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
	// 		$menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];
	// 		$res = $this->common->command('update','customer_contact',$data,'cms_update_after',array("{$menu_data['short_name']}_ADD","修改{$menu_data['short_topic']} ID: ({$post_data['id']})"));
	// 	}
	// }
	// /*
	// *編輯拜訪
	// */
	// public function visit_edit($id){
	// 	// 定義選單
    //     $_SESSION['left_list_main_class'] = 'cms_customer';
    //     $_SESSION['left_list_sub_class'] = 'customer_visit_list';
    //     //權限判斷
    //     auth_check($_SESSION['left_list_sub_class']);

    //     // 取得選單名稱
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];
	// 	//定義自身頁面標題
    //     $this->data['own_pages_title'] = "修改{$menu_topic}";                                                               
    //     $this->data['check_pages_url'] = "/{$this->data['uri_first']}/visit_edit_check";

    //     // 定義返回上頁網址
    //     $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

    //     // 取得麵包屑
    //     $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
	// 	$id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
	// 	if ($id_array){
	// 		$ids=implode(",",$id_array);
	// 	}else{
	// 		echo "ID ERROR";
	// 		exit();
	// 	}
	// 	$sql = "SELECT id,customer_name from customer where customer_admin_id in (".$ids.")";
	// 	$return_data = $this->common->get_data($sql);
	// 	$this->data['customer_list'] = $return_data['result_data'];

    //     // 顯示資料
    //     $sql = "SELECT * FROM customer_visit WHERE id = ? ";
    //     $filter_data = array($id);
    //     $result_data = $this->common->select_edit($sql,$filter_data);
    //     $this->data['form_list'] = $result_data;
    //     $this->load->view('/cms/customer/visit_edit.html',$this->data);
	// }
	// public function visit_edit_check(){
	// 	// 輸入資料做XSS處理
    //     $not_xss_clean_data = array();
    //     $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

    //     // 強制移除最後1筆記錄
    //     $this->history_page->removeHistoryDesc();

    //     // 取得選單資料
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];
	// 	$id = $post_data['id'];
		
	// 	$sql = "SELECT customer_admin_id from customer where id =".intval($post_data["customer_id"]);
	// 	$admin_info=$this->common->get_data($sql);
	// 	$post_data["admin_id"]=$admin_info["result_data"][0]["customer_admin_id"];
	// 	$post_data["visit_time"]=strtotime($post_data["visit_time"]);
	// 	$post_data["end_time"]=strtotime($post_data["end_time"]);
    //     $unset_data = array('id','auth', 'ci_csrf_token');
    //     $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

    //     // 修改資料
    //     $data = array(
    //         'filed_data' => $input_data,
    //         'cond' => array('id' => $id)
    //     );
    //     $res = $this->common->command('update','customer_visit',$data,'cms_update_after',array("{$menu_data['short_name']}_ADD","修改{$menu_data['short_topic']} ID: ({$id})"));
    //     redirect($_SESSION['go_back_page']['url']);
	// }
	// public function visit_del($id){
	// 	$table_name = 'customer_visit';
    //     if($id == ''){
    //         redirect($_SESSION['go_back_page']['url']);
    //     }
    //     // 不是陣列就轉為陣列
    //     if(!is_array($id)) {
    //         $id = array($id);
    //     }

    //     // 取得選單資料
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

    //     foreach ($id as $key => $value) {
    //         $data = array(
    //             'filed_data' => array(),
    //             'cond' => array('id' => $value)
    //         );
    //         // 資料刪除
    //         $this->common->command('delete',$table_name,$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
    //     }
    //     redirect($_SESSION['go_back_page']['url']);
	// }
	// /*
	// *電訪行事曆
	// */
	// public function customer_phone_calendar(){
	// 	// 定義選單
    //     $_SESSION['left_list_main_class'] = 'cms_customer';
    //     $_SESSION['left_list_sub_class'] = 'customer_phone_calendar';
    //     //權限判斷
    //     auth_check($_SESSION['left_list_sub_class']);

    //     // 取得選單名稱
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];
	// 	//定義自身頁面標題
    //     $this->data['own_pages_title'] = "{$menu_topic}";                                                               
    //     $this->data['check_pages_url'] = "#";

    //     // 定義返回上頁網址
    //     $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

    //     // 取得麵包屑
    //     $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
		
	// 	$id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
	// 	if ($id_array){
	// 		$ids=implode(",",$id_array);
	// 	}else{
	// 		echo "ID ERROR";
	// 		exit();
	// 	}
    //     // 定義資料庫搜尋
	// 	$start=mktime(0,0,0,date("m"),0,date("Y"));
	// 	$end=mktime(0,0,0,date("m")+1,0,date("Y"));
    //     $sql = "SELECT a.*,b.customer_name,c.name
    //     	   FROM customer_contact as a left join customer as b on a.customer_id=b.id left join admin_user as c on a.admin_id=c.id
    //     	   WHERE (a.contact_time>".$start." OR a.end_time<".$end.") and a.admin_id in (".$ids.") order by a.contact_time";
	// 	$return_data = $this->common->get_data($sql);
	// 	$this->data['contact_list'] = $return_data['result_data'];
	// 	//CALENDAR JSON
	// 	$json=array();
	// 	foreach($return_data['result_data'] as $item){
	// 		$info=array();
	// 		$info["id"]=$item["id"];
	// 		$info["start"]=date("Y-m-d H:i:s",$item["contact_time"]);
	// 		$info["end"]=date("Y-m-d H:i:s",$item["end_time"]);
	// 		$info["title"]="電訪".$item["customer_name"]."(".$item["name"].")";
	// 		$info["backgroundColor"]="#23b7e5";
	// 		$info["borderColor"]="#23b7e5";
	// 		$info["description"]=$item["content"];
	// 		$info["url"]="/cms_customer/contact_edit/".$item["id"];
	// 		$json[]=$info;
	// 	}
	// 	$this->data["json"]=$json;
	// 	//新增可直接增加部分所需
    //     $sql = "SELECT id,customer_name from customer where customer_admin_id in (".$ids.")";
	// 	$return_data = $this->common->get_data($sql);
	// 	$this->data['customer_list'] = $return_data['result_data'];
    //     $this->load->view('/cms/customer/customer_phone_calendar.html',$this->data);
	// }
	// /*
	// *拜訪行事曆
	// */
	// public function customer_visit_calendar(){
	// 	// 定義選單
    //     $_SESSION['left_list_main_class'] = 'cms_customer';
    //     $_SESSION['left_list_sub_class'] = 'customer_visit_calendar';
    //     //權限判斷
    //     auth_check($_SESSION['left_list_sub_class']);

    //     // 取得選單名稱
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];
	// 	//定義自身頁面標題
    //     $this->data['own_pages_title'] = "{$menu_topic}";                                                               
    //     $this->data['check_pages_url'] = "#";

    //     // 定義返回上頁網址
    //     $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

    //     // 取得麵包屑
    //     $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
		
	// 	$id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
	// 	if ($id_array){
	// 		$ids=implode(",",$id_array);
	// 	}else{
	// 		echo "ID ERROR";
	// 		exit();
	// 	}
    //     // 定義資料庫搜尋
	// 	$start=mktime(0,0,0,date("m"),0,date("Y"));
	// 	$end=mktime(0,0,0,date("m")+1,0,date("Y"));
    //     $sql = "SELECT a.*,b.customer_name,c.name
    //     	   FROM customer_visit as a left join customer as b on a.customer_id=b.id left join admin_user as c on a.admin_id=c.id
    //     	   WHERE (a.visit_time>".$start." OR a.end_time<".$end.") and a.admin_id in (".$ids.") order by a.visit_time";
	// 	$return_data = $this->common->get_data($sql);
	// 	$this->data['contact_list'] = $return_data['result_data'];
	// 	//CALENDAR JSON
	// 	$json=array();
	// 	foreach($return_data['result_data'] as $item){
	// 		$info=array();
	// 		$info["id"]=$item["id"];
	// 		$info["start"]=date("Y-m-d H:i:s",$item["visit_time"]);
	// 		$info["end"]=date("Y-m-d H:i:s",$item["end_time"]);
	// 		$info["title"]="拜訪".$item["customer_name"]."(".$item["name"].")";
	// 		$info["backgroundColor"]="#f5b849";
	// 		$info["borderColor"]="#f5b849";
	// 		$info["description"]=$item["content"];
	// 		$info["url"]="/cms_customer/visit_edit/".$item["id"];
	// 		$json[]=$info;
	// 	}
	// 	$this->data["json"]=$json;
	// 	//新增可直接增加部分所需
	// 	//新增默認明天時間
	// 	$start=mktime(10,0,0,date("m"),date("d")+1,date("Y"));
	// 	$end=mktime(11,0,0,date("m"),date("d")+1,date("Y"));
	// 	$this->data["start"]=$start;
	// 	$this->data["end"]=$end;
		
    //     $sql = "SELECT id,customer_name from customer where customer_admin_id in (".$ids.")";
	// 	$return_data = $this->common->get_data($sql);
	// 	$this->data['customer_list'] = $return_data['result_data'];
    //     $this->load->view('/cms/customer/customer_visit_calendar.html',$this->data);
	// }
	// /*
	// *報價單管理
	// */
	// public function customer_quoted_price($page=1){
	// 	// 定義選單
    //     $_SESSION['left_list_main_class'] = 'cms_customer';
    //     $_SESSION['left_list_sub_class'] = 'customer_quoted_price';
    //     //權限判斷
    //     auth_check($_SESSION['left_list_sub_class']);
    //     // 取得選單名稱
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

    //     // 取得勾選選項紀錄
    //     $options_record = $this->options_record->get_options_data($this->data['uri_second']);

    //     // 輸入資料做XSS處理
    //     $not_xss_clean_data = array();
    //     $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

    //     // 定義表格資料
    //     $this->data['table_list'] = array();

    //     /**
    //      * 定義頁面參數
    //      *
    //      * own_pages_url : 定義自身頁面連結
    //      * add_pages_url : 定義新增連結
    //      * multiple_del_pages_url : 定義多選刪除連結
    //      * ajax_table_name : 定義ajax要處理的資料表名稱
    //     **/
    //     $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
    //     $this->data['add_pages_url'] = "/{$this->data['uri_first']}/price_add";
    //     $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/admin_multiple_del/{$this->data['uri_second']}";
    //     $this->data['ajax_table_name'] = "customer_price";

    //     /**
    //      * 定義狀態參數
    //      *
    //      * status_label : 定義處理狀態名稱
    //     **/
    //     $this->data['status_label'] = $this->data['_phrase']['customer_price_status'];

    //     // 定義返回上頁網址
    //     $this->history_page->clearHistory();
    //     $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

    //     // 取得麵包屑
    //     $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

    //     // 清除搜尋資料
    //     $this->search_session->clearSearch($this->data['uri_second']);

    //     // 定義搜尋陣列
    //     $search_data = array('keyword' => '','status_sel' => '');
    //     $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);
		
	// 	$id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
	// 	if ($id_array){
	// 		$ids=implode(",",$id_array);
	// 	}else{
	// 		echo "ID ERROR";
	// 		exit();
	// 	}
    //     // 定義資料庫搜尋
    //     $sql = "SELECT a.*,b.customer_name,c.name
    //     	   FROM customer_quoted_price as a left join customer as b on a.customer_id=b.id left join admin_user as c on a.admin_id=c.id
    //     	   WHERE a.admin_id in (".$ids.")";

    //     $filter_data = array();

        
    //     // 定義關鍵字搜尋
    //     if($this->data["keyword"] != "") {
    //         $sql.= "AND (b.customer_name like ? OR a.remark like ?)";
    //         $keyword_data = array(
    //             "%{$this->data["keyword"]}%",
    //             "%{$this->data["keyword"]}%"
    //         );
    //         $filter_data = array_merge($filter_data,$keyword_data);
    //     }
        
    //     $sql.= "ORDER BY a.id DESC ";

    //     // 定義分頁需要的變數
    //     $page_variable = array(
    //         'page' => $page,                                //當前頁數
    //         'base_url' => $this->data['own_pages_url'],     //分頁URL
    //         'per_page' => 30,                               //每頁顯示筆數
    //         'uri_segment' => 3,                             //URI哪一段為頁數
    //         'num_links' => 3,                               //頁碼前後連結頁數
    //     );

    //     // 取得資料
    //     $return_data = $this->common->select_pages($sql,$filter_data,$page_variable);
    //     $this->data['table_list'] = $return_data['table_list'];
    //     $this->data['total_rows'] = $return_data['total_rows'];
    //     $this->data['total_page'] = $return_data['total_page'];

    //     // 整理資料
    //     foreach ($this->data['table_list'] as $key => $value) {
    //         // 定義每筆資料的操作連結
    //         $value['edit_url'] =  "/{$this->data['uri_first']}/price_edit/{$value['id']}";
    //         $value['del_url'] =  "/{$this->data['uri_first']}/price_del/{$value['id']}";
    //         $this->data['table_list'][$key] = $value;
    //     }
    //     $this->load->view('/cms/customer/price_list.html',$this->data);
	// }
	// /*
	// *新增報價
	// */
	// public function price_add($id=""){
	// 	// 定義選單
    //     $_SESSION['left_list_main_class'] = 'cms_customer';
    //     $_SESSION['left_list_sub_class'] = 'customer_quoted_price';
    //     //權限判斷
    //     auth_check($_SESSION['left_list_sub_class']);
    //     $this->data['own_pages_title'] = "新增報價";
    //     $this->data['check_pages_url'] = "/{$this->data['uri_first']}/price_add_check";

    //     // 定義返回上頁網址
    //     $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

    //     // 取得麵包屑
    //     $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
	// 	// 定義資料庫搜尋
	// 	$id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
	// 	if ($id_array){
	// 		$ids=implode(",",$id_array);
	// 	}else{
	// 		echo "ID ERROR";
	// 		exit();
	// 	}
	// 	if ($id){
	// 		$this->data['customer_id']=$id;
	// 	}else{
	// 		$this->data['customer_id']=0;
	// 	}
    //     $sql = "SELECT id,customer_name from customer where customer_admin_id in (".$ids.")";
	// 	$return_data = $this->common->get_data($sql);
	// 	$this->data['customer_list'] = $return_data['result_data'];
	// 	// 取得合約
    //     $sql = "SELECT id,name,cost FROM agreement_product_list ORDER BY sort_id";
    //     $agreement_product_list = $this->common->get_data($sql);
    //     $this->data['agreement_product_list']=$agreement_product_list['result_data'];
	// 	// 取得加購細項
    //     $sql = "SELECT id,name,cost FROM agreement_product_plus_list";
    //     $agreement_product_plus_list = $this->common->get_data($sql);

    //     $this->data['agreement_product_plus_list']=array();
    //     $this->data['agreement_product_plus_list_defalut_amount']=0;
    //     if(isset($agreement_product_plus_list['result_data'])&&count($agreement_product_plus_list['result_data'])>0){
    //         $this->data['agreement_product_plus_list']=$agreement_product_plus_list['result_data'];
    //         $this->data['agreement_product_plus_list_defalut_amount']=$agreement_product_plus_list['result_data'][0]['cost'];
    //     }
	// 	// 客製化報價選單
    //     $sql = "SELECT DISTINCT aqv.id,aqv.name,aqv.cost,acv.name_short as customer_name_short FROM agreement_quotation_list_version_map as aqv
    //         LEFT JOIN agreement_customer_list_version_map AS acv  ON aqv.agreement_customer_id=acv.agreement_customer_id 
    //         WHERE aqv.cost>0 AND aqv.version = (SELECT MAX(version)
    //                 FROM agreement_quotation_list_version_map
    //                 WHERE agreement_quotation_id = aqv.agreement_quotation_id AND status > 0) ";

    //     $agreement_quotation_list = $this->common->get_data($sql);

    //     foreach ($agreement_quotation_list['result_data'] as $key =>$val){
    //         $val['name']='客製報價:'.$val['customer_name_short'].'-'.$val['name'];
    //         $this->data['agreement_product_plus_list'][]=$val; 
    //     }
	// 	//預設數值
    //     $this->data['data'] = array(
    //         'count_plus_map'=>0,
    //         'count_external_map'=>0,
	// 		'plus_map'=>array(),
    //         'external_map'=>array(),
    //     );
    //     $this->load->view('/cms/customer/price_add.html',$this->data);
	// }
	// /*
	// *合約存貯
	// */
	// public function price_add_check(){
	// 	// 輸入資料做XSS處理
    //     $not_xss_clean_data = array();
    //     $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
	// 	//自動增加新客戶
	// 	$customer_id = $this->auto_add_customer($post_data);
	// 	if ($customer_id){
	// 		$post_data["customer_id"]=$customer_id;
	// 	}
    //     // 強制移除最後1筆記錄
    //     $this->history_page->removeHistoryDesc();
	// 	//上傳檔案
	// 	if (isset($_FILES["quoted_price_file"]["tmp_name"])){
    //         // 記錄上傳資料
    //         $files_elem_name = 'quoted_price_file';                                       //上傳元素名稱
    //         $files_tmp_name = $_FILES["quoted_price_file"]["tmp_name"];                   
    //         $upload_config = array(
    //             'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
    //             'file_name' => 'customer_quoted_price_file_'.date("YmdHis".rand(1,999999)),
    //             'allowed_types' => '*',
    //             'max_size' => '102400000',
    //         );
    //         $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
    //     }

    //     // 取得選單資料
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

    //     // 整理輸入資料
    //     $append_data = array(
	// 		'quoted_price_file' => isset($result_data['file_name']) ? $result_data['file_name'] : '',
	// 		'create_time' => date('Y-m-d H:i:s'),
    //         'modifier' => $_SESSION['admin_info']['account'],
    //         'modify_time' =>  date('Y-m-d H:i:s'),
	// 	);
	// 	$sql = "SELECT customer_admin_id from customer where id =".intval($post_data["customer_id"]);
	// 	$admin_info=$this->common->get_data($sql);
	// 	$post_data["admin_id"]=$admin_info["result_data"][0]["customer_admin_id"];
	// 	$post_data["price_time"]=strtotime($post_data["price_time"]);
		
    //     $unset_data = array('auth', 'ci_csrf_token','products_map','product_plus_map','product_external_map','customer_name');
    //     $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

    //     // 新增資料
    //     $data = array(
    //         'filed_data' => $input_data,
    //         'cond' => array()
    //     );
    //     $res = $this->common->command('insert','customer_quoted_price',$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));
	// 	$_SESSION['CMS_MESSAGE'] = '新增成功';
	// 	$price_id=$res['value'];
	// 	//主約
	// 	if(isset($post_data['products_map'])&& count($post_data['products_map'])>0){
    //         foreach ($post_data['products_map'] as $key =>$value){
    //             $arr = explode("%&&", $value);
    //             $product_id=$arr[0];
    //             $product_name=$arr[1];
    //             $cost=$arr[2];
    //             // 新增資料
    //             $insert_data = array(
    //                 'filed_data' => array(
    //                     'name'=>$product_name,
    //                     'price_id'=>$price_id,
    //                     'product_id'=>$product_id,
    //                     'cost'=>$cost,
    //                     'create_time' => date('Y-m-d H:i:s'),
    //                     'modify_time' => date('Y-m-d H:i:s'),
    //                     'modifier' => $_SESSION['admin_info']['account'],
    //                 ),
    //                 'cond' => array()
    //             );
    //             $res = $this->common->command('insert','customer_product_map',$insert_data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));
    //         }
    //     }
	// 	//項目
	// 	if(isset($post_data['product_plus_map'])&& count($post_data['product_plus_map'])>0){
    //         foreach ($post_data['product_plus_map'] as $key =>$value){
    //             $arr = explode("%&&", $value);
    //             $product_plus_id=$arr[0];
    //             $qty=$arr[1];
    //             $product_plus_name=$arr[2];
    //             $unit_price=$arr[3];
    //             $amount=$arr[4];
    //             $note=$arr[5];
    //             // 新增資料
    //             $insert_data = array(
    //                 'filed_data' => array(
    //                     'name'=>$product_plus_name,
    //                     'price_id'=>$price_id,
    //                     'product_plus_id'=>$product_plus_id,
    //                     'amount'=>$amount,
    //                     'qty'=>$qty,
    //                     'unit_price'=>$unit_price,
    //                     'note'=>$note,
    //                     'create_time' => date('Y-m-d H:i:s'),
    //                     'modify_time' => date('Y-m-d H:i:s'),
    //                     'modifier' => $_SESSION['admin_info']['account'],
    //                 ),
    //                 'cond' => array()
    //             );

    //             $res = $this->common->command('insert','customer_product_plus_map',$insert_data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));
    //         }
    //     }
	// 	//外部成本
    //     if(isset($post_data['product_external_map'])&& count($post_data['product_external_map'])>0){
    //         foreach ($post_data['product_external_map'] as $key =>$value){
    //             $arr = explode("%&&", $value);
    //             $product_external_name=$arr[0];
    //             $amount=$arr[1];
    //             $note=$arr[2];
                
    //             // 新增資料
    //             $insert_data = array(
    //                 'filed_data' => array(
    //                     'name'=>$product_external_name,
    //                     'price_id'=>$price_id,
    //                     'product_external_id'=>0,
    //                     'amount'=>$amount,
    //                     'qty'=>1,
    //                     'unit_price'=>$amount,
    //                     'note'=>$note,
    //                     'create_time' => date('Y-m-d H:i:s'),
    //                     'modify_time' => date('Y-m-d H:i:s'),
    //                     'modifier' => $_SESSION['admin_info']['account'],
    //                 ),
    //                 'cond' => array()
    //             );

    //             $res = $this->common->command('insert','customer_product_external_map',$insert_data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));
    //         }
    //     }
    //     //設定一次性SESSION
    //     $this->session->mark_as_flash('CMS_MESSAGE');
    //     redirect($_SESSION['go_back_page']['url']);
	// }
	// /*
	// *修改報價
	// */
	// public function price_edit($id){
	// 	// 定義選單
    //     $_SESSION['left_list_main_class'] = 'cms_customer';
    //     $_SESSION['left_list_sub_class'] = 'customer_quoted_price';
    //     //權限判斷
    //     auth_check($_SESSION['left_list_sub_class']);
    //     $this->data['own_pages_title'] = "編輯報價";
    //     $this->data['check_pages_url'] = "/{$this->data['uri_first']}/price_edit_check";

    //     // 定義返回上頁網址
    //     $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

    //     // 取得麵包屑
    //     $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
	// 	// 定義資料庫搜尋
	// 	$id_array=$this->cms_admin->get_sub_id($_SESSION['admin_info']["id"]);
	// 	if ($id_array){
	// 		$ids=implode(",",$id_array);
	// 	}else{
	// 		echo "ID ERROR";
	// 		exit();
	// 	}
	// 	if ($id){
	// 		$this->data['customer_id']=$id;
	// 	}else{
	// 		$this->data['customer_id']=0;
	// 	}
    //     $sql = "SELECT id,customer_name from customer where customer_admin_id in (".$ids.")";
	// 	$return_data = $this->common->get_data($sql);
	// 	$this->data['customer_list'] = $return_data['result_data'];
	// 	// 取得主約
    //     $sql = "SELECT id,name,cost FROM agreement_product_list";

    //     $agreement_product_list = $this->common->get_data($sql);

    //     $this->data['agreement_product_list']=$agreement_product_list['result_data'];

    //     // 取得加購細項
    //     $sql = "SELECT id,name,cost FROM agreement_product_plus_list";
    //     $agreement_product_plus_list = $this->common->get_data($sql);
    //     $this->data['agreement_product_plus_list']=array();
    //     $this->data['agreement_product_plus_list_defalut_amount']=0;
    //     if(isset($agreement_product_plus_list['result_data'])&&count($agreement_product_plus_list['result_data'])>0){
    //         $this->data['agreement_product_plus_list']=$agreement_product_plus_list['result_data'];
    //         $this->data['agreement_product_plus_list_defalut_amount']=$agreement_product_plus_list['result_data'][0]['cost'];
    //     }
	// 	//取得編輯資料
    //     $this->data['data']= $this->getEditData($id);
	// 	$this->data['data']['id_edit']=$id;
    //     $this->load->view('/cms/customer/price_edit.html',$this->data);
	// }
	// /*
	// *修改報價的存貯
	// */
	// public function price_edit_check(){
	// 	// 輸入資料做XSS處理
    //     $not_xss_clean_data = array();
    //     $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

    //     // 強制移除最後1筆記錄
    //     $this->history_page->removeHistoryDesc();
	// 	//上傳檔案
	// 	if (isset($_FILES["quoted_price_file"]["tmp_name"])){
    //         // 記錄上傳資料
    //         $files_elem_name = 'quoted_price_file';                                       //上傳元素名稱
    //         $files_tmp_name = $_FILES["quoted_price_file"]["tmp_name"];                   
    //         $upload_config = array(
    //             'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
    //             'file_name' => 'customer_quoted_price_file_'.date("YmdHis".rand(1,999999)),
    //             'allowed_types' => '*',
    //             'max_size' => '102400000',
    //         );
    //         $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
	// 		$post_data["quoted_price_file"]=$result_data['file_name'];
    //     }else{
	// 		unset($post_data["quoted_price_file"]);
	// 	}

    //     // 取得選單資料
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

    //     // 整理輸入資料
    //     $append_data = array(
	// 		'create_time' => date('Y-m-d H:i:s'),
    //         'modifier' => $_SESSION['admin_info']['account'],
    //         'modify_time' =>  date('Y-m-d H:i:s'),
	// 	);
	// 	$sql = "SELECT customer_admin_id from customer where id =".intval($post_data["customer_id"]);
	// 	$admin_info=$this->common->get_data($sql);
	// 	$post_data["admin_id"]=$admin_info["result_data"][0]["customer_admin_id"];
	// 	$post_data["price_time"]=strtotime($post_data["price_time"]);
	// 	// 更新資料
	// 	$price_id=$post_data["id"];
	// 	$unset_data = array('auth', 'ci_csrf_token','products_map','product_plus_map','product_external_map','id');
	// 	$input_data_update = muki_data_arrange($post_data,$append_data,$unset_data);

    //     $data = array(
    //         'filed_data' => $input_data_update,
    //         'cond' => array('id' => $price_id)
    //     );
	// 	if (!$data["filed_data"]["quoted_price_file"]){
	// 		unset($data["filed_data"]["quoted_price_file"]);
	// 	}
    //     $res = $this->common->command('update','customer_quoted_price',$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","編輯{$menu_data['short_topic']}"));
	// 	//主約-先清後增
	// 	$data = array(
    //        'filed_data' => array(),
    //        'cond' => array('price_id' => $price_id)
    //     );
    //     // 資料刪除
    //     $this->common->command('delete','customer_product_map',$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
		
	// 	if(isset($post_data['products_map'])&& count($post_data['products_map'])>0){
    //         foreach ($post_data['products_map'] as $key =>$value){
    //             $arr = explode("%&&", $value);
    //             $product_id=$arr[0];
    //             $product_name=$arr[1];
    //             $cost=$arr[2];
    //             // 新增資料
    //             $insert_data = array(
    //                 'filed_data' => array(
    //                     'name'=>$product_name,
    //                     'price_id'=>$price_id,
    //                     'product_id'=>$product_id,
    //                     'cost'=>$cost,
    //                     'create_time' => date('Y-m-d H:i:s'),
    //                     'modify_time' => date('Y-m-d H:i:s'),
    //                     'modifier' => $_SESSION['admin_info']['account'],
    //                 ),
    //                 'cond' => array()
    //             );
    //             $res = $this->common->command('insert','customer_product_map',$insert_data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));
    //         }
    //     }
	// 	//項目-先清後增
	// 	$data = array(
    //        'filed_data' => array(),
    //        'cond' => array('price_id' => $price_id)
    //     );
    //     // 資料刪除
    //     $this->common->command('delete','customer_product_plus_map',$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
		
	// 	if(isset($post_data['product_plus_map'])&& count($post_data['product_plus_map'])>0){
    //         foreach ($post_data['product_plus_map'] as $key =>$value){
    //             $arr = explode("%&&", $value);
    //             $product_plus_id=$arr[0];
    //             $qty=$arr[1];
    //             $product_plus_name=$arr[2];
    //             $unit_price=$arr[3];
    //             $amount=$arr[4];
    //             $note=$arr[5];
    //             // 新增資料
    //             $insert_data = array(
    //                 'filed_data' => array(
    //                     'name'=>$product_plus_name,
    //                     'price_id'=>$price_id,
    //                     'product_plus_id'=>$product_plus_id,
    //                     'amount'=>$amount,
    //                     'qty'=>$qty,
    //                     'unit_price'=>$unit_price,
    //                     'note'=>$note,
    //                     'create_time' => date('Y-m-d H:i:s'),
    //                     'modify_time' => date('Y-m-d H:i:s'),
    //                     'modifier' => $_SESSION['admin_info']['account'],
    //                 ),
    //                 'cond' => array()
    //             );

    //             $res = $this->common->command('insert','customer_product_plus_map',$insert_data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));
    //         }
    //     }
	// 	//外部成本-先清後增
	// 	$data = array(
    //        'filed_data' => array(),
    //        'cond' => array('price_id' => $price_id)
    //     );
    //     // 資料刪除
    //     $this->common->command('delete','customer_product_external_map',$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
		
    //     if(isset($post_data['product_external_map'])&& count($post_data['product_external_map'])>0){
    //         foreach ($post_data['product_external_map'] as $key =>$value){
    //             $arr = explode("%&&", $value);
    //             $product_external_name=$arr[0];
    //             $amount=$arr[1];
    //             $note=$arr[2];
                
    //             // 新增資料
    //             $insert_data = array(
    //                 'filed_data' => array(
    //                     'name'=>$product_external_name,
    //                     'price_id'=>$price_id,
    //                     'product_external_id'=>0,
    //                     'amount'=>$amount,
    //                     'qty'=>1,
    //                     'unit_price'=>$amount,
    //                     'note'=>$note,
    //                     'create_time' => date('Y-m-d H:i:s'),
    //                     'modify_time' => date('Y-m-d H:i:s'),
    //                     'modifier' => $_SESSION['admin_info']['account'],
    //                 ),
    //                 'cond' => array()
    //             );

    //             $res = $this->common->command('insert','customer_product_external_map',$insert_data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));
    //         }
    //     }
	// 	$_SESSION['CMS_MESSAGE'] = '編輯成功';

    //     //設定一次性SESSION
    //     $this->session->mark_as_flash('CMS_MESSAGE');
    //     redirect($_SESSION['go_back_page']['url']);
	// }
	// /*
	// *取得編輯數據
	// */
	// public function getEditData($id){
	// 	$data = array(
    //         'id'=>0,
    //         'customer_id'=>'',
    //         'possibility'=>0,
    //         'quoted_price_file'=>'',
    //         'status' => 0,
    //         'price'=>0,
    //         'price_include_tax'=>0,
    //         'remark' => '',
    //         'admin_id' => 0,
    //         'price_time' => 0,
    //         'create_time' => '',
    //         'modifier' => '',
    //         'modify_time' => '',
    //         'products'=>array(),
    //         'plus_map'=>array(),
    //         'external_map'=>array(),
	// 		'product_cost'=>0,
	// 		'total_plus_cost'=>0,
	// 		'total_cost'=>0,
	// 		'total_external_cost'=>0,
	// 		'extra'=>0,
    //     );
    //     // 顯示主資料
    //     $sql = "SELECT * FROM customer_quoted_price AS av WHERE av.id = ?";
    //     $filter_data[] = $id;
    //     $result_data = $this->common->select_edit($sql,$filter_data);  
    //     foreach($result_data as $key =>$val){
    //         $data[$key]=$val;
    //     }
    //     $sql = "SELECT * FROM customer_product_map  WHERE price_id = ?";
    //     $filter_data = array($id);
    //     $result_data = $this->common->get_data($sql,$filter_data);
    //     $product=array();
	// 	$product_cost=0;
    //     foreach($result_data['result_data'] as $key =>$val ){
    //         //$product=($product=='')?'' :$product.' + ';
    //         //$product=$product.$val['name'].'$'.$val['cost'].'';
	// 		$product[$val["product_id"]]=$val;
	// 		$product_cost=$product_cost+$val['cost'];
    //     }
    //     $data['products']= $product;
    //     // 選購內容
    //     $sql = "SELECT * FROM customer_product_plus_map as appm 
    //                 WHERE appm.price_id = ?  ";
    //     $filter_data = array($id);
    //     $result_data = $this->common->get_data($sql,$filter_data);
    //     $data['plus_map']=array();
	// 	$total_plus_cost=0;
    //     foreach($result_data['result_data'] as $key =>$val ){
    //         $data['plus_map'][$val['id']] = $val;
	// 		$total_plus_cost=$total_plus_cost+$val['amount'];
    //     }
	// 	$data['total_plus_cost']=$total_plus_cost;
    //     // 外部成本
	// 	$total_external_cost=0;
    //     $sql = "SELECT * FROM customer_product_external_map as appm WHERE appm.price_id = ?  ";
    //     $filter_data = array($id);
    //     $result_data = $this->common->get_data($sql,$filter_data);     
    //     $data['external_map']=array();
    //     foreach($result_data['result_data'] as $key =>$val ){
    //         $data['external_map'][$val['id']] = $val;
	// 		$total_external_cost=$total_external_cost+$val['amount'];
    //     }
	// 	$data['total_external_cost']=$total_external_cost;
		
	// 	$total_cost=$product_cost+$total_plus_cost;
    //     $data['product_cost']=$product_cost;
	// 	$data['total_cost']=$total_cost;
	// 	$data['extra']=$data["price"]-$total_cost-$total_external_cost;
		
    //     return $data;
	// }
	// public function price_del($id){
	// 	$table_name = 'customer_quoted_price';
    //     if($id == ''){
    //         redirect($_SESSION['go_back_page']['url']);
    //     }
    //     // 不是陣列就轉為陣列
    //     if(!is_array($id)) {
    //         $id = array($id);
    //     }

    //     // 取得選單資料
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

    //     foreach ($id as $key => $value) {
    //         $data = array(
    //             'filed_data' => array(),
    //             'cond' => array('id' => $value)
    //         );
    //         // 資料刪除
    //         $this->common->command('delete',$table_name,$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
	// 		//主约、项目、外部成本
	// 		$data = array(
    //             'filed_data' => array(),
    //             'cond' => array('price_id' => $value)
    //         );
	// 		$this->common->command('delete','customer_product_map',$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
	// 		$this->common->command('delete','customer_product_external_map',$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
	// 		$this->common->command('delete','customer_product_plus_map',$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
    //     }
		
    //     redirect($_SESSION['go_back_page']['url']);
	// }
	// /*
	// *客戶詳情
	// */
	// public function customer_detail($id){
	// 	// 定義選單
    //     $_SESSION['left_list_main_class'] = 'cms_customer';
    //     $_SESSION['left_list_sub_class'] = 'customer_list';
    //     //權限判斷
    //     auth_check($_SESSION['left_list_sub_class']);
	// 	$this->data["id"]=$id;
    //     // 取得選單名稱
    //     $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
    //     $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];
	// 	//定義自身頁面標題
    //     $this->data['own_pages_title'] = "客戶詳情{$menu_topic}";                                                               
    //     $this->data['check_pages_url'] = "/{$this->data['uri_first']}/customer_edit_check";

    //     // 定義返回上頁網址
    //     $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

    //     // 取得麵包屑
    //     $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

    //     // 顯示資料
    //     $sql = "SELECT * FROM customer WHERE id = ? ";
    //     $filter_data = array($id);
		
    //     $result_data = $this->common->select_edit($sql,$filter_data);
    //     $this->data['form_list'] = $result_data;
	// 	//取得電訪、拜訪、報價記錄
	// 	$sql = "SELECT * FROM customer_contact as cc WHERE cc.customer_id = ?  ";
    //     $filter_data = array($id);
    //     $result_data = $this->common->get_data($sql,$filter_data);
	// 	$this->data["contact_count"]=$result_data["num_rows"];
    //     $this->data['contact_list'] = $result_data["result_data"];
		
	// 	$sql = "SELECT * FROM customer_visit as cc WHERE cc.customer_id = ?  ";
    //     $result_data = $this->common->get_data($sql,$filter_data);
	// 	$this->data["visit_count"]=$result_data["num_rows"];
    //     $this->data['visit_list'] = $result_data["result_data"];
		
	// 	$sql = "SELECT * FROM customer_quoted_price as cc WHERE cc.customer_id = ?  ";
    //     $result_data = $this->common->get_data($sql,$filter_data);
	// 	$this->data["price_count"]=$result_data["num_rows"];
    //     $this->data['price_list'] = $result_data["result_data"];
        
		
    //     $this->load->view('/cms/customer/customer_detail.html',$this->data);
	// }
	
	/*
	*自動新增客戶
	*/
	public function auto_add_customer($data){
		if ($data["customer_id"]=="other"){
			//新增
			$sql = "SELECT * FROM customer as cc WHERE cc.customer_name = ?  ";
			$filter_data = array($data["customer_name"]);
			$result_data = $this->common->get_data($sql,$filter_data);
			if ($result_data["result_data"]){
				$customer_id=$result_data["result_data"][0]["id"];
			}else{
				if ($data["customer_name"]){
					$post_data=array();
					$post_data["customer_name"]=$data["customer_name"];
					$post_data["customer_admin_id"]=$_SESSION['admin_info']['id'];
					$post_data["customer_level"]=0;
					$post_data["customer_source"]=0;
					$post_data["customer_want_product"]=0;
					$append_data = array(
						'create_time' => date('Y-m-d H:i:s'),
						'modifier' => $_SESSION['admin_info']['account']
					);
					$unset_data = array();
					$input_data = muki_data_arrange($post_data,$append_data,$unset_data);

					// 新增資料
					$data = array(
						'filed_data' => $input_data,
						'cond' => array()
					);
					// 取得選單資料
					$menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
					$menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];
					$res = $this->common->command('insert','customer',$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));
					$customer_id=$res['value'];
				}else{
					echo "當客戶選擇為其他進，客戶名稱不能為空";
					exit();
				}
			}
			return $customer_id;
		}else{
			return false;
		}        
	}

    private function deleteDirectory($dir) {
        if (!file_exists($dir)) {
            return true;
        }

        if (!is_dir($dir)) {
            return unlink($dir);
        }

        foreach (scandir($dir) as $item) {
            if ($item == '.' || $item == '..') {
                continue;
            }

            if (!$this->deleteDirectory($dir . DIRECTORY_SEPARATOR . $item)) {
                return false;
            }
        }

        return rmdir($dir);
    }

    public function front_redirect($type = '', $customer_id = '', $id='') {
        // 檢查 $type 和 $customer_id 是否為空
        if (empty($type) || empty($customer_id)) {
            $_SESSION['CMS_MESSAGE'] = '錯誤, 頁面類型及資料id不可為空';
            // 設定一次性 SESSION
            $this->session->mark_as_flash('CMS_MESSAGE');
            // 導回前頁
            redirect($_SESSION['go_back_page']['url']);
            return;
        }
    
        // 將 $customer_id 設定為 $_SESSION["uid"]
        $_SESSION["uid"] = $customer_id;
    
        // 根據 $type 的值進行導向
        switch ($type) {
            case 'case':
                if($id!=''){
                    redirect("/photos/detail/{$id}"); // 當 $type 是 'case' 且有資料id時導向資料頁
                }
                redirect('/photos/index'); // 當 $type 是 'case' 時導向 /photos/index
                break;
    
            case 'wedding':
                if($id!=''){
                    redirect("/wedding/detail/{$id}"); // 當 $type 是 'case' 且有資料id時導向資料頁
                }
                redirect('/wedding/index'); // 當 $type 是 'wedding' 時導向 /wedding/index
                break;
    
            default:
                // 其餘情況，報錯並導回前頁
                $_SESSION['CMS_MESSAGE'] = '頁面類型錯誤';
                // 設定一次性 SESSION
                $this->session->mark_as_flash('CMS_MESSAGE');
                redirect($_SESSION['go_back_page']['url']);
                break;
        }
    }
    
}
