<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Common extends CI_Model {

	public function __construct()
	{
			parent::__construct();
	}

/**
 * 取得系統資訊
 *
 * @param   string  $code           代碼
 * @param   string  $lang           語系
 * @return  array
 */

    public function get_system_conf($code='',$lang='')
    {
        $data = array();

        $sql = "SELECT code, data_type ,content FROM system_conf WHERE 1 ";
        $filed_data = array();

        // 搜尋代碼，可多代碼或單一代碼
        if(is_array($code)) {
            $type= 'MULTIPLE';
            $sql.= 'AND code IN ? ';
            $filed_data[] = $code;
        } else if($code != '') {
            $type = 'SINGLE';
            $sql.= 'AND code = ? ';
            $filed_data[] = $code;
        } else {
            $type= 'MULTIPLE';
        }

        if($lang!=''){
            $sql.= 'AND language_code = ? ';
            $filed_data[] = $lang;
        }


        $res = $this->get_data($sql, $filed_data, $type);

        // 根據取得資料的類型來整理資料
        if($type == 'MULTIPLE') {
            if ($res['num_rows'] > 0) {
                foreach ($res['result_data'] as $key => $value) {
                    // 資料類型為json就解析，反之直接紀錄
                    if($value['data_type'] == 'json') {
                        $data[$value['code']] = json_decode($value['content'], TRUE);
                    } else {
                        $data[$value['code']] = $value['content'];
                    }
                }
            }
        } else {
            // 資料類型為json就解析，反之直接紀錄
            if($res['result_data']['data_type'] == 'json') {
                $data = json_decode($res['result_data']['content'], TRUE);
            } else {
                $data = $res['result_data']['content'];
            }
        }

        return $data;
    }

/**
 * 取得寄信設定
 *
 * @param   string  $name           程式名稱
 * @return  array
 */
    public function get_sending_data($name='')
    {
        $data = array();

        $sql = "SELECT name, topic, subject, content, greetings, blessings, admin_email, view_url, memo
                FROM sending_list
                WHERE status = 1 ";
        $filed_data = array();

        $type= 'MULTIPLE';
        if($name != ''){
            $type = 'SINGLE';
            $sql.= 'AND name = ? ';
            $filed_data[] = $name;
        }

        $res = $this->get_data($sql, $filed_data, $type);

        if($res['num_rows']==0){
            muki_printr("Could't find {$name} from sending_list, please check sending_list table.");exit;
        }

        // 根據取得資料的類型來整理資料
        if($type == 'MULTIPLE') {
            if ($res['num_rows'] > 0) {
                foreach ($res['result_data'] as $key => $value) {
                    $data[$value['name']] = $value;
                }
            }
        } else{
            $data = $res['result_data'];
        }

        return $data;
    }

    public function get_admin_email(){
                // 顯示資料
        $sql = "SELECT code, data_type, content FROM system_conf WHERE code LIKE 'RECEIVING_INFO'";
        $filter_data = array();
        $res = $this->common->get_data($sql, $filter_data, 'SINGEL');
        $result_data = $res['result_data'];

        if ($result_data['data_type'] == 'json') {
            $result_data['sys_value_analysis'] = json_decode($result_data['content'], TRUE);
        } else {
            $result_data['sys_value_analysis'] = $result_data['content'];
        }



        // 整理資料
        foreach ($result_data as $key => $value) {
            switch ($key) {
                case 'code':
                    $result_data[$key] = $value;
                    break;

                case 'content':
                    if ($result_data['data_type'] == 'json') {
                        $content_analysis = json_decode($result_data['content'], TRUE);

                        foreach ($content_analysis as $analysis_key => $analysis_value) {
                            $result_data[$analysis_key] = $analysis_value;
                        }
                    } else {
                        $result_data['content'] = $result_data['content'];
                    }
                    break;
            }
        }


        return  $result_data['contact_us_notice'];

  
    }

/**
 * 取得資料 - 有分頁
 *
 * @param	string	$sql			資料庫查詢
 * @param 	array 	$injection 		做sql injection處理
 * @param	string	$page_variable	分頁參數
 * @param 	string 	$page_style 	分頁樣式(預設值:cms)
 * @return	array
 */

	public function select_pages($sql, $injection=array(), $page_variable, $page_style='cms')
    {
        $data = array();

        // 將字串中的多個空白字元替換成一個空白
        $sql = preg_replace("/\s(?=\s)/", '\\1',preg_replace("/\s/", " ", $sql));

        // 尋找第一次出現的from的位置跟最後一次出現group by的位置
        $offset = stripos($sql," from ");
        $group_offset = strripos($sql,"group by");

        // 將要count需要的SQL切割出來
        $sql_count_from = substr($sql,$offset);


        // 取得總筆數、總頁數
        if($group_offset != '') {           //group by時的特殊處理
            $sql_count = "SELECT count(*) AS total_rows FROM (select count(*) ".$sql_count_from.") a";
        } else {
            $sql_count = "SELECT count(*) AS total_rows ".$sql_count_from;
        }

        $res = $this->db->query($sql_count,$injection);

        // 記錄資料庫錯誤資料
        $error_data = $this->db->error();

        // 沒有錯誤就正常執行後續處理，反之顯示錯誤訊息
        if($error_data['code'] == 0) {
            $rows = $res->row();

            // 有傳送總筆數就以總筆數為主，反之以取得資料的總筆數
            if(isset($page_variable['total_rows'])) {
                $data['total_rows'] = $page_variable['total_rows'];                             //定義總筆數
                $data['total_page'] = ceil($data['total_rows'] / $page_variable['per_page']);   //定意總頁數
            } else {
                $data['total_rows'] = $rows->total_rows;                                        //定義總筆數
                $page_variable['total_rows'] = $data['total_rows'];                             //將總筆數記錄到頁面變數中
                $data['total_page'] = ceil($data['total_rows'] / $page_variable['per_page']);   //定意總頁數
            }

            // 取得資料
            $sql.= " limit ".($page_variable['page']-1)*$page_variable['per_page'].",".$page_variable['per_page'];
            $res = $this->db->query($sql, $injection);

            // 記錄資料庫錯誤資料
            $error_data = $this->db->error();

            // 沒有錯誤就正常執行後續處理，反之顯示錯誤訊息
            if($error_data['code'] == 0) {

                foreach ($res->result_array() as $item) {
                    $data['table_list'][] = $item;
                }

                if(!isset($data['table_list'])) {
                    $data['table_list'] = array();
                }

                // 生成分頁
                if($page_style == 'cms') {
                    muki_cms_page($page_variable);
                } else {
                    muki_website_page($page_variable);
                }

                return $data;
            } else {
                $this->db->display_error(array('Error Number: '.$error_data['code'], $error_data['message'], $sql_count));
            }
        } else {
            $this->db->display_error(array('Error Number: '.$error_data['code'], $error_data['message'], $sql_count));
        }
    }

/**
 * 取得資料 - 編輯頁
 *
 * @param	string	$sql			資料庫查詢
 * @param 	array 	$injection 		做sql injection處理
 * @return	array
 */

	public function select_edit($sql, $injection=array(), $url='')
	{
		$data = array();

		if($url == '') {
			$gbp = isset($_SESSION['go_back_page']) ? $_SESSION['go_back_page'] : null;
			$url = (is_array($gbp) && array_key_exists('url', $gbp)) ? $gbp['url'] : '/cms';
		}

		$res = $this->db->query($sql, $injection);

        // 記錄資料庫錯誤資料
        $error_data = $this->db->error();

        // 沒有錯誤就正常執行後續處理，反之顯示錯誤訊息
        if($error_data['code'] == 0) {
    		if($res->num_rows() == 1){
    			$data = $res->row_array();
    		}else{
    			redirect($url);
    		}

            return $data;
        } else {
            $this->db->display_error(array('Error Number: '.$error_data['code'], $error_data['message'], $sql));
        }
	}

/**
 * 取得全部欄位資料
 *
 * @param	string	$sql			資料庫查詢
 * @param 	array 	$injection 		做sql injection處理
 * @param	string	$type			傳回筆數，MULTIPLE(預設):多筆，SINGLE:單一筆
 * @return	array
 */

	public function get_data($sql, $injection=array(), $type='MULTIPLE')
	{
		$data = array();

		$res = $this->db->query($sql, $injection);

        // 記錄資料庫錯誤資料
        $error_data = $this->db->error();

        // 沒有錯誤就正常執行後續處理，反之顯示錯誤訊息
        if($error_data['code'] == 0) {
    		$data['result_data'] = array();
    		$data['num_rows'] = $res->num_rows();

    		if($type == 'MULTIPLE') {
    			$data['result_data'] = $res->result_array();
    		} else {
    			$data['result_data'] = $res->row_array();
    		}

    		return $data;
        } else {
            $this->db->display_error(array('Error Number: '.$error_data['code'], $error_data['message'], $sql));
        }
	}

/**
 * 取得單一欄位資料
 *
 * @param	string	$key			欄位名稱
 * @param	string	$table			資料表名稱
 * @param	string	$where			搜尋條件，預設為空值
 * @param 	array 	$injection 		做sql injection處理
 * @return	string
 */

	public function get_data_f1($key, $table, $where='', $injection=array())
	{
		$value = '';

		$sql = "select {$key} from {$table} ";

		if($where != '') {
			$sql.=" where {$where} ";
		}
		$sql.= 'LIMIT 1 ';

		$res = $this->db->query($sql, $injection);

        // 記錄資料庫錯誤資料
        $error_data = $this->db->error();

        // 沒有錯誤就正常執行後續處理，反之顯示錯誤訊息
        if($error_data['code'] == 0) {
    		$num_rows = $res->num_rows();

    		if($num_rows > 0) {
    			foreach ($res->result() as $item) {
    				$value = $item->$key;
    			}
    		}

    		return $value;
        } else {
            $this->db->display_error(array('Error Number: '.$error_data['code'], $error_data['message'], $sql));
        }
	}

/**
 * 取得欄位資料唯一值
 *
 * @param   string  $key            欄位名稱
 * @param   string  $table          資料表名稱
 * @param   string  $where          搜尋條件，預設為全選(1=1)
 * @return  string
 */

    public function get_data_distinct($key, $table, $where='1=1')
    {
        $res =$this->db->select("{$key}")
            ->from("$table")
            ->distinct()
            ->where("{$where}")
            ->get()->result_array();

        // 記錄資料庫錯誤資料
        $error_data = $this->db->error();

        if($error_data['code'] == 0) 
        {
            if(isset($res[0])){
                foreach($res as $value){
                    $data[]= $value["{$key}"];
                }            
            } else{
                $data= '';
            }            
            return $data;
        } else{
            $this->db->display_error(array('Error Number: '.$error_data['code'], $error_data['message'], $sql));            
        }
    }

/**
 * 檢測資料表欄位是否存在
 *
 * @param   string  $table          資料表名稱
 * @param   string  $column         檢查欄位名稱
 * @return  string
 */

    public function check_table_column_isset($table, $column=''){
        $res =$this->db->select('COLUMN_NAME as col_name')
        ->from('INFORMATION_SCHEMA.COLUMNS')
        ->where('TABLE_SCHEMA',$this->db->database)
        ->where('TABLE_NAME',$table)
        ->get()->result_array();
        foreach($res as $val){
            $table_col[]= $val['col_name'];
        }

        if(isset($table_col) AND in_array($column,$table_col)){
            return true;
        } else{
            return false;
        }
    }




/**
 * 資料庫命令
 *
 * @param    string    $active          動作(insert、insert_batch、insert_on_duplicate_update、insert_on_duplicate_update_batch、update、update_batch、delete)
 * @param    string    $table           資料表名稱
 * @param    array     $data            資料陣列('filed_data' => 欄位資料, 'cond' => 條件)
 * @param    string    $function_name   要呼叫的function
 * @param    array     $function_args   對應function的參數
 * @return   boolean
 */

	public function command($active, $table,$data, $function_name=null, $function_args=array())
	{
		$this->load->library('database_active_custom');

        // 取得資料庫加密KEY
        $database_encryption_key = $this->config->item('database_encryption_key');

        // 取得需要AES的欄位資料
        $aes_filed = $this->db->get_aes_filed_data($table);

		$new_id = 0;
	    $result = false;
	    switch($active) {
	        case 'insert' :
                // 不存在需要AES的欄位資料就直接新增，反之做AES處理
                if($aes_filed == FALSE) {
                    // 執行新增
                    $bool = $this->db->insert($table,$data['filed_data']);
                } else {
                    // 檢查是否有欄位要做AES
                    foreach ($data['filed_data'] as $key => $value) {
                        // 預設資料跳脫狀態為TRUE，如果要做AES的欄位資料存在就設為FALSE
                        $escape_status = TRUE;

                        // 有存在要做AES的欄位資料的處理
                        if(isset($aes_filed[$key])) {
                            // 欄位值不為空值就做AES加密
                            if($value != '') {
                                $value = "AES_ENCRYPT('{$value}','{$database_encryption_key}')";
                            } else {
                                $value = "''";
                            }

                            $escape_status = FALSE;
                        }

                        $this->db->set($key, $value,$escape_status);
                    }

                    // 執行新增
                    $bool = $this->db->insert($table);
                }

                // 紀錄新增ID
	            $new_id = $this->db->insert_id();

                // 紀錄筆數
                $rows = $this->db->affected_rows();

	            if($function_name and $function_args) {
	            	array_unshift($function_args, $bool,$new_id);
	            }

              	break;

            case 'insert_batch' :
                // 不存在需要AES的欄位資料就直接新增，反之做AES處理
                if($aes_filed == FALSE) {
                    $bool = $this->db->insert_batch($table, $data['filed_data']);
                } else {
                    // 整理資料
                    foreach ($data['filed_data'] as $row => $row_data) {
                        foreach ($row_data as $key => $value) {
                            // 有存在要做AES的欄位資料的處理
                            if(isset($aes_filed[$key])) {
                                // 欄位值不為空值就做AES加密
                                if($value != '') {
                                    $data['filed_data'][$row][$key] = "AES_ENCRYPT('{$value}','{$database_encryption_key}')";
                                } else {
                                    $data['filed_data'][$row][$key] = "''";
                                }
                            }
                        }
                    }

                    $bool = $this->db->insert_batch_filed_break($table, $data['filed_data']);
                }

	            if($function_name and $function_args) {
		            array_unshift($function_args, $bool);
		        }

              	break;

            case 'insert_on_duplicate_update' :
                $bool = $this->db->insert_on_duplicate_update($table, $data['filed_data']);

                if($function_name and $function_args) {
                    array_unshift($function_args, $bool);
                }

                break;

            case 'insert_on_duplicate_update_batch' :
                $bool = $this->db->insert_on_duplicate_update_batch($table, $data['filed_data']);

                if($function_name and $function_args) {
                    array_unshift($function_args, $bool);
                }

                break;

			case 'update' :
                // 不存在需要AES的欄位資料就直接新增，反之做AES處理
                if($aes_filed == FALSE) {
                   $bool = $this->db->update($table, $data['filed_data'], $data['cond']);
                } else {
                    // 檢查是否有欄位要做AES
                    foreach ($data['filed_data'] as $key => $value) {
                        // 預設資料跳脫狀態為TRUE，如果要做AES的欄位資料存在就設為FALSE
                        $escape_status = TRUE;

                        // 有存在要做AES的欄位資料的處理
                        if(isset($aes_filed[$key])) {
                            // 欄位值不為空值就做AES加密
                            if($value != '') {
                                $value = "AES_ENCRYPT('{$value}','{$database_encryption_key}')";
                            } else {
                                $value = "''";
                            }

                            $escape_status = FALSE;
                        }

                        $this->db->set($key, $value, $escape_status);
                    }

                    $this->db->where($data['cond']);
                    $bool = $this->db->update($table);
                }

                // 紀錄筆數
	            $rows = $this->db->affected_rows();

	            if($function_name and $function_args) {
	            	array_unshift($function_args, $bool, $rows);
	            }

              	break;

            case 'update_batch' :
                // 不存在需要AES的欄位資料就直接新增，反之做AES處理
                if($aes_filed == FALSE) {
                    $bool = $this->db->update_batch($table, $data['filed_data'], $data['cond']);
                } else {
                    // 整理資料
                    foreach ($data['filed_data'] as $row => $row_data) {
                        foreach ($row_data as $key => $value) {
                            // 有存在要做AES的欄位資料的處理
                            if(isset($aes_filed[$key])) {
                                // 欄位值不為空值就做AES加密
                                if($value != '') {
                                    $data['filed_data'][$row][$key] = "AES_ENCRYPT('{$value}','{$database_encryption_key}')";
                                } else {
                                    $data['filed_data'][$row][$key] = "''";
                                }
                            }
                        }
                    }

                    $bool = $this->db->update_batch_filed_break($table, $data['filed_data'], $data['cond']);
                }

	            if($function_name and $function_args) {
		        	array_unshift($function_args, $bool);
		        }

              	break;

            case 'delete' :
            	$bool = $this->db->delete($table, $data['cond']);

                // 紀錄筆數
            	$rows = $this->db->affected_rows();

            	if($function_name and $function_args) {
	            	array_unshift($function_args, $bool, $rows);
	            }

              	break;
    	}

        // 不存在筆數時將其定義為-2
        if (!isset($rows)) {
            $rows = -2;
        }

        // 記錄資料庫錯誤資料
        $error_data = $this->db->error();

    	// 沒有呼叫自訂function直接返回，有呼叫就直行完再返回
     	if($function_name and $function_args) {
            // 呼叫自定義function
         	$result = muki_call_function(array($this->database_active_custom, $function_name), $function_args);

            $result = array(
                'result' => $result,
                'value' => $new_id,
                'rows' => $rows,
                'error_code' => $error_data['code'],
                'error_message' => $error_data['message']
            );
      	} else {
            // 錯誤代碼為0紀錄資料庫寫入結果，反之為0
            $bool = ($error_data['code'] == 0) ? $bool : 0;

      		$result = array(
				'result' => $bool,
				'value' => $new_id,
				'rows' => $rows,
                'error_code' => $error_data['code'],
                'error_message' => $error_data['message']
			);
      	}

      	return $result;
	}

/**
 * 移除未使用的POST欄位(在資料表無該欄位名稱)
 * @
 * @param   string    $table_name                 資料表
 * @param   array     $input_data                 要input到資料表的資料來源
 * @return  array     $input_data                 要input到資料表的資料
 */
    public function unset_unused_postcolumn($table_name,$input_data)
    {
        $res =$this->db->select('COLUMN_NAME as col_name')
        ->from('INFORMATION_SCHEMA.COLUMNS')
        ->where('TABLE_SCHEMA',$this->db->database)
        ->where('TABLE_NAME',$table_name)
        ->get()->result_array();
        foreach($res as $val){
            $table_col[]= $val['col_name'];
        }

        //移除未用到的欄位
        $input_col =array_keys($input_data);
        foreach($input_col as $col){
            if(!in_array($col,$table_col)){
                unset($input_data[$col]);
            }
        }
        return $input_data;
    }

}