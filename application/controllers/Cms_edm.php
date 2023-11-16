<?php if (!defined("BASEPATH")) {
    exit("No direct script access allowed");
}

class Cms_edm extends CMS_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('mailchimp');

        // 驗證是否有登入
        $this->is_login('cms/login');
    }

    public function campaign_list($page = 1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_edm';
        $_SESSION['left_list_sub_class']  = 'campaign_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic     = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($this->data['uri_second']);

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data          = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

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
        $this->data['own_pages_url']          = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url']          = "/{$this->data['uri_first']}/campaign_add";
        
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/campaign_multiple_del/{$this->data['uri_second']}";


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



        // 取得資料
        $res = $this->mailchimp->get_all_campaigns();

        // 定義分頁需要的變數
        $page_variable = array(
            'page'        => $page, //當前頁數
            'base_url'    => $this->data['own_pages_url'], //分頁URL
            'per_page'    => 30, //每頁顯示筆數
            'uri_segment' => 3, //URI哪一段為頁數
            'num_links'   => 3, //頁碼前後連結頁數
        );

        if($res['status_code']>0){
            $this->data['total_rows'] = count($res['data']);
            $this->data['total_page'] = floor($this->data['total_rows']/$page_variable['per_page']);            
            $this->data['total_page'] = $this->data['total_rows'] % $page_variable['per_page']==0 ? $this->data['total_page']: $this->data['total_page']+1; 



            // 整理由mailchimp取回來得所有值
            $table_list = $this->mailchimp->arrange_campaign_info($res['data']);            

            // 擷取分頁需要的值
            $offset = (1-$page) * $page_variable['per_page'];
            $length = $page_variable['per_page'];
            $this->data['table_list'] = array_slice($table_list, $offset, $length);

        } 

        $page_variable['total_rows'] = isset($this->data['total_rows'])? $this->data['total_rows']: 0;

        // 設定分頁
        muki_cms_page($page_variable);

        // 整理資料
        foreach ($this->data['table_list'] as $key => $value) {
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/campaign_edit/{$value['id']}";
            $value['del_url']  = "/{$this->data['uri_first']}/campaign_del/{$value['id']}";
            $value['send_url']  = "/{$this->data['uri_first']}/campaign_send/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/edm/campaign_list.html', $this->data);
    }

    public function campaign_add()
    {

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_edm';
        $_SESSION['left_list_sub_class']  = 'campaign_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic     = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
         **/
        $this->data['own_pages_title'] = "新增{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/campaign_add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $this->data['form_list'] = $this->mailchimp->init_campaign_info();

        $this->load->view('/cms/edm/campaign_info.html', $this->data);
    }

    public function campaign_add_check()
    {

        // 輸入資料做XSS處理
        $not_xss_clean_data = array("content");
        $post_data          = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data      = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $res = $this->mailchimp->create_campaign($post_data);

        $_SESSION['CMS_MESSAGE'] = $res['message'];
        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function campaign_edit($campaign_id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_edm';
        $_SESSION['left_list_sub_class']  = 'campaign_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic     = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
         **/
        $this->data['own_pages_title'] = "修改{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/campaign_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $campaign_info[] = $this->mailchimp->get_campaign_info($campaign_id);
        // 整理由mailchimp取回來得所有值
        $form_list = $this->mailchimp->arrange_campaign_info($campaign_info); 

        // muki_printr($form_list);exit;
        $this->data['form_list'] = $form_list[0];
        $this->data['form_list']['campaign_id'] = $campaign_id;

        $this->load->view('/cms/edm/campaign_info.html', $this->data);
    }

    public function campaign_edit_check()
    {

        // 輸入資料做XSS處理
        $not_xss_clean_data = array("content");
        $post_data          = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data      = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $campaign_id = $post_data['campaign_id'];
        $res = $this->mailchimp->update_campaign($campaign_id, $post_data);

        $_SESSION['CMS_MESSAGE'] = $res['message'];
        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function campaign_del($campaign_id)
    {
        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data      = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $res = $this->mailchimp->delete_campaign($campaign_id);
        $_SESSION['CMS_MESSAGE'] = $res['message'];
        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function campaign_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->campaign_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    public function campaign_send($campaign_id){
        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data      = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $res = $this->mailchimp->send_edm($campaign_id);
        $_SESSION['CMS_MESSAGE'] = $res['message'];
        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');

        redirect($_SESSION['go_back_page']['url']);
    }
    

    // ==========================================================
    // 訂閱者
    public function subscribe_list($page = 1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_edm';
        $_SESSION['left_list_sub_class']  = 'subscribe_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic     = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($this->data['uri_second']);

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data          = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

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
        $this->data['own_pages_url']          = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['add_pages_url']          = "/{$this->data['uri_first']}/subscribe_add";
        
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/subscribe_multiple_del/{$this->data['uri_second']}";

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得資料
        $res = $this->mailchimp->get_list_member();
        // muki_printr($res);exit;

        // 定義分頁需要的變數
        $page_variable = array(
            'page'        => $page, //當前頁數
            'base_url'    => $this->data['own_pages_url'], //分頁URL
            'per_page'    => 30, //每頁顯示筆數
            'uri_segment' => 3, //URI哪一段為頁數
            'num_links'   => 3, //頁碼前後連結頁數
        );

        if($res['status_code']>0){
            $this->data['total_rows'] = count($res['data']);
            $this->data['total_page'] = floor($this->data['total_rows']/$page_variable['per_page']);            
            $this->data['total_page'] = $this->data['total_rows'] % $page_variable['per_page']==0 ? $this->data['total_page']: $this->data['total_page']+1; 

            // 整理由mailchimp取回來得所有值
            $table_list = $this->mailchimp->arrange_subscribe_info($res['data']);            
            // 擷取分頁需要的值
            $offset = (1-$page) * $page_variable['per_page'];
            $length = $page_variable['per_page'];
            $this->data['table_list'] = array_slice($table_list, $offset, $length);

        } 

        $page_variable['total_rows'] = isset($this->data['total_rows'])? $this->data['total_rows']: 0;

        // 設定分頁
        muki_cms_page($page_variable);

        // 整理資料
        foreach ($this->data['table_list'] as $key => $value) {
            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/subscribe_edit/{$value['id']}";
            $value['del_url']  = "/{$this->data['uri_first']}/subscribe_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }
        // muki_printr($this->data['table_list']);exit;

        $this->load->view('/cms/edm/subscribe_list.html', $this->data);
    }
    public function subscribe_add()
    {

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_edm';
        $_SESSION['left_list_sub_class']  = 'subscribe_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic     = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
         **/
        $this->data['own_pages_title'] = "新增{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/subscribe_add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $this->data['form_list'] = $this->mailchimp->init_subscribe_info();

        $this->load->view('/cms/edm/subscribe_info.html', $this->data);
    }

    public function subscribe_add_check()
    {

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data          = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data      = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $res = $this->mailchimp->add_list_member($post_data);

        $_SESSION['CMS_MESSAGE'] = $res['message'];
        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function subscribe_edit($subscribe_id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_edm';
        $_SESSION['left_list_sub_class']  = 'subscribe_list';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic     = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
         **/
        $this->data['own_pages_title'] = "修改{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/subscribe_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得訂閱者mail
        $res = $this->mailchimp->get_list_member($subscribe_id);
        $mail = $res['data'][0]['email_address'];

        // 顯示資料
        $subscribe_info[] = $this->mailchimp->get_subscribe_info($mail);
        // muki_printr($subscribe_info);

        // 整理由mailchimp取回來得所有值
        $form_list = $this->mailchimp->arrange_subscribe_info($subscribe_info); 
        // muki_printr($form_list);exit;
        $this->data['form_list'] = $form_list[0];

        $this->load->view('/cms/edm/subscribe_info.html', $this->data);
    }

    public function subscribe_edit_check()
    {

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data          = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data      = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 訂閱者資料
        $subscribe_info = [
            'email_address' => $post_data['email_address'],
            'merge_fields' => [
                'FNAME' => $post_data['FNAME'],
                'LNAME' => $post_data['LNAME']                
            ],
        ];
        $res = $this->mailchimp->update_list_member($subscribe_info);

        $_SESSION['CMS_MESSAGE'] = $res['message'];
        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function subscribe_del($subscribe_id)
    {
        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data      = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得訂閱者mail
        $res = $this->mailchimp->get_list_member($subscribe_id);
        $mail = $res['data'][0]['email_address'];


        $res = $this->mailchimp->delete_list_member($mail);
        $_SESSION['CMS_MESSAGE'] = $res['message'];
        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function subscribe_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->subscribe_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }


}
