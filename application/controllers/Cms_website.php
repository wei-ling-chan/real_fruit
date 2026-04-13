<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_website extends CMS_Controller
{
	public function __construct() {
		parent::__construct();

		// 驗證是否有登入
		$this->is_login('cms/login');
	}

//報表設定-----------------------------------------------------------------------------------------------------------

    public function cms_google_report()
    {
        $_SESSION['left_list_main_class'] = 'cms_agreement';
        $_SESSION['left_list_sub_class'] = 'cms_google_report';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
        **/
        $this->data['own_pages_title'] = $menu_topic;
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $this->load->view("/cms/website/cms_google_report.html",$this->data);
    }

    public function cms_report()
    {
        $_SESSION['left_list_main_class'] = 'cms_agreement';
        $_SESSION['left_list_sub_class'] = 'cms_report';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
        **/
        $this->data['own_pages_title'] = $menu_topic;
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取出業務人員

        // 定義搜尋陣列
        // $search_data = array('sales_id' => '');
        // $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        $this->data['form_list']['sales_id']= isset($post_data['sales_id'])? $post_data['sales_id']: '';

        $report_data= array();
        $report_day= array(7,14,30,90);
        $report_table= array('inquire_list'=> 'inquire_date',
        // 'quotations'=> 'order_date',
        // 'manufactures'=> 'create_time',
        'member_list' => 'create_time',
        'connection_list'=> 'connection_date');
        $filter_data= array();
        foreach($report_table as $table=> $column)
        {
            foreach($report_day as $day)
            {
                $sql= "SELECT * FROM {$table} WHERE (DATEDIFF({$column},NOW())<=0 AND DATEDIFF({$column},NOW())>- ?) ";
                $filter_data = array();                
                $filter_data[]= $day;
                // if(isset($post_data['sales_id']) AND $post_data['sales_id']!=''){
                //     $sql.= " AND sales_id= ?";
                //     $filter_data[]= $post_data['sales_id'];
                // }

                $res= $this->common->get_data($sql, $filter_data, "MULTIPLE");
                $res= $res['result_data'];
                $report_data[$table][$day]= $res;
            }
        }
        $this->data['report_data']= $report_data;
        
        foreach($report_day as $day)
        {
            //===================== 取得 詢價處理狀態 ==================================================            
            $sql= "SELECT inquire_status FROM inquire_list    
                    WHERE DATEDIFF(inquire_date,NOW())<=0 AND DATEDIFF(inquire_date,NOW())>- ?";

            $filter_data = array();                
            $filter_data[]= $day;
            // if(isset($post_data['sales_id']) AND $post_data['sales_id']!=''){
            //     $sql.= " AND sales_id= ?";
            //     $filter_data[]= $post_data['sales_id'];
            // }

            $res= $this->common->get_data($sql, $filter_data, "MULTIPLE");
            $res= $res['result_data'];

            $product_arr= array();

            $solved= 0; $pending= 0;
            foreach($res as $val){
                if($val['inquire_status']==1){
                    $solved++;
                }else{
                    $pending++;
                }
            }
            $this->data['report_detail']['inquire'][$day]['solved']= $solved;
            $this->data['report_detail']['inquire'][$day]['pending']= $pending;  

            //===================== 取得 詢價單主要產品 ==================================================
            $sql= "SELECT inq_p.product_id, count(*) as count, product.product_name, SUM(inq_p.amount) as product_amount 
                    from inquire_product AS inq_p 
                        LEFT JOIN inquire_list AS inq_l ON inq_l.id= inq_p.inquire_id 
                        LEFT JOIN product_list AS product ON inq_p.product_id= product.id 
                    WHERE DATEDIFF(inquire_date,NOW())<=0 AND DATEDIFF(inquire_date,NOW())>- ? ";
            
            $filter_data = array();                
            $filter_data[]= $day; 

            $sql.= " group by inq_p.product_id order by count desc limit 1";

            $res= $this->common->get_data($sql, $filter_data, "SINGLE");
            $res= $res['result_data'];
            $this->data['report_detail']['inquire'][$day]['most_product']= isset($res['product_name'])?$res['product_name']:" 尚無詢價 ";
            $this->data['report_detail']['inquire'][$day]['product_amount']= isset($res['product_amount'])?$res['product_amount']:0;              

            //===================== 取得 聯絡處理狀態 ==================================================            
            $sql= "SELECT inquire_status, connection_date FROM connection_list 
                    WHERE DATEDIFF(connection_date,NOW())<=0 AND DATEDIFF(connection_date,NOW())>- ?";

            $filter_data = array();                
            $filter_data[]= $day; 
                                
            $res= $this->common->get_data($sql, $filter_data, "MULTIPLE");
            $res= $res['result_data'];
        
            $solved= 0; $pending= 0; 
            foreach($res as $val){
                if($val['inquire_status']==1){
                    $solved++;
                }else{
                    $pending++;
                }
                if((!isset($oldest_pending) OR $oldest_pending>$val['connection_date']) AND $val['inquire_status']==0){
                    $oldest_pending= $val['connection_date'];
                } 

                if((!isset($latest_pending) OR $latest_pending<$val['connection_date']) AND $val['inquire_status']==0){
                    $latest_pending= $val['connection_date'];
                } 
            }
            if($pending==0){
                $oldest_pending= "期間內無未回覆訊息";
                $latest_pending= "期間內無未回覆訊息";
            }  
            $this->data['report_detail']['connection'][$day]['solved']= $solved;
            $this->data['report_detail']['connection'][$day]['pending']= $pending; 
            $this->data['report_detail']['connection'][$day]['oldest_pending']= $oldest_pending;
            $this->data['report_detail']['connection'][$day]['latest_pending']= $latest_pending;         
        }
        // exit;
        $this->load->view("/cms/website/cms_report.html",$this->data);
    }

//LOGO設定-----------------------------------------------------------------------------------------------------------

	public function logo_set()
	{
		$_SESSION['left_list_main_class'] = 'cms_website';
		$_SESSION['left_list_sub_class'] = 'logo_set';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 顯示資料
		$this->data['logo'] = $this->common->get_data_f1('content','system_conf',"code = 'LOGO'");
		// $this->data['logo'] = ($this->data['logo'] != '') ? "/assets/uploads/logo/{$this->data['logo']}" : '';

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

		/**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = $menu_topic;
		$this->data["check_pages_url"] = "/{$this->data['uri_first']}/logo_set_check";

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		$this->load->view("/cms/website/logo_set.html",$this->data);
	}

	public function logo_set_check()
	{
		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		// 定義圖片資料
		// $logo = $this->common->get_data_f1('content','system_conf',"code = 'LOGO'");
		// $logo = ($logo != '') ? "assets/uploads/logo/{$logo}" : '';

		// // 記錄上傳資料
		// $files_elem_name = 'logo';							// 上傳元素名稱
		// $files_tmp_name = $_FILES["logo"]["tmp_name"];		// 上傳檔案暫存檔名

		// /** 定義上傳設定
		//  * upload_path: 上傳路徑
		//  * file_name: 定義檔案名稱
		//  * allowed_types: 允許上傳檔類型
		//  * max_size: 檔案大小限制
		//  *
		// **/
		// $upload_config = array(
		// 	'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}",
		// 	'file_name' => 'logo_'.date("YmdHis".rand(1,999999)),
		// 	'allowed_types' => 'jpg|jpeg|png',
		// 	'max_size' => '102400000'
		// );

        // // 處理檔案上傳
        // $result_data =  muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$logo,'1');

        // 修改資料
        $data = array(
			'filed_data' => array(
				"content" =>  $post_data['logo']
			),
			'cond' => array(
				'code' => 'LOGO'
			)
		);

		$this->common->command('update','system_conf',$data,'cms_update_after',array("{$menu_data['short_name']}","{$menu_data['short_topic']}"));

		redirect($_SESSION['go_back_page']['url']);
	}

//頁面設定-----------------------------------------------------------------------------------------------------------

    public function page_set()
    {
		$_SESSION['left_list_main_class'] = 'cms_website';
		$_SESSION['left_list_sub_class'] = 'page_set';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = $menu_topic;
        $this->data["check_pages_url"] = "/{$this->data['uri_first']}/page_set_check";

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 定義頁面分類名稱
        $this->data['page_type_label'] = $this->data['_phrase']['page_type_label'];                          

        // 將前台urls資料轉換為樹形結構        
        $this->data['page_data'] = $this->website_model->buildTreeByLevel($this->data['front_page_urls']);
        // muki_printr($this->data['page_data']);exit;

        $this->load->view("/cms/website/page_set.html",$this->data);
    }

    public function page_set_check()
    {
		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 1. 將所有頁面的 is_public 設為 0
        $this->db->set('is_public', 0);
        $this->db->update('pages'); // 更新整個表

        // 2. 如果有傳遞的 page_id，將對應的頁面設為 is_public = 1
        // 初始化需要設為公開的頁面 ID 陣列
        $public_page_ids = [];
        // 如果有傳遞的 page_id，加入到公開頁面 ID 陣列
        if (!empty($post_data['page_id'])) {
            $public_page_ids = array_merge($public_page_ids, $post_data['page_id']);
        }

        // 如果有傳遞的 always_public_id，加入到公開頁面 ID 陣列
        if (!empty($post_data['always_public_id'])) {
            $public_page_ids = array_merge($public_page_ids, $post_data['always_public_id']);
        }

        if (!empty($public_page_ids)) {
            $this->db->set('is_public', 1);
            $this->db->where_in('id', $public_page_ids); // 使用 WHERE IN 條件
            $this->db->update('pages'); // 更新符合條件的記錄
        }

        // muki_printr($post_data);exit;
        redirect($_SESSION['go_back_page']['url']);
    }
//SEO設定-----------------------------------------------------------------------------------------------------------

	public function seo_set($lang_code='')
	{
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

		$_SESSION['left_list_main_class'] = 'cms_website';
		$_SESSION['left_list_sub_class'] = 'seo_set';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = $menu_topic;
		$this->data["check_pages_url"] = "/{$this->data['uri_first']}/seo_set_check";

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        //取得目前語系資料
        $res = $this->common->get_data('SELECT * FROM web_language WHERE code = ? ', $lang_code,'SINGEL');
        $this->data['current_lang'] = $res['result_data'];

		// 顯示資料
		$sql = "SELECT code, data_type, content FROM system_conf WHERE code = ? AND language_code = ? ";
		$filter_data = array('SEO_DATA', $lang_code);
		$res = $this->common->get_data($sql,$filter_data,'SINGLE');
		if($res['num_rows'] == 1) {
			$result_data = $res['result_data'];

			if($result_data['data_type'] == 'json') {
				$this->data['form_data'] = json_decode($result_data['content'], TRUE);
			} else {
				$this->data['form_data'] = $result_data['content'];
			}
		}

		// $this->data['form_data']['og_image_url']= !empty($this->data['form_data']['og_image'])? 
		// 	"/assets/uploads/ori/{$this->data['form_data']['og_image']}":'';

		$this->load->view("/cms/website/seo_set.html",$this->data);
	}

	public function seo_set_check()
	{
		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array('analysis_code', 'body_content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		// 定義圖片資料
		$res = $this->common->get_data_f1('content','system_conf',"code = 'SEO_DATA' AND language_code = '{$this->data['_default_lang']}'");
		$res = json_decode($res, TRUE);
        $main_data= $res;
		$og_image = $res['og_image'];




		// muki_printr($og_image);exit;
		// $og_image_name = $og_image!='' ? $og_image: '';

		// $og_image_url = ($og_image != '') ? "assets/uploads/ori/{$og_image}" : '';

		// // 記錄上傳資料
		// $files_elem_name = 'og_image';							// 上傳元素名稱
		// $files_tmp_name = isset($_FILES["og_image"]["tmp_name"])? $_FILES["og_image"]["tmp_name"]:'';		// 上傳檔案暫存檔名

		// if($files_tmp_name!='')
		// {
		// 	/** 定義上傳設定
		// 	 * upload_path: 上傳路徑
		// 	 * file_name: 定義檔案名稱
		// 	 * allowed_types: 允許上傳檔類型
		// 	 * max_size: 檔案大小限制
		// 	 *
		// 	**/

		// 	$upload_config = array(
		// 		'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
		// 		'file_name' => 'og_image_'.date("YmdHis".rand(1,999999)),
		// 		'allowed_types' => 'jpg|jpeg|png',
		// 		'max_size' => '102400000'
		// 	);

	    //     // 處理檔案上傳
	    //     $result_data =  muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$og_image_url,'1');
	    //     // 取出上傳檔案名稱
		// 	$og_image_name= $result_data['file_name'];
		// }



        if($post_data['language_code']==$this->data['_default_lang']){
            // 整理輸入資料
            $append_data = array(
                'og_image' => $post_data['og_image'],
                'meta_title' => $post_data['title'],
                'modify_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );
            $unset_data = array();        
            $input_data = muki_data_arrange($post_data, $append_data, $unset_data);

            // 修改資料
            $data = array(
                'filed_data' => array('content' => json_encode($input_data, JSON_UNESCAPED_UNICODE)),
                'cond' => array('code' => 'SEO_DATA', 'language_code'=> $post_data['language_code'])
            );

            $this->common->command('update','system_conf',$data,'cms_update_after',array("{$menu_data['short_name']}","{$menu_data['short_topic']}"));

            // 同步修改其他不須語系區隔的欄位

            //取現有多語系
            $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();   
            foreach($language_code as $code){
                if($code==$this->data['_default_lang']) { continue; }

                $trans_data = $this->common->get_data_f1('content','system_conf',"code = 'SEO_DATA' AND language_code = '{$code}'");
                $trans_data = json_decode($trans_data, TRUE);

                $trans_data['og_image']= $input_data['og_image'];
                $trans_data['analysis_code']= $input_data['analysis_code'];
                $trans_data['body_content']= $input_data['body_content'];
    
                // 修改資料
                $data = array(
                    'filed_data' => array('content' => json_encode($trans_data, JSON_UNESCAPED_UNICODE)),
                    'cond' => array('code' => 'SEO_DATA', 'language_code'=> $code)
                );
                $res= $this->common->command('update','system_conf',$data);

            }

        } else{
            $append_data = array(
                'og_image' => $main_data['og_image'],
                'analysis_code' => $main_data['analysis_code'],
                'body_content' => $main_data['body_content'],

                'meta_title' => $post_data['title'],
                'modify_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );
            $unset_data = array();        
            $trans_data = muki_data_arrange($post_data, $append_data, $unset_data);

            // 修改資料
            $data = array(
                'filed_data' => array('content' => json_encode($trans_data, JSON_UNESCAPED_UNICODE)),
                'cond' => array('code' => 'SEO_DATA', 'language_code'=> $post_data['language_code'])
            );
            $res= $this->common->command('update','system_conf',$data);
        }



		redirect($_SESSION['go_back_page']['url']);
	}

//SEO列表-----------------------------------------------------------------------------------------------------------

	public function seo_list($lang_code='', $page=1)
	{
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        //取得目前語系資料
        $res = $this->common->get_data('SELECT * FROM web_language WHERE code = ? ', $lang_code,'SINGEL');
        $this->data['current_lang'] = $res['result_data'];

		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_website';
		$_SESSION['left_list_sub_class'] = 'seo_list';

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
		 * multiple_del_pages_url : 定義多選刪除連結
		 * ajax_table_name : 定義ajax要處理的資料表名稱
        **/
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$lang_code}";
		$this->data['add_pages_url'] = "/{$this->data['uri_first']}/seo_add/{$lang_code}";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/seo_multiple_del/{$this->data['uri_second']}";
		$this->data['ajax_table_name'] = "seo";

        /**
		 * 定義狀態參數
		 *
		 * status_label : 定義處理狀態名稱
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];                  //定義狀態名稱

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

		// 定義資料庫搜尋
		$sql = "SELECT id, url, name, title, `desc`, status, 
					   IF(modify_time != '0000-00-00 00:00:00', modify_time, create_time) AS modify_time
				FROM seo
				WHERE language_code = ? ";

		$filter_data = array($lang_code);

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND (url like ? OR name like ?) ";
			$keyword_data = array(
				"%{$this->data["keyword"]}%",
				"%{$this->data["keyword"]}%"
			);
			$filter_data = array_merge($filter_data,$keyword_data);
		}

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= "AND status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}
		$sql.= "ORDER BY id ASC ";

		// 定義分頁需要的變數
		$page_variable = array(
			'page' => $page,								//當前頁數
			'base_url' => $this->data['own_pages_url'],		//分頁URL
			'per_page' => 100,								//每頁顯示筆數
			'uri_segment' => 4,								//URI哪一段為頁數
			'num_links' => 3,								//頁碼前後連結頁數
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

			// 定義每筆資料的操作連結
			$value['edit_url'] = "/{$this->data['uri_first']}/seo_edit/{$value['id']}";
			$value['del_url'] = "/{$this->data['uri_first']}/seo_del/{$value['id']}";

			$this->data['table_list'][$key] = $value;
		}
        // muki_printr($this->data['table_list']);exit;

		$this->load->view('/cms/website/seo_list.html',$this->data);
	}

    public function seo_batch_editor($lang_code=''){

        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        //取得目前語系資料
        $res = $this->common->get_data('SELECT * FROM web_language WHERE code = ? ', $lang_code,'SINGEL');
        $this->data['current_lang'] = $res['result_data'];

		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_website';
		$_SESSION['left_list_sub_class'] = 'seo_batch_editor';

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

		/**
         * 定義頁面參數
         *
         * own_pages_url : 定義自身頁面連結
        **/
		$this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}/{$lang_code}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/seo_batch_edit_check";
		$this->data['ajax_table_name'] = "seo";

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();


        // 先取得預設資訊
        $system_conf_data = $this->common->get_system_conf('',$lang_code);
        $seo_data = $system_conf_data['SEO_DATA'];
        $this->data['default_seo'] = $seo_data;
        
        // 取得既有url
        $this->load->model('website_model');
        $all_urls= $this->website_model->get_website_urls();

        // 【修改點 1】多選出 'status' 欄位，這樣我們才知道它是不是被刪除了
        $res = $this->db->select("id, url, status")->from('seo')->where('language_code',$lang_code)->get()->result_array();
                
        $seo_list=[];

        foreach($res as $row){ // 將變數名稱 $url 改為 $row 比較不易混淆
            
            // 情況 A：SEO 表裡的網址，現在的網站列表 ($all_urls) 裡找不到
            // 代表這頁面真的被關閉或刪除了
            if(!isset($all_urls[$row['url']])){
                // 優化：只有當狀態不是 -2 時才執行更新，減少資料庫負擔
                if($row['status'] != '-2'){
                    $this->db->where('id', $row['id'])->update('seo', array('status'=>'-2'));
                }
                continue; // 處理完就換下一筆
            }

            // 情況 B：SEO 表裡的網址，現在的網站列表 ($all_urls) 裡「有找到」
            // 【修改點 2】增加「復活機制」
            // 如果這筆資料之前被標記為刪除 (-2)，現在要把它救回來改為 1
            if($row['status'] == '-2'){
                $this->db->where('id', $row['id'])->update('seo', array(
                    'status' => 1, 
                    'modify_time' => date('Y-m-d H:i:s') // 順便更新修改時間
                ));
            }
            
            // 加入已存在清單，這樣後面的 INSERT 邏輯就會跳過這筆，不會重複新增
            $seo_list[]= $row['url'];
        }        

        foreach($all_urls as $url){
            // 如果既有url前台頁不存在於seo紀錄的url則新增
            if(!in_array($url['page_url'], $seo_list)){

                $input_data = array(
                    'language_code' => $lang_code,
                    'name' => isset($url['name'])? $url['name']: '',
                    'url' => $url['page_url'],
                    'type' => $url['type'],
                    'status' => 1,
                    'create_time' => date('Y-m-d H:i:s'),
                    'modify_time' => date('Y-m-d H:i:s'),
                    'modifier' => $_SESSION['admin_info']['account']
                );
                $data = array(
                    'filed_data' => $input_data,
                    'cond' => array()
                );

                $this->common->command('insert','seo',$data);

            }
        }

        
        // 定義表格資料
        $this->data['table_list'] = array();

        /**
		 * 定義狀態參數
		 *
		 * status_label : 定義處理狀態名稱
		**/
        $this->data['status_label'] = $this->data['_phrase']['status'];                  //定義狀態名稱
        $this->data['page_type_label'] = $this->data['_phrase']['page_type_label'];                  //定義狀態名稱

        // 定義分類資料
        foreach($this->data['page_type_label'] as $key => $val){
            $page_data[$key] = [];
        }

		// 清除搜尋資料
		$this->search_session->clearSearch($this->data['uri_second']);

		// 定義搜尋陣列
		$search_data = array('keyword' => '','status_sel' => '');
		$this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

		// 定義資料庫搜尋
		$sql = "SELECT id, url, name, title, `desc`, status, type, 
					   IF(modify_time != '0000-00-00 00:00:00', modify_time, create_time) AS modify_time
				FROM seo
				WHERE language_code = ? AND status >=0 ";

		$filter_data = array($lang_code);

		// 定義關鍵字搜尋
		if($this->data["keyword"] != "") {
			$sql.= "AND (url like ? OR name like ?) ";
			$keyword_data = array(
				"%{$this->data["keyword"]}%",
				"%{$this->data["keyword"]}%"
			);
			$filter_data = array_merge($filter_data,$keyword_data);
		}

		// 定義狀態搜尋
		if($this->data["status_sel"] != "") {
			$sql.= "AND status = ? ";
			$filter_data[] = $this->data["status_sel"];
		}
		$sql.= "ORDER BY id ASC ";

        $res = $this->common->get_data($sql,$filter_data,'MULTIPLE');
        $res = $res['result_data'];

		// 與資料頁 upsert 寫入一致：依 url 校正 seo.type（舊資料未寫 type 時「產品」標籤會漏列）
		foreach ($res as $k => $row) {
			$correct_type = $this->website_common->seo_page_type_from_canonical_url(isset($row['url']) ? $row['url'] : '');
			$cur_type = isset($row['type']) ? $row['type'] : '';
			if ($cur_type !== $correct_type) {
				$this->db->where('id', (int) $row['id'])->update('seo', array('type' => $correct_type));
				$res[$k]['type'] = $correct_type;
			}
		}

		// 整理資料
        foreach($res as $value){

			// 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

			// 定義每筆資料的操作連結
			$value['edit_url'] = "/{$this->data['uri_first']}/seo_edit/{$value['id']}";

            $page_data['all'][] = $value;
            $page_data[$value['type']][] = $value;
        }
        $this->data['table_list'] = $page_data;

        
		$this->load->view('/cms/website/seo_batch_editor.html',$this->data);
    }

    public function seo_batch_edit_check(){

		// 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        foreach($post_data['id'] as $key => $id){
            // 如果無編輯變更紀錄則跳過
            if($post_data['edited_col'][$key]==0){
                continue;
            }
            $data = array(
                'filed_data' => array(
                    'title' => $post_data['title'][$key],
                    'desc' => $post_data['desc'][$key],
		        	'modify_time' => date('Y-m-d H:i:s'),
                    'modifier' => $_SESSION['admin_info']['account']

                ),
                'cond' => array('id' => $id)
            );
            $res = $this->common->command('update','seo',$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));
        }

		redirect($_SESSION['go_back_page']['url']);
    }

	public function seo_add($lang_code='')
	{
        $this->data['lang_code'] = $lang_code;

		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_website';
		$_SESSION['left_list_sub_class'] = 'seo_list';

		// 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		/**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
		 * check_pages_url : 定義處理頁面連結
        **/
		$this->data['own_pages_title'] = "新增{$menu_topic}";																//定義自身頁面標題
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/seo_add_check";

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		$this->load->view('/cms/website/seo_add.html',$this->data);
	}

	public function seo_add_check()
	{
		$table_name = 'seo';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array('analysis_code', 'body_content');
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		// 強制移除最後1筆記錄
		$this->history_page->removeHistoryDesc();

		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

		// 整理輸入資料
		$append_data = array(
			'status' => isset($post_data['status']) ? $post_data['status'] : 0,
			'create_time' => date('Y-m-d H:i:s'),
			'modifier' => $_SESSION['admin_info']['account']
		);
        $input_data = muki_data_arrange($post_data,$append_data);

		// 新增資料
		$data = array(
			'filed_data' => $input_data,
			'cond' => array()
		);

		$this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));

		redirect($_SESSION['go_back_page']['url']);
	}

	public function seo_edit($id)
	{
		// 定義選單
		$_SESSION['left_list_main_class'] = 'cms_website';
		$_SESSION['left_list_sub_class'] = 'seo_list';

		// 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		/**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
		 * check_pages_url : 定義處理頁面連結
        **/
		$this->data['own_pages_title'] = "修改{$menu_topic}";
		$this->data['check_pages_url'] = "/{$this->data['uri_first']}/seo_edit_check";

		// 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 顯示資料
		$sql = "SELECT * FROM seo WHERE id = ? ";
		$filter_data = array($id);
		$result_data = $this->common->select_edit($sql,$filter_data);
		$this->data['form_list'] = $result_data;

		$this->load->view('/cms/website/seo_edit.html',$this->data);
	}

	public function seo_edit_check()
	{
		$table_name = 'seo';

		// 輸入資料做XSS處理
        $not_xss_clean_data = array('analysis_code', 'body_content');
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

	public function seo_del($id)
	{
		$table_name = 'seo';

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

        foreach ($id as $key => $value) {
			$data = array(
				'filed_data' => array(),
				'cond' => array('id' => $value)
			);


			// 資料刪除
			$this->common->command('delete',$table_name,$data,'cms_delete_after',array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})"));
		}

		redirect($_SESSION['go_back_page']['url']);
	}

	// 多選刪除處理
    public function seo_multiple_del($page_name)
    {
    	// 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->seo_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

//網站資訊-----------------------------------------------------------------------------------------------------------

	public function website_info()
	{
		$_SESSION['left_list_main_class'] = 'cms_website';
		$_SESSION['left_list_sub_class'] = 'website_info';

		// 權限判斷
		auth_check($_SESSION['left_list_sub_class']);

		// 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
        **/
        $this->data['own_pages_title'] = $menu_topic;
		$this->data["check_pages_url"] = "/{$this->data['uri_first']}/website_info_check";

		// 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

		// 顯示資料
		$sql = "SELECT code, data_type, content FROM system_conf WHERE code LIKE 'WEBSITE_INFO'";
		$filter_data = array();
		$res = $this->common->get_data($sql,$filter_data,'SINGEL');
		$result_data = $res['result_data'];

		if($result_data['data_type'] == 'json') {
			$result_data['sys_value_analysis'] = json_decode($result_data['content'], TRUE);
		} else {
			$result_data['sys_value_analysis'] = $result_data['content'];
		}

		// 整理資料
		foreach ($result_data as $key => $value) {
			switch ($key) {
				case 'code':
					$this->data['form_list'][$key] = $value;
					break;

				case 'content':
					if($result_data['data_type'] == 'json') {
						$content_analysis = json_decode($result_data['content'], TRUE);

						foreach ($content_analysis as $analysis_key => $analysis_value) {
							$this->data['form_list'][$analysis_key] = $analysis_value;
						}
					} else {
						$result_data['content'] = $result_data['content'];
					}
					break;
			}
		}

		$this->load->view("/cms/website/website_info.html",$this->data);
	}

	public function website_info_check()
	{
		// 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		// 整理輸入資料
		$code = $post_data['code'];
		$append_data = array(
			'modify_time' => date('Y-m-d H:i:s'),
			'modifier' => $_SESSION['admin_info']['account']
		);
		$unset_data = array('code');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

		// 修改資料
		$data = array(
			'filed_data' => array('content' => json_encode($input_data,JSON_UNESCAPED_UNICODE)),
			'cond' => array('code' => $code)
		);

		$this->common->command('update','system_conf',$data,'cms_update_after',array("{$menu_data['short_name']}_SET","{$menu_data['short_topic']}設定"));

		redirect($_SESSION['go_back_page']['url']);
	}
//keyword設定-----------------------------------------------------------------------------------------------------------
    public function keyword_list($page = 1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class']  = 'keyword_list';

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
        $this->data['add_pages_url']          = "/{$this->data['uri_first']}/keyword_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/keyword_multiple_del/{$this->data['uri_second']}";
        $this->data['category_pages_url'] = "/{$this->data['uri_first']}/keyword_category/";
        $this->data['ajax_table_name']        = "keyword";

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
        $search_data = array('keyword' => '', 'category_sel' => '', 'start_date' => '', 'end_date' => '', 'status_sel' => '');
        $this->data  = $this->search_session->initSearch($search_data, $this->data, $post_data);

        // 定義資料庫搜尋
        $sql = "SELECT id,title, status,sort_id,
                IF(modify_time != '0000-00-00 00:00:00', modify_time, create_time) AS modify_time
                FROM keyword as a
                WHERE a.`status` > -2 ";

        $filter_data = array();

        // 定義關鍵字搜尋
        if ($this->data["keyword"] != "") {
            $sql .= "AND (a.title like ?) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if ($this->data["status_sel"] != "") {
            $sql .= "AND a.status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql .= "ORDER BY a.sort_id ASC ";

        // 定義分頁需要的變數
        $page_variable = array(
            'page'        => $page, //當前頁數
            'base_url'    => $this->data['own_pages_url'], //分頁URL
            'per_page'    => 30, //每頁顯示筆數
            'uri_segment' => 3, //URI哪一段為頁數
            'num_links'   => 3, //頁碼前後連結頁數
        );

        // 取得資料
        $return_data              = $this->common->select_pages($sql, $filter_data, $page_variable);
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

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/keyword_edit/{$value['id']}";
            $value['del_url']  = "/{$this->data['uri_first']}/keyword_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/website/keyword_list.html', $this->data);
    }
    public function keyword_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class'] = 'keyword_list';

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
         **/
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                                //定義自身頁面標題
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/keyword_add_check";

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1', 'keyword');

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $this->load->view('/cms/website/keyword_add.html', $this->data);
    }

    public function keyword_add_check()
    {
        $table_name = 'keyword';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
        if (isset($_POST['content'])) {
            $post_data['content'] = $_POST['content'];
        }
        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];
        // 資料排序
        $sort_radio = $post_data['sort']; // 排序類型
        $sort_value = $post_data['sort_value']; // 排序值
        $sort_id = $this->sort->sort_add_command($table_name, ' status > -2', $sort_radio, $sort_value);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id', 'sort', 'sort_value', 'old_sort');
        $input_data = muki_data_arrange($post_data, $append_data, $unset_data);

        // 新增資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        $this->common->command('insert', $table_name, $data, 'cms_insert_after', array("{$menu_data['short_name']}_ADD", "新增{$menu_data['short_topic']}"));

        redirect($_SESSION['go_back_page']['url']);
    }

    public function keyword_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class'] = 'keyword_list';

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
         **/
        $this->data['own_pages_title'] = "修改{$menu_topic}";
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/keyword_edit_check";

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM keyword WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql, $filter_data);
        $this->data['form_list'] = $result_data;

        $this->load->view('/cms/website/keyword_edit.html', $this->data);
    }

    public function keyword_edit_check()
    {
        $table_name = 'keyword';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
        if (isset($_POST['content'])) {
            $post_data['content'] = $_POST['content'];
        }
        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit_command($table_name, ' status > -2', $sort_radio, $old_sort, $new_sort);

        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id', 'sort', 'old_sort', 'sort_value');
        $input_data = muki_data_arrange($post_data, $append_data, $unset_data);


        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update', $table_name, $data, 'cms_update_after', array("{$menu_data['short_name']}_EDIT", "修改{$menu_data['short_topic']} ID: ({$id})"));

        redirect($_SESSION['go_back_page']['url']);
    }
    public function keyword_del($id)
    {
        $table_name = 'keyword';

        if ($id == '') {
            redirect($_SESSION['go_back_page']['url']);
        }

        // 不是陣列就轉為陣列
        if (!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 取得要刪除的檔案
        $sql         = "SELECT * FROM {$table_name} WHERE id IN ? ";
        $filter_data = array($id);
        $res         = $this->common->get_data($sql, $filter_data);

        foreach ($res['result_data'] as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value['id'])
            );
            // 定義刪除檔案路徑
            $del_file_path = array(
                ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}/{$value['keyword_pic']}",
                ".{$this->data['_upload_path']}/{$this->data['_pic_size_list']['keyword_pic']}/{$value['keyword_pic']}",
            );

            // 資料刪除
            $send_value = array("{$menu_data['short_name']}_DEL", "刪除{$menu_data['short_topic']} ID: ({$value['id']})", '', array(), $del_file_path);
            $this->common->command('delete', $table_name, $data, 'cms_delete_after', $send_value);
        }
        $this->sort->resort_command($table_name, 'status>-2');
        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function keyword_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if ($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->keyword_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }



    //收信管理-----------------------------------------------------------------------------------------------------------

    public function receiving_info()
    {
        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class'] = 'receiving_info';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
         **/
        $this->data['own_pages_title'] = $menu_topic;
        $this->data["check_pages_url"] = "/{$this->data['uri_first']}/receiving_info_check";

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT code, data_type, content FROM system_conf WHERE code LIKE 'RECEIVING_INFO'";
        $filter_data = array();
        $res = $this->common->get_data($sql, $filter_data, 'SINGEL');
        $result_data = $res['result_data'];

        if ($result_data['data_type'] == 'json') {
            $result_data['sys_value_analysis'] = json_decode($result_data['content'], TRUE);
        } else {
            $result_data['sys_value_analysis'] = $result_data['content'];
        }

        // 整理資料
        foreach ($result_data as $key => $value) {
            switch ($key) {
                case 'code':
                    $this->data['form_list'][$key] = $value;
                    break;

                case 'content':
                    if ($result_data['data_type'] == 'json') {
                        $content_analysis = json_decode($result_data['content'], TRUE);

                        foreach ($content_analysis as $analysis_key => $analysis_value) {

                            // 是購物車或是詢價車的輸入欄位則拆分成陣列資料
                            if($analysis_key=='inquiry_car' || $analysis_key=='contact_us_notice'){
                                $analysis_value = empty($analysis_value) ? [] : explode(';', $analysis_value);
                            }                                                             
                            $this->data['form_list'][$analysis_key] = $analysis_value;                    
                        }
                    } else {
                        $result_data['content'] = $result_data['content'];
                    }
                    break;
            }
        }

        $this->load->view("/cms/website/receiving_info.html", $this->data);
    }

    public function receiving_info_check()
    {
        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        foreach($post_data as $key=> $item){
            // 過濾掉空值
            $filtered_item = array_filter($item);
            // 將非空值以';'串接
            $post_data[$key] = implode(';', $filtered_item);
        }

        // 整理輸入資料
        $code = "RECEIVING_INFO";
        $append_data = array(
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('code');
        $input_data = muki_data_arrange($post_data, $append_data, $unset_data);

        // 修改資料
        $data = array(
            'filed_data' => array('content' => json_encode($input_data, JSON_UNESCAPED_UNICODE)),
            'cond' => array('code' => $code)
        );

        $this->common->command('update', 'system_conf', $data, 'cms_update_after', array("{$menu_data['short_name']}_SET", "{$menu_data['short_topic']}設定"));

        redirect($_SESSION['go_back_page']['url']);
    }

    //聯絡資訊管理-----------------------------------------------------------------------------------------------------------

    public function connection_info($lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class'] = 'connection_info';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
         **/
        $this->data['own_pages_title'] = $menu_topic;
        $this->data["check_pages_url"] = "/{$this->data['uri_first']}/connection_info_check";

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $res = $this->common->get_data('SELECT * FROM web_language WHERE code = ? ', $lang_code,'SINGEL');
        $this->data['current_lang'] = $res['result_data'];

        // 顯示資料
        $sql = "SELECT code, data_type, content FROM system_conf WHERE code LIKE 'CONNECTION_INFO' AND language_code = ?";
        $filter_data = array($lang_code);


        $res = $this->common->get_data($sql, $filter_data, 'SINGEL');
        $result_data = $res['result_data'];

        if ($result_data['data_type'] == 'json') {
            $result_data['sys_value_analysis'] = json_decode($result_data['content'], TRUE);
        } else {
            $result_data['sys_value_analysis'] = $result_data['content'];
        }

        // 整理資料
        foreach ($result_data as $key => $value) {
            switch ($key) {
                case 'code':
                    $this->data['form_list'][$key] = $value;
                    break;

                case 'content':
                    if ($result_data['data_type'] == 'json') {
                        $content_analysis = json_decode($result_data['content'], TRUE);

                        foreach ($content_analysis as $analysis_key => $analysis_value) {
                            $this->data['form_list'][$analysis_key] = $analysis_value;
                        }
                    } else {
                        $result_data['content'] = $result_data['content'];
                    }
                    break;
            }
        }
        $this->data['form_list']['lang_code'] = $lang_code;
        $this->load->view("/cms/website/connection_info.html", $this->data);
    }

    public function connection_info_check()
    {
        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 整理輸入資料
        $code = "CONNECTION_INFO";
        $append_data = array(
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('code','lang_code');
        $input_data = muki_data_arrange($post_data, $append_data, $unset_data);

        // 修改資料
        $data = array(
            'filed_data' => array('content' => json_encode($input_data, JSON_UNESCAPED_UNICODE)),
            'cond' => array('code' => $code, 'language_code'=> $post_data['lang_code'])
        );   

        $this->common->command('update', 'system_conf', $data, 'cms_update_after', array("{$menu_data['short_name']}_SET", "{$menu_data['short_topic']}設定"));

        redirect($_SESSION['go_back_page']['url']);
    }

    //上/下選單 導覽列表-----------------------------------------------------------------------------------------------------------

    public function navbar_list($lang_code='', $page=1)
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class'] = 'navbar_list';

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
        $this->data['add_pages_url'] = "/{$this->data['uri_first']}/navbar_add";
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/navbar_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "navbar_list";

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

        $res = $this->common->get_data('SELECT * FROM web_language WHERE code = ? ', $lang_code,'SINGEL');
        $this->data['current_lang'] = $res['result_data'];

        // 清除搜尋資料
        $this->search_session->clearSearch($this->data['uri_second']);

        // 定義搜尋陣列
        $search_data = array('keyword'=>'', 'status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT *
                FROM navbar_list
                WHERE `status` >-2 ";
        $filter_data = array();

        // 定義語系
        if($this->data["_language_count"] >= 1) {
            $sql.= "AND (language_code = ? ) ";
            $filter_data[] = $lang_code;
        }

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (topic LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "ORDER BY sort_id ";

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

            // 定義狀態
            $value['status_class'] = $this->data['_phrase']['status_class'][$value['status']];
            $value['status_str'] = $this->data['status_label'][$value['status']];            

            // 如果有勾選紀錄就將is_check設成1，反之為0
            if (isset($options_record[$value['id']])) {
                $value['is_check'] = 1;
            } else {
                $value['is_check'] = 0;
            }

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/navbar_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/navbar_del/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/navbar_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
            //頁面分類
            $this->data['table_list'][$key]['type_name']= $this->data['_phrase']['navbar_type'][$value['type']];

            $this->data['table_list'][$key]['sub_nav_type_label']= $this->data['_phrase']['sub_nav_type'][$value['sub_nav_type']];
            $this->data['table_list'][$key]['nav_page_type_label']= $this->data['_phrase']['nav_page_type'][$value['nav_page_type']];
        }
// muki_printr($this->data['table_list']);exit;
        $this->load->view('/cms/website/navbar_list.html',$this->data);
    }
    public function navbar_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class'] = 'navbar_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "新增{$menu_topic}";                                                             //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/navbar_add_check';                  //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 取得最大排序
        $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','navbar_list', ' `status` > -2');

        $this->data['form_list'] = array(
            'id' => 0,
            'type' => 'user_defined',
            'nav_page_type' => 'user_defined',
            'sub_nav_type' => 0,
            'root_category_id' => 0,
            'topic' => '',
            'url_link' => '',
            'internal_link' => '',
            'is_open_another' => 0,
            'show_on_foot' => 0,
            'sort_id' => $this->data['max_sort'],
            'status' => 1,
            'modifier' => '',
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );

        // 取得頁面類別
        $this->data['navbar_type'] =  $this->data['_phrase']['navbar_type']; 
        $this->data['sub_nav_type']= $this->data['_phrase']['sub_nav_type'];
        $this->data['nav_page_type']= $this->data['_phrase']['nav_page_type'];
        // muki_printr($this->data['navbar_type'] );exit;

        $this->load->view('/cms/website/navbar_info.html',$this->data);
    }

    public function navbar_add_check()
    {
        $table_name = 'navbar_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

       // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add('navbar_list',$sort_radio,$sort_value);

        //取現有多語系
        $language_code= !empty($this->data['_language_all'])? array_keys($this->data['_language_all']): array();  

        foreach($language_code as $code){
            // 整理輸入資料
            $append_data = array(
                'language_code' => $code,          
                'type' => 'user_defined',
                'sort_id' => $sort_id,
                'is_open_another' => isset($post_data['is_open_another']) ? $post_data['is_open_another'] : 0,
                'status' => isset($post_data['status']) ? $post_data['status'] : 0,
                'create_time' => date('Y-m-d H:i:s'),
                'modifier' => $_SESSION['admin_info']['account']
            );
            $unset_data = array('id','old_sort','sort','sort_value');
            $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

            // 新增資料
            $data = array(
                'filed_data' => $input_data,
                'cond' => array()
            );

            $this->common->command('insert',$table_name,$data,'cms_insert_after',array("{$menu_data['short_name']}_NAVBAR_ADD","新增{$menu_data['short_topic']}"));
        }

        //整理順序
        $this->sort->resort_command($table_name, ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

    public function navbar_edit($id, $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class'] = 'navbar_list';

        //權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['short_topic'];

        // 定義頁面參數
        $this->data['own_pages_title'] = "修改{$menu_topic}";                                                                 //定義自身頁面標題
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/navbar_edit_check';                 //定義處理頁面連結

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        $this->data['status_label'] = $this->data['_phrase']['status'];


        // 顯示資料
        $sql = "SELECT * FROM navbar_list WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['form_list'] = $result_data;

        $this->data['form_list']['status_class'] = $this->data['_phrase']['status_class'][$result_data['status']];
        $this->data['form_list']['status_str'] = $this->data['status_label'][$result_data['status']];

// muki_printr($this->data['form_list']);exit;
        // 取得頁面類別
        $this->data['navbar_type'] =  $this->data['_phrase']['navbar_type'];         
        $this->data['sub_nav_type']= $this->data['_phrase']['sub_nav_type'];
        $this->data['nav_page_type']= $this->data['_phrase']['nav_page_type'];

        $this->load->view('/cms/website/navbar_info.html',$this->data);
    }

    public function navbar_edit_check()
    {
        $table_name = 'navbar_list';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit($table_name,$sort_radio,$old_sort,$new_sort);

        // 整理輸入資料
        $id = $post_data['id'];
        $append_data = array(
            'sort_id' => $sort_id,
            'is_open_another' => isset($post_data['is_open_another']) ? $post_data['is_open_another'] : 0,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','old_sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_NAVBAR_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        $this->sort->resort_command($table_name, ' `status` >-2');

        //整理順序
        redirect($_SESSION['go_back_page']['url']);
    }


    public function navbar_del($id)
    {
        $table_name = 'navbar_list';
        $table_sub_name = 'navbar_list';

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

        foreach ($id as $key => $value) {
            $data = array(
                'filed_data' => array('status'=>'-2'),
                'cond' => array('id' => $value)
            );

            // 資料刪除並重新排序且刪除相應檔案
            $send_value = array("{$menu_data['short_name']}_NAVBAR_DEL","刪除{$menu_data['short_topic']} ID: ({$value})");
            $this->common->command('update',$table_name,$data,'cms_delete_after',$send_value);
        }
        $this->sort->resort_command($table_name, ' `status` >-2');

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function navbar_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->navbar_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }



    //網站主題管理------------------------------------------------------------------------------------------------------

    public function theme_info()
    {
        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class'] = 'theme_info';

        // 權限判斷
        auth_check($_SESSION['left_list_sub_class']);

        // 取得選單名稱
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_topic = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']]['topic'];

        /**
         * 定義頁面參數
         *
         * own_pages_title : 定義自身頁面標題
         * check_pages_url : 定義處理頁面連結
         **/
        $this->data['own_pages_title'] = $menu_topic;
        $this->data["check_pages_url"] = "/{$this->data['uri_first']}/theme_info_check";

        // 定義返回上頁網址
        $this->history_page->clearHistory();
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $menu_topic);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT code, data_type, content FROM system_conf WHERE code = 'THEME_INFO'";
        $filter_data = array();
        $res = $this->common->get_data($sql, $filter_data, 'SINGEL');
        $result_data = $res['result_data'];

        if ($result_data['data_type'] == 'json') {
            $result_data['sys_value_analysis'] = json_decode($result_data['content'], TRUE);
        } else {
            $result_data['sys_value_analysis'] = $result_data['content'];
        }

        // 整理資料
        foreach ($result_data as $key => $value) {
            switch ($key) {
                case 'code':
                    $this->data['form_list'][$key] = $value;
                    break;

                case 'content':
                    if ($result_data['data_type'] == 'json') {
                        $content_analysis = json_decode($result_data['content'], TRUE);

                        foreach ($content_analysis as $analysis_key => $analysis_value) {
                            $this->data['form_list'][$analysis_key] = $analysis_value;
                        }
                    } else {
                        $result_data['content'] = $result_data['content'];
                    }
                    break;
            }
        }

        $this->load->view("/cms/website/theme_info.html", $this->data);
    }

    public function theme_info_check()
    {
        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 整理輸入資料
        $code = "THEME_INFO";
        $append_data = array(
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,   
            'primary_dark' => isset($post_data['primary_dark']) ? $post_data['primary_dark'] : 0,   
            'secondary_dark' => isset($post_data['secondary_dark']) ? $post_data['secondary_dark'] : 0,   
            'info_dark' => isset($post_data['info_dark']) ? $post_data['info_dark'] : 0,                        
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('code');
        $input_data = muki_data_arrange($post_data, $append_data, $unset_data);

        // 修改資料
        $data = array(
            'filed_data' => array('content' => json_encode($input_data, JSON_UNESCAPED_UNICODE)),
            'cond' => array('code' => $code)
        );

        $res=$this->common->command('update', 'system_conf', $data, 'cms_update_after', array("{$menu_data['short_name']}_SET", "{$menu_data['short_topic']}設定"));

        redirect($_SESSION['go_back_page']['url']);
    }




































	//運費地點列表-----------------------------------------------------------------------------------------------------------

    public function freight_location_list($page=1)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class'] = 'freight_location_list';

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
        $this->data['add_pages_url'] = ($_SESSION['admin_info']['competence'] == 1) ? "/{$this->data['uri_first']}/freight_location_add/" : '';
        $this->data['multiple_del_pages_url'] = "/{$this->data['uri_first']}/freight_location_multiple_del/{$this->data['uri_second']}";
        $this->data['ajax_table_name'] = "freight_location";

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
        $search_data = array('keyword' => '','status_sel' => '');
        $this->data = $this->search_session->initSearch($search_data,$this->data,$post_data);

        // 定義資料庫搜尋
        $sql = "SELECT id, topic, sort_id, status, IF(modify_time != '0000-00-00 00:00:00', modify_time, create_time) AS modify_time
                FROM freight_location
                WHERE 1 ";
        $filter_data = array();

        // 定義關鍵字搜尋
        if($this->data["keyword"] != "") {
            $sql.= "AND (topic LIKE ? ) ";
            $filter_data[] = "%{$this->data["keyword"]}%";
        }

        // 定義狀態搜尋
        if($this->data["status_sel"] != "") {
            $sql.= "AND status = ? ";
            $filter_data[] = $this->data["status_sel"];
        }

        $sql.= "ORDER BY sort_id ";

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

            // 定義每筆資料的操作連結
            $value['edit_url'] = "/{$this->data['uri_first']}/freight_location_edit/{$value['id']}";
            $value['del_url'] = "/{$this->data['uri_first']}/freight_location_del/{$value['id']}";

            $this->data['table_list'][$key] = $value;
        }

        $this->load->view('/cms/website/freight_location_list.html',$this->data);
    }

    public function freight_location_add()
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class'] = 'freight_location_list';

        //權限判斷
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
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/freight_location_add_check';

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 公司權限才可進入，反之返回上一頁
        if($_SESSION['admin_info']['competence'] == 1) {
            // 取得麵包屑
            $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

            // 取得最大排序
            $this->data['max_sort'] = $this->common->get_data_f1('ifnull(count(id),0) + 1','freight_location');

            $this->load->view('/cms/website/freight_location_add.html',$this->data);
        } else {
            $_SESSION['SYSTEM_CODE'] = '0';
            $_SESSION['SYSTEM_MESSAGE'] = '違法操作不得使用!';
            $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));     //設定一次性SESSION

            redirect($_SESSION['go_back_page']['url']);
        }
    }

    public function freight_location_add_check()
    {
        $table_name = 'freight_location';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        /**
         * 定義狀態參數
         *
         * temperature_level_label : 定義溫層名稱
        **/
        $temperature_level_label = $this->data['_phrase']['temperature_level'];

        // 資料排序
        $sort_radio = $post_data['sort'];               // 排序類型
        $sort_value = $post_data['sort_value'];         // 排序值
        $sort_id = $this->sort->sort_add('freight_location',$sort_radio,$sort_value);

        // 整理輸入資料
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'create_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id','sort','sort_value');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 新增運費地點資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array()
        );

        // 開啟資料庫交易
        $this->db->trans_start();

        $res = $this->common->command('insert',$table_name,$data);
        $freight_location_id = $res['value'];

        // 取得產品資訊
        $product_info = $this->common->get_system_conf('PRODUCT_INFO');

        // 紀錄溫層是否開啟
        $temperature_level_status = $product_info['temperature_level_status'];

        // 整理運費級距欄位資料
        $freight_class_interval_filed_data = array();
        foreach ($temperature_level_label as $key => $value) {
            // 定義狀態，溫層功能關閉時將冷藏、冷凍的運費級距資料設定為關閉
            $status = 1;
            if($temperature_level_status == 0 AND $key > 1) {
                $status = 0;
            }

            // 第一筆運費
            $freight_class_interval_filed_data[] = array(
                'freight_location_id' => $freight_location_id,
                'temperature_level' => $key,
                'start_achieve_price' => 0,
                'end_achieve_price' => 0,
                'freight' => 0,
                'sort_id' => 1,
                'status' => $status,
                'modifier' => $_SESSION['admin_info']['account'],
                'create_time' => date('Y-m-d H:i:s')
            );

            // 最後一筆運費，為所有運費最大值
            $freight_class_interval_filed_data[] = array(
                'freight_location_id' => $freight_location_id,
                'temperature_level' => $key,
                'start_achieve_price' => 1,
                'end_achieve_price' => 1000000000,
                'freight' => 0,
                'sort_id' => 2,
                'status' => $status,
                'modifier' => $_SESSION['admin_info']['account'],
                'create_time' => date('Y-m-d H:i:s')
            );
        }

        // 新增運費級距資料
        $data = array(
            'filed_data' => $freight_class_interval_filed_data,
            'cond' => array()
        );

        $this->common->command('insert_batch', 'freight_class_interval', $data, 'cms_insert_batch_after',array("{$menu_data['short_name']}_ADD","新增{$menu_data['short_topic']}"));

        // 執行資料庫交易
        $this->db->trans_complete();

        redirect($_SESSION['go_back_page']['url']);
    }

    public function freight_location_edit($id)
    {
        // 定義選單
        $_SESSION['left_list_main_class'] = 'cms_website';
        $_SESSION['left_list_sub_class'] = 'freight_location_list';

        //權限判斷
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
        $this->data['check_pages_url'] = '/'.$this->data['uri_first'].'/freight_location_edit_check';

        // 定義返回上頁網址
        $this->history_page->pushPage('/' . $this->uri->uri_string(), $this->data['own_pages_title']);

        // 取得麵包屑
        $this->data['bread_html'] = $this->history_page->getHistoryToBreadHTML();

        // 顯示資料
        $sql = "SELECT * FROM freight_location WHERE id = ? ";
        $filter_data = array($id);
        $result_data = $this->common->select_edit($sql,$filter_data);
        $this->data['freight_location_data'] = $result_data;

        $this->data['freight_class_interval_data'] = array();
        $sql = "SELECT freight_class_interval.id, freight_class_interval.freight_location_id, freight_class_interval.temperature_level,
                       freight_class_interval.start_achieve_price, freight_class_interval.end_achieve_price,
                       freight_class_interval.freight, freight_class_interval.sort_id, freight_class_interval.status
                FROM freight_location AS freight_location
                    LEFT JOIN freight_class_interval AS freight_class_interval ON freight_location.id = freight_class_interval.freight_location_id
                WHERE freight_location.id = ? AND freight_location.status = 1 AND freight_class_interval.status = 1
                ORDER BY freight_class_interval.temperature_level, freight_class_interval.sort_id ";
        $filter_data = array($id);
        $res = $this->common->get_data($sql, $filter_data);

        if($res['num_rows'] > 0) {
            // 取得產品資訊
            $product_info = $this->common->get_system_conf('PRODUCT_INFO');

            // 紀錄溫層是否開啟
            $temperature_level_status = $product_info['temperature_level_status'];

            foreach ($res['result_data'] as $key => $value) {
                // 整理各金額資料
                $value['start_achieve_price']+= 0;
                $value['end_achieve_price']+= 0;
                $value['freight']+= 0;

                // 紀錄運費級距資料
                if(!isset($this->data['freight_class_interval_data'][$value['temperature_level']])) {
                    // 定義溫層開關時不同的標題名稱
                    if($temperature_level_status == 0) {
                        $topic = '運費列表';
                    } else {
                        $topic = "{$this->data['_phrase']['temperature_level'][$value['temperature_level']]}運費列表";
                    }

                    $this->data['freight_class_interval_data'][$value['temperature_level']] = array(
                        'topic' => $topic,
                        'detail_data' => array()
                    );
                }

                $this->data['freight_class_interval_data'][$value['temperature_level']]['detail_data'][] = $value;

            }
        }

        $this->load->view('/cms/website/freight_location_edit.html',$this->data);
    }

    public function freight_location_edit_check()
    {
        $table_name = 'freight_location';

        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        // 強制移除最後1筆記錄
        $this->history_page->removeHistoryDesc();

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        // 顯示順序處理
        $sort_radio = $post_data['sort'];
        $old_sort = $post_data['old_sort'];
        $new_sort = intval($post_data['sort_value']);
        $sort_id = $this->sort->sort_edit($table_name,$sort_radio,$old_sort,$new_sort);

        // 整理輸入資料
        $id = $post_data['id'];
        $freight_class_interval = $post_data['freight_class_interval'];
        $append_data = array(
            'sort_id' => $sort_id,
            'status' => isset($post_data['status']) ? $post_data['status'] : 0,
            'modify_time' => date('Y-m-d H:i:s'),
            'modifier' => $_SESSION['admin_info']['account']
        );
        $unset_data = array('id', 'sort', 'old_sort', 'sort_value', 'freight_class_interval');
        $input_data = muki_data_arrange($post_data,$append_data,$unset_data);

        // 修改資料
        $data = array(
            'filed_data' => $input_data,
            'cond' => array('id' => $id)
        );

        // 開啟資料庫交易
        $this->db->trans_start();

        $this->common->command('update',$table_name,$data,'cms_update_after',array("{$menu_data['short_name']}_EDIT","修改{$menu_data['short_topic']} ID: ({$id})"));

        if($freight_class_interval) {
            // 定義運費級距欄位資料
            $freight_class_interval_filed_data = array();

            // 定義運費級距刪除ID集合資料
            $freight_class_interval_delete_ids = array();

            foreach ($freight_class_interval as $key => $value) {
                if($value['is_del'] == 1) {
                    // 紀錄要刪除ID
                    $freight_class_interval_delete_ids[] = $value['id'];

                    // 跳過不處理要刪除的資料
                    continue;
                }

                // 將順序重排
                if(!isset($sort_ids[$value['temperature_level']])) {
                    $sort_ids[$value['temperature_level']] = 1;
                }

                // 整理運費級距欄位資料
                $append_data = array(
                    'sort_id' => $sort_ids[$value['temperature_level']]++,
                    'status' => 1,
                    'modifier' => $_SESSION['admin_info']['account']
                );
                $unset_data = array('is_del');
                $freight_class_interval_filed_data[] = muki_data_arrange($value, $append_data, $unset_data);
            }

            // 運費級距刪除ID集合資料有值的話，就將資料刪除
            if($freight_class_interval_delete_ids) {
                foreach ($freight_class_interval_delete_ids as $delete_key => $delete_value) {
                    $data = array(
                        'filed_data' => array(),
                        'cond' => array('id' => $delete_value)
                    );

                    $this->common->command('delete', 'freight_class_interval', $data);
                }
            }

            // 運費級距欄位資料有值的話，就將做資料編輯
            if($freight_class_interval_filed_data) {
                $data = array(
                    'filed_data' => $freight_class_interval_filed_data,
                    'cond' => 'id'
                );

                $this->common->command('insert_on_duplicate_update_batch', 'freight_class_interval', $data);
            }
        }

        // 執行資料庫交易
        $this->db->trans_complete();

        redirect($_SESSION['go_back_page']['url']);
    }

    public function freight_location_del($id)
    {
        $table_name = 'freight_location';

        if($id == ''){
            redirect($_SESSION['go_back_page']['url']);
        }

        // 非公司權限返回上一頁
        if($_SESSION['admin_info']['competence'] == 0) {
            $_SESSION['SYSTEM_CODE'] = '0';
            $_SESSION['SYSTEM_MESSAGE'] = '違法操作不得使用!';
            $this->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));     //設定一次性SESSION

            redirect($_SESSION['go_back_page']['url']);
        }

        // 不是陣列就轉為陣列
        if(!is_array($id)) {
            $id = array($id);
        }

        // 取得選單資料
        $menu_name_list = $this->cms_menu_generate->analysis_data($_SESSION['menu_name_list']);
        $menu_data = $menu_name_list[$_SESSION['left_list_main_class']][$_SESSION['left_list_sub_class']];

        foreach ($id as $key => $value) {
            $data = array(
                'filed_data' => array(),
                'cond' => array('id' => $value)
            );

            // 資料刪除並重新排序
            $send_value = array("{$menu_data['short_name']}_DEL","刪除{$menu_data['short_topic']} ID: ({$value})",'resort',array($table_name));
            $this->common->command('delete',$table_name,$data,'cms_delete_after',$send_value);
        }

        redirect($_SESSION['go_back_page']['url']);
    }

    // 多選刪除處理
    public function freight_location_multiple_del($page_name)
    {
        // 取得勾選選項紀錄
        $options_record = $this->options_record->get_options_data($page_name);

        // 存在要刪除的多選資料，就刪除後將資料清空
        if($options_record) {
            foreach ($options_record as $key => $value) {
                $delete_data[] = $key;
            }

            $this->freight_location_del($delete_data);

            // 清空該頁面勾選選項紀錄
            $this->options_record->revome_options_data($page_name);
        }

        redirect($_SESSION['go_back_page']['url']);
    }


