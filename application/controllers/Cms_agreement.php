<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_agreement extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

        // agreement取得後台管理員
        $sql = "SELECT id,name FROM admin_user";
        $admin_user_list = $this->common->get_data($sql);
        //下拉選項-管理員
        $this->data['admin_user_list']=$admin_user_list['result_data'];
        $this->data['admin_info']=$_SESSION['admin_info'];

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_agreement';
        $_SESSION['left_list_sub_class'] = 'agreement';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);


        $this->data['agreement_type_list'] = $this->data['_phrase']['agreement_type'];

         $this->data['agreement_process_list'] = $this->data['_phrase']['agreement_process'];

        $this->data['agreement_tag_list'] = $this->data['_phrase']['agreement_tag'];

		// 驗證是否有登入
		$this->is_login('cms/login');
	}

    // 合約列表
    public function list($page=1,$customer_id=0)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_agreement';
        $_SESSION['left_list_sub_class'] = 'agreement';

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

        if ($customer_id!=0){
            $this->data['keyword']=$this->common->get_data_f1('name','agreement_customer_list',"id = ".$customer_id); 
        }
        // 所有
        $sql_all = "SELECT  count(apv.id) as agreement_payment_count,acv.name,acv.name_short,acv.name as customer_name,
             
                COALESCE(SUM(apv.price), 0) as sum_payment_apply, 
                av.amount_taxed - COALESCE(SUM(apv.price), 0) AS sum_payment_not_apply,
                COALESCE(SUM(CASE WHEN apv.payment_status = 3 THEN apv.price ELSE 0 END), 0) AS sum_payment_pay,
                av.amount_taxed - COALESCE(SUM(CASE WHEN apv.payment_status = 3 THEN apv.price ELSE 0 END), 0) AS sum_payment_notpay,
                av.*
                FROM agreement_list_version_map AS av
                LEFT JOIN agreement_customer_list AS acv ON av.agreement_customer_id = acv.id 
                    
                LEFT JOIN agreement_payment_list_version_map AS apv ON apv.agreement_id = av.agreement_id AND apv.version = (SELECT MAX(version)
                    FROM agreement_payment_list_version_map
                    WHERE agreement_payment_id = apv.agreement_payment_id AND status > 0) 
                WHERE  av.version = (
                        SELECT MAX(version)
                        FROM agreement_list_version_map
                        WHERE agreement_id = av.agreement_id
                        AND status > 0
                    )";


        $this->data['data']['data_all'] = $this->getListData($this->data,$sql_all,$page,$customer_id);
        $this->data['data']['data_all']['nav_name'] = '全部('.count($this->data['data']['data_all']['table_list']).')';


        // 設計中
        $sql_design= $sql_all." AND av.tag LIKE '%設計中%' ";
        $this->data['data']['data_design'] = $this->getListData($this->data,$sql_design,$page,$customer_id);
        $this->data['data']['data_design']['nav_name'] = '設計中('.count($this->data['data']['data_design']['table_list']).')';

        // 切版中
        $sql_front= $sql_all." AND av.tag LIKE '%切版中%' ";
        $this->data['data']['data_front'] = $this->getListData($this->data,$sql_front,$page,$customer_id);
        $this->data['data']['data_front']['nav_name'] = '切版中('.count($this->data['data']['data_front']['table_list']).')';
        // 後端套版中
        $sql_backend= $sql_all." AND av.tag LIKE '%套版中%' ";
        $this->data['data']['data_backend'] = $this->getListData($this->data,$sql_backend,$page,$customer_id);
        $this->data['data']['data_backend']['nav_name'] = '套版中('.count($this->data['data']['data_backend']['table_list']).')';
        //測試中
        $sql_test= $sql_all." AND av.tag LIKE '%驗收中%' ";
        $this->data['data']['data_test'] = $this->getListData($this->data,$sql_test,$page,$customer_id);
        $this->data['data']['data_test']['nav_name'] = '驗收中('.count($this->data['data']['data_test']['table_list']).')';
        //已完工
        $sql_finish= $sql_all." AND av.tag LIKE '%已完工%' ";
        $this->data['data']['data_finish'] = $this->getListData($this->data,$sql_finish,$page,$customer_id);
        $this->data['data']['data_finish']['nav_name'] = '已完工('.count($this->data['data']['data_finish']['table_list']).')';

        // muki_printr($this->data['data']['data_all']['table_list']);exit;

        // 上線
        $sql_online = $sql_all." AND av.delivery_date <> 0 AND  av.delivery_date < CURDATE()";

        $this->data['data']['data_online'] = $this->getListData($this->data,$sql_online,$page,$customer_id);
        $this->data['data']['data_online']['nav_name'] = '已上線('.count($this->data['data']['data_online']['table_list']).')';


        // 未上線
        $sql_offline = $sql_all."   AND (av.delivery_date = 0 OR av.delivery_date > CURDATE())";


        $this->data['data']['data_offline'] = $this->getListData($this->data,$sql_offline,$page,$customer_id);

        $this->data['data']['data_offline']['nav_name'] = '未上線('.count($this->data['data']['data_offline']['table_list']).')';


        // $this->data['data']['data_expire']['table_list'] = array();
        // $this->data['data']['data_expire']['nav_name'] = '已到期('.count($this->data['data']['data_expire']['table_list']).')';

        // muki_printr($this->data['data']['data_offline']);
        // exit;


        $this->load->view('/cms/agreement/agreement_list.html',$this->data);
    }

    // 取得列表
    function getListData($data,$sql,$page=1,$customer_id=0)
    {
        $getListData=array();
        $filter_data = array();

        // 定義關鍵字搜尋
        if($data["keyword"] != "") {
            $sql.= " AND (acv.name LIKE ? OR av.agreement_num LIKE ?)  ";
            $filter_data[] = "%{$data["keyword"]}%";
            $filter_data[] = "%{$data["keyword"]}%";
        }

        if ($customer_id!=0){
            $sql.=" AND acv.id= ? ";
            $filter_data[] = $customer_id;
        }

        // 定義狀態搜尋
        if($data["status_sel"] != "") {
            $sql.= " AND av.status = ? ";
            $filter_data[] = $data["status_sel"];
        }

        $sql.= " GROUP BY av.agreement_id ORDER BY av.agreement_id  ";

         // muki_printr($sql);exit;

        // 定義分頁需要的變數
        $page_variable = array(
            'page' => $page,                                //當前頁數
            'base_url' => $data['own_pages_url'],     //分頁URL
            'per_page' => 99999,                               //每頁顯示筆數
            'uri_segment' => 3,                             //URI哪一段為頁數
            'num_links' => 3,                               //頁碼前後連結頁數
        );

        // 取得資料
        $return_data = $this->common->select_pages($sql,$filter_data,$page_variable);
        $data['table_list'] = $return_data['table_list'];
        $data['total_rows'] = $return_data['total_rows'];
        $data['total_page'] = $return_data['total_page'];

        $total_amount_taxed=0; 
        $total_not_apply=0;
        $total_not_pay=0;


        $getListData['table_list']=array();
        // 整理資料
        foreach ($data['table_list'] as $key => $value) {

            //頁面分類
            $tag_string=$value['tag'];
            $tag_array=array();
            if($tag_string!=''){
                $tag_array=explode ('%&&',$tag_string);
            }




            $total_amount_taxed=$total_amount_taxed + $value['amount_taxed'];
            $total_not_apply=$total_not_apply+$value['sum_payment_not_apply'];
            $total_not_pay= $total_not_pay+$value['sum_payment_notpay'];

            $value['tag']=$tag_array;

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$data['uri_first']}/edit/{$value['id']}";

            $value['type_name']=isset($this->data['_phrase']['agreement_type'][$value['type']])?$this->data['_phrase']['agreement_type'][$value['type']]:'未知類別';
            $value['version_list']="/{$data['uri_first']}/version_list/{$value['agreement_id']}";
            $value['max_version']=$this->common->get_data_f1('MAX(version)','agreement_list_version_map', ' `agreement_id` ='.$value['agreement_id']);

            $getListData['table_list'][$key] = $value;
            
            
        }
        $getListData['total_amount_taxed']=$total_amount_taxed;
        $getListData['total_not_apply']=$total_not_apply;
        $getListData['total_not_pay']=$total_not_pay;

        return $getListData;
    }

    // 合約新增
    public function add($agreement_customer_id=0)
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
        $this->data['own_pages_title'] = "新增{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/add_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();


        // 取得成交客戶
        $sql = "SELECT acv.id,acv.name,acv.agreement_customer_id FROM agreement_customer_list_version_map as acv WHERE acv.status > 0
                AND  acv.version = (
                    SELECT MAX(version)
                    FROM agreement_customer_list_version_map
                    WHERE agreement_customer_id = acv.agreement_customer_id AND status > 0) ";

        $agreement_customer_list = $this->common->get_data($sql);

        $this->data['agreement_customer_list']=$agreement_customer_list['result_data'];

        // 取得產品
        $sql = "SELECT id,name,cost FROM agreement_product_list ORDER BY sort_id";

        $agreement_product_list = $this->common->get_data($sql);

        $this->data['agreement_product_list']=$agreement_product_list['result_data'];

         // 取得加購細項
        $sql = "SELECT id,name,cost FROM agreement_product_plus_list";
        $agreement_product_plus_list = $this->common->get_data($sql);

        $this->data['agreement_product_plus_list']=array();
        $this->data['agreement_product_plus_list_defalut_amount']=0;
        if(isset($agreement_product_plus_list['result_data'])&&count($agreement_product_plus_list['result_data'])>0){
            $this->data['agreement_product_plus_list']=$agreement_product_plus_list['result_data'];
            $this->data['agreement_product_plus_list_defalut_amount']=$agreement_product_plus_list['result_data'][0]['cost'];
        }

        // 客製化報價選單
        $sql = "SELECT DISTINCT aqv.id,aqv.name,aqv.cost,acv.name_short as customer_name_short FROM agreement_quotation_list_version_map as aqv
            LEFT JOIN agreement_customer_list_version_map AS acv  ON aqv.agreement_customer_id=acv.agreement_customer_id 
            WHERE aqv.cost>0 AND aqv.version = (SELECT MAX(version)
                    FROM agreement_quotation_list_version_map
                    WHERE agreement_quotation_id = aqv.agreement_quotation_id AND status > 0) ";

        $agreement_quotation_list = $this->common->get_data($sql);

        foreach ($agreement_quotation_list['result_data'] as $key =>$val){
            $val['name']='客製報價:'.$val['customer_name_short'].'-'.$val['name'];
            $this->data['agreement_product_plus_list'][]=$val; 
        }

        //預設數值
        $this->data['data'] = array(
            'tag_array'=>array(),
            'id'=>'',
            'agreement_customer_id'=>$agreement_customer_id,
            'agreement_id'=>'',
            'id_edit'=>'',
            'process' => '',
            'profits'=>0,
            'amount_untaxed'=>0,
            'amount_taxed'=>0,
            'agreement_num' => '',
            'type' => '',
            'file' => '',
            'product_id' => '',
            'sign_date' => '',
            'delivery_date' => '',
            'period' => '',
            'expiry_date' =>'',
            'amount' => '',
            'status' => '',
            'scan_file'=>'',
            'agreement_note'=>'',
            'product_cost'=>0,
            'total_plus_cost'=>0,
            'total_cost'=>0,
            'extra'=>0,
            'is_finish'=>0,
            'count_plus_map'=>0,
            'count_external_map'=>0,
            'count_realcost_map'=>0,
            'total_external_cost'=>0,
            'total_real_cost'=>0,
            'plus_map'=>array(),
            'external_map'=>array(),
            'realcost_map'=>array(),

        );


        // $this->data['agreement_product_external_list_defalut_amount']=0;
        // $this->data['data']['total_external_cost']=0;



        // $this->data['agreement_product_realcost_list_defalut_amount']=0;
        // $this->data['data']['total_realcost_cost']=0;


        $this->load->view('/cms/agreement/add/agreement_add.html',$this->data);
    }

    // 合約新增送出
    public function add_check()
    {
        $table_name = 'agreement_list';
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
        if (isset($_FILES["scan_file"]["tmp_name"])){
            // 記錄上傳資料
            $files_elem_name = 'scan_file';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["scan_file"]["tmp_name"];                   
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => 'agreement_file_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );
            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
        }

        $tag="";
        if(isset($post_data['agreement_tag'])){
            $tag_array=$post_data['agreement_tag'];
            foreach($tag_array as $key =>$val){
               $tag=($tag!='')?$tag.'%&&'.$val:''.$val; 
            }
        }

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];
        // 整理輸入資料
        $append_data = array(
            'scan_file' => isset($result_data['file_name']) ? $result_data['file_name'] : '',
            'tag'=>$tag,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account'],
            'modify_time' =>  date('Y-m-d H:i:s'),
            'status'=>1
        );
        $unset_data = array('id','id_edit','products_map','product_plus_map','agreement_id','agreement_tag','product_external_map','product_realcost_map');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

   
        // 新增資料
        $data = array(
            'filed_data' => $input_data_all,
            'cond' => array()
        );

        // muki_printr($data);exit;

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        $agreement_id=$res['value'];

        $append_data2 = array(
            'agreement_id'=>$agreement_id,
            'version'=>1,

        );

        $input_data_all2 = muki_data_arrange($input_data_all,$append_data2,array());
        
                // 新增資料
        $data2 = array(
            'filed_data' => $input_data_all2,
            'cond' => array()
        );

        //version map
        $res2 = $this->common->command('insert','agreement_list_version_map',$data2,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        $agreement_version_map_id = $res2['value'];

        // 產品選單新增
        if(isset($post_data['products_map'])&& count($post_data['products_map'])>0){
            foreach ($post_data['products_map'] as $key =>$value){
                $arr = explode("%&&", $value);
                $product_id=$arr[0];
                $product_name=$arr[1];
                $cost=$arr[2];
                // 新增資料
                $insert_data = array(
                    'filed_data' => array(
                        'name'=>$product_name,
                        'agreement_id'=>$agreement_id,
                        'agreement_version_map_id'=> $agreement_version_map_id,
                        'product_id'=>$product_id,
                        'cost'=>$cost,
                        'create_time' => date('Y-m-d H:i:s'),
                        'modify_time' => date('Y-m-d H:i:s'),
                        'modifier' => $_SESSION['admin_info']['account'],
                    ),
                    'cond' => array()
                );
                $res = $this->common->command('insert','agreement_product_map',$insert_data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));
            }
        }

        // 加價購選單
        if(isset($post_data['product_plus_map'])&& count($post_data['product_plus_map'])>0){
            foreach ($post_data['product_plus_map'] as $key =>$value){
                $arr = explode("%&&", $value);
                $product_plus_id=$arr[0];
                $qty=$arr[1];
                $product_plus_name=$arr[2];
                $unit_price=$arr[3];
                $amount=$arr[4];
                $note=$arr[5];
                // 新增資料
                $insert_data = array(
                    'filed_data' => array(
                        'name'=>$product_plus_name,
                        'agreement_id'=>$agreement_id,
                        'agreement_version_map_id'=> $agreement_version_map_id,
                        'product_plus_id'=>$product_plus_id,
                        'amount'=>$amount,
                        'qty'=>$qty,
                        'unit_price'=>$unit_price,
                        'note'=>$note,
                        'create_time' => date('Y-m-d H:i:s'),
                        'modify_time' => date('Y-m-d H:i:s'),
                        'modifier' => $_SESSION['admin_info']['account'],
                    ),
                    'cond' => array()
                );

                $res = $this->common->command('insert','agreement_product_plus_map',$insert_data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));
            }
        }
        $_SESSION['CMS_MESSAGE'] = '新增成功';

        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');
        redirect($_SESSION['go_back_page']['url']);
    }

    // 合約編輯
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
        $this->data['own_pages_title'] = "修改";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/edit_check";

       

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();


        // 取得成交客戶
        $sql = "SELECT acv.id,acv.name,acv.agreement_customer_id FROM agreement_customer_list_version_map as acv WHERE acv.status > 0
                AND  acv.version = (
                    SELECT MAX(version)
                    FROM agreement_customer_list_version_map
                    WHERE agreement_customer_id = acv.agreement_customer_id AND status > 0) ";

        $agreement_customer_list = $this->common->get_data($sql);

        $this->data['agreement_customer_list']=$agreement_customer_list['result_data'];

        // 取得產品
        $sql = "SELECT id,name,cost FROM agreement_product_list";

        $agreement_product_list = $this->common->get_data($sql);

        $this->data['agreement_product_list']=$agreement_product_list['result_data'];

        // 取得加購細項
        $sql = "SELECT id,name,cost FROM agreement_product_plus_list";
        $agreement_product_plus_list = $this->common->get_data($sql);
        $this->data['agreement_product_plus_list']=array();
        $this->data['agreement_product_plus_list_defalut_amount']=0;
        if(isset($agreement_product_plus_list['result_data'])&&count($agreement_product_plus_list['result_data'])>0){
            $this->data['agreement_product_plus_list']=$agreement_product_plus_list['result_data'];
            $this->data['agreement_product_plus_list_defalut_amount']=$agreement_product_plus_list['result_data'][0]['cost'];
        }

        //預設數值

       

        //  // 顯示編輯資料
        // $sql = "SELECT * FROM agreement_list_version_map AS av WHERE av.id = ?";
        // $filter_data[] = $id;
        // $result_data = $this->common->select_edit($sql,$filter_data);

        // foreach($result_data as $key =>$val ){
        //     $this->data['data'][$key] = $val;
        // }




        //取得編輯資料
         $this->data['data']= $this->getEditData($id);



         //新增標籤
        foreach ($this->data['data']['tag_array'] as $key =>$val){
            if(in_array($val,$this->data['agreement_tag_list'])){
            }else{
                $this->data['agreement_tag_list'][]=$val;
            }
        }






        

        $this->data['data']['id_edit']=$id;

        // muki_printr($this->data['data']);exit;
            // exit;
   
        $this->load->view('/cms/agreement/add/agreement_add.html',$this->data);
    }

        // 合約新增
    function getEditData($id)
    {
        $data = array(
            'tag'=>array(),
            'id'=>'',
            'agreement_customer_id'=>'',
            'agreement_id'=>'',
            'id_edit'=>'',
            'process' => '',
            'amount_untaxed'=>0,
            'amount_taxed'=>0,
            'agreement_num' => '',
            'type' => '',
            'file' => '',
            'product_id' => '',
            'sign_date' => '',
            'delivery_date' => '',
            'period' => '',
            'expiry_date' =>'',
            'amount' => '',
            'status' => '',
            'scan_file'=>'',
            'agreement_note'=>'',
            'product_cost'=>0,
            'total_plus_cost'=>0,
            'total_cost'=>0,
            'extra'=>0,
            'is_finish'=>0,
            'count_plus_map'=>0,
            'count_external_map'=>0,
            'count_realcost_map'=>0,
            'total_external_cost'=>0,
            'total_realcost_cost'=>0,
            'total_real_cost'=>0,
            'products'=>array(),
            'plus_map'=>array(),
            'external_map'=>array(),
            'realcost_map'=>array(),

        );
 
        // 顯示主資料
        $sql = "SELECT * FROM agreement_list_version_map AS av WHERE av.id = ?";
        $filter_data[] = $id;
        $result_data = $this->common->select_edit($sql,$filter_data);
        
        foreach($result_data as $key =>$val){
            $data[$key]=$val;
        }

        $data['tag_array']= array_filter(explode('%&&',$result_data['tag']));

        $sql = "SELECT * FROM agreement_product_map  WHERE agreement_version_map_id = ?";

        $filter_data = array($id);
        $result_data = $this->common->get_data($sql,$filter_data);

        $product_cost=0;

      

        $product='';

        foreach($result_data['result_data'] as $key =>$val ){
            $product=($product=='')?'' :$product.' + ';
            $product=$product.$val['name'].'$'.$val['cost'].'';
            $product_cost=$product_cost+$val['cost'];
        }

        $data['product']= $product;

        // 選購內容
        $sql = "SELECT * FROM agreement_product_plus_map as appm 
                    WHERE appm.agreement_version_map_id = ?  ";
        $filter_data = array($id);
        $result_data = $this->common->get_data($sql,$filter_data);

        $total_plus_cost=0;
        $count_plus_map=0;
        $data['plus_map']=array();
        foreach($result_data['result_data'] as $key =>$val ){
            $data['plus_map'][$val['id']] = $val;
            $total_plus_cost=$total_plus_cost+$val['amount'];
            $count_plus_map=$count_plus_map+1;
        }
        $data['total_plus_cost']=$total_plus_cost;
        $data['count_plus_map']=$count_plus_map;


        // 外部成本
        $total_external_cost=0;
        $count_external_cost=0;
        $sql = "SELECT * FROM agreement_product_external_map as appm WHERE appm.agreement_version_map_id = ?  ";
        $filter_data = array($id);
        $result_data = $this->common->get_data($sql,$filter_data);
        
        $data['external_map']=array();
        foreach($result_data['result_data'] as $key =>$val ){
            $data['external_map'][$val['id']] = $val;
            $total_external_cost=$total_external_cost+$val['amount'];
            $count_external_cost=$count_external_cost+1;
        }
        $data['total_external_cost']=$total_external_cost;
         $data['count_external_cost']=$count_external_cost;
       

        // 實際成本
        $total_real_cost=0;
        $count_real_cost=0;
        $sql = "SELECT * FROM agreement_product_realcost_map as appm WHERE appm.agreement_version_map_id = ?  ";
        $filter_data = array($id);
        $result_data = $this->common->get_data($sql,$filter_data);

        $data['realcost_map']=array();
        foreach($result_data['result_data'] as $key =>$val ){
            $data['realcost_map'][$val['id']] = $val;
            $total_real_cost=$total_real_cost+$val['amount'];
            $count_real_cost=$count_real_cost+1;
        }
        $data['total_real_cost']=$total_real_cost;
        $data['count_real_cost']=$count_real_cost;

        //執行成本
        $total_cost=$product_cost+$total_plus_cost;

        $data['product_cost']=$product_cost;
       
        $data['total_cost']=$total_cost;
        $amount_untaxed=$data['amount_untaxed'];
        $data['profits']=$amount_untaxed-$total_real_cost-$total_external_cost;

        $data['extra']=$amount_untaxed-$total_cost-$total_external_cost;





        return $data;
    }

    // 合約編輯送出
    public function edit_check()
    {
        $table_name = 'agreement_list_version_map';
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 掃描檔案
        if (isset($_FILES["scan_file"]["tmp_name"])){
            // 記錄上傳資料
            $files_elem_name = 'scan_file';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["scan_file"]["tmp_name"];                   
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => 'agreement_file_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );
            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
        }

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $tag="";
        if(isset($post_data['agreement_tag'])){
            $tag_array=$post_data['agreement_tag'];
            foreach($tag_array as $key =>$val){
               $tag=($tag!='')?$tag.'%&&'.$val:''.$val; 
            }
        }

        $version_new = $this->common->get_data_f1('COALESCE(MAX(version),0)+1','agreement_list_version_map', ' `agreement_id`= '.$post_data['agreement_id']);

        // 整理輸入資料
        $append_data = array(
            'tag'=>$tag,
            'status'=>1,
            'version'=>$version_new,
            'scan_file' => isset($result_data['file_name']) ? $result_data['file_name'] : $post_data['scan_file'],
            'create_time' => date('Y-m-d H:i:s'),
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','id_edit','products_map','product_plus_map','agreement_tag','product_external_map','product_realcost_map');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

        $data = array(
            'filed_data' => $input_data_all,
            'cond' => array()
        );

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        $agreement_version_map_id=$res['value'];
        $agreement_id=$post_data['agreement_id'];

        $unset_data2 = array('agreement_id','version');
        $input_data_update = muki_data_arrange($input_data_all,array(),$unset_data2);
        // 更新主要客戶資料
        $data = array(
            'filed_data' => $input_data_update,
            'cond' => array('id' => $agreement_id)
        );
        $res = $this->common->command('update','agreement_list',$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","編輯{$menu_data['short_topic']}"));

        
        // 產品選單新增
        if(isset($post_data['products_map'])&& count($post_data['products_map'])>0){
            foreach ($post_data['products_map'] as $key =>$value){
                $arr = explode("%&&", $value);
                $product_id=$arr[0];
                $product_name=$arr[1];
                $cost=$arr[2];
                // 新增資料
                $insert_data = array(
                    'filed_data' => array(
                        'name'=>$product_name,
                        'agreement_id'=>$agreement_id,
                        'agreement_version_map_id'=>$agreement_version_map_id,
                        'product_id'=>$product_id,
                        'cost'=>$cost,
                        'create_time' => date('Y-m-d H:i:s'),
                        'modify_time' => date('Y-m-d H:i:s'),
                        'modifier' => $_SESSION['admin_info']['account'],
                    ),
                    'cond' => array()
                );
                $res = $this->common->command('insert','agreement_product_map',$insert_data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));
            }
        }

        // 加價購選單
        if(isset($post_data['product_plus_map'])&& count($post_data['product_plus_map'])>0){
            foreach ($post_data['product_plus_map'] as $key =>$value){
                $arr = explode("%&&", $value);
                $product_plus_id=$arr[0];
                $qty=$arr[1];
                $product_plus_name=$arr[2];
                $unit_price=$arr[3];
                $amount=$arr[4];
                $note=$arr[5];
                // 新增資料
                $insert_data = array(
                    'filed_data' => array(
                        'name'=>$product_plus_name,
                        'agreement_id'=>$agreement_id,
                        'agreement_version_map_id'=>$agreement_version_map_id,
                        'product_plus_id'=>$product_plus_id,
                        'amount'=>$amount,
                        'qty'=>$qty,
                        'unit_price'=>$unit_price,
                        'note'=>$note,
                        'create_time' => date('Y-m-d H:i:s'),
                        'modify_time' => date('Y-m-d H:i:s'),
                        'modifier' => $_SESSION['admin_info']['account'],
                    ),
                    'cond' => array()
                );

                $res = $this->common->command('insert','agreement_product_plus_map',$insert_data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));
            }
        }

        // 外部成本選單
        if(isset($post_data['product_external_map'])&& count($post_data['product_external_map'])>0){
            foreach ($post_data['product_external_map'] as $key =>$value){
                $arr = explode("%&&", $value);
                $product_external_name=$arr[0];
                $amount=$arr[1];
                $note=$arr[2];
                
                // 新增資料
                $insert_data = array(
                    'filed_data' => array(
                        'name'=>$product_external_name,
                        'agreement_id'=>$agreement_id,
                        'agreement_version_map_id'=>$agreement_version_map_id,
                        'product_external_id'=>0,
                        'amount'=>$amount,
                        'qty'=>1,
                        'unit_price'=>$amount,
                        'note'=>$note,
                        'create_time' => date('Y-m-d H:i:s'),
                        'modify_time' => date('Y-m-d H:i:s'),
                        'modifier' => $_SESSION['admin_info']['account'],
                    ),
                    'cond' => array()
                );

                $res = $this->common->command('insert','agreement_product_external_map',$insert_data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));
            }
        }

        // 實際成本選單
        if(isset($post_data['product_realcost_map'])&& count($post_data['product_realcost_map'])>0){
            foreach ($post_data['product_realcost_map'] as $key =>$value){
                $arr = explode("%&&", $value);
                $product_realcost_name=$arr[0];
                $amount=$arr[1];
                $note=$arr[2];
                
                // 新增資料
                $insert_data = array(
                    'filed_data' => array(
                        'name'=>$product_realcost_name,
                        'agreement_id'=>$agreement_id,
                        'agreement_version_map_id'=>$agreement_version_map_id,
                        'product_realcost_id'=>0,
                        'amount'=>$amount,
                        'qty'=>1,
                        'unit_price'=>$amount,
                        'note'=>$note,
                        'create_time' => date('Y-m-d H:i:s'),
                        'modify_time' => date('Y-m-d H:i:s'),
                        'modifier' => $_SESSION['admin_info']['account'],
                    ),
                    'cond' => array()
                );

                $res = $this->common->command('insert','agreement_product_realcost_map',$insert_data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));
            }
        }
        $_SESSION['CMS_MESSAGE'] = '編輯成功';

        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');
        redirect($_SESSION['go_back_page']['url']);
    }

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
        $this->data['own_pages_title'] = "複製";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/copy_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();


        // 取得成交客戶
        $sql = "SELECT acv.id,acv.name,acv.agreement_customer_id FROM agreement_customer_list_version_map as acv WHERE acv.status > 0
                AND  acv.version = (
                    SELECT MAX(version)
                    FROM agreement_customer_list_version_map
                    WHERE agreement_customer_id = acv.agreement_customer_id AND status > 0) ";

        $agreement_customer_list = $this->common->get_data($sql);

        $this->data['agreement_customer_list']=$agreement_customer_list['result_data'];

        // 取得產品
        $sql = "SELECT id,name,cost FROM agreement_product_list";

        $agreement_product_list = $this->common->get_data($sql);

        $this->data['agreement_product_list']=$agreement_product_list['result_data'];

         // 取得加購細項
        $sql = "SELECT id,name,cost FROM agreement_product_plus_list";
        $agreement_product_plus_list = $this->common->get_data($sql);
        $this->data['agreement_product_plus_list']=array();
        $this->data['agreement_product_plus_list_defalut_amount']=0;
        if(isset($agreement_product_plus_list['result_data'])&&count($agreement_product_plus_list['result_data'])>0){
            $this->data['agreement_product_plus_list']=$agreement_product_plus_list['result_data'];
            $this->data['agreement_product_plus_list_defalut_amount']=$agreement_product_plus_list['result_data'][0]['cost'];
        }

        //預設數值
        $this->data['data'] = array(
            'id_edit'=>0,
            'tag'=>array(),
            'agreement_id'=>'',
            'process' => '',
            'agreement_num' => '',
            'type' => '',
            'agreement_customer_id' => '',
            'file' => '',
            'product_id' => '',
            'sign_date' => '',
            'period' => '',
            'expiry_date' =>'',
            'amount' => '',
            'status' => '',
            'extra'=>0,
            'scan_file'=> '',
            'is_finish'=>0,
            'amount_untaxed'=>0,
            'amount_taxed'=>0
        );

         // 顯示資料
        $sql = "SELECT * FROM agreement_list_version_map AS av WHERE av.id = ?";
        $filter_data[] = $id;
        $result_data = $this->common->select_edit($sql,$filter_data);

        foreach($result_data as $key =>$val ){
            $this->data['data'][$key] = $val;
            
        }


        // $this->data['data'] = $result_data;

        $this->data['data']['products']=array();

        $tag_array= explode('%&&',$result_data['tag']);
        $tag_array2 = array_filter($tag_array);
        $this->data['data']['tag']=$tag_array2;





        $sql = "SELECT * FROM agreement_product_map  WHERE agreement_version_map_id = ?";

        $filter_data = array($id);
        $result_data = $this->common->get_data($sql,$filter_data);

        $product_cost=0;

        foreach($result_data['result_data'] as $key =>$val ){
            $this->data['data']['products'][$val['product_id']] = $val;
            $product_cost=$product_cost+$val['cost'];
        }

        // 顯示資料
        $sql = "SELECT * FROM agreement_product_plus_map as appm 
                    WHERE appm.agreement_version_map_id = ?  ";

        $filter_data = array($id);
        $result_data = $this->common->get_data($sql,$filter_data);

        $total_plus_cost=0;

        // $this->data['data']['plus_map']=$result_data['result_data'];
        $this->data['data']['plus_map']=array();
        foreach($result_data['result_data'] as $key =>$val ){
            $this->data['data']['plus_map'][$val['id']] = $val;
            $total_plus_cost=$total_plus_cost+$val['amount'];
        }


        $total_cost=$product_cost+$total_plus_cost;

        $this->data['data']['product_cost']=$product_cost;
        $this->data['data']['total_plus_cost']=$total_plus_cost;
        $this->data['data']['total_cost']=$total_cost;
        $amount_untaxed=$this->data['data']['amount_untaxed'];
        $this->data['data']['extra']=$amount_untaxed-$total_cost;


        foreach ($tag_array as $key =>$val){
            if(in_array($val,$this->data['agreement_tag_list'])){
            }else{
                $this->data['agreement_tag_list'][]=$val;
            }
        }
        $this->data['data']['id_edit']=$id;
   
        $this->load->view('/cms/agreement/add/agreement_add.html',$this->data);
    }

       // 合約新增送出

        // 合約新增送出

    public function copy_check()
    {
        $table_name = 'agreement_list';
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
        if (isset($_FILES["scan_file"]["tmp_name"])){
            // 記錄上傳資料
            $files_elem_name = 'scan_file';                                       //上傳元素名稱
            $files_tmp_name = $_FILES["scan_file"]["tmp_name"];                   
            $upload_config = array(
                'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                'file_name' => 'agreement_file_'.date("YmdHis".rand(1,999999)),
                'allowed_types' => '*',
                'max_size' => '102400000',
            );
            $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config);
        }

        $tag="";
        if(isset($post_data['agreement_tag'])){
            $tag_array=$post_data['agreement_tag'];
            foreach($tag_array as $key =>$val){
               $tag=($tag!='')?$tag.'%&&'.$val:''.$val; 
            }
        }

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];
        // 整理輸入資料
        $append_data = array(
            'scan_file' => isset($result_data['file_name']) ? $result_data['file_name'] : '',
            'tag'=>$tag,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account'],
            'status'=>1
        );
        $unset_data = array('id','id_edit','products_map','product_plus_map','agreement_id','agreement_tag');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

   
        // 新增資料
        $data = array(
            'filed_data' => $input_data_all,
            'cond' => array()
        );

        // muki_printr($data);exit;

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        $agreement_id=$res['value'];

        $append_data2 = array(
            'agreement_id'=>$agreement_id,
            'version'=>1,

        );

        $input_data_all2 = muki_data_arrange($input_data_all,$append_data2,array());
        
                // 新增資料
        $data2 = array(
            'filed_data' => $input_data_all2,
            'cond' => array()
        );


        //version map
        $res2 = $this->common->command('insert','agreement_list_version_map',$data2,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        $agreement_version_map_id = $res2['value'];

        // 產品選單新增
        if(isset($post_data['products_map'])&& count($post_data['products_map'])>0){
            foreach ($post_data['products_map'] as $key =>$value){
                $arr = explode("%&&", $value);
                $product_id=$arr[0];
                $product_name=$arr[1];
                $cost=$arr[2];
                // 新增資料
                $insert_data = array(
                    'filed_data' => array(
                        'name'=>$product_name,
                        'agreement_id'=>$agreement_id,
                        'agreement_version_map_id'=> $agreement_version_map_id,
                        'product_id'=>$product_id,
                        'cost'=>$cost,
                        'create_time' => date('Y-m-d H:i:s'),
                        'modify_time' => date('Y-m-d H:i:s'),
                        'modifier' => $_SESSION['admin_info']['account'],
                    ),
                    'cond' => array()
                );
                $res = $this->common->command('insert','agreement_product_map',$insert_data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));
            }
        }

        // 加價購選單
        if(isset($post_data['product_plus_map'])&& count($post_data['product_plus_map'])>0){
            foreach ($post_data['product_plus_map'] as $key =>$value){
                $arr = explode("%&&", $value);
                $product_plus_id=$arr[0];
                $qty=$arr[1];
                $product_plus_name=$arr[2];
                $unit_price=$arr[3];
                $amount=$arr[4];
                $note=$arr[5];
                // 新增資料
                $insert_data = array(
                    'filed_data' => array(
                        'name'=>$product_plus_name,
                        'agreement_id'=>$agreement_id,
                        'agreement_version_map_id'=> $agreement_version_map_id,
                        'product_plus_id'=>$product_plus_id,
                        'amount'=>$amount,
                        'qty'=>$qty,
                        'unit_price'=>$unit_price,
                        'note'=>$note,
                        'create_time' => date('Y-m-d H:i:s'),
                        'modify_time' => date('Y-m-d H:i:s'),
                        'modifier' => $_SESSION['admin_info']['account'],
                    ),
                    'cond' => array()
                );

                $res = $this->common->command('insert','agreement_product_plus_map',$insert_data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));
            }
        }
        $_SESSION['CMS_MESSAGE'] = '新增成功';

        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');
        redirect($_SESSION['go_back_page']['url']);
    }

    // 版本列表
    public function version_list($agreement_id,$page=1)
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
        $this->data['ajax_table_name'] = "agreement_list_version_map";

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
        $search_data = array('agreement_id'=>$agreement_id,'keyword'=>'', 'status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        $sql = "SELECT av.*,acv.name as customer_name FROM agreement_list_version_map as av
                LEFT JOIN agreement_customer_list_version_map AS acv  ON av.agreement_customer_id=acv.agreement_customer_id
                LEFT JOIN admin_user AS au ON acv.sales_id = au.id
                WHERE acv.status > -2
                AND  acv.version = (
                    SELECT MAX(version)
                    FROM agreement_customer_list_version_map
                    WHERE agreement_customer_id = acv.agreement_customer_id AND status > 0) 
                AND av.agreement_id = ? ";

        // 定義資料庫搜尋
        // $sql = "SELECT acv.*,au.name AS admin_name
        //         FROM agreement_customer_list_version_map AS acv
        //         LEFT JOIN admin_user AS au
        //         ON acv.sales_id=au.id
        //         WHERE acv.agreement_customer_id=? and acv.status >-2 ";
        $filter_data = array();

        $filter_data[]=$agreement_id;

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (acv.name LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND acv.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "ORDER BY av.version DESC ";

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

            $tag_string=$value['tag'];
            $tag_array=array();
         
            if($tag_string!=''){
            $tag_array=explode ('%&&',$tag_string);

            }
            $this->data['table_list'][$key]['tag']=$tag_array;


            $type_string=$value['type'];
            $type_array=array();
         
            if($type_string!=''){
            $type_array=explode ('%&&',$type_string);

            }
            $this->data['table_list'][$key]['type']=$type_array;
        }
        $this->load->view('/cms/agreement/agreement_list_version_map.html',$this->data);
    }

        // 成交客戶編輯

    // 版本編輯
    public function version_list_edit($id=0)
    {
        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        $this->data['ajax_table_name'] = "agreement_list_version_map";

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['own_pages_title'] = "修改";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();


        // 取得成交客戶
        $sql = "SELECT acv.id,acv.name,acv.agreement_customer_id FROM agreement_customer_list_version_map as acv WHERE acv.status > 0
                AND  acv.version = (
                    SELECT MAX(version)
                    FROM agreement_customer_list_version_map
                    WHERE agreement_customer_id = acv.agreement_customer_id AND status > 0) ";

        $agreement_customer_list = $this->common->get_data($sql);

        $this->data['agreement_customer_list']=$agreement_customer_list['result_data'];

        // 取得產品
        $sql = "SELECT id,name,cost FROM agreement_product_list";

        $agreement_product_list = $this->common->get_data($sql);

        $this->data['agreement_product_list']=$agreement_product_list['result_data'];

         // 取得加購細項
        $sql = "SELECT id,name,cost FROM agreement_product_plus_list";
        $agreement_product_plus_list = $this->common->get_data($sql);
        //下拉選項-管理員
        $this->data['agreement_product_plus_list']=array();
        $this->data['agreement_product_plus_list_defalut_amount']=0;
        if(isset($agreement_product_plus_list['result_data'])&&count($agreement_product_plus_list['result_data'])>0){
            $this->data['agreement_product_plus_list']=$agreement_product_plus_list['result_data'];
            $this->data['agreement_product_plus_list_defalut_amount']=$agreement_product_plus_list['result_data'][0]['cost'];
        }

        //預設數值            'tag'=>array(),
        $this->data['data'] = array(
            'agreement_note'=>'',
            'agreement_id'=>'',
            'process' => '',
            'agreement_num' => '',
            'type' => '',
            'tag'=>'',
            'agreement_customer_id' => '',
            'scan_file' => '',
            'product_id' => '',
            'sign_date' => '',
            'period' => '',
            'expiry_date' =>'',
            'amount' => '',
            'status' => '',
            'amount_untaxed'=>0,
            'amount_taxed'=>0,
            'extra'=>0,
            'delivery_date'=>'',
            'product'=>'',
            'product_cost'=>0,
            'total_cost'=>0,
            'plus'=>0,
            'total_plus_cost'=>0,
            'is_finish'=>0
        );

 
        $this->data['data']= $this->getEditData($id);



        $sql="SELECT id FROM agreement_list_version_map WHERE   
                agreement_id = (SELECT agreement_id FROM agreement_list_version_map WHERE id={$id} ) AND
                version < (SELECT MAX(version) FROM agreement_list_version_map  WHERE id={$id}) ORDER BY version DESC LIMIT 1";
        $result_data = $this->common->get_data($sql, [], 'SINGLE');
      
        if($result_data['num_rows']>0){
            $id_old=$result_data['result_data']['id'];
            $this->data['data_old']= $this->getEditData($id_old);

        }
        
        $this->data['data_old'] = array(
            'agreement_note'=>'',
            'amount_untaxed'=>0,
            'amount_taxed'=>0,
            'extra'=>0,
            'tag'=>'',
            'agreement_id'=>'',
            'process' => '',
            'agreement_num' => '',
            'type' => '',
            'agreement_customer_id' => '',
            'scan_file' => '',
            'product_id' => '',
            'sign_date' => '',
            'period' => '',
            'expiry_date' =>'',
            'amount' => '',
            'status' => '',
            'delivery_date'=>'',
            'product'=>'',
            'product_cost'=>0,
            'total_cost'=>0,
            'plus'=>0,
            'total_plus_cost'=>0,
            'is_finish'=>0
        );

        

        $diff = array_diff_assoc($this->data['data'], $this->data['data_old']);
        $this->data['diff']=$diff;

        // muki_printr($this->data['data']);
        // muki_printr($this->data['data_old']);
        // muki_printr($diff);exit;


        $this->load->view('/cms/agreement/add/agreement_add_version_map.html',$this->data);
    }

        // 取得資料
    






}
