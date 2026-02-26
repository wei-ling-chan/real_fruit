<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

//公用類別-----------------------------------------------------------------------------------------

class MY_Controller extends CI_Controller {

	protected $data;			// 傳值陣列

	public function __construct()
	{
		parent::__construct();

        // 取得csrf資料
        $csrf_data = muki_get_csrf();

		/**
		 * 定義共用參數
		 *
		 * _csrf : 定義CSRF欄位
         * _csrf_data : 定義CSRF資料
         * _csrf_expire : CSRF有效區間
         * _csrf_deadlime : CSRF過期時間
		 * uri_first : 定義網址第一參數
		 * uri_second : 定義網址第二參數
		 * _phrase : 定義片語集
		**/
		$this->data = array(
			'_csrf' => '/includes/csrf_input.html',
            '_csrf_data' => $csrf_data,
            '_csrf_expire' => $this->config->item('csrf_expire') * 1000,
            '_csrf_deadlime' => (strtotime('now') + $this->config->item('csrf_expire')) * 1000,
			'uri_first' => $this->uri->segment(1),
			'uri_second' => $this->uri->segment(2),
			'_phrase' => $this->config->item('phrase')            
		);
		$this->data['_upload_path'] = $this->data['_phrase']['upload_path'];			// 定義預設上傳路徑
		$this->data['_upload_dir_list'] = $this->data['_phrase']['upload_dir_list'];	// 定義上傳資料夾列表
		$this->data['_pic_size_list'] = $this->data['_phrase']['pic_size_list'];		// 定義圖片尺寸列表
		$this->data['recaptcha_skip'] = $this->is_recaptcha_skipped();                  // 本地 vhost 時 view 不載入 recaptcha

        $this->data['_base_url'] = base_url();                                          // 定義網站Base_url
        $this->data['_resource_base_url'] = "https://resource.ycseo.com.tw";            // 定義網站Resource_base_url


        $servername= explode(".",$_SERVER['SERVER_NAME']);
        foreach($servername as $key => $val){
            if($val=='www'){
                unset($servername[$key]);
            }
        }
        $servername= array_values($servername);
        $server_lang= $servername[0]; 

        // 取得目前有啟用的語系
        $res= $this->db->select("code,name,cms_name")->from("web_language")->where("status",1)->get()->result_array();
        if(isset($res[0])){
            foreach($res as $lang){
                $language_all[$lang['code']]['name']= $lang['name'];
                $language_all[$lang['code']]['cms_name']= $lang['cms_name'];

            }
        } else{
            $language_all['tw']['name']="中文";
            $language_all['tw']['cms_name']="中文";
        }
        $this->data['_language_all']= $language_all;   
        $this->data['_language_count']= count($language_all);   

        // 取得預設的語系
        $res='';
        if($this->common->check_table_column_isset('web_language','is_default')){
            $res= $this->db->select("code")->from("web_language")->where("status",1)->where("is_default",1)->limit(1)->get()->result_array();
        }
        $this->data['_default_lang'] = isset($res[0]['code'])? $res[0]['code']: 'tw';            

        //取得目前的網域語系與主網域域名        
        if(in_array($server_lang, array_keys($language_all))){
            $this->data['_language']= $server_lang;

            unset($servername[0]);            
            $servername= implode(".",$servername);
            $this->data['_servername'] = $servername;   
        } else{
            $this->data['_language']= $this->data['_default_lang'];   

            $servername= implode(".",$servername);
            $this->data['_servername'] = $servername;  
        }
        $uri= str_replace("/","",$_SERVER['REQUEST_URI']);
        $this->data['_uri']= $uri==$servername? '': $_SERVER['REQUEST_URI'];

        //取得封鎖清單
        $res= $this->db->select('email,ip,domain')->from('admin_black_list')->where('status >',0)->get()->result_array();
        if(isset($res[0]) AND $res[0]!=''){
            foreach($res as $key=> $val){
                foreach($val as $col => $data){
                    if($data!=''){
                        $black_list[$col][]=$data;
                    }
                }
            }
        }
        $this->data['black_list']= isset($black_list)? $black_list: '';

        // 開發模式下開啟性能分析，ajax功能例外
	    if (ENVIRONMENT === 'development' AND !preg_match("/ajax/i",$this->data['uri_first'])) {
	        // $this->output->enable_profiler(TRUE);
	    }
        /*$ip_list = array('127.0.0.1','60.249.22.124','60.249.22.155'); //允許的白名單
        $remote_address = $this->input->ip_address();

        //白名單檢查
        $is_open = 0;
        foreach ($ip_list as $key => $value) {
            if($remote_address == $value){
                $is_open = 1;
            }
        }
        if($is_open == 0){
            header('Location: /404');
            exit();
        }*/

		// 取得部分系統功能是否有啟用
		$system_status = $this->common->get_data_f1('content','system_conf',"code = 'SYSTEM_STATUS'");   
		$system_status = json_decode($system_status,TRUE);
        $this->data['system_status'] = isset($system_status)?$system_status: '';

    }


    /**
     * 是否為「略過 reCAPTCHA」的 host（依 phrase 的 captcha_v3_code localvhost 判斷）
     * @return bool
     */
    protected function is_recaptcha_skipped()
    {
        $phrase = $this->config->item('phrase');
        $localvhost = isset($phrase['captcha_v3_code']['localvhost']) ? $phrase['captcha_v3_code']['localvhost'] : '';
        return $localvhost !== '' && $_SERVER['HTTP_HOST'] === $localvhost;
    }
        
