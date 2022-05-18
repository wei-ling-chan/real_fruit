<?php

/**
 * 自定義資料庫處理後動作 - 自定義
 * 可以根據不同專案定義不同的處理
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

if ( ! defined('BASEPATH')) exit('No direct script access allowed');

require_once (APPPATH.'/libraries/Database_active_base.php');

class Database_active_custom extends Database_active_base
{
	protected $CI;

	public function __construct()
    {
	    // 分配 CodeIgniter 的資源
	    $this->CI =& get_instance();
    }

}