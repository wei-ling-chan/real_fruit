<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Index_loading extends INDEX_LOADING_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}
	}

    //測試推播
    public function test_notice($mobile_code='',$mobile_type=1)
    {
        //載入通知 library
        $this->load->library('notice');

        $notice_id = 1;

        $info = array(
            'mobile_type'=>$mobile_type,
            'device_list'=>array($mobile_code),
            'title'=>'測試推播',
            'body'=>'推播內容',
            'url_link' => base_url("website/push_url?link=notification_detailed&id={$notice_id}"),
            'badge'=>1
        );

        $this->notice->push_action($info);
    }

//推播連結-----------------------------------------------------------------------------------------------------------

    public function push_url()
    {
        $url_link = $this->input->get('link');
        $id = $this->input->get('id');

        if(!isset($_SESSION['member_info'])){

            $this->session->set_flashdata('MOBILE_MESSAGE', '請先登入APP');

            redirect("/index_loading/login");
            exit;
        }
        else{
            if($id != ''){
                $url_link.="?id={$id}";
            }
            $_SESSION['PUSH_URL'] = $url_link;

            redirect("/index_loading/loading");
            exit;
        }
    }

//首頁-----------------------------------------------------------------------------------------------------------
	public function index()
	{
		$_SESSION['member_info']['id'] = 1;

		$this->load->view('index_loading/index.html',$this->data);
	}

//轉導頁-----------------------------------------------------------------------------------------------------------
    public function loading()
    {
        $_SESSION['member_info']['id'] = 1;
        $this->load->view('index_loading/loading.html',$this->data);
    }


    public function page1()
    {
        $this->load->view('index_loading/page/page1.html',$this->data);
    }
    public function page1_1()
    {
        $this->load->view('index_loading/page/page1_1.html',$this->data);
    }
    public function page1_2()
    {
        $this->load->view('index_loading/page/page1_2.html',$this->data);
    }
    public function page1_3()
    {
        $this->load->view('index_loading/page/page1_3.html',$this->data);
    }
    public function page2()
    {
        $this->load->view('index_loading/page/page2.html',$this->data);
    }
    public function page2_1()
    {
        $this->load->view('index_loading/page/page2_1.html',$this->data);
    }
    public function page2_2()
    {
        $this->load->view('index_loading/page/page2_2.html',$this->data);
    }
    public function page2_3()
    {
        $this->load->view('index_loading/page/page2_3.html',$this->data);
    }
}