    // Telegram Bot通知
    /*
     
    * @param   array       $settings     [chatId(array or string),botToken]
    * @return  array       $message
    */
    protected function sendTelegramMessage($settings, $message) {
        // 檢查必要的設定是否存在且不為空
        if (!isset($settings['chatId']) || empty($settings['chatId']) || 
            !isset($settings['botToken']) || empty($settings['botToken'])) {
            // 組態設定錯誤
            $errorCode = 'TG_CONFIG_ERROR';
            $errorMessage = 'Telegram 的 chatId 或 botToken 未提供。';
            $relatedInfo = "請檢查設定檔案(settings 參數, config['telegram'])，確保所有必需的參數都已正確配置。";
            $this->logError($errorCode, $errorMessage, $relatedInfo);
            
            return;
        }
    
        $chatIds = is_array($settings['chatId']) ? $settings['chatId'] : [$settings['chatId']];
        $botToken = $settings['botToken'];
        $url = "https://api.telegram.org/bot" . $botToken . "/sendMessage";
    
        // 定義一個變數來記錄 API 回應和錯誤
        $responses = [];
        $failedChatIds = [];
        $errorMessages = [];
    
        // 遍歷每個 chatId 並逐一發送
        foreach ($chatIds as $id) {
            $postFields = [
                'chat_id' => $id,
                'text' => $message,
                'parse_mode' => 'HTML'
            ];
    
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
            $output = curl_exec($ch);
            curl_close($ch);
    
            // 檢查 API 回應是否有錯誤
            $responseArray = json_decode($output, true);
            if (isset($responseArray['ok']) && !$responseArray['ok']) {
                $failedChatIds[] = $id;
                $errorMessages[] = "chatId: $id, 錯誤代碼: " . $responseArray['error_code'] . ", 描述: " . $responseArray['description'];
            }
    
            // 將每次的回應存入陣列
            $responses[] = $output;
        }
    
        // 如果有失敗的 chatId，記錄所有錯誤
        if (!empty($failedChatIds)) {
            $errorCode = 'TG_API_ERROR';
            $errorMessage = 'Telegram 的 API CURL執行錯誤發生。';
            $relatedInfo = "錯誤訊息: " . implode('; ', $errorMessages);
            $this->logError($errorCode, $errorMessage, $relatedInfo);
        }
    
        // 返回所有回應
        return $responses;
    }
    

    /* 紀錄錯誤內容
     
    * @param   array       $settings     [chatId(array or string),botToken]
    * @return  array       $message
    */
    protected function logError($errorCode='', $errorMessage='', $relatedInfo='') {

        $count = $this->db->from('error_logs')
        ->where('error_code', $errorCode)
        ->where('notified', 0)
        ->count_all_results();

        if($count > 0){
            // 存在相同未通知的錯誤記錄則跳過
            return;
        } 

        // 新增資料
        $data = array(
            'filed_data' => array(
                'error_code' => $errorCode,
                'error_message' => $errorMessage,
                'related_info' => $relatedInfo,
                'notified' => 0,
                'resolved' => 0,
                'create_time' => date('Y-m-d H:i:s')
            ),
            'cond' => array()
        );

        $res = $this->common->command('insert','error_logs',$data);
        
    }    

}

//ajax類別-----------------------------------------------------------------------------------------

class AJAX_Controller extends MY_Controller {

	public function __construct()
	{
		parent::__construct();

        // 取得csrf資料
        $csrf_data = $this->data['_csrf_data'];

		/**
		 * input_data : 輸入資料做XSS處理
		 * response_data : 定義回應資料
		 *
		**/
		$this->data = array(
			'input_data' => $this->input->post(NULL, TRUE),
			'response_data' => array('result' => 0, 'csrf_data' => $csrf_data)
		);
	}
}

//後台類別-----------------------------------------------------------------------------------------

class CMS_Controller extends MY_Controller {

	public function __construct()
	{
		parent::__construct();

		// 讀取共用model
		$this->load->model('common/cms_common');

		// 讀取搜尋資料紀錄 library
		$config = array('session_var' => 'cms_search_data');
		$this->load->library("search_session",$config);

		// 讀取頁面歷程紀錄 library
		$this->load->library("history_page");
        $this->history_page->initHistory(uri_string());

		// 解析選單資料
		if(isset($_SESSION['menu_list'])) {
			$this->data['_menu_list'] = $this->cms_menu_generate->analysis_data($_SESSION['menu_list']);
		}

        $this->data['_header'] = '/cms/includes/header.html';			    // 定義標頭
        $this->data['_toolbar'] = '/cms/includes/top_toolbar.html';		    // 定義功能列
        $this->data['_topbar'] = '/cms/includes/topbar.html';		        // 登出
        $this->data['_includes'] = '/cms/includes/includes.html';		    // 定義引入功能
        $this->data['_menu'] = '/cms/includes/left_menu.html';			    // 定義選單
        $this->data['_footer'] = '/cms/includes/footer.html';			    // 定義頁尾
        $this->data['_footer_page'] = '/cms/includes/footer_page.html';     // 定義頁尾
        $this->data['_sys_name'] = $this->config->item('sys_name');		    // 定義系統名稱
        $this->data['logo'] = $this->common->get_data_f1('content','system_conf',"code = 'LOGO'");
        $this->data['mobile_logo'] = $this->common->get_data_f1('pic','index_block',"code = 'mobile_logo'");

        // 讀取共用model
        $this->load->model('common/website_common');

        // 頁面權限功能開啟 且 登入到後台後 再進行頁面權限同步
        if(isset($_SESSION['admin_info']['account']) &&
            !empty($this->data['system_status']['page_permission'])){

            // 讀取website_model以取得前台url
            $this->load->model('website_model');
            // 取得既有url
            $all_urls= $this->website_model->get_website_urls();

            // 取得儲存pages紀錄
            $pages_records =$this->db->select("*")->from('pages')->get()->result_array();
            // 指定永遠公開的頁面urls
            $always_public_pages = ['/website/index','/website/cart_list','/contact','/website/privacy_policy'];
            $this->data['always_public_pages'] = $always_public_pages;
            // 同步pages資料表與前台urls
            $page_data = $this->website_model->sync_pages_with_urls($pages_records, $all_urls, $always_public_pages);
            // 同步pages資料表的頁面是否公開狀態
            $this->data['front_page_urls'] = $this->website_model->sync_is_public_status($page_data, true);

        }
        // 取得首頁區塊資料
        $code = array('favicon');
        $get_index_block_res = $this->website_common->get_index_block_data($code);

        // 定義網址列小icon資料
        $this->data['_favicon'] = (isset($get_index_block_res['result_data']['favicon']['pic'])) ?  "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}/{$get_index_block_res['result_data']['favicon']['pic']}" : '';
	}

    public function __destruct(){
        if(isset($_SESSION['CMS_MESSAGE'])){
            if(is_array($_SESSION['CMS_MESSAGE'])){
                $this->alert($_SESSION['CMS_MESSAGE']['message'],$_SESSION['CMS_MESSAGE']['title']);
            } else{
                $this->alert($_SESSION['CMS_MESSAGE']);
            }
        }
    }

