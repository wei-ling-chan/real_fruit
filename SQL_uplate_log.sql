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

/* 2025-01-08 更新產品敘述及檔案*/
/* 2024-12-18 */
ALTER TABLE `product_description` ADD `pic_icon` VARCHAR(200) NULL AFTER `topic`, ADD `pic` VARCHAR(200) NULL AFTER `pic_icon`;
ALTER TABLE `product_description` ADD `language_code` VARCHAR(50) NOT NULL AFTER `product_id`;

ALTER TABLE `product_description` DROP FOREIGN KEY `product_description_ibfk_1`; ALTER TABLE `product_description` 
    ADD CONSTRAINT `product_description_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `product_list`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `product_files` DROP COLUMN `col1`, DROP COLUMN `col2`, DROP COLUMN `col3`, DROP COLUMN `col4`, DROP COLUMN `col5`, DROP COLUMN `col6`, DROP COLUMN `col7`, DROP COLUMN `col8`, DROP COLUMN `col9`, DROP COLUMN `col10`, DROP COLUMN `col11`, DROP COLUMN `col12`, DROP COLUMN `col13`, DROP COLUMN `col14`, DROP COLUMN `col15`, DROP COLUMN `col16`, DROP COLUMN `col17`, DROP COLUMN `col18`, DROP COLUMN `col19`, DROP COLUMN `col20`, DROP COLUMN `col21`, DROP COLUMN `col22`, DROP COLUMN `col23`, DROP COLUMN `col24`, DROP COLUMN `col25`, DROP COLUMN `col26`, DROP COLUMN `col27`, DROP COLUMN `col28`, DROP COLUMN `col29`, DROP COLUMN `col30`, DROP COLUMN `col31`, DROP COLUMN `col32`, DROP COLUMN `col33`, DROP COLUMN `col34`, DROP COLUMN `col35`, DROP COLUMN `col36`, DROP COLUMN `col37`, DROP COLUMN `col38`, DROP COLUMN `col39`, DROP COLUMN `col40`, DROP COLUMN `col41`, DROP COLUMN `col42`, DROP COLUMN `col43`, DROP COLUMN `col44`, DROP COLUMN `col45`, DROP COLUMN `col46`, DROP COLUMN `col47`, DROP COLUMN `col48`, DROP COLUMN `col49`, DROP COLUMN `col50`;


/* 2025-01-08 新增產品標籤(保留功能) */
CREATE TABLE `product_tag` (
  `id` int(11) NOT NULL,
  `sort_id` int(11) NOT NULL COMMENT '排序',
  `status` tinyint(4) NOT NULL COMMENT '狀態(0:關閉1:開啟)',
  `create_time` datetime NOT NULL,
  `modify_time` datetime NOT NULL,
  `modifier` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `product_tag`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `product_tag`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

CREATE TABLE `product_tag_trans` (
  `id` int(11) NOT NULL,
  `tag_id` int(11) NOT NULL COMMENT '標籤id',
  `language_code` varchar(100) NOT NULL COMMENT '語系',
  `title` varchar(100) NOT NULL COMMENT '標籤標題',
  `description` text DEFAULT NULL COMMENT '標籤描述',
  `icon` varchar(100) DEFAULT NULL COMMENT '標籤圖示',
  `modifier` varchar(100) NOT NULL,
  `create_time` datetime NOT NULL,
  `modify_time` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `product_tag_trans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_ibfk_1` (`tag_id`);

ALTER TABLE `product_tag_trans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `product_tag_trans`
  ADD CONSTRAINT `product_tag_ibfk_1` FOREIGN KEY (`tag_id`) REFERENCES `product_tag` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;


ALTER TABLE `product_list` ADD `topic_tags` VARCHAR(200) NULL AFTER `hot`;

INSERT INTO `menu` ( `name`, `topic`, `icon`, `status`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
('cms_appointment', '預約定位管理', 'fa-cutlery', 1, 15, 'admin', '2024-02-25 16:55:36', '0000-00-00 00:00:00');

/* 預約系統 */
INSERT INTO `menu_sub` (`menu_id`, `name`, `short_name`, `topic`, `short_topic`, `url`, `is_company`, `status`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
(47, 'setting', 'setting', '預約系統設置', '預約系統設置', '/cms_appointment/setting', 0, 1, 3, 'admin', '2024-02-25 16:58:19', '0000-00-00 00:00:00'),
(47, 'holiday', 'holiday', '每月假期設定', '每月假期設定', '/cms_appointment/holiday', 0, 1, 4, 'admin', '2024-02-25 17:06:48', '0000-00-00 00:00:00'),
(47, 'singlehour', 'singlehour', '每日時段設定', '每日時段設定', '/cms_appointment/singlehour', 0, 1, 5, 'admin', '2024-02-25 17:39:26', '0000-00-00 00:00:00'),
(47, 'auditlist', 'auditlist', '預約列表', '預約列表', '/cms_appointment/auditlist', 0, 1, 2, 'admin', '2024-02-25 17:58:24', '0000-00-00 00:00:00'),
(47, 'confirmlist', 'confirmlist', '預約行事曆', '預約行事曆', '/cms_appointment/confirmlist', 0, 1, 1, 'admin', '2024-02-25 17:58:24', '2024-02-01 00:00:00');

ALTER TABLE `admin_user`
ADD COLUMN `manager_id` INT(11) NOT NULL COMMENT '管理者ID' AFTER `competence`, 
ADD COLUMN `level` INT(11) NOT NULL COMMENT '層級' AFTER `is_company`, 
ADD COLUMN `pid` INT(7) NOT NULL COMMENT '父層ID' AFTER `level`, 
ADD COLUMN `path` VARCHAR(200) NULL COMMENT '路徑' AFTER `pid`;
