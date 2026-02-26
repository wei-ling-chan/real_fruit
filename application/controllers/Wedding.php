<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
class Wedding extends WEBSITE_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}

	}
	
	
	//用戶登陸
    public function index()
    {
		$uid=@$_SESSION["uid"];
		if (!$uid){
			redirect('wedding/login');
		}else{
			$sql = "SELECT * FROM customer_wedding where customer_id='".$uid."'";
			$result_data = $this->common->get_data($sql);
			if ($result_data["result_data"]){
				foreach($result_data["result_data"] as $k=>$v){
					
					$sql = "SELECT count(*) as count_album FROM customer_wedding_album where wedding_id=".$v["id"];
					$result_data1 = $this->common->get_data($sql);
					$result_data["result_data"][$k]["album_count"]=$result_data1["result_data"][0]["count_album"];
					$sql = "SELECT count(*) as count_invitation FROM customer_invitation where wedding_id=".$v["id"];
					$result_data1 = $this->common->get_data($sql);
					$result_data["result_data"][$k]["invitation_count"]=$result_data1["result_data"][0]["count_invitation"];
				}
			}
			$this->data["data"]=$result_data;
			$this->data['status'] = $this->data['_phrase']['customer_case_status'];
			$this->load->view('wedding/manage.html',$this->data);
		}
    }
	public function login(){
		$this->load->view('wedding/index.html',$this->data);
	}
	//登陸驗證
	public function login_check(){
		$not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		if (!$this->is_recaptcha_skipped()) {
		$url='https://www.google.com/recaptcha/api/siteverify';
		$secret= $_SERVER['HTTP_HOST']== $this->data['_phrase']['captcha_v3_code']['localvhost']?
			$this->data['_phrase']['captcha_v3_code']['backend_local']: $this->data['_phrase']['captcha_v3_code']['backend']; 

		$response=$post_data['recaptcha_token'];
		$remoteip=$_SERVER['REMOTE_ADDR'];

		//取得 google 回傳值
		$request=file_get_contents($url.'?secret='.$secret.'&response='.$response);
		$result_data=json_decode($request,true);

		if(!($result_data['success'] && $result_data['score']>0.5 )){
			$_SESSION['WEBSITE_MESSAGE'] = '驗證異常,請稍後再試!';
			$this->session->mark_as_flash('WEBSITE_MESSAGE');
			redirect('wedding/index');
			return;
		}
		}
		//成功通過recaptcha（含本地略過）
		unset($post_data["recaptcha_token"],$post_data["g-recaptcha-response"]);


		
		$sql = "SELECT * FROM customer where customer_email='".$post_data['email']."'";
		$result_data = $this->common->get_data($sql);
		if ($result_data["result_data"]){
			$user=$result_data["result_data"][0];
			if ($user["customer_password"]){
				$password=$user["customer_password"];
			}else{
				$password=md5($user["customer_phone"]);
			}

			if (md5($post_data["password"])!=$password){
				// $data["type"]="error";
				// $data["title"]="出錯了";
				// $data["content"]="您提供的密碼錯誤，請仔細檢查！";
				// $this->msg($data);

				$_SESSION['WEBSITE_MESSAGE'] = '您提供的密碼錯誤，請仔細檢查！';
				//設定一次性SESSION
				$this->session->mark_as_flash('WEBSITE_MESSAGE');
				redirect('/wedding/index');

			}else{
				//登陸成功，寫入跳轉到處理界面
				$_SESSION["uid"]=$user["id"];
				$_SESSION["uname"]=$user["customer_name"];
				redirect('wedding/index');
			}
		}else{
			// $data["type"]="error";
			// $data["title"]="出錯了";
			// $data["content"]="您提供的用戶不存在，請仔細檢查！";
			// $this->msg($data);

			$_SESSION['WEBSITE_MESSAGE'] = '您提供的用戶不存在，請仔細檢查！';
			//設定一次性SESSION
			$this->session->mark_as_flash('WEBSITE_MESSAGE');
			redirect('/wedding/index');
		}
	}
	//添加
	public function add(){
		$uid=@$_SESSION["uid"];
		if (!$uid){
			redirect('wedding/login');
		}else{
			$this->data["page_title"]='新增';
			$this->data['check_pages_url'] = "/wedding/add_save";

			

			$this->load->view('wedding/info.html',$this->data);
		}
	}
	//添加保存
	public function add_save(){
		$uid=@$_SESSION["uid"];
		if (!$uid){
			// muki_printr('uid err');
			$_SESSION['WEBSITE_MESSAGE'] = '驗證異常,請稍後再試!';

			//設定一次性SESSION
			$this->session->mark_as_flash('WEBSITE_MESSAGE');

			redirect('wedding/login');
		}
		
		$not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
		$post_data["customer_id"]=$uid;

		if (!$this->is_recaptcha_skipped()) {
		$url='https://www.google.com/recaptcha/api/siteverify';
		$secret= $_SERVER['HTTP_HOST']== $this->data['_phrase']['captcha_v3_code']['localvhost']?
			$this->data['_phrase']['captcha_v3_code']['backend_local']: $this->data['_phrase']['captcha_v3_code']['backend']; 

		$response=$post_data['recaptcha_token'];
		$remoteip=$_SERVER['REMOTE_ADDR'];

		//取得 google 回傳值
		$request=file_get_contents($url.'?secret='.$secret.'&response='.$response);
		$result_data=json_decode($request,true);

		if(!($result_data['success'] && $result_data['score']>0.5 )){
			$_SESSION['WEBSITE_MESSAGE'] = '驗證異常,請稍後再試!';
			$this->session->mark_as_flash('WEBSITE_MESSAGE');
			redirect('wedding/index');
			return;
		}
		}

		// 組合男方成員資料
		$groom_members = [];
		foreach ($post_data['groom_member_title'] as $index => $title) {
			if(empty($title)&& empty($post_data['groom_member_name'][$index])){
				continue;
			}
			$groom_members[] = [
				'title' => $title,
				'name' => $post_data['groom_member_name'][$index]
			];
		}

		// 組合女方成員資料
		$bride_members = [];
		foreach ($post_data['bride_member_title'] as $index => $title) {
			if(empty($title)&& empty($post_data['bride_member_name'][$index])){
				continue;
			}
			$bride_members[] = [
				'title' => $title,
				'name' => $post_data['bride_member_name'][$index]
			];
		}

		// 將資料轉換為 JSON 格式
		$groom_members_json = json_encode($groom_members, JSON_UNESCAPED_UNICODE);
		$bride_members_json = json_encode($bride_members, JSON_UNESCAPED_UNICODE);

        // 整理輸入資料
        $append_data = array(
            'groom_member' => !empty($groom_members)? $groom_members_json: '',
            'bride_member' => !empty($bride_members)? $bride_members_json: ''
        );
        $unset_data = array('id', 'groom_member_title', 'groom_member_name','bride_member_title', 'bride_member_name','recaptcha_token','g-recaptcha-response');
        $post_data = muki_data_arrange($post_data, $append_data, $unset_data);

		//图片库存
		if (!empty($_FILES['thumb1']['name'])) {
			$uploadPath = 'assets/uploads/wedding/';
	        $config['upload_path'] = $uploadPath;
	        $config['allowed_types'] = 'jpg|png|gif|jpeg|bmp';
	        $this->load->library('upload', $config);
	        $this->upload->initialize($config);
	        if ($this->upload->do_upload('thumb1')) {
	            $fileData = $this->upload->data();
	            $post_data["thumb1"]="/assets/uploads/wedding/".$fileData['file_name'];
	        }
		}
		if (!empty($_FILES['thumb2']['name'])) {
			$uploadPath = 'assets/uploads/wedding/';
	        $config['upload_path'] = $uploadPath;
	        $config['allowed_types'] = 'jpg|png|gif|jpeg|bmp';
	        $this->load->library('upload', $config);
	        $this->upload->initialize($config);
	        if ($this->upload->do_upload('thumb2')) {
	            $fileData = $this->upload->data();
	            $post_data["thumb2"]="/assets/uploads/wedding/".$fileData['file_name'];
	        }
		}


		//錄入到數據庫中
		$data = array(
            'filed_data' => $post_data,
            'cond' => array()
        );
		$res = $this->common->command('insert','customer_wedding',$data);

		redirect('wedding/index');
	}
	//編輯
	public function edit(){
		$uid=@$_SESSION["uid"];
		if (!$uid){
			redirect('wedding/login');
		}

		$this->data["page_title"]='修改';
		$this->data['check_pages_url'] = "/wedding/edit_save";


		$id=$this->uri->segment(3);
		if ($id){
			$sql = "SELECT * FROM customer_wedding where id='".$id."'";
			$result_data = $this->common->get_data($sql);
			if ($result_data["result_data"]){
				$wedding=$result_data["result_data"][0];
				if ($wedding["customer_id"]!=$uid){
					// $data["type"]="error";
					// $data["title"]="出錯了";
					// $data["content"]="您提供沒有相應的編輯權限！";
					// $this->msg($data);

					$_SESSION['WEBSITE_MESSAGE'] = '您提供沒有相應的編輯權限！！';
					//設定一次性SESSION
					$this->session->mark_as_flash('WEBSITE_MESSAGE');
					redirect('/wedding/index');
				}else{
					$this->data["data"]=$wedding;

					$this->data["data"]['groom_member'] = json_decode($this->data["data"]['groom_member'],TRUE);
					$this->data["data"]['bride_member'] = json_decode($this->data["data"]['bride_member'],TRUE);

					$this->load->view('wedding/info.html',$this->data);
				}
			}			
		}
	}
	//编辑存贮
	public function edit_save(){
		$uid=@$_SESSION["uid"];
		if (!$uid){
			redirect('wedding/login');
		}
		
		$not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		if (!$this->is_recaptcha_skipped()) {
		$url='https://www.google.com/recaptcha/api/siteverify';
		$secret= $_SERVER['HTTP_HOST']== $this->data['_phrase']['captcha_v3_code']['localvhost']?
			$this->data['_phrase']['captcha_v3_code']['backend_local']: $this->data['_phrase']['captcha_v3_code']['backend']; 

		$response=$post_data['recaptcha_token'];
		$remoteip=$_SERVER['REMOTE_ADDR'];

		//取得 google 回傳值
		$request=file_get_contents($url.'?secret='.$secret.'&response='.$response);
		$result_data=json_decode($request,true);

		if(!($result_data['success'] && $result_data['score']>0.5 )){
			$_SESSION['WEBSITE_MESSAGE'] = '驗證異常,請稍後再試!';
			$this->session->mark_as_flash('WEBSITE_MESSAGE');
			redirect('wedding/index');
			return;
		}
		}

		$post_data["customer_id"]=$uid;
		//图片库存

		$uploadPath = "assets/uploads/wedding/{$post_data["customer_id"]}/";
        $this->load->helper('file');
        muki_produced_dir(".{$this->data['_upload_path']}/wedding/{$post_data["customer_id"]}");

		if (!empty($_FILES['thumb1']['name'])) {
	        $config['upload_path'] = $uploadPath;
	        $config['allowed_types'] = 'jpg|png|gif|jpeg|bmp';
	        $this->load->library('upload', $config);
	        $this->upload->initialize($config);
	        if ($this->upload->do_upload('thumb1')) {
	            $fileData = $this->upload->data();
	            $post_data["thumb1"]="/assets/uploads/wedding/{$post_data["customer_id"]}/".$fileData['file_name'];
	        }
		}
		if (!empty($_FILES['thumb2']['name'])) {
	        $config['upload_path'] = $uploadPath;
	        $config['allowed_types'] = 'jpg|png|gif|jpeg|bmp';
	        $this->load->library('upload', $config);
	        $this->upload->initialize($config);
	        if ($this->upload->do_upload('thumb2')) {
	            $fileData = $this->upload->data();
	            $post_data["thumb2"]="/assets/uploads/wedding/{$post_data["customer_id"]}/".$fileData['file_name'];
	        }
		}
		$id=$post_data["id"];


		// 組合男方成員資料
		$groom_members = [];
		foreach ($post_data['groom_member_title'] as $index => $title) {
			if(empty($title)&& empty($post_data['groom_member_name'][$index])){
				continue;
			}
			$groom_members[] = [
				'title' => $title,
				'name' => $post_data['groom_member_name'][$index]
			];
		}

		// 組合女方成員資料
		$bride_members = [];
		foreach ($post_data['bride_member_title'] as $index => $title) {
			if(empty($title)&& empty($post_data['bride_member_name'][$index])){
				continue;
			}
			$bride_members[] = [
				'title' => $title,
				'name' => $post_data['bride_member_name'][$index]
			];
		}

		// 將資料轉換為 JSON 格式
		$groom_members_json = json_encode($groom_members, JSON_UNESCAPED_UNICODE);
		$bride_members_json = json_encode($bride_members, JSON_UNESCAPED_UNICODE);

        // 整理輸入資料
        $append_data = array(
            'groom_member' => !empty($groom_members)? $groom_members_json: '',
            'bride_member' => !empty($bride_members)? $bride_members_json: ''
        );
        $unset_data = array('id', 'groom_member_title', 'groom_member_name','bride_member_title', 'bride_member_name','recaptcha_token','g-recaptcha-response');
        $post_data = muki_data_arrange($post_data, $append_data, $unset_data);

		$data = array(
            'filed_data' => $post_data,
            'cond' => array('id' => $id)
        );
        $res = $this->common->command('update','customer_wedding',$data);

		$_SESSION['WEBSITE_MESSAGE'] = '修改成功!';

		//設定一次性SESSION
		$this->session->mark_as_flash('WEBSITE_MESSAGE');

		redirect('wedding/index');
	}
	//刪除
	public function delete($id){
		$uid=@$_SESSION["uid"];
		if (!$uid){
			redirect('wedding/login');
		}
		
		$table_name = 'customer_wedding';
        if($id == ''){
            // $data["type"]="error";
			// $data["title"]="出錯了";
			// $data["content"]="您提供沒有選擇需要刪除的喜帖！";
			// $this->msg($data);
			$_SESSION['WEBSITE_MESSAGE'] = '您提供沒有選擇需要刪除的喜帖！';
			//設定一次性SESSION
			$this->session->mark_as_flash('WEBSITE_MESSAGE');
			redirect('/wedding/index');
        }
		$data = array(
			'filed_data' => array(),
            'cond' => array('id' => $id,'customer_id'=>$uid)
        );
        // 資料刪除
        $this->common->command('delete',$table_name,$data);
		redirect('wedding/index');
	}
	
	//取得婚禮詳情
	public function detail(){		
		$id=$this->uri->segment(3);
		$type = $this->input->get('type'); // 或者 $this->input->post('type');

		if ($id){
			$res= $this->get_wedding_detailed($id);

			if(!empty($res)){
				$this->data["data"] = $res['data'];
				$this->data["album"] = $res['album'];
			} else{
				$_SESSION['WEBSITE_MESSAGE'] = '找不到您的資料，請確認資料，謝謝';
				//設定一次性SESSION
				$this->session->mark_as_flash('WEBSITE_MESSAGE');		
				redirect('/wedding/index');
			}
			
		}else{
			//一個錯誤的提示
			$_SESSION['WEBSITE_MESSAGE'] = '找不到您的資料，請聯繫主辦方，謝謝';
			//設定一次性SESSION
			$this->session->mark_as_flash('WEBSITE_MESSAGE');		
			redirect('/wedding/index');
		}


		switch ($type) {
			case 2:
					$this->load->view('wedding/detail_2.html', $this->data);
					break;
	
			case 3:
					$this->load->view('wedding/detail_3.html', $this->data);
					break;
	
			// 其他情況可以繼續添加 case
			default:
					// 預設載入的 view
					$this->load->view('wedding/detail.html', $this->data);
					break;
		}



	}

	public function share(){		
		$id=$this->uri->segment(3);
		if ($id){
			$res= $this->get_wedding_detailed($id);

			if(!empty($res)){
				$this->data["data"] = $res['data'];
				$this->data["album"] = $res['album'];
				$this->load->view('wedding/detail.html',$this->data);
			} else{
				$_SESSION['WEBSITE_MESSAGE'] = '找不到分享網址，請聯繫主辦方，謝謝';
				//設定一次性SESSION
				$this->session->mark_as_flash('WEBSITE_MESSAGE');		
				redirect('/');
			}
			
		}else{
			//一個錯誤的提示
			$_SESSION['WEBSITE_MESSAGE'] = '找不到分享網址，請聯繫主辦方，謝謝';
			//設定一次性SESSION
			$this->session->mark_as_flash('WEBSITE_MESSAGE');		
			redirect('/');
		}
	}

	private function get_wedding_detailed($id){
		$sql = "SELECT * FROM customer_wedding where id='".$id."'";
		$result_data = $this->common->get_data($sql);
		if ($result_data["result_data"]){

			$return_data["data"]=$result_data["result_data"][0];
			
			// 整理json資料
			$return_data["data"]['groom_member'] = json_decode($return_data["data"]['groom_member'],TRUE);
			$return_data["data"]['bride_member'] = json_decode($return_data["data"]['bride_member'],TRUE);

			// muki_printr($this->data["data"]);exit;

			//获取全部图片
			$sql1 = "SELECT * FROM customer_wedding_album where wedding_id='".$id."'";
			$result_data1 = $this->common->get_data($sql1);
			
			$return_data["album"]=$result_data1["result_data"];

			return $return_data;

		}else{
			return;
		}
	}

	//上传图片
	public function upload($id){
		$uid=@$_SESSION["uid"];
		if (!$uid){
			redirect('wedding/login');
		}
		$this->data["id"]=$id;
		//讀取全部圖片，供選擇刪除
		$sql = "SELECT * FROM customer_wedding_album where wedding_id='".$id."'";
		$result_data = $this->common->get_data($sql);
		$this->data["data"]=$result_data["result_data"];
		$this->load->view('wedding/upload.html',$this->data);
	}
	//圖片存貯
	public function upload_save(){
		$uid=@$_SESSION["uid"];
		if (!$uid){
			redirect('wedding/login');
		}
		$data = array();
	      if (!empty($_FILES['file']['name'])) {
	          $filesCount = count($_FILES['file']['name']);

	          for ($i = 0; $i < $filesCount; $i++) {
	              
				  $_FILES['uploadFile']['name'] = str_replace(",","_",$_FILES['file']['name'][$i]);
	              $_FILES['uploadFile']['type'] = $_FILES['file']['type'][$i];
	              $_FILES['uploadFile']['tmp_name'] = $_FILES['file']['tmp_name'][$i];
	              $_FILES['uploadFile']['error'] = $_FILES['file']['error'][$i];
	              $_FILES['uploadFile']['size'] = $_FILES['file']['size'][$i];
	              //Directory where files will be uploaded
	              $uploadPath = 'assets/uploads/wedding';
	              $config['upload_path'] = $uploadPath;
	              // Specifying the file formats that are supported.
	              $config['allowed_types'] = 'jpg|png|gif|jpeg|bmp';
	              $this->load->library('upload', $config);
	              $this->upload->initialize($config);
	              if ($this->upload->do_upload('uploadFile')) {
	                  $fileData = $this->upload->data();
	                  $uploadData[$i]['file_name'] = $fileData['file_name'];
	              }
	          }
	          if (!empty($uploadData)) {
	              $list=array();
	              foreach ($uploadData as $value) {
	                  array_push($list, $value['file_name']);
	              }
	        
			//echo json_encode($list);
			$not_xss_clean_data = array();
			$post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
			if ($post_data["wedding_id"]){
				foreach($list as $item){
					$input_data=array();
					$input_data["wedding_id"]=$post_data["wedding_id"];
					$input_data["images"]="/assets/uploads/wedding/".$item;
					// 新增資料
					$data = array(
						'filed_data' => $input_data,
						'cond' => array()
					);
					$res = $this->common->command('insert','customer_wedding_album',$data);
				}
			}
	      	}
	    }
	}
	//刪除單個圖片
	public function upload_del($id){
		$uid=@$_SESSION["uid"];
		if (!$uid){
			redirect('wedding/login');
		}
		//判斷是否存貯圖片及是否具有相應的權限
		$sql = "SELECT * FROM customer_wedding_album where id='".$id."'";
		$result_data = $this->common->get_data($sql);
		if ($result_data["result_data"]){
			$wedding_id=$result_data["result_data"][0]["wedding_id"];
			$sql = "SELECT * FROM customer_wedding where id='".$wedding_id."'";
			$result_data = $this->common->get_data($sql);
			if ($result_data["result_data"][0]["customer_id"]!=$uid){
				echo "您沒有這張圖片的刪除權限";
			}else{
				$data = array(
					'filed_data' => array(),
					'cond' => array('id' => $id)
				);
				$this->common->command('delete','customer_wedding_album',$data);
				echo "刪除成功";
			}
		}else{
			echo "圖片不存在";
		}
	}
	//保存賓客
	public function invatation_save(){
		$not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);

		$this->load->model('common/cms_common');
        $post_data= $this->cms_common->unset_unused_postcolumn('customer_invitation', $post_data);


		//判斷必填是否填寫
		if (!$post_data["guest_name"]){
			// $data["type"]="error";
			// $data["title"]="出錯了";
			// $data["content"]="賓客姓名為必填項！";
			// $this->msg($data);
			$_SESSION['WEBSITE_MESSAGE'] = '賓客姓名為必填項！';
			//設定一次性SESSION
			$this->session->mark_as_flash('WEBSITE_MESSAGE');
			redirect('/wedding/index');		
		}
		if ($post_data["join_status"]){
			if (!$post_data["join_adult"]){
				// $data["type"]="error";
				// $data["title"]="出錯了";
				// $data["content"]="如參加宴會則參加賓客人數不能為空！";
				// $this->msg($data);
				$_SESSION['WEBSITE_MESSAGE'] = '如參加宴會則參加賓客人數不能為空！';
				//設定一次性SESSION
				$this->session->mark_as_flash('WEBSITE_MESSAGE');
				redirect('/wedding/index');	
			}
		}
		$data = array(
            'filed_data' => $post_data
        );
        $this->common->command('insert','customer_invitation',$data);
		// $data["type"]="success";
		// $data["title"]="提交成功";
		// $data["content"]="您提交的宴會信息已成功提交！";
		// $this->msg($data);
		$_SESSION['WEBSITE_MESSAGE'] = '您提交的宴會信息已成功提交！';
		//設定一次性SESSION
		$this->session->mark_as_flash('WEBSITE_MESSAGE');
		redirect('/wedding/index');	
	}
	//查看賓客列表
	public function visit($id){
		$uid=@$_SESSION["uid"];
		if (!$uid){
			redirect('wedding/login');
		}
		//判斷是否具有相應的權限
		$sql = "SELECT * FROM customer_wedding where id='".$id."'";
		$result_data = $this->common->get_data($sql);
		if ($result_data["result_data"][0]["customer_id"]!=$uid){
			// $data["type"]="error";
			// $data["title"]="出錯了";
			// $data["content"]="您沒有查看的權限！";
			// $this->msg($data);
			$_SESSION['WEBSITE_MESSAGE'] = '您沒有查看的權限！';
			//設定一次性SESSION
			$this->session->mark_as_flash('WEBSITE_MESSAGE');
			redirect('/wedding/index');	
		}else{
			$sql = "SELECT * FROM customer_invitation where wedding_id='".$id."'";
			$result_data = $this->common->get_data($sql);
			$this->data["data"]=$result_data["result_data"];
			//統計一下人數
			$sql = "SELECT sum(join_adult) as c_adult FROM customer_invitation where wedding_id='".$id."' and join_status=1";
			$result_data = $this->common->get_data($sql);
			$this->data["count_adult"]=$result_data["result_data"][0]["c_adult"];
			
			$sql = "SELECT sum(join_children) as c_children FROM customer_invitation where wedding_id='".$id."' and join_status=1";
			$result_data = $this->common->get_data($sql);
			$this->data["count_children"]=$result_data["result_data"][0]["c_children"];
			
			$this->load->view('wedding/visit.html',$this->data);
		}
	}
	
	//桌號管理
	public function assign_table($id){
		$uid=@$_SESSION["uid"];
		if (!$uid){
			redirect('wedding/login');
		}
		$this->load->view('wedding/assign_table.html',$this->data);
	} 

	
	
	
	//信息提示
	public function msg($data){
		$this->data["type"]=$data["type"];
		$this->data["title"]=$data["title"];
		$this->data["content"]=$data["content"];
		$this->load->view('wedding/notice.html',$this->data);
	}
	
	
}
