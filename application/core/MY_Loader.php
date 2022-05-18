<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class MY_Loader extends CI_Loader
{
    public function __construct()
    {
    	parent::__construct();
  	}

    //擴充資料庫核心
  	public function database($params = '', $return = FALSE, $query_builder = NULL)
    {
    	$CI =& get_instance();

    	if( $return === FALSE && $query_builder === NULL && isset($CI->db) && is_object($CI->db) && ! empty($CI->db->conn_id) ) {
      		return FALSE;
    	}

    	require_once(BASEPATH.'database/DB.php');

    	$db = DB($params, $query_builder);

        //-- 覆寫部分 --------------------------------------//
        //-- config_item('subclass_prefix') 讀取 /application/config/config.php 檔中的自訂前綴
    	$my_driver = config_item('subclass_prefix').'DB_'.$db->dbdriver.'_driver';
    	$my_driver_file = APPPATH.'libraries/'.$my_driver.'.php';
    	if( file_exists( $my_driver_file ) ) {
     		require_once($my_driver_file);
      		$db = new $my_driver(get_object_vars($db));
    	}
    //-------------------------------------------------//

    	if( $return === TRUE ) {
            return $db;
    	}

    	$CI->db = '';
    	$CI->db =& $db;

    	return $this;
  	}
}