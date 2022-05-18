<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * 擴充CodeIgniter mysqli 方法
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

class MY_DB_mysqli_driver extends CI_DB_mysqli_driver {
    public function __construct($params) {
        parent::__construct($params);
    }

/**
 * 取得需要AES的欄位資料
 *
 * @param   string      table_name      資料表名稱
 * @return  array
 */
    public function get_aes_filed_data($table_name)
    {
        $aes_filed_data = array();

        $res = $this->field_data($table_name);

        foreach ($res as $key => $value) {
            // 物件轉陣列
            $value = (array)$value;

            if($value['type'] == 'varbinary') {
                $aes_filed_data[$value['name']] = 1;
            }
        }

        return $aes_filed_data;
    }

/**
 * 新增資料，不存在的資料做新增，反之更新
 *
 * @param   string    $table    資料表名稱
 * @param   array     $set      要操作的值
 * @param   bool      $escape   是否要轉義資料與標籤
 * @return  bool
**/

    public function insert_on_duplicate_update($table = '', $set = NULL, $escape = NULL)
    {
        if ($set !== NULL)
        {
            $this->set($set, '', $escape);
        }

        if ($this->_validate_insert($table) === FALSE)
        {
            return FALSE;
        }

        $sql = $this->_insert_on_duplicate_key_update($this->protect_identifiers($table, TRUE, $escape, FALSE), array_keys($this->qb_set), array_values($this->qb_set));

        $this->_reset_write();
        return $this->query($sql);
    }


/**
 * 批次新增資料，針對個別欄位做跳脫資料
 *
 * @param   string      table       資料表名稱
 * @param   array       set         資料
 * @param   bool        escape      是否跳脫資料
 * @return  CI_DB_query_builder
 */

    public function insert_batch_filed_break($table = '', $set = NULL, $escape = NULL)
    {
        if ($set !== NULL) {
            // 取得要跳脫的資料
            $break_filed = $this->get_break_data($table);

            $this->set_insert_batch_filed_break($set, '', $break_filed, $escape);
        }

        // 沒有有效的資料時回傳錯誤
        if (count($this->qb_set) === 0) {
            return ($this->db_debug) ? $this->display_error('db_must_use_set') : FALSE;
        }

        // 沒有定義資料表時回傳錯誤
        if ($table === '') {
            if ( ! isset($this->qb_from[0])) {
                return ($this->db_debug) ? $this->display_error('db_must_set_table') : FALSE;
            }

            $table = $this->qb_from[0];
        }

        // 批次新增資料
        $affected_rows = 0;
        for ($i = 0, $total = count($this->qb_set); $i < $total; $i += 100) {
            $this->query($this->_insert_batch($this->protect_identifiers($table, TRUE, $escape, FALSE), $this->qb_keys, array_slice($this->qb_set, $i, 100)));
            $affected_rows += $this->affected_rows();
        }

        $this->_reset_write();

        // 回傳影響筆數
        return $affected_rows;
    }

/**
 * 設定批次新增時的每筆資料
 *
 * @param   mixed                   $key            欄位名稱或是由欄位 / 值對構成的陣列
 * @param   string                  $value          如果 $key 是單一欄位，指定欄位要設定的值
 * @param   array                   $break_filed    不要跳脫的欄位資料
 * @param   bool                    $escape         是否要跳脫值及識別字
 * @return  CI_DB_query_builder
 */
    public function set_insert_batch_filed_break($key, $value = '', $break_filed = array(), $escape = NULL)
    {
        // 將物件轉成陣列
        $key = $this->_object_to_array_batch($key);

        // 如果不是陣列將資料轉成陣列
        if (!is_array($key)) {
            $key = array($key => $value);
        }

        is_bool($escape) OR $escape = $this->_protect_identifiers;

        $keys = array_keys($this->_object_to_array(current($key)));
        sort($keys);

        foreach ($key as $row) {
            $row = $this->_object_to_array($row);

            // 檢查資料是否匹配，不匹配就回傳空陣列的錯誤
            if (count(array_diff($keys, array_keys($row))) > 0 OR count(array_diff(array_keys($row), $keys)) > 0) {
                $this->qb_set[] = array();
                return;
            }

            // 調整順序
            ksort($row);

            if ($escape !== FALSE) {
                $clean = array();

                foreach ($row as $key => $value) {
                    // 有設定不要跳脫的欄位資料時，將符合的欄位不要跳脫，反之跳脫
                    if(isset($break_filed[$key])) {
                        $clean[] = $value;
                    } else {
                        $clean[] = $this->escape($value);
                    }
                }

                $row = $clean;
            }

            $this->qb_set[] = '('.implode(',', $row).')';
        }

        // 批次整理新增的資料
        foreach ($keys as $k) {
            $this->qb_keys[] = $this->protect_identifiers($k, FALSE, $escape);
        }

        return $this;
    }


/**
 * 批次更新資料，針對個別欄位做跳脫資料
 *
 * 依照單一條件進行批次更新
 *
 * @param   string  $table  資料表名稱
 * @param   array   $set    欄位名稱或由欄位 / 值對構成的關聯陣列
 * @param   string  $index  更新的主key
 * @return  mixed           成功時回傳更新列數，失敗時回傳 FALSE
 */
    public function update_batch_filed_break($table = '', $set = NULL, $index = NULL)
    {
        // 將任何緩存的條件與語句組合
        $this->_merge_cache();

        if ($index === NULL) {
            return ($this->db_debug) ? $this->display_error('db_must_use_index') : FALSE;
        }

        if ($set !== NULL) {
            // 取得要跳脫的資料
            $break_filed = $this->get_break_data($table);

            $this->set_update_batch_filed_break($set, $index, $break_filed);
        }

        if (count($this->qb_set) === 0) {
            return ($this->db_debug) ? $this->display_error('db_must_use_set') : FALSE;
        }

        if ($table === '') {
            if ( ! isset($this->qb_from[0]))
            {
                return ($this->db_debug) ? $this->display_error('db_must_set_table') : FALSE;
            }

            $table = $this->qb_from[0];
        }

        // 批次更新
        $affected_rows = 0;
        for ($i = 0, $total = count($this->qb_set); $i < $total; $i += 100) {
            $this->query($this->_update_batch($this->protect_identifiers($table, TRUE, NULL, FALSE), array_slice($this->qb_set, $i, 100), $this->protect_identifiers($index)));
            $affected_rows += $this->affected_rows();
            $this->qb_where = array();
        }

        $this->_reset_write();
        return $affected_rows;
    }

/**
 * 加入稍後會透過 update_batch_filed_break() 更新到資料表的欄位 / 值對。
 *
 * @param   array   $key            欄位名稱或由欄位 / 值對構成的陣列
 * @param   string  $index          如果 $key 是單一欄位，指定欄位要設定的值
 * @param   array   $break_filed    不要跳脫的欄位資料
 * @param   bool    $escape         是否要跳脫值及識別字
 * @return  CI_DB_query_builder
 */
    public function set_update_batch_filed_break($key, $index = '', $break_filed = array(), $escape = NULL)
    {
        $key = $this->_object_to_array_batch($key);

        if (!is_array($key)) {
            // @todo error
        }

        is_bool($escape) OR $escape = $this->_protect_identifiers;

        foreach ($key as $k => $v) {
            $index_set = FALSE;
            $clean = array();
            foreach ($v as $k2 => $v2) {
                if ($k2 === $index) {
                    $index_set = TRUE;
                }

                // 有設定不要跳脫的欄位資料時，將符合的欄位不要跳脫，反之跳脫
                if(isset($break_filed[$k2])) {
                    $clean[$this->protect_identifiers($k2, FALSE, $escape)] = $v2;
                } else {
                    $clean[$this->protect_identifiers($k2, FALSE, $escape)] = ($escape === FALSE) ? $v2 : $this->escape($v2);
                }
            }

            if ($index_set === FALSE) {
                return $this->display_error('db_batch_missing_index');
            }

            // 紀錄批次更新的資料
            $this->qb_set[] = $clean;
        }

        return $this;
    }


/**
 * 批次新增資料，不存在的資料做新增，反之更新
 *
 * @param   string    $table    資料表名稱
 * @param   array     $set      要操作的值
 * @param   bool      $escape   是否要轉義資料與標籤
 * @return  int                 回傳操作行數
**/

