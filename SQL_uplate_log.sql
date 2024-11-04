/*
依據更新日期舊到新排列以免執行發生錯誤, 
更新線上公版網站時必須透過匯入該SQL代碼更新以確保代碼正常
*/
/* 2024-07-31 新增文章預排功能 */
ALTER TABLE `article_list_trans` ADD `public_date` DATE NULL COMMENT '預排文章發布日期' AFTER `ref_url`;

/* 2024-0823 更新: 文章區塊增加標題類別*/
ALTER TABLE article_block
ADD COLUMN head_type TINYINT(4) NOT NULL DEFAULT 1 COMMENT '標題類別(主標題1~子標題5及不作為標題)' AFTER style_type;

/* 2024-08-29 更新: 選單新增僅限Admin最高帳戶的控制欄位 */
ALTER TABLE menu_sub
ADD COLUMN admin_access_only TINYINT(4) NOT NULL DEFAULT 0 COMMENT '僅限Admin最高帳戶(1: 是, 0:否)' AFTER is_company;

/* 2024-09-23 更新: home_block,home_block_pic 增加副標題欄位 */
ALTER TABLE `home_block` ADD `sub_title` VARCHAR(200) NULL AFTER `title`;
ALTER TABLE `home_block_picture` ADD `sub_title` VARCHAR(200) NULL AFTER `title`, ADD `sub_title2` VARCHAR(200) NULL AFTER `sub_title`;
