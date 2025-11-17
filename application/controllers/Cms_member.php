<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_member extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

        $has_agreement = $this->common->get_data_f1('count(*)','menu',"name = ? AND status > 0 ", 'cms_agreement');
		$_SESSION['left_list_main_class'] = $has_agreement>0? 'cms_agreement': 'cms_member';

        // 驗證是否有登入
		$this->is_login('cms/login');
	}

//會員分類列表-----------------------------------------------------------------------------------------------------------

    public function member_category($page=1)
    {
        // 定義選單
        // $_SESSION['left_list_main_class'] = 'cms_member';
        $_SESSION['left_list_sub_class'] = 'member_category';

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/member_category_add/";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/member_category_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "member_category";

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
        $sql = "SELECT member_category.id, member_category.category_name, member_category.discount_percent,
                       member_category.default_status, member_category.status, member_category.sort_id,
                       IFNULL(count(member_list.id),0) as num
                FROM member_category AS member_category
                    LEFT JOIN member_list AS member_list ON member_category.id = member_list.category_id
                WHERE 1 ";
        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (member_category.category_name LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND member_category.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "GROUP BY member_category.id ORDER BY member_category.sort_id ";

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
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義預設狀態
            $value['default_status_class'] = $this->data['_phrase']['whether_class'][$value['default_status']];
            $value['default_status_str'] = $this->data['_phrase']['whether'][$value['default_status']];

            // 定義狀態
            $value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];
            $value['status_str'] = $this->data['_phrase']['status'][$value['status']];

            // 定義每筆資料的管理連結 & 文字
            $value['sub_url'] = "/{$this->data['uri_first']}/member_list?category_sel={$value['id']}";
            $value['sub_url_title'] = "會員列表({$value['num']})";

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/member_category_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/member_category_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/member/member_category.html',$this->data);
    }

    public function member_category_add()
    {
        // 定義選單
        // $_SESSION['left_list_main_class'] = 'cms_member';
        $_SESSION['left_list_sub_class'] = 'member_category';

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
        $this->data['own_pages_title'] = "新增{$menu_topic}分類";
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/member_category_add_check';

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','member_category');

        $this->load->view('/cms/member/member_category_add.html',$this->data);
    }

    public function member_category_add_check()
    {
        $table_name = 'member_category';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add('member_category',$sort_radio,$sort_value);

        // 當預設狀態設定為是的時候處理
        if(isset($post_data['default_status']) AND $post_data['default_status'] == 1) {
            // 將全部會員分類資料的預設狀態設為否
            $update_data = array(
                'filed_data' => array(
                    'default_status' => 0
                ),
                'cond' => array()
            );

            $this->common->command('update', $table_name, $update_data);
        }

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'default_status' => isset($post_data['default_status']) ? $post_data['default_status'] : 0,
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

    public function member_category_edit($id)
    {
        // 定義選單
        // $_SESSION['left_list_main_class'] = 'cms_member';
        $_SESSION['left_list_sub_class'] = 'member_category';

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
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/member_category_edit_check';
        $this->data['permission_set_pages_url'] = '/'.$this->data['uri_first'].'/member_page_permission_set';
        
        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 定義頁面分類名稱
        $this->data['page_type_label'] = $this->data['_phrase']['page_type_label'];                          

        // 查詢該會員分類目前的頁面權限, 匯入到前台urls資料
        $this->load->model('website_member_model');
        $member_category_id = $id;
        $this->data['current_page_ids'] = $this->website_member_model->get_member_permission_ids($member_category_id,'map');

        // 將前台urls資料轉換為樹形結構        
        $this->data['page_data'] = $this->website_model->buildTreeByLevel($this->data['front_page_urls']);
        
        // 顯示資料
        $sql = "SELECT * FROM member_category WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        // 定義狀態
        $this->data['form_list']['status_class'] = $this->data['_phrase']['status_class'][$this->data['form_list']['status']];
        $this->data['form_list']['status_str'] = $this->data['_phrase']['status'][$this->data['form_list']['status']];

        $this->load->view('/cms/member/member_category_edit.html',$this->data);
    }

    public function member_category_edit_check()
    {
        $table_name = 'member_category';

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

        // 當預設狀態設定為是的時候處理
        if(isset($post_data['default_status']) AND $post_data['default_status'] == 1) {
            // 將全部會員分類資料的預設狀態設為否
            $update_data = array(
                'filed_data' => array(
                    'default_status' => 0
                ),
                'cond' => array()
            );

            $this->common->command('update', $table_name, $update_data);
        }

        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
            'sort_id' => $sort_id,
            // 'default_status' => isset($post_data['default_status']) ? $post_data['default_status'] : 0,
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

    public function member_category_del($id)
    {
        $table_name = 'member_category';
        $table_sub_name = 'member_list';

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

        // 判斷要刪除的會員分類底下是否還有會員資料，有的話不可刪除
        $sql = "SELECT member_category.id, member_category.category_name, COUNT(member_list.id) AS num
                FROM member_category AS member_category
                    LEFT JOIN member_list AS member_list ON member_category.id = member_list.category_id
                WHERE member_category.id IN ?
                GROUP BY member_category.id ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql,$filter_data);

        foreach ($res['result_data'] as $key => $value) {
            if($value['num'] == 0) {
                $data = array(
                    'filed_data' => array(),
                    'cond' => array('id' => $value['id'])
                );

                // 資料刪除並重新排序
                $send_value = array("{$menu_data['short_name']}_CATEGORY_DEL","刪除{$menu_data['short_topic']}分類 ID: ({$value['id']})",'resort',array($table_name));
                $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
            } else {
                if(!isset($_SESSION['SYSTEM_CODE'])) {
                    $_SESSION['SYSTEM_CODE'] = '0';
                    $_SESSION['SYSTEM_MESSAGE'] = "以下會員分類尚有會員分資料不可刪除<br><br>{$value['category_name']}";
                } else {
                    $_SESSION['SYSTEM_MESSAGE'].= "、{$value['category_name']}";
                }
            }
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function member_category_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->member_category_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    //會員頁面權限設定
    public function member_page_permission_set()
    {
		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 1. 查詢該會員分類目前的頁面權限id陣列
        $this->load->model('website_member_model');
        $member_category_id = $post_data['id'];
        $current_page_ids = $this->website_member_model->get_member_permission_ids($member_category_id);

        // 2. 計算需要刪除和新增的頁面權限
        $page_ids = isset($post_data['page_id'])? $post_data['page_id']: [];

        $to_delete = array_diff($current_page_ids, $page_ids); // 資料庫有但 POST 沒有
        $to_add = array_diff($page_ids, $current_page_ids);    // POST 有但資料庫沒有

        // 3. 刪除多餘的權限
        if (!empty($to_delete)) {
            $this->db->where('member_category_id', $member_category_id)
                    ->where_in('page_id', $to_delete)
                    ->delete('page_permissions');
        }
        // 4. 新增新的權限
        if (!empty($to_add)) {
            $insert_data = [];
            foreach ($to_add as $page_id) {
                $insert_data[] = [
                    'page_id' => $page_id,
                    'member_category_id' => $member_category_id,
                    'create_time' => date('Y-m-d H:i:s'),
                    'modify_time' => date('Y-m-d H:i:s'),
                ];
            }
            $res = $this->db->insert_batch('page_permissions', $insert_data);
        }

        redirect($_SESSION['go_back_page']['url']);
    }


//會員列表-----------------------------------------------------------------------------------------------------------

	public function member_list($page=1)
	{
		// 定義選單
		// $_SESSION['left_list_main_class'] = 'cms_member';
		$_SESSION['left_list_sub_class'] = 'member_list';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($this->data['uri_second']);

        // 取得系統是否啟用黑名單/會員權限 驗證功能
        $system_status = $this->data['system_status'];
        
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
		 * export_pages_url : 定義匯出連結
		 * ajax_table_name : 定義ajax要處理的資料表名稱
		**/
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/member_add";
		$this->data['export_pages_url'] = "/{$this->data['uri_first']}/member_export";
		$this->data['ajax_table_name'] = "member_list";

        /**
		 * 定義狀態參數
		 *
		 * status_label : 定義處理狀態名稱
		 * gender_label : 定義性別名稱
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['gender_label'] = array('' => '全部') + $this->data['_phrase']['gender'];
        $this->data['review_status_label'] = $this->data['_phrase']['review_status'];

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

        if($this->input->get('category_sel') != '') {
            $category_sel = $this->input->get('category_sel');
        } else {
            $category_sel = '';
        }

		// 定義搜尋陣列
		$search_data = array('keyword' => '', 'category_sel' => $category_sel, 'gender_sel' => '', 'status_sel' => '', 'review_status' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);


        // 取得會員分類
        $this->load->model('select_data');
        $this->data['category_label'] = $this->select_data->get_class_data('member_category', 'category_name', $this->data['category_sel'], 'search');

        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        // 定義資料庫搜尋
		$sql = "SELECT member_list.id, member_list.member_number, member_list.category_id, member_category.category_name,  member_list.account,
                       member_list.pic, member_list.member_name, member_list.gender, member_list.company, member_list.phone, member_list.email, member_list.review_status, 
                       member_list.status,FORMAT(IFNULL(COUNT(il.id), 0), 0) AS inquire_num,FORMAT(IFNULL(COUNT(cl.id), 0), 0) AS connection_num
				FROM member_analysis_temporary AS member_list
                    LEFT JOIN member_category AS member_category ON member_category.id = member_list.category_id
                    LEFT JOIN inquire_list AS il ON member_list.phone = il.contact_person_phone AND member_list.email = il.contact_person_email
                    LEFT JOIN connection_list AS cl ON member_list.phone = cl.contact_person_phone AND member_list.email = cl.contact_person_email
				WHERE member_list.status>0 ";

		$filter_data = array();

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND (member_list.account LIKE ? OR member_list.member_name LIKE ? OR member_list.phone LIKE ? OR member_list.email LIKE ?) ";
			$filter_data[] = "%{$this->data["keyword"]}%";
			$filter_data[] = "%{$this->data["keyword"]}%";
			$filter_data[] = "%{$this->data["keyword"]}%";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

        // 定義狀態搜尋
        if($this->data["category_sel"] != "") {
            $sql.= "AND member_category.id = ? ";
            $filter_data[] = $this->data["category_sel"];
        }

		// 定義狀態搜尋
		if($this->data["gender_sel"] != "") {
			$sql.= "AND member_list.gender = ? ";
			$filter_data[] = $this->data["gender_sel"];
		}

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= "AND member_list.status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}

        // 有開啟會員訪問權限才執行
        if($system_status['page_permission']==1){               
            if($this->data["review_status"] != "") {
                $sql.= "AND member_list.review_status = ? ";
                $filter_data[] = $this->data["review_status"];
            } else{
                //預設查詢會員審核狀態 >0 的
                $sql.= "AND member_list.review_status >= 0 ";
            }
        }                     

        if(isset($_GET['date'])){
            $sql .=" AND DATEDIFF(member_list.create_time,NOW())<=0 AND DATEDIFF(member_list.create_time,NOW())>- ? ";
            $filter_data[] = $_GET['date'];            
        }

        if($this->data["review_status"]!=''){
            $sql.= "GROUP BY member_list.id ORDER BY member_list.create_time DESC ";
        } else{
            $sql.= "GROUP BY member_list.id ORDER BY member_list.review_status ASC, member_list.create_time DESC ";
        }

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

            if($system_status['black_list']==1){                        
                // 判斷封鎖狀態
                $black_list= isset($this->data['black_list']['email'])? $this->data['black_list']['email']: array();
                if(in_array($value['email'],$black_list)){
                    $value['is_black'] = 1;
                } else{
                    $value['is_black'] = 0;
                }
            }


            // 定義會員姓名集合
            $value['name_group'] = "{$value['member_name']}({$this->data['_phrase']['gender'][$value['gender']]})";

            // 定義圖片位置
            $value['pic_src'] = ($value['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['member_pic']}/{$value['pic']}" : '';

            // 定義每筆資料的管理連結 & 文字
            $value['inquire_url'] = "/cms_inquire/inquire_list?member_phone={$value['phone']}&member_email={$value['email']}";
            $value['inquire_url_title'] = "洽詢紀錄({$value['inquire_num']})";
            $value['orders_url'] = "/cms_connection/connection_list?member_phone={$value['phone']}&member_email={$value['email']}";
            $value['orders_url_title'] = "聯絡紀錄({$value['connection_num']})";

			// 定義每筆資料的操作連結
			$value['edit_url'] = "/{$this->data['uri_first']}/member_edit/{$value['id']}";
            $value['delete_url'] = "/{$this->data['uri_first']}/member_delete/{$value['id']}";

			$value['agreement_add_url'] = "/cms_agreement_customer/add?member_id={$value['id']}";

            $value['block_url'] = "/cms_system/admin_black_add/?email={$value['email']}";
            $value['block_list_url'] = "/cms_system/admin_black_list/?email={$value['email']}";
            
            // 定義審核狀態標籤
            $value['review_status_label'] = $this->data['_phrase']['review_status'][$value['review_status']];
            $value['review_status_class'] = $this->data['_phrase']['review_status_class'][$value['review_status']];


			$this->data['table_list'][$key] = $value;
		}

		$this->load->view('/cms/member/member_list.html',$this->data);
	}

	public function member_add()
	{
		// 定義選單
		// $_SESSION['left_list_main_class'] = 'cms_member';
		$_SESSION['left_list_sub_class'] = 'member_list';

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
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/member_add_check";

		/**
         * 定義狀態參數
         *
         * pic_size : 圖片尺寸
         * gender_label : 定義性別名稱
        **/
        $this->data['pic_size'] = $this->data['_pic_size_list']['member_pic'];
        $this->data['gender_label'] = $this->data['_phrase']['gender'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得會員分類
        $this->load->model('select_data');
        $this->data['category_data'] = $this->select_data->get_class_data('member_category', 'category_name', '', 'edit');

		$this->load->view('/cms/member/member_add.html',$this->data);
	}

	public function member_add_check()
	{
		$table_name = 'member_list';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		// 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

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
			'file_name' => 'member_'.date("YmdHis".rand(1,999999)),
			'allowed_types' => 'jpg|jpeg|png',
			'max_size' => '102400000',
		);

        $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

        // 有上傳圖片才做圖片處理
        if($result_data != '') {
        	// 取得圖片寬高設定
        	$size_name = $this->data['_phrase']['pic_size_list']['member_pic'];
        	$event_pic_data = muki_getPicSize($size_name);

	        // 做縮圖
	        muki_ImageResize('assets/uploads/ori/'.$result_data['file_name'], "assets/uploads/{$size_name}/".$result_data['file_name'], $event_pic_data['width'], $event_pic_data['height'], 80);
        }

		// 整理輸入資料
        $append_data = array(
        	'pic' => isset($result_data['file_name'])? $result_data['file_name']: '',
        	'password' => md5($post_data['password']),
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','password_chk');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);


        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));

		redirect($_SESSION['go_back_page']['url']);
	}

	public function member_edit($id)
	{
		// 定義選單
		// $_SESSION['left_list_main_class'] = 'cms_member';
		$_SESSION['left_list_sub_class'] = 'member_list';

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
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/member_edit_check";

		/**
         * 定義狀態參數
         *
         * pic_size : 圖片尺寸
         * gender_label : 定義性別名稱
        **/
        $this->data['pic_size'] = $this->data['_pic_size_list']['member_pic'];
        $this->data['gender_label'] = $this->data['_phrase']['gender'];
        $this->data['review_status_label'] = $this->data['_phrase']['review_status'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        // 顯示資料
		$sql = "SELECT * FROM member_analysis_temporary WHERE id = ? ";
		$filter_data = array($id);
		$result_data = $this->common->select_edit($sql,$filter_data);
		$this->data['form_list'] = $result_data;

        // 定義審核狀態標籤
        $this->data['form_list']['review_status_label'] = $this->data['_phrase']['review_status'][$result_data['review_status']];
        $this->data['form_list']['review_status_class'] = $this->data['_phrase']['review_status_class'][$result_data['review_status']];

        // 取得會員分類
        $this->load->model('select_data');
        $this->data['category_data'] = $this->select_data->get_class_data('member_category', 'category_name', $this->data['form_list']['category_id'], 'edit');

		// 定義圖片路徑
        $this->data['form_list']['pic_src'] = ($this->data['form_list']['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['member_pic']}/{$this->data['form_list']['pic']}" : '';

		$this->load->view('/cms/member/member_edit.html',$this->data);
	}

	public function member_edit_check()
	{
		$table_name = 'member_list';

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
			'status' => isset($post_data['status']) ? $post_data['status'] : 0,
			'modify_time' => date('Y-m-d H:i:s'),
			'modifier' => $_SESSION['admin_info']['account']
		);
		$unset_data = array('id','password_chk');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 做密碼的處理
        if($post_data['password'] != '') {
            $input_data['password'] = md5($post_data['password']);
        } else {
            unset($input_data['password']);
        }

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
			'file_name' => 'member_'.date("YmdHis".rand(1,999999)),
			'allowed_types' => 'jpg|jpeg|png',
			'max_size' => '102400000',
		);

        $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$ori_file_path,1);

        // 有上傳圖片才做圖片處理
        if($result_data != '') {
        	// 取得圖片寬高設定
        	$size_name = $this->data['_phrase']['pic_size_list']['member_pic'];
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

		redirect($_SESSION['go_back_page']['url']);
	}
    public function member_delete($id)
    {
        $table_name = 'member_list';

        // 定義選單
        // $_SESSION['left_list_main_class'] = 'cms_member';
        $_SESSION['left_list_sub_class'] = 'member_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $input_data = array(
            'status' => -2
        );

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_DELETE","刪除會員 ID: ({$id})"));


        redirect($_SESSION['go_back_page']['url']);
    }
	// 匯出報表
	public function member_export()
	{
		// 定義選單
		// $_SESSION['left_list_main_class'] = 'cms_member';
		$_SESSION['left_list_sub_class'] = 'member_list';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 定義搜尋頁面值
        $search_pages = 'member_list';

        // 定義檔案名稱
        $files_name = '會員報表';

        // 定義欄位資料
        $column_label = array(
            array('topic' => '帳號', 'width' => 25),
            array('topic' => '姓名', 'width' => 30),
            array('topic' => '性別', 'width' => 8),
            array('topic' => '電話', 'width' => 15),
            array('topic' => '手機', 'width' => 15),
            array('topic' => 'E-mail', 'width' => 30),
            array('topic' => '地址', 'width' => 50),
            array('topic' => '啟用狀態', 'width' => 15)
        );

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

        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

		// 定義資料庫搜尋
		$sql = "SELECT account, member_name, gender, phone, mobile, email,
					   CONCAT(zip_code, city_name, area_name, address) AS full_address,
					   status
				FROM member_analysis_temporary
				WHERE 1 ";

		$filter_data = array();

		// 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($search_pages);

        // 存在要匯出的多選資料，就會出這些資料，反之依照搜尋結果匯出
        if($options_record) {
        	foreach ($options_record as $key => $value) {
                $ids[] = $key;
            }

        	$sql.= "AND member_list.id IN ? ";
			$filter_data[] = $ids;
        } else if(isset($_SESSION['cms_search_data'])) {
            // 定義搜尋陣列
            $search_data = json_decode($_SESSION['cms_search_data'],TRUE);
            $search_data = $search_data[$search_pages];

            // 定義關鍵字搜尋
			if($search_data["keyword"] != "") {
				$sql.= "AND (account LIKE ? OR member_name LIKE ? OR mobile LIKE ? OR email LIKE ?) ";
				$filter_data[] = "%{$search_data["keyword"]}%";
				$filter_data[] = "%{$search_data["keyword"]}%";
				$filter_data[] = "%{$search_data["keyword"]}%";
				$filter_data[] = "%{$search_data["keyword"]}%";
			}

			// 定義狀態搜尋
			if($search_data["gender_sel"] != "") {
				$sql.= "AND gender = ? ";
				$filter_data[] = $search_data["gender_sel"];
			}

			// 定義狀態搜尋
			if($search_data["status_sel"] != "") {
				$sql.= "AND status = ? ";
				$filter_data[] = $search_data["status_sel"];
			}
        }

		$sql.= "ORDER BY modify_time DESC, create_time DESC ";

        // 取得資料
        $res = $this->common->get_data($sql,$filter_data);

        if($res['num_rows'] > 0) {
            // 整理資料
            foreach ($res['result_data'] as $key => $value) {
            	// 定義性別名稱
            	$value['gender'] = $this->data['_phrase']['gender'][$value['gender']];

            	// 定義狀態名稱
                $value['status'] = $this->data['_phrase']['status'][$value['status']];

                $res['result_data'][$key] = $value;
            }

            // 設置工作表內容 (自定義函式)
            $this->excel->setSheetColumnBody($res['result_data']);

            // 下載檔案 (自定義函式)
            $this->excel->create_file('xlsx');
        } else {
            $_SESSION['SYSTEM_CODE'] = 0;
            $_SESSION['SYSTEM_MESSAGE'] = "查無相關資料";

            $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));     //設定一次性SESSION
            redirect($_SESSION['go_back_page']['url']);
        }

	}

