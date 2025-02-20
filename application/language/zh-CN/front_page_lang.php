<?php
defined('BASEPATH') OR exit('No direct script access allowed');
//中文

$lang['website_page'] = array(
  'index' => array(
    'bread_first' => '首页',
    'hot_title' => '热门产品',
    'solution_title' => '解决方案',
    'news_title' => '最新消息',
    'about_title' => '关于我们',
  ),
  'header' => array(
    'nav_inquiry' => '询价',
    'search' => array(
      'title' => '搜索产品',
      'confirm' => '确认',
      'cancel' => '取消'
    ),
    'logout' => '登出',
  ),
  'footer' => array(
    'address' => '地址',
    'telphone' => '电话',
    'email' => '邮箱',
    'service_line' => '在线客服',
    'service_tel' => '电话联系',  
    'privacy_policy_desc'=>'此网站使用cookies收集必要的用户浏览行为，以让我们能为您提供更好的浏览体验。 浏览本网站，即表示您同意 ',
    'privacy_policy_link'=>'在线隐私权声明',
    'privacy_policy_close'=>'关闭'    
  ),
  'about' => array(
    'bread_first' => '首页',
    'bread_second' => '公司简介',
    'history_title' => '历史沿革'
  ),
  'contact_us' => array(
    'bread_first' => '首页',
    'bread_second' => '联系我们',
    'form_title' => '联系我们',
    'form_caption' => '若您有任何问题或意见反馈，请填写以下资料与我们联系，我们会尽速为您回复，谢谢',
    'form_row' => array(
      'username' => array(
        'label' => '姓名',
        'placeholder' => '请输入会员姓名',
      ),
      'email' => array(
        'label' => '电子邮箱',
        'placeholder' => '请输入电子邮箱',
      ),
      'company' => array(
        'label' => '公司名称',
        'placeholder' => '请输入公司名称',
      ),   
      'tel' => array(
        'label' => '联系电话',
        'placeholder' => '请输入联系电话',
      ),   
      'subject' => array(
        'label' => '主题',
        'placeholder' => '请输入主题',
      ),   
      'content' => array(
        'label' => '内容',
        'placeholder' => '请输入意见内容',
      ),
      'subscribe_mailchimp' => '我们将不定期发布电子报，是否想要订阅电子报，第一时间收到最新资讯？'      
    ),
    'form_submit' => '确认提交'
  ),
  'cart_list' => array(
    'bread_first' => '首页',
    'bread_second' => '询价单',
    'table_title' => '询价单',
    'table_head' => array(
      'item' => '项目',
      'picture' => '图片',
      'name' => '名称',
      'amount' => '数量',      
      'operation' => '操作',      
    ),
    'table_row' => array(
      'delete' => '删除'
    ),
    'form_row' => array(
      'product_name' => array(
        'label' => '商品名称',
      ),
      'price' => array(
        'label' => '商品价格',
      ),

      'username' => array(
        'label' => '姓名',
        'placeholder' => '请输入会员姓名',
      ),
      'email' => array(
        'label' => '电子邮箱',
        'placeholder' => '请输入电子邮箱',
      ),
      'company' => array(
        'label' => '公司名称',
        'placeholder' => '请输入公司名称',
      ),       
      'tel' => array(
        'label' => '联系电话',
        'placeholder' => '请输入联系电话',
      ),   
      'subject' => array(
        'label' => '主题',
        'placeholder' => '请输入主题',
      ),   
      'content' => array(
        'label' => '内容',
        'placeholder' => '请输入意见内容',
      ),               
    ),
    'form_submit' => '确认提交'
  ),
  'product_list' => array(
    'bread_first' => '首页',
    'bread_second' => '产品列表',
    'title' => '产品列表',
    'list_tag' => '详细商品',
    'list_tag_noproduct' => '敬请期待',
    'list_info_noproduct' => '尚无产品',
  ),
  'product_detailed' => array(
    'bread_first' => '首页',
    'bread_second' => '产品明细',
    'category_button' => '产品分类',
    'product_model' => '型号',
    'product_introduction' => '产品介绍',
    'add_inquiry' => '加入询价',
    'sold_out' => '销售一空',
    'video' => '相关影片',
    'product_description' => '产品叙述',
    'product_notice' => '产品注意事项',
    'product_specification' => '产品规格说明',
    'product_feature' => '产品特色说明',
    'product_application' => '产品用途说明',
    'product_file' => '档案下载',
    'product_related' => array(
      'title' => '相关产品',
      'tag' => '详细商品'
    ),
  ),
  'news_list' => array(
    'bread_first' => '首页',
    'bread_second' => '最新消息',
    'title' => '最新消息',
  ),
  'news_detailed' => array(
    'bread_first' => '首页',
    'bread_second' => '消息列表',
    'bread_third' => '消息内容',
  ),
  'tech' => array(
    'bread_first' => '首页',
    'bread_second' => '电子型录',
    'title' => '电子型录',
    'button_download' => '下载档案', 
    'button_more' => '了解更多',  
  ),
  'faq' => array(
    'bread_first' => '首页',
    'bread_second' => '常见问题',
    'title' => '常见问题',    
  ),    
  'tech_detailed' => array(
    'bread_first' => '首页',
    'bread_second' => '技术支援',
    'bread_third' => '内容',
  ),
  'video' => array(
    'default_title' => '影片'
  ),
  'album_list' => array(
    'bread_first' => '首页',
    'bread_second' => '作品集',
  ),
  'album_detailed' => array(
    'bread_first' => '首页',
    'bread_second' => '作品集',
  ),
  'privacy_policy' => array(
    'bread_first' => '首页',
    'bread_second' => '隐私权声明',    
  )    
);
