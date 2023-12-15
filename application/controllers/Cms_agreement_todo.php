<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_agreement_todo extends CMS_Controller
{
    public function __construct()
    {
        parent::__construct();

        // 驗證是否有登入
        $this->is_login('cms/login');
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_agreement';
        $_SESSION['left_list_sub_class'] = 'agreement_todo';

        // 取得後台管理員
        $sql = "SELECT id,name FROM admin_user";

        $admin_user_list = $this->common->get_data($sql);
        //下拉選項-管理員
        $this->data['admin_user_list']=$admin_user_list['result_data'];

        $this->data['admin_info']=$_SESSION['admin_info'];

        $this->data['agreement_payment_status_array']= $this->data['_phrase']['agreement_payment_status'];

        $this->data['agreement_process_array']= $this->data['_phrase']['agreement_process'];

        $this->data['agreement_type_array']= $this->data['_phrase']['agreement_type'];
        
        $this->data['agreement_payment_period_array']= $this->data['_phrase']['agreement_payment_period'];

        $this->data['agreement_todo_status_array']= $this->data['_phrase']['agreement_todo_status'];

        $this->data['agreement_tag_list'] = $this->data['_phrase']['agreement_todo_tag'];


        $sql = "SELECT * FROM agreement_todo_item_list WHERE status=1";
        $agreement_todo_list = $this->common->get_data($sql);
        $this->data['agreement_todo_list']=$agreement_todo_list ['result_data'];

        $sql = "SELECT AL.*,ACL.name_short FROM agreement_list AS AL LEFT JOIN agreement_customer_list AS ACL ON AL.agreement_customer_id=ACL.id ";
        $agreement_list = $this->common->get_data($sql);
        $this->data['agreement_list']=$agreement_list ['result_data'];
        
        foreach($agreement_list['result_data'] as $key => $value){
            $this->data['agreement_list'][$key]=$value;
            $this->data['agreement_list'][$key]['type_name']=isset($this->data['_phrase']['agreement_type'][$value['type']])?$this->data['_phrase']['agreement_type'][$value['type']]:'未知類別'; 
        }
    }

    // 列表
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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/add";
        // $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/banner_multiple_del/{$this->data['uri_second']}";
        // $this->data['ajax_table_name'] = "banner_list";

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
        $sql_all="SELECT acv.name as customer_name, ati.name AS todo_name,atv.*,au.name AS admin_name,av.agreement_num
            FROM agreement_todo_list_version_map  AS atv
            LEFT JOIN agreement_todo_item_list AS ati ON ati.id = atv.todo_item_id
            LEFT JOIN agreement_list AS av ON atv.agreement_id=av.id
            LEFT JOIN agreement_customer_list AS acv ON acv.id = av.agreement_customer_id
            LEFT JOIN admin_user AS au ON acv.sales_id = au.id
            WHERE acv.status > -2   AND  atv.version = (
                        SELECT MAX(version)
                        FROM agreement_todo_list_version_map
                        WHERE todo_id = atv.todo_id
                        AND status > 0
                    )
                 ";


        $this->data['data']['data_all'] = $this->getListData($this->data,$sql_all,$page);
        $this->data['data']['data_all']['nav_name'] = '全部('.count($this->data['data']['data_all']['table_list']).')';

        // 定義資料庫搜尋
        $sql_all="SELECT acv.name as customer_name, ati.name AS todo_name,atv.*,au.name AS admin_name,av.agreement_num
            FROM agreement_todo_list_version_map  AS atv
            LEFT JOIN agreement_todo_item_list AS ati ON ati.id = atv.todo_item_id
            LEFT JOIN agreement_list AS av ON atv.agreement_id=av.id
            LEFT JOIN agreement_customer_list AS acv ON acv.id = av.agreement_customer_id
            LEFT JOIN admin_user AS au ON acv.sales_id = au.id
            WHERE acv.status > -2   AND  atv.version = (
                        SELECT MAX(version)
                        FROM agreement_todo_list_version_map
                        WHERE todo_id = atv.todo_id
                        AND status > 0
                    )
                 ";

        //   'agreement_todo_status'=>array('1'=>'未處理','3'=>'處理中','4'=>'驗收中','9'=>'已完成'),
        $this->data['data']['data_all'] = $this->getListData($this->data,$sql_all,$page);
        $this->data['data']['data_all']['nav_name'] = '全部('.count($this->data['data']['data_all']['table_list']).')';
        // 未處理
        $sql_notdo=$sql_all." AND atv.todo_status=1";
        $this->data['data']['data_notdo'] = $this->getListData($this->data,$sql_notdo,$page);
        $this->data['data']['data_notdo']['nav_name'] = '未處理('.count($this->data['data']['data_notdo']['table_list']).')';

        // 處理中
        $sql_doing=$sql_all." AND atv.todo_status=3";
        $this->data['data']['data_doing'] = $this->getListData($this->data,$sql_doing,$page);
        $this->data['data']['data_doing']['nav_name'] = '處理中('.count($this->data['data']['data_doing']['table_list']).')';

        // 驗收中
        $sql_testing=$sql_all." AND atv.todo_status=4";
        $this->data['data']['data_testing'] = $this->getListData($this->data,$sql_testing,$page);
        $this->data['data']['data_testing']['nav_name'] = '驗收中('.count($this->data['data']['data_testing']['table_list']).')';

        // 已完成
        $sql_finish=$sql_all." AND atv.todo_status=9";
        $this->data['data']['data_finish'] = $this->getListData($this->data,$sql_finish,$page);
        $this->data['data']['data_finish']['nav_name'] = '已完成('.count($this->data['data']['data_finish']['table_list']).')';


        $this->load->view('/cms/agreement/agreement_todo_list.html',$this->data);
    }

    function getListData($data,$sql,$page=1,$customer_id=0)
    {
         $filter_data = array();
         $getListData=array();

        // 定義關鍵字搜尋
        if($data["keyword"] != "") {
            $sql.= "AND (url_link LIKE ? ) ";
            $filter_data[] = "%{$data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $data["status_sel"];
        }

        // $sql.= "ORDER BY sort_id ";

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
        $getListData['table_list']=array();

        // 整理資料
        foreach ($data['table_list'] as $key => $value) {
            $value['type_name']='';

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$data['uri_first']}/edit/{$value['id']}";
            $value['del_url'] = "/{$data['uri_first']}/del/{$value['id']}";
            $value['del_url'] = "/{$data['uri_first']}/del/{$value['id']}";
             $value['todo_status_name']=isset($data['_phrase']['agreement_todo_status'][$value['todo_status']])?$data['_phrase']['agreement_todo_status'][$value['todo_status']]:'未知類別';

            $getListData['table_list'][$key] = $value;
            //頁面分類
        }

        return $getListData;
    }

    // 新增
    public function add()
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

        //預設數值
        $this->data['data'] = array(
            'id'=>'',
            'todo_id'=>'',
            'agreement_id'=>'',
            'payment_status'=>'',
            'expected_date'=>'',
            'period'=>1,
            'status' => 1,
            'note'=>'',
            'price'=>0,
            'tag'=>array(),
            'todo_item_id'=>'',
            'todo_status'=>''
        );







        // muki_printr($this->data['agreement_todo_list']);exit;


        $this->load->view('/cms/agreement/add/agreement_todo_add.html',$this->data);
    }

    // 合約報價新增送出
    public function add_check()
    {
        $table_name = 'agreement_todo_list';
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $tag="";

        if(isset($post_data['agreement_todo_tag'])){
            $tag_array=$post_data['agreement_todo_tag'];
            foreach($tag_array as $key =>$val){
               $tag=($tag!='')?$tag.'%&&'.$val:''.$val; 
            }
        }

        // 整理輸入資料
        $append_data = array(
            'tag'=>$tag,
            'status'=>1,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account'],
            
        );
        $unset_data = array('todo_id','id','id_edit','agreement_tag','agreement_todo_id');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);


        // 新增資料
        $data = array(
            'filed_data' => $input_data_all,
            'cond' => array()
        );

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        $agreement_todo_id=$res['value'];

        $append_data2 = array(
            'todo_id'=>$agreement_todo_id,
            'tag'=>$tag,
            'status'=>1,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account'],
            'agreement_todo_id' =>$agreement_todo_id,
            'version'=>1,

        );
        $unset_data2 = array('id','id_edit','agreement_quotation_tag','agreement_todo_id');


        $input_data_all2 = muki_data_arrange($input_data_all,$append_data2,$unset_data2);


        // 新增資料
        $data = array(
            'filed_data' => $input_data_all2,
            'cond' => array()
        );

             // muki_printr($input_data_all2);exit;


        //Version Map
        $res = $this->common->command('insert','agreement_todo_list_version_map',$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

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
         //預設數值
        $this->data['data'] = array(
            'id'=>'',
            'todo_id'=>'',
            'agreement_id'=>'',
            'payment_status'=>'',
            'expected_date'=>'',
            'period'=>1,
            'status' => 1,
            'note'=>'',
            'price'=>0,
            'tag'=>array(),
            'todo_item_id'=>'',
            'todo_status'=>''
        );



        $sql = "SELECT * FROM agreement_todo_list_version_map AS atv WHERE  atv.id =?  ";

        $filter_data[] = $id;
        $result_data = $this->common->select_edit($sql,$filter_data);

        $this->data['data']=$result_data;


        $tag_array= explode('%&&',$result_data['tag']);
        $this->data['data']['tag']=$tag_array;


        foreach ($tag_array as $key =>$val){
            if(in_array($val,$this->data['agreement_tag_list'])){
            }else{
                $this->data['agreement_tag_list'][]=$val;
            }
        }

        // muki_printr($this->data['data']);exit;


        $this->load->view('/cms/agreement/add/agreement_todo_add.html',$this->data);
    }

    // 合約報價編輯送出
    public function edit_check()
    {
        $table_name = 'agreement_todo_list_version_map';
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);



        $version_new = $this->common->get_data_f1('COALESCE(MAX(version),0)+1','agreement_todo_list_version_map', ' `todo_id`= '.$post_data['todo_id']);

 


        $tag="";
        if(isset($post_data['agreement_todo_tag'])){
            $tag_array=$post_data['agreement_todo_tag'];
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
            'tag'=>$tag,
            'version'=>$version_new,
            'status'=>1,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account'],
        );
        $unset_data = array('id','agreement_todo_tag');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);

        // muki_printr($input_data_all);exit;
        // 新增資料
        $data = array(
            'filed_data' => $input_data_all,
            'cond' => array()
        );

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        $agreement_id=$res['value'];

        $_SESSION['CMS_MESSAGE'] = '新增成功';

        //設定一次性SESSION
        $this->session->mark_as_flash('CMS_MESSAGE');
        redirect($_SESSION['go_back_page']['url']);
    }

    //版本列表
    public function version_list($agreement_quotation_id,$page=1)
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
        $this->data['ajax_table_name'] = "agreement_quotation_list_version_map";

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('agreement_quotation_id'=>$agreement_quotation_id,'keyword'=>'', 'status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT aqv.*,au.name AS admin_name ,acv.name_short,acv.name as customer_name
                FROM agreement_quotation_list_version_map AS aqv
                LEFT JOIN agreement_customer_list_version_map AS acv ON aqv.agreement_customer_id = acv.agreement_customer_id
                LEFT JOIN admin_user AS au ON acv.sales_id=au.id
                WHERE aqv.agreement_quotation_id=? and aqv.status >-2  
                and  acv.version = (
                    SELECT MAX(version)
                    FROM agreement_customer_list_version_map
                    WHERE agreement_customer_id = acv.agreement_customer_id AND status > 0)";

        $filter_data = array();

        $filter_data[]=$agreement_quotation_id;

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (aqv.name LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND aqv.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "ORDER BY aqv.version DESC ";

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
        }


        // muki_printr($sql);
        // muki_printr( $this->data['table_list']);
        // exit;

   

        $this->load->view('/cms/agreement/agreement_quotation_list_version_map.html',$this->data);
    }

    // 成交客戶編輯
    public function version_list_edit($id=0)
    {
        // 定義選單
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
            'tag'=>'',
            'agreement_customer_id'=>'',
            'agreement_quotation_id'=>'',
            'id_edit'=>'',
            'name' => '',
            'finish_link'=>'',
            'drive_link' => '',
            'example_link' => '',
            'content'=>'',
            'cost' => -1,
            'status'=>0,
            'content_admin'=>''
        );

         $this->data['data']= $this->getEditData($id);

       

         $sql="SELECT id FROM agreement_quotation_list_version_map WHERE   
                agreement_quotation_id = (SELECT agreement_quotation_id FROM agreement_quotation_list_version_map WHERE id={$id} ) AND
                version < (SELECT MAX(version) FROM agreement_quotation_list_version_map  WHERE id={$id}) ORDER BY version DESC LIMIT 1";
        $result_data = $this->common->get_data($sql, [], 'SINGLE');
      
        $this->data['data_old']= array(
            'tag'=>'',
            'agreement_customer_id'=>'',
            'agreement_quotation_id'=>'',
            'id_edit'=>'',
            'name' => '',
            'finish_link'=>'',
            'drive_link' => '',
            'example_link' => '',
            'content'=>'',
            'cost' => -1,
            'status'=>0,
            'content_admin'=>''
        );

        if($result_data['num_rows']>0){
            $id_old=$result_data['result_data']['id'];
            $this->data['data_old']= $this->getEditData($id_old);

        }
        $diff = array_diff_assoc($this->data['data'], $this->data['data_old']);
        $this->data['diff']=$diff;






        $this->load->view('/cms/agreement/add/agreement_quotation_add_version_map.html',$this->data);
    }

    function getEditData($id){
        // 顯示資料
        $sql = "SELECT * FROM agreement_quotation_list_version_map AS aqv WHERE  aqv.id =?  ";
        $filter_data[] = $id;
        $result_data = $this->common->select_edit($sql,$filter_data);
        $data=array();
        foreach($result_data as $key =>$val){
            $data[$key]=$val;
        }
        // 編輯預設狀態-審核中

        $data['tag']=str_replace("%&&", "、", $result_data['tag']);


        return $data;
    }

     

}
