<?php
$system_path = '../system/';
define('BASEPATH', str_replace('\\', '/', $system_path));
define('ENVIRONMENT', 'development');
define('APPPATH', '../application/');
define('VIEWPATH', APPPATH.'views/');
//require_once '../system/core/CodeIgniter.php';
require_once '../system/core/Common.php';
$CI =& get_instance();
var_dump($_SESSION['admin_info']);