//會員紅利記錄-----------------------------------------------------------------------------------------------------------

    public function member_coin_logs($member_id,$page=1)
    {
        // 定義選單
        // $_SESSION['left_list_main_class'] = 'cms_member';
        $_SESSION['left_list_sub_class'] = 'member_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $filter_data = array($member_id);
        $menu_topic = $this->common->get_data_f1('account', 'member_list', 'id = ? ', $filter_data);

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
        **/
        $this->data['own_pages_title'] = "紅利紀錄({$menu_topic})";
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$member_id}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/member_coin_add/{$member_id}";

        /**
         * 定義狀態參數
         *
         * coin_produce_status_label : 定義紅利產生類型名稱
        **/
        $this->data['coin_produce_status_label'] = array('' => '全部') + $this->data['_phrase']['coin_produce_status'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(),$this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 定義搜尋陣列
        $search_data = array('keyword' => '','start_time' => '','end_time' => '','produce_status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義現在日期
        $now_date = date('Y-m-d');

        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        // 定義資料庫搜尋
        $sql = "SELECT member_coin.id, member_coin.orders_id, member_coin.orders_number, member_coin.topic,
                       member_list.mobile, member_list.email, member_coin.get_coin AS get_coin,
                       member_coin.use_coin AS use_coin, member_coin.produce_status,
                       DATE_FORMAT(member_coin.effective_date,'%Y-%m-%d') AS effective_date,
                       (
                           CASE
                               WHEN member_coin.produce_status >= 1 OR (member_coin.produce_status = 0 AND orders.orders_status = 3 AND orders.payment_status = 1) AND member_coin.effective_date <= '{$now_date}'
                                   THEN ''
                               ELSE '(未生效)'
                           END
                       ) AS effective_str,
                       DATE_FORMAT(member_coin.failure_date,'%Y-%m-%d') AS failure_date
                FROM member_coin AS member_coin
                    LEFT JOIN member_analysis_temporary AS member_list ON member_coin.member_id = member_list.id
                    LEFT JOIN orders AS orders ON member_coin.orders_id = orders.id
                WHERE member_coin.member_id = ? ";

        $filter_data = array($member_id);

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (about_list.topic LIKE ? OR member_coin.orders_number LIKE ?) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 搜尋產生狀態
        if($this->data['produce_status_sel'] != "") {
            $sql.= "AND member_coin.produce_status = ? ";
            $filter_data[] = $this->data["produce_status_sel"];
        }

        // 搜尋生效開始時間
        if($this->data['start_time'] != "") {
            $sql.= "AND member_coin.effective_date >= ? ";
            $filter_data[] = "{$this->data["start_time"]} 00:00:00";
        }

        // 搜尋生效結束時間
        if($this->data['end_time'] != "") {
            $sql.= "AND member_coin.effective_date <= ? ";
            $filter_data[] = "{$this->data["end_time"]} 23:59:59";
        }

        $sql.= "ORDER BY member_coin.effective_date DESC,member_coin.create_time DESC ";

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
        $this->load->helper('file');
        foreach ($this->data['table_list'] as $key => $value) {
            // 定義訂單連結
            $value['orders_url'] =  "/cms_order/orders_edit/{$value['orders_id']}";

            // 整理取得紅利、使用紅利
            $value['get_coin']+= 0;
            $value['get_coin_format'] = number_format($value['get_coin']);
            $value['use_coin']+= 0;
            $value['use_coin_format'] = number_format($value['use_coin']);

            // 定義產生狀態
            $value['produce_status_class'] = $this->data['_phrase']['coin_produce_status_class'][$value['produce_status']];
            $value['produce_status_str'] = $this->data['_phrase']['coin_produce_status'][$value['produce_status']];

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/member/member_coin_logs.html',$this->data);
    }

    public function member_coin_add($member_id)
    {
        // 定義選單
        // $_SESSION['left_list_main_class'] = 'cms_member';
        $_SESSION['left_list_sub_class'] = 'member_list';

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
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/member_coin_add_check";

        /**
         * 定義狀態參數
         *
         * type_label : 定義紅利類型名稱
        **/
        $this->data['type_label'] = $this->data['_phrase']['coin_type'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 紀錄會員ID
        $this->data['member_id'] = $member_id;

        // 取得紅利資訊
        $this->load->model('shopping/coin_model');
        $res = $this->coin_model->get_coin_info();

        // 紀錄有效類型
        $this->data['effective_type'] = $res['effective_type'];

        // 生效日期預設為今天
        $this->data['effective_time'] = date('Y-m-d');

        $this->load->view('/cms/member/member_coin_add.html',$this->data);
    }

    public function member_coin_add_check()
    {
        // 載入紅利library、資料庫後續處理library
        $this->load->library('shopping/coin');
        $this->load->library('database_active_custom');

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        /**
         * 定義要處理的變數
         *
         * member_list : 會員列表
         * topic : 標題
         * effective_date : 生效日期
         * effect_day : 有效天數，存在就設定，反之預設為0
         * modifier : 編輯者
         * get_coin : 取得紅利
         * use_coin : 使用紅利
         *
        **/
        $member_list= array($post_data['member_id']);
        $topic = $post_data['topic'];
        $effective_date = $post_data['effective_date'];
        $effect_day = isset($post_data['effect_day']) ? $post_data['effect_day'] : 0;
        $modifier = $_SESSION['admin_info']['account'];
        $get_coin = 0;
        $use_coin = 0;

        // 如果取得類型為取得就將點數設定給取得點數，反之設定給使用點數
        if($post_data['type'] == 0) {
            $get_coin = $post_data['coin'];
        } else {
            $use_coin = $post_data['coin'];
        }


        foreach ($member_list as $key => $member_id) {
            $res = $this->coin->write_member_manual_coin($member_id, $topic, $effective_date, $effect_day, $modifier, $get_coin, $use_coin);
        }

        // 新增後處理
        $this->database_active_custom->cms_insert_after($res['result'], $res['value'], "{$menu_data['short_name']}_ADD", "新增{$menu_data['short_topic']}");

        redirect($_SESSION['go_back_page']['url']);
    }

//會員聊聊紀錄-----------------------------------------------------------------------------------------------------------

    public function member_chat_logs($member_id, $page=1)
    {
        // 定義選單
        // $_SESSION['left_list_main_class'] = 'cms_member';
        $_SESSION['left_list_sub_class'] = 'member_list';

        // 權限判斷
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

        $this->data['member_id'] = $member_id;

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * add_pages_url : 定義新增連結
         * multiple_del_pages_url : 定義多選刪除連結
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$member_id}";
        $this->data['add_pages_url'] = '';
        $this->data['multiple_del_pages_url'] = '';

        /**
         * 定義狀態參數
         *
         * status_label : 定義回覆狀態名稱
        **/
        $this->data['status_label'] = array('' => '全部') + $this->data['_phrase']['reply_status'];
        $this->data['status_label'][2] = '已讀取';
        $this->data['status_class'] = $this->data['_phrase']['reply_status_class'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), '聊聊紀錄');

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword' => '','status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        // 定義資料庫搜尋
        $sql = "SELECT chat_list.id, chat_list.create_time, chat_detail.target_type,
                       IF(chat_list.ask_database_id != {$member_id}, chat_list.ask_database_id, chat_list.reply_database_id) AS database_id,
                       IF(chat_list.ask_database_id != {$member_id}, chat_list.ask_database_name, chat_list.reply_database_name) AS database_name,
                       IF(chat_list.ask_last_read_time > chat_list.reply_last_read_time, chat_list.ask_last_read_time, chat_list.reply_last_read_time) AS last_read_time,
                       member_list.account AS chat_account, member_list.member_name AS chat_name,
                       IF(chat_list.ask_database_id != {$member_id}, chat_list.reply_status, chat_list.ask_status) AS read_status
                FROM chat_list AS chat_list
                    INNER JOIN (
                        SELECT chat_id, MAX(chat_detail.id) AS max_id
                        FROM chat_detail
                        WHERE status = 1
                        GROUP BY chat_id
                    ) AS chat_max ON chat_max.chat_id = chat_list.id
                    INNER JOIN chat_detail AS chat_detail ON chat_detail.chat_id = chat_list.id AND chat_max.max_id = chat_detail.id AND chat_detail.status = 1
                    LEFT JOIN member_analysis_temporary AS member_list ON member_list.id = IF(chat_list.ask_database_id != {$member_id}, chat_list.ask_database_id, chat_list.reply_database_id) AND IF(chat_list.ask_database_id != {$member_id}, chat_list.ask_database_name, chat_list.reply_database_name) = 'member_list'
                WHERE ((chat_list.ask_database_id = ? AND chat_list.ask_database_name = 'member_list') OR (chat_list.reply_database_id = ? AND chat_list.reply_database_name = 'member_list')) ";
        $sql.= "AND chat_list.reply_database_name != 'system' ";

        $filter_data = array($member_id, $member_id);

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (member_list.account LIKE ? OR member_list.member_name LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND (IF(chat_list.ask_database_id != {$member_id}, chat_list.reply_status, chat_list.ask_status) = ? ) ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "GROUP BY chat_list.id ORDER BY chat_list.create_time DESC ";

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

            $value['status_class'] = $this->data['_phrase']['reply_status_class'][$value['read_status']];
            $value['status_str'] = $this->data['status_label'][$value['read_status']];

            // 定義每筆資料的操作連結
            $value['view_url'] = "/cms_chat/chat_logs_view/{$value['id']}/{$member_id}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/member/member_chat_logs.html',$this->data);
    }

// 以下定義共用選擇表-----------------------------------------------------------------------------------------------------------

	// 取得會員列表
    public function select_member_list($select_type='multiple',$page=1)
    {
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

    	$this->data['table_list'] = array();

        /**
		 * 定義頁面參數
		 *
		 * select_type : 選擇類型(multiple:多選、singel:單選)
		 * own_pages_url : 定義自身頁面連結
		**/
        $this->data['select_type'] = $select_type;
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$select_type}";

        /**
		 * 定義狀態參數
		 *
		 * status_label : 定義處理狀態名稱
		 * gender_label : 定義性別名稱
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['gender_label'] = array('' => '全部') + $this->data['_phrase']['gender'];

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
		$search_data = array('keyword' => '','gender_sel' => '','status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

		// 定義資料庫搜尋
        $sql = "SELECT id, account, pic, member_name, gender, mobile, email, status,
                       IF(modify_time != '0000-00-00 00:00:00', modify_time, create_time) AS modify_time
                FROM member_analysis_temporary
                WHERE 1 ";

		$filter_data = array();

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND (account LIKE ? OR member_name LIKE ? OR mobile LIKE ? OR email LIKE ?) ";
			$filter_data[] = "%{$this->data["keyword"]}%";
			$filter_data[] = "%{$this->data["keyword"]}%";
			$filter_data[] = "%{$this->data["keyword"]}%";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

		// 定義性別搜尋
        if($this->data["gender_sel"] != "") {
            $sql.= "AND gender = ? ";
            $filter_data[] = $this->data["gender_sel"];
        }

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= "AND status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}

		$sql.= "ORDER BY modify_time DESC, create_time DESC ";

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
            // 定義會員姓名集合
            $value['name_group'] = "{$value['member_name']}({$this->data['_phrase']['gender'][$value['gender']]})";

            // 定義圖片位置
            $value['pic_src'] = ($value['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['member_pic']}/{$value['pic']}" : '';

            // 定義狀態
			$value['status_str'] = $this->data['_phrase']['status'][$value['status']];
			$value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];

			$this->data['table_list'][$key] = $value;
		}

        $this->load->view('/cms/member/select_member_list.html',$this->data);
    }

    // 匯入選擇會員EXCEL
    public function import_select_member()
    {
        /**
         * 定義頁面參數
         *
         * check_pages_url : 定義處理頁面連結
         * excel_url : 定義範例EXCEL連結
        **/
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/import_select_member_check";
        $this->data['excel_url'] = '/assets/uploads/example_excel/import_select_member.xlsx';

        $this->load->view('/cms/member/import_select_member.html', $this->data);
    }

    // 匯入選擇會員EXCEL處理
    public function import_select_member_check()
    {
        $this->load->library('excel');

        // 欄位名稱，按照工作表來排
        $field_name = array('account','member_name');

        // 要跳脫的工作表，以工作表編號放置
        $escape = array();

        // 讀取檔案
        $excel_data = $this->excel->read_file($_FILES['import_file']['tmp_name'],2,$field_name,$escape);

        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        // 取得會員資料
        $sql = "SELECT id, account, member_name
                FROM member_analysis_temporary
                WHERE 1 ";
        $filter_data = array();
        $res = $this->common->get_data($sql, $filter_data);

        // 以會員帳號為key，整理會員資料
        $member_data = array();
        foreach ($res['result_data'] as $key => $value) {
            $member_data[$value['account']] = $value;
        }

        // 整理不存在會員資料
        $not_exist_member = array();
        foreach ($excel_data as $key => $value) {
            if(isset($member_data[$value['account']])) {
                $member_arrange_data[] = $member_data[$value['account']];
            } else {
                $not_exist_member[] = $value['account'];
            }
        }

        $this->data['member_data'] = json_encode($member_arrange_data, JSON_UNESCAPED_UNICODE);
        $this->data['not_exist_member'] = json_encode($not_exist_member, JSON_UNESCAPED_UNICODE);

        $this->load->view('/cms/member/import_select_member_check.html', $this->data);
    }

	// 取得會員列表(訂閱電子報篩選)
    public function select_member_epaper_list($select_type='multiple',$page=1)
    {
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

    	$this->data['table_list'] = array();

        /**
		 * 定義頁面參數
		 *
		 * select_type : 選擇類型(multiple:多選、singel:單選)
		 * own_pages_url : 定義自身頁面連結
		**/
        $this->data['select_type'] = $select_type;
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$select_type}";

        /**
		 * 定義狀態參數
		 *
		 * status_label : 定義處理狀態名稱
		 * gender_label : 定義性別名稱
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['gender_label'] = array('' => '全部') + $this->data['_phrase']['gender'];

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
		$search_data = array('keyword' => '','gender_sel' => '','status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

		// 定義資料庫搜尋
		$sql = "SELECT id, account, pic, member_name, gender, mobile, email, status,
					   IF(modify_time != '0000-00-00 00:00:00', modify_time, create_time) AS modify_time
				FROM member_analysis_temporary
				WHERE epaper_subscribe_status >= 1 ";

		$filter_data = array();

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND (account LIKE ? OR member_name LIKE ? OR mobile LIKE ? OR email LIKE ?) ";
			$filter_data[] = "%{$this->data["keyword"]}%";
			$filter_data[] = "%{$this->data["keyword"]}%";
			$filter_data[] = "%{$this->data["keyword"]}%";
			$filter_data[] = "%{$this->data["keyword"]}%";
		}

		// 定義性別搜尋
		if($this->data["gender_sel"] != "") {
			$sql.= "AND gender = ? ";
			$filter_data[] = $this->data["gender_sel"];
		}

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= "AND status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}

		$sql.= "ORDER BY modify_time DESC, create_time DESC ";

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
            // 定義會員姓名集合
            $value['name_group'] = "{$value['member_name']}({$this->data['_phrase']['gender'][$value['gender']]})";

            // 定義圖片位置
            $value['pic_src'] = ($value['pic'] != '') ? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['member_pic']}/{$value['pic']}" : '';

            // 定義狀態
			$value['status_str'] = $this->data['_phrase']['status'][$value['status']];
			$value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];

			$this->data['table_list'][$key] = $value;
		}

        $this->load->view('/cms/member/select_member_epaper_list.html',$this->data);
    }
}