	// 驗證是否有登入
	protected function is_login($url="/") {
		if(!isset($_SESSION['admin_info']['account'])){
			redirect($url);
		}
	}

	// 秀出訊息
	protected function alert($message='',$title='')
	{
		if($message != '') {
            echo '<script>';
            // echo "alert('{$message}')";
            echo "Swal.fire('{$title}','{$message}')";
              
            echo '</script>';
            unset($message);       
		}
	}
}

//前台類別-----------------------------------------------------------------------------------------

class WEBSITE_Controller extends MY_Controller {

	public function __construct()
	{
		parent::__construct();

        // 讀取共用model
		$this->load->model('common/website_common');

        // 讀取購物車程式庫
        $this->load->library('shopping/shopping_cart');

        $this->data['_header'] = '/website/includes/header.html';		                         // 定義標頭
        $this->data['_head_setting'] = '/website/includes/head_setting.html';                    // 定義標頭設定
        $this->data['navbar_menu'] = '/website/includes/navbar_menu.html';                      // 選單

        


        $this->data['_banner'] = '/website/includes/banner.html';    
        $this->data['_product_left_menu'] = '/website/includes/product_left_menu.html';          // 定義產品左側選單
        $this->data['_member_left_menu'] = '/website/includes/member_left_menu.html';            // 定義會員左側選單
        $this->data['_cart_step'] = '/website/includes/cart_step.html';                          // 定義購物車步驟
        $this->data['_footer'] = '/website/includes/footer.html';		                         // 定義頁尾
        $this->data['_footer_js'] = '/website/includes/footer_js.html';		                     // 定義JS頁尾
        $this->data['_captcha_name'] = 'website_captcha';                                       // 定義前台驗證碼名稱
        $this->data['_seo_data'] = $this->get_seo_info($this->data['_language']);				                         // 取得SEO資料
        $this->data['_chat'] = '/includes/chat.html';           // 定義聊聊
        $this->data['_question'] = '/website/includes/question.html';           // 定義問卷
        $this->data['footer_logo'] = $this->common->get_data_f1('pic','index_block',"code = 'footer_logo'");
        $this->data['mobile_logo'] = $this->common->get_data_f1('content','system_conf',"code = 'MOBILE_LOGO'");

        //reCAPTCHA驗證
		$this->data['captcha_v3_code'] = $_SERVER['HTTP_HOST']==$this->data['_phrase']['captcha_v3_code']['localvhost']? 
			$this->data['_phrase']['captcha_v3_code']['front_end_local']: $this->data['_phrase']['captcha_v3_code']['front_end'];

        //讀取website model
        $this->load->model('website_model');
        $language= $this->data['_language'];

        switch ($language){
            case "en":
                $this->config->set_item('language', 'english');
                $this->load->language(array('front_page','front_alert'),'english',true);            
                break;

            case "tw":
                $this->config->set_item('language', 'zh-TW');
                $this->load->language(array('front_page','front_alert'),'zh-TW',true);            
                break;
                
            case "zh-cn":
                $this->config->set_item('language', 'zh-CN');
                $this->load->language(array('front_page','front_alert'),'zh-CN',true);            
                break;

            case "jp":
                $this->config->set_item('language', 'ja-JP');
                $this->load->language(array('front_page','front_alert'),'ja-JP',true);            
                break;

            default:
                $this->config->set_item('language', 'zh-TW');
                $this->load->language(array('front_page','front_alert'),'zh-TW',true);
        }

        $this->data['website_alert']= $this->lang->line('website_alert');            
        $this->data['website_page']= $this->lang->line('website_page');            










        //取得主題資訊
        $theme_info = $this->common->get_data_f1('content', 'system_conf', "code = 'THEME_INFO'");
        $result_data = json_decode($theme_info,true);
        if($result_data['status']>0){
            $this->data['theme']= $result_data;
        }
        
        //取得上/下方選單導覽列
        // $this->data['navbar_list'] = $this->website_model->get_navbar_list($language);

        //新版 上/下方選單導覽列
        $navbar_menu_data = $this->generate_navbar_menu(0, $this->data['_language']);
        $nav_data['menu_root'] = $navbar_menu_data;

        // 傳到view
        $this->load->vars($nav_data);
        // muki_printr($this->data['navbar_list']);exit;

        //取得關鍵字
        $search = array();
        $this->data['keyword'] = $this->website_model->get_keyword_data($search);

        //取得所有公司介紹資料
        // $search = array();
        // $this->data['company'] = $this->website_model->get_company_list_data($search,'MULTIPLE',$language);

        // 取得產品分類第一層資料
        $search_data = array(
            'level' => 1
        );
        $res = $this->website_product_model->get_product_category_level($search_data);

        $this->data['product_category1'] = $res['result_data'];
        //取得聯絡資訊
        $connection_info = $this->common->get_data_f1('content', 'system_conf', "code = 'CONNECTION_INFO' AND language_code = ? ", $language);
        $this->data['connection_info'] = json_decode($connection_info,true);

        // 取得首頁區塊資料
        $code = array('web_logo','favicon','footer','youtube','select_type_jp','tech_jp','footer_logo');
        $get_index_block_res = $this->website_common->get_index_block_data($code);

        // muki_printr($get_index_block_res);exit;

        // 定義logo資料
        $this->data['_logo'] = (isset($get_index_block_res['result_data']['web_logo']['pic'])) ? $get_index_block_res['result_data']['web_logo']['pic'] : '';

        // 定義網址列小icon資料
        $this->data['_favicon'] = (isset($get_index_block_res['result_data']['favicon']['pic'])) ?  $get_index_block_res['result_data']['favicon']['pic'] : '';

        // 取得頁尾內容
        $this->data['_footer_content'] = (isset($get_index_block_res['result_data']['footer']['content'])) ?  $get_index_block_res['result_data']['footer']['content'] : '';
        $this->data['_footer_logo'] = (isset($get_index_block_res['result_data']['footer_logo']['pic'])) ? $get_index_block_res['result_data']['footer_logo']['pic'] : '';
        
        // $this->data['_footer_logo'] = (isset($get_index_block_res['result_data']['footer_logo']['pic'])) ? "{$get_index_block_res['result_data']['footer_logo']['pic'] : '';


        // 取得購物車產品
        $res = $this->shopping_cart->get_items();

        // 紀錄購物車數量
        $this->data['_shopping_cart_num'] = $res['num_rows'];

        //定義商品分類圖片路徑
        $this->data['product_category_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_category_pic']}/";

