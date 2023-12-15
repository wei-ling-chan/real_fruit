<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_agreement_quotation extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

        $this->data['ajax_table_name'] = "agreement_quotation_list_version_map";

		// 驗證是否有登入
		$this->is_login('cms/login');
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_agreement';
        $_SESSION['left_list_sub_class'] = 'agreement_quotation';

                //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得後台管理員
        $sql = "SELECT id,name FROM admin_user";

        $admin_user_list = $this->common->get_data($sql);
        //下拉選項-管理員
        $this->data['admin_user_list']=$admin_user_list['result_data'];

        $this->data['admin_info']=$_SESSION['admin_info'];

        // 取得成交客戶
        $sql = "SELECT id,name,agreement_customer_id FROM agreement_customer_list_version_map as acv  
                    WHERE acv.status > -2 AND  acv.version = (
                    SELECT MAX(version)
                    FROM agreement_customer_list_version_map
                    WHERE agreement_customer_id = acv.agreement_customer_id AND status > 0)";

        $agreement_customer_list = $this->common->get_data($sql);

        $this->data['agreement_customer_list']=$agreement_customer_list['result_data'];

        $this->data['agreement_quotation_tag_list'] = $this->data['_phrase']['agreement_quotation_tag'];
        $this->data['status_label'] = $this->data['_phrase']['status'];
	}

    // 合約報價列表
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

        //所有
        $sql="SELECT acv.name as customer_name, aqv.*,au.name AS admin_name
            FROM agreement_quotation_list_version_map  AS aqv
           
            LEFT JOIN agreement_customer_list AS acv ON aqv.agreement_customer_id = acv.id
             LEFT JOIN admin_user AS au ON acv.sales_id = au.id
            WHERE acv.status > -2
               
                AND  aqv.version = (
                    SELECT MAX(version)
                    FROM agreement_quotation_list_version_map
                    WHERE agreement_quotation_id = aqv.agreement_quotation_id AND status > 0) ";

        $this->data['data']['data_all'] = $this->getListData($this->data,$sql,$page);
        $this->data['data']['data_all']['nav_name'] = '全部';


        $sql_no_quotation=$sql." AND CAST(aqv.cost AS SIGNED) < 1 ";
        $this->data['data']['data_no_quotation'] = $this->getListData($this->data,$sql_no_quotation,$page);
        $this->data['data']['data_no_quotation']['nav_name'] = '未報價';

        $sql_quotation=$sql." AND CAST(aqv.cost AS SIGNED) > 0  ";
        $this->data['data']['data_quotation'] = $this->getListData($this->data,$sql_quotation,$page);
        $this->data['data']['data_quotation']['nav_name'] = '已報價';



 




        $this->load->view('/cms/agreement/agreement_quotation_list.html',$this->data);
    }



    // 合約報價新增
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


        // 取得成交客戶
        // $sql = "SELECT acv.id,acv.name,acv.agreement_customer_id FROM agreement_customer_list_version_map as acv WHERE acv.status > 0
        //         AND  acv.version = (
        //             SELECT MAX(version)
        //             FROM agreement_customer_list_version_map
        //             WHERE agreement_customer_id = acv.agreement_customer_id AND status > 0) ";

        // $agreement_customer_list = $this->common->get_data($sql);

        // $this->data['agreement_customer_list']=$agreement_customer_list['result_data'];



        $this->data['id_edit']='';
        //預設數值
        $this->data['data'] = array(
            'id'=>'',
            'tag'=>array(),
            'agreement_quotation_id'=>'',
            'agreement_customer_id'=>'',
            'id_edit'=>'',
            'name' => '',
            'test_link'=>'',
            'drive_link' => '',
            'example_link' => '',
            'finish_link'=>'',
            'content'=>'',
            'cost' => -1,
            'content_admin'=>''

        );
        $this->load->view('/cms/agreement/add/agreement_quotation_add.html',$this->data);
    }

    // 合約報價新增送出
    public function add_check()
    {

        $table_name = 'agreement_quotation_list';
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        $tag="";

        if(isset($post_data['agreement_quotation_tag'])){
            $tag_array=$post_data['agreement_quotation_tag'];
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
            'cost' => (is_numeric($post_data['cost'])&& $post_data['cost']>-1)?$post_data['cost']:-1,
        );
        $unset_data = array('id','id_edit','agreement_quotation_tag','agreement_quotation_id');
        $input_data_all = muki_data_arrange($post_data,$append_data,$unset_data);


        // 新增資料
        $data = array(
            'filed_data' => $input_data_all,
            'cond' => array()
        );

        $res = $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

        $agreement_quotation_id=$res['value'];

        $append_data2 = array(
            'tag'=>$tag,
            'status'=>1,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account'],
            'agreement_quotation_id' =>$agreement_quotation_id,
            'version'=>1,
            'cost' => (is_numeric($post_data['cost'])&& $post_data['cost']>-1)?$post_data['cost']:-1
        );
        $unset_data2 = array('id','id_edit','agreement_quotation_tag');


        $input_data_all2 = muki_data_arrange($post_data,$append_data2,$unset_data2);


        // 新增資料
        $data = array(
            'filed_data' => $input_data_all2,
            'cond' => array()
        );


        //Version Map
        $res = $this->common->command('insert','agreement_quotation_list_version_map',$data,'cms_insert_after',array("{$menu_data['short_name']}_CATEGORY_ADD","新增{$menu_data['short_topic']}"));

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
            'tag'=>array(),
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



        $sql = "SELECT * FROM agreement_quotation_list_version_map AS aqv WHERE  aqv.id =?  ";
        $filter_data[] = $id;
        $result_data = $this->common->select_edit($sql,$filter_data);

        foreach($result_data as $key =>$val){
            $this->data['data'][$key]=$val;
        }

        $tag_array= explode('%&&',$result_data['tag']);
        $this->data['data']['tag']=$tag_array;

        // muki_printr($this->data['data']);exit;


        $this->load->view('/cms/agreement/add/agreement_quotation_add.html',$this->data);
    }

    // 合約報價編輯送出
    public function edit_check()
    {
        $table_name = 'agreement_quotation_list_version_map';
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);



        $version_new = $this->common->get_data_f1('COALESCE(MAX(version),0)+1','agreement_quotation_list_version_map', ' `agreement_quotation_id`= '.$post_data['agreement_quotation_id']);

 
        // muki_printr($post_data);
        // muki_printr($version_new);
        // exit;

        $tag="";
        if(isset($post_data['agreement_quotation_tag'])){
            $tag_array=$post_data['agreement_quotation_tag'];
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
            'cost' =>  (is_numeric($post_data['cost'])&& $post_data['cost']>-1)?$post_data['cost']:-1,
        );
        $unset_data = array('id','agreement_quotation_tag');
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

        // 取得列表資料
    function getListData($data,$sql,$page){

        $filter_data = array();

        // 定義關鍵字搜尋
        if($data["keyword"] != "") {
            $sql.= "AND (acv.name LIKE ? 
                    OR acv.tag LIKE ?  
                    OR acv.name_en LIKE ?  
                    OR acv.domain  LIKE  ?) ";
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

        $sql.= "ORDER BY aqv.id ";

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
            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$data['uri_first']}/edit/{$value['id']}";

            //頁面分類
            $tag_string=$value['tag'];
            $tag_array=array();
            if($tag_string!=''){
                $tag_array=explode ('%&&',$tag_string);
            }
            $value['tag']=$tag_array;
         
            $value['version_list']="/{$data['uri_first']}/version_list/{$value['agreement_quotation_id']}";
            $value['max_version']=$this->common->get_data_f1('MAX(version)','agreement_quotation_list_version_map', ' `agreement_quotation_id` ='.$value['agreement_quotation_id']);

            $data['table_list'][$key] = $value;
        }
        return $data;
    }

}
