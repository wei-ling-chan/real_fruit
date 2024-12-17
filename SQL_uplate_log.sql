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

/* 2024-12-12 新增: 增加error logs 功能 */
CREATE TABLE `error_logs` (
  `id` int(11) NOT NULL,
  `error_code` varchar(255) DEFAULT NULL COMMENT '錯誤代碼',
  `error_message` text DEFAULT NULL COMMENT '錯誤信息',
  `related_info` text DEFAULT NULL COMMENT '相關信息（觸發來源等）',
  `notified` tinyint(1) DEFAULT 0 COMMENT '是否已通報管理員',
  `resolved` tinyint(1) DEFAULT 0 COMMENT '此錯誤是否已解決',
  `remarks` text DEFAULT NULL COMMENT '處理人員備註',
  `resolved_time` datetime DEFAULT NULL COMMENT '解決時間',
  `create_time` datetime DEFAULT current_timestamp() COMMENT '建立時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 資料表索引 `error_logs`
ALTER TABLE `error_logs`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `error_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

INSERT INTO `menu_sub` (`id`, `menu_id`, `name`, `short_name`, `topic`, `short_topic`, `url`, `is_company`, `admin_access_only`, `status`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
(117, 1, 'error_logs', 'error_logs', '系統錯誤紀錄', '系統錯誤紀錄', '/cms_system/error_logs', 0, 1, 1, 10, 'admin', '2015-07-08 13:01:37', '2018-04-26 09:29:10');
