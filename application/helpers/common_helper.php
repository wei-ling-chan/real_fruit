<?php

defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 共通輔助函式
 *
 * @package		CodeIgniter
 * @subpackage	Helpers
 * @category	Helpers
 * @author		沐奇資訊
 * @author		言青行銷

 */

// ------------------------------------------------------------------------

//權限相關函式--------------------------------------------------------------------------------------

/**
 * 權限判斷
 *
 * @param	string	$name		功能名稱
 */

if ( ! function_exists('auth_check')) {
    function auth_check($name) {
    	$CI =& get_instance();

    	// 解析選單資料
		$menu_list = $CI->cms_menu_generate->analysis_data($_SESSION['menu_list']);

    	$tmp = 0;
    	foreach ($menu_list as $key => $value) {
			foreach ($value['menu_sub_list'] as $key1 => $value1) {
				if($value1['name'] == $name) {
					$tmp++;
				}
			}
		}

		//不在選單中的頁面跳回登入頁
		if($tmp == 0) {
			redirect('cms/logout');
		}
    }
}

/**
 * 權限判斷
 *
 * @param	string	$name		功能名稱
 * @return	boolean
 */

if ( ! function_exists('auth_check_bool')) {
    function auth_check_bool($name) {
    	$CI =& get_instance();

    	// 解析選單資料
		$menu_list = $CI->cms_menu_generate->analysis_data($_SESSION['menu_list']);

    	$tmp = 0;
    	foreach ($menu_list as $key => $value) {
			foreach ($value['menu_sub_list'] as $key1 => $value1) {
				if($value1['name'] == $name) {
					$tmp++;
				}
			}
		}

		//不在選單中的頁面跳回登入頁
		if($tmp == 0) {
			return false;
		} else {
			return true;
		}
    }
}

//分頁相關函式--------------------------------------------------------------------------------------

/**
 * 後台-分頁生成
 *
 * @param	string	$base_url		分頁URL
 * @param	int 	$total_rows		總筆數
 * @param	int		$per_page		每頁幾筆
 * @param	int		$uri_segment	URI的哪一段為分頁
 * @param	int		$num_links		頁面前後皆接幾頁
 */

if ( ! function_exists('muki_cms_page')) {
	function muki_cms_page($page_variable) {
		$CI =& get_instance();
		$CI->load->library('pagination');

		$config['base_url'] = $page_variable['base_url'];
		$config['total_rows'] = $page_variable['total_rows'];
		$config['per_page'] = $page_variable['per_page'];
		$config['use_page_numbers'] = TRUE;
		$config['uri_segment'] = $page_variable['uri_segment'];
		$config['num_links'] = $page_variable['num_links'];
		$config['first_link'] = '首頁';
		$config['first_tag_open'] = '<li>';
		$config['first_tag_close'] = '</li>';

		$config['last_link'] = '最末頁';
		$config['last_tag_open'] = '<li>';
		$config['last_tag_close'] = '</li>';

		$config['prev_link'] = '<i class="fa fa-chevron-left"></i>';
		$config['prev_tag_open'] = '<li>';
		$config['prev_tag_close'] = '</li>';

		$config['next_link'] = '<i class="fa fa-chevron-right"></i>';
		$config['next_tag_open'] = '<li>';
		$config['next_tag_close'] = '</li>';

		$config['cur_tag_open'] = '<li class="active"><a>';
		$config['cur_tag_close'] = '</a></li>';
		$config['num_tag_open'] = '<li>';
		$config['num_tag_close'] = '</li>';

		$CI->pagination->initialize($config);
	}
}

/**
 * 前台-分頁生成
 *
 * @param	string	$base_url		分頁URL
 * @param	int 	$total_rows		總筆數
 * @param	int		$per_page		每頁幾筆
 * @param	int		$uri_segment	URI的哪一段為分頁
 * @param	int		$num_links		頁面前後皆接幾頁
 */

if ( ! function_exists('muki_website_page')) {
	function muki_website_page($page_variable) {
		$CI =& get_instance();
		$CI->load->library('pagination');

		$config['base_url'] = $page_variable['base_url'];
		$config['total_rows'] = $page_variable['total_rows'];
		$config['per_page'] = $page_variable['per_page'];
		$config['use_page_numbers'] = TRUE;
		$config['uri_segment'] = $page_variable['uri_segment'];
		$config['num_links'] = $page_variable['num_links'];

		$config['first_link'] = FALSE;
		$config['last_link'] = FALSE;
		$config['prev_link'] = '<i class="fa fa-angle-double-left" aria-hidden="true"></i>';
		$config['prev_tag_open'] = '<li class="back">';
		$config['prev_tag_close'] = '</li>';

		$config['next_link'] = '<i class="fa fa-angle-double-right" aria-hidden="true"></i>';
		$config['next_tag_open'] = '<li class="next">';
		$config['next_tag_close'] = '</li>';

		$config['cur_tag_open'] = '<li><a class="active">';
		$config['cur_tag_close'] = '</a></li>';
		$config['num_tag_open'] = '<li>';
		$config['num_tag_close'] = '</li>';

		$CI->pagination->initialize($config);
	}
}

