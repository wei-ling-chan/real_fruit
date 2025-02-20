<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * 搜尋資料ssession紀錄
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

class Search_session
{
	protected $CI;
	protected $data;
    public $session_var;

	public function __construct($config = array())
    {
	    // 分配 CodeIgniter 的資源
	    $this->CI =& get_instance();

	    //搜尋SESSION不存在就建立
	    if(!isset($_SESSION[$config['session_var']])) {
	    	$_SESSION[$config['session_var']] = array();
	    }

        $this->session_var = $config['session_var'];
    }

// --------------------------------------------------------------------

/**
 * 初始化搜尋SESSION
 *
 * @param   array  $search_array     搜尋值陣列
 * @param   array  $data             儲存用陣列
 * @param   array  $post_data        POST陣列
 * @return  array
 */

    public function initSearch($search_array,$data,$post_data)
    {
        //定義session key值
        $name = $data['uri_second'];
        
        // 如果是新增/修改 $search_array, 需手動清除$_SESSION, 而一般執行則註解掉
        // unset($_SESSION[$this->session_var]);

        if(isset($_SESSION[$this->session_var])) {
            //陣列有值才判斷
            if($_SESSION[$this->session_var] != FALSE) {
                $search_data = json_decode($_SESSION[$this->session_var],TRUE);

                //不存在該頁面的搜尋SESSION，就把搜尋欄位建立
                if(!isset($search_data[$name])) {
                    foreach ($search_array as $key => $value) {
                        $search_data[$name][$key] = $value;
                    }
                    $_SESSION[$this->session_var] = json_encode($search_data);
                } else {
                    // 如果頁面已經有搜尋資料，檢查是否有新增欄位需要補上
                    foreach ($search_array as $key => $value) {
                        if (!isset($search_data[$name][$key])) {
                            $search_data[$name][$key] = $value; // 動態補上新增的欄位
                        }
                    }
                    $_SESSION[$this->session_var] = json_encode($search_data);
                }
    		} else {		//陣列沒有值，就把搜尋欄位建立
                foreach ($search_array as $key => $value) {
                    $search_data[$name][$key] = $value;
                }
                $_SESSION[$this->session_var] = json_encode($search_data);
            }

            //判斷post是否有值，有的話就設定搜尋資料
            if($post_data != FALSE) {
                $this->setSearch($post_data,$name);
            }

            //傳回搜尋資料
            return $this->getSearch($data);
        } else {
            // 如果 SESSION 尚未建立，初始化搜尋欄位
            $search_data = [];
            foreach ($search_array as $key => $value) {
                $search_data[$name][$key] = $value;
            }
            $_SESSION[$this->session_var] = json_encode($search_data);

            // 判斷 post 是否有值，有的話就設定搜尋資料
            if ($post_data != FALSE) {
                $this->setSearch($post_data, $name);
            }

            // 傳回搜尋資料
            return $this->getSearch($data);
        }
    }

// --------------------------------------------------------------------

/**
 * 設定搜尋SESSION
 *
 * @param   array   $data_array     搜尋值陣列
 * @param   string  $name           SESSION KEY值
 */

    public function setSearch($search_array,$name)
    {
        // 搜尋值陣列不為空
        if($_SESSION[$this->session_var] != FALSE) {
    		$data = json_decode($_SESSION[$this->session_var],TRUE);
        }

		// 做搜尋資料初始化
        foreach ($data[$name] as $key => $value) {
            if(is_array($value)) {
                $value = array();
            } else {
                $value = '';
            }

            $data[$name][$key] = $value;
        }

		//將搜尋SESSION加入
    	foreach ($search_array as $key => $value) {
    		$data[$name][$key] = $value;
    	}

    	//以json格式保存
    	$_SESSION[$this->session_var] = json_encode($data);
    }

// --------------------------------------------------------------------

/**
 * 取得搜尋資料並合併
 *
 * @param   array  $data           儲存用陣列
 * @return  array
 */

    public function getSearch($data)
    {
       $this->CI->load->helper('text');

        // 搜尋內容為JSON格式才處理
        if(muki_is_json($_SESSION[$this->session_var])) {
            //將搜尋資料從json => array
            $search_data = json_decode($_SESSION[$this->session_var],TRUE);
        }

        //資料合併
        $data = array_merge($data,$search_data[$data['uri_second']]);

        return $data;
    }

// --------------------------------------------------------------------

/**
 * 清除搜尋SESSION
 *
 * @param   string  $name          SESSION KEY值
 * @param   string  $type          類型(general:一般刪除、all:全部刪除)
 */

    public function clearSearch($name='',$type='general')
    {
        $this->CI->load->helper('text');

        // 類型為一般的處理
        if($type == 'general') {
            // 搜尋內容為JSON格式才處理
        	if(muki_is_json($_SESSION[$this->session_var])) {
        		$data = json_decode($_SESSION[$this->session_var],TRUE);

        		//該頁面的SESSION不存在就清掉搜尋SESSION
        		if(!isset($data[$name])) {
        			$_SESSION[$this->session_var] = array();
        		}
        	}
        } else {
            $_SESSION[$this->session_var] = array();
        }
    }
}