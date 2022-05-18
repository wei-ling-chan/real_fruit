<?php

defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 自定義數字輔助函式
 *
 * @package     CodeIgniter
 * @subpackage  Helpers
 * @category    Helpers
 * @author      沐奇資訊
 */

// ------------------------------------------------------------------------

/**
 * 無條件進位
 *
 * @param   number  $number      數字
 * @param   int     $precision   精確值 (要取到小數點後第幾位數)
 * @return  number
 */

if ( ! function_exists('muki_ceil_dec')) {
    function muki_ceil_dec($number, $precision){
        $number_pow = pow(10, $precision);
        return ceil($number * $number_pow) / $number_pow;
    }
}

/**
 * 無條件捨去
 *
 * @param   number  $number      數字
 * @param   int     $precision   精確值 (要取到小數點後第幾位數)
 * @return  number
 */

if ( ! function_exists('muki_floor_dec')) {
    function muki_floor_dec($number, $precision){
        $number_pow = pow(10, $precision);
        return floor($number * $number_pow) / $number_pow;
    }
}