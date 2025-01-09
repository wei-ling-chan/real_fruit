<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_appointment extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->load->model("cms_admin");
		$admin_user_list=$this->cms_admin->get_sub_list($_SESSION['admin_info']["id"]);
        //下拉選項-管理員
        $this->data['admin_user_list']=$admin_user_list;
        $this->data['admin_info']=$_SESSION['admin_info'];
		// 驗證是否有登入
		$this->is_login('cms/login');
	}
	//系统设置
	public function setting(){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_appointment';
        $_SESSION['left_list_sub_class'] = 'setting';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);
        $this->data['own_pages_title'] = "系统设置";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/setting_check";
        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);
        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
		
		$data = array(
            'restaurant_name'=>'',
            'restaurant_logo'=>'',
            'restaurant_banner'=>'',
            'opentime_start'=>'',
            'opentime_end'=>'',
			'opentime'=>'0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0',
            'restaurant_address'=>'',
            'restaurant_phone'=>'',
            'restaurant_meal_time' => 30,
            'restaurant_person_available'=>0,
            'booking_min'=>1,
            'booking_max' => 8,
            'email_first_subject' => '',
            'email_success_subject' => '',
            'email_fail_subject' => '',
            'email_manage_subject' => '',
            'receive_mail' => '',
        );
		$sql = "SELECT * FROM appointment_setting";
		$result_data = $this->common->get_data($sql);
		if ($result_data["result_data"]){
			foreach($result_data["result_data"] as $item){
				$data[$item["key_name"]]=$item["key_value"];
			}
		}
		//時間處理
		$data["opentime"]=explode(",",$data["opentime"]);
		$this->data['data']=$data;
        $this->load->view('/cms/appointment/setting.html',$this->data);
	}
	//系統設置保存
	public function setting_check(){
		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
		//處理時間
		$opentime_array=array();
		for($i=0;$i<48;$i++){
			if (isset($post_data["time".$i])){
				$opentime_array[]=1;
			}else{
				$opentime_array[]=0;
			}
			unset($post_data["time".$i]);
		}
		$post_data["opentime"]=implode(",",$opentime_array);
		//存貯LOGO
		if ($_FILES["restaurant_logo"]["tmp_name"]){
            // 記錄上傳資料
            $files_elem_name = 'restaurant_logo';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["restaurant_logo"]["tmp_name"];                   
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => 'logo_file_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );
            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
			$post_data["restaurant_logo"]=$result_data['file_name'];
        }else{
			unset($post_data["restaurant_logo"]);
		}
		//存貯banner
		if ($_FILES["restaurant_banner"]["tmp_name"]){
            // 記錄上傳資料
            $files_elem_name = 'restaurant_banner';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["restaurant_banner"]["tmp_name"];                   
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => 'logo_file_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );
            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
			$post_data["restaurant_banner"]=$result_data['file_name'];
        }else{
			unset($post_data["restaurant_banner"]);
		}

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 整理輸入資料
        $append_data = array();
        $unset_data = array('auth', 'ci_csrf_token');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);
		if ($input_data){
			foreach($input_data as $k=>$v){
				$sql = "SELECT * FROM appointment_setting WHERE key_name = '".$k."' ";
				$result_data = $this->common->get_data($sql);
				if (!$result_data["result_data"]){
					//新增
					$info=array();
					$info["key_name"]=$k;
					$info["key_value"]=$v;
					$data = array(
						'filed_data' => $info,
						'cond' => array()
					);
					$res = $this->common->command('insert','appointment_setting',$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));
				}else{
					//修改
					$info=array();
					$info["key_name"]=$k;
					$info["key_value"]=$v;
					$id=$result_data["result_data"][0]["id"];
					$data = array(
						'filed_data' => $info,
						'cond' => array('id' => $id)
					);
					$res = $this->common->command('update','appointment_setting',$data,'cms_update_after',array("{$menu_data['short_name']}_ADD","修改{$menu_data['short_topic']} ID: ({$id})"));
				}
			}
		}
		$_SESSION['CMS_MESSAGE'] = '系統設置成功';
        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');
        redirect("/cms_appointment/setting");
	}
	//假日设定
	public function holiday($page=1){
		/*
		原假日主頁取消，先保留
		使用新增做為預設顯示
		
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_appointment';
        $_SESSION['left_list_sub_class'] = 'holiday';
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
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/holiday_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/admin_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "holiday_list";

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
        $sql = "SELECT * FROM appointment_holiday ";

        $filter_data = array();        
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
            // 定義每筆資料的操作連結
            $value['edit_url'] =  "/{$this->data['uri_first']}/holiday_edit/{$value['id']}";
            $value['del_url'] =  "/{$this->data['uri_first']}/holiday_del/{$value['id']}";
            $this->data['table_list'][$key] = $value;
        }
        $this->load->view('/cms/appointment/holiday.html',$this->data);
		*/
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_appointment';
        $_SESSION['left_list_sub_class'] = 'holiday';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);
        $this->data['own_pages_title'] = "新增假日";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/holiday_add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);
        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
		
        $this->load->view('/cms/appointment/holiday_add.html',$this->data);
	}
	//新增假日
	public function holiday_add(){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_appointment';
        $_SESSION['left_list_sub_class'] = 'holiday';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);
        $this->data['own_pages_title'] = "新增假日";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/holiday_add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
        $this->load->view('/cms/appointment/holiday_add.html',$this->data);
	}
	//保存新增假日
	public function holiday_add_check(){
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
        $res = $this->common->command('insert','appointment_holiday',$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));
		$_SESSION['CMS_MESSAGE'] = '新增成功';

        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');
        redirect($_SESSION['go_back_page']['url']);
	}
	//編輯假日
	public function holiday_edit($id){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_appointment';
        $_SESSION['left_list_sub_class'] = 'holiday';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];
		//定義自身頁面標題
        $this->data['own_pages_title'] = "修改{$menu_topic}";                                                               
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/holiday_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM appointment_holiday WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;
        $this->load->view('/cms/appointment/holiday_edit.html',$this->data);
	}
	//保存編輯假日
	public function holiday_edit_check(){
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
        $res = $this->common->command('update','appointment_holiday',$data,'cms_update_after',array("{$menu_data['short_name']}_ADD","修改{$menu_data['short_topic']} ID: ({$id})"));
        redirect($_SESSION['go_back_page']['url']);
	}
	//刪除假日
	public function holiday_del($id){
		$table_name = 'appointment_holiday';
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
	//開啟或關閉時段
	public function singlehour($page=1){
		/*舊版本添加時間列表
		
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_appointment';
        $_SESSION['left_list_sub_class'] = 'singlehour';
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

        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/hour_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/admin_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "hour_list";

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
        $sql = "SELECT * FROM appointment_hour ";

        $filter_data = array();        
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
            // 定義每筆資料的操作連結
			if ($value["status"]==1){
				$value["status"]="關閉";
			}else{
				$value["status"]="開啟";
			}
            $value['edit_url'] =  "/{$this->data['uri_first']}/hour_edit/{$value['id']}";
            $value['del_url'] =  "/{$this->data['uri_first']}/hour_del/{$value['id']}";
            $this->data['table_list'][$key] = $value;
        }
        $this->load->view('/cms/appointment/hour.html',$this->data);
		*/
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_appointment';
        $_SESSION['left_list_sub_class'] = 'singlehour';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);
        $this->data['own_pages_title'] = "新增開啟或關閉時段";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/hour_add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);
        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
        $this->load->view('/cms/appointment/hour.html',$this->data);
	}
	//新增開啟或關閉時段
	public function hour_add(){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_appointment';
        $_SESSION['left_list_sub_class'] = 'singlehour';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);
        $this->data['own_pages_title'] = "新增開啟或關閉時段";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/hour_add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);
        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
        $this->load->view('/cms/appointment/hour_add.html',$this->data);
	}
	//新增開啟或關閉時段保存
	public function hour_add_check(){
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
		//判斷記錄是否存在，不重複添加
		$sql = "SELECT * FROM appointment_hour where date='".$input_data["date"]."' and time='".$input_data["time"]."'";
		$result_data1 = $this->common->get_data($sql);
		if ($result_data1["result_data"]){
			$_SESSION['CMS_MESSAGE'] = '這種記錄已存在，已過濾重複數據';
			//設定一次性SESSION
			$this->session->mark_as_flash('CMS_MESSAGE');
			redirect($_SESSION['go_back_page']['url']);
		}else{
			$res = $this->common->command('insert','appointment_hour',$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));
			$_SESSION['CMS_MESSAGE'] = '新增成功';

			//設定一次性SESSION
			$this->session->mark_as_flash('CMS_MESSAGE');
			redirect($_SESSION['go_back_page']['url']);
		}
	}
	//修改數據
	public function hour_edit($id){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_appointment';
        $_SESSION['left_list_sub_class'] = 'singlehour';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];
		//定義自身頁面標題
        $this->data['own_pages_title'] = "修改{$menu_topic}";                                                               
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/hour_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM appointment_hour WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;
		$option=$this->get_option($result_data['date'],$result_data['time']);
		$this->data['option']=$option["content"];
        $this->load->view('/cms/appointment/hour_edit.html',$this->data);
	}
	//修改時段數據的保存
	public function hour_edit_check(){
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
        $res = $this->common->command('update','appointment_hour',$data,'cms_update_after',array("{$menu_data['short_name']}_ADD","修改{$menu_data['short_topic']} ID: ({$id})"));
        redirect($_SESSION['go_back_page']['url']);
	}
	//時段的刪除
	public function hour_del($id){
		$table_name = 'appointment_hour';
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
	//待審核管理
	public function auditlist($page=1){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_appointment';
        $_SESSION['left_list_sub_class'] = 'auditlist';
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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/holiday_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/admin_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "holiday_list";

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
        $sql_all = "SELECT * FROM appointment_list where 1=1";
		

        // 待審核
        $sql_wait= $sql_all." AND status=0";
		$this->data['data']['data_wait'] = $this->getListData($this->data,$sql_wait,$page);
		$table_list=array();
        foreach ($this->data['data']['data_wait']['table_list'] as $key =>$value){
            $value['edit_url'] =  "/{$this->data['uri_first']}/appointment_handle/{$value['id']}";
            $table_list[$key]=$value;
        }
        $this->data['data']['data_wait']['table_list']=$table_list;
        $this->data['data']['data_wait']['nav_name'] = '待審核('.count($this->data['data']['data_wait']['table_list']).')';
        // 已通過
        $sql_pass=$sql_all." AND status=1";
		$this->data['data']['data_pass'] = $this->getListData($this->data,$sql_pass,$page);
		$table_list=array();
        foreach ($this->data['data']['data_pass']['table_list'] as $key =>$value){
            $value['edit_url'] =  "/{$this->data['uri_first']}/appointment_handle/{$value['id']}";
            $table_list[$key]=$value;
        }
        $this->data['data']['data_pass']['table_list']=$table_list;
        $this->data['data']['data_pass']['nav_name'] = '已通過('.count($this->data['data']['data_pass']['table_list']).')';
        // 已拒絕
        $sql_refuse=$sql_all." AND status=2";
		$this->data['data']['data_refuse'] = $this->getListData($this->data,$sql_refuse,$page);
		$table_list=array();
        foreach ($this->data['data']['data_refuse']['table_list'] as $key =>$value){
            $value['edit_url'] =  "/{$this->data['uri_first']}/appointment_handle/{$value['id']}";
            $table_list[$key]=$value;
        }
        $this->data['data']['data_refuse']['table_list']=$table_list;
		
        $this->data['data']['data_refuse']['nav_name'] = '已拒絕('.count($this->data['data']['data_refuse']['table_list']).')';
        // 已確認
        $sql_sure=$sql_all."  AND status=3";
		$this->data['data']['data_sure'] = $this->getListData($this->data,$sql_sure,$page);
		
		$table_list=array();
        foreach ($this->data['data']['data_sure']['table_list'] as $key =>$value){
            $value['edit_url'] =  "/{$this->data['uri_first']}/appointment_handle/{$value['id']}";
            $table_list[$key]=$value;
        }
        $this->data['data']['data_sure']['table_list']=$table_list;
		
        $this->data['data']['data_sure']['nav_name'] = '已確認('.count($this->data['data']['data_sure']['table_list']).')';
        // 已取消
        $sql_cancel=$sql_all." AND status=4";
		$this->data['data']['data_cancel'] = $this->getListData($this->data,$sql_cancel,$page);
		$table_list=array();
        foreach ($this->data['data']['data_cancel']['table_list'] as $key =>$value){
            $value['edit_url'] =  "/{$this->data['uri_first']}/appointment_handle/{$value['id']}";
            $table_list[$key]=$value;
        }
        $this->data['data']['data_cancel']['table_list']=$table_list;
		
        $this->data['data']['data_cancel']['nav_name'] = '已取消('.count($this->data['data']['data_cancel']['table_list']).')';
		//已結束
		$sql_cancel=$sql_all." AND date <'".date('Y-m-d')."'";
		$this->data['data']['data_over'] = $this->getListData($this->data,$sql_cancel,$page);
		
		$table_list=array();
        foreach ($this->data['data']['data_over']['table_list'] as $key =>$value){
            $value['edit_url'] =  "/{$this->data['uri_first']}/appointment_handle/{$value['id']}";
            $table_list[$key]=$value;
        }
        $this->data['data']['data_over']['table_list']=$table_list;
		
        $this->data['data']['data_over']['nav_name'] = '已結束('.count($this->data['data']['data_over']['table_list']).')';
		
		
		//全部
        $this->data['data']['data_all'] = $this->getListData($this->data,$sql_all,$page);
		
		$table_list=array();
        foreach ($this->data['data']['data_all']['table_list'] as $key =>$value){
            $value['edit_url'] =  "/{$this->data['uri_first']}/appointment_handle/{$value['id']}";
            $table_list[$key]=$value;
        }
        $this->data['data']['data_all']['table_list']=$table_list;
		
        $this->data['data']['data_all']['nav_name'] = '全部('.count($this->data['data']['data_all']['table_list']).')';

        // 整理資料
        foreach ($this->data['table_list'] as $key => $value) {
            // 定義每筆資料的操作連結
            $value['edit_url'] =  "/{$this->data['uri_first']}/appointment_handle/{$value['id']}";
            $this->data['table_list'][$key] = $value;
        }
        $this->load->view('/cms/appointment/auditlist.html',$this->data);
	}
	//審核處理
	public function appointment_handle($id){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_appointment';
        $_SESSION['left_list_sub_class'] = 'auditlist';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];
		//定義自身頁面標題
        $this->data['own_pages_title'] = "審核{$menu_topic}";                                                               
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/handle_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM appointment_list WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;
        $this->load->view('/cms/appointment/appointment_handle.html',$this->data);
	}
	//審核保存
	public function handle_check(){
		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];
		$id = $post_data['id'];
       //验证码
	   $validate_code=md5(uniqid());
		$post_data["validate_code"]=$validate_code;
		 //验证码
        $unset_data = array('id','auth', 'ci_csrf_token');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);
		
		

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );
        $res = $this->common->command('update','appointment_list',$data,'cms_update_after',array("{$menu_data['short_name']}_ADD","修改{$menu_data['short_topic']} ID: ({$id})"));
		//發送郵件等處理
		$sql = "SELECT * FROM appointment_list where id='".$id."'";
		$result_data = $this->common->get_data($sql);
		$order_info=$result_data["result_data"][0];
		if ($result_data["result_data"][0]["email"]){
			$email=$order_info["email"];
			$config=$this->get_config();
			$this->load->library('message');
			if ($post_data["status"]==1){
				//通過-發送給訂餐人，供訂餐人再次確認或取消
				$send_data=array();
				$content=file_get_contents("application/views/booking/email_success.html");
				$domain = $_SERVER['HTTP_HOST'];
				$domain="http://".$domain;
				$tag=$order_info;
				$tag["confirm"]=$domain."/booking/confirm/".$validate_code;
				$content=$this->email_tag_replace($content,$tag);
				$send_data["email"]=$email;
				$send_data["subject"]=$config["email_success_subject"];
				$send_data["content"]=$content;
				$data = $this->message->booking_email($send_data);
			}else{
				//拒絕-發送給訂餐人通知
				$send_data=array();
				$content=file_get_contents("application/views/booking/email_fail.html");
				$content=$this->email_tag_replace($content,$order_info);
				$send_data["email"]=$email;
				$send_data["subject"]=$config["email_fail_subject"];
				$send_data["content"]=$content;
				$data = $this->message->booking_email($send_data);
			}
		}
		//回寫訂單數量
		$sql = "SELECT * FROM appointment_available where date='".$order_info["date"]."' and time='".$order_info["time"]."'";
		$result_data = $this->common->get_data($sql);	
		if ($result_data["result_data"]){
			$num=$result_data["result_data"][0]["order_count"];
			$save=array();
			$save["order_count"]=$num+$order_info["numbers"];
			$data = array(
				'filed_data' => $save,
				'cond' => array('id' => $result_data["result_data"][0]["id"])
			);
			$res = $this->common->command('update','appointment_available',$data);
		}
        redirect($_SESSION['go_back_page']['url']);
	}
	//已完成預約顧客的行事曆
	public function confirmlist(){
		// 定義選單
        $_SESSION['left_list_main_class'] = 'cms_appointment';
        $_SESSION['left_list_sub_class'] = 'confirmlist';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];
		//定義自身頁面標題
        $this->data['own_pages_title'] = "{$menu_topic}";                                                               
        $this->data['check_pages_url'] = "#";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();
		
		
        // 定義資料庫搜尋
		$start=date('Y-m-d',mktime(0,0,0,date("m"),0,date("Y")));
		$end=date('Y-m-d',mktime(0,0,0,date("m")+1,0,date("Y")));
        $sql = "SELECT * FROM appointment_list  WHERE (date>".$start." OR date<".$end.") order by date";
		$return_data = $this->common->get_data($sql);
		//CALENDAR JSON
		$json=array();
		$list=$return_data['result_data'];
		foreach($return_data['result_data'] as $key=>$item){
			if (in_array($item["status"],[0,1,3])){
				$info=array();
				$info["id"]=$item["id"];
				$info["start"]=$item["date"]." ".$item["time"];
				$info["end"]=date('Y-m-d H:i:s',strtotime($info["start"])+3600);
				//关于颜色的定义
				$color_name="color".$item["phone"];
				if (isset($_SESSION[$color_name])){
					$color=$_SESSION[$color_name];
				}else{
					$color=$this->generateRandomColor();
					$_SESSION[$color_name]=$color;
				}
				if ($item["status"]==0){
					$info["title"]=$item["linkman"]."待審(".$item["numbers"]."人)";
					//$info["backgroundColor"]="#26bf94";
					//$info["borderColor"]="#26bf94";
					$info["backgroundColor"]=$color;
					$info["borderColor"]=$color;
					$info["url"]="/cms_appointment/appointment_handle/".$item["id"];
				}elseif($item["status"]==1){
					$info["title"]=$item["linkman"]."通過(".$item["numbers"]."人)";
					//$info["backgroundColor"]="#f5b849";
					//$info["borderColor"]="#f5b849";
					$info["backgroundColor"]=$color;
					$info["borderColor"]=$color;
				}else{
					$info["title"]=$item["linkman"]."確認(".$item["numbers"]."人)";
					//$info["backgroundColor"]="#23b7e5";
					//$info["borderColor"]="#23b7e5";
					$info["backgroundColor"]=$color;
					$info["borderColor"]=$color;
				}
				$info["description"]=$item["note"];
				$json[]=$info;
			}else{
				unset($list[$key]);
			}
		}
		//增加预订
		$status_array=array("等待審核","已通過","已拒絕","已確認","已取消");
		
		$this->data['contact_list'] = $list;
		$this->data['status'] = $status_array;
		$this->data["json"]=$json;
		//新增可直接增加部分所需
        $this->load->view('/cms/appointment/confirmlist.html',$this->data);
	}
	
	
	
	
	
	
	
	//AJAX取得日期選項()
	public function ajax_month(){
		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
		//首先判斷這天是不是營業
		$info=$this->get_month($post_data["date"]);
		echo json_encode($info);
	}
	//取得月份選項
	public function get_month($month){
		$start_time=strtotime($month."-1");
		$month=date("m",$start_time);
		$year=date("Y",$start_time);
		$max_day=date("t",strtotime($start_time));
		$option_str="";
		for($i=1;$i<=$max_day;$i++){
			$date=date("Y-m-d",mktime(0,0,0,$month,$i,$year));
			//查詢是否放假如果放假就列出來。
			$sql = "SELECT * FROM appointment_holiday where date='".$date."'";
			$result_data = $this->common->get_data($sql);
			$week_array=array('日','一','二','三','四','五','六');
			$date_str=date('n/d',strtotime($date));
			$week_num=date('w',strtotime($date));
			$date_str=$date_str."(".$week_array[$week_num].")";
			if ($result_data["result_data"]){
				$option_str.='<div class="col-4"><div class="row"><label class="col-3">'.$date_str.'</label><div class="col-9" style="padding-top:10px;"><input type="checkbox" name="time[]" class="time_switch" data-id="'.$date.'" /></div></div></div>';
			}else{
				$option_str.='<div class="col-4"><div class="row"><label class="col-3">'.$date_str.'</label><div class="col-9" style="padding-top:10px;"><input type="checkbox" name="time[]" class="time_switch" checked data-id="'.$date.'" /></div></div></div>';
			}
		}
		$return=array();
		$return["code"]=200;
		$return["content"]=$option_str;
		return $return;
	}
	//處理
	public function ajax_month_update(){
		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
		// 添加或刪除資料
        if($post_data["value"]==0){
			$post_data["date"]=$post_data["id"];
			$append_data = array(
				'create_time' => date('Y-m-d H:i:s'),
				'modifier' => $_SESSION['admin_info']['account']
			);
			$unset_data = array('auth', 'ci_csrf_token','id','value');
			$input_data = muki_data_arrange($post_data,$append_data,$unset_data);
			// 新增資料
			$data = array(
				'filed_data' => $input_data,
				'cond' => array()
			);
			$res = $this->common->command('insert','appointment_holiday',$data);
		}else{
			//刪除資料
			$data = array(
                'filed_data' => array(),
                'cond' => array('date' => $post_data["id"])
            );
            // 資料刪除
            $this->common->command('delete','appointment_holiday',$data);
		}
	}
	
	//AJAX獲取日期小時選項
	public function ajax_hour(){
		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
		//首先判斷這天是不是營業
		$info=$this->get_option($post_data["date"]);
		echo json_encode($info);
	}
	
	//AJAX更新
	public function ajax_update(){
		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
		// 修改資料
		$input_data=array();
		$input_data["status"]=$post_data["value"];
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $post_data["id"])
        );
        $res = $this->common->command('update','appointment_available',$data);
	}
	
	
	// 取得列表資料 
    function getListData($data,$sql,$page=1,$order_by='id DESC ')
    {
        
        $getListData=array();
        $filter_data = array();
        $getListData['table_list']=array();
        // 定義關鍵字搜尋
        if($data["keyword"] != "") {
            $sql .=" and date='".$data["keyword"]."'";
        }
        $sql.= " ORDER BY {$order_by} ";
        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $data['own_pages_url'],     //分頁URL
            'per_page' => 100,                               //每頁顯示筆數
            'uri_segment' => 3,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得資料
        $return_data = $this->common->select_pages($sql,$filter_data,$page_variable);
        $data['table_list'] = $return_data['table_list'];
        $data['total_rows'] = $return_data['total_rows'];
        $data['total_page'] = $return_data['total_page'];
        return $data;
    }
	
	//新版本的時間check
	public function get_option($date,$current=0){
		//首先判斷這天是不是營業
		$sql = "SELECT * FROM appointment_holiday where date='".$date."'";
		$result_data = $this->common->get_data($sql);
		if ($result_data["result_data"]){
			$return=array();
			$return["code"]=100;
			$return["content"]='您所選擇的日期是未營業，如需要在該日營業請在假日裏刪除這天的記錄！';
			return $return;
			exit();
		}
		$sql = "SELECT * FROM appointment_available where date='".$date."'";
		$result_data = $this->common->get_data($sql);
		$config=$this->get_config();
		if ($result_data["result_data"]){
			//有記錄，讀取
			$hour_data=$result_data["result_data"];
		}else{
			//沒有記錄，要新增
			$hour_array=explode(",",$config["opentime"]);
			for($i=0;$i<48;$i++){
				//製作記錄
				$current_time=date('H:i',mktime(0,$i*30,0,0,0,0));
				$info=array();
				$info["date"]=$date;
				$info["time"]=$current_time;
				$info["order_count"]=0;
				$info["status"]=$hour_array[$i];
				$data = array(
						'filed_data' => $info,
						'cond' => array()
				);
				$res = $this->common->command('insert','appointment_available',$data);
			}
			//存貯了再取
			$sql = "SELECT * FROM appointment_available where date='".$date."'";
			$result_data = $this->common->get_data($sql);
			$hour_data=$result_data["result_data"];
		}
		//循環查找是否存在強制開啟或關閉
		$option_str="";
		foreach($hour_data as $item){
			if ($item["status"]==1){
				$option_str.='<div class="col-3"><div class="row"><label class="col-3">'.date('H:i',strtotime($item["time"])).'</label><div class="col-9" style="padding-top:10px;"><input type="checkbox" name="time[]" class="time_switch" checked data-id="'.$item["id"].'" /></div></div></div>';
			}else{
				$option_str.='<div class="col-3"><div class="row"><label class="col-3">'.date('H:i',strtotime($item["time"])).'</label><div class="col-9" style="padding-top:10px;"><input type="checkbox" name="time[]" class="time_switch" data-id="'.$item["id"].'" /></div></div></div>';
			}
		}
		$return=array();
		$return["code"]=200;
		$return["content"]=$option_str;
		return $return;
	}
	//可以重複利用的option
	public function get_option_old($date,$current=0){
		//首先判斷這天是不是營業
		$sql = "SELECT * FROM appointment_holiday where date='".$date."'";
		$result_data = $this->common->get_data($sql);
		if ($result_data["result_data"]){
			$return=array();
			$return["code"]=100;
			$return["content"]='您所選擇的日期是未營業，如需要在該日營業請在假日裏刪除這天的記錄！';
			return $return;
			exit();
		}
		$sql = "SELECT * FROM appointment_available where date='".$date."'";
		$result_data = $this->common->get_data($sql);
		$config=$this->get_config();
		if ($result_data["result_data"]){
			//有記錄，讀取
			$hour_data=$result_data["result_data"];
		}else{
			//沒有記錄，要新增
			$hour_data=array();
			//開始的時間點確定
			$start_minute=intval(date("i",strtotime($config["opentime_start"])));
			if ($start_minute==0){
				//時分秒月日年
				$start_time=mktime($config["opentime_start_number"],0,0,date("m"),date("d"),date("Y"));
			}elseif($start_minute>0 and $start_minute<=30){
				$start_time=mktime($config["opentime_start_number"],30,0,date("m"),date("d"),date("Y"));
			}else{
				$start_time=mktime($config["opentime_start_number"]+1,0,0,date("m"),date("d"),date("Y"));
			}
			for($i=0;$i<=$config["hours_day"];$i++){
				//製作記錄
				$temp_time=mktime(date("H",$start_time),date("i",$start_time)+$i*$config["restaurant_meal_time"],date("s",$start_time),date("m"),date("d"),date("Y"));
				$current_time=date("H:i",$temp_time);
				$info=array();
				$info["date"]=$date;
				$info["time"]=$current_time;
				$info["order_count"]=0;
				$data = array(
						'filed_data' => $info,
						'cond' => array()
				);
				$res = $this->common->command('insert','appointment_available',$data);
				$hour_data[]=$info;
			}
		}
		//循環查找是否存在強制開啟或關閉
		$option_str="";
		foreach($hour_data as $item){
			if ($current==$item["time"]){
				$s=' selected="selected"';
			}else{
				$s="";
			}
			$sql = "SELECT * FROM appointment_hour where date='".$date."' and time='".$item["time"]."'";
			$result_data1 = $this->common->get_data($sql);
			if ($result_data1["result_data"]){
				if ($result_data1["result_data"][0]["status"]==1){
					$option_str.='<option value="'.$item["time"].'"'.$s.'>'.$item["time"].'(當前訂單數'.$item["order_count"].')---強制關閉</option>';
				}else{
					$option_str.='<option value="'.$item["time"].'"'.$s.'>'.$item["time"].'(當前訂單數'.$item["order_count"].')---強制開啟</option>';
				}
			}else{
				if (intval($item["order_count"]) < intval($config["restaurant_person_available"])){
					$option_str.='<option value="'.$item["time"].'"'.$s.'>'.$item["time"].'(當前訂單數'.$item["order_count"].')---開啟</option>';
				}else{
					$option_str.='<option value="'.$item["time"].'"'.$s.'>'.$item["time"].'(當前訂單數'.$item["order_count"].')---關閉</option>';
				}
			}
		}
		$return=array();
		$return["code"]=200;
		$return["content"]=$option_str;
		return $return;
	}
	//生成系統配置
	public function get_config(){
		$data = array(
            'restaurant_name'=>'',
            'opentime_start'=>'',
            'opentime_end'=>'',
			'opentime'=>'0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0',
            'restaurant_address'=>'',
            'restaurant_phone'=>'',
            'restaurant_meal_time' => 30,
            'restaurant_person_available'=>0,
            'booking_min'=>1,
            'booking_max' => 8,
            'email_host' => '',
            'email_username' => '',
            'email_password' => '',
            'email_port' => '',
            'receive_mail' => '',
        );
		$sql = "SELECT * FROM appointment_setting";
		$result_data = $this->common->get_data($sql);
		if ($result_data["result_data"]){
			foreach($result_data["result_data"] as $item){
				$data[$item["key_name"]]=$item["key_value"];
			}
		}
		if ($data["opentime_start"]){
			$data["opentime_start_number"]=intval(date("H",strtotime($data["opentime_start"])));
		}
		if ($data["opentime_end"]){
			$data["opentime_end_number"]=intval(date("H",strtotime($data["opentime_end"])));
		}
		//每天订餐时段数
		if ($data["restaurant_meal_time"]==60){
			$data["hours_day"]=($data["opentime_end_number"] - $data["opentime_start_number"]);
		}else{
			$data["hours_day"]=($data["opentime_end_number"] - $data["opentime_start_number"])*2;
		}
		return $data;
	}
	//郵件標籤處理
	public function email_tag_replace($content,$data){
		$content=str_replace("{linkman}",$data["linkman"],$content);
		$content=str_replace("{date}",$data["date"],$content);
		$content=str_replace("{time}",$data["time"],$content);
		$content=str_replace("{numbers}",$data["numbers"],$content);
		$content=str_replace("{phone}",$data["phone"],$content);
		$content=str_replace("{email}",$data["email"],$content);
		$content=str_replace("{note}",$data["note"],$content);
		if (isset($data["manage"])){
			$content=str_replace("{manage}",$data["manage"],$content);
		}
		if (isset($data["confirm"])){
			$content=str_replace("{confirm}",$data["confirm"],$content);
		}
		if (isset($data["admin_note"])){
			$content=str_replace("{admin_note}",$data["admin_note"],$content);
		}
		return $content;
	}
	//生成随机的颜色
	function generateRandomColor() {
		// 生成随机的红色值
		$red = dechex(rand(0, 255));
		// 生成随机的绿色值
		$green = dechex(rand(0, 255));
		// 生成随机的蓝色值
		$blue = dechex(rand(0, 255));
	 
		// 将三个十六进制数值合成一个CSS颜色格式
		$color = "#{$red}{$green}{$blue}";
	 
		return $color;
	}
}
