<?php

defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 自定義文字輔助函式
 *
 * @package		CodeIgniter
 * @subpackage	Helpers
 * @category	Helpers
 * @author		沐奇資訊
 */

// ------------------------------------------------------------------------

//文字處理相關函式--------------------------------------------------------------------------------------

/**
 * 讓print_r可換行，方便測試
 *
 * @param	array	$data	資料
 */

if ( ! function_exists('muki_printr')) {
	function muki_printr($data) {
		echo '<pre>', print_r($data, true), '</pre>';
	}
}

/**
 * 字串節錄，超過多少字後面已...取代
 *
 * @param	string	$content	內容
 * @param	int		$num		字數
 * @return	string
 */

if ( ! function_exists('muki_str_excerpts')) {
	function muki_str_excerpts($content,$num) {
		$content = strip_tags($content);
		return ((mb_strlen($content,'utf8')>$num) ? mb_substr($content,0,$num,'utf8') : $content).' '.((mb_strlen($content,'utf8')>$num) ? ' ...' : '');
	}
}

/**
 * 手機加-符號
 *
 * @param	string	$moblie		手機號碼
 * @return	string
 */

if ( ! function_exists('muki_mobile_AddMinus')) {
	function muki_mobile_AddMinus($moblie) {
		return substr($moblie,0,4).'-'.substr($moblie,4,3).'-'.substr($moblie,7);
	}
}

/**
 * 電話加-符號
 *
 * @param	string	$phone		電話號碼
 * @return	string
 */

if ( ! function_exists('muki_phone_AddMinus')) {
	function muki_phone_AddMinus($phone) {
		return substr($phone,0,2).'-'.substr($phone,2,4).'-'.substr($phone,6);
	}
}

/**
 * 判斷是否為JSON格式
 *
 * @param	string	$string		json值
 * @return	boolean $bool
 */

if ( ! function_exists('muki_is_json')) {
	function muki_is_json($string) {
		$bool = FALSE;

		// 字傳才判斷
		if(is_string($string)) {
			$bool = json_decode($string) ? TRUE : FALSE;
		}

		return $bool;
	}
}

/**
 * 判斷是否為中文
 *
 * @param	string	$string		文字
 * @return	boolean $bool
 */

if ( ! function_exists('muki_is_chinese')) {
	function muki_is_chinese($string) {
		if (mb_strlen($string, mb_detect_encoding($string)) != strlen($string)) {
		    $bool = TRUE;
		} else {
		    $bool = FALSE;
		}

		return $bool;
	}
}

/**
 * 取代中間文字
 *
 * @param	string	$string				文字
 * @param	string	$replace_string		取代文字
 * @param	boolean	$is_chinese			是否為中文
 * @return	boolean $bool
 */

if ( ! function_exists('muki_replace_center')) {
	function muki_replace_center($string,$replace_string,$is_chinese) {
		$str = '';
		if($is_chinese) {
			$strlen = mb_strlen($string);
		} else {
			$strlen = strlen($string);
		}

		if($strlen == 2) {
            $str_header = mb_substr($string, 0,1);
            $str = $str_header.'*';
        } else {
            $str_header = mb_substr($string, 0,1);
            $str_tail = mb_substr($string, -1,1);
            $str = $str_header;
            for ($i=0; $i < $strlen-2 ; $i++) {
                $str.= '*';
            }
            $str.= $str_tail;
        }

		return $str;
	}
}


//正規化相關函式--------------------------------------------------------------------------------------

/**
 * 正規化，一定要正的數字
 *
 * @param	int		$num		數字
 * @return	boolean
 */

if ( ! function_exists('muki_preg_positive_number')) {
	function preg_positive_number($num){
		return preg_match("/^[0-9]*[1-9][0-9]*$/",$num);
	}
}

/**
 * 正規化，電話號碼
 *
 * @param	int		$num		數字
 * @return	boolean
 */

if ( ! function_exists('muki_preg_phone')) {
	function preg_phone($num){
		return preg_match("/^09[0-9]{8}$/",$num);
	}
}

/**
 * 正規化，電子郵件
 *
 * @param	string		$mail		電子信箱
 * @return	boolean
 */

if ( ! function_exists('muki_preg_mail')) {
	function preg_mail($mail){
		return preg_match("/\w+([-+.]\w+)*@\w+([-.]\w+)*\.\w+([-.]\w+)*/",$mail);
	}
}

/**
 * 正規化，日期格式
 *
 * @param	string		$date		日期
 * @return	boolean
 */

if ( ! function_exists('muki_preg_date')) {
	function preg_date($date){
		return preg_match("/^[0-9]{4}(\-|\/)[0-9]{1,2}(\\1)[0-9]{1,2}(|\s+[0-9]{1,2}(|:[0-9]{1,2}(|:[0-9]{1,2})))$/",$date);
	}
}

/**
 * 正規化，正浮點數
 *
 * @param	float		$num		日期
 * @return	boolean
 */

if ( ! function_exists('muki_preg_double')) {
	function preg_double($num){
		return preg_match("/^(([0-9]+\.[0-9]*[1-9][0-9]*)|([0-9]*[1-9][0-9]*\ .[0-9]+)|([0-9]*[1-9][0-9]*))$/",$num);
	}
}

/**
 * 正規化，符號
 *
 * @param	string		$str		字串
 * @return	boolean
 */

if ( ! function_exists('muki_preg_symbol'))  {
	function preg_symbol($str){
	 	return str_replace(
	    array('!', '"', '#', '$', '%', '&', '\'', '(', ')', '*',
	        '+', ', ', '-', '.', '/', ':', ';', '<', '=', '>',
	        '?', '@', '[', '\\', ']', '^', '_', '`', '{', '|',
	        '}', '~', '；', '﹔', '︰', '﹕', '：', '，', '﹐', '、',
	        '．', '﹒', '˙', '·', '。', '？', '！', '～', '‥', '‧',
	        '′', '〃', '〝', '〞', '‵', '‘', '’', '『', '』', '「',
	        '」', '“', '”', '…', '❞', '❝', '﹁', '﹂', '﹃', '﹄'),
	    '',
	    $str);
	}
}
