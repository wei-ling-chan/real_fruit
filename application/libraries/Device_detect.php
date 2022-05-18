<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

require_once APPPATH . '/third_party/Mobile_Detect/Mobile_Detect.php';

/**
 * Mobile_Detect - 移動設備偵測常用方法
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

class Device_detect extends Mobile_Detect
{

    public function __construct(array $config = array())
    {
        parent::__construct();
    }

 /**
 * 判斷裝置是否為手機
 *
 * @return boolen
 */
    public function is_mobile()
    {
    	if($this->isMobile() && !$this->isTablet()) {
    		return TRUE;
    	} else {
    		return FALSE;
    	}
    }

/**
 * 判斷裝置是否為平板
 *
 * @return boolen
 */
    public function is_tablet()
    {
    	if($this->isTablet()) {
    		return TRUE;
    	} else {
    		return FALSE;
    	}
    }

 /**
 * 判斷裝置是否為移動裝置(手機或平板)
 *
 * @return boolen
 */

    public function is_mobile_device()
    {
    	if($this->isMobile()) {
    		return TRUE;
    	} else {
    		return FALSE;
    	}
    }

 /**
 * 判斷裝置系統是否為IOS
 *
 * @return boolen
 */

    public function is_ios()
    {
    	if($this->isiOS('iOS')) {
    		return TRUE;
    	} else {
    		return FALSE;
    	}
    }

 /**
 * 判斷裝置系統是否為android
 *
 * @return boolen
 */

    public function is_androidos()
    {
    	if($this->is('AndroidOS')) {
    		return TRUE;
    	} else {
    		return FALSE;
    	}
    }

// --------------------------------------------------------------------

}