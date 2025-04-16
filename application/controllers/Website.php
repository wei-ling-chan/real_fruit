<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');


// use yidas\linePay\Client;

class Website extends WEBSITE_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}

        if(isset($this->data['uri_second']) && $this->data['uri_second'] != ''){
            //清除地圖搜尋關鍵字
            if(!strstr($this->data['uri_second'], 'map')){
                unset($_SESSION['MAP_SEARCH']);
            }
        }
        //取得model
        $this->load->model('website_model');
        $this->load->model('website_product_model');
        $this->load->library('auto_message/email_message', array('display_show' => False));
        $this->data['banner_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/";
        $default_banner = $this->website_model->get_banner_list('default',$this->data['_language']);
        $this->data['default_banner'] = isset($default_banner['banner'])?$default_banner:'';

        // 取得SEO
        $sql = "SELECT content FROM system_conf
                WHERE code = 'SEO_DATA' AND language_code = ?";

        $seo = $this->common->get_data($sql, array($this->data['_language']), 'SINGLE');
        $_SESSION['seo_array'] = json_decode($seo['result_data']['content'], TRUE);

	}

    public function sitemap(){
        header("Content-Type: text/xml;charset=utf-8");

        $this->data['product_list_all']= $this->website_model->get_product_list_map();
        $this->data['product_detailed_all']= $this->website_model->get_product_detailed_map();        
        $this->data['news_list_all']= $this->website_model->get_news_list_map();
        $this->data['news_detailed_all']= $this->website_model->get_news_detailed_map();
        $this->data['tech_list_all']= $this->website_model->get_tech_list_map();        

        $this->data['article_list_all']= $this->website_model->get_article_list_map();        
        $this->data['article_detailed_all']= $this->website_model->get_article_detailed_map();        
        $this->data['album_list_all']= $this->website_model->get_album_list_map();        
        $this->data['album_detailed_all']= $this->website_model->get_album_detailed_map();   

        $this->data['video_list_all']= $this->website_model->get_video_list_map();
        $this->data['video_detailed_all']= $this->website_model->get_video_detailed_map();
        
        $this->load->view('website/sitemap.xml',$this->data);
    }

    public function pages($file_name){

        $this->data['file_name']=$file_name;

		$this->load->view('website/file.html',$this->data);
    }
    // public function yello_pages(){
    //     $this->load->view('website/yello_pages.html',$this->data);
    // }

    public function video_seo(){

        
        $this->load->view('website/video_seo.html',$this->data);
    }


// 首頁-----------------------------------------------------------------------------------------------------------

	public function index()
	{
        //橫幅
        $banner = $this->website_model->get_banner_list('home',$this->data['_language']);
        $this->data['banner'] = isset($banner['banner'])?$banner:'';

        $this->data['block_list']=$this->website_model->get_home_block_list($this->data['_language']);

        // muki_printr($this->data['block_list']);

        $this->data['ori_dir'] = './assets/uploads/ori/';

        //定義banner圖片路近
        $this->data['banner_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/";

        //推薦
        //         $recommend_list = $this->website_model->get_recommend_list();
        // // muki_printr($recommend_list);exit;
        //         $this->data['recommend_list'] = $recommend_list;
        //定義推薦圖片路近


        //news
        $news_index = $this->website_model->get_news_index($this->data['_language']);
        $this->data['news_index'] = $news_index['result_data'];

        //company
        $company_index= $this->website_model->get_company_list_data(array('group_code'=>'INDEX'),"SINGLE",$this->data['_language']);
        $this->data['company_index']= $company_index;
        // muki_printr($company_index);exit;


        // $product_index =$this->website_product_model->get_product_data(array('hot'=>1));
        $product_hot = $this->website_product_model->get_product_hot([], $this->data['_language']);

        // $this->data['product_index'] = $product_index['result_data'];
        $this->data['product_hot'] = !empty($product_hot)? $product_hot:'';
        $this->data['product_picture_src']="{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/";

        
        $this->data['uri_second']="home";

        // muki_printr($product_hot);
        // exit;

        // SEO結構化資料
        $structured_data['BreadcrumbList'] = array(
            'itemListElement'=> array(
                ['position'=> 1,'@id'=> base_url(), 'name'=> $this->data['website_page']['index']['bread_first']]
            ) 
        );
        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);
        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);

		$this->load->view('website/index.html',$this->data);
	}


// 購物車/詢價 SESSION紀錄------------------------------------------------------------------------------------------------

