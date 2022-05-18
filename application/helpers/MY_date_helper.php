<?php

defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 自定義日期輔助函式
 *
 * @package		CodeIgniter
 * @subpackage	Helpers
 * @category	Helpers
 * @author		沐奇資訊
 */

// ------------------------------------------------------------------------

/**
 * 取得中文星期
 *
 * @param	string	$date		日期
 * @return	string
 */

if ( ! function_exists('muki_get_chi_week')) {

	function muki_get_chi_week($date) {
		$week_chi_name = array('日','一','二','三','四','五','六');

		return $week_chi_name[date('w',strtotime($date))];
	}
}

/**
 * 轉西元
 *
 * @param	string	$date		日期
 * @return	string
 */

if ( ! function_exists('muki_dateTo_ad')) {
	function muki_dateTo_ad($date){
		if($date != '') {
			$cyear = substr($date, 0, 4);
			$year = ((int) $cyear )+1911;
			if(strpos($date,'/')) {
				$date = $year.substr($date,strpos($date,'/'));
			} else {
				$date = $year.substr($date,3);
			}
			$date = date('Y/m/d',strtotime($date));
		} else {
			$date = '';
		}

		return $date;
	}
}


/**
 * 轉民國
 *
 * @param	string	$date		日期
 * @return	string
 */

if ( ! function_exists('muki_dateTo_c')) {

	function muki_dateTo_c($date){
	    $ch_date = explode('-', $date);
	    $ch_date[0] = str_pad($ch_date[0]-1911,3,'0',STR_PAD_LEFT);
	    if ($ch_date[0] > 0 ) $date = $ch_date[0].'/'.$ch_date[1].'/'.$ch_date[2];

	    return $date;
	}
}

/**
 * 時間格式，AMPM轉上午下午
 *
 * @param	string	$time		時間
 * @return	string
 */

if ( ! function_exists('muki_hour_format')) {
	function muki_hour_format($time) {
		return 	str_replace(array('AM','PM'),array('上午','下午'),date('A H:i',strtotime($time)));
	}
}