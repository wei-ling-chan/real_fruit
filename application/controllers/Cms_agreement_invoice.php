<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_agreement_invoice extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

		// 驗證是否有登入
		$this->is_login('cms/login');

                // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_agreement';
        $_SESSION['left_list_sub_class'] = 'agreement_invoice';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);
	}

    // 發票
    public function list($page=1)
    {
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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/add";
        $this->data['ajax_table_name'] = "banner_list";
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

        $this->data = $this->getListData($this->data,$page);

        $this->load->view('/cms/agreement/agreement_invoice_list.html',$this->data);
    }

    function getListData($data,$page){
        // 定義資料庫搜尋
        $sql = "SELECT *
                FROM agreement_invoice_list_version_map AS aiv
                LEFT JOIN agreement_payment_list_version_map AS apv ON aiv.agreement_payment_id=apv.id
                LEFT JOIN agreement_list_version_map AS av ON apv.agreement_id =av.id
                LEFT JOIN agreement_customer_list_version_map AS acv ON av.agreement_customer_id=acv.id
                WHERE aiv.status >-2 ";

       
        $filter_data = array();

        // 定義關鍵字搜尋
        if($data["keyword"] != "") {
            $sql.= " AND (AC.name LIKE ?  OR aiv.invoice_num LIKE ?) ";
            $filter_data[] = "%{$data["keyword"]}%";
            $filter_data[] = "%{$data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($data["status_sel"] != "") {
            $sql.= "AND aiv.status = ? ";
            $filter_data[] = $data["status_sel"];
        }

        $sql.= " ORDER BY aiv.id ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $data['own_pages_url'],     //分頁URL
            'per_page' => 30,                               //每頁顯示筆數
            'uri_segment' => 3,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得資料
        $return_data = $this->common->select_pages($sql,$filter_data,$page_variable);
        $data['table_list'] = $return_data['table_list'];
        $data['total_rows'] = $return_data['total_rows'];
        $data['total_page'] = $return_data['total_page'];

        // 整理資料
        foreach ($data['table_list'] as $key => $value) {

            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$data['uri_first']}/edit/{$value['id']}";
            

            $value['version_list']="/{$data['uri_first']}/version_list/{$value['agreement_invoice_id']}";
            $value['max_version']=$this->common->get_data_f1('MAX(version)','agreement_invoice_list_version_map', ' `agreement_invoice_id` ='.$value['agreement_invoice_id']);

            $data['table_list'][$key] = $value;

        }
        return $data;

    }

    // 發票新增
    public function add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_agreement';
        $_SESSION['left_list_sub_class'] = 'agreement_invoice';

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['own_pages_title'] = "新增{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();


        // 取得合約列表
        $sql = "SELECT acv.name_short,av.agreement_num,apv.period as payment_period ,av.type as agreement_type,apv.* FROM agreement_payment_list_version_map AS apv 
                    LEFT JOIN agreement_list_version_map AS av ON apv.agreement_id=av.id
                    LEFT JOIN agreement_customer_list_version_map  AS acv ON av.agreement_customer_id =acv.agreement_customer_id
                    WHERE apv.status>0 
                    AND acv.version = (
                        SELECT MAX(version)
                        FROM agreement_customer_list_version_map
                        WHERE agreement_customer_id = acv.agreement_customer_id AND status > 0) 
                    AND av.version = (
                        SELECT MAX(version)
                        FROM agreement_list_version_map
                        WHERE agreement_id = av.agreement_id
                        AND status > 0
                    AND apv.version = (SELECT MAX(version)
                    FROM agreement_payment_list_version_map
                    WHERE agreement_payment_id = apv.agreement_payment_id AND status > 0) 
                    ); ";

        $agreement_payment_list = $this->common->get_data($sql);

        // muki_printr($agreement_payment_list['result_data']);exit;


        foreach($agreement_payment_list['result_data'] as $key => $value){


            $value['type_name']=isset($this->data['_phrase']['agreement_type'][$value['agreement_type']])?$this->data['_phrase']['agreement_type'][$value['agreement_type']]:'未知類別';
             $value['period']=isset($this->data['_phrase']['agreement_payment_period'][$value['payment_period']])?$this->data['_phrase']['agreement_payment_period'][$value['payment_period']]:'未知類別';

            $this->data['agreement_payment_list'][$key]=$value;
        }

       
                // muki_printr($agreement_payment_list);exit;
        $this->data['data']=array(
            'id' => 0,
            'agreement_payment_id'=>'',
            'invoice_num'=> '',
            'agreement_id' => '',
            'invoice_date' => '',
            'send_date' =>'',
            'pic_invoice' => '',
            'pic_letter' => '',
            'pic_receipt' => '',
            'amount_untaxed' => '',
            'amount_tax' => '',
            'amount_tax_included' => '',
            'status' => 1,
            'modifier' => '',
            'create_time' => '',
            'modify_time' => '',
        );
        $this->load->view('/cms/agreement/add/agreement_invoice_add.html',$this->data);
    }

        // 合約新增送出

    public function add_check()
    {
        $table_name = 'agreement_invoice_list';
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
        if (isset($_FILES["pic_invoice"]["tmp_name"])){
            // 記錄上傳資料
            $files_elem_name = 'pic_invoice';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_invoice"]["tmp_name"];                   
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => 'agreement_pic_invoice_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );
            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
        }

        if (isset($_FILES["pic_letter"]["tmp_name"])){
            // 記錄上傳資料
            $files_elem_name = 'pic_letter';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_letter"]["tmp_name"];                   
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => 'agreement_pic_invoice_letter'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );
            $result_data_letter = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
        }

        if (isset($_FILES["pic_receipt"]["tmp_name"])){
            // 記錄上傳資料
            $files_elem_name = 'pic_receipt';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_receipt"]["tmp_name"];                   
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => 'agreement_pic_invoice_receipt'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );
            $result_data_receipt = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
        }


        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];
        // 整理輸入資料
        $append_data = array(
            'pic_invoice' => isset($result_data['file_name']) ? $result_data['file_name'] : '',
            'pic_letter' => isset($result_data_letter['file_name']) ? $result_data_letter['file_name'] : '',
            'pic_receipt' => isset($result_data_receipt['file_name']) ? $result_data_receipt['file_name'] : '',
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','products_map','product_plus_map','id_edit');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);


        // 新增資料
        $data = array(
            'filed_data' => $input_data_all,
            'cond' => array()
        );

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));



        $agreement_invoice_id=$res['value'];

        $_SESSION['CMS_MESSAGE'] = '新增成功';

        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');
        redirect($_SESSION['go_back_page']['url']);
    }

    public function edit($id=0)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_agreement';
        $_SESSION['left_list_sub_class'] = 'agreement_invoice';

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['own_pages_title'] = "新增{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $sql = "SELECT AI.* 
                    FROM agreement_invoice_list AS AI
                    WHERE AI.id=?";
        $filter_data[] = $id;

        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['data'] = $result_data;

        // muki_printr($this->data['data']);exit;



        // 取得合約列表
        $sql = "SELECT al.id,al.agreement_customer_id ,ac.name_short,al.agreement_num,al.type,al.sign_date 
                    FROM agreement_list AS al 
                    LEFT JOIN agreement_customer_list  AS ac ON al.agreement_customer_id =ac.id
                    WHERE al.status>0 
                    ORDER BY al.sign_date DESC ";

        $agreement_customer_list = $this->common->get_data($sql);

        foreach($agreement_customer_list['result_data'] as $key => $value){
            $this->data['agreement_list'][$key]=$value;

            $this->data['agreement_list'][$key]['type_name']=isset($this->data['_phrase']['agreement_type'][$value['type']])?$this->data['_phrase']['agreement_type'][$value['type']]:'未知類別';
        }

        // muki_printr($this->data['agreement_list']);exit;



        $this->load->view('/cms/agreement/add/agreement_invoice_add.html',$this->data);
    }

        // 合約新增送出

    public function edit_check()
    {
        $table_name = 'agreement_invoice_list';
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        // muki_printr($_FILES);exit;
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

        if (isset($_FILES["pic_invoice"]["tmp_name"])){
            // 記錄上傳資料
            $files_elem_name = 'pic_invoice';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_invoice"]["tmp_name"];                   
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => 'agreement_pic_invoice_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );
            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

            if($result_data['file_name']!='' ){
                $append_data['pic_invoice']=$result_data['file_name'];
            }
            

        }

        if (isset($_FILES["pic_letter"]["tmp_name"])){
            // 記錄上傳資料
            $files_elem_name = 'pic_letter';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_letter"]["tmp_name"];                   
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => 'agreement_pic_invoice_letter'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );
            $result_data_letter = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

            if($result_data_letter['file_name']!='' ){
                $append_data['pic_letter']=$result_data_letter['file_name'];
            }
           
        }

        if (isset($_FILES["pic_receipt"]["tmp_name"])){
            // 記錄上傳資料
            $files_elem_name = 'pic_receipt';//上傳元素名稱
            $files_tmp_name = $_FILES["pic_receipt"]["tmp_name"];                   
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => 'agreement_pic_invoice_receipt'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );
            $result_data_receipt = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);

           

            if($result_data_receipt['file_name']!='' ){
                 $append_data['pic_receipt']=$result_data_receipt['file_name'];
            }
        }


        $unset_data = array('id','id_edit','products_map','product_plus_map');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);
        // 編輯資料
        $data = array(
            'filed_data' => $input_data_all,
            'cond' => array('id' => $post_data['id_edit'])
        );


        $res = $this->common->command('update',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","編輯{$menu_data['short_topic']}"));

        $invoice_id=$res['value'];

        $_SESSION['CMS_MESSAGE'] = '編輯成功';

        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');
        redirect($_SESSION['go_back_page']['url']);
    }


}