        $this->data['product_picture_src']="{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/";

        //定義商品分類圖片2路徑
        $this->data['product_category2_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_category2_pic']}/";

        // 取得Google地圖評論 
        if(!isset($_SESSION['google_reviews']) || empty($_SESSION['google_reviews'])){
            $this->load->library('google_map_reviews');
            $_SESSION['google_reviews'] = $this->google_map_reviews->get_reviews();
        }
        
        // 取得結構化資料
        $structured_data['LocalBusiness'] = array(
            'address' => isset($this->data['connection_info']['address'])? $this->data['connection_info']['address']: '',
            'name' => isset($this->data['connection_info']['company_name'])? $this->data['connection_info']['company_name']: '',
            "legalName"=> isset($this->data['connection_info']['company_name'])? $this->data['connection_info']['company_name']: '',
            'image'=> isset($this->data['_seo_data']['og_image'])? substr(base_url(),0,-1).$this->data['_seo_data']['og_image']: '',
            "description"=> isset($this->data['_seo_data']['desc'])? $this->data['_seo_data']['desc']: '',
            "telephone"=> isset($this->data['connection_info']['connection_tel'])? $this->data['connection_info']['connection_tel']: '',
            "faxNumber"=> isset($this->data['connection_info']['fax'])? $this->data['connection_info']['fax']: '',
            "email"=> isset($this->data['connection_info']['connection_email'])? $this->data['connection_info']['connection_email']: ''
        );
                
        $structured_data['Organization'] = array(
            "url"=> base_url(),
            "logo"=> substr(base_url(),0,-1).$this->data['_logo']
        );
        $structured_data['BreadcrumbList'] = $this->get_breadcrumb_list();

        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList', $structured_data);           
        $this->data['structured_data']['LocalBusiness'] = $this->website_model->generate_structured_data('LocalBusiness', $structured_data);
        $this->data['structured_data']['Organization'] = $this->website_model->generate_structured_data('Organization', $structured_data);     
  

        // $video_data[] = [
        //     "name"=> "HDMI Extender HE01ERK - Full Operation & Tutorial Video",
        //     "uploadDate"=> "2023-03-08",
        //     "thumbnailUrl"=> "https://www.example.com/daily-workout.jpg",
        //     "description"=> "HE01ERK is a compact HDMI Extender that saves both your space and time. Without the hassle of setup, it allows the extension of the HDMI signal to go easily and smoothly.",
        //     "embedUrl"=> "https://www.youtube.com/embed/gDMdzj4tsGQ"
        // ];
        // $video_data[] = [
        //     "name"=> "HDMI Extender HE01ERK - Full Operation & Tutorial Video",
        //     "uploadDate"=> "2023-03-08",
        //     "thumbnailUrl"=> "https://www.example.com/daily-workout.jpg",
        //     "description"=> "HE01ERK is a compact HDMI Extender that saves both your space and time. Without the hassle of setup, it allows the extension of the HDMI signal to go easily and smoothly.",
        //     "embedUrl"=> "https://www.youtube.com/embed/gDMdzj4tsGQ"
        // ];

        // name,uploadDate,thumbnailUrl,description,embedUrl
        // $this->data['structured_data']['VideoObject'] = $this->website_model->generate_structured_data('VideoObject', $video_data);     


        // 預設用全域結構化, 再由個別頁面另行改寫
        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);
        // muki_printr(phpinfo());
        // exit;

        //如果有開啟會員頁面權限管理才執行
        if (isset($this->data['system_status']['page_permission']) && 
            !empty($this->data['system_status']['page_permission']) && 
            $this->data['system_status']['page_permission']) {

            // 檢查頁面權限
            $this->checkPageAccess();

        }






    }

	public function __destruct()
	{  
		// 存在前台訊息，就跳出訊息視窗顯示
		if(isset($_SESSION['WEBSITE_MESSAGE'])) {
			$this->alert($_SESSION['WEBSITE_MESSAGE']);
		}
	}

	// 驗證是否有登入
	protected function is_login($url="/") {
		if(!isset($_SESSION['member_info'])){
			redirect($url);
		}
	}

	// 秀出訊息
	protected function alert($message='')
	{


		if($message != '') {
            if(isset($_SESSION['WEBSITE_TYPE'])){
                $type= $_SESSION['WEBSITE_TYPE'];
            }else{
                $type = 'succrss';
            }

            
			echo '<script>';
			// echo "swal({type:'{$type}',text:'{$message}'})";
            echo "Swal.fire({type:'{$type}',text:'{$message}'})";
			echo '</script>';


			unset($message);
		}
	}

    // 取得SEO資訊
    private function get_seo_info($lang='')
    {
        // 定義SEO預設資料
        $data = array('title' => '','keyword' => '','desc' => '','og_image'=> '', 'analysis_code' => '','body_content' => '');

        // 取得現在頁面網址
        $uri_string = urldecode($this->uri->uri_string());
        if($uri_string == '') {
            $now_page = '/website/index';
        } else{
            $now_page = '/'.$uri_string;
        }

        // 先取得預設資訊
        $system_conf_data = $this->common->get_system_conf('',$lang);
        $seo_data = $system_conf_data['SEO_DATA'];
        $define_data = array(
            'title' => $seo_data['title'],
            'meta_title'=>$seo_data['title'],            
            'keyword' => $seo_data['keyword'],
            'desc' => $seo_data['desc'],
            'og_image' => $seo_data['og_image'],
            'analysis_code' => $seo_data['analysis_code'],
            'body_content' => $seo_data['body_content']
        );

        // 取得該頁面自訂的SEO資訊，沒有的話就取預設SEO資訊
        $custom_seo_res = $this->website_common->get_custom_seo($now_page,$lang);

        if(!empty($custom_seo_res)) {

            $data = $custom_seo_res;

            $data['title'] = !empty($data['title'])? strip_tags($data['title']): strip_tags($define_data['title']);
            $data['keyword'] = !empty($data['keyword'])? strip_tags($data['keyword']): strip_tags($define_data['keyword']);
            $data['desc'] = !empty($data['desc'])? strip_tags($data['desc']): strip_tags($define_data['desc']);
            $data['og_image'] = $define_data['og_image'];

            // 處理分析代碼、body區塊將代碼累加
            $data['analysis_code'] = $define_data['analysis_code'].$data['analysis_code'];
            $data['body_content'] = $define_data['body_content'].$data['body_content'];

        } else {
            $data = $define_data;
        }
        return $data;
    }

    // $input_data['BreadcrumbList'] = array(
    //     'itemListElement'=> array(
    //         ['position'=> 1,'@id'=> 'https://www.google.com.tw/', 'name'=> '首頁'],
    //         ['position'=> 2, '@id'=> 'https://www.google.com.tw/', 'name'=> '次頁'],
    //     ) 
    // );

    // 取得麵包屑架構, 新版
    private function get_breadcrumb_list(){

        $uri_seg = $this->uri->segment_array();
        // 取lang設定的片語
        $page_phrase = $this->data['website_page'];

        //預設根目錄
        $result_data['itemListElement'][] = array(
            'position'=> 1,
            '@id'=> base_url(), 
            'name'=> $page_phrase['index']['bread_first']
        );

        for($i=1; $i<= count($uri_seg); $i++){

            if($i==1){
                //uri-1
                if($uri_seg[1]=='website'){
                    // 拆分Contriller的版本(新版), Website底下的路徑跳過本層設定
                    continue;                    
                } else{

                    // 是否有預設頁面
                    $has_index = true;
                    $list_page = '/list';

                    switch($uri_seg[1]){
                        case 'about':
                            $pos2_name = isset($page_phrase['about']['bread_second']) ? $page_phrase['about']['bread_second'] : '關於我們';
                            break;
                        case 'contact':
                            $pos2_name = isset($page_phrase['contact_us']['bread_second']) ? $page_phrase['contact_us']['bread_second'] : '聯絡我們';
                            break;
                        case 'product':
                            //不論第2層uri是list/search或detial,第2層都是列表頁
                            $has_index = false;
                            $pos2_name = isset($page_phrase['product_list']['bread_second']) ? $page_phrase['product_list']['bread_second'] : '產品列表';
                            break;
                        case 'support':
                            $pos2_name = isset($page_phrase['tech']['bread_second']) ? $page_phrase['tech']['bread_second'] : '支援';
                            break;
                        case 'article':
                            $pos2_name = isset($page_phrase['article']['bread_second']) ? $page_phrase['article']['bread_second'] : '文章';
                            break;                            
                        case 'news':
                            //不論第2層uri是list或detial,第2層都是列表頁
                            $has_index = false;
                            $pos2_name = isset($page_phrase['news_list']['bread_second']) ? $page_phrase['news_list']['bread_second'] : '最新消息';
                            break;        
                        case 'faq':
                            //不論第2層uri是list或detial,第2層都是列表頁
                            $has_index = false;                            
                            $pos2_name = isset($page_phrase['faq']['bread_second']) ? $page_phrase['faq']['bread_second'] : '常見問題';
                            break;
                    }
                    
                    $pos2_uri= $has_index===true ? base_url().$uri_seg[1] : base_url().$uri_seg[1].$list_page;
                    $result_data['itemListElement'][] = array(
                        'position'=> 2,
                        '@id'=> $pos2_uri, 
                        'name'=> isset($pos2_name)? $pos2_name: ''
                    );   
                }            
            } elseif($i==2){
                //uri-2
                switch($uri_seg[1]){
                    case 'website':
                        if($uri_seg[2]=='cart_list'){
                            $pos2_name = isset($page_phrase[$uri_seg[2]]['bread_second']) ? $page_phrase[$uri_seg[2]]['bread_second'] : '購物車';
                        } elseif($uri_seg[2]=='register'){
                            $pos2_name = isset($page_phrase[$uri_seg[2]]['bread_second']) ? $page_phrase[$uri_seg[2]]['bread_second'] : '註冊';
                        } elseif($uri_seg[2]=='login'){
                            $pos2_name = isset($page_phrase[$uri_seg[2]]['bread_second']) ? $page_phrase[$uri_seg[2]]['bread_second'] : '登錄頁';
                        } elseif($uri_seg[2]=='privacy_policy'){
                            $pos2_name = isset($page_phrase[$uri_seg[2]]['bread_second']) ? $page_phrase[$uri_seg[2]]['bread_second'] : '隱私權聲明';
                        } elseif($uri_seg[2]=='terms_of_use'){
                            $pos2_name = isset($page_phrase[$uri_seg[2]]['bread_second']) ? $page_phrase[$uri_seg[2]]['bread_second'] : '使用條款';
                        } else {
                            // 跳離不做該層麵包屑設定
                            break;
                        }

                        $result_data['itemListElement'][] = array(
                            'position'=> 2,
                            '@id'=> base_url().$uri_seg[1].'/'.$uri_seg[2], 
                            'name'=> $pos2_name
                        );

                        break;
                    case 'about':
                        // 版本相容用, 確保有path_name才使用
                        if(! $this->common->check_table_column_isset('company_list','path_name')){
                            break;
                        } 

                        // 手動設定path_name
                        $res = $this->db->select('company_list_trans.title')->from('company_list')
                        ->join('company_list_trans','company_list.id = company_list_trans.company_id','LEFT')
                        ->where('company_list.path_name',rawurldecode($uri_seg[2]))
                        ->where('language_code',$this->data['_language'])
                        ->get()->result_array();

                        $res= isset($res[0]['title']) ? $res[0]['title']: '';
                        
                        if($res!=''){
                            $result_data['itemListElement'][] = array(
                                'position'=> 3,
                                '@id'=> base_url().$uri_seg[1].'/'.$uri_seg[2], 
                                'name'=> $res
                            ); 
                        }                        
                        break;
                    case 'contact':
                        //公版contact不會有第2層uri
                        break;
                    case 'product':
                        if($uri_seg[2]=='list'){
                            // 跳至下一層
                            break;
                        } elseif($uri_seg[2]=='detailed'){
                            // 跳至下一層
                            break;                            
                        } elseif($uri_seg[2]=='search'){
                            $pos3_name = isset($page_phrase['header']['search']['title']) ? $page_phrase['header']['search']['title'] : '搜尋產品';
                        }

                        $result_data['itemListElement'][] = array(
                            'position'=> 3,
                            '@id'=> base_url().$uri_seg[1].'/'.$uri_seg[2], 
                            'name'=> $pos3_name
                        );                         
                        break;
                    case 'support':
                        // 取技術支援分類頁
                        if($uri_seg[2]=='detailed'){
                            $res = $this->db->select('tech_list.path_name, tech_list_trans.title')->from('tech_block')
                            ->join('tech_list','tech_block.category_id = tech_list.id','LEFT')
                            ->join('tech_list_trans','tech_list.id = tech_list_trans.category_id','LEFT')
                            ->where('tech_block.path_name', rawurldecode($uri_seg[3]))
                            ->where('language_code',$this->data['_language'])
                            ->get()->result_array();     
                                                  
                            if(!isset($res[0]['title']) || !isset($res[0]['path_name'])){
                                break;
                            }
                            $result_data['itemListElement'][] = array(
                                'position'=> 3,
                                '@id'=> base_url().$uri_seg[1].'/resources/'.$res[0]['path_name'], 
                                'name'=> $res[0]['title']
                            ); 
                        }

                        break;
                    case 'news':
                        // 跳至下一層
                        break;
                    case 'faq':
                        // 跳至下一層                  
                        break;                        
                }
            } elseif($i==3){
                //uri-3
                switch($uri_seg[1]){
                    case 'website':
                        //公版不會有第3層uri
                        break;
                    case 'about':
                        //動態定義第三層pathname
                        $res = $this->db->select('company_list_trans.title')->from('company_list')
                        ->join('company_list_trans','company_list.id = company_list_trans.company_id','LEFT')
                        ->where('company_list.path_name',rawurldecode($uri_seg[3]))
                        ->where('language_code',$this->data['_language'])
                        ->get()->result_array();

                        $res= isset($res[0]['title']) ? $res[0]['title']: '';
                        
                        if($res!=''){
                            $result_data['itemListElement'][] = array(
                                'position'=> 3,
                                '@id'=> base_url().$uri_seg[1]."/{$uri_seg[2]}/".$uri_seg[3], 
                                'name'=> $res
                            ); 
                        }

                        break;
                    case 'contact':
                        //公版不會有第3層uri
                        break;
                    case 'product':
                        if($uri_seg[2]=='list'){
                            //有選分類的產品列表
                            $res = $this->db->select('product_category_trans.category_name')->from('product_category')
                            ->join('product_category_trans','product_category.id = product_category_trans.category_id','LEFT')
                            ->where('product_category.path_name', rawurldecode($uri_seg[3]))
                            ->where('language_code',$this->data['_language'])
                            ->get()->result_array();                           
                            
                            $res= isset($res[0]['category_name']) ? $res[0]['category_name']: '';

                            if($res!=''){
                                $result_data['itemListElement'][] = array(
                                    'position'=> 3,
                                    '@id'=> base_url().$uri_seg[1].'/'.$uri_seg[2].'/'.$uri_seg[3], 
                                    'name'=> $res
                                ); 
                            }                            

                        } elseif($uri_seg[2]=='detailed'){
                            $res = $this->db->select('product_list_trans.product_name')->from('product_list')
                            ->join('product_list_trans','product_list.id = product_list_trans.product_id','LEFT')
                            ->where('product_list.path_name', rawurldecode($uri_seg[3]))
                            ->where('language_code',$this->data['_language'])
                            ->get()->result_array();                                                       
                            $res= isset($res[0]['product_name']) ? $res[0]['product_name']: '';
                            if($res!=''){
                                $result_data['itemListElement'][] = array(
                                    'position'=> 3,
                                    '@id'=> base_url().$uri_seg[1].'/'.$uri_seg[2].'/'.$uri_seg[3], 
                                    'name'=> $res
                                ); 
                            }      
                        } 
                                             
                        break;
                    case 'support':

                        if($uri_seg[2]=='resources'){
                            $res = $this->db->select('tech_list_trans.title')->from('tech_list')
                            ->join('tech_list_trans','tech_list.id = tech_list_trans.category_id','LEFT')
                            ->where('tech_list.path_name', rawurldecode($uri_seg[3]))
                            ->where('language_code',$this->data['_language'])
                            ->get()->result_array();                                                       
                            $res= isset($res[0]['title']) ? $res[0]['title']: '';
                            if($res!=''){
                                $result_data['itemListElement'][] = array(
                                    'position'=> 3,
                                    '@id'=> base_url().$uri_seg[1].'/'.$uri_seg[2].'/'.$uri_seg[3], 
                                    'name'=> $res
                                ); 
                            }  
                        } elseif($uri_seg[2]=='detailed'){
                            $res = $this->db->select('tech_block_trans.title')->from('tech_block')
                            ->join('tech_block_trans','tech_block.id = tech_block_trans.tech_id','LEFT')
                            ->where('tech_block.path_name', rawurldecode($uri_seg[3]))
                            ->where('language_code',$this->data['_language'])
                            ->get()->result_array();                                                       
                            $res= isset($res[0]['title']) ? $res[0]['title']: '';
                            if($res!=''){
                                $result_data['itemListElement'][] = array(
                                    'position'=> 4,
                                    '@id'=> base_url().$uri_seg[1].'/'.$uri_seg[2].'/'.$uri_seg[3], 
                                    'name'=> $res
                                ); 
                            }  
                        }

                        break;
                    case 'news':
                        if($uri_seg[2]=='list'){
                            $res = $this->db->select('news_category_trans.category_name')->from('news_category')
                            ->join('news_category_trans','news_category.id = news_category_trans.category_id','LEFT')
                            ->where('news_category.path_name', rawurldecode($uri_seg[3]))
                            ->where('language_code',$this->data['_language'])
                            ->get()->result_array();                                                       
                            $res= isset($res[0]['category_name']) ? $res[0]['category_name']: '';
                            if($res!=''){
                                $result_data['itemListElement'][] = array(
                                    'position'=> 3,
                                    '@id'=> base_url().$uri_seg[1].'/'.$uri_seg[2].'/'.$uri_seg[3], 
                                    'name'=> $res
                                ); 
                            }  
                            break;
                        } elseif($uri_seg[2]=='detailed'){
                            $res = $this->db->select('news_trans.title')->from('news')
                            ->join('news_trans','news.id = news_trans.news_id','LEFT')
                            ->where('news.path_name', rawurldecode($uri_seg[3]))
                            ->where('language_code',$this->data['_language'])
                            ->get()->result_array();                                                       
                            $res= isset($res[0]['title']) ? $res[0]['title']: '';
                            if($res!=''){
                                $result_data['itemListElement'][] = array(
                                    'position'=> 3,
                                    '@id'=> base_url().$uri_seg[1].'/'.$uri_seg[2].'/'.$uri_seg[3], 
                                    'name'=> $res
                                ); 
                            } 
                        } 
                        break;
                    case 'faq':
                        if($uri_seg[2]=='list'){
                            $res = $this->db->select('faq_category_trans.category_name')->from('faq_category')
                            ->join('faq_category_trans','faq_category.id = faq_category_trans.category_id','LEFT')
                            ->where('faq_category.path_name', rawurldecode($uri_seg[3]))
                            ->where('language_code',$this->data['_language'])
                            ->get()->result_array();                                                       
                            $res= isset($res[0]['category_name']) ? $res[0]['category_name']: '';
                            if($res!=''){
                                $result_data['itemListElement'][] = array(
                                    'position'=> 3,
                                    '@id'=> base_url().$uri_seg[1].'/'.$uri_seg[2].'/'.$uri_seg[3], 
                                    'name'=> $res
                                ); 
                            }  
                            break;
                        } elseif($uri_seg[2]=='detailed'){
                            $res = $this->db->select('faq_trans.title')->from('faq')
                            ->join('faq_trans','faq.id = faq_trans.faq_id','LEFT')
                            ->where('faq.path_name', rawurldecode($uri_seg[3]))
                            ->where('language_code',$this->data['_language'])
                            ->get()->result_array();                                                       
                            $res= isset($res[0]['title']) ? $res[0]['title']: '';
                            if($res!=''){
                                $result_data['itemListElement'][] = array(
                                    'position'=> 3,
                                    '@id'=> base_url().$uri_seg[1].'/'.$uri_seg[2].'/'.$uri_seg[3], 
                                    'name'=> $res
                                ); 
                            } 
                        } 
                        break;



                }
            }
        }
        // muki_printr($result_data);
        // exit;
        return $result_data;
    }
    
    private function generate_navbar_menu($parent_id, $language_code='tw') {
        $menu_items = $this->website_model->get_navbar_menu_items($parent_id, $language_code);

        $menu_data = array();

        foreach ($menu_items as $item) {
            $item['submenu'] = $this->generate_navbar_menu($item['id'], $language_code);
            $menu_data[] = $item;
        }

        return $menu_data;
    }

    // 會員頁面權限驗證
    function checkPageAccess() {
    
        // Step 1: 取得權限相關更新資料, 生成版本戳記 (pages/page_permissions資料表更新時間以及會員分類id)
        $pages_last_modify = $this->common->get_data_f1('max(modify_time)','pages');
        $permissions_last_modify = $this->common->get_data_f1('max(modify_time)','page_permissions');
        $members_current_category = (isset($_SESSION['member_info']['id']) && !empty($_SESSION['member_info']['id'])) 
            ? $this->common->get_data_f1('category_id', 'member_list', 'id = ?', $_SESSION['member_info']['id']) 
            : null;
    
        // 將這三個值組合成一個字串
        $version_data = $pages_last_modify . '|' . $permissions_last_modify . '|' . $members_current_category;

        // 生成版本戳記（使用 md5）
        $version_stamp = md5($version_data);
    
        // Step 2: 檢查版本戳記
        if (!isset($_SESSION['page_permissions']) || $_SESSION['page_permissions']['version_stamp'] != $version_stamp) {
            // 版本戳記不符，更新會員頁面權限
            $member_category_id = $_SESSION['member_info']['member_category_id'] ?? '';
            $_SESSION['page_permissions'] = $this->website_model->get_page_permissions($member_category_id);
        }

        
        // Step 3: 判斷是否是權限控管頁
        $current_uri = '/' . uri_string(); // 獲取當前頁面的 URI
        $page_permissions = $_SESSION['page_permissions'];
        $frontend_pages = $this->website_model->get_website_urls(); // 取得前台所有的頁面清單

        // 根據資料庫中的首頁 URI 設置
        if ($current_uri=='/') {
            $current_uri = '/website/index'; 
        }

        if (!isset($frontend_pages[$current_uri])) {
            return true; // 如果當前 URL 不在前台頁面清單中(如部分處理函數的路由等例外路由)，直接放行
        }

        // 檢查是否為公開頁面
        if (isset($page_permissions['is_public'][$current_uri])) {
            return true; // 如果是公開頁面，直接允許訪問
        }

        // 檢查是否為會員可訪問頁面
        if (isset($page_permissions['member_access'][$current_uri])) {
            return true; // 如果會員有權限訪問，直接允許訪問
        }

        // Step 4: 無權限，返回上一頁並顯示提示
        $referrer = $_SERVER['HTTP_REFERER'] ?? site_url(); // 如果沒有 referer，預設為首頁
        $base_url = base_url();
        $current_url = current_url(); // 獲取當前頁面的完整 URL
    
        // 確保 referrer 屬於本站，且不等於當前頁面
        if (strpos($referrer, $base_url) !== 0 || $referrer === $current_url) {
            $referrer = site_url(); // 如果 referrer 無效或等於當前頁面，設為首頁
        }
    
        // 檢查是否多次重定向
        $last_redirect = $this->session->userdata('last_redirect');
        if ($last_redirect === $current_url) {
            // 如果當前頁面是剛剛重定向過來的，直接跳轉到首頁
            $referrer = site_url();
        }
    
        // 設置重定向旗標並跳轉
        $this->session->set_userdata('last_redirect', $referrer); // 記錄重定向的目標頁面

        $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['pages']['no_permission']; 
        $this->session->mark_as_flash('WEBSITE_MESSAGE');

        redirect($referrer);
    }

}
//手機板
class MOBILE_Controller extends MY_Controller {

