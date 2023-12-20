<?php if ( ! defined("BASEPATH")) exit("No direct script access allowed");

class Cms_file_browser extends CMS_Controller
{
	public function __construct()
	{
		parent::__construct();

		$_SESSION['left_list_main_class'] = 'cms_file_browser';
		$_SESSION['left_list_sub_class'] = '';

		// 驗證是否有登入
		$this->is_login('cms/login');
	}

    public function index()
    {
        $this->load->view('/cms/file_browser/ckeditor_browser.html',$this->data);

    }

}
