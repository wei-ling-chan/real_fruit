<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');
class Tools_curl extends CI_Controller {
    // 自動紅利通知
    public function auto_coin_notice()
    {
         $this->load->library('shopping/coin');

         $this->coin->birthday_coin();            // 生日紅利
         $this->coin->first_purchase_coin();      // 首購紅利
    }

    // 自動coupon通知
    public function auto_coupon_notice()
    {
    	 $this->load->library('shopping/coupon');

    	 $this->coupon->birthday_coupon();			  // 生日coupon
	     $this->coupon->first_purchase_coupon();	  // 首購coupon
    }

    // 手動coupon通知
    public function manual_coupon_notice()
    {
        $this->load->library('shopping/coupon');

        // 一次處理200筆手動coupon
		$data = $this->coupon->manual_coupon(200);
    }

    // 訊息通知
    public function message_notice()
    {
        //寄發 coupon
        $this->load->library('message');

        // 一次處理200筆訊息發送
        $data = $this->message->message_send(200);
    }

    // 推播通知 (5分鐘一次)
    public function notice_fcm()
    {
        //載入通知 library
        $this->load->library('notice');

        // 一次處理100筆訊息發送
        $data = $this->notice->notice_fcm(100);
    }
}
?>