// 詢問信列表
    public function cart_list(){

        // muki_printr($_SESSION['buy_array']);exit;
        if(isset($_SESSION['buy_array']) && count($_SESSION['buy_array'])>0) {
            $this->data['product_list']=$_SESSION['buy_array'];
        }else{
            $_SESSION['WEBSITE_TYPE'] = 'danger';
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_list']['no_product'];

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_TYPE');
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/");
        }
        //橫幅
        $banner = $this->website_model->get_banner_list('inquire',$this->data['_language']);
        $this->data['banner'] = isset($banner['banner'])?$banner:'';
        //定義banner圖片路徑
        $this->data['banner_src'] = "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['index_banner_pc']}/";
        //reCAPTCHA驗證
		$this->data['captcha_v3_code'] = $_SERVER['HTTP_HOST']==$this->data['_phrase']['captcha_v3_code']['localvhost']? 
			$this->data['_phrase']['captcha_v3_code']['front_end_local']: $this->data['_phrase']['captcha_v3_code']['front_end'];
        
        // muki_printr($this->data['product_list']);
        // muki_printr($_SESSION['buy_array']);exit;

        // SEO結構化資料
        $structured_data['BreadcrumbList'] = array(
            'itemListElement'=> array(
                ['position'=> 1,'@id'=> base_url(), 'name'=> $this->data['website_page']['index']['bread_first']],
                ['position'=> 2,'@id'=> base_url().'website/cart_list', 'name'=> $this->data['website_page']['cart_list']['bread_second']]
            ) 
        );
        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);
        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);

        $this->load->view('website/cart_list.html',$this->data);
    }

    public function cart_add($product_id, $quantity = 1, $go_cart = 0){

        $table_name="product_list";
        $trans_table="product_list_trans";

        // 商品資訊
        $sql = "SELECT pl_trans.*, pl.*, pl_trans.product_name FROM {$table_name} AS pl
                LEFT JOIN product_list_trans AS pl_trans ON pl.id= pl_trans.product_id AND pl_trans.language_code = ?
                WHERE pl.id = ? ";
        $filed_data= array($this->data['_language'] ,$product_id);
        $_product_list = $this->common->get_data($sql, $filed_data, 'SINGLE');

        $product_list = $_product_list['result_data'];

        //取得預設產品圖片
        $res =$this->db->select('pic')
                ->from('product_picture')
                ->where('product_id',$product_id)                
                ->where('status',1)
                ->where('list_show',1)
                ->order_by('sort_id','ASC')
                ->limit(1)
                ->get()->result_array();
        $default_pic= isset($res[0]['pic'])? $res[0]['pic']: ''; 
        $product_list['default_pic_src']= isset($default_pic)? "{$this->data['_upload_path']}/{$this->data['_pic_size_list']['product_picture_pic']}/{$default_pic}":'';


        // 取得商品類別最大層數
        $max_level= $this->common->get_data_f1('max(level)','product_category_map',"product_id = ? ", $product_id);

        // 取得商品類別ID
        $sql = "SELECT category_id FROM product_category_map
        WHERE product_id = ? AND level = ? " ;
        $filed_data= array($product_id, $max_level);

        $product_category_map = $this->common->get_data($sql, $filed_data, 'SINGLE');
        $category_id = $product_category_map['result_data']['category_id'];

        // 取得商品規格ID(先存入，暫時不知道作用如何)
        $sql = "SELECT id FROM product_spec
        WHERE product_id = ? " ;
        $filed_data= array($product_id);

        $product_spec = $this->common->get_data($sql, $filed_data, 'SINGLE');
        $product_spec_id = 0;
        if($product_spec['result_data']['id'] != ''){
        $product_spec_id = $product_spec['result_data']['id'];
        }
        
        //商品陣列
        if(isset($_SESSION['buy_array'])){
            if(isset($_SESSION['buy_array'][$product_id])){
                // $add = $_SESSION['buy_array'][$product_id]['amount'] + $quantity;
                // $_SESSION['buy_array'][$product_id]['amount'] = $add;

                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_add']['already_added'];
                // $this->data['_language']=='en'?'Product is already in cart.':'已有此商品加入購物車';
                //設定一次性SESSION
                $this->session->mark_as_flash('WEBSITE_MESSAGE');
                redirect($_SERVER['HTTP_REFERER']);

            }else{
                $_SESSION['buy_array'][$product_id]['product_name'] = $product_list['product_name'];
                $_SESSION['buy_array'][$product_id]['product_id'] = $product_id;
                $_SESSION['buy_array'][$product_id]['amount'] = $quantity;
                $_SESSION['buy_array'][$product_id]['price']   = $product_list['price'];
                $_SESSION['buy_array'][$product_id]['category_id']   = $category_id;
                $_SESSION['buy_array'][$product_id]['product_spec_id']   = $product_spec_id;
                $_SESSION['buy_array'][$product_id]['default_pic_src']   =  isset($product_list['default_pic_src'])?$product_list['default_pic_src']:'';                
            }

        }else{
            $_SESSION['buy_array'][$product_id]['product_name'] = $product_list['product_name'];
            $_SESSION['buy_array'][$product_id]['product_id'] = $product_id;
            $_SESSION['buy_array'][$product_id]['amount'] = $quantity;
            $_SESSION['buy_array'][$product_id]['price']   = $product_list['price'];
            $_SESSION['buy_array'][$product_id]['category_id']   = $category_id;
            $_SESSION['buy_array'][$product_id]['product_spec_id']   = $product_spec_id;
            $_SESSION['buy_array'][$product_id]['default_pic_src']   =  isset($product_list['default_pic_src'])?$product_list['default_pic_src']:'';                

        }

        // 陣列排序 
        ksort($_SESSION['buy_array']);
    
        $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_add']['successfully_added'];
        // $this->data['_language']=='en'?'Product successfully added to cart.':'加入購物車成功';

        //設定一次性SESSION
        $this->session->mark_as_flash('WEBSITE_MESSAGE');

        // 直接購買
        if($go_cart){
            redirect("/website_shopping/cart_step1");
        }

        redirect($_SERVER['HTTP_REFERER']);

    }

    public function cart_check()
    {

        //判斷是否重複提交

        if (isset($_COOKIE['formFlag'])) {
            // muki_printr('請勿重複操作');
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_check']['repeat_submit'];
            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');
            // Redirect  page after 3 sec
            // echo "<script type='text/javascript'>setTimeout(function(){ window.location='/website/cart_list'; },3000);</script>";
            redirect("/website/cart_list");

        }else{


            // muki_printr('設定時間內沒有送交過');
            setcookie('formFlag', time(), time() + 100);

            // muki_printr($this->input->post());
            $not_xss_clean_data = array();
            $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
            $url='https://www.google.com/recaptcha/api/siteverify';
	        $secret= $_SERVER['HTTP_HOST']== $this->data['_phrase']['captcha_v3_code']['localvhost']?
				$this->data['_phrase']['captcha_v3_code']['backend_local']: $this->data['_phrase']['captcha_v3_code']['backend']; 

            $response=$post_data['recaptcha_token'];
            $remoteip=$_SERVER['REMOTE_ADDR'];
            // muki_printr($response);
            // muki_printr($remoteip);

            //取得 google 回傳值
            $request=file_get_contents($url.'?secret='.$secret.'&response='.$response);
            $result_data=json_decode($request,true);

            // muki_printr($result_data);

            //google recaptcha result_data格式如下：
            // (
            //     [success] => 1
            //     [challenge_ts] => 2022-04-06T08:31:34Z
            //     [hostname] => www.furuide.com
            //     [score] => 0.9
            //     [action] => verify
            // )

	        if($result_data['success'] && $result_data['score']>0.5 ){
                $this->cart_check_send_mail();
            }else{
                // muki_printr('驗證異常');
                // Redirect  page after 3 sec
                // echo "<script type='text/javascript'>setTimeout(function(){ window.location='/website/cart_list'; },3000);</script>";
    
                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_check']['validation_exception'];
                //設定一次性SESSION
                $this->session->mark_as_flash('WEBSITE_MESSAGE');
                redirect("/website/cart_list");
            }

        }

        exit;

    }
    public function cart_check_send_mail()
    {
        $this->load->library('auto_message/email_message', array('display_show' => False));
        // 輸入資料做XSS處理
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);


        // 阻擋黑名單
        $black_email= isset($this->data['black_list']['email'])? $this->data['black_list']['email']: array();
        $black_ip= isset($this->data['black_list']['ip'])? $this->data['black_list']['ip']: array();
        if(in_array($post_data['email'],$black_email) OR in_array($this->input->ip_address(),$black_ip)){

            $unset_data = array('recaptcha_token','g-recaptcha-response');
            $input_data = muki_data_arrange($post_data,array(),$unset_data);

            $table_name= 'admin_black_list';
            $res= $this->db->select('id,email,ip')->from($table_name)->where('email =',$post_data['email'])->or_where('ip =',$this->input->ip_address())
                    ->order_by('create_time','ASC')->get()->result_array();
            foreach($res as $key => $black){

                if($key==0){
                    // 修改最早建立的
                    $data = array(
                        'filed_data' => array(
                            'email' => $post_data['email'],
                            'ip' => $this->input->ip_address(),
                            'latest_record' => json_encode($input_data,JSON_UNESCAPED_UNICODE),
                            'modify_time' => date('Y-m-d H:i:s'),
                            'modifier' => 'system_auto'
                        ),
                        'cond' => array('id' => $black['id'])
                    );
                    $this->common->command('update', $table_name, $data);
                } elseif($black['email']!='' AND $black['email']!=$post_data['email']){
                    $data = array(
                        'filed_data' => array(
                            'ip' => $this->input->ip_address(),
                            'latest_record' => json_encode($input_data,JSON_UNESCAPED_UNICODE),
                            'modify_time' => date('Y-m-d H:i:s'),
                            'modifier' => 'system_auto'
                        ),
                        'cond' => array('id' => $black['id'])
                    );
                    $this->common->command('update', $table_name, $data);  
                } elseif($black['ip']!='' AND $black['ip']!=$this->input->ip_address()){
                    $data = array(
                        'filed_data' => array(
                            'email' => $post_data['email'],
                            'latest_record' => json_encode($input_data,JSON_UNESCAPED_UNICODE),
                            'modify_time' => date('Y-m-d H:i:s'),
                            'modifier' => 'system_auto'
                        ),
                        'cond' => array('id' => $black['id'])
                    );
                    $this->common->command('update', $table_name, $data);   
                } else { 
                    //刪除重複資料
                    $data = array(
                        'filed_data' => array(),
                        'cond'       => array('id' => $black['id']),
                    );

                    // 資料刪除
                    $this->common->command('delete', $table_name, $data);
                }
            }
            // 黑名單後續不處理, 顯示詢問成功
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_check_send_mail']['inquiry_succeeded'];
            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/");            
        }


        // 產品有效即做事後處理，反之導回購物車第1頁並顯示錯誤訊息

        //會員model
        $this->load->model('website_member_model');
        //找出會員編號，否則建立會員
        $search_data = array(
            'phone' => $post_data['tel'],
            'email' => $post_data['email']
        );
        $res = $this->website_member_model->get_member_data($search_data);

        $member_number = "";
        if ($res['num_rows'] > 0) {
            $member_number = $res['result_data']['member_number'];
        } else {
            //取得目前會員編號最大值
            $max_member_number = $this->common->get_data_f1('max(member_number)', 'member_list');
            $member_number = ($max_member_number == '' ? 1 : $max_member_number + 1);
            //建立會員
            $filed_data = array(
                'review_status' => -1,
                'member_number' => $member_number,
                'member_name' => $post_data['username'],
                'email' => $post_data['email'],
                'phone' => $post_data['tel'],
                'company' => $post_data['company'],
                'status' => 1,
                'modifier' => '前台聯絡我們自動建立會員',
                'create_time' => date('Y-m-d H:i:s')
            );
            // muki_printr('建立會員');
             // muki_printr($filed_data);exit;
            $res = $this->website_member_model->insert_member_data($filed_data);
        }



        // muki_printr($post_data);exit;       
        // 整理詢價商品列表
        foreach($post_data['product_id'] as $key => $product_id){
            $product_inquiry_list[$product_id]= array(
                'product_name' => $post_data['product_name'][$key],
                'product_price' => $post_data['product_price'][$key], //產品原定價
                'product_amount' => $post_data['product_amount'][$key],
                'default_pic_src' =>  substr(base_url(),0,-1).$post_data['default_pic_src'][$key]             
            );
        }

        foreach($product_inquiry_list as $product_id => $product_data){

            $product_auto_quote['table_topic']= "報價清單";

            $amount = $product_data['product_amount'];
            $res= $this->db->select('*')->from('product_auto_quote')->where('product_id', $product_id)->where('status', 1)->get()->result_array();            
            
            $product_auto_quote['table_content'][$product_id]= array(
                'product_name' => $product_data['product_name'],
                'default_pic_src' => $product_data['default_pic_src'],
                'product_amount' => $product_data['product_amount'],
                'inquiry_reply' => "業務人員將與您接洽，感謝您的詢問。"
            );

            if(isset($res[0])){
                $res= $res[0];
                $content= json_decode($res['content'],TRUE);
                //整理報價區間(小到大)
                ksort($content);
                $quote_list= $content;

                // 詢價數量有在報價區間才取出報價單價
                foreach($quote_list as $key => $val){
                    if($amount>$val['min'] AND $amount<= $val['max']){
                        // 提供商品報價
                        $product_auto_quote['table_content'][$product_id]['inquiry_reply']= "您詢問的商品報價單價為".$val['price']."元，感謝您的詢問。";
                    } 
                }
            }        
        }

        // muki_printr($product_auto_quote);

        //寫入洽詢主表
        $filed_data = array(
            'inquiry_item' => '',
            'connection_number' => date("YmdHis" . rand(1, 999)),
            'contact_person_number' => $member_number,
           
            'contact_person_name' => $post_data['username'],
            'contact_person_email' => $post_data['email'],
            'contact_person_phone' => $post_data['tel'],
            'contact_person_fax' => '',
            'company' => $post_data['company'],
            'company_url' => '',
            'content'=> $post_data['content'],
            'subject'=> $post_data['subject'],
            'zip_code' => '',
            'city_name' => '',
            'area_name' => '',
            'addres' => '',
            'trade_id' => '',
            'material' => '',
            'surface_treatment' => '',
            'special_comment' =>'',
            'inquire_date' => date('Y-m-d H:i:s'),
            'inquire_status' => 0,
            'create_time'=>date('Y-m-d H:i:s'),
            'modifier'=>'web',
            'modify_time'=>date('Y-m-d H:i:s')
        );
        $res = $this->website_model->insert_cart_list_data($filed_data);
        $connection_id = $res[0]['value'];
        if(isset($res['failed'])){
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_check_send_mail']['error_occurred'];
        }

        $product_list=array();
        if(isset($_SESSION['buy_array']) && count($_SESSION['buy_array'])>0) {
            $product_list=$_SESSION['buy_array'];
        }

        $send_data=array(
            'name'=>$post_data['username'],
            'email'=>$post_data['email'],
            'company'=>$post_data['company'],            
            'tel'=>$post_data['tel'],
            'create_time'=>date("Y-m-d H:i:s"),
            'subject'=>$post_data['subject'],
            'product_list'=>$product_list,
            'product_auto_quote'=>isset($product_auto_quote)? $product_auto_quote: ''
        );






        $local_url[]='http://www.furuide_hdjew.com/';

        // 寄送mail
        if(in_array(base_url(),$local_url)){
            // 測試環境不發信
        } else{
            $res = $this->email_message->inquiry_notice($send_data, $post_data['content']);  
            // 如果有回傳執行錯誤訊息, 則
            if(!empty($res)){
                $errorCode = 'MAIL_SEND_ERROR';
                $errorMessage = $res;
                $relatedInfo = "系統 SMTP 發信失敗，郵件未成功發送。請檢查 SMTP 設定（位於 application\config\common\config.php）或 Email_message 類別（位於 application\libraries\auto_message\Email_message.php）是否配置正確。";
                $this->logError($errorCode, $errorMessage, $relatedInfo);
            }

        }

        // 統一處理輸入資料，防止telegram訊息結構不被破壞
        $processed_data = [
            'subject' => htmlspecialchars($post_data['subject'], ENT_QUOTES, 'UTF-8'),
            'content' => htmlspecialchars($post_data['content'], ENT_QUOTES, 'UTF-8'),
            'username' => htmlspecialchars($post_data['username'], ENT_QUOTES, 'UTF-8'),
            'company' => htmlspecialchars($post_data['company'], ENT_QUOTES, 'UTF-8'),
            'tel' => htmlspecialchars($post_data['tel'], ENT_QUOTES, 'UTF-8'),
            'email' => htmlspecialchars($post_data['email'], ENT_QUOTES, 'UTF-8'),
        ];

        $telegram_notify = $this->config->item('telegram');
        $sys_name = $this->config->item('sys_name');
        $cms_url = base_url().'cms_inquire/inquire_list_edit/'.$connection_id;

        // 整理詢價商品列表文字訊息
        $product_list_text_format = '';
        foreach($post_data['product_id'] as $key => $product_id){
            $product_list_text_format.= "{$post_data['product_name'][$key]}, "; 
        }

        $notify_message = "
        <b>{$sys_name} 您有新的[詢價]訊息：</b>\n
        信件主旨：{$processed_data['subject']}\n
        信件內容：{$processed_data['content']}\n
        詢價產品：{$product_list_text_format}\n
        \n
        客戶姓名：{$processed_data['username']}\n
        公司名稱：{$processed_data['company']}\n
        聯絡電話：{$processed_data['tel']}\n
        電子信箱：\n 
        {$processed_data['email']}\n   
        \n 
        您可以<a href='{$cms_url}'>進入後台</a>確認訊息。
        ";

        $res = $this->sendTelegramMessage($telegram_notify['contact_form'],$notify_message);



         unset($_SESSION['buy_array']);
        // 黑名單後續不處理, 顯示詢問成功
        $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_check_send_mail']['inquiry_succeeded'];

        //設定一次性SESSION
        $this->session->mark_as_flash('WEBSITE_MESSAGE');

        redirect("/");
    }


