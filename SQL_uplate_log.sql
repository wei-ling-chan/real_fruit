/*
依據更新日期新到舊排列, 
更新線上公版網站時必須透過匯入該SQL代碼更新以確保代碼正常
*/

/* 2024-08-29 更新: 選單新增僅限Admin最高帳戶的控制欄位 */
ALTER TABLE menu_sub
ADD COLUMN admin_access_only TINYINT(4) NOT NULL DEFAULT 0 COMMENT '僅限Admin最高帳戶(1: 是, 0:否)' AFTER is_company;


/* 2024-0823 更新: 文章區塊增加標題類別*/
ALTER TABLE article_block
ADD COLUMN head_type TINYINT(4) NOT NULL DEFAULT 1 COMMENT '標題類別(主標題1~子標題5及不作為標題)' AFTER style_type;
