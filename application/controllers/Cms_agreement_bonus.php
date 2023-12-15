<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_agreement_bonus extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

		// 驗證是否有登入
		$this->is_login('cms/login');
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_agreement';
        $_SESSION['left_list_sub_class'] = 'agreement_bonus';
	}

    // 待辦事項預設項目列表
    public function list($page=1)
    {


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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/banner_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/banner_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "banner_list";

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
        $search_data = array('keyword'=>'', 'status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT at.*,ac.name AS customer_name ,ac.name_short AS customer_name_short,al.type,al.process 
                FROM agreement_todo_list AS at
                LEFT JOIN agreement_list AS al ON at.agreement_id=al.id
                LEFT JOIN agreement_customer_list AS ac ON ac.id=al.customer_id
                WHERE at.`status` >-2";
        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (url_link LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        // $sql.= "ORDER BY sort_id ";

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

            $value['type_name']='';
            if( $value['type']==1){
                $value['type_name']='新約';
            }else if($value['type']==2){
                $value['type_name']='續約';
            }else if($value['type']==3){
                $value['type_name']='加簽';
            }else if($value['type']==4){
                $value['type_name']='解約';
            }

            $value['process_name']='';
            if( $value['process']==1){
                $value['process_name']='未審核';
            }else if($value['process']==2){
                $value['process_name']='已審核';
            }else if($value['process']==3){
                $value['process_name']='執行中';
            }else if($value['process']==4){
                $value['process_name']='驗收中';
            }else if($value['process']==9){
                $value['process_name']='已完成';
            }



            $value['todo_process_name']='';
            if( $value['todo_process']==1){
                $value['todo_process_name']='未執行';
            }else if($value['todo_process']==2){
                $value['todo_process_name']='待確認';
            }else if($value['todo_process']==3){
                $value['todo_process_name']='執行中';
            }else if($value['todo_process']==4){
                $value['todo_process_name']='已完成';
            }else if($value['todo_process']==9){
                $value['todo_process_name']='已取消';
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/banner_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/banner_del/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/banner_del/{$value['id']}";


            $this->data['table_list'][$key] = $value;
            //頁面分類
        }

        // muki_printr($this->data['table_list']);exit;

        $this->load->view('/cms/agreement/agreement_bonus_list.html',$this->data);
    }
}