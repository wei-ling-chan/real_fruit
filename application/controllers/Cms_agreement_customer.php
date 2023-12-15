<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_agreement_customer extends CMS_Controller
{
    public function __construct(){
        parent::__construct();
        // 驗證是否有登入
        $this->is_login('cms/login');

        // 取得後台管理員
        $sql = "SELECT id,name FROM admin_user";
        $admin_user_list = $this->common->get_data($sql);
        
        //下拉選項-管理員
        $this->data['admin_user_list']=$admin_user_list['result_data'];
        $this->data['admin_info']=$_SESSION['admin_info'];

        // 定義側選單
        $_SESSION['left_list_main_class'] = 'cms_agreement';
        $_SESSION['left_list_sub_class'] = 'agreement_customer';
        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);
    }

    // 成交客戶
    public function list($page=1){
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
        $this->data['ajax_table_name'] = "agreement_customer_list";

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



        // $sql_all="SELECT acv.id as agreement_customer_id,
        //     IF(MAX(av.expiry_date) < DATE_ADD(CURDATE(), INTERVAL 3 MONTH), 1, 0) as is_expiring_soon,
        //     count(av.id) as agreement_count,
        //     COALESCE(apv.sum_payment_apply, 0) as sum_payment_apply,
        //     COALESCE(apv.sum_payment_pay, 0) as sum_payment_pay,
        //     sum(av.amount_taxed) - COALESCE(apv.sum_payment_apply, 0) AS sum_payment_not_apply,
        //     sum(av.amount_taxed) - COALESCE(apv.sum_payment_pay, 0) AS sum_payment_notpay,
        //     MAX(av.modify_time) as modify_time,
            
        //     sum(av.amount_taxed) as sum_amount_taxed,
        //     sum(av.amount_untaxed) as sum_amount_untaxed,
        //     MAX(av.expiry_date) as max_expiry_date,
        //     au.name AS admin_name,
        //     acv.id,acv.tag,acv.type,acv.renewal_price,acv.name_short
        //     FROM agreement_customer_list_version_map AS acv 
        //     LEFT JOIN admin_user AS au ON acv.sales_id = au.id

        //     LEFT JOIN agreement_list AS av ON av.agreement_customer_id = acv.agreement_customer_id
        //     LEFT JOIN 

        //     (SELECT av2.agreement_customer_id,
        //         apv2.agreement_id,
        //         COALESCE(SUM(apv2.price), 0) as sum_payment_apply, 
        //         COALESCE(SUM(CASE WHEN apv2.payment_status = 3 THEN apv2.price ELSE 0 END), 0) AS sum_payment_pay
        //         FROM agreement_payment_list AS apv2
        //         LEFT JOIN agreement_list AS av2 ON apv2.agreement_id =av2.id
        //         WHERE apv2.status>0
        //         GROUP BY av2.agreement_customer_id )
        //         AS apv ON apv.agreement_customer_id=av.agreement_customer_id
        //     WHERE acv.status > -2 AND acv.version=  (
        //                 SELECT MAX(version)
        //                 FROM agreement_customer_list_version_map
        //                 WHERE agreement_customer_id = acv.agreement_customer_id
        //                 AND status > 0
        //             ) ";

        $sql_all="SELECT acv.id as agreement_customer_id,
            IF(MAX(av.expiry_date) < DATE_ADD(CURDATE(), INTERVAL 3 MONTH), 1, 0) as is_expiring_soon,
            count(av.id) as agreement_count,
            COALESCE(apv.sum_payment_apply, 0) as sum_payment_apply,
            COALESCE(apv.sum_payment_pay, 0) as sum_payment_pay,
            sum(av.amount_taxed) - COALESCE(apv.sum_payment_apply, 0) AS sum_payment_not_apply,
            sum(av.amount_taxed) - COALESCE(apv.sum_payment_pay, 0) AS sum_payment_notpay,
            MAX(av.modify_time) as modify_time,
            sum(av.amount_taxed) as sum_amount_taxed,
            sum(av.amount_untaxed) as sum_amount_untaxed,
            MAX(av.expiry_date) as max_expiry_date,
            au.name AS admin_name,
            acv.id,acv.tag,acv.type,acv.renewal_price,acv.name_short
            FROM agreement_customer_list AS acv 
            LEFT JOIN admin_user AS au ON acv.sales_id = au.id

            LEFT JOIN agreement_list AS av ON av.agreement_customer_id = acv.id
            LEFT JOIN 

            (SELECT av2.agreement_customer_id,
                apv2.agreement_id,
                COALESCE(SUM(apv2.price), 0) as sum_payment_apply, 
                COALESCE(SUM(CASE WHEN apv2.payment_status = 3 THEN apv2.price ELSE 0 END), 0) AS sum_payment_pay
                FROM agreement_payment_list AS apv2

                LEFT JOIN agreement_list AS av2 ON apv2.agreement_id =av2.id

                WHERE apv2.status>0
                GROUP BY av2.agreement_customer_id )

                AS apv ON apv.agreement_customer_id=av.agreement_customer_id

            WHERE acv.status > -2 ";


        

        //上線中
        // $sql_online = $sql_all. "AND acv.is_finish =0 
            // AND (SELECT MAX(expiry_date) FROM agreement_list WHERE agreement_id = av.id AND status > 0  )>0 ";

            //合作中
        $sql_cooperating= $sql_all. "AND acv.is_finish =0 ";


                                


 
                                 
        // 行銷
        $sql_marketing= $sql_all." AND acv.tag LIKE '%行銷%' ";
        // 公版
        $sql_basic=$sql_all." AND acv.tag LIKE '%公版%' ";
        // 客製
        $sql_custom=$sql_all." AND acv.tag LIKE '%客製%' ";
        // 廣告
        $sql_ads=$sql_all." AND acv.tag LIKE '%廣告%' ";
        // 已結束
        $sql_finish=$sql_all." AND acv.is_finish=1 ";

        $order_by_expiry=" MAX(av.expiry_date)  ";

        $order_by_mod=" MAX(av.modify_time) DESC  ";



        // muki_printr($this->data['data']['data_all']);exit;

        //快到期
        $this->data['data']['data_cooperating'] = $this->getListData($this->data,$sql_cooperating,$page,$order_by_expiry);
        
        
        $table_list=array();
        foreach ($this->data['data']['data_cooperating']['table_list'] as $key =>$val){
            if($val['max_expiry_date']!=0){
                $table_list[$key]=$val;
            }
        }
         foreach ($this->data['data']['data_cooperating']['table_list'] as $key =>$val){
            if($val['max_expiry_date']==0){
                $table_list[$key]=$val;
            }
        }

        $this->data['data']['data_cooperating']['table_list']=$table_list;
        $this->data['data']['data_cooperating']['nav_name'] = '快到期('.count($this->data['data']['data_cooperating']['table_list']).')';
        

        // muki_printr( $get_data_cooperating['table_list']);exit;

                //$this->data['data']['data_cooperating']


        //全部
        $this->data['data']['data_all'] = $this->getListData($this->data,$sql_all,$page);
        $this->data['data']['data_all']['nav_name'] = '全部('.count($this->data['data']['data_all']['table_list']).')';

        //行銷
        $this->data['data']['data_marketing'] = $this->getListData($this->data,$sql_marketing,$page);
        $this->data['data']['data_marketing']['nav_name'] = '行銷('.count($this->data['data']['data_marketing']['table_list']).')';

        //公版
        $this->data['data']['data_basic'] = $this->getListData($this->data,$sql_basic,$page);
        $this->data['data']['data_basic']['nav_name'] ='公版('.count($this->data['data']['data_basic']['table_list']).')';

        //客製化
        $this->data['data']['data_custom'] = $this->getListData($this->data,$sql_custom,$page);
        $this->data['data']['data_custom']['nav_name'] ='客製('.count($this->data['data']['data_custom']['table_list']).')';

        //廣告
        $this->data['data']['data_ads'] = $this->getListData($this->data,$sql_ads,$page);
        $this->data['data']['data_ads']['nav_name'] ='廣告('.count($this->data['data']['data_ads']['table_list']).')';

        //已結束
        $this->data['data']['data_finish'] = $this->getListData($this->data,$sql_finish,$page);
        $this->data['data']['data_finish']['nav_name'] = '已結束('.count($this->data['data']['data_finish']['table_list']).')';

        // muki_printr( $this->data['data']['data_all']);exit;
        // exit;


        $this->load->view('/cms/agreement/agreement_customer_list.html',$this->data);
    }

    // 取得列表資料 
    function getListData($data,$sql,$page=1,$order_by='sum(av.amount_taxed) DESC ')
    {
        
        $getListData=array();
        $filter_data = array();
        $getListData['table_list']=array();

        // 定義關鍵字搜尋
        if($data["keyword"] != "") {
            $sql.= "AND (acv.name LIKE ? 
                    OR acv.tag LIKE ?  OR acv.tag LIKE ? 
                    OR acv.name_en LIKE ?  OR acv.name_en LIKE ? 
                    OR acv.domain  LIKE ? OR acv.domain  LIKE ?) ";
            $filter_data[] = "%{$data["keyword"]}%";
            $filter_data[] = "%{$data["keyword"]}%";
            $filter_data[] = "%{$data["keyword"]}%";
            $filter_data[] = "%{$data["keyword"]}%";
            $filter_data[] = "%{$data["keyword"]}%";
            $filter_data[] = "%{$data["keyword"]}%";
            $filter_data[] = "%{$data["keyword"]}%";
        }
        // 定義狀態搜尋
        if($data["status_sel"] != "") {
            $sql.= "AND acv.status = ? ";
            $filter_data[] = $data["status_sel"];
        }

        $sql.= " GROUP BY acv.id ";
        $sql.= " ORDER BY {$order_by} ";

       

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
        $total_renewal_price=0;
        // 整理資料
        foreach ($data['table_list'] as $key => $value) {

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$data['uri_first']}/edit/{$value['id']}";

            //頁面分類
            $tag_string=$value['tag'];
            $tag_array=array();
            if($tag_string!=''){
                $tag_array=explode ('%&&',$tag_string);
            }
            $value['tag']=$tag_array;


            $type_string=$value['type'];
            $type_array=array();
            if($type_string!=''){
                $type_array=explode ('%&&',$type_string);
            }

 

            $value['type']=$type_array;
            $value['version_list']="/{$data['uri_first']}/version_list/{$value['agreement_customer_id']}";

            $value['max_version']=$this->common->get_data_f1('MAX(version)','agreement_customer_list_version_map', ' `agreement_customer_id` ='.$value['agreement_customer_id']);

            $getListData['table_list'][$value['agreement_customer_id']] = $value;

            $total_amount_taxed=$total_amount_taxed+ $value['sum_amount_taxed'];
            $total_not_apply=$total_not_apply+$value['sum_payment_not_apply'];
            $total_not_pay= $total_not_pay+$value['sum_payment_notpay'];
            $total_renewal_price = $total_renewal_price+$value['renewal_price'];

        }

        $getListData['total_amount_taxed']=$total_amount_taxed;
        $getListData['total_not_apply']=$total_not_apply;
        $getListData['total_not_pay']=$total_not_pay;
        $getListData['total_renewal_price']=$total_renewal_price;




        return $getListData;
    }

    // 成交客戶新增
    public function add(){
        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];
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

        // 取得既有會員資料
        if(isset($_GET['member_id']) && !empty($_GET['member_id'])){
            
            // 建立會員暫存表
            $this->temporary_table_model->create_member_analysis_temporary();

            // 顯示資料
            $sql = "SELECT * FROM member_analysis_temporary WHERE id = ? ";
            $filter_data = array($_GET['member_id']);
            $result_data = $this->common->select_edit($sql,$filter_data);
            $member_info = $result_data;

        }


        // var_dump($this->data);exit;

        $this->data['agreement_customer_type_list'] = $this->data['_phrase']['agreement_customer_type'];

        $this->data['agreement_customer_tag_list'] = $this->data['_phrase']['agreement_customer_tag'];

        //預設數值
        $this->data['data'] = array(
            'agreement_customer_id'=>'',
            'id'=>'',
            'member_id'=> isset($member_info['member_id'])? $member_info['member_id']: '',
            'name' => isset($member_info['member_name'])? $member_info['member_name']: '',
            'name_short' => '',
            'name_en' => '',
            'renewal_price'=>0,
            'tax_id' => '',
            'tel' => isset($member_info['phone'])? $member_info['phone']: '',
            'extension' => '',
            'contact_name' => isset($member_info['member_name'])? $member_info['member_name']: '',
            'mobile' => '',
            'email' => isset($member_info['email'])? $member_info['email']: '',
            'address' => isset($member_info['address'])? $member_info['address']: '',
            'content' => '',
            'domain' => '',
            'domain_platform'=>'',
            'domain_password'=>'',
            'domain_account'=>'',
            'test_link' => '',
            'drive_link'=>'',
            'agreement_note'=>'',
            'tag'=>array(),
            'type'=>array(),
            'sales_id' =>  $this->data['admin_info']['id'],
            'sign_status'=>1,
            'is_finish'=>0,
            'status' => 1

        );
        // muki_printr($this->data['data']);exit;
        $this->load->view('/cms/agreement/add/agreement_customer_add.html',$this->data);
    }

    // 成交客戶新增送出
    public function add_check()
    {
        $table_name = 'agreement_customer_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $tag="";
        if(isset($post_data['agreement_customer_tag'])){
            $tag_array=$post_data['agreement_customer_tag'];
            foreach($tag_array as $key =>$val){
               $tag=($tag!='')?$tag.'%&&'.$val:''.$val; 
            }
        }

        // muki_printr($tag);
        $type="";
        if(isset($post_data['agreement_customer_type'])){
            $type_array=$post_data['agreement_customer_type'];
            foreach($type_array as $key =>$val){
                 $type=($type!='')?$type.'%&&'.$val:''.$val; 
            }
        }
        // muki_printr($type);
        // exit;
        // 整理輸入資料
        $append_data = array(
            'status'=>1,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account'],
            'tag'=>$tag,
            'type'=>$type
        );
        $unset_data = array('id','agreement_customer_type','agreement_customer_tag','agreement_customer_id');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);


        // 新增資料
        $data = array(
            'filed_data' => $input_data_all,
            'cond' => array()
        );

        $res = $this->common->command('insert','agreement_customer_list',$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        $customer_id=$res['value'];

        $append_data2 = array(
            'agreement_customer_id'=>$customer_id,
            'version'=>1
        );
        $unset_data2 = array();

        $input_data_all2 = muki_data_arrange($input_data_all,$append_data2,$unset_data2);

        // 新增資料
        $data2 = array(
            'filed_data' => $input_data_all2,
            'cond' => array()
        );

        //Version Map
        $res = $this->common->command('insert','agreement_customer_list_version_map',$data2,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        $_SESSION['CMS_MESSAGE'] = '新增成功';
        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');

        redirect($_SESSION['go_back_page']['url']);
    }

    // 成交客戶編輯
    public function edit($id=0)
    {
        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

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

        $this->data['agreement_customer_type_list'] = $this->data['_phrase']['agreement_customer_type'];

        $this->data['agreement_customer_tag_list'] = $this->data['_phrase']['agreement_customer_tag'];

        //預設數值
        $this->data['data'] = array(
            'agreement_customer_id'=>$id,
            'id'=>'',
            'name' => '',
            'name_short' => '',
            'name_en' => '',
            'renewal_price'=>0,
            'tax_id' => '',
            'tel' => '',
            'extension' => '',
            'contact_name' => '',
            'mobile' => '',
            'email' => '',
            'address' => '',
            'content' => '',
            'domain' => '',
            'domain_platform'=>'',
            'domain_password'=>'',
            'domain_account'=>'',
            'test_link' => '',
            'drive_link'=>'',
            'agreement_note'=>'',
            'tag'=>array(),
            'type'=>array(),
            'sales_id' =>  $this->data['admin_info']['id'],
            'status' => 0,
            'sign_status'=>0,
            
        );

        // 顯示資料
        $sql = "SELECT * FROM agreement_customer_list AS acv WHERE acv.id = ?";

        $filter_data[] = $id;
        $result_data = $this->common->select_edit($sql,$filter_data);

        // muki_printr($result_data);exit;
        foreach($result_data as $key =>$val){
            $this->data['data'][$key]=$val;
        }
    
        // 編輯預設狀態-審核中
        $this->data['data']['status_edit']=-1;

        $type_array= explode('%&&',$result_data['type']);
        $this->data['data']['type']=$type_array;

        foreach ($type_array as $key =>$val){
            if(in_array($val,$this->data['agreement_customer_type_list'])){
            }else{
                $this->data['agreement_customer_type_list'][]=$val;
            }
        }

        $tag_array= explode('%&&',$result_data['tag']);
        $tag_array2 = array_filter($tag_array);
        $this->data['data']['tag']=$tag_array2;


        foreach ($tag_array as $key =>$val){
            if(in_array($val,$this->data['agreement_customer_tag_list'])){
            }else{
                $this->data['agreement_customer_tag_list'][]=$val;
            }
        }

        $this->load->view('/cms/agreement/add/agreement_customer_add.html',$this->data);
    }

    // 成交客戶編輯送出
    // 沒有編輯不能送出
    public function edit_check()
    {
        $table_name = 'agreement_customer_list_version_map';
        // 輸入資料做XSS處理
        $not_xss_clean_data = array('content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

       

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];


        $tag="";
        if(isset($post_data['agreement_customer_tag'])){
            $tag_array=$post_data['agreement_customer_tag'];
            foreach($tag_array as $key =>$val){
               $tag=($tag!='')?$tag.'%&&'.$val:''.$val; 
            }
        }

        // muki_printr($tag);
        $type="";
        if(isset($post_data['agreement_customer_type'])){
            $type_array=$post_data['agreement_customer_type'];
            foreach($type_array as $key =>$val){
                 $type=($type!='')?$type.'%&&'.$val:''.$val; 
            }
        }

        // 新的版本
        $version_new = $this->common->get_data_f1('COALESCE(MAX(version),0)+1','agreement_customer_list_version_map', ' `agreement_customer_id`= '.$post_data['id']);


        // 整理輸入資料
        $append_data = array(
            'is_finish'=>isset($post_data['is_finish'])?$post_data['is_finish']:0,
            'agreement_customer_id'=>$post_data['id'],
            'version'=>$version_new,
            'create_time' => date('Y-m-d H:i:s'),
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account'],
            'tag'=>$tag,
            'type'=>$type,
            'status'=>1,
            'sign_status'=>isset($post_data['sign_status'])?$post_data['sign_status']:0
        );
        $unset_data = array('id','agreement_customer_type','agreement_customer_tag');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);




        $old_id=$post_data['id'];

        // 顯示資料
        // $sql = "SELECT * FROM agreement_customer_list_version_map AS acv WHERE acv.id = ?";

        // $filter_data[] = $old_id;
        // $result_data_old = $this->common->select_edit($sql,$filter_data);
        // $diff_old= muki_data_arrange($result_data_old,array(),array('id','version','create_time','modify_time','modifier','status'));

        // $diff_new= muki_data_arrange($input_data_all,array(),array('id','version','create_time','modify_time','modifier','status'));
        // $diff = array_diff_assoc($diff_old,$diff_new);

        // if (empty($diff)) {
        //     $_SESSION['CMS_MESSAGE'] = '沒有更動';
        //     //設定一次性SESSION
        //     $this->session->mark_as_flash('CMS_MESSAGE');

        //     redirect($_SESSION['go_back_page']['url']);
        // } 


        // 新增version資料
        $data = array(
            'filed_data' => $input_data_all,
            'cond' => array()
        );

         // muki_printr($data);exit;

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        $unset_data2 = array('agreement_customer_id','version');
        $input_data_update = muki_data_arrange($input_data_all,array(),$unset_data2);



        // 更新主要客戶資料
        $data = array(
            'filed_data' => $input_data_update,
            'cond' => array('id' => $input_data_all['agreement_customer_id'])
        );

        $res = $this->common->command('update','agreement_customer_list',$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","編輯{$menu_data['short_topic']}"));

        $_SESSION['CMS_MESSAGE'] = '編輯成功';
        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');

        redirect($_SESSION['go_back_page']['url']);
    }

    // 版本列表
    public function version_list($customer_id,$page=1)
    {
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
        $this->data['ajax_table_name'] = "agreement_customer_list_version_map";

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
        $search_data = array('customer_id'=>$customer_id,'keyword'=>'', 'status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT acv.*,au.name AS admin_name
                FROM agreement_customer_list_version_map AS acv
                LEFT JOIN admin_user AS au
                ON acv.sales_id=au.id
                WHERE acv.agreement_customer_id=? and acv.status >-2 ";
        $filter_data = array();

        $filter_data[]=$customer_id;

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

        $sql.= "ORDER BY acv.version DESC ";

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

   

        $this->load->view('/cms/agreement/agreement_customer_list_version_map.html',$this->data);
    }

        // 成交客戶編輯

    // 版本列表編輯
    public function version_list_edit($id=0)
    {
        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

           $this->data['ajax_table_name'] = "agreement_customer_list_version_map";

        /**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['own_pages_title'] = "查看{$menu_topic}編輯紀錄";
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
            'name' => '',
            'name_short' => '',
            'name_en' => '',
            'tax_id' => '',
            'renewal_price'=>0,
            'tel' => '',
            'extension' => '',
            'contact_name' => '',
            'mobile' => '',
            'email' => '',
            'address' => '',
            'content' => '',
            'domain' => '',
            'domain_platform'=>'',
            'domain_password'=>'',
            'domain_account'=>'',
            'test_link' => '',
            'drive_link'=>'',
            'agreement_note'=>'',
            'tag'=>'',
            'type'=>'',
            'sales_id' =>  $this->data['admin_info']['id'],
            'sign_status'=>0,
            'status' => 0
        );

        $this->data['data_old'] = array(
            'id'=>'',
            'name' => '',
            'name_short' => '',
            'name_en' => '',
            'tax_id' => '',
            'renewal_price'=>0,
            'tel' => '',
            'extension' => '',
            'contact_name' => '',
            'mobile' => '',
            'email' => '',
            'address' => '',
            'content' => '',
            'domain' => '',
            'domain_platform'=>'',
            'domain_password'=>'',
            'domain_account'=>'',
            'test_link' => '',
            'drive_link'=>'',
            'agreement_note'=>'',
            'tag'=>'',
            'type'=>'',
            'sales_id' =>  $this->data['admin_info']['id'],
            'sign_status'=>0,
            'status' => 0

        );

        
        $this->data['data']= $this->getEditData($id);
        
        $sql="SELECT id FROM agreement_customer_list_version_map WHERE   
                agreement_customer_id = (SELECT agreement_customer_id FROM agreement_customer_list_version_map WHERE id={$id} ) AND
                version < (SELECT MAX(version) FROM agreement_customer_list_version_map  WHERE id={$id})ORDER BY version DESC LIMIT 1";
        $result_data = $this->common->get_data($sql, [], 'SINGLE');
      
        if($result_data['num_rows']>0){
            $id_old=$result_data['result_data']['id'];
            $this->data['data_old']= $this->getEditData($id_old);

        }

        $diff = array_diff_assoc($this->data['data'], $this->data['data_old']);
        $this->data['diff']=$diff;
   
        // muki_printr($this->data['data']);
        // muki_printr($this->data['data_old']);
        // muki_printr($diff);exit;


        $this->load->view('/cms/agreement/add/agreement_customer_add_version_map.html',$this->data);
    }

    function getEditData($id){
        // 顯示資料
        $sql = "SELECT * FROM agreement_customer_list_version_map AS ac WHERE ac.id = ?";
        $filter_data[] = $id;
        $result_data = $this->common->select_edit($sql,$filter_data);
        $data=array();

        foreach($result_data as $key =>$val){
            $data[$key]=$val;
        }
        // 編輯預設狀態-審核中
        $data['type']=str_replace("%&&", "、", $result_data['type']);
        $data['tag']=str_replace("%&&", "、", $result_data['tag']);


        return $data;
    }


}