<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_agreement_payment extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

		// 驗證是否有登入
		$this->is_login('cms/login');
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_agreement';
        $_SESSION['left_list_sub_class'] = 'agreement_payment';

        // 取得後台管理員
        $sql = "SELECT id,name FROM admin_user";
        
        $admin_user_list = $this->common->get_data($sql);
        //下拉選項-管理員
        $this->data['admin_user_list']=$admin_user_list['result_data'];

        $this->data['admin_info']=$_SESSION['admin_info'];
        
        //取得片語
        $this->data['agreement_payment_status_array']= $this->data['_phrase']['agreement_payment_status'];

        $this->data['agreement_process_array']= $this->data['_phrase']['agreement_process'];

        $this->data['agreement_type_array']= $this->data['_phrase']['agreement_type'];
        
        $this->data['agreement_payment_period_array']= $this->data['_phrase']['agreement_payment_period'];

        $this->data['agreement_payment_tag_list'] = $this->data['_phrase']['agreement_payment_tag'];

        $this->data['status_label'] = $this->data['_phrase']['status'];

        //取得合約列表
        $sql = "SELECT acv.name,acv.name_short, av.*, 
                COALESCE(SUM(apv.price), 0) as sum_payment_apply, 
                av.amount_taxed - COALESCE(SUM(apv.price), 0) AS sum_payment_not_apply,
                COALESCE(SUM(CASE WHEN apv.payment_status = 3 THEN apv.price ELSE 0 END), 0) AS sum_payment_pay,
                av.amount_taxed - COALESCE(SUM(CASE WHEN apv.payment_status = 3 THEN apv.price ELSE 0 END), 0) AS sum_payment_notpay

               
                FROM agreement_list_version_map AS av
                LEFT JOIN agreement_customer_list_version_map AS acv ON av.agreement_customer_id = acv.agreement_customer_id
                LEFT JOIN agreement_payment_list_version_map AS apv ON apv.agreement_id = av.agreement_id AND apv.version = (SELECT MAX(version)
                    FROM agreement_payment_list_version_map
                    WHERE agreement_payment_id = apv.agreement_payment_id AND status > 0) 
                WHERE acv.version = (
                        SELECT MAX(version)
                        FROM agreement_customer_list_version_map
                        WHERE agreement_customer_id = acv.agreement_customer_id
                        AND status > 0
                    )
                    AND av.version = (
                        SELECT MAX(version)
                        FROM agreement_list_version_map
                        WHERE agreement_id = av.agreement_id
                        AND status > 0
                    )
                GROUP BY av.agreement_id;";

        $agreement_list = $this->common->get_data($sql);

        $this->data['agreement_list']=$agreement_list ['result_data'];

        // muki_printr($agreement_list);exit;


        foreach($agreement_list['result_data'] as $key => $value){
            $this->data['agreement_list'][$key]=$value;

            $this->data['agreement_list'][$key]['type_name']=isset($this->data['_phrase']['agreement_type'][$value['type']])?$this->data['_phrase']['agreement_type'][$value['type']]:'未知類別';
            
        }
	}

    // 付款列表
    public function list($page=1,$agreement_id=0)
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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/add";
        // $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/banner_multiple_del/{$this->data['uri_second']}";
        // $this->data['ajax_table_name'] = "banner_list";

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

        $sql = "
        SELECT apv.id,apv.*,av.agreement_num,av.sign_date,av.amount_untaxed,apv.agreement_id,acv.name AS customer_name ,acv.name_short 
                FROM agreement_payment_list_version_map AS apv
                LEFT JOIN agreement_list AS av ON apv.agreement_id=av.id
                LEFT JOIN agreement_customer_list AS acv ON acv.id=av.agreement_customer_id
                WHERE apv.status>-2 AND apv.version = (
                        SELECT MAX(version)
                        FROM agreement_payment_list_version_map
                        WHERE agreement_payment_id = apv.agreement_payment_id
                        AND status > 0
                    ) "
               ;
        $this->data['data']['data_all'] = $this->getListData($this->data,$page,$sql,$agreement_id);

        $this->data['data']['data_all']['nav_name'] = '全部('.count($this->data['data']['data_all']['table_list']).')';

        // muki_printr($this->data['data']['data_all']['table_list']);exit;

        $sql_notpay = $sql. " AND apv.payment_status=1";
        $this->data['data']['data_notpay'] = $this->getListData($this->data,$page,$sql_notpay,$agreement_id);
        $this->data['data']['data_notpay']['nav_name'] = '未付款('.count($this->data['data']['data_notpay']['table_list']).')';;

        $sql_paycheck = $sql." AND apv.payment_status=2";
        $this->data['data']['data_paycheck'] = $this->getListData($this->data,$page,$sql_paycheck,$agreement_id);
        $this->data['data']['data_paycheck']['nav_name'] = '已收票('.count($this->data['data']['data_paycheck']['table_list']).')';

        $sql_paycash = $sql. " AND apv.payment_status=3";
        $this->data['data']['data_paycash'] = $this->getListData($this->data,$page,$sql_paycash,$agreement_id);
        $this->data['data']['data_paycash']['nav_name'] = '已匯款/已兌現('.count($this->data['data']['data_paycash']['table_list']).')';;


        
        $this->load->view('/cms/agreement/agreement_payment_list.html',$this->data);
    }

    function getListData($data,$page,$sql,$agreement_id){
        $getListData=array();
        
        $filter_data = array();

        // 定義關鍵字搜尋
        if($data["keyword"] != "") {
            $sql.= " AND (acv.name LIKE ? ) ";
            $filter_data[] = "%{$data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($data["status_sel"] != "") {
            $sql.= " AND apv.status = ? ";
            $filter_data[] = $data["status_sel"];
        }

        if ($agreement_id!=0){
            $sql.=" AND av.id= ? ";
            $filter_data[] = $agreement_id;
        }

        $sql.= " ORDER BY apv.id  ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $data['own_pages_url'],     //分頁URL
            'per_page' => 999999,                               //每頁顯示筆數
            'uri_segment' => 3,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得資料
        $return_data = $this->common->select_pages($sql,$filter_data,$page_variable);
        $data['table_list'] = $return_data['table_list'];
        $data['total_rows'] = $return_data['total_rows'];
        $data['total_page'] = $return_data['total_page'];

        $getListData['table_list']=array();
        $total_amount_taxed=0; 

        // muki_printr($data['table_list'] );exit;

        // 整理資料
        foreach ($data['table_list'] as $key => $value) {
             $total_amount_taxed=$total_amount_taxed + $value['price'];
            // $value['type_name']='';

                      // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$data['uri_first']}/edit/{$value['id']}";
            $value['copy_url'] = "/{$data['uri_first']}/copy/{$value['id']}";


            $value['version_list']="/{$data['uri_first']}/version_list/{$value['id']}";

            // $value['max_version']=$this->common->get_data_f1('MAX(version)','agreement_payment_list_version_map', ' `agreement_payment_id` ='.$value['agreement_payment_id']);

            $value['type_name']=isset($value['type'])&&isset($this->data['_phrase']['agreement_type'][$value['type']])?$this->data['_phrase']['agreement_type'][$value['type']]:'未知類別';

            // $data['table_list'][$key] = $value;

             $getListData['table_list'][$key] = $value;

        }

        $getListData['total_amount_taxed']=$total_amount_taxed;
        return $getListData;
    }

    // 付款新增
    public function add($agreement_id='')
    {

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
        $this->data['period_array']=array();
        if($agreement_id !=''){
            $sql_period = "SELECT Max(version),agreement_payment_id,period FROM `agreement_payment_list_version_map` WHERE agreement_id={$agreement_id} AND status=1 GROUP By agreement_payment_id;";
            $return_data =$this->common->get_data($sql_period);
            $period_array1=$return_data ['result_data'];

            foreach ($period_array1 as $key =>$val){
                $this->data['period_array'][$val['period']]=$val['agreement_payment_id'];
            }

        }

        




        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['own_pages_title'] = "新增{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        //預設數值
        $this->data['data'] = array(
            'id'=>'',
            'agreement_id'=>$agreement_id,
            'agreement_payment_id'=>'',
            'payment_status'=>'',
            'expected_date'=>'',
            'bonus_date'=>'',
            'period'=>1,
            'status' => 1,
            'note'=>'',
            'price'=>0,
            'invoice_num'=>'',
            'invoice_date'=>'',
            'invoice_send_date'=>'',
            'pic_invoice'=>'',
            'pic_invoice_letter'=>'',
            'pic_invoice_receipt'=>'',
            'tag'=>array(),
        );

  
        // muki_printr($this->data['agreement_list']);exit;


        $this->load->view('/cms/agreement/add/agreement_payment_add.html',$this->data);
    }

    // 成交客戶新增送出
    public function add_check(){
        $table_name = 'agreement_payment_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // muki_printr($_FILES);exit;

        if (isset($_FILES["pic_invoice"]["tmp_name"])){
            // 記錄上傳資料
            $files_elem_name = 'pic_invoice';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_invoice"]["tmp_name"];                   
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => 'pic_invoice_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );
            $result_data_pic_invoice = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
        }

        if (isset($_FILES["pic_invoice_letter"]["tmp_name"])){
            // 記錄上傳資料
            $files_elem_name = 'pic_invoice_letter';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_invoice_letter"]["tmp_name"];                   
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => 'pic_invoice_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );
            $result_data_pic_invoice_letter = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
        }

        if (isset($_FILES["pic_invoice_receipt"]["tmp_name"])){
            // 記錄上傳資料
            $files_elem_name = 'pic_invoice_receipt';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_invoice_receipt"]["tmp_name"];                   
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => 'pic_invoice_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );
            $result_data_pic_invoice_receipt = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
        }

        $tag="";
        if(isset($post_data['agreement_payment_tag'])){
            $tag_array=$post_data['agreement_payment_tag'];
            foreach($tag_array as $key =>$val){
               $tag=($tag!='')?$tag.'%&&'.$val:''.$val; 
            }
        }

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];


        // 整理輸入資料
        $append_data = array(
            'tag'=>$tag,
            'pic_invoice' => isset($result_data_pic_invoice['file_name']) ? $result_data_pic_invoice['file_name'] : '',
            'pic_invoice_letter' => isset($result_data_pic_invoice_letter['file_name']) ? $result_data_pic_invoice_letter['file_name'] : '',
            'pic_invoice_receipt' => isset($result_data_pic_invoice_receipt['file_name']) ? $result_data_pic_invoice_receipt['file_name'] : '',
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );


        $unset_data = array('id','agreement_payment_id','agreement_payment_tag');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);



        // 新增資料
        $data = array(
            'filed_data' => $input_data_all,
            'cond' => array()
        );
       
        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        $agreement_payment_id=$res['value'];




        // 整理輸入資料
        $append_data2 = array(
            'agreement_payment_id'=>$agreement_payment_id,
            'version'=>1
        );

        $unset_data = array();

        $input_data_all2 =muki_data_arrange($input_data_all,$append_data2,$unset_data);
        // 新增資料
        $data2 = array(
            'filed_data' => $input_data_all2,
            'cond' => array()
        );

                 // muki_printr($data2);exit;
        $res2 = $this->common->command('insert','agreement_payment_list_version_map',$data2,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        $_SESSION['CMS_MESSAGE'] = '新增成功';
        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');


        redirect($_SESSION['go_back_page']['url']);
    }

    // 合約報價編輯
    public function edit($id)
    {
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
        $this->data['own_pages_title'] = "編輯{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();


        //預設數值
        $this->data['data'] = array(
            'id'=>'',
            'agreement_id'=>'',
            'agreement_payment_id'=>'',
            'payment_status'=>'',
            'expected_date'=>'',
            'bonus_date'=>'',
            'period'=>1,
            'status' => 1,
            'note'=>'',
            'price'=>0,
            'invoice_num'=>'',
            'invoice_date'=>'',
            'invoice_send_date'=>'',
            'pic_invoice'=>'',
            'pic_invoice_letter'=>'',
            'pic_invoice_receipt'=>'',
            'tag'=>array(),
        );

        $agreement_id='';



        $sql = "SELECT * FROM agreement_payment_list_version_map AS apv WHERE apv.id =?  ";

        $filter_data[] = $id;
   
        $result_data = $this->common->select_edit($sql,$filter_data);

        foreach($result_data as $key =>$val){
            $this->data['data'][$key]=$val;
        }
       

        $tag_array= explode('%&&',$result_data['tag']);
        $this->data['data']['tag']=$tag_array;

        foreach ($tag_array as $key =>$val){
            if(in_array($val,$this->data['agreement_payment_tag_list'])){
            }else{
                $this->data['agreement_payment_tag_list'][]=$val;
            }
        }

    
        $this->data['period_array']=array();

        
        $this->load->view('/cms/agreement/add/agreement_payment_add.html',$this->data);
    }

    // 合約報價編輯送出
    public function edit_check()
    {
        $table_name = 'agreement_payment_list_version_map';
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
        $agreement_payment_id=$post_data['agreement_payment_id'];
        $version_new = $this->common->get_data_f1('COALESCE(MAX(version),0)+1','agreement_payment_list_version_map', ' `agreement_payment_id`= '.$agreement_payment_id);


        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $tag="";
        if(isset($post_data['agreement_payment_tag'])){
            $tag_array=$post_data['agreement_payment_tag'];
            foreach($tag_array as $key =>$val){
               $tag=($tag!='')?$tag.'%&&'.$val:''.$val; 
            }
        }

        // 整理輸入資料
        $append_data = array(
            'tag'=>$tag,
            'version'=>$version_new,
            'status'=>1,
            'create_time' => date('Y-m-d H:i:s'),
            'modify_time'=> date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account'],
            'price' =>  (is_numeric($post_data['price'])&& $post_data['price']>-1)?$post_data['price']:-1,
        );
        $unset_data = array('id','agreement_payment_tag');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);



        // muki_printr($input_data_all);exit;
        // 新增資料
        $data = array(
            'filed_data' => $input_data_all,
            'cond' => array()
        );

        // muki_printr($data);exit;
        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        $unset_data2 = array('agreement_payment_id','version');
        $input_data_update = muki_data_arrange($input_data_all,array(),$unset_data2);
        // 更新主要客戶資料
        $data = array(
            'filed_data' => $input_data_update,
            'cond' => array('id' => $agreement_payment_id)
        );
        $res = $this->common->command('update','agreement_payment_list',$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","編輯{$menu_data['short_topic']}"));



        $_SESSION['CMS_MESSAGE'] = '新增成功';


        

        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');
        redirect($_SESSION['go_back_page']['url']);
    }

        // 合約報價編輯

    public function copy($id)
    {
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
        $this->data['own_pages_title'] = "{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/copy_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();


        //預設數值
        $this->data['data'] = array(
            'id'=>'',
            'agreement_id'=>'',
            'agreement_payment_id'=>'',
            'payment_status'=>'',
            'expected_date'=>'',
            'bonus_date'=>'',
            'period'=>1,
            'status' => 1,
            'note'=>'',
            'price'=>0,
            'invoice_num'=>'',
            'invoice_date'=>'',
            'invoice_send_date'=>'',
            'pic_invoice'=>'',
            'pic_invoice_letter'=>'',
            'pic_invoice_receipt'=>'',
            'tag'=>array()
        );



        $sql = "SELECT * FROM agreement_payment_list_version_map AS apv WHERE apv.id =?  ";

        $filter_data[] = $id;
   
        $result_data = $this->common->select_edit($sql,$filter_data);

        foreach($result_data as $key =>$val){
            $this->data['data'][$key]=$val;
        }

        $tag_array= explode('%&&',$result_data['tag']);
        $this->data['data']['tag']=$tag_array;

        foreach ($tag_array as $key =>$val){
            if(in_array($val,$this->data['agreement_payment_tag_list'])){
            }else{
                $this->data['agreement_payment_tag_list'][]=$val;
            }
        }


        $this->data['period_array']=array();
        $agreement_id=$this->data['data']['agreement_id'];
        if($agreement_id !=''){
            $sql_period = "SELECT Max(version),agreement_payment_id,period FROM `agreement_payment_list_version_map` WHERE agreement_id={$agreement_id} AND status=1 GROUP By agreement_payment_id;";
            $return_data =$this->common->get_data($sql_period);
            $period_array1=$return_data ['result_data'];

            foreach ($period_array1 as $key =>$val){
                $this->data['period_array'][$val['period']]=$val['agreement_payment_id'];
            }

        }

        
        $this->load->view('/cms/agreement/add/agreement_payment_add.html',$this->data);
    }
    public function copy_check(){
        $table_name = 'agreement_payment_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // muki_printr($_FILES);exit;

        if (isset($_FILES["pic_invoice"]["tmp_name"])){
            // 記錄上傳資料
            $files_elem_name = 'pic_invoice';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_invoice"]["tmp_name"];                   
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => 'pic_invoice_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );
            $result_data_pic_invoice = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
        }

        if (isset($_FILES["pic_invoice_letter"]["tmp_name"])){
            // 記錄上傳資料
            $files_elem_name = 'pic_invoice_letter';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_invoice_letter"]["tmp_name"];                   
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => 'pic_invoice_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );
            $result_data_pic_invoice_letter = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
        }

        if (isset($_FILES["pic_invoice_receipt"]["tmp_name"])){
            // 記錄上傳資料
            $files_elem_name = 'pic_invoice_receipt';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["pic_invoice_receipt"]["tmp_name"];                   
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => 'pic_invoice_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );
            $result_data_pic_invoice_receipt = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
        }

        $tag="";
        if(isset($post_data['agreement_payment_tag'])){
            $tag_array=$post_data['agreement_payment_tag'];
            foreach($tag_array as $key =>$val){
               $tag=($tag!='')?$tag.'%&&'.$val:''.$val; 
            }
        }

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];


        // 整理輸入資料
        $append_data = array(
            'tag'=>$tag,
            'pic_invoice' => isset($result_data_pic_invoice['file_name']) ? $result_data_pic_invoice['file_name'] : '',
            'pic_invoice_letter' => isset($result_data_pic_invoice_letter['file_name']) ? $result_data_pic_invoice_letter['file_name'] : '',
            'pic_invoice_receipt' => isset($result_data_pic_invoice_receipt['file_name']) ? $result_data_pic_invoice_receipt['file_name'] : '',
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );


        $unset_data = array('id','agreement_payment_id','agreement_payment_tag');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);



        // 新增資料
        $data = array(
            'filed_data' => $input_data_all,
            'cond' => array()
        );
       
        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        $agreement_payment_id=$res['value'];




        // 整理輸入資料
        $append_data2 = array(
            'agreement_payment_id'=>$agreement_payment_id,
            'version'=>1
        );

        $unset_data = array();

        $input_data_all2 =muki_data_arrange($input_data_all,$append_data2,$unset_data);
        // 新增資料
        $data2 = array(
            'filed_data' => $input_data_all2,
            'cond' => array()
        );

                 // muki_printr($data2);exit;
        $res2 = $this->common->command('insert','agreement_payment_list_version_map',$data2,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        $_SESSION['CMS_MESSAGE'] = '新增成功';
        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');


        redirect($_SESSION['go_back_page']['url']);
    }

    public function version_list($agreement_payment_id,$page=1)
    {
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/add";
        // $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/banner_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "agreement_payment_list_version_map";

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('agreement_payment_id'=>$agreement_payment_id,'keyword'=>'', 'status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);




        $sql = "
        SELECT apv.*,av.agreement_id,acv.name AS customer_name ,acv.name_short
                FROM agreement_payment_list_version_map AS apv
                LEFT JOIN agreement_list_version_map AS av ON apv.agreement_id=av.agreement_id
                LEFT JOIN agreement_customer_list_version_map AS acv ON acv.agreement_customer_id=av.agreement_customer_id
                WHERE apv.status>-2

                AND  acv.version = (
                    SELECT MAX(version)
                    FROM agreement_customer_list_version_map
                    WHERE agreement_customer_id = acv.agreement_customer_id AND status > 0) 
                AND av.version = (SELECT MAX(version)
                    FROM agreement_list_version_map
                    WHERE agreement_id = apv.agreement_id ) 

                AND apv.agreement_payment_id=? "
               ;

        $filter_data = array();

        $filter_data[]=$agreement_payment_id;

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (apv.name LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND apv.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "ORDER BY apv.version DESC ";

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
            $value['edit_url'] = "/{$this->data['uri_first']}/version_list_edit/{$value['id']}";



            $this->data['table_list'][$key] = $value;
            //頁面分類

            // $tag_string=$value['tag'];
            // $tag_array=array();
         
            // if($tag_string!=''){
            // $tag_array=explode ('%&&',$tag_string);

            // }
            // $this->data['table_list'][$key]['tag']=$tag_array;


            // $type_string=$value['type'];
            // $type_array=array();
         
            // if($type_string!=''){
            // $type_array=explode ('%&&',$type_string);

            // }
            // $this->data['table_list'][$key]['type']=$type_array;
        }

   

        $this->load->view('/cms/agreement/agreement_payment_list_version_map.html',$this->data);
    }

    // 成交客戶編輯
    public function version_list_edit($id=0)
    {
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
        $this->data['own_pages_title'] = "查看{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/version_list_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $this->data['agreement_customer_type_list'] = $this->data['_phrase']['agreement_customer_type'];

        $this->data['agreement_customer_tag_list'] = $this->data['_phrase']['agreement_customer_tag'];

        //預設數值
        $this->data['data'] = array(
            'id'=>'',
            'agreement_id'=>'',
            'agreement_payment_id'=>'',
            'payment_status'=>'',
            'expected_date'=>'',
            'bonus_date'=>'',
            'period'=>1,
            'status' => 1,
            'note'=>'',
            'price'=>0
        );

        // $sql = "SELECT * FROM agreement_payment_list_version_map AS apv WHERE apv.id =?  ";

        // $filter_data[] = $id;
   
        // $result_data = $this->common->select_edit($sql,$filter_data);

        // foreach($result_data as $key =>$val){
        //     $this->data['data'][$key]=$val;
        // }
    
        // // 編輯預設狀態-審核中
        // $this->data['data']['status_edit']=-1;

        $this->data['data']= $this->getEditData($id);

        $this->data['data_old'] = array(
            'id'=>'',
            'agreement_id'=>'',
            'agreement_payment_id'=>'',
            'payment_status'=>'',
            'expected_date'=>'',
            'bonus_date'=>'',
            'period'=>1,
            'status' => 1,
            'note'=>'',
            'price'=>0
        );

         $sql="SELECT id FROM agreement_payment_list_version_map WHERE
                agreement_payment_id = (SELECT agreement_payment_id FROM agreement_payment_list_version_map WHERE id={$id} ) AND
                version < (SELECT MAX(version) FROM agreement_payment_list_version_map  WHERE id={$id}) ORDER BY version DESC LIMIT 1";
        $result_data = $this->common->get_data($sql, [], 'SINGLE');
      
        if($result_data['num_rows']>0){
            $id_old=$result_data['result_data']['id'];
            $this->data['data_old']= $this->getEditData($id_old);

        }

        $diff = array_diff_assoc($this->data['data'], $this->data['data_old']);
        $this->data['diff']=$diff;


        // $type_array= explode('%&&',$result_data['type']);
        // $this->data['data']['type']=$type_array;

        // $tag_array= explode('%&&',$result_data['tag']);
        // $this->data['data']['tag']=$tag_array;

        // muki_printr($this->data['data_old']);
        // muki_printr($this->data['data']);
        // muki_printr($diff);exit;

        $this->load->view('/cms/agreement/add/agreement_payment_add_version_map.html',$this->data);
    }

    function getEditData($id){
        $sql = "SELECT * FROM agreement_payment_list_version_map AS apv WHERE apv.id =?  ";
        $filter_data[] = $id;
        $result_data = $this->common->select_edit($sql,$filter_data);
        $data=array();
        foreach($result_data as $key =>$val){
            $data[$key]=$val;
        }

        // // 顯示資料
        // $sql = "SELECT * FROM agreement_customer_list_version_map AS ac WHERE ac.id = ?";
        // $filter_data[] = $id;
        // $result_data = $this->common->select_edit($sql,$filter_data);
        // $data=array();

        // foreach($result_data as $key =>$val){
        //     $data[$key]=$val;
        // }
        // // 編輯預設狀態-審核中
        // $data['type']=str_replace("%&&", "、", $result_data['type']);
        // $data['tag']=str_replace("%&&", "、", $result_data['tag']);


        return $data;

    }
}