    public function insert_on_duplicate_update_batch($table='', $set=NULL, $escape=NULL) {
        if ($set !== NULL) {
            $this->set_insert_batch($set, '', $escape);
        }

        if (count($this->qb_set) === 0) {
            // No valid data array. Folds in cases where keys and values did not match up
            return ($this->db_debug) ? $this->display_error('db_must_use_set') : FALSE;
        }

        if ($table === '') {
            if (!isset($this->qb_from[0])) {
                return ($this->db_debug) ? $this->display_error('db_must_set_table') : FALSE;
            }
            $table = $this->qb_from[0];
        }

        // Batch this baby
        $affected_rows = 0;

        for ($i = 0, $total = count($this->qb_set); $i < $total; $i += 100) {
            $this->query($this->_insert_on_duplicate_key_update_batch($this->protect_identifiers($table, TRUE, $escape, FALSE), $this->qb_keys, array_slice($this->qb_set, $i, 100)));
            $affected_rows += $this->affected_rows();
        }

        $this->_reset_write();

        return $affected_rows;
    }

/**
 * 插入重複鍵更新處理語句
 *
 * @param   string      $table      資料表名稱
 * @param   array       $keys       欄位名稱
 * @param   array       $values     欄位值
 * @return  string
**/

    private function _insert_on_duplicate_key_update($table, $keys, $values)
    {
        foreach ($keys as $num => $key) {
            $update_fields[] = $key . '=' . $values[$num];
        }

        return "INSERT INTO " . $table . " (" . implode(', ', $keys) . ") VALUES (" . implode(', ', $values) . ") ON DUPLICATE KEY UPDATE " . implode(', ', $update_fields);
    }

/**
 * 插入重複鍵更新批量處理語句
 *
 * @param   string      $table      資料表名稱
 * @param   array       $keys       欄位名稱
 * @param   array       $values     欄位值
 * @return  string
**/

    private function _insert_on_duplicate_key_update_batch($table, $keys, $values)
    {
        foreach ($keys as $num => $key) {
            $update_fields[] = $key . '= VALUES(' . $key . ')';
        }

        return "INSERT INTO " . $table . " (" . implode(', ', $keys) . ") VALUES " . implode(', ', $values) . " ON DUPLICATE KEY UPDATE " . implode(', ', $update_fields);
    }
}