	public function __construct()
	{
		parent::__construct();

		// 讀取共用model
		$this->load->model('common/website_common');

        $this->data['_header'] = '/mobile/includes/header.html';		// 定義標頭
        $this->data['_footer'] = '/mobile/includes/footer.html';		// 定義頁尾
        $this->data['_footer_js'] = '/mobile/includes/footer_js.html';	// 定義 js
        $this->data['_popup'] = '/mobile/includes/popup.html';		 	// 定義POPUP
        $this->data['_loading'] = '/mobile/includes/loading.html';          // 定義POPUP
        $this->data['csrf'] = muki_get_csrf();							// 啟用CSRF
        $this->data['_chat'] = '/includes/chat.html';           // 定義聊聊
        $this->data['_question'] = '/mobile/includes/question.html';           // 定義問卷

        // 取得首頁區塊資料
        $code = array('logo','favicon','footer');
        $get_index_block_res = $this->website_common->get_index_block_data($code);

        // 定義logo資料
        $this->data['_logo'] = (isset($get_index_block_res['result_data']['logo']['pic'])) ? "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}/{$get_index_block_res['result_data']['logo']['pic']}" : '';

        // 定義網址列小icon資料
        $this->data['_favicon'] = (isset($get_index_block_res['result_data']['favicon']['pic'])) ?  "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}/{$get_index_block_res['result_data']['favicon']['pic']}" : '';

        // 取得頁尾內容
        $this->data['_footer_content'] = (isset($get_index_block_res['result_data']['footer']['content'])) ?  $get_index_block_res['result_data']['footer']['content'] : '';

        //取得推播連結
        if(isset($_SESSION['PUSH_URL'])){
            $this->data['_push_url'] = $_SESSION['PUSH_URL'];
            unset($_SESSION['PUSH_URL']);
        }
	}

