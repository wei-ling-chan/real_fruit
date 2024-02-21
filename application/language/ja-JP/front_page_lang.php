<?php
defined('BASEPATH') OR exit('No direct script access allowed');
//日文, 請翻譯箭頭右側上引號內('')的文字內容
//例如 'bread_first' => '首頁',
//翻譯成 'bread_first' => 'フロントページ',

$lang['website_page'] = array(
  'index' => array(
    'bread_first' => 'ホームページ',
    'banner_title' => '毎回の回転<br>包装をより便利にする',
    'hot_title' => '人気商品',

    'more' => 'もっと詳しく知る',

    'feature' => array(
      'title' => '造葆包装機の特徴',
      'item1' => '台湾のオリジナルモデル',
      'item2' => '直立設計、コンパクトなボディ、スペース節約',
      'item3' => 'フルギアメカニカルプリンシプル',
      'item4' => 'ギア内部に食品グレードの潤滑油を使用',
      'item5' => '専用の成長記録システムを構築',
    ),

    'solution_title' => 'ソリューション',
    'news_title' => '最新ニュース',
    'about_title' => '私たちについて',
  ),
  'header' => array(
    'nav_inquiry' => 'お問い合わせ',
    'faq_btn' => '最初の購入',
    'search' => array(
      'title' => '商品検索',
      'confirm' => '確認',
      'cancel' => 'キャンセル'
    ),
    'default_banner_title' => '台湾のオリジナルモデル',
    'default_banner_subtitle' => '台湾の独自性を重視し、適切な機械を推奨します。',
  ),
  'footer' => array(
    'address' => '住所',
    'telphone' => '電話',
    'email' => 'メールボックス',
    'service_line' => 'オンラインカスタマーサービス',
    'service_tel' => '電話連絡先',
    'privacy_policy_desc'=>'この Web サイトでは、Cookie を使用して必要なユーザーの閲覧行動を収集し、
    より良い閲覧体験を提供できるようにしています。 このサイトを閲覧することにより、あなたは同意します',
    'privacy_policy_link'=>'オンラインのプライバシーに関する声明',
    'privacy_policy_close' => '閉じる'
  ),
  'about' => array(
    'bread_first' => 'ホームページ',
    'bread_second' => '会社概要',
    'history_title' => '歴史',
    'history_sub_title' => '私たちの歴史',
  ),
  'contact_us' => array(
    'bread_first' => 'ホームページ',
    'bread_second' => 'お問い合わせ',
    'form_title' => 'お問い合わせ',
    'form_caption' => 'ご質問やご意見がございましたら、次の情報をご記入の上、ご連絡ください。できるだけ早く返信いたします。よろしくお願いいたします',
    'form_row' => array(
      'username' => array(
        'label' => '名前',
        'placeholder' => 'メンバー名を入力してください',
      ),
      'email' => array(
        'label' => '電子メール',
        'placeholder' => '電子メールを入力してください',
      ),
      'company' => array(
        'label' => '会社名',
        'placeholder' => '会社名を入力してください',
      ),
      'tel' => array(
        'label' => '連絡先番号',
        'placeholder' => '連絡先番号を入力してください',
      ),
      'subject' => array(
        'label' => '件名',
        'placeholder' => '件名を入力してください',
      ),
      'content' => array(
        'label' => 'コンテンツ',
        'placeholder' => '意見の内容を入力してください',
      ),
    ),
    'form_submit' => '送信OK'
  ),
  'cart_list' => array(
    'bread_first' => 'ホームページ',
    'bread_second' => '問い合わせリスト',
    'table_title' => '問い合わせ一覧',
    'table_head' => array(
      'item' => 'アイテム',
      'picture' => '写真',
      'name' => '名前',
      'amount' => '数量',
      'operation' => '操作',
    ),
    'table_row' => array(
      'delete' => '削除'
    ),
    'form_row' => array(
      'product_name' => array(
        'label' => '商品名',
      ),
      'price' => array(
        'label' => '商品価格',
      ),

      'username' => array(
        'label' => '名前',
        'placeholder' => 'メンバー名を入力してください',
      ),
      'email' => array(
        'label' => '電子メール',
        'placeholder' => '電子メールを入力してください',
      ),
      'company' => array(
        'label' => '会社名',
        'placeholder' => '会社名を入力してください',
      ),
      'tel' => array(
        'label' => '連絡先番号',
        'placeholder' => '連絡先番号を入力してください',
      ),
      'subject' => array(
        'label' => '件名',
        'placeholder' => '件名を入力してください',
      ),
      'content' => array(
        'label' => 'コンテンツ',
        'placeholder' => '意見の内容を入力してください',
      ),
    ),
    'form_submit' => '送信OK'
  ),
  'product_list' => array(
    'bread_first' => 'ホームページ',
    'bread_second' => '商品リスト',
    'title' => '商品リスト',
    'list_tag' => '商品詳細',
    'list_tag_noproduct' => 'お楽しみに',
    'list_info_noproduct' => 'まだ商品がありません',
  ),
  'product_detailed' => array(
    'bread_first' => 'ホームページ',
    'bread_second' => '商品詳細',
    'category_button' => '商品カテゴリ',
    'product_model' => 'モデル',
    'product_introduction' => '製品紹介',
    'add_inquiry' => '問い合わせを追加',
    'sold_out' => '売り切れ',
    'video' => '関連動画',
    'product_description' => '商品説明',

    'application_title'=> '適用範囲',
    'application_subtitle'=> 'Applications',

    'product_notice' => '製品ノート',

    'product_specification' => array(
      'title' => 'モデル仕様と関連情報',
      'subtitle' => 'Product Specification',
      'device_tab'=>'機種仕様',
      'model'=>'型式',
      'optional_tab'=>'オプション',
      'video_tab'=>'映画'
    ),
    
    
    'product_feature' => '產品特色說明',
    'product_feature_subtitle' => 'Product Feature',

    // 'product_specification' => '製品仕様',
    'product_feature' => '製品機能の説明',
    'product_application' => '製品アプリケーションの説明',
    'product_file' => 'ファイルのダウンロード',
    'product_related' => array(
      'title' => '関連商品',
      'tag' => '商品詳細'
    ),
    'spec_array_title' => array(
      'spec1' => '包装形態',
      'spec2' => '充填量',
      'spec3' => '袋寸法（縦方向）',
      'spec4' => '袋寸法（幅方向）',
      'spec5' => '包装能力',
      'spec6' => '包装材料',
      'spec7' => '寸法',
      'spec8' => '正味重量',
      'spec9' => '電源',
      'spec10' => 'エアー使用量',
    )
  ),

  'product_application' => array(
    'introduction_subtitle' => 'Product Introduction',
    'info_title' => 'アプリケーションの説明',
    'info_subtitle' => 'Application Description',
    'feature' => array(
      'title' => 'アプリケーション機能の説明',
      'subtitle' => 'Application Feature',
      'devices_tab' =>'適用可能なデバイス',
      'videos_tab' =>'ビデオ'
    ),
    'related_title' =>'関連アプリケーション',
    'related_subtitle' =>'Related Application',
  ),

  'news_list' => array(
    'bread_first' => 'ホームページ',
    'bread_second' => '最新ニュース',
    'title' => '最新ニュース',
  ),
  'news_detailed' => array(
    'bread_first' => 'ホームページ',
    'bread_second' => 'メッセージリスト',
    'bread_third' => 'メッセージの内容',
  ),
  'tech' => array(
    'bread_first' => 'ホームページ',
    'bread_second' => '電子カタログ',
    'title' => '電子カタログ',
    'button_download' => 'ファイルをダウンロード',
    'button_more' => '詳細を見る',
  ),
  'tech_detailed' => array(
    'bread_first' => 'ホームページ',
    'bread_second' => '技術サポート',
    'bread_third' => '内容',
  ),
  'faq' => array(
    'bread_first' => 'ホーム',
    'bread_second' => 'FAQ',
    'company'=>'造葆株式会社',
    'title' => 'よくある質問',
    'subtitle' =>'最初の購入QA'

  ),
  'video' => array(
    'default_title' => 'Video'
  ),
  'album_list' => array(
    'bread_first' => 'ホームページ',
    'bread_second' => 'ポートフォリオ',
  ),
  'album_detailed' => array(
    'bread_first' => 'ホームページ',
    'bread_second' => 'ポートフォリオ',
  ),
  'privacy_policy' => array(
    'bread_first' => 'ホームページ',
    'bread_second' => 'プライバシーに関する声明',
  )
);