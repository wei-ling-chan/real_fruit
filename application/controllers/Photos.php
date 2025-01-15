<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
class Photos extends WEBSITE_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}
        //取得model
        // $this->load->model('booking_model');
	}
	
	
	//用戶登入
    public function index()
    {
		$uid=@$_SESSION["uid"];
		if (!$uid){
			redirect('photos/login');
		}else{
			$sql = "SELECT * FROM customer_case where customer_id='".$uid."'";
			// $this->data["config"]=$this->booking_model->get_config();
			$result_data = $this->common->get_data($sql);
			$this->data["data"]=$result_data;
			$this->data['status'] = $this->data['_phrase']['customer_case_status'];
			$this->load->view('photos/list.html',$this->data);
		}
    }
	public function login(){
		// $this->data["config"]=$this->booking_model->get_config();
		$this->load->view('photos/index.html',$this->data);
	}
	//登入驗證
	public function login_check(){
		$not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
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
				redirect('/photos/index');
			}else{
				//登入成功，寫入跳轉到處理界面
				$_SESSION["uid"]=$user["id"];
				$_SESSION["uname"]=$user["customer_name"];
				/*
				//展示
				$sql = "SELECT * FROM customer_case where customer_id='".$user["id"]."'";
				// $this->data["config"]=$this->booking_model->get_config();
				$result_data = $this->common->get_data($sql);
				$this->data["data"]=$result_data;
				$this->data['status'] = $this->data['_phrase']['customer_case_status'];
				$this->load->view('photos/list.html',$this->data);
				*/
				redirect('photos/index');
			}
		}else{
			// $data["type"]="error";
			// $data["title"]="出錯了";
			// $data["content"]="您提供的用戶不存在，請仔細檢查！";
			// $this->msg($data);

			$_SESSION['WEBSITE_MESSAGE'] = '您提供的用戶不存在，請仔細檢查！';

			//設定一次性SESSION
			$this->session->mark_as_flash('WEBSITE_MESSAGE');
			redirect('/photos/index');

		}
	}
	//展示图片详情
	public function detail(){
		$id=$this->uri->segment(3);
		if ($id){
				$sql = "SELECT * FROM customer_case where id='".$id."'";
				$result_data = $this->common->get_data($sql);
				if ($result_data["result_data"]){
					$uid=@$_SESSION["uid"];
					if ($result_data["result_data"][0]["customer_id"]==$uid){
						$this->data["case"]=$result_data["result_data"][0];
						//获取全部图片
						$sql = "SELECT * FROM customer_case_photos where case_id='".$id."' and status=1";
						$result_data = $this->common->get_data($sql);
						$this->data["data"]=$result_data;
						$this->data['status_label'] = $this->data['_phrase']['customer_case_status'];

						// $this->data["config"]=$this->booking_model->get_config();
						$this->load->view('photos/manage.html',$this->data);
					}else{

						$_SESSION['WEBSITE_TYPE'] = "error";
						$_SESSION['WEBSITE_MESSAGE'] = "您當前無權限處理這項操作，請檢查！";

						//設定一次性SESSION
						$this->session->mark_as_flash('WEBSITE_MESSAGE','WEBSITE_TYPE');
						redirect("/photos/index");

					}
				}else{

					$_SESSION['WEBSITE_MESSAGE'] = "找不到你輸入的數據，請檢查！";

					//設定一次性SESSION
					$this->session->mark_as_flash('WEBSITE_MESSAGE','WEBSITE_TYPE');
					redirect("/photos/index");

				}

		}else{

			$_SESSION['WEBSITE_TYPE'] = "error";
			$_SESSION['WEBSITE_MESSAGE'] = "您當前無權限處理這項操作，請檢查！";

			//設定一次性SESSION
			$this->session->mark_as_flash('WEBSITE_MESSAGE','WEBSITE_TYPE');
			redirect("/photos/index");

		}
	}
	//存貯
	public function save_check(){
		$not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
		
        // 修改資料
		foreach($post_data as $k=>$v){
			if (strpos($k,"note")!==false){
				if ($v){
					$temp=explode("_",$k);
					$id=$temp[1];
					//存貯
					$input_data=array();
					$input_data["note"]=$v;
					$data = array(
						'filed_data' => $input_data,
						'cond' => array('id' => $id)
					);
					$res = $this->common->command('update','customer_case_photos',$data);
				}
			}
		}
		//存貯選擇
		$ids=@$post_data["ids"];
		if ($ids){
			foreach($ids as $id){
				$input_data=array();
				$input_data["is_select"]=1;
				$data = array(
					'filed_data' => $input_data,
					'cond' => array('id' => $id)
				);
				$res = $this->common->command('update','customer_case_photos',$data);
			}
		}

		$_SESSION['WEBSITE_MESSAGE'] = '儲存成功';

        //設定一次性SESSION
        $this->session->mark_as_flash('WEBSITE_MESSAGE');
        redirect('/photos/index');


		// $data["type"]="success";
		// $data["title"]="存貯成功";
		// $data["content"]="存貯成功";
		// $this->msg($data);
	}
	public function save_check2(){
		$not_xss_clean_data = array();
        $post_data = muki_data_xssclean($this->input->post(), $not_xss_clean_data);
		
        // 修改資料
		foreach($post_data as $k=>$v){
			if (strpos($k,"note")!==false){
				if ($v){
					$temp=explode("_",$k);
					$id=$temp[1];
					//存貯
					$input_data=array();
					$input_data["note"]=$v;
					$data = array(
						'filed_data' => $input_data,
						'cond' => array('id' => $id)
					);
					$res = $this->common->command('update','customer_case_photos',$data);
				}
			}
		}
		//存貯選擇
		$ids=$post_data["ids"];
		foreach($ids as $id){
			$input_data=array();
			$input_data["is_select"]=1;
			$data = array(
				'filed_data' => $input_data,
				'cond' => array('id' => $id)
			);
			$res = $this->common->command('update','customer_case_photos',$data);
		}
		$input_data=array();
		$input_data["status"]=1;
		$data = array(
			'filed_data' => $input_data,
			'cond' => array('id' => $post_data["id"])
		);
		$res = $this->common->command('update','customer_case',$data);
		// $data["type"]="success";
		// $data["title"]="送出成功";
		// $data["content"]="送出成功";
		// $this->msg($data);


        $_SESSION['WEBSITE_MESSAGE'] = '資料送出成功';

        //設定一次性SESSION
        $this->session->mark_as_flash('WEBSITE_MESSAGE');

        redirect('/photos/index');


	}
	
	
	//信息提示
	public function msg($data){
		$this->data["type"]=$data["type"];
		$this->data["title"]=$data["title"];
		$this->data["content"]=$data["content"];
		$this->load->view('photos/notice.html',$this->data);
	}
	
	
}