    // 取得縣市鄉鎮資料
    protected function get_zip_data()
    {
        $this->load->config('common/twzipcode');
        $twzipcode = $this->config->item('twzipcode');
        $zip       = array();
        $city      = array();
        $area      = array();
        $temp      = array();
        $i         = 0;
        foreach ($twzipcode as $key => $value) {
            $i++;
            $city[] = $key;
            $temp   = array();
            foreach ($value as $key1 => $value1) {
                $temp[] = $key1;
            }
            if ($i == 1) {$area = $temp;}
            $zip[$key] = $temp;
        }
        return array($zip, $city, $area);
    }

}


//手機板
class INDEX_LOADING_Controller extends MY_Controller {

    public function __construct()
    {
        parent::__construct();

        // 讀取共用model
        $this->load->model('common/website_common');

        $this->data['_header'] = '/index_loading/includes/header.html';        // 定義標頭
        $this->data['_footer'] = '/index_loading/includes/footer.html';        // 定義頁尾
        $this->data['_footer_js'] = '/index_loading/includes/footer_js.html';  // 定義 js
        $this->data['_popup'] = '/index_loading/includes/popup.html';          // 定義POPUP
        $this->data['_loading'] = '/index_loading/includes/loading.html';          // 定義POPUP
        $this->data['csrf'] = muki_get_csrf();                          // 啟用CSRF
        $this->data['_chat'] = '/includes/chat.html';           // 定義聊聊
        $this->data['_question'] = '/index_loading/includes/question.html';           // 定義問卷

        // 取得首頁區塊資料
        $code = array('logo','favicon','footer');
        $get_index_block_res = $this->website_common->get_index_block_data($code);

        // 定義logo資料
        $this->data['_logo'] = (isset($get_index_block_res['result_data']['logo']['pic'])) ? "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}/{$get_index_block_res['result_data']['logo']['pic']}" : '';

        // 定義網址列小icon資料
        $this->data['_favicon'] = (isset($get_index_block_res['result_data']['favicon']['pic'])) ?  "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}/{$get_index_block_res['result_data']['favicon']['pic']}" : '';

        // 取得頁尾內容
        $this->data['_footer_content'] = (isset($get_index_block_res['result_data']['footer']['content'])) ?  $get_index_block_res['result_data']['footer']['content'] : '';

        //取得推播連結
        if(isset($_SESSION['PUSH_URL'])){
            $this->data['_push_url'] = $_SESSION['PUSH_URL'];
            unset($_SESSION['PUSH_URL']);
        }
    }


}


