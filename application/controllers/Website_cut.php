<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Website_cut extends WEBSITE_Controller {

	public function __construct()
	{
		parent::__construct();

		if(!isset($_SESSION['past_page'])) {
			$_SESSION['past_page'] = '';
		}
	}

// 首頁-----------------------------------------------------------------------------------------------------------

	public function index()
	{
		$this->load->view('website/index.html',$this->data);
    }

// UI------------------------------------------------------------------------------------------------
    public function ui()
    {
        $this->load->view('website/ui.html',$this->data);
    }
}