<?php

defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 自定義陣列輔助函式
 *
 * @package     CodeIgniter
 * @subpackage  Helpers
 * @category    Helpers
 * @author      沐奇資訊
 */

// ------------------------------------------------------------------------

/**
 * XML格式資料轉為多維陣列
 *
 * @param   string $xml      XML檔案路徑
 * @param   array  $except   跳過的標籤 (通常是重複的標籤)
 * @return  array  $except
 */

if ( ! function_exists('muki_xml2array')) {
    function muki_xml2array($xml, $except = array()) {
        $arr = array();
        foreach ($xml as $element) {
            $tag = $element->getName();
            $e = get_object_vars($element);
            if (!empty($e)) {
                if(in_array($tag, $except)) {
                    $arr[] = $element instanceof SimpleXMLElement ? muki_xml2array($element) : $e;
                } else {
                    $arr[$tag] = $element instanceof SimpleXMLElement ? muki_xml2array($element) : $e;
                }
            } else {
                if(in_array($tag, $except)) {
                    $arr[] = trim($element);
                } else {
                    $arr[$tag] = trim($element);
                }
            }
        }
        return $arr;
    }
}

/**
 * XML格式資料轉為陣列，簡單版
 *
 * @param   string $xml_str      XML文字
 * @return  array
 */

if ( ! function_exists('muki_xml2array_simple')) {
    function muki_xml2array_simple($xml_str) {
        $xml = simplexml_load_string($xml_str);
        $json = json_encode($xml);
        $array = json_decode($json, TRUE);

        return $array;
    }
}

/**
 * 取得陣列階層數
 *
 * @param   string $array          XML檔案路徑
 * @param   int    $result_depth   回傳最果階層數
 * @return  array
 */

if ( ! function_exists('muki_array_depth')) {

    function muki_array_depth($array) {
        $result_depth = 1;

        foreach ($array as $value) {
            if (is_array($value)) {
                $depth = muki_array_depth($value) + 1;
                if ($depth > $result_depth) {
                    $result_depth = $depth;
                }
            }
        }

        return $result_depth;
    }
}

/**
 * 陣列比較(多維)
 *
 * @param array     $array1     比較的陣列1
 * @param array     $array2     比較的陣列2
 */

if ( ! function_exists('muki_array_diff')) {

    function muki_array_diff($array1,$array2) {
        $res = array();
        foreach($array1 as $key => $value)
        {
            if(isset($array2[$key]))
            {
                if (gettype($value) == "array" &&  gettype($array2[$key]) == "array")
                {
                    $diff = _array_diff($value, $array2[$key]);
                    if (count($diff)) $res[$key] = $diff;
                }
                else if($value !== $array2[$key])
                {
                    $res[$key] = $value;
                }
            }
            else
            {
                $res[$key] = $value;
            }
        }

        return $res;
    }
}


/**
 * 多維陣列搜尋(回傳路徑下的key值)
 *
 * @param   string  $needle         搜尋的值
 * @param   array   $haystack       要搜尋的陣列
 * @param   int     $key_temp       暫存鍵值
 * @param   array   $nodes_temp     暫存陣列
 * @return  array
 */

if ( ! function_exists('muki_array_search')) {

    function muki_array_search($needle, $haystack, $key_temp=0, $nodes_temp=array()){
        $nodes_found = array();
        $key_temp++;

        foreach ($haystack as $key => $value) {
            $nodes_temp[$key_temp] = $key;

            if(is_array($value)) {
                $search_result = muki_array_search($needle, $value, $key_temp, $nodes_temp);
                if($search_result) {
                    $nodes_found[] = $search_result;
                }
            } else if ($value === $needle){
                $nodes_found = $nodes_temp;
            }
        }

        return $nodes_found;
    }
}

/**
 * 資料陣列第二維及第三維陣列鍵及值反轉函式(用在$_FILES)
 *
 * @param   array  $vector         要反轉的陣列
 * @return  array
 */

if ( ! function_exists('muki_diverse_array')) {
    function muki_diverse_array($vector) {
        $result = array();
        foreach($vector as $key1 => $value1) {
            foreach($value1 as $key2 => $value2) {
                $result[$key2][$key1] = $value2;
            }
        }
        return $result;
    }
}