/** ============================= 共用方法 ========================================== */


    /**
     * 檔案上傳
     *
     * @param	int		$upload_files	    上傳檔案資訊
     * @param	string	$type			    檔案類型(pic:圖片、file:檔案)
     * @param	string	$lang_code			語系
     *
     */
    private function _upload_file_process($upload_files=[], $type="pic", $lang_code='')
    {
        $lang_code = empty($lang_code)? $this->data['_default_lang'] : $lang_code;

        if(empty($upload_files)){
            return [];
        }

        $return_data= [];
        if($type=='pic'){

            // 圖檔上傳
            foreach($upload_files as $key => $file){
                $pic_size_pic_detail      = muki_getPicSize($file['pic_size']);

                /** 定義上傳設定
                 * upload_path: 上傳路徑
                 * file_name: 定義檔案名稱
                 * allowed_types: 允許上傳檔類型
                 * max_size: 檔案大小限制
                 **/
                $upload_config = array(
                    'upload_path'   => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}",
                    'file_name'     => (isset($file['filename_prefix'])? $file['filename_prefix'].'_':'') .$file['files_elem_name'].'_'.date("YmdHis" . rand(1, 999999)),
                    'allowed_types' => '*',
                    'max_size'      => '102400000',
                );
                if(isset($file['ori_file']) && $file['ori_file']!=''){
                    $result_data = muki_files_upload($file['files_elem_name'], $file['files_tmp_name'], $upload_config, 
                                    ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}" . $file['ori_file'], 1);
                } else{
                    $result_data = muki_files_upload($file['files_elem_name'], $file['files_tmp_name'], $upload_config);
                }

                // 有上傳圖片才做圖片處理
                if ($result_data != '') {
                    $return_data[$file['files_elem_name']] = $result_data['file_name'];

                    // 判斷縮圖資料夾是否存在，不存在就建立
                    $thumb_dir = "assets/uploads/{$file['upload_folder']}/";
                    $this->load->helper('file');
                    muki_produced_dir($thumb_dir);

                    // 有就刪除舊縮圖
                    if(isset($file['ori_file']) && $file['ori_file']!=''){
                        muki_file_del('./assets/uploads/' . $file['upload_folder'] . '/' . $file['ori_file']);
                    }

                    // 排除不能壓縮的圖檔類型
                    $parts = explode('.', $result_data['file_name']);
                    $file_type = end($parts);

                    // 由於GIF縮圖會有問題, 直接轉存原檔
                    if($file_type=='gif' || $file_type=='webp'){
                        $ori_path = ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['ori']}";
                        $save_path = './assets/uploads/' . $file['upload_folder'];
                        copy("{$ori_path}/{$result_data['file_name']}", "{$save_path}/{$result_data['file_name']}");
                    } else {
                        muki_ImageResize('assets/uploads/ori/' . $result_data['file_name'], $thumb_dir . $result_data['file_name'], $pic_size_pic_detail['width'], $pic_size_pic_detail['height'], 80);
                    }

                } 

            }


        } elseif($type=='file'){

            foreach($upload_files as $key => $file){
                $upload_config = array(
                    'upload_path' => ".{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}",
                    'file_name' => (isset($file['filename_prefix'])? $file['filename_prefix'].'_':'') .$file['files_elem_name'].'_'.date('YmdHis'.rand(1,999999)),
                    'allowed_types' => '*',
                    'max_size' => '102400000'
                );
    
                // 處理檔案上傳
                $product_file_dir = "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['files']}";
    
                $result_data = muki_files_upload($files_elem_name,$files_tmp_name,$upload_config,$product_file_dir,'1');  
    
                // 處理存檔資訊
                $files_name = $_FILES['product_file']["name"]; //檔案原始名稱
                $product_files= $result_data['file_name']; // 上傳後儲存名稱

                $return_data[$file['files_elem_name']] = [
                    'file_name' => $files_name,
                    'product_files' => $product_files
                ];

            }
        } 

        return $return_data;
    }

}