// 刪除詢價資料
    public function cart_del($cart_key=0)
    {
        unset($_SESSION['buy_array'][$cart_key]);
        $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_del']['delete_succeeded'];

        $this->session->mark_as_flash('WEBSITE_MESSAGE');     //設定一次性SESSION
        redirect('/website/cart_list');
    }










// 登錄頁-----------------------------------------------------------------------------------------------------------

    public function login()
    {

        $this->data['captcha_v3_code'] = $_SERVER['HTTP_HOST']==$this->data['_phrase']['captcha_v3_code']['localvhost']? 
            $this->data['_phrase']['captcha_v3_code']['front_end_local']: $this->data['_phrase']['captcha_v3_code']['front_end'];
        
        // 讀取會員model
        $this->load->model('website_member_model');

        // 讀取cookie helper
        $this->load->helper('cookie');

        // 讀取驗證碼輸入顯示library
        $this->load->library('captcha_input_show');

        // 初始化驗證碼紀錄值
        $this->captcha_input_show->init_record_value('website_login_captcha_input_num');

        // 檢查驗證碼顯示紀錄值是否有大於等於錯誤最大值
        $this->data['captcha_input_show_res'] = $this->captcha_input_show->check_record_value('website_login_captcha_input_num', 3);

        /**
         * 定義頁面參數
         *
         * check_url : 定義處理頁面連結
         * captcha_url : 定義驗證碼連結
         * forget_password_url : 定義忘記密碼連結
         * register_url : 定義註冊連結
         * facebook_login_url : 定義facebook登入頁面連結
         * line_login_url : 定義line登入頁面連結
        **/
        $this->data['check_url'] = "/{$this->data['uri_first']}/login_check";
        $this->data['captcha_url'] = base_url("{$this->data['uri_first']}/get_captcha");
        // $this->data['forget_password_url'] = "/{$this->data['uri_first']}/forget_password";
        $this->data['forget_password_url'] = "javascript:;";
        $this->data['register_url'] = "/{$this->data['uri_first']}/register";
        // $this->data['facebook_login_url'] = "/website_community/facebook_send";
        // $this->data['line_login_url'] = "/website_community/line_send";
        $this->data['facebook_login_url'] = "javascript:;";
        $this->data['line_login_url'] = "javascript:;";

        // 已登入的話導向會員專區，反之處理登入頁面要顯示的資訊
        if(isset($_SESSION['member_info'])) {
            redirect('/website_member');
        } else {
            // 取得記住帳號資料
            $website_remember = get_cookie('website_remember');

            // 有找到紀錄帳號資料才處理，反之帳號設定空值
            if($website_remember != '') {
                // 取得會員資料
                $search_data = array(
                    'remember_encryption_key' => $website_remember
                );
                $res = $this->website_member_model->get_member_data($search_data, 'SINGLE');

                // 有找到資料就記錄帳號，反之就不記錄
                if($res['num_rows'] == 1) {
                    $member_data = $res['result_data'];

                    $this->data['account'] = $member_data['account'];
                } else {
                    $this->data['account'] = '';
                }
            } else {
                $this->data['account'] = '';
            }

            $this->load->view('website/login.html',$this->data);
        }
    }

    public function login_check()
    {
        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        $recaptcha_v3_validate = $this->recaptcha_v3_check($post_data);

        // 讀取會員model
        $this->load->model('website_member_model');

        // 讀取驗證碼輸入顯示library
        $this->load->library('captcha_input_show');

        // 輸入資料做XSS處理
        $post_data = $this->input->post(NULL, TRUE);

        // 定義驗證碼session名稱
        $captcha_name = $this->data['_captcha_name'];

        // 檢查驗證碼顯示紀錄值是否有大於等於錯誤最大值
        $captcha_input_show_res = $this->captcha_input_show->check_record_value('website_login_captcha_input_num', 3);

        if($captcha_input_show_res AND !isset($_SESSION[$captcha_name])) {
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['login_check']['no_captcha'];
            // $this->data['_language']=='en'?'The verification code you entered does not exist.':'驗證碼不存在，請再次輸入';

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/login");
        }else if($captcha_input_show_res AND $_SESSION[$captcha_name] != $post_data['captcha']) {
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['login_check']['incorrect_captcha'];
            // $this->data['_language']=='en'?'Incorrect verification code, please enter again.':'驗證碼錯誤，請再次輸入';
            
            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/login");
        }else {
            // 取得會員資料
            $search_data = array(
                'account' => $post_data['account']
            );
            $res = $this->website_member_model->get_member_data($search_data, 'SINGLE');

            if($res['num_rows'] == 1) {
                $member_data = $res['result_data'];

                if($member_data['password'] == md5($post_data['password'])) {
                    // 紀錄會員資料
                    $_SESSION['member_info'] = array(
                        'id' => $member_data['id'],
                        'account' => $member_data['account'],
                        'member_name' => $member_data['member_name'],
                        'member_category_id' => $member_data['category_id'],
                        'email' => $member_data['email'],
                        'mobile' => $member_data['mobile']
                    );

                    // 判斷是否有勾選記住帳號
                    if(isset($post_data['remember']) AND $post_data['remember'] == 1) {
                        // 紀錄記住帳號資訊
                        $this->load->helper('cookie');

                        // 加密key公式: md5(會員ID###gap###會員帳號)，###gap###為間隔字串
                        $cookie_value = md5("{$member_data['id']}###gap###{$member_data['account']}");
                        set_cookie('website_remember',$cookie_value, 1209600);
                    }

                    // 寫入驗證碼顯示紀錄值(初始化)
                    $this->captcha_input_show->write_record_value('website_login_captcha_input_num', 'initial');

                    // 存在返回連結，就跳回返回連結，反之回首頁
                    if(isset($_SESSION['back_link'])) {
                        $back_link = $_SESSION['back_link'];
                        unset($_SESSION['back_link']);

                        redirect($back_link);
                    } else {
                        redirect('/');
                    }

                } else {
                    // 寫入驗證碼顯示紀錄值(寫入錯誤次數)
                    $this->captcha_input_show->write_record_value('website_login_captcha_input_num');

                    $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['login_check']['incorrect_password']; 
                    // $this->data['_language']=='en'? 'Incorrect password': '密碼輸入錯誤';
                    //設定一次性SESSION
                    $this->session->mark_as_flash('WEBSITE_MESSAGE');

                    redirect("/{$this->data['uri_first']}/login");
                }
            } else {
                // 寫入驗證碼顯示紀錄值(寫入錯誤次數)
                $this->captcha_input_show->write_record_value('website_login_captcha_input_num');

                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['login_check']['not_exist'];
                // $this->data['_language']=='en'?'The account you entered does not exist.':'輸入的帳號不存在';
                //設定一次性SESSION
                $this->session->mark_as_flash('WEBSITE_MESSAGE');

                redirect("/{$this->data['uri_first']}/login");
            }
        }
    }

    // 登入頁，購物車使用
    public function login_by_cart()
    {
        if($_SERVER['HTTP_REFERER'] == base_url('website_shopping/cart_step2')) {
            $_SESSION['back_link'] = $_SERVER['HTTP_REFERER'];

            redirect("{$this->data['uri_first']}/login");
        } else {
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['login_by_cart']['abnormal_operation'];
            // $this->data['_language']=='en'?'Abnormal operation': '非正常操作';

            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect('/');
        }
    }
    public function logout()
    {
        if(isset($_SESSION['member_info'])) {
            //定義要刪除的SESSION
            $unset_session_item = array('member_info');

            //一次刪除多個SESSION
            $this->session->unset_userdata($unset_session_item);
        }

        redirect("/");
    }