//處理圖片相關函式--------------------------------------------------------------------------------------

/**
 * 圖片縮圖
 *
 * @param   string  $from_filename      來源檔名
 * @param   string  $save_filename      儲存檔名
 * @param   string  $in_width           圖片寬度
 * @param   string  $in_height          圖片高度
 * @param   string  $quality            圖片品質
 * @param   string  $is_fixed_size      是否開啟固定尺寸
 * @param   string  $is_rotate          是否開啟自動旋轉
 * @return  image                       回傳圖片
 */

if ( ! function_exists('muki_ImageResize')) {
    function muki_ImageResize($from_filename, $save_filename, $in_width, $in_height, $quality, $is_fixed_size=0, $is_rotate=1)
    {
        ini_set('memory_limit', '512M');        //增加記憶體上限
        $allow_format = array('jpeg', 'png');
        $sub_name = $t = '';

        // Get new dimensions
        $img_info = getimagesize($from_filename);
        $width    = $img_info['0'];
        $height   = $img_info['1'];
        $imgtype  = $img_info['2'];
        $imgtag   = $img_info['3'];
        $bits     = $img_info['bits'];
        //$channels = $img_info['channels'];
        $mime     = $img_info['mime'];

        list($t, $sub_name) = explode('/', $mime);
        if ($sub_name == 'jpg') {
            $sub_name = 'jpeg';
        }

        if (!in_array($sub_name, $allow_format)) {
            return false;
        }

        // 如果有開啟旋轉功能，就將圖像轉正
        if($is_rotate == 1  AND ($sub_name == 'jpeg' OR $sub_name == 'tiff')) {
            //旋轉圖像
            $exifdata = exif_read_data($from_filename);
            if(!empty($exifdata['Orientation'])) {
                if ($width != $height){
                    switch($exifdata['Orientation']) {
                    case 6:
                    case 8:
                        $tmp_width = $width;
                        $tmp_height = $height;
                        $width = $tmp_height;
                        $height = $tmp_width;
                        break;
                    }
                }
            }
        }


        // 如果都比預計縮圖的小就不用縮
        if($width <= $in_width && $height <= $in_height) {
            copy($from_filename, $save_filename);
        } else {
            $w_percent = $in_width / $width;
            $h_percent = $in_height / $height;
            if($w_percent > $h_percent){
                $percent = $h_percent;
            }else{
                $percent = $w_percent;
            }

            $new_width  = $width * $percent;
            $new_height = $height * $percent;

            // 固定寬高
            if($is_fixed_size == 1) {
                if ($in_width > 0 && $in_height > 0){
                    $new_width = $in_width;
                    $new_height = $in_height;
                }
                elseif ($in_width > 0){
                    $new_width = $in_width;
                    $new_height = $height * ($in_width / $width);
                }
                elseif ($in_height > 0){
                    $new_width = $width * ($in_height / $height);
                    $new_height = $in_height;
                }
            }


            // Resample
            $image_new = imagecreatetruecolor($new_width, $new_height);

            if($sub_name == 'jpeg'){
                $image = imagecreatefromjpeg($from_filename);
                imagecopyresampled($image_new, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
                return imagejpeg($image_new, $save_filename, $quality);
            }else if($sub_name == 'png'){
                $image = imagecreatefrompng($from_filename);
                imagesavealpha($image,true);
                imagealphablending($image_new,false);
                imagesavealpha($image_new,true);
                imagecopyresampled($image_new, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
                return imagepng($image_new, $save_filename, 9/$quality);
            }
        }
    }
}


/**
 * 圖片裁切(並縮放至指定大小)
 *
 * @param	string	$from_filename		來源檔名
 * @param	string	$save_filename		儲存檔名
 * @param	string	$in_width			圖片寬度
 * @param	string	$in_height			圖片高度
 * @param	string	$quality			圖片品質
 * @return	image     					回傳圖片
 */

if ( ! function_exists('muki_ImageRebuild')) {
	function muki_ImageRebuild($from_filename, $save_filename, $in_width, $in_height, $quality)
	{
		ini_set('memory_limit', '512M');		//增加記憶體上限
	    $allow_format = array('jpeg', 'png');
	    $sub_name = $t = '';

	    // Get new dimensions
	    $img_info = getimagesize($from_filename);
	    $width    = $img_info['0'];
	    $height   = $img_info['1'];
	    $imgtype  = $img_info['2'];
	    $imgtag   = $img_info['3'];
	    $bits     = $img_info['bits'];
	    $mime     = $img_info['mime'];

	    list($t, $sub_name) = explode('/', $mime);
	    if ($sub_name == 'jpg') {
	        $sub_name = 'jpeg';
	    }

	    if (!in_array($sub_name, $allow_format)) {
	        return false;
	    }

	    // 取得縮在此範圍內的比例
	    $w_multiple = $width / $in_width;
	    $h_multiple = $height / $in_height;
		if($w_multiple < $h_multiple){
			$percent = $w_multiple;
		}else{
			$percent = $h_multiple;
		}

	    $slice_width  = $in_width * $percent;
	    $slice_height = $in_height * $percent;

        $start_x = 0;
        if($slice_width < $width) { $start_x = ($width - $slice_width) / 2; }
        $start_y = 0;
        if($slice_height < $height) { $start_y = ($height - $slice_height) / 2; }


	    // Resample
	    $image_new = imagecreatetruecolor($in_width, $in_height);

		if($sub_name == 'jpeg'){
		    $image = imagecreatefromjpeg($from_filename);
		    imagecopyresampled($image_new, $image, 0, 0, $start_x, $start_y, $in_width, $in_height, $slice_width, $slice_height);
			return imagejpeg($image_new, $save_filename, $quality);
		}else if($sub_name == 'png'){
		    $image = imagecreatefrompng($from_filename);
		    imagesavealpha($image,true);
		    imagealphablending($image_new,false);
			imagesavealpha($image_new,true);
		    imagecopyresampled($image_new, $image, 0, 0, $start_x, $start_y, $in_width, $in_height, $slice_width, $slice_height);
			return imagepng($image_new, $save_filename, 9/$quality);
		}
	}
}

/**
 * BASE64轉圖片
 *
 * @param	string	$file_base64		BASE64資訊
 * @param	string	$path				檔案路徑
 * @return	string     					回傳檔名
 */

if ( ! function_exists('muki_Base64ToPic')) {
	function muki_Base64ToPic($file_base64,$path){
		$name = date('YmdHis'.rand(1,999999));		//新創檔名

		//取出副檔名
		$file_type = explode(';',substr($file_base64,4));
		$file_type = explode('/', $file_type[0]);
		$f_arr = $file_type[1];
		$sub_name = strtolower($f_arr);					//副檔名轉小寫

		//取出檔案BASE64編碼
		$file_base64 = explode(',',$file_base64);
		$file_base64 = $file_base64[1];
		$file_name = $name.'.'.$sub_name;
		file_put_contents($path.$file_name,base64_decode($file_base64) );		//將BASE64編碼寫進文件
		return $file_name;
	}
}

/**
 * 擷取圖片資料夾寬高尺寸
 *
 * @param	string	$size_name		尺寸名稱
 * @return	array     				回傳寬高資料
 */

if ( ! function_exists('muki_getPicSize')) {
	function muki_getPicSize($size_name){
		$data = array();

		// 擷取圖片尺寸寬與高
		$size_part = explode('x',$size_name);
		$size_part_num = count($size_part);

		// 分割出來有兩個元素就設定寬高，只有一個就設定寬
		if($size_part_num == 2) {
			$data['width'] = $size_part[0];
			$data['height'] = $size_part[1];
		} else {
			$data['width'] = $size_part[0];
			$data['height'] = 0;
		}

		return $data;
	}
}

/**
 * 偵測圖片角度並將圖片旋轉回正常的函式
 *
 * @param	string	$imgPath		圖片路徑
 * @param	string	$degrees		角度(False為自動偵測，反之依照角度來旋轉)
 * @return	array     				回傳寬高資料
 */

if ( ! function_exists('muki_correctImageAngle')) {
	function muki_correctImageAngle($imgPath,$degrees=False)
	{
		$ext = '';
		if($degrees===False)
		{
			// 看圖像是否倒置了
			if(!function_exists('exif_read_data'))
			{
				// exif_read_data 能獲取圖像中所有exif信息
				// 需要 php_mbstring.dll php_exif.dll 擴展，且php_exif.dll依賴於mbstring
				return False;
			}

			// 獲取exif信息中的Orientation參數
			$exif = exif_read_data ($imgPath, 0, true );
			if($exif===False) {
				return False;
			}
			$orientation=0;
			foreach ($exif as $key => $section ) {
				foreach ($section as $name => $val )
				{
					if($name=='MimeType') {
						$ext = explode('/',$val);
						$ext = end($ext);
					}

					if($name=='Orientation') {
						$orientation = $val;
						break;
				   }
				}
			}

			if ($orientation==3) {
				$degrees=180;
			} elseif ($orientation==6) {
				$degrees = 270;
			} elseif ($orientation==8) {
				$degrees=90;
			} else {
				$degrees =0;
			}
		}

		// 旋轉圖像
		$imgSaveFun = $imgModel = NULL;
		if(empty($ext)) {
			$ext = explode('.',$imgPath);
			$ext = end($ext);
		}
		$ext = strtolower($ext);
		switch ($ext) {
			case 'png':
				$imgModel = imagecreatefrompng($imgPath);
				$imgSaveFun = 'imagepng';
				break;
			case 'gif':
				$imgModel = imagecreatefromgif($imgPath);
				$imgSaveFun = 'imagegif';
				break;
			case 'wbmp':
				$imgModel = imagecreatefromwbmp($imgPath);
				$imgSaveFun='imagewbmp';
				break;
			default:
				$imgModel = imagecreatefromjpeg($imgPath);
				$imgSaveFun='imagejpeg';
		}

		$rotate = imagerotate($imgModel, $degrees, 0);

		// Output
		$imgSaveFun($rotate,$imgPath);

		return TRUE;
	}
}

//其他函式--------------------------------------------------------------------------------------

/**
 * 取得螢幕尺寸
 *
 * @return	boolean
 */

if ( ! function_exists('muki_check_screensize')) {
	function muki_check_screensize() {
		$ofweidht =  '<script> innerWidth; </script>';		//取得螢幕寬度
		if($ofweidht<=640){   //小於等於640
			return true;
		}else{
			return false;
		}
	}
}

/**
 * 檔案上傳
 *
 * @param	string	$files_elem_name	上傳元素名稱
 * @param	string	$files_tmp_name		暫存檔案名稱
 * @param	array	$config 			上傳參數
 * @param	string	$files 				前一個檔案的路徑
 * @param	int		$del_prev 			刪除狀態:0:不刪除 1:刪除
 * @return	string     					回傳上傳檔名
 */

if ( ! function_exists('muki_files_upload')) {
	function muki_files_upload($files_elem_name,$files_tmp_name,$config,$files="",$del_prev='0') {
		$CI =& get_instance();

		if($files_tmp_name != '') {
			//調用CI的upload類
	        $CI->load->library('upload', $config);
	        $CI->upload->initialize($config);

	        // 判斷上傳資料夾是否存在，不存在就建立
	        $CI->load->helper('file');
	        muki_produced_dir($config['upload_path']);

	        //刪除之前的檔案
	        if($del_prev == '1') {
        		$CI->load->helper('file');
        		muki_file_del($files);
        	}

        	//檔案上傳
	        if ($CI->upload->do_upload($files_elem_name)) {
	        	//將文件信息存入陣列
	            $upload_data = $CI->upload->data();

	            return $upload_data;
	        } else {
	        	//設定一次性SESSION
	        	$_SESSION["SYSTEM_CODE"] = "0";
				$_SESSION["SYSTEM_MESSAGE"] = "檔案上傳失敗!";
				$CI->session->mark_as_flash(array('SYSTEM_CODE','SYSTEM_MESSAGE'));

	        	redirect($_SESSION['go_back_page']['url']);
			}
		}
	}
}

/**
 * 使用原檔案名稱進行檔案上傳，並在重複時添加時間戳和唯一ID
 *
 * @param	string	$files_elem_name	上傳元素名稱
 * @param	array	$config 			上傳參數
 * 刪除檔案: 單一檔案適用
 * @param	string	$files 				前一個檔案的路徑 
 * @param	int		$del_prev 			刪除狀態:0:不刪除 1:刪除 
 * @return	array     					回傳上傳檔案的資訊陣列
 */

 if (!function_exists('yc_files_oriname_upload')) {
    function yc_files_oriname_upload($files_elem_name, $config, $files = "", $del_prev = '0') {
        $CI =& get_instance();
        $CI->load->library('upload');
        
        // 判斷上傳資料夾是否存在，不存在就建立
        $CI->load->helper('file');
        muki_produced_dir($config['upload_path']);

        $uploaded_files = [];

        // 檢查是否為多文件上傳
        $is_multiple = is_array($_FILES[$files_elem_name]['name']);

        // 統一處理為多文件形式
        $file_names = $is_multiple ? $_FILES[$files_elem_name]['name'] : [$_FILES[$files_elem_name]['name']];
        $file_tmp_names = $is_multiple ? $_FILES[$files_elem_name]['tmp_name'] : [$_FILES[$files_elem_name]['tmp_name']];
        $file_types = $is_multiple ? $_FILES[$files_elem_name]['type'] : [$_FILES[$files_elem_name]['type']];
        $file_errors = $is_multiple ? $_FILES[$files_elem_name]['error'] : [$_FILES[$files_elem_name]['error']];
        $file_sizes = $is_multiple ? $_FILES[$files_elem_name]['size'] : [$_FILES[$files_elem_name]['size']];

        foreach ($file_names as $index => $original_file_name) {
            if (empty($original_file_name)) {
                $uploaded_files[] = null; // 保留索引，方便後續處理
                continue;
            }

            // 替換多餘的 `.` 為 `_`，保留最後一個 `.` 作為副檔名分隔符
            $sanitized_file_name = preg_replace('/\.(?=.*\.)/', '_', $original_file_name);

            // 重新設定檔案名稱
            $_FILES['file']['name'] = $sanitized_file_name;
            $_FILES['file']['type'] = $file_types[$index];
            $_FILES['file']['tmp_name'] = $file_tmp_names[$index];
            $_FILES['file']['error'] = $file_errors[$index];
            $_FILES['file']['size'] = $file_sizes[$index];

            // 解析檔案名稱和副檔名
            $path_info = pathinfo($sanitized_file_name);
            $base_name = $path_info['filename'];
            $extension = isset($path_info['extension']) ? '.' . $path_info['extension'] : '';

            // 設定儲存路徑
            $save_path = $config['upload_path'];
            muki_produced_dir($save_path);

            // 使用原始文件名，檢查是否存在重複
            $unique_base_name = $base_name;
            $full_file_path = $save_path . '/' . $unique_base_name . $extension;
            $file_index = 1;

            // 使用 while 迴圈檢查文件是否重複
            while (file_exists($full_file_path)) {
                $unique_base_name = $base_name . '_' . $file_index;
                $full_file_path = $save_path . '/' . $unique_base_name . $extension;
                $file_index++;
            }

            // 設置文件名
            $config['file_name'] = $unique_base_name;

            // 初始化上傳配置
            $CI->upload->initialize($config);

            // 上傳文件
            if ($CI->upload->do_upload('file')) {
                $upload_data = $CI->upload->data();

                // 修正 file_ext 和 raw_name
                $upload_data['file_ext'] = $extension;
                $upload_data['raw_name'] = $unique_base_name;

                $uploaded_files[] = $upload_data;

                // 刪除之前的檔案，僅在單一檔案上傳時進行
                if ($del_prev == '1' && !$is_multiple) {
                    muki_file_del($files);
                }
            } else {
                // 處理上傳錯誤
                $error = $CI->upload->display_errors();
                $_SESSION["CMS_MESSAGE"] = "檔案上傳失敗: " . $error;
                $CI->session->mark_as_flash(array('CMS_MESSAGE'));

                redirect($_SESSION['go_back_page']['url']);
            }
        }

        return $uploaded_files;
    }
}

/**
 * 檔案下載
 *
 * @param	string	$files_path		檔案路徑
 * @param	string	$files_name		檔案名稱
 * @param	array	$file_ext 		檔案副檔名
 */

if ( ! function_exists('muki_files_download')) {
	function muki_files_download($files_path,$files_name,$file_ext='') {
		$CI =& get_instance();

		$CI->load->helper('download');					// 讀取download helper

		$files = file_get_contents($files_path); 		// 讀取檔案

		// 副檔名為空時，取得副檔名
		if($file_ext == '') {
			$file_ext = pathinfo($files_path, PATHINFO_EXTENSION);
		}

		// 判斷檔名是不是中文，是的話將UTF-8編碼轉成Big5，這是為了解決IE檔案名稱亂碼問題
		if ( mb_strlen($files_name, 'Big5') != strlen($files_name) ) {
		    $files_name = iconv('UTF-8', 'Big5', $files_name);
		}

		$files_name = $files_name.".".$file_ext;	// 定義檔案名稱

		//產生伺服器的標頭，下載檔案
		force_download($files_name,$files);
	}
}

/**
 * 網路爬蟲
 *
 * @param	string	$url				要抓的網址
 * @return	array     					抓回來的資料
 */

if ( ! function_exists('muki_curl')) {
	function muki_curl($url) {
	    //curl connection
	    $ch = curl_init();

	    curl_setopt($ch, CURLOPT_URL,$url);
	    curl_setopt($ch, CURLOPT_RETURNTRANSFER,1);
	    $return = curl_exec($ch);
	    curl_close ($ch);

	    return $return;
	}
}

/**
 * Android推播 (一次可傳送100筆)
 *
 * @param mixed  $device_id 裝置ID (可為字串陣列或單一字串)
 * @param string $topic     推播標題
 * @param string $content   推播內容
 */

if ( ! function_exists('muki_android_push')) {
    function muki_android_push($device_id, $topic, $content) {
		$CI =& get_instance();

		$broadcast_id = array();
		$data = array();

		$url = $CI->config->item('android_url');
		$apiKey = $CI->config->item('android_key');

        if(is_array($device_id)) {
            $broadcast_id = $device_id;
        } else {
            $broadcast_id[] = $device_id;
        }

		$data = array(
			'title' => $topic,
            'content' => $content
		);

		$fields = array('registration_ids' => $broadcast_id,
						'time_to_live' => 0,
						'delay_while_idle' => true,
						'data' => $data);
		$headers = array('Authorization: key='.$apiKey , 'Content-Type: application/json');

		//curl connection
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));

		$result = curl_exec($ch);
        curl_close($ch);

        if($result === FALSE) {
            return FALSE;
        } else {
            return TRUE;
        }

        /*  測試用
        if($result === FALSE) {
			die('Curl failed: ' . curl_error($ch));
		}else{
			echo '<p>' . $result . '</p>';
		}
		*/
	}
}

