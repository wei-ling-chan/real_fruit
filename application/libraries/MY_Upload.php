<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * 擴充CodeIgniter上傳方法
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */


class MY_Upload extends CI_Upload
{
    public $multi = 'all';

    // 紀錄多檔上傳的錯誤
    public $multi_errors = array();

    // 上傳成功狀態
    public $finished = FALSE;

    // 當一個或多個文件未被上傳時將被附加到錯誤的臨時字符串
    public $tempString = '';

    // 紀錄上傳成功檔案的資料
    public $uploadedFiles = array();

    public function __construct($config = array())
    {
        parent::__construct($config);

        if(array_key_exists('multi',$config)) {
            $this->set_multi($config['multi']);
        }
    }

    public function do_upload($field = 'userfile')
    {
        if (!isset($_FILES[$field])) {
            return false;
        }

        // 檢查是否為多檔上傳，不適的話就返回單檔上傳處理
        if(!is_array($_FILES[$field]['name'])) {
            return parent::do_upload($field);
        } else {
            $files = $_FILES[$field];
            foreach ($files['name'] as $key => $value) {
                $_FILES[$field]['name'] = $files['name'][$key];
                $_FILES[$field]['type'] = $files['type'][$key];
                $_FILES[$field]['tmp_name'] = $files['tmp_name'][$key];
                $_FILES[$field]['error'] = $files['error'][$key];
                $_FILES[$field]['size'] = $files['size'][$key];
                if ($this->do_upload($field)) {
                    // 上傳成功就記錄該檔案資料
                    $this->uploadedFiles[] = $this->data();
                } else {
                    // 如果上傳失敗，設置一個包含相關文件名稱的臨時字符串。 該字符串稍後將被修改的display_errors()方法使用
                    $this->tempString = 'File: ' . $_FILES[$field]['name'].' - Error: ';
                    // 將錯誤保存在multi_errors陣列中
                    $this->multi_errors[] = $this->display_errors('', '');
                }
                // 是否繼續上傳，具體取決於配置中的multi
                switch($this->multi) {
                	// all: 僅在上傳所有文件時才上傳
                    case 'all':
                        if(sizeof($this->multi_errors)>0 && sizeof($this->uploadedFiles>0))
                        {
                            foreach($this->uploadedFiles as $dataFile)
                            {
                                if(file_exists($dataFile['full_path'])) unlink($dataFile['full_path']);
                            }
                            break 2;
                        }
                        break;

                    // halt: 第一次遇到錯誤後暫停上傳
                    case 'halt':
                        if(sizeof($this->multi_errors)>0) break 2;
                        break;

					// ignore: 忽略錯誤並繼續上傳剩餘的文件
                    default :
                        break;
                }
            }

            if(sizeof($this->multi_errors)>0 && $this->multi == 'all' ) {
                return FALSE;
            }

            // at the end of the uploads, change the finished variable to true so that the class will know it finished it's main job
            $this->finished = TRUE;
            return TRUE;
        }
    }

    public function data($index = NULL)
    {
        // 多檔上傳成功後，傳回多檔檔案資料
        if($this->finished === TRUE) {
            return $this->uploadedFiles;
        }

        // 直接取得單檔檔案資料
        $data = array(
            'file_name'		=> $this->file_name,
            'file_type'		=> $this->file_type,
            'file_path'		=> $this->upload_path,
            'full_path'		=> $this->upload_path.$this->file_name,
            'raw_name'		=> str_replace($this->file_ext, '', $this->file_name),
            'orig_name'		=> $this->orig_name,
            'client_name'	=> $this->client_name,
            'file_ext'		=> $this->file_ext,
            'file_size'		=> $this->file_size,
            'is_image'		=> $this->is_image(),
            'image_width'	=> $this->image_width,
            'image_height'	=> $this->image_height,
            'image_type'	=> $this->image_type,
            'image_size_str'=> $this->image_size_str,
        );

        if(!empty($index)) {
            return isset($data[$index]) ? $data[$index] : NULL;
        }

        return $data;
    }

    // 重構 - 顯示錯誤
    public function display_errors($open = '<p>', $close = '</p>')
    {
    	// 檔案全部上傳完成，顯示多檔錯誤
        if($this->finished === TRUE) {
            return $this->multi_errors;
        }

        // 紀錄暫存文字
        $append = $this->tempString;
        $this->tempString = '';

        return (count($this->error_msg) > 0) ? $open . $append . implode($close . $open, $this->error_msg) . $close : '';
    }

    // 設定多檔上傳設定
    public function set_multi($course)
    {
    	/**
    	 * all : 僅在上傳所有文件時才上傳
    	 * halt : 第一次遇到錯誤後暫停上傳
    	 * ignore : 忽略錯誤並繼續上傳剩餘的文件
    	**/
        $options = array('all', 'halt','ignore');

        if(in_array($course,$options)) {
            $this->multi = $course;
        }

        return $this;
    }
}