// 註冊頁-----------------------------------------------------------------------------------------------------------

    public function register()
    {

        $this->data['captcha_v3_code'] = $_SERVER['HTTP_HOST']==$this->data['_phrase']['captcha_v3_code']['localvhost']? 
            $this->data['_phrase']['captcha_v3_code']['front_end_local']: $this->data['_phrase']['captcha_v3_code']['front_end'];

        /**
         * 定義頁面參數
         *
         * check_url : 定義處理頁面連結
         * captcha_url : 定義驗證碼連結
         * login_url : 定義登入頁面連結
         * facebook_login_url : 定義facebook登入頁面連結
        **/
        $this->data['check_url'] = "/{$this->data['uri_first']}/register_check";
        $this->data['captcha_url'] = base_url("{$this->data['uri_first']}/get_captcha");
        $this->data['login_url'] = "/{$this->data['uri_first']}/login";

        // 已登入的話導向會員專區
        if(isset($_SESSION['member_info'])) {
            redirect('/website_member');
        } else {
            //  存在暫存註冊資料就紀錄，反之紀錄預設資料
            if(isset($_SESSION['temp_registered_data'])) {
                $this->data['temp_registered_data'] = $_SESSION['temp_registered_data'];
            } else {
                $this->data['temp_registered_data'] = array(
                    'account' => '',
                    'member_name' => '',
                    'birthday_year' => '',
                    'birthday_month' => '',
                    'birthday_day' => '',
                    'phone' => '',
                    'mobile' => '',
                    'email' => ''
                );
            }

            // 取得首頁區塊資料
            $code = array('terms_content');
            $get_index_block_res = $this->website_common->get_index_block_data($code);

            // 取得使用條款內容內容
            // $this->data['terms_content'] = $get_index_block_res['result_data']['terms_content']['content'];

            $this->load->view('website/register.html',$this->data);
        }
    }

    public function register_check()
    {

        $not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

        $recaptcha_v3_validate = $this->recaptcha_v3_check($post_data);

        // 讀取會員model
        $this->load->model('website_member_model');

        // 輸入資料做XSS處理
        $post_data = $this->input->post(NULL,TRUE);

        $_SESSION['temp_register_data'] = array(
            'account' => $post_data['account'],
            'member_name' => $post_data['member_name'],
            'birthday_year' => $post_data['birthday_year'],
            'birthday_month' => $post_data['birthday_month'],
            'birthday_day' => $post_data['birthday_day'],
            'phone' => $post_data['phone'],
            'mobile' => $post_data['mobile'],
            'email' => $post_data['email']
        );

        // 定義驗證碼session名稱
        $captcha_name = $this->data['_captcha_name'];

        if(!isset($_SESSION[$captcha_name])) {
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['register_check']['no_captcha'];
            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/register");
        }else if($_SESSION[$captcha_name] != $post_data['captcha']) {
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['register_check']['incorrect_captcha'];
            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');

            redirect("/{$this->data['uri_first']}/register");
        }else {
            // 檢查會員帳號
            $member_account_repeat = $this->website_member_model->check_member_account($post_data['account']);

            if(!$member_account_repeat) {
                // 整理要寫入的會員資料
                $append_data = array(
                    'review_status' => 0,
                    'password' => md5($post_data['password']),
                    'birthday' => "{$post_data['birthday_year']}-{$post_data['birthday_month']}-{$post_data['birthday_day']}",
                    'status' => 1,
                    'create_time' => date('Y-m-d H:i:s'),
                    'modifier' => '前台註冊'
                );
                $unset_data = array('password_check', 'birthday_year', 'birthday_month', 'birthday_day', 'captcha', 'check_terms');
                $post_data= $this->common->unset_unused_postcolumn('member_list', $post_data);
                
                $insert_filed_data = muki_data_arrange($post_data,$append_data,$unset_data);

                // 新增會員
                $res = $this->website_member_model->insert_member_data($insert_filed_data);
                $member_id = $res['value'];
                
                if($res['result']) {
                    // 取得會員資料
                    $search_data = array(
                        'id' => $member_id
                    );
                    $res = $this->website_member_model->get_member_data($search_data,'SINGLE');

                    if($res['num_rows'] == 1) {
                        $member_data = $res['result_data'];

                        // 寄送會員註冊通知信
                        $this->load->library('auto_message/email_message');
                        $filed_data = array(
                            'member_name' => $member_data['member_name'],
                            'create_time' => $member_data['create_time'],
                            'account' => $member_data['account'],
                            'email' => $member_data['email']
                        );
                        $this->email_message->member_register_notice($filed_data, 1);

                        // 紀錄會員資料
                        $_SESSION['member_info'] = array(
                            'id' => $member_data['id'],
                            'account' => $member_data['account'],
                            'member_name' => $member_data['member_name'],
                            'email' => $member_data['email'],
                            'mobile' => $member_data['mobile']
                        );
                    }

                    // 移除暫存註冊資料
                    unset($_SESSION['temp_register_data']);

                    redirect("/");
                } else {
                    $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['register_check']['register_failed'];

                    //設定一次性SESSION
                    $this->session->mark_as_flash('WEBSITE_MESSAGE');

                    //redirect("/{$this->data['uri_first']}/register");
                }
            } else {
                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['register_check']['repeat_register'];

                //設定一次性SESSION
                $this->session->mark_as_flash('WEBSITE_MESSAGE');

                redirect("/{$this->data['uri_first']}/register");
            }
        }
    }