/**
 * iOS推播 (一次可傳送30筆)
 *
 * @param mixed  $device_id 裝置ID (可為字串陣列或單一字串)
 * @param string $topic     推播標題
 * @param string $content   推播內容
 * @param string $badge     未讀數量
*/

if ( ! function_exists('muki_ios_push')) {
    function muki_ios_push($device_id, $topic, $content, $badge = 0) {
        $CI =& get_instance();

        if(!is_array($device_id)) {
            $device_id = array($device_id);
        }

		$passphrase = $CI->config->item('ios_key');
        $socket_url = $CI->config->item('ios_url');

		$ctx = stream_context_create();
		stream_context_set_option($ctx, 'ssl', 'local_cert', 'assets/ck.pem');
		stream_context_set_option($ctx, 'ssl', 'passphrase', $passphrase);
		$fp = stream_socket_client($socket_url, $err, $errstr, 60, STREAM_CLIENT_CONNECT|STREAM_CLIENT_PERSISTENT, $ctx);

		if(!$fp){
			exit("Failed to connect: $err $errstr" . PHP_EOL);
		}

        foreach($device_id as $deviceToken) {
            $body['aps'] = array(
                'content-available' => 1,    // 此參數表示無聲背景推播
                'alert' => array(
                    'title' => $topic,
                    'body' => $content
                ),
                'badge' => $badge,
                'sound' => 'default'
            );

            $payload = json_encode($body);
            $msg = chr(0) . pack('n', 32) . pack('H*', $deviceToken) . pack('n', strlen($payload)) . $payload;
            $result = fwrite($fp, $msg, strlen($msg));

            if (!$result){
                echo 'Message not delivered' . PHP_EOL;
            }else{
                echo 'Message successfully delivered' . PHP_EOL;
            }
        }

		fclose($fp);
	}
}

