<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_orders extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

		// 驗證是否有登入
		$this->is_login('cms/login');
	}

//訂單列表-----------------------------------------------------------------------------------------------------------

    public function orders_list($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_orders';
        $_SESSION['left_list_sub_class'] = 'orders_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($this->data['uri_second']);

        // 輸入資料做XSS處理
        $post_data = $this->input->post(NULL, TRUE);

        // 定義表格資料
        $this->data['table_list'] = array();

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * add_pages_url : 定義新增連結
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url'] = "";

        /**
         * 定義狀態參數
         *
         * orders_status_label : 定義訂單狀態名稱
         * payment_status_label : 定義訂單付款名稱
         * payment_method_label : 定義付款方式名稱
        **/
        $this->data['orders_status_label'] = array('' => '全部') + $this->data['_phrase']['orders_status'];
        $this->data['payment_status_label'] = array('' => '全部') + $this->data['_phrase']['orders_payment_status'];
        $this->data['payment_method_label'] = array('' => '全部') + $this->data['_phrase']['orders_payment_method'];

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 處理會員列表過來的會員ID
        $member_id = '';
        if($this->input->get('member_id') != '') {
            $member_id = $this->input->get('member_id');
        }

        // 定義搜尋陣列
        $search_data = array(
            'member_id' => $member_id,
            'keyword' => '',
            'shipping_method_sel' => '',
            'payment_method_sel' => '',
            'payment_status_sel' => '',
            'orders_status_sel' => '',
            'start_orders_date' => '',
            'end_orders_date' => ''
        );
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 處理會員列表過來的上一頁設定
        if(!($member_id != '' OR $this->data['member_id'] != '')) {
            // 定義返回上頁網址
            $this->history_page->clearHistory();
            $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);
        }

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 建立會員暫存表
        $this->temporary_table_model->create_member_analysis_temporary();

        $member_list = array();
        $sql = "SELECT `id`, `member_name`
                FROM `member_analysis_temporary`
                WHERE `status` > -2 ";
        $result_data = $this->common->get_data($sql);
        if ($result_data['num_rows'] > 0){
            foreach ($result_data['result_data'] as $key1 => $val1){
                $member_list[$val1['id']] = $val1;
            }
        }
        $this->data['member_list'] = $member_list;


        // 定義資料庫搜尋
        $sql = "SELECT orders.id, orders.orders_number, orders.member_account, member_list.member_name,
                       orders.orders_total, orders.orders_date, orders.orders_time,orders.payment_method,
                       orders.payment_status, orders.orders_status, orders.transaction_id,
                       COUNT(orders_logs.id) AS orders_logs_num
                FROM orders AS orders
                    LEFT JOIN orders_logs AS orders_logs ON orders.id = orders_logs.orders_id
                    LEFT JOIN member_analysis_temporary AS member_list ON orders.member_id = member_list.id
                WHERE 1 ";

        $filter_data = array();

        // 定義會員ID搜尋
        if($this->data["member_id"] != "") {
            $sql.= "AND orders.member_id = ? ";
            $filter_data[] = $this->data["member_id"];
        }

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (orders.orders_number LIKE ? OR orders.member_account LIKE ? OR member_list.member_name LIKE ?) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
            $filter_data[] = "%{$this->data["keyword"]}%";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義付款狀態搜尋
        if($this->data["payment_status_sel"] != "") {
            $sql.= "AND orders.payment_status = ? ";
            $filter_data[] = $this->data["payment_status_sel"];
        }

        // 定義付款方式搜尋
        if($this->data["payment_method_sel"] != "") {
            $sql.= "AND orders.payment_method = ? ";
            $filter_data[] = $this->data["payment_method_sel"];
        }

        // 定義訂單狀態搜尋
        if($this->data["orders_status_sel"] != "") {
            $sql.= "AND orders.orders_status = ? ";
            $filter_data[] = $this->data["orders_status_sel"];
        }

        // 定義開始訂單時間搜尋
        if($this->data['start_orders_date'] != "") {
            $sql.= "AND orders.orders_date >= ? ";
            $filter_data[] = $this->data['start_orders_date'];
        }

        // 定義結束訂單時間搜尋
        if($this->data['end_orders_date'] != "") {
            $sql.= "AND orders.orders_date <= ? ";
            $filter_data[] = $this->data['end_orders_date'];
        }

        $sql.= "GROUP BY orders.id ORDER BY orders.orders_time DESC ";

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
            // 定義訂單金額
            $value['orders_total']+= 0;
            $value['orders_total_format'] = number_format($value['orders_total']);

            // 定義付款方式
            $value['payment_method_class'] = $this->data['_phrase']['orders_payment_method_class'][$value['payment_method']];
            $value['payment_method_str'] = $this->data['_phrase']['orders_payment_method'][$value['payment_method']];

            // 定義付款狀態
            $value['payment_status_class'] = $this->data['_phrase']['orders_payment_status_class'][$value['payment_status']];
            $value['payment_status_str'] = $this->data['_phrase']['orders_payment_status'][$value['payment_status']];

            // 定義訂單狀態
            $value['orders_status_class'] = $this->data['_phrase']['orders_status_class'][$value['orders_status']];
            $value['orders_status_str'] = $this->data['_phrase']['orders_status'][$value['orders_status']];

            // 定義每筆資料的管理連結 & 文字
            $value['sub_url'] = "/{$this->data['uri_first']}/order_logs/{$value['id']}";
            $value['sub_url_title'] = "訂單記錄({$value['orders_logs_num']})";

            if ($value['transaction_id'] != '' && $value['payment_status'] == 1) {
                $value['refund_url'] = "/{$this->data['uri_first']}/linepay_refund/{$value['id']}";
                $value['refund_url_title'] = "退款";
            }


            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/orders_edit/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/orders/orders_list.html',$this->data);
    }

    public function orders_edit($id)
    {
        // 讀取訂單model
        $this->load->model('shopping/orders_model');

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_orders';
        $_SESSION['left_list_sub_class'] = 'orders_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 取得產品資訊
        $product_info = $this->common->get_system_conf('PRODUCT_INFO');
        $this->product_info = $product_info;

        /**
         * 定義預設參數
         *
         * temperature_level_status : 取得產品資訊 - 溫層狀態
        **/
        $this->data['temperature_level_status'] = $this->product_info['temperature_level_status'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
         *
        **/
        $this->data['own_pages_title'] = "修改{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/orders_edit_check";

        /**
         * 定義狀態參數
         *
         * orders_status_label : 定義包裹狀態名稱
         * payment_status_label : 定義包裹付款名稱
         * orders_detail_product_type_label : 定義訂單明細產品類型狀態名稱
         *
        **/
        $this->data['orders_status_label'] = $this->data['_phrase']['orders_status'];
        $this->data['payment_status_label'] = $this->data['_phrase']['orders_payment_status'];
        $this->data['orders_detail_product_type_label'] = $this->data['_phrase']['orders_detail_product_type'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得訂單資料
        $search_data = array(
            'orders_id' => $id
        );
        $res = $this->orders_model->get_orders_data($search_data, 'SINGLE');
        $this->data['orders_num'] = $res['num_rows'];
        $this->data['orders_data'] = $res['result_data'];

        // 有找到訂單資料，就處理資料的顯示，反之跳回前頁面
        if($this->data['orders_num'] == 1) {
            // 定義訂單狀態
            $this->data['orders_data']['orders_status_str'] = $this->data['_phrase']['orders_status'][$this->data['orders_data']['orders_status']];

            // 發票類型
            $this->data['orders_data']['orders_invoice_type'] = $this->data['_phrase']['orders_invoice_type'][$this->data['orders_data']['invoice_type']];

            // 定義繳費方式
            $this->data['orders_data']['payment_method_str'] = $this->data['_phrase']['orders_payment_method'][$this->data['orders_data']['payment_method']];

            // 定義取件方式
            $this->data['orders_data']['delivery_method_str'] = $this->data['_phrase']['orders_delivery_method'][$this->data['orders_data']['delivery_method']];

            // 定義繳費時間
            $this->data['orders_data']['payment_time'] = ($this->data['orders_data']['payment_time'] != '0000-00-00 00:00:00') ? $this->data['orders_data']['payment_time'] : '';

            // 繳費方式為ATM才處理
            if($this->data['orders_data']['payment_method'] == 2) {
                // 解析交易資訊
                $this->data['orders_data']['payment_result'] = json_decode($this->data['orders_data']['payment_result'], TRUE);
            }

            // 取得訂單明細資料
            $search_data = array(
                'orders_id' => $id
            );
            $res = $this->orders_model->get_orders_detail_data($search_data);
            $this->data['orders_detail_num'] = $res['num_rows'];
            $this->data['orders_detail_data'] = $res['product_type_data'];

            // 取得訂單會員資訊
            $search_data = array(
                'orders_id' => $id
            );
            $res = $this->orders_model->get_orders_member_info_data($search_data, 'SINGLE');
            $this->data['orders_member_info_num'] = $res['num_rows'];
            $this->data['orders_member_info_data'] = $res['result_data'];

            $this->load->view('/cms/orders/orders_edit.html',$this->data);
        } else {
            $url = isset($_SESSION['go_back_page']) ? $_SESSION['go_back_page']['url'] : '/cms';

            redirect($url);
        }
    }

    public function orders_edit_check()
    {
        // 載入訂單model
        $this->load->library('shopping/orders');
        $this->load->model('shopping/orders_model');

        // 輸入資料做XSS處理
        $post_data = $this->input->post(NULL, TRUE);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        /**
         * 定義初始資料
         *
         * orders_data : 包裹資料
         * orders_product_data : 包裹原始產品資料
         *
        **/
        $orders_data = array();
        $orders_product_data = array();

        // 做XSS處理
        $post_data = $this->input->post(NULL,TRUE);

        // 編輯包裹
        $res = $this->orders->modify_orders_by_cms($post_data);

        if($res['result']) {
            $_SESSION['SYSTEM_CODE'] = '1';
            $_SESSION['SYSTEM_MESSAGE'] = '資料修改成功!';
            $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));       //設定一次性SESSION

            // 寫後台logs
            muki_logs('admin_logs',$_SESSION['admin_info']['id'],"{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})");
        } else {
            $_SESSION['SYSTEM_CODE'] = '0';
            $_SESSION['SYSTEM_MESSAGE'] = '資料修改失敗!';
            $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));       //設定一次性SESSION
        }

        redirect($_SESSION['go_back_page']['url']);
    }

