/*
依據更新日期新到舊排列, 
更新線上公版網站時必須透過匯入該SQL代碼更新以確保代碼正常
*/



/* 2024-0823 更新: 文章區塊增加標題類別*/
ALTER TABLE article_block
ADD COLUMN head_type TINYINT(4) NOT NULL DEFAULT 2 COMMENT '標題類別(H2~6及不作為標題)' AFTER style_type;