/**
 * FCM推播
 *
 * @param mixed  $device_id 裝置ID (可為字串陣列或單一字串)
 * @param string $topic     推播標題
 * @param string $content   推播內容
 */

if ( ! function_exists('muki_fcm_push')) {
    function muki_fcm_push($device_id, $topic, $content, $badge = 1) {
		$CI =& get_instance();

		$broadcast_id = array();

		$url = $CI->config->item('fcm_url');
		$apiKey = $CI->config->item('fcm_key');

		$notification = array(
			'body'         => $content,
			'title'        => $topic,
			'sound'        => 'default'
		);
		$fields = array(
			'priority'     => 'high',
			'notification' => $notification
		);

		if(is_array($device_id)){
			if(count($device_id) > 1){
				$fields['registration_ids'] = $device_id;
			}
			else{
				$fields['to'] = $device_id[0];
			}
		}
		else{
			$fields['to'] = $device_id;
		}

		//處理 badge
		if(is_array($badge)){
			if(isset($fields['to']) && isset($badge[$fields['to']])){
				$fields['data'] = array(
					'badge' => ($badge[$fields['to']] < 99?$badge[$fields['to']]:99)
				);
				$fields['notification']['badge'] = ($badge[$fields['to']] < 99?$badge[$fields['to']]:99);
			}
			else{
				$fields['data'] = array(
					'badge' => 1
				);
				$fields['notification']['badge'] = 1;
			}
		}
		else{
			$fields['data'] = array(
				'badge' => 1
			);
			$fields['notification']['badge'] = 1;
		}

        if (version_compare(phpversion(), '5.4.0', '>=')) {
            $fields = json_encode($fields,JSON_UNESCAPED_UNICODE);
        } else {
            $fields = json_encode($fields);
        }

		$headers = array('Authorization: key='.$apiKey , 'Content-Type: application/json');

		//curl connection
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);

		$result = curl_exec($ch);
        $errno = curl_errno($ch);
        $info = curl_getinfo($ch);
        curl_close($ch);

        if($result === FALSE) {
            return FALSE;
        } else {
            return TRUE;
        }

        /*//測試用
        if($result === FALSE) {
			die('Curl failed: ' . curl_error($ch));
		}else{
			echo '<p>' . $result . '</p>';
		}*/
	}
}