// Media Report ------------------------------------------------------------------------------------------------
    public function media_report()
    {
        $this->load->view('website/media_report.html',$this->data);
    }

// Album ------------------------------------------------------------------------------------------------
    public function album()
    {
        $this->load->view('website/album.html',$this->data);
    }

//常見問題-----------------------------------------------------------------------------------------------------------

    public function questions_list()
    {
        $this->load->view('website/questions_list.html',$this->data);
    }

//問卷 - 進入權限-----------------------------------------------------------------------------------------------------------

    private function questionnaire_permission($question_id=0)
    {
        //檢查登入
        $member_id = '';
        if(!isset($_SESSION['member_info'])){
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_permission']['no_login'];

            $this->session->mark_as_flash('WEBSITE_MESSAGE');
            redirect("/{$this->data['uri_first']}/questionnaire_list");
            exit;
        }
        else{
            $member_id = $_SESSION['member_info']['id'];
        }



        //檢查問卷
        if($question_id == 0){
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_permission']['no_questionnaire'];

            $this->session->mark_as_flash('WEBSITE_MESSAGE');
            redirect("/{$this->data['uri_first']}/questionnaire_list");
            exit;
        }
        else{
            // 讀取問卷model
            $this->load->model('question_model');

            if(isset($post_data['pic'])){
                // 定義存檔路徑
                $size_name = $this->phrase_list['pic_size_list']['member_pic'];
                $save_path = ".{$this->phrase_list['upload_path']}/{$size_name}";
                if (!is_dir($save_path)) {
                    mkdir($save_path, 0777);
                }

                $insert = array();
                foreach($post_data['pic'] as $key => $value){
                    $pic_name = '';
                    if($value['name'] != ''){
                        $pic_name = $value['name'];
                        copy($value['url'], "{$save_path}/{$pic_name}");
                    }

                    if($pic_name == '') continue;

                    $insert['filed_data'][] = array(
                        'pic'         => $pic_name,
                        'sort_id'     => $value['sort_id'],
                        'status'      => 1,
                        'create_time' => date('Y-m-d H:i:s')
                    );
                }
                if (isset($insert['filed_data'])){
                    $this->common->command('insert_batch',$table_name,$insert);
                }
            }

            //取得問卷資料
            $question_data = array();
            $search_data = array('question_id' => $question_id, 'complete_id' => $member_id);
            $res = $this->question_model->get_question_data($search_data,'SINGLE');
            if($res['num_rows'] == 0){
                $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_permission']['no_questionnaire'];
                $this->session->mark_as_flash('WEBSITE_MESSAGE');
                redirect("/{$this->data['uri_first']}/questionnaire_list");
                exit;
            }
            else{
                $value = $res['result_data'];

                $value['period_status'] = 0;
                if(time() >= strtotime($value['start_date'])){
                    if(time() <= strtotime($value['end_date'])){
                        $value['period_status'] = 1;
                    }
                    else{
                        $value['period_status'] = 2;
                    }
                }

                //檢查問卷填寫時間是否過期
                switch ($value['period_status']) {
                    case 0:
                        $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_permission']['unopened'];
                        $this->session->mark_as_flash('WEBSITE_MESSAGE');
                        redirect("/{$this->data['uri_first']}/questionnaire_list");
                        exit;
                        break;

                    case 1:
                        //是否填寫
                        if($value['is_complete'] == 1){
                            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_permission']['is_complete'];
                            $this->session->mark_as_flash('WEBSITE_MESSAGE');
                            redirect("/{$this->data['uri_first']}/questionnaire_list");
                            exit;
                        }
                        //是否被代填
                        if($value['is_instead'] == 1){
                            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_permission']['is_instead'];
                            $this->session->mark_as_flash('WEBSITE_MESSAGE');
                            redirect("/{$this->data['uri_first']}/questionnaire_list");
                            exit;
                        }
                        break;

                    case 2:
                        $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_permission']['expired'];                    
                        $this->session->mark_as_flash('WEBSITE_MESSAGE');
                        redirect("/{$this->data['uri_first']}/questionnaire_list");
                        exit;
                        break;

                    default:
                        break;
                }

                $question_data = $value;
            }
        }

        return $question_data;
    }

