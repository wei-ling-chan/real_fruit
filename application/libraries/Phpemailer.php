<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * PHPMailer - 常用方法
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

require_once APPPATH . '/third_party/PHPMailer/PHPMailerAutoload.php';

class Phpemailer extends PHPMailer {

    public function __construct(array $config = array())
    {
        parent::__construct();

        // 分配 CodeIgniter 的資源
        $this->CI =& get_instance();

        /** 預設控制項
         *
         * protocol : 電子郵件協定，預設為smtp
         * SMTPAuth : 取用smtp驗證
         * SMTPSecure : 簡單郵件傳輸(SMTP)加密
         * Host : 伺服器位址
         * Port : 連接埠
         * CharSet : 字元集 (utf-8，iso-8859-1...等)
         * Username : 使用者帳號
         * Password : 使用者密碼
         * From : 寄件人信箱
         * FromName : 寄件人名稱
         * IsHTML : 是否傳送HTML編碼
         * SMTPDebug : 啟動smtp偵錯模式
         *
        **/
        $default_config = array(
            'protocol' => $this->CI->config->item('protocol'),
            'SMTPAuth' => 'true',
            'SMTPSecure' => $this->CI->config->item('smtp_crypto'),
            'Host' => $this->CI->config->item('smtp_host'),
            'Port' => $this->CI->config->item('smtp_port'),
            'CharSet' => $this->CI->config->item('charset'),
            'Username' => $this->CI->config->item('smtp_user'),
            'Password' => $this->CI->config->item('smtp_pass'),
            'From' => $this->CI->config->item('smtp_user'),
            'FromName' => $this->CI->config->item('sender_name'),
            'IsHTML' => TRUE,
            'SMTPDebug' => 0
        );

        // 合併控制項
        $config = array_merge($default_config,$config);

        // 初始化
        $this->initialize($config);
    }

/**
 * 優先初始化
 *
 * @param   array       $config
 * @return  PHPExcel
 */

    public function initialize($config = array())
    {
        foreach ($config as $key => $val) {
            if (isset($this->$key) AND $val != '') {
                // 判斷該參數是不是一個方法，是的話執行方法，反之賦予參數值
                if (method_exists($this, $key)) {
                    $this->$key($val);
                } else {
                    $this->$key = $val;
                }
            } else {
                switch ($key) {
                    case 'protocol':
                        // 取用smtp
                        if($val == 'smtp') {
                            $this->IsSMTP();
                        }

                    break;
                }
            }
        }

        return $this;
    }

/**
 * 設定副本
 *
 * @param   mixed       $mail_list    接收者email
 */
    public function set_cc($mail_list)
    {
        // 設定一個或多個副本
        if(is_array($mail_list)) {
            foreach ($mail_list as $key => $value){
                $this->AddCC($value);
            }
        } else {
            $this->AddCC($mail_list);
        }
    }

/**
 * 設定密件副本
 *
 * @param   mixed       $mail_list  接收者email
 */
    public function set_bcc($mail_list)
    {
        // 設定一個或多個密件副本
        if(is_array($mail_list)) {
            foreach ($mail_list as $key => $value){
                $this->AddBCC($value);
            }
        } else {
            $this->AddBCC($mail_list);
        }
    }

/**
 * 設定檔案附件
 *
 * @param   array       $attachment_data    檔案附件
 */
    public function set_attachment($attachment_data=array())
    {
        foreach($attachment_data as $key => $value) {
            // 定義檔案路徑及名稱
            $file_path = $value['file_path'];
            $file_name = isset($value['file_name']) ? $value['file_name'] : '';

            // 增加附件
            $this->AddAttachment($file_path, $file_name);
        }
    }

/**
 * 寄信
 *
 * @param   mixed       $mail_list  接收者email
 * @param   string      $subject    主旨
 * @param   string      $content    內容
 * @return  PHPExcel
 */

    public function send_mail($mail_list,$subject,$content) {
        // 定義信件主旨
        $this->Subject = $subject;
        // 判斷是寄群發還是單發
        if(is_array($mail_list)) {
            // 群發信件處理
            foreach ($mail_list as $receiver_mail) {
                // 增加寄件者地址
                $this->AddAddress($receiver_mail);

                // 定義信件內容
                $this->Body =  $this->msgHTML($content);
                // 寄信並檢查是否成功
                if (!$this->Send()) {
                    return 'Phpemailer Error: ' . $this->ErrorInfo;
                }

                // 清除使用者欄位，為下一封信做準備
                $this->ClearAddresses();
            }
            
        } else {
            // 增加寄件者地址
            $this->AddAddress($mail_list);

            // 定義信件內容
            $this->Body = $this->msgHTML($content);
            
            // 寄信並檢查是否成功
            if (!$this->Send()) {
                return 'Phpemailer Error: ' . $this->ErrorInfo;
            }

            // 清除使用者欄位，為下一封信做準備
            $this->ClearAddresses();
        }
        // 成功時直接返回
        return;
    }
}