/**
 * 呼叫自訂function
 *
 * @param   string $function_name    function名稱
 * @return  mixed
*/

if ( ! function_exists('muki_call_function')) {
	function muki_call_function($function_name) {
		$CI =& get_instance();

		$get_args = func_get_args();
		$args = (func_num_args() > 1) ? array_splice($get_args, 1) : null;
		if (is_null($args)) {
			return call_user_func($function_name);
		} else {
			$CI->load->helper('array');
			$array_depth = muki_array_depth($args);		// 取得陣列層數

			// 如果不是單維陣列將其轉成單維
			if($array_depth > 1) {
				$tmp_args = array();
				foreach ($args as $key => $value) {
					$tmp_args = $value;
				}
				$args = $tmp_args;
			}

			return call_user_func_array($function_name, $args);
		}
	}
}

/**
 * 呼叫CSRF資訊
 *
 * @return  array
*/

if ( ! function_exists('muki_get_csrf')) {
	function muki_get_csrf() {
		$CI =& get_instance();

		$data = array(
			'name' => $CI->security->get_csrf_token_name(),
		    'hash' => $CI->security->get_csrf_hash()
		);

		return $data;
	}
}

/**
 * 資料整理
 *
 * @param   array 	$data    		資料陣列
 * @param   array 	$append_data    要增加的欄位資料
 * @param   array 	$unset_field    要刪除的欄位名稱
 * @param   int 	$xss_status    	XSS防護狀態(0:不啟用、1啟用)
 * @return  array
*/