//問卷 - 列表-----------------------------------------------------------------------------------------------------------

    public function questionnaire_list()
    {
        $member_id = isset($_SESSION['member_info'])?$_SESSION['member_info']['id']:'';

        // 讀取問卷model
        $this->load->model('question_model');

        //取得問卷資料
        $question_list = array();
        $search_data = array('complete_id' => $member_id);
        $res = $this->question_model->get_question_data($search_data);
        if($res['num_rows'] > 0){
            foreach ($res['result_data'] as $key => $value) {
                $question_list[$value['id']] = $value;
            }
        }
        $idx = 0;
        foreach($question_list as $key => $value) {
            $idx++;
            $value['idx'] = sprintf('%02d', $idx);
            $question_list[$key] = $value;
        }
        $this->data['question_list'] = $question_list;

        $this->load->view('website/question/questionnaire_list.html',$this->data);
    }

//問卷 - 內頁-----------------------------------------------------------------------------------------------------------

    public function questionnaire_detailed($question_id)
    {
        $this->data['question_id'] = $question_id;
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/questionnaire_check";


        // 讀取問卷model
        $this->load->model('question_model');

        $pic_json = array();
        $this->data['pic_json'] = json_encode($pic_json, true);

        //處理圖片
        $ori_dir = './assets/uploads/ori/';

        if (isset($post_data['pic'])) {
            //存檔路徑
            $size_name = $this->data['_phrase']['pic_size_list']['member_pic'];
            $save_path = ".{$this->data['_upload_path']}/{$size_name}";
            if (!is_dir($save_path)) {
                mkdir($save_path, 0777);
            }

            $pic_name = $post_data['pic'];
            copy("{$ori_dir}/{$pic_name}", "{$save_path}/{$pic_name}");
        }
        else{
            $post_data['pic'] = '/assets/images-m/profile/headshot.jpg';
        }

        $this->data['pic'] = $post_data['pic'];

        //檢查問卷權限
        $question_data = $this->questionnaire_permission($question_id);
        $this->data['question_data'] = $question_data;

        //是否顯示題號
        $this->data['is_serial_number'] = $question_data['is_serial_number'];

        //取得問卷表單內容
        $question_form_data = $this->question_model->get_question_form_data($question_id);
        $this->data['block_list'] = $block_list = $question_form_data['block_list'];
        $related_list = $question_form_data['related_list'];
        $this->data['related_json'] = $related_json = json_encode($related_list);

        $this->load->view('website/question/questionnaire_detailed.html',$this->data);
    }

    public function questionnaire_check()
    {
        // 輸入資料做XSS處理
        $post_data = $this->input->post(NULL,TRUE);

        // 讀取問卷model
        $this->load->model('question_model');

        //檢查問卷權限
        $question_data = $this->questionnaire_permission($post_data['question_id']);

        //問卷 ID
        $question_id = $post_data['question_id'];

        //填寫人 ID
        $member_id = $_SESSION['member_info']['id'];

        //整理填寫資訊
        $sort_id = 0;
        $member_data = array();
        foreach ($post_data['member_info'] as $key => $value) {
            $sort_id++;
            $member_data[$sort_id] = $value;
        }

        //整理回應內容
        $sort_id = 0;
        $reply_data = array();
        foreach ($post_data as $key => $value) {
            if(strstr($key, 'block_')){
                $idx = str_replace('block_', '', $key);
                $sort_id++;
                if(isset($post_data['answer_'.$idx])){
                    $value['answer'] = $post_data['answer_'.$idx];
                }
                $reply_data[$sort_id] = $value;
            }
        }

        //取得問卷表單內容
        $question_form_data = $this->question_model->get_question_form_data($question_id);
        //處理問卷回應
        foreach ($reply_data as $key => $value) {
            // 代填人 ID
            $instead_id = (isset($member_data[$key]['member_id']) && $member_data[$key]['member_id'] != $member_id)?$member_data[$key]['member_id']:0;
            // 紀錄填寫資訊
            $data = array(
                'filed_data' => array(
                    'member_id' => $member_id,
                    'question_id' => $question_id,
                    'is_instead' => ($instead_id == 0?0:1),
                    'instead_id' => $instead_id,
                    'member_name' => $member_data[$key]['member_name'],
                    'email' => $member_data[$key]['email'],
                    'status' => 1,
                    'modifier' => '',
                    'create_time' => date('Y-m-d H:i:s'),
                ),
                'cond' => array()
            );
            $related_res = $this->common->command('insert','question_reply_related',$data);
            if($related_res['result'] > 0){
                $related_id = $related_res['value'];
            }

            //新增問卷回應
            $this->question_model->question_reply_add($question_id, $question_form_data['block_list'], $related_id, $value);
        }
        $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_check']['completed'];                    
        $this->session->mark_as_flash('WEBSITE_MESSAGE');

        redirect("/{$this->data['uri_first']}/questionnaire_list");
    }

