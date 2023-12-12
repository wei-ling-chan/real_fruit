<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------
| 定義各式片語
| -------------------------------------------------------------------
*/

$config['phrase'] = array(
	'status' => array('' => '全部', '0' => '關閉', '1' => '啟用'),
    'status_class' => array('0' => 'label-danger', '1' => 'label-success'),
    'whether' => array('' => '全部', '0' => '否', '1' => '是'),
    'whether_class' => array('0' => 'label-danger', '1' => 'label-success'),
    'process_status'=>array('' => '全部', '0' => '未處理', '1' => '已處理', '2' => '不處理'),
    'process_status_class' => array('0' => 'label-danger', '1' => 'label-success', '2' => 'label-warning'),
    'reply_status'=> array('0' => '待回覆','1' => '已回覆','2' => '不處理'),
    'reply_status_class' => array('0' => 'label-danger', '1' => 'label-success', '2' => 'label-warning'),
    'gender' => array(0 => '女', 1 => '男', 2 => '不填寫'),

    //reCAPTCHA
    'captcha_v3_code' => array('front_end' =>'6LeJU64fAAAAAM0dXGYi2osVckAKu2r3UmG9jo2e', 
        'backend' =>'6LeJU64fAAAAAHMb1FLtnf3JbK22tsR8R43FiAuy',
        'localvhost'=>'www.template.com', 'front_end_local' =>'6LcZIYwkAAAAAKLFhF9-VRO3qG2DndRezMRH8T8X', 
        'backend_local' =>'6LcZIYwkAAAAAInNbD7U-CvYXnrzhI2iIYReGqgv',
        'domain_name'=> 'ycseo.tw', 'user_account'=> 'ycb2bsem@gmail.com'),

    //banner列表
    'banner_type'=>array(''=>'全部','all'=>'所有頁面','default'=>'預設','home'=>'首頁','news'=>'最新消息','product'=>'產品頁',
        'about'=>'關於我們','contact'=>'聯絡我們','tech'=>'技術支援','inquire'=>'詢價單'),

    //navbar選單列表
    'navbar_type'=>array('default'=>'固定預設','user_defined'=>'自定義'),
    'sub_nav_type'=>array('0'=>'無/自訂 子選單','1'=>'單層子選單','9'=>'多層全部顯示'),
    'nav_page_type'=>array('user_defined'=>'自定義','about'=>'關於我們','news_category'=>'消息列表','news'=>'消息頁','product_category'=>'產品列表','product'=>'產品頁',
        'tech_list'=>'其他/支援 列表', 'tech_block'=>'其他/支援頁','contact'=>'聯絡我們'),

    // 產品資訊相關資料===============================================================================
    'product_category_level' => array(1 => '一層', 2 => '二層', 3 => '三層'),
    'product_spec_level' => array(0 => '無規格', 1 => '一層規格', 2 => '二層規格'),
    'temperature_level' => array(1 => '常溫', 2 => '冷藏', 3 => '冷凍'),
    'product_spec_name' => array('spec1'=>'封口方式：', 'spec2'=>'包裝容量：', 'spec3'=>'包裝成品尺寸：', 'spec4'=>'包裝速度：', 'spec5'=>'包裝材質：', 
        'spec6'=>'所需電力：', 'spec7'=>'機台尺寸：', 'spec8'=>'裝箱尺寸：', 'spec9'=>'機台淨重：', 'spec10'=>'機台毛重：'),

    //產品檔案類型
    'product_files_type' => array(''=>'未分類' ,1=>'型錄1', 2=>'型錄2', 3=>'附件1', 4=>'附件2', 5=>'附件3', 6=>'附件4'),

    'product_block_position' => array(1=>'產品敘述', 2=>'規格', 3=>'注意事項', 5=>'產品特色', 6=>'相關影片展示'),//, 4=>'檔案下載' 


    // 訂單資訊相關資料===============================================================================
    'check_checkout_record_type' => array('permanent_record' => '永久記錄', 'exit_restore' => '離開購物車時恢復預設'),

    // 定義訊息發送類型===============================================================================
    'message_send_type' => array('all_member' => '全站會員', 'custom_member' => '特定會員'),
    'message_send_type_class' => array('all_member' => 'label-info', 'custom_member' => 'label-success'),

    // 定義訊息發送狀態===============================================================================
    'message_send_status' => array('未發送', '發送中' ,'已發送'),
    'message_send_status_class' => array('label-danger', 'label-warning', 'label-success'),

    // 定義訊息標籤===============================================================================
    'message_label' => array(
        'mail' => array('[name]' => '名字'),
        'sms' => array('[name]' => '名字')
    ),

    // 定義常用回覆類型===============================================================================
    'message_common_reply_type' => array('1' => 'E-mail', '2' => 'sms'),
    'message_common_reply_type_class' => array('1' => 'label-info', '2' => 'label-success'),

    // 定義訊息傳送類型===============================================================================
    'message_send_method' => array('1' => '僅E-mail', '2'=>'僅簡訊', '3'=>'兩者皆有'),
    'message_send_method_class' => array('1' => 'label-info', '2'=>'label-info', '3'=>'label-success'),

    //訊息通知類型 =========================================
    'notice_type' => array('website'=>'站內信', 'fcm'=>'推播', /*'sms'=>'簡訊'*/),
    'is_read' => array('0'=>'未讀', '1'=>'已讀'),

    // 定義訊息發送類型===============================================================================
    'notice_send_type' => array('all_member' => '全站會員','custom_member' => '特定會員'),
    'notice_send_type_class' => array('all_member' => 'label-info','custom_member' => 'label-success'),

    // 定義訊息發送狀態===============================================================================
    'notice_send_status' => array('未發送', '發送中' ,'已發送'),
    'notice_send_status_class' => array('label-danger', 'label-warning', 'label-success'),

    // 定義訊息標籤===============================================================================
    'notice_label' => array(
        'website' => array('[name]' => '名字'),
        'fcm' => array('[name]' => '名字'),
        'mail' => array('[name]' => '名字'),
        'sms' => array('[name]' => '名字')
    ),

    // 定義期間標籤===============================================================================
    'period_status' => array('' => '全部', '0' => '未開始','1' => '進行中','2' => '已結束'),
    'period_status_class' => array('0' => 'label-warning','1' => 'label-success','2' => 'label-danger'),

    // 定義紅利取得類型===============================================================================
    'coin_get_type' => array('0' => '固定紅利', '1'=>'折數紅利'),
    'coin_get_type_class' => array('0' => 'label-info', '1'=>'label-success'),

    // 定義紅利有效類型===============================================================================
    'coin_effective_type' => array('1' => '有效天數', '2'=>'固定結算日期'),

    // 定義紅利類型===============================================================================
    'coin_type' => array('0' => '取得', '1'=>'使用'),
    'coin_type_class' => array('0' => 'label-success', '1'=>'label-danger'),

    // 定義紅利產生類型===============================================================================
    'coin_produce_status' => array('0' => '訂單產生', '1'=>'手動調整', '2'=>'自動紅利產生'),
    'coin_produce_status_class' => array('0' => 'label-info', '1'=>'label-success', '2'=>'label-warning'),

    // 定義紅利發送類型===============================================================================
    'coin_send_type' => array('all_member' => '全站會員','custom_member' => '特定會員','import_member' => '匯入會員'),
    'coin_send_type_class' => array('all_member' => 'label-info','custom_member' => 'label-success','custom_member' => 'label-primary'),

    // 定義紅利標籤===============================================================================
    'coin_label' => array(
        'mail' => array('[name]' => '名字','[coin]' => '取得紅利'),
        'sms' => array('[name]' => '名字','[coin]' => '取得紅利')
    ),

    // 定義coupon發送類型===============================================================================
    'coupon_send_type' => array('all_member' => '全站會員', 'custom_member' => '特定會員', 'import_member' => '匯入會員'),
    'coupon_send_type_class' => array('all_member' => 'label-info', 'custom_member' => 'label-success', 'import_member' => 'label-primary'),

    // 定義coupon發送狀態===============================================================================
    'coupon_send_status' => array('0' => '未發送', '1' => '發送中', '2' => '已發送'),
    'coupon_send_status_class' => array('0' => 'label-danger', '1' => 'label-info', '2' => 'label-success'),

    // 定義coupon折扣類型===============================================================================
    'coupon_discount_type' => array('1' => '滿額折扣', '2' => '滿額固定折扣'),
    'coupon_discount_type_class' => array('1' => 'label-info', '2' => 'label-success'),

    // 定義coupon使用狀態===============================================================================
    'coupon_use_status' => array('0' => '未使用', '1'=>'已使用', '2' => '已逾期'),
    'coupon_use_status_class' => array('0' => 'label-danger', '1' => 'label-success', '2' => 'label-warning'),

    // 定義coupon即將到期狀態===============================================================================
    'coupon_soon_status' => array('0' => '', '1'=>'即將到期'),

    // 定義coupon標籤===============================================================================
    'coupon_label' => array(
        'mail' => array('[name]' => '名字','[coupon]' => 'Coupon序號','[dateline]' => '使用期限','[discount]' => '折扣'),
        'sms' => array('[name]' => '名字','[coupon]' => 'Coupon序號','[dateline]' => '使用期限','[discount]' => '折扣')
    ),

    // 定義訂單狀態===============================================================================
    'orders_status' =>  array('0' => '未處理', '1' => '處理中', '2' => '可出貨', '3' => '已出貨', '4' => '拒收貨', '5' => '退貨', '9' => '取消訂單'),
    'orders_status_class' => array('0' => '', '1' => 'label-info', '2' => 'label-primary', '3' => 'label-success','4' => 'label-warning','5' => 'label-pink','9' => 'label-danger'),

    // 定義訂單付款方式===============================================================================
    // 'orders_payment_method' => array('atm' => 'ATM', 'cash' => '貨到付款', 'linepay' => 'LINE Pay'),
    'orders_payment_method' => array('credit' => '信用卡', 'remit' => '匯款', 'linepay' => 'LINE Pay', 'cash' => '貨到付款','atm' => 'ATM'),
    'orders_payment_method_class' => array('credit' => 'label-success', 'remit' => 'label-primary', 'linepay' => 'label-warning', 'cash' => 'label-info', 'atm' => 'label-pink'),


    // 定義訂單取件方式===============================================================================
    'orders_delivery_method' => array('home_delivery' => '宅配'/*, 'pickup' => '自取'*/),
    'orders_delivery_method_class' => array('home_delivery' => 'label-success'/*, 'pickup' => 'label-primary'*/),

    // 定義訂單發票類型===============================================================================
    'orders_invoice_type' => array('1' => '二聯式發票', '2' => '三聯式發票', '3' => '捐贈發票'),
    'orders_invoice_type_class' => array('0' => 'label-success','1' => 'label-primary','3' => 'label-info'),

    // 定義訂單付款狀態===============================================================================
    'orders_payment_status' => array('0' => '未付款', '1' => '已付款', '9' => '退款'),
    'orders_payment_status_class' => array('0' => 'label-warning','1' => 'label-success','9' => 'label-danger'),

    // 定義訂單明細產品類型狀態===============================================================================
    'orders_detail_product_type' => array('1' => '一般產品', '2' => '加購產品', '3' => '贈品'),

    // 定義支援列表顯示類型===============================================================================
    'block_status_type' => array('0' => '只使用內容文字編輯器', '1' => '自訂列表', '2' => '圖片列表', '3'=>'卡片列表', '4' => '表格列表', '5'=> '內嵌iframe卡片',
     '6' => '內嵌iframe滿版', '7' => '影片列表', '8' => '部落格'),

    // 定義文章等頁面顯示類型===============================================================================
    'page_style_type' => array('default' => '系統預設', 'static_page' => '靜態HTML', 'dynamic_block' => '動態生成區塊'),

    // 定義支援內容顯示類型===============================================================================
    'content_status_type' => array('0' => '只顯示於分類列表頁', '1' => '連結顯示個別內容頁'),





    // 預設上傳路徑 & 後台顯示縮圖尺寸===============================================================================
    'upload_path' => '/assets/uploads',
    'cms_thumb_size' => 100,

    // 檔案上傳資料夾===============================================================================
    'upload_dir_list' => array(
        'ori' => 'ori',                             // 原圖
        'logo' => 'logo',                           // logo
        'files' => 'files',                         // 檔案(有分類)
        'files_single' => 'files_single',           // 檔案(無分類)
    ),

    //　圖片尺寸===============================================================================
    'pic_size_list' => array(
        'cms_thumb' => '60x60',                     // 後台縮圖
        'index_banner_pc' => '1920x750',            // 首頁橫幅 - pc
        'banner_pc' => '1920x750',
        'index_banner_mobile' => '1920x750',        // 首頁橫幅 - mobile
        'news_list_pic' => '200x200',               // 最新消息(有分類)
        'news_pic' => '600x400',                    // 最新消息(無分類)
        'member_pic' => '200x200',                  // 會員
        'product_category_pic' => '150x150',         // 產品分類圖片
        'product_category_icon' => '150x150',         // 產品分類小圖片
        'product_category2_pic' => '600x400',        // 產品次分類圖片
        'product_picture_pic' => '620x410',         // 產品圖片
        'orders_detail_picture_pic' => '200x200',   // 訂單明細圖片
        'chat_pic' => '200x200',                    // 聊聊圖片
        'question_pic' => '200x200',                // 問卷圖片
        'catalog_pic' => '290x410',                 // 型錄圖片
        'tech_pic' => '400x400',                        // 技術支援
        'tech_tag_icon' => '75x75',                 // 技術支援分類圖示

        'default_icon' => '75x75',                // 預設icon尺寸
        'default_md_pic' => '600x500',            // 預設md尺寸
        'default_sm_pic' => '400x400'             // 預設sm尺寸

    )
);