if ( ! function_exists('muki_data_arrange')) {
	function muki_data_arrange($data,$append_data=array(),$unset_field=array(),$xss_status=0) {
		$CI =& get_instance();
		// 有定義要增加的資料就插入陣列
		if($append_data) {
			$data = array_merge($data,$append_data);
		}

		// 有定義不要的欄位就刪除掉
		if($unset_field) {
			$unset_data = array();
			foreach ($unset_field as $key => $value) {
				unset($data[$value]);
			}
		}

		// 有啟動XSS防護就做XSS防護
		if($xss_status == 1) {
			$data = $CI->security->xss_clean($data);
		}

		return $data;
	}
}

/**
 * 資料整理 - XSS過濾
 *
 * @param   array 	$data    		資料陣列
 * @param   array 	$append_data    要增加的欄位資料
 * @param   array 	$unset_field    要刪除的欄位名稱
 * @param   int 	$xss_status    	XSS防護狀態(0:不啟用、1啟用)
 * @return  array
*/

if ( ! function_exists('muki_data_xssclean')) {
	function muki_data_xssclean($data,$unset_field=array(),$xss_status=0) {
		$CI =& get_instance();
		$not_clean_data = array();

		// 有定義不要的欄位就刪除掉
		if($unset_field) {
			$unset_data = array();
			foreach ($unset_field as $key => $value) {
				// 紀錄不做xss過濾的資料
				$not_clean_data[$value] = $data[$value];

				// 刪除該資料
				unset($data[$value]);
			}
		}

		$data = $CI->security->xss_clean($data);
		$data = array_merge($data, $not_clean_data);

		return $data;
	}
}