//問卷 - 修改-----------------------------------------------------------------------------------------------------------

    public function questionnaire_modify($question_id)
    {
        $member_id = isset($_SESSION['member_info'])?$_SESSION['member_info']['id']:'';

        $this->data['question_id'] = $question_id;
        $this->data['check_pages_url'] = "/{$this->data['uri_first']}/questionnaire_modify_check";

        // 讀取問卷model
        $this->load->model('question_model');


        $pic_json = array();
        $this->data['pic_json'] = json_encode($pic_json, true);

        //處理圖片
        $ori_dir = './assets/uploads/ori/';

        if (isset($post_data['pic'])) {
            //存檔路徑
            $size_name = $this->data['_phrase']['pic_size_list']['member_pic'];
            $save_path = ".{$this->data['_upload_path']}/{$size_name}";
            if (!is_dir($save_path)) {
                mkdir($save_path, 0777);
            }

            $pic_name = $post_data['pic'];
            copy("{$ori_dir}/{$pic_name}", "{$save_path}/{$pic_name}");
        }
        else{
            $post_data['pic'] = '/assets/images-m/profile/headshot.jpg';
        }

        $this->data['pic'] = $post_data['pic'];


        //取得問卷資料
        $question_data = array();
        $search_data = array('question_id' => $question_id);
        $res = $this->question_model->get_question_data($search_data,'SINGLE');
        if($res['num_rows'] > 0){
            $question_data = $res['result_data'];
        }
        $this->data['question_data'] = $question_data;

        //是否顯示題號
        $this->data['is_serial_number'] = $question_data['is_serial_number'];

        //取得問卷表單內容
        $question_form_data = $this->question_model->get_question_form_data($question_id);
        $this->data['block_list'] = $block_list = $question_form_data['block_list'];
        $related_list = $question_form_data['related_list'];
        $this->data['related_json'] = $related_json = json_encode($related_list);

        // 問卷內容------------------------------------------------------------

        $reply_list = array();
        $search_data = array('question_id' => $question_id);
        $res = $this->question_model->get_question_reply_data($search_data);
        if($res['num_rows'] > 0){
            foreach ($res['result_data'] as $key => $value) {
                $member_info = array(
                    'reply_id' => $value['reply_id'],
                    'related_id' => $value['related_id'],
                    'is_instead' => $value['is_instead'],
                    'instead_id' => $value['instead_id'],
                    'serial_number' => $value['serial_number'],
                    'member_id' => $value['member_id'],
                    'member_name' => $value['member_name'],
                    'email' => $value['email'],
                    'create_time' => $value['create_time']
                );

                if($value['block_type'] == 'textarea'){
                    $value['answer'] = urlencode(str_replace('\n','', $value['answer']));
                }
                else if($value['block_type'] == 'checkbox'){
                    $value['answer'] = json_decode($value['answer'], true);
                }
                else if($value['block_type'] == 'address'){
                    $value['answer'] = json_decode($value['answer'], true);
                }

                $block_list[$value['question_block_id']] = $value;

                $reply_list[$value['related_id']] = array(
                    'member_info' => $member_info,
                    'block_list' => $block_list
                );
            }
        }
        $this->data['reply_list'] = $reply_list;
        $this->data['reply_json'] = $reply_json = json_encode($reply_list);

        $this->load->view('website/question/questionnaire_modify.html',$this->data);
    }

    public function questionnaire_modify_check()
    {
        // 輸入資料做XSS處理
        $post_data = $this->input->post(NULL,TRUE);

        // 讀取問卷model
        $this->load->model('question_model');

        //問卷 ID
        $question_id = $post_data['question_id'];

        //整理填寫資訊
        $sort_id = 0;
        $member_data = array();
        foreach ($post_data['member_info'] as $key => $value) {
            $sort_id++;
            $member_data[$sort_id] = $value;
        }

        //整理回應內容
        $sort_id = 0;
        $reply_data = array();
        foreach ($post_data as $key => $value) {
            if(strstr($key, 'block_')){
                $idx = str_replace('block_', '', $key);
                $sort_id++;
                if(isset($post_data['answer_'.$idx])){
                    $value['answer'] = $post_data['answer_'.$idx];
                }
                $reply_data[$sort_id] = $value;
            }
        }

        //取得問卷表單內容
        $question_form_data = $this->question_model->get_question_form_data($question_id);
        //處理問卷回應
        $update = array();
        foreach ($reply_data as $key => $value) {
            $value['member_id'] = $member_data[$key]['related_id'];
            // 紀錄填寫資訊
            $update['filed_data'][] = array(
                'id' => $value['member_id'],
                'member_name' => $member_data[$key]['member_name'],
                'email' => $member_data[$key]['email'],
                'modifier' => '',
                'modify_time' => date('Y-m-d H:i:s'),
            );
            $reply_data[$key] = $value;
        }

        //修改問卷回應
        $this->question_model->question_reply_edit($question_id, $question_form_data['block_list'], $reply_data);

        if(count($update) > 0){
            $update['cond'] = 'id';
            $this->common->command('update_batch', 'question_reply_related', $update);
        }

        $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['questionnaire_modify_check']['modify_completed'];                    


        $this->session->mark_as_flash('WEBSITE_MESSAGE');

        redirect("/{$this->data['uri_first']}/questionnaire_list");
    }

// 地圖-----------------------------------------------------------------------------------------------------------

    public function map($category_sel=0)
    {
        $member_id = isset($_SESSION['member_info'])?$_SESSION['member_info']['id']:'';

        $this->data['category_sel'] = $category_sel = $category_sel != 0?$category_sel:'';
        $this->data['own_pages_url'] = "/{$this->data['uri_first']}/{$this->data['uri_second']}";
        $this->data['reset_pages_url'] = "/{$this->data['uri_first']}/map_reset/{$category_sel}";
        $keyword = '';
        if(isset($_SESSION['MAP_SEARCH'])){
            $keyword = $_SESSION['MAP_SEARCH'];
        }
        if($this->input->get('map_search')){
            $keyword = $_SESSION['MAP_SEARCH'] = $this->input->get('map_search');
        }
        $this->data['keyword'] = $keyword;

        // 取得地圖分類
        $this->load->model('select_data');
        $this->data['category_data'] = $category_data = $this->select_data->get_class_data('coordinate_category', 'category_name', $category_sel);

        // 讀取model
        $this->load->model('website_example_model');

        //取得座標資料
        $update = array();
        $coordinate_list = array();
        $search_data = array('category_id' => $category_sel, 'favorite_id' => $member_id, 'keyword' => $keyword);
        $res = $this->website_example_model->get_coordinate_data($search_data);
        if($res['num_rows'] > 0){
            foreach ($res['result_data'] as $key => $value) {
                if($value['latitude'] == '' && $value['longitude'] == ''){
                    $latitude = $longitude = 0;
                    if($post_data['full_address'] != ''){
                        $coordinates = muki_get_coordinates($post_data['full_address']);
                        if(isset($coordinates['lat'])){
                            $latitude = $coordinates['lat'];
                        }
                        if(isset($coordinates['lng'])){
                            $longitude = $coordinates['lng'];
                        }
                    }
                    // 紀錄座標資訊
                    $update['filed_data'][] = array(
                        'id' => $value['id'],
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'modifier' => '',
                        'modify_time' => date('Y-m-d H:i:s'),
                    );

                    $value['latitude'] = $latitude;
                    $value['longitude'] = $longitude;
                }

                $coordinate_list[$value['id']] = $value;
            }
        }
        if(count($update) > 0){
            $update['cond'] = 'id';
            $this->common->command('update_batch', 'coordinate_list', $update);
        }
        $this->data['coordinate_list'] = $coordinate_list;
        $this->data['coordinate_json'] = json_encode($coordinate_list);

        $this->load->view('website/map.html',$this->data);
    }
    public function map_reset($category_sel=0)
    {
        unset($_SESSION['MAP_SEARCH']);
        redirect("/{$this->data['uri_first']}/map/{$category_sel}");
    }