//訂單紀錄列表-----------------------------------------------------------------------------------------------------------

    public function order_logs($orders_id, $page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_orders';
        $_SESSION['left_list_sub_class'] = 'orders_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $filter_data = array($orders_id);
        $menu_topic = $this->common->get_data_f1('orders_number','orders','id = ?',$filter_data);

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
        $this->data['own_pages_title'] = "訂單記錄({$menu_topic})";
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$orders_id}";
        $this->data['add_pages_url'] = "";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(),$this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 定義搜尋陣列
        $search_data = array('keyword' => '','start_date' => '','end_date' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT orders_logs.id, orders_logs.orders_id,
                       orders_logs.modifier, orders_logs.ip_address, orders_logs.create_time
                FROM orders AS orders
                    LEFT JOIN orders_logs AS orders_logs ON orders.id = orders_logs.orders_id
                WHERE orders.id = ? ";

        $filter_data = array($orders_id);

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (orders_logs.modifier LIKE ? OR orders_logs.ip_address LIKE ?) ";
            $filter_data[] = "%{$this->data['keyword']}%";
            $filter_data[] = "%{$this->data['keyword']}%";
        }

        // 定義開始建立時間搜尋
        if($this->data["start_date"] != "") {
            $sql.= "AND orders_logs.create_time >= ? ";
            $filter_data[] = "{$this->data['start_date']} 00:00:00";
        }

        // 定義結束建立時間搜尋
        if($this->data["end_date"] != "") {
            $sql.= "AND orders_logs.create_time <= ? ";
            $filter_data[] = "{$this->data['end_date']} 23:59:59";
        }

        $sql.= "ORDER BY orders_logs.create_time DESC ";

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
            // 定義每筆資料的操作連結
            $value['view_url'] = "/{$this->data['uri_first']}/order_logs_view/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/orders/orders_logs.html',$this->data);
    }

    public function order_logs_view($id)
    {
        // 讀取訂單model
        $this->load->model('shopping/orders_model');

        $_SESSION['left_list_main_class'] = 'cms_orders';
        $_SESSION['left_list_sub_class'] = 'orders_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = "查看訂單紀錄";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/news_edit_check";

        /**
         * 定義狀態參數
         *
         * orders_status_label : 定義包裹狀態名稱
         * payment_status_label : 定義包裹付款名稱
         * orders_detail_product_type_label : 定義訂單明細產品類型狀態名稱
         *
        **/
        $this->data['orders_status_label'] = $this->data['_phrase']['orders_status'];
        $this->data['payment_status_label'] = $this->data['_phrase']['orders_payment_status'];
        $this->data['orders_detail_product_type_label'] = $this->data['_phrase']['orders_detail_product_type'];

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $res = $this->orders_model->get_orders_logs_data($id);

        // 有找到訂單資料，就處理資料的顯示，反之跳回前頁面
        if($res['num_rows'] == 1) {
            $this->data['orders_data'] = $res['orders_data'];
            $this->data['orders_detail_data'] = $res['orders_detail_data'];
            $this->data['orders_member_info_data'] = $res['orders_member_info_data'];

            ### 開始整理訂單資料 ###

            // 定義會員名稱
            $this->data['orders_data']['member_name'] = $this->data['orders_member_info_data']['member_name']['value'];

            // 定義訂單狀態
            $this->data['orders_data']['orders_status_str'] = $this->data['_phrase']['orders_status'][$this->data['orders_data']['orders_status']['value']];

            // 定義取件方式
            $this->data['orders_data']['delivery_method_str'] = $this->data['_phrase']['orders_delivery_method'][$this->data['orders_data']['delivery_method']['value']];

            // 定義繳費方式
            $this->data['orders_data']['payment_method_str'] = $this->data['_phrase']['orders_payment_method'][$this->data['orders_data']['payment_method']['value']];

            // 定義繳費時間
            $this->data['orders_data']['payment_time']['value'] = ($this->data['orders_data']['payment_time'] != '0000-00-00 00:00:00') ? $this->data['orders_data']['payment_time']['value'] : '';

            // 繳費方式為ATM才處理
            if($this->data['orders_data']['payment_method']['value'] == 2) {
                // 解析交易資訊
                $this->data['orders_data']['payment_result']['value'] = json_decode($this->data['orders_data']['payment_result']['value'], TRUE);
            }

            ### 結束整理訂單資料 ###

            $this->load->view('/cms/orders/orders_logs_view.html',$this->data);
        } else {
            $url = isset($_SESSION['go_back_page']) ? $_SESSION['go_back_page']['url'] : '/cms';

            redirect($url);
        }
    }


    public function linepay_refund($id)
    {
        // 檢查訂單
        // 定義資料庫搜尋
        $sql = "SELECT orders.id, orders.transaction_id, orders.orders_total, orders.orders_number
                FROM orders AS orders
                WHERE 1 and orders.id = ? AND orders.transaction_id != '' AND orders.payment_status = 1  ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql,$filter_data,'SINGLE');
        if ($res['num_rows'] == 1) {
            $orders_data = $res['result_data'];
            // 載入lib
            $this->load->library('cash_flow/cash_linepay');
            $res = $this->cash_linepay->refund($orders_data);
            if ($res['result']) {
                $_SESSION['SYSTEM_CODE'] = '0';
                $_SESSION['SYSTEM_MESSAGE'] = "退款成功";
            }else{
                $_SESSION['SYSTEM_CODE'] = '1';
                $_SESSION['SYSTEM_MESSAGE'] = $res['error_message'];
            }
        }else{
            $_SESSION['SYSTEM_CODE'] = '1';
            $_SESSION['SYSTEM_MESSAGE'] = '不符合退款條件';
        }
        $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));       //設定一次性SESSION

        redirect($_SESSION['go_back_page']['url']);
    }

}