/**
 * 生成QRcode
 *
 * @param   String 	$url          網址
 * @param   int 	$widthHeight  圖片寬高度(預設為150)
 * @param   String 	$EC_level     容錯級別(L、M、Q、H，預設為L)
 * @param   int 	$margin
 * @return  String                GOOGLE API QRcode圖片網址
*/

if ( ! function_exists('muki_generate_QRcode'))
{
	function muki_generate_QRcode($url,$widthHeight=150,$EC_level='L',$margin=0)
	{
		$url = urlencode($url);
		$Qrcode_url = "http://chart.apis.google.com/chart?chs={$widthHeight}x{$widthHeight}&cht=qr&chld={$EC_level}|{$margin}&chl={$url}";

		return $Qrcode_url;
	}
}

/**
 * 取得地址座標
 *
 * @param   String 	$addr          	地址
 * @return  array                  	回傳資料
 *										lng : 經度(小數點後6位)
 *										lat : 緯度(小數點後6位)
 *										accurate_lng : 經度(完整)
 *										accurate_lat : 緯度(完整)
 *										bounds : 檢視範圍
 *										type : 地點類型
 /
*/

if ( ! function_exists('muki_get_coordinates'))
{
	function muki_get_coordinates($addr)
	{
		// 讀取number helper
		$CI =& get_instance();
		$CI->load->helper('number');

		$addr_latlng = array(); //用來存抓到的經緯度

		$addr_str = $addr;
		$addr_str_encode = urlencode($addr);
		$url = "https://maps.googleapis.com/maps/api/geocode/json"
			."?sensor=true&language=zh-TW&region=tw&address=".$addr_str_encode;
		$url.="&key=AIzaSyAWbft7akiyJB-HgyND1VZH1_SehvHILSQ";
		$geo = file_get_contents($url);
		$geo = json_decode($geo,true);
		$geo_status = $geo['status'];
		if($geo_status=="OVER_QUERY_LIMIT"){
			return "OVER_QUERY_LIMIT";
		}
		if($geo_status!="OK") {
			return "NOT OK";
		}

		$geo_address = $geo['results'][0]['formatted_address'];
		$num_components = count($geo['results'][0]['address_components']);

		//郵遞區號、經緯度
		$geo_zip = $geo['results'][0]['address_components'][$num_components-1]['long_name'];

		// bounds存在才紀錄
		$geo_bounds = '';
		if(isset($geo['results'][0]['geometry']['bounds'])) {
			$geo_bounds = $geo['results'][0]['geometry']['bounds'];
		}

		$geo_lat = muki_floor_dec($geo['results'][0]['geometry']['location']['lat'],6);
		$geo_lng = muki_floor_dec($geo['results'][0]['geometry']['location']['lng'],6);
		$accurate_lat = $geo['results'][0]['geometry']['location']['lat'];
		$accurate_lng = $geo['results'][0]['geometry']['location']['lng'];
		$geo_location_type = $geo['results'][0]['geometry']['location_type'];
		/*
		location_type 會儲存指定位置的其他相關資料，目前支援的值如下：

		"ROOFTOP" 會指出傳回的結果是精準的地理編碼，因為結果中位置資訊的精確範圍已縮小至街道地址。
		"RANGE_INTERPOLATED" 表示傳回的結果反映的是插入在兩個精確定點之間 (例如十字路口) 的約略位置 (通常會在街道上)。如果 Geocoder 無法取得街道地址的精確定點地理編碼，就會傳回插入的結果。
		"GEOMETRIC_CENTER" 表示傳回的結果是結果的幾何中心，包括折線 (例如街道) 和多邊形 (區域)。
		"APPROXIMATE" 表示傳回的結果是約略位置。
		*/
		//if($geo_location_type!="ROOFTOP") continue;

		$addr_latlng = array(
			'lat' => $geo_lat,
			'lng' => $geo_lng,
			'accurate_lat' => $accurate_lat,
			'accurate_lng' => $accurate_lng,
			'bounds' => $geo_bounds,
			'type' => $geo_location_type
		);

		return $addr_latlng;
	}
}