//圖片相關----------------------------------------------------------------------------------------------------------
    public function f7_picture()
    {
        $this->load->view('mobile/f7_picture.html',$this->data);
    }
    public function upload_picture()
    {
        $this->load->view('mobile/picture/upload_picture.html',$this->data);
    }
    public function crop_picture()
    {
        //處理圖片
        $ori_dir = './assets/uploads/ori/';

        if (isset($post_data['pic'])) {
            //存檔路徑
            $size_name = $this->data['_phrase']['pic_size_list']['member_pic'];
            $save_path = ".{$this->data['_upload_path']}/{$size_name}";
            if (!is_dir($save_path)) {
                mkdir($save_path, 0777);
            }

            $pic_name = $post_data['pic'];
            copy("{$ori_dir}/{$pic_name}", "{$save_path}/{$pic_name}");
        }
        else{
            $post_data['pic'] = '/assets/images-m/profile/headshot.jpg';
        }

        $this->data['pic'] = $post_data['pic'];
        $this->load->view('mobile/picture/crop_picture.html',$this->data);
    }
    public function multi_upload_picture()
    {

        if(isset($post_data['pic'])){
            // 定義存檔路徑
            $size_name = $this->phrase_list['pic_size_list']['member_pic'];
            $save_path = ".{$this->phrase_list['upload_path']}/{$size_name}";
            if (!is_dir($save_path)) {
                mkdir($save_path, 0777);
            }

            $insert = array();
            foreach($post_data['pic'] as $key => $value){
                $pic_name = '';
                if($value['name'] != ''){
                    $pic_name = $value['name'];
                    copy($value['url'], "{$save_path}/{$pic_name}");
                }

                if($pic_name == '') continue;

                $insert['filed_data'][] = array(
                    'pic'         => $pic_name,
                    'sort_id'     => $value['sort_id'],
                    'status'      => 1,
                    'create_time' => date('Y-m-d H:i:s')
                );
            }
            if (isset($insert['filed_data'])){
                $this->common->command('insert_batch',$table_name,$insert);
            }
        }

        $this->load->view('mobile/picture/multi_upload_picture.html',$this->data);
    }
    public function recode()
    {
        $this->load->view('mobile/picture/recode.html',$this->data);
    }

//產業、品質-----------------------------------------------------------------------------------------------------------

    public function industrials_and_quality($quality_id = 1)
    {
        //定義所選資料id
        $this->data['quality_id'] = $quality_id;

        //取得所有公司介紹資料
        $search = array();
        $quality_list = $this->website_model->get_quality_list_data($search);

        $this->data['quality_list'] = $quality_list['result_data'];
        //挑出所選資料
        foreach ($this->data['quality_list'] as $key => $val) {
            if ($quality_id == $val['id']) {
                $this->data['quality_detailed'] = $val;
            }
        }
        $this->load->view('website/industrials_and_quality.html', $this->data);
    }

// UI------------------------------------------------------------------------------------------------
    public function ui()
    {
        $this->load->view('website/ui.html',$this->data);
    }

//型錄-----------------------------------------------------------------------------------------------
    public function e_catalog()
    {
        $search_data=array();
        $catalog_list = $this->website_model->get_catalog_list_data($search_data);
        $this->data['catalog_list'] = $catalog_list['result_data'];
        // muki_printr($this->data['catalog_list']);exit;
        $this->load->view('website/e_catalog.html',$this->data);
    }

//比較表---------------------------------------------------------------------------------------------
    public function compare()
    {
        $compare_product_id = get_cookie('compare_product_id', TRUE);
        // muki_printr($compare_product_id);exit;
        if(isset($compare_product_id)){
            $search = array(
                'product_id' => $compare_product_id
            );
            $res = $this->website_product_model->get_product_data($search);
            $this->data['product_list'] = $res['result_data'];
        }

        $this->load->view('website/compare.html',$this->data);
    }

//隱私權---------------------------------------------------------------------------------------------
    public function privacy_policy()
    {
        $search = array(
            "code" => "privacy_policy",
            "language_code" => $this->data['_language']
        );
        $res = $this->website_model->get_index_block($search);
        $this->data['privacy_policy'] = $res['result_data'];

        // SEO結構化資料
        $structured_data['BreadcrumbList'] = array(
            'itemListElement'=> array(
                ['position'=> 1,'@id'=> base_url(), 'name'=> $this->data['website_page']['index']['bread_first']],
                ['position'=> 2,'@id'=> base_url().'website/cart_list', 'name'=> $this->data['website_page']['cart_list']['bread_second']]
            ) 
        );
        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);
        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);

        // SEO結構化資料
        $structured_data['BreadcrumbList'] = array(
            'itemListElement'=> array(
                ['position'=> 1,'@id'=> base_url(), 'name'=> $this->data['website_page']['index']['bread_first']],
                ['position'=> 2,'@id'=> base_url().'website/cart_list', 'name'=> $this->data['website_page']['privacy_policy']['bread_second']]
            ) 
        );
        $this->data['structured_data']['BreadcrumbList'] = $this->website_model->generate_structured_data('BreadcrumbList',$structured_data);
        $this->data['encoded_structured_data'] = $this->website_model->arrange_structured_data($this->data['structured_data']);
        
        // muki_printr($res);exit;
        $this->load->view('website/privacy_policy.html', $this->data);
    }

//使用條款---------------------------------------------------------------------------------------------
    public function terms_of_use()
    {
        $search = array(
            "code" => "terms_of_use"
        );
        $res = $this->website_model->get_index_block($search);
        $this->data['terms_of_use'] = $res['result_data'];

        $this->load->view('website/terms_of_use.html', $this->data);
    }


//取得驗證碼---------------------------------------------------------------------------------
    public function get_captcha()
    {
        $config = array('numberOutput' => TRUE, 'session_var' => $this->data['_captcha_name']);
        $this->load->library('captcha',$config);
        $code = $this->captcha->CreateImage();
    }

    public function test_page(){
        $this->load->view('website/test_page.html',$this->data);
    }

    public function recaptcha_v3_check($post_data){
        //判斷是否重複提交
        $lastSubmitTime = $_SESSION['formFlag'] ?? null;
        $currentTime = time(); // 取得當前伺服器時間

        if ($lastSubmitTime !== null && ($currentTime - $lastSubmitTime) < 5) {
            $_SESSION['WEBSITE_MESSAGE'] = $this->data['website_alert']['cart_check']['repeat_submit'];
            //設定一次性SESSION
            $this->session->mark_as_flash('WEBSITE_MESSAGE');
            redirect($_SERVER['HTTP_REFERER']);
        }else{
            $_SESSION['formFlag'] = $currentTime;

            $url='https://www.google.com/recaptcha/api/siteverify';
	        $secret= $_SERVER['HTTP_HOST']== $this->data['_phrase']['captcha_v3_code']['localvhost']?
				$this->data['_phrase']['captcha_v3_code']['backend_local']: $this->data['_phrase']['captcha_v3_code']['backend']; 

            $response=$post_data['recaptcha_token'];
            $remoteip=$_SERVER['REMOTE_ADDR'];

            //取得 google 回傳值
            $request=file_get_contents($url.'?secret='.$secret.'&response='.$response);
            $result_data=json_decode($request,true);

            //google recaptcha result_data格式如下：
            // (
            //     [success] => 1
            //     [challenge_ts] => 2022-04-06T08:31:34Z
            //     [hostname] => www.furuide.com
            //     [score] => 0.9
            //     [action] => verify
            // )

	        if($result_data['success'] && $result_data['score']>0.5 ){
                return true;
            }else{
                redirect($_SERVER['HTTP_REFERER']);
            }
        }
    }

}