//教學文件
class DOCS_Controller extends MY_Controller {

	public function __construct()
	{
		parent::__construct();

		// 讀取共用model
		$this->load->model('common/website_common');

        $this->data['_header'] = '/docs/includes/header.html';		// 定義標頭
        $this->data['_footer'] = '/docs/includes/footer.html';		// 定義頁尾
        $this->data['_aside'] = '/docs/includes/aside.html';        // 定義左側
        $this->data['_footer_js'] = '/docs/includes/footer_js.html';	// 定義 js

        // 取得首頁區塊資料
        $code = array('logo','favicon','footer');
        $get_index_block_res = $this->website_common->get_index_block_data($code);

        // 定義logo資料
        $this->data['_logo'] = (isset($get_index_block_res['result_data']['logo']['pic'])) ? "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}/{$get_index_block_res['result_data']['logo']['pic']}" : '';

        // 定義網址列小icon資料
        $this->data['_favicon'] = (isset($get_index_block_res['result_data']['favicon']['pic'])) ?  "{$this->data['_upload_path']}/{$this->data['_upload_dir_list']['logo']}/{$get_index_block_res['result_data']['favicon']['pic']}" : '';

        // 取得頁尾內容
        $this->data['_footer_content'] = (isset($get_index_block_res['result_data']['footer']['content'])) ?  $get_index_block_res['result_data']['footer']['content'] : '';


        //白名單檢查
        $ip_list = array('127.0.0.1','60.249.22.124','60.249.22.155'); //允許的白名單
        $remote_address = $this->input->ip_address();
        $is_open = 0;
        foreach ($ip_list as $key => $value) {
            if($remote_address == $value){
                $is_open = 1;
            }
        }

        if($is_open == 0){
            header('Location: /404');
            exit();
        }
	}

    // 取得縣市鄉鎮資料
    protected function get_zip_data()
    {
        $this->load->config('common/twzipcode');
        $twzipcode = $this->config->item('twzipcode');
        $zip       = array();
        $city      = array();
        $area      = array();
        $temp      = array();
        $i         = 0;
        foreach ($twzipcode as $key => $value) {
            $i++;
            $city[] = $key;
            $temp   = array();
            foreach ($value as $key1 => $value1) {
                $temp[] = $key1;
            }
            if ($i == 1) {$area = $temp;}
            $zip[$key] = $temp;
        }
        return array($zip, $city, $area);
    }
}
