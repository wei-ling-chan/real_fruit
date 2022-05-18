<?php

defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 自定義檔案輔助函式
 *
 * @package		CodeIgniter
 * @subpackage	Helpers
 * @category	Helpers
 * @author		沐奇資訊
 */

// ------------------------------------------------------------------------

/**
 * 判斷檔案是否存在，存在就刪除
 *
 * @param	string or array 	$path		路徑
 */

if ( ! function_exists('muki_file_del')) {
	function muki_file_del($path) {
		if(is_array($path)) {									//判斷是不是陣列
			foreach ($path as $value) {							//是陣列就按檔案刪除
				if(is_file($value)){
				    unlink($value);
				}
			}
		} else {												//不是陣列就直接刪除
			if(is_file($path)){
				unlink($path);
			}
		}
	}
}

/**
 * 資料夾不存在就產生資料夾
 *
 * @param	string	$path		路徑
 */

if ( ! function_exists('muki_produced_dir')) {
	function muki_produced_dir($path) {
    	if(!is_dir($path)) {
    		mkdir($path);
    	}
    }
}

/**
 * 刪除資料夾及其底下所有資料夾及檔案
 *
 * @param	string	$path		路徑
 */

if ( ! function_exists('muki_rm_all_file')) {
	function muki_rm_all_file($path) {
	    if (is_dir($path)) {
	        $objects = scandir($path);
	        foreach ($objects as $object) {
	            if ($object != '.' && $object != '..') {
	                if (filetype($path.'/'.$object) == 'dir'){
	                	$this->rm_all_file($path.'/'.$object);
	             	} else {
	             		unlink($dir.'/'.$object);
	             	}
	            }
	        }
		    reset($objects);
		    rmdir($path);
	    }
	}
}

/**
 * 取得檔案大小
 * @param 	size 		檔案大小
 * @param 	precision 	取到小數點第幾位，預設為0表示為取整數
 * @return	string
 */

if ( ! function_exists('muki_get_filesize')) {
	function muki_get_filesize($size,$precision="0") {
			$CI =& get_instance();
			$CI->load->helper('number');
			return byte_format($size,$precision);
		}
}