/**
 * 計算直線距離
 *
 * @param	float	$lat1			經度1
 * @param	float	$lng1			緯度1
 * @param	float	$lat2 			經度2
 * @param	float	$lng2 			緯度2
 * @return	float     				距離
 */
if ( ! function_exists('muki_distance'))
{
	function muki_distance($lat1, $lng1, $lat2, $lng2){
		// 將角度轉為狐度
		$radLat1 = deg2rad($lat1); // deg2rad()函數將角度轉換為弧度
		$radLng1 = deg2rad($lng1);
		$radLat2 = deg2rad($lat2);
		$radLng2 = deg2rad($lng2);
		$a = $radLat1-$radLat2;
		$b = $radLng1-$radLng2;
		$s = 2*asin(sqrt(pow(sin($a/2),2)+cos($radLat1)*cos($radLat2)*pow(sin($b/2),2)))*6378.137*1000;
		//轉換為公里
		$s = round(($s/1000),2);

		return $s;
	}
}

/**
 * 計算總距離
 *
 * @param	float	$lat1			經度1
 * @param	float	$long1			緯度1
 * @param	float	$lat2 			經度2
 * @param	float	$long2 			緯度2
 * @return	float     				距離
 */

if ( ! function_exists('muki_distVincenty'))
{
	function muki_distVincenty($lat1, $long1, $lat2, $long2)
	{
	    $a = 6378137;
	    $b = 6356752.314245;
	    $f = 1/298.257223563;
	    $L = deg2rad($long2 - $long1);
	    $U1 = atan((1 - $f) * tan(deg2rad($lat1)));
	    $U2 = atan((1 - $f) * tan(deg2rad($lat2)));
	    $sinU1 = sin($U1);
	    $cosU1 = cos($U1);
	    $sinU2 = sin($U2);
	    $cosU2 = cos($U2);
	    $lambda = $L;
	    $iterLimit = 100;
	    do {
	        $sinLambda = sin($lambda);
	        $cosLambda = cos($lambda);
	        $sinSigma = sqrt(($cosU2 * $sinLambda) * ($cosU2 * $sinLambda) + ($cosU1 * $sinU2 - $sinU1 * $cosU2 * $cosLambda) * ($cosU1 * $sinU2 - $sinU1 * $cosU2 * $cosLambda));
	        if( $sinSigma == 0 ) {
	            return 0;
	        }
	        $cosSigma = $sinU1 * $sinU2 + $cosU1 * $cosU2 * $cosLambda;
	        $sigma = atan2($sinSigma, $cosSigma);
	        $sinAlpha = $cosU1 * $cosU2 * $sinLambda / $sinSigma;
	        $cosSqAlpha = 1 - $sinAlpha * $sinAlpha;
	        if( $cosSqAlpha == 0 ) {
	            $cos2SigmaM = 0;
	        } else {
	            $cos2SigmaM = $cosSigma - 2 * $sinU1 * $sinU2 / $cosSqAlpha;
	        }
	        $C = $f / 16 * $cosSqAlpha * (4 + $f * (4 - 3 * $cosSqAlpha));
	        $lambdaP = $lambda;
	        $lambda = $L + (1 - $C) * $f * $sinAlpha * ($sigma + $C * $sinSigma * ($cos2SigmaM + $C * $cosSigma * (-1 + 2 * $cos2SigmaM * $cos2SigmaM)));
	    } while(abs($lambda - $lambdaP) > 0.000000000001 && --$iterLimit > 0);
	    if( $iterLimit == 0 ) {
	        return 0;
	    }
	    $uSq = $cosSqAlpha * ($a * $a - $b * $b) / ($b * $b);
	    $A = 1 + $uSq / 16384 * (4096 + $uSq * (-768 + $uSq * (320 - 175 * $uSq)));
	    $B = $uSq / 1024 * (256 + $uSq * (-128 + $uSq * (74 - 47 * $uSq)));
	    $deltaSigma = $B * $sinSigma * ($cos2SigmaM + $B / 4 * ($cosSigma * (-1 + 2 * $cos2SigmaM * $cos2SigmaM) - $B / 6 * $cos2SigmaM * (-3 + 4 * $sinSigma * $sinSigma) * (-3 + 4 * $cos2SigmaM * $cos2SigmaM)));
	    return $b * $A * ($sigma - $deltaSigma);
	}
}


/**
 * 取得樹資料
 *
 * @param   array   $search_data            要搜尋的資料
 * @param   int     $parent_id              父ID
 * @param   int     $parent_filed_name      父ID名稱
 * @return  array
 */

if ( ! function_exists('muki_get_tree_name')) {
    function muki_get_tree_data($search_data, $id, $parent_filed_name)
    {
        $result_data = array();

        foreach ($search_data as $key => $value) {
            // 有找到對應的父ID才處理
            if($value['id'] == $id) {
                $result_data = muki_get_tree_data($search_data, $value[$parent_filed_name], $parent_filed_name);

                $result_data[] = $value;
            }
        }

        return $result_data;
    }
}