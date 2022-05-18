<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_coupon extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

		// 驗證是否有登入
		$this->is_login('cms/login');
	}

//自動coupon-----------------------------------------------------------------------------------------------------------

    public function auto_coupon($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_coupon';
        $_SESSION['left_list_sub_class'] = 'auto_coupon';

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

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * add_pages_url : 定義新增連結
         * ajax_table_name : 定義ajax要處理的資料表名稱
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = "";
        $this->data['ajax_table_name'] = "coupon";

        /**
         * 定義狀態參數
         *
         * status_label : 定義處理狀態名稱
         * discount_type_label : 定義coupon折扣類型名稱
        **/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['discount_type_label'] = array('' => '全部') + $this->data['_phrase']['coupon_discount_type'];

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword' => '','discount_type_sel' => '','status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT id, prefix_code, topic, achieve_price, discount_price, effect_day, discount_type, status,
                       IF(modify_time = '0000-00-00 00:00:00', create_time, modify_time) AS modify_time
                FROM coupon
                WHERE coupon_type = 1 ";

        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (prefix_code LIKE ? OR topic LIKE ?) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義折扣類型搜尋
        if($this->data["discount_type_sel"] != "") {
            $sql.= "AND discount_type = ? ";
            $filter_data[] = $this->data["discount_type_sel"];
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "ORDER BY IF(modify_time = '0000-00-00 00:00:00', create_time, modify_time) DESC ";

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
            // 整理門檻金額與折扣
            $value['achieve_price']+= 0;
            $value['discount_price']+= 0;

            // 格式化門檻金額與折扣
            $value['achieve_price_format'] = number_format($value['achieve_price']);
            $value['discount_price_format'] = number_format($value['discount_price']);

            // 折扣類型為滿額折扣，折扣後加上%
            if($value['discount_type'] == 1) {
                $value['discount_price_format'].= '%';
            }

            // 定義折扣類型
            $value['discount_type_class'] = $this->data['_phrase']['coupon_discount_type_class'][$value['discount_type']];
            $value['discount_type_str'] = $this->data['_phrase']['coupon_discount_type'][$value['discount_type']];

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/auto_coupon_edit/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/coupon/auto_coupon.html',$this->data);
    }

    public function auto_coupon_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_coupon';
        $_SESSION['left_list_sub_class'] = 'auto_coupon';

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
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/auto_coupon_edit_check";

        /**
         * 定義狀態參數
         *
         * discount_type_label : 定義coupon折扣類型名稱
         * coupon_label : 定義coupon標籤名稱
        **/
        $this->data['discount_type_label'] = $this->data['_phrase']['coupon_discount_type'];
        $this->data['coupon_label'] = $this->data['_phrase']['coupon_label'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM coupon WHERE id = ? AND coupon_type = 1 ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        // 整理門檻金額與紅利
        $this->data['form_list']['achieve_price']+= 0;
        $this->data['form_list']['discount_price']+= 0;

        $this->load->view('/cms/coupon/auto_coupon_edit.html',$this->data);
    }

    public function auto_coupon_edit_check()
    {
        $table_name = 'coupon';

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
            'sms_send_status' => isset($post_data['sms_send_status']) ? $post_data['sms_send_status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        redirect($_SESSION['go_back_page']['url']);
    }

//手動coupon-----------------------------------------------------------------------------------------------------------

    public function manual_coupon($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_coupon';
        $_SESSION['left_list_sub_class'] = 'manual_coupon';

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

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * add_pages_url : 定義新增連結
         * multiple_del_pages_url : 定義多選刪除連結
         * ajax_table_name : 定義ajax要處理的資料表名稱
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/manual_coupon_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/manual_coupon_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "coupon";

        /**
         * 定義狀態參數
         *
         * status_label : 定義處理狀態名稱
         * discount_type_label : 定義coupon折扣類型名稱
        **/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['discount_type_label'] = array('' => '全部') + $this->data['_phrase']['coupon_discount_type'];
        $this->data['send_status_label'] = array('' => '全部') + $this->data['_phrase']['coupon_send_status'];

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword' => '','start_date' => '','end_date' => '','discount_type_sel' => '','send_status_sel' => '','status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        /**
         * 定義資料庫搜尋
         *
         * SELECT 說明:
         * coupon_total_num : coupon發送總數量
         * coupon_notused_num : coupon未使用總數量
         * coupon_used_num : coupon已使用總數量
         *
        **/
        $sql = "SELECT coupon.id, coupon.prefix_code, coupon.topic, coupon.achieve_price, coupon.discount_price,
                       coupon.start_date, coupon.end_date, coupon.is_send, coupon.discount_type, coupon.status,
                       FORMAT(COUNT(member_coupon.id), 0) AS coupon_total_num_format,
                       FORMAT(SUM(IF(member_coupon.use_status = 0, 1, 0)), 0) AS coupon_notused_num_format,
                       FORMAT(SUM(IF(member_coupon.use_status = 1, 1, 0)), 0) AS coupon_used_num_format
                FROM coupon AS coupon
                    LEFT JOIN member_coupon AS member_coupon ON coupon.id = member_coupon.coupon_id
                WHERE coupon.coupon_type = 2 ";

        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (coupon.prefix_code LIKE ? OR coupon.topic LIKE ?) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義開始日期搜尋
        if($this->data["start_date"] != "") {
            $sql.= "AND coupon.start_date <= ? ";
            $filter_data[] = $this->data["start_date"];
        }

        // 定義結束日期搜尋
        if($this->data["end_date"] != "") {
            $sql.= "AND coupon.end_date >= ? ";
            $filter_data[] = $this->data["end_date"];
        }

        // 定義折扣類型搜尋
        if($this->data["discount_type_sel"] != "") {
            $sql.= "AND coupon.discount_type = ? ";
            $filter_data[] = $this->data["discount_type_sel"];
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND coupon.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "GROUP BY coupon.id ORDER BY coupon.start_date DESC ";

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

        // 定義現在日期
        $now_date = date('Y-m-d');

        // 整理資料
        foreach ($this->data['table_list'] as $key => $value) {
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 整理門檻金額與折扣
            $value['achieve_price']+= 0;
            $value['discount_price']+= 0;

            // 格式化門檻金額與折扣
            $value['achieve_price_format'] = number_format($value['achieve_price']);
            $value['discount_price_format'] = number_format($value['discount_price']);

            // 定義日期區間群組
            $value['date_group'] = "{$value['start_date']}<br>{$value['end_date']}";

            // 折扣類型為滿額折扣，折扣後加上%
            if($value['discount_type'] == 1) {
                $value['discount_price_format'].= '%';
            }

            // 定義折扣類型
            $value['discount_type_class'] = $this->data['_phrase']['coupon_discount_type_class'][$value['discount_type']];
            $value['discount_type_str'] = $this->data['_phrase']['coupon_discount_type'][$value['discount_type']];

            // 定義發送狀態
            $value['send_status_class'] = $this->data['_phrase']['coupon_send_status_class'][$value['is_send']];
            $value['send_status_str'] = $this->data['_phrase']['coupon_send_status'][$value['is_send']];

            // 定義狀態
            $value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];
            $value['status_str'] = $this->data['_phrase']['status'][$value['status']];

            // 定義是否可以編輯，未發送才可以編輯
            $value['is_modify'] = ($value['is_send'] == 0) ? 1   : 0;

            // 定義每筆資料的管理連結 & 文字
            $value['member_url'] = "/{$this->data['uri_first']}/manual_coupon_member/{$value['id']}";
            $value['member_url_title'] = "發送會員({$value['coupon_total_num_format']} / {$value['coupon_used_num_format']} / {$value['coupon_notused_num_format']})";

            // 定義每筆資料的操作連結
            $value['del_url'] = "/{$this->data['uri_first']}/manual_coupon_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/coupon/manual_coupon.html',$this->data);
    }

    public function manual_coupon_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_coupon';
        $_SESSION['left_list_sub_class'] = 'manual_coupon';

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
         * select_member_url : 定義選擇會員頁面連結
         * import_member_url : 定義匯入會員頁面連結
        **/
        $this->data['own_pages_title'] = "新增{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/manual_coupon_add_check";
        $this->data['select_member_url'] = "/cms_member/select_member_list";
        $this->data['import_member_url'] = "/cms_member/import_select_member";

        /**
         * 定義狀態參數
         *
         * send_type_label : 定義發送類型名稱
         * discount_type_label : 定義coupon折扣類型名稱
         * coupon_label : 定義coupon標籤名稱
        **/
        $this->data['send_type_label'] = $this->data['_phrase']['coupon_send_type'];
        $this->data['discount_type_label'] = $this->data['_phrase']['coupon_discount_type'];
        $this->data['coupon_label'] = $this->data['_phrase']['coupon_label'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $this->load->view('/cms/coupon/manual_coupon_add.html',$this->data);
    }

    public function manual_coupon_add_check()
    {
        $table_name = 'coupon';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 做不同發送類型的會員資料整理
        switch ( $this->input->post('send_type')) {
            // 全部會員
            case 'all_member':
                $sql = "SELECT id FROM member_list WHERE status = 1";
                $filter_data = array();
                $res = $this->common->get_data($sql, $filter_data);
                if($res['num_rows'] > 0) {
                    $member_list = $res['result_data'];
                }
                break;

            // 特定會員、匯入會員
            case 'custom_member':
            case 'import_member':
                foreach ($post_data['member_list'] as $key => $value) {
                    $member_list[] = array(
                        'id' => $value
                    );
                }
                break;

        }

        // 整理輸入資料
        $append_data = array(
            'coupon_type' => 2,
            'use_num' => 1,
            'sms_send_status' => isset($post_data['sms_send_status']) ? $post_data['sms_send_status'] : 0,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('member_list');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // coupon主資料
        $coupon_data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $this->db->trans_start();
        $res = $this->common->command('insert',$table_name,$coupon_data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));

        // 整理coupon發送對象清單
        if($member_list) {
            foreach ($member_list as $key => $value) {
                $coupon_send_list[] = array(
                    'member_id' => $value['id'],
                    'coupon_id' => $res['value'],
                    'status' => $input_data['status'],
                    'modifier' => $input_data['modifier'],
                    'create_time' => $input_data['create_time']
                );
            }
        }

        if($coupon_send_list) {
            // coupon發送對象清單資料
            $coupon_send_data = array(
                'filed_data' => $coupon_send_list,
                'cond' => array()
            );

            $res = $this->common->command('insert_batch','coupon_send_list',$coupon_send_data);
        }

        $this->db->trans_complete();

        redirect($_SESSION['go_back_page']['url']);
    }

    public function manual_coupon_del($id)
    {
        $table_name = 'coupon';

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

        // 定義現在日期
        $now_date = date('Y-m-d');

        foreach ($id as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond' => array(
                    'id' => $value,
                    'coupon_type' => 2,
                    'is_send' => 0
                )
            );

            // 資料刪除，僅可刪除尚未開始的couponh卷
            $this->common->command('delete',$table_name,$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function manual_coupon_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->manual_coupon_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

//手動coupon發送會員列表-----------------------------------------------------------------------------------------------------------

    public function manual_coupon_member($id, $page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_coupon';
        $_SESSION['left_list_sub_class'] = 'manual_coupon';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $filter_data = array($id);
        $menu_sub_name = $this->common->get_data_f1('topic','coupon','id = ?',$filter_data);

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
        $this->data['own_pages_title'] = "發送會員({$menu_sub_name})";
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$id}";
        $this->data['add_pages_url'] = "";

        /**
         * 定義狀態參數
         *
         * status_label : 定義使用狀態名稱
        **/
        $this->data['use_status_label'] = $this->data['_phrase']['coupon_use_status'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(),$this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 定義搜尋陣列
        $search_data = array('keyword' => '','start_date' => '','end_date' => '','use_status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        // 定義資料庫搜尋
        $sql = "SELECT member_list.member_name, member_coupon.prefix_code, member_coupon.code, member_coupon.full_code,
                       member_coupon.use_status,
                       if(member_coupon.use_date != '0000-00-00 00:00:00', member_coupon.use_date, '') AS use_date
                FROM coupon AS coupon
                    LEFT JOIN member_coupon AS member_coupon ON coupon.id = member_coupon.coupon_id
                    LEFT JOIN member_analysis_temporary AS member_list ON member_coupon.member_id = member_list.id
                WHERE coupon.id = ? AND member_coupon.coupon_type = 2 AND coupon.is_send >= 1 ";
        $filter_data = array($id);

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (member_list.member_name like ? OR member_coupon.prefix_code like ? OR member_coupon.code like ? OR member_coupon.full_code like ?) ";
            $keyword_data = array(
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%"
            );
            $filter_data = array_merge($filter_data,$keyword_data);
        }

        // 定義開始日期搜尋
        if($this->data["start_date"] != "") {
            $sql.= "AND member_coupon.start_date <= ? ";
            $filter_data[] = $this->data["start_date"];
        }

        // 定義結束日期搜尋
        if($this->data["end_date"] != "") {
            $sql.= "AND member_coupon.end_date >= ? ";
            $filter_data[] = $this->data["end_date"];
        }

        // 定義狀態搜尋
        if($this->data["use_status_sel"] != "") {
            $sql.= "AND member_coupon.use_status = ? ";
            $filter_data[] = $this->data["use_status_sel"];
        }
        $sql.= "ORDER BY member_coupon.use_date DESC ";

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

            // 定義使用狀態
            $value['use_status_class'] = $this->data['_phrase']['coupon_use_status_class'][$value['use_status']];
            $value['use_status_str'] = $this->data['_phrase']['coupon_use_status'][$value['use_status']];

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/coupon/manual_coupon_member.html',$this->data);
    }

//通用coupon-----------------------------------------------------------------------------------------------------------

	public function common_coupon($page=1)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coupon';
		$_SESSION['left_list_sub_class'] = 'common_coupon';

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

		/**
		 * 定義頁面參數
		 *
		 * own_pages_url : 定義自身頁面連結
		 * add_pages_url : 定義新增連結
		 * multiple_del_pages_url : 定義多選刪除連結
		 * ajax_table_name : 定義ajax要處理的資料表名稱
		**/
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/common_coupon_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/common_coupon_multiple_del/{$this->data['uri_second']}";
		$this->data['ajax_table_name'] = "coupon";

        /**
         * 定義狀態參數
         *
         * status_label : 定義處理狀態名稱
         * discount_type_label : 定義coupon折扣類型名稱
        **/
        $this->data['status_label'] = $this->data['_phrase']['status'];
        $this->data['discount_type_label'] = array('' => '全部') + $this->data['_phrase']['coupon_discount_type'];

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','start_date' => '','end_date' => '','discount_type_sel' => '','status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

		// 定義資料庫搜尋
        $sql = "SELECT coupon.id, coupon.fixed_code, coupon.topic, coupon.achieve_price, coupon.discount_price,
                       coupon.effect_day, coupon.start_date, coupon.end_date, coupon.discount_type, coupon.use_num,
                       coupon.status,
                       IF(coupon.modify_time = '0000-00-00 00:00:00', coupon.create_time, coupon.modify_time) AS modify_time,
                       FORMAT(COUNT(member_coupon.id), 0) AS used_num_format
                FROM coupon AS coupon
                    LEFT JOIN member_coupon AS member_coupon ON coupon.id = member_coupon.coupon_id AND member_coupon.coupon_type = 3 AND member_coupon.use_status = 1
                WHERE coupon.coupon_type = 3  ";

		$filter_data = array();

		// 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (coupon.prefix_code LIKE ? OR coupon.topic LIKE ?) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義開始日期搜尋
        if($this->data["start_date"] != "") {
            $sql.= "AND coupon.start_date <= ? ";
            $filter_data[] = $this->data["start_date"];
        }

        // 定義結束日期搜尋
        if($this->data["end_date"] != "") {
            $sql.= "AND coupon.end_date >= ? ";
            $filter_data[] = $this->data["end_date"];
        }

        // 定義折扣類型搜尋
        if($this->data["discount_type_sel"] != "") {
            $sql.= "AND coupon.discount_type = ? ";
            $filter_data[] = $this->data["discount_type_sel"];
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND coupon.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

		$sql.= "GROUP BY coupon.id ORDER BY coupon.start_date DESC ";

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

        // 定義現在日期
        $now_date = date('Y-m-d');

		// 整理資料
		foreach ($this->data['table_list'] as $key => $value) {
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

			// 整理門檻金額與折扣
            $value['achieve_price']+= 0;
            $value['discount_price']+= 0;

            // 格式化門檻金額與折扣
            $value['achieve_price_format'] = number_format($value['achieve_price']);
            $value['discount_price_format'] = number_format($value['discount_price']);

            // 格式化可使用次數
            if($value['use_num'] >= 999999) {
                $value['use_num_format'] = '不限';
            } else {
                $value['use_num_format'] = number_format($value['use_num']);
            }

            // 定義日期區間群組
            $value['date_group'] = "{$value['start_date']}<br>{$value['end_date']}";

            // 折扣類型為滿額折扣，折扣後加上%
            if($value['discount_type'] == 1) {
                $value['discount_price_format'].= '%';
            }

            // 定義折扣類型
            $value['discount_type_class'] = $this->data['_phrase']['coupon_discount_type_class'][$value['discount_type']];
            $value['discount_type_str'] = $this->data['_phrase']['coupon_discount_type'][$value['discount_type']];

            // 定義狀態
            $value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];
            $value['status_str'] = $this->data['_phrase']['status'][$value['status']];

            // 定義是否可以編輯，尚未開始的規則才可以編輯
            $value['is_modify'] = ($value['start_date'] > $now_date) ? 1 : 0;

            // 定義每筆資料的管理連結 & 文字
            $value['member_url'] = "/{$this->data['uri_first']}/common_coupon_member/{$value['id']}";
            $value['member_url_title'] = "使用會員({$value['used_num_format']})";

			// 定義每筆資料的操作連結
			$value['edit_url'] = "/{$this->data['uri_first']}/common_coupon_edit/{$value['id']}";
			$value['del_url'] = "/{$this->data['uri_first']}/common_coupon_del/{$value['id']}";

			$this->data['table_list'][$key] = $value;
		}

		$this->load->view('/cms/coupon/common_coupon.html',$this->data);
	}

	public function common_coupon_add()
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coupon';
		$_SESSION['left_list_sub_class'] = 'common_coupon';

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
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/common_coupon_add_check";

        /**
         * 定義狀態參數
         *
         * discount_type_label : 定義coupon折扣類型名稱
         * coupon_label : 定義coupon標籤名稱
        **/
        $this->data['discount_type_label'] = $this->data['_phrase']['coupon_discount_type'];
        $this->data['coupon_label'] = $this->data['_phrase']['coupon_label'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		$this->load->view('/cms/coupon/common_coupon_add.html',$this->data);
	}

	public function common_coupon_add_check()
	{
		$table_name = 'coupon';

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
            'coupon_type' => 3,
            'send_type' => 'all_member',
            // use_num_type : 0為無限次數，1為自訂次數
            'use_num' => ($post_data['use_num_type'] == 0) ? 999999 :  $post_data['use_num'],
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('use_num_type');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));

		redirect($_SESSION['go_back_page']['url']);
	}

	public function common_coupon_edit($id)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_coupon';
		$_SESSION['left_list_sub_class'] = 'common_coupon';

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
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/common_coupon_edit_check";

        /**
         * 定義狀態參數
         *
         * discount_type_label : 定義coupon折扣類型名稱
         * coupon_label : 定義coupon標籤名稱
        **/
        $this->data['discount_type_label'] = $this->data['_phrase']['coupon_discount_type'];
        $this->data['coupon_label'] = $this->data['_phrase']['coupon_label'];

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 定義現在日期
        $now_date = date('Y-m-d');

        // 顯示資料，尚未開始的couponh卷才可以進入
		$sql = "SELECT * FROM coupon WHERE id = ? AND coupon_type = 3 AND start_date > ? ";
		$filter_data = array($id, $now_date);
		$result_data = $this->common->select_edit($sql,$filter_data);
		$this->data['form_list'] = $result_data;

        // 整理門檻金額與折扣
        $this->data['form_list']['achieve_price']+= 0;
        $this->data['form_list']['discount_price']+= 0;

		$this->load->view('/cms/coupon/common_coupon_edit.html',$this->data);
	}

	public function common_coupon_edit_check()
	{
		$table_name = 'coupon';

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
            // use_num_type : 0為無限次數，1為自訂次數
            'use_num' => ($post_data['use_num_type'] == 0) ? 999999 :  $post_data['use_num'],
			'status' => isset($post_data['status']) ? $post_data['status'] : 0,
			'modify_time' => date('Y-m-d H:i:s'),
			'modifier' => $_SESSION['admin_info']['account']
		);
		$unset_data = array('id', 'use_num_type');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 定義現在日期
        $now_date = date('Y-m-d');

		// 修改資料，僅可修改尚未開始的couponh卷
		$data = array(
			'filed_data' => $input_data,
			'cond' => array(
                'id' => $id,
                'coupon_type' => 3,
                'start_date > ' => $now_date
            )
		);

		$this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

		redirect($_SESSION['go_back_page']['url']);
	}

	public function common_coupon_del($id)
	{
		$table_name = 'coupon';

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

        // 定義現在日期
        $now_date = date('Y-m-d');

        foreach ($id as $key => $value) {
        	$data = array(
				'filed_data' => array(),
				'cond' => array(
                    'id' => $value,
                    'coupon_type' => 3,
                    'start_date > ' => $now_date
                )
			);

			// 資料刪除，僅可刪除尚未開始的couponh卷
			$this->common->command('delete',$table_name,$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
        }

		redirect($_SESSION['go_back_page']['url']);
	}

	// 多選刪除處理
    public function common_coupon_multiple_del($page_name)
    {
    	// 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->common_coupon_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

//通用coupon使用會員列表-----------------------------------------------------------------------------------------------------------

    public function common_coupon_member($id, $page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_coupon';
        $_SESSION['left_list_sub_class'] = 'common_coupon';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $filter_data = array($id);
        $menu_sub_name = $this->common->get_data_f1('topic','coupon','id = ?',$filter_data);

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
        $this->data['own_pages_title'] = "使用會員({$menu_sub_name})";
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$id}";
        $this->data['add_pages_url'] = "";

        /**
         * 定義狀態參數
         *
         * status_label : 定義使用狀態名稱
        **/
        $this->data['use_status_label'] = $this->data['_phrase']['coupon_use_status'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(),$this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 定義搜尋陣列
        $search_data = array('keyword' => '','start_date' => '','end_date' => '','use_status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        // 定義資料庫搜尋
        $sql = "SELECT member_list.member_name, member_coupon.prefix_code, member_coupon.code, member_coupon.full_code,
                       member_coupon.use_status,
                       if(member_coupon.use_date != '0000-00-00 00:00:00', member_coupon.use_date, '') AS use_date
                FROM coupon AS coupon
                    LEFT JOIN member_coupon AS member_coupon ON coupon.id = member_coupon.coupon_id
                    LEFT JOIN member_analysis_temporary AS member_list ON member_coupon.member_id = member_list.id
                WHERE coupon.id = ? AND member_coupon.coupon_type = 3 ";
        $filter_data = array($id);

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (member_list.member_name like ? OR member_coupon.prefix_code like ? OR member_coupon.code like ? OR member_coupon.full_code like ?) ";
            $keyword_data = array(
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%",
                "%{$this->data["keyword"]}%"
            );
            $filter_data = array_merge($filter_data,$keyword_data);
        }

        // 定義開始日期搜尋
        if($this->data["start_date"] != "") {
            $sql.= "AND member_coupon.start_date <= ? ";
            $filter_data[] = $this->data["start_date"];
        }

        // 定義結束日期搜尋
        if($this->data["end_date"] != "") {
            $sql.= "AND member_coupon.end_date >= ? ";
            $filter_data[] = $this->data["end_date"];
        }

        // 定義狀態搜尋
        if($this->data["use_status_sel"] != "") {
            $sql.= "AND member_coupon.use_status = ? ";
            $filter_data[] = $this->data["use_status_sel"];
        }
        $sql.= "ORDER BY member_coupon.use_date DESC ";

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

            // 定義使用狀態
            $value['use_status_class'] = $this->data['_phrase']['coupon_use_status_class'][$value['use_status']];
            $value['use_status_str'] = $this->data['_phrase']['coupon_use_status'][$value['use_status']];

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/coupon/common_coupon_member.html',$this->data);
    }
}