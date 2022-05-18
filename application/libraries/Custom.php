<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Custom
{
	protected $CI;

	public function __construct($config = array())
    {
	    // 分配 CodeIgniter 的資源
	    $this->CI =& get_instance();
    }
}