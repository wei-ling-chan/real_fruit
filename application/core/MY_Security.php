<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

// 擴充安全性核心

class MY_Security extends CI_Security
{
    public function __construct()
    {
    	parent::__construct();
  	}

    // csrf錯誤顯示
    public function csrf_show_error(){
        header('Location: /error_process/csrf_error');
     }
}