<?php
defined('BASEPATH') OR exit('No direct script access allowed');
//中文

$lang['website_page'] = array(
  'index' => array(
    'bread_first' => '首頁',
    'hot_title' => '熱門產品',
    'solution_title' => '解決方案',
    'news_title' => '最新消息',
    'about_title' => '關於我們',
  ),
  'header' => array(
    'nav_inquiry' => '詢價',
    'search' => array(
      'title' => '搜尋產品',
      'confirm' => '確認',
      'cancel' => '取消'
    ),
    'logout' => '登出',
  ),
  'footer' => array(
    'address' => '地址',
    'telphone' => '電話',
    'email' => '信箱',
    'service_line' => '線上客服',
    'service_tel' => '電話聯繫',  
    'privacy_policy_desc'=>'此網站使用cookies蒐集必要的使用者瀏覽行為，以讓我們能為您提供更好的瀏覽體驗。 瀏覽本網站，即表示您同意 ',
    'privacy_policy_link'=>'線上隱私權聲明',
    'privacy_policy_close'=>'關閉'    
  ),
  'about' => array(
    'bread_first' => '首頁',
    'bread_second' => '公司簡介',
    'history_title' => '歷史沿革'
  ),
  'contact_us' => array(
    'bread_first' => '首頁',
    'bread_second' => '聯絡我們',
    'form_title' => '聯絡我們',
    'form_caption' => '若您有任何問題或意見反應，請填寫以下資料與我們聯絡，我們會盡速為您回覆，謝謝',
    'form_row' => array(
      'username' => array(
        'label' => '姓名',
        'placeholder' => '請輸入會員姓名',
      ),
      'email' => array(
        'label' => '電子信箱',
        'placeholder' => '請輸入電子信箱',
      ),
      'company' => array(
        'label' => '公司名稱',
        'placeholder' => '請輸入公司名稱',
      ),   
      'tel' => array(
        'label' => '聯絡電話',
        'placeholder' => '請輸入聯絡電話',
      ),   
      'subject' => array(
        'label' => '主旨',
        'placeholder' => '請輸入主旨',
      ),   
      'content' => array(
        'label' => '內容',
        'placeholder' => '請輸入意見內容',
      ),
      'subscribe_mailchimp' => '我們將不定期發佈電子報，是否想要訂閱電子報，第一時間收到最新資訊？'      
    ),
    'form_submit' => '確定送出'
  ),
  'cart_list' => array(
    'bread_first' => '首頁',
    'bread_second' => '詢價單',
    'table_title' => '詢價單',
    'table_head' => array(
      'item' => '項目',
      'picture' => '圖片',
      'name' => '名稱',
      'amount' => '數量',      
      'operation' => '操作',      
    ),
    'table_row' => array(
      'delete' => '刪除'
    ),
    'form_row' => array(
      'product_name' => array(
        'label' => '商品名稱',
      ),
      'price' => array(
        'label' => '商品價錢',
      ),

      'username' => array(
        'label' => '姓名',
        'placeholder' => '請輸入會員姓名',
      ),
      'email' => array(
        'label' => '電子信箱',
        'placeholder' => '請輸入電子信箱',
      ),
      'company' => array(
        'label' => '公司名稱',
        'placeholder' => '請輸入公司名稱',
      ),       
      'tel' => array(
        'label' => '聯絡電話',
        'placeholder' => '請輸入聯絡電話',
      ),   
      'subject' => array(
        'label' => '主旨',
        'placeholder' => '請輸入主旨',
      ),   
      'content' => array(
        'label' => '內容',
        'placeholder' => '請輸入意見內容',
      ),               
    ),
    'form_submit' => '確定送出'
  ),
  'product_list' => array(
    'bread_first' => '首頁',
    'bread_second' => '產品列表',
    'title' => '產品列表',
    'list_tag' => '詳細商品',
    'list_tag_noproduct' => '敬請期待',
    'list_info_noproduct' => '尚無產品',
  ),
  'product_detailed' => array(
    'bread_first' => '首頁',
    'bread_second' => '產品明細',
    'category_button' => '產品分類',
    'product_model' => '型號',
    'product_introduction' => '產品介紹',
    'add_inquiry' => '加入詢價',
    'sold_out' => '銷售一空',
    'video' => '相關影片',
    'product_description' => '產品敘述',
    'product_notice' => '產品注意事項',
    'product_specification' => '產品規格說明',
    'product_feature' => '產品特色說明',
    'product_application' => '產品用途說明',
    'product_file' => '檔案下載',
    'product_related' => array(
      'title' => '相關產品',
      'tag' => '詳細商品'
    ),
  ),
  'news_list' => array(
    'bread_first' => '首頁',
    'bread_second' => '最新消息',
    'title' => '最新消息',
  ),
  'news_detailed' => array(
    'bread_first' => '首頁',
    'bread_second' => '消息列表',
    'bread_third' => '消息內容',
  ),
  'tech' => array(
    'bread_first' => '首頁',
    'bread_second' => '電子型錄',
    'title' => '電子型錄',
    'button_download' => '下載檔案', 
    'button_more' => '了解更多',  
  ),
  'faq' => array(
    'bread_first' => '首頁',
    'bread_second' => '常見問題',
    'title' => '常見問題',    
  ),    
  'tech_detailed' => array(
    'bread_first' => '首頁',
    'bread_second' => '技術支援',
    'bread_third' => '內容',
  ),
  'video' => array(
    'default_title' => '影片'
  ),
  'album_list' => array(
    'bread_first' => '首頁',
    'bread_second' => '作品集',
  ),
  'album_detailed' => array(
    'bread_first' => '首頁',
    'bread_second' => '作品集',
  ),
  'privacy_policy' => array(
    'bread_first' => '首頁',
    'bread_second' => '隱私權聲明',    
  )    
);