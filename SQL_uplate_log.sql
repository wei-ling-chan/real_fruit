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

INSERT INTO `menu_sub` ( `menu_id`, `name`, `short_name`, `topic`, `short_topic`, `url`, `is_company`, `admin_access_only`, `status`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
( 1, 'error_logs', 'error_logs', '系統錯誤紀錄', '系統錯誤紀錄', '/cms_system/error_logs', 0, 1, 1, 10, 'admin', '2015-07-08 13:01:37', '2018-04-26 09:29:10');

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

INSERT INTO `menu_sub` ( `menu_id`, `name`, `short_name`, `topic`, `short_topic`, `url`, `is_company`, `admin_access_only`, `status`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
( 18, 'product_tag', 'product_tag', '分類標籤', '分類標籤', '/cms_product/product_tag', 0, 0, 1, 3, 'admin', '2016-02-15 16:07:15', '2018-04-26 10:17:37');

ALTER TABLE `product_tag` ADD `type` VARCHAR(200) NOT NULL AFTER `id`;



/* 線上挑片系統 */
INSERT INTO `menu` (`name`, `topic`, `icon`, `status`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
('cms_customer', '線上挑片管理', 'fa-sitemap', 1, 14, 'admin', '2024-01-03 20:45:04', '0000-00-00 00:00:00');

INSERT INTO `menu_sub` ( `menu_id`, `name`, `short_name`, `topic`, `short_topic`, `url`, `is_company`, `admin_access_only`, `status`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
( 47, 'customer_list', 'customer_list', '客戶列表', '客戶列表', '/cms_customer/customer_list', 0, 0, 1, 1, 'admin', '2024-01-03 20:56:50', '0000-00-00 00:00:00'),
( 47, 'case_list', 'case_list', '攝影案件列表', '攝影案件列表', '/cms_customer/case_list', 0, 0, 1, 7, 'admin', '2024-01-03 20:56:50', '0000-00-00 00:00:00');

CREATE TABLE `customer` (
  `id` int(11) NOT NULL,
  `customer_name` varchar(50) NOT NULL COMMENT '客戶名稱',
  `customer_source` int(11) NOT NULL COMMENT '客戶來源',
  `customer_level` varchar(2) NOT NULL COMMENT '客戶等級',
  `customer_admin_id` int(11) NOT NULL COMMENT '業務擁有者',
  `customer_window_name` varchar(50) DEFAULT NULL COMMENT '客戶窗口稱謂',
  `customer_phone` varchar(30) DEFAULT NULL COMMENT '客戶電話',
  `customer_email` varchar(50) DEFAULT NULL COMMENT 'EMAIL',
  `customer_extension_number` varchar(20) DEFAULT NULL COMMENT '客戶分機號碼',
  `customer_address` varchar(200) DEFAULT NULL COMMENT '客戶地址',
  `customer_want_product` int(11) NOT NULL COMMENT '想了解的產品',
  `create_time` datetime DEFAULT NULL,
  `modifier` varchar(30) DEFAULT NULL,
  `customer_password` varchar(32) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

CREATE TABLE `customer_case` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL COMMENT '客戶ID',
  `case_title` varchar(100) NOT NULL COMMENT '標題',
  `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '狀態0校稿中1已確信2已結案',
  `select_max` int(11) NOT NULL COMMENT '最多可選'
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE `customer_case_photos` (
  `id` int(11) NOT NULL,
  `case_id` int(11) NOT NULL COMMENT '案例ID',
  `file_name` varchar(200) NOT NULL,
  `url` varchar(200) NOT NULL COMMENT '圖片地址',
  `is_select` tinyint(1) NOT NULL DEFAULT 0 COMMENT '是否選擇',
  `content` text DEFAULT NULL COMMENT '備注',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '是否開啟1開啟0關閉',
  `note` varchar(200) DEFAULT NULL,
  `sort_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 資料表索引 

ALTER TABLE `customer`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `customer_case`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `customer_case_photos`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `customer`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `customer_case`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `customer_case_photos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

/* 電子喜帖 */
CREATE TABLE `customer_invitation` (
  `id` int(7) NOT NULL,
  `wedding_id` int(7) NOT NULL,
  `guest_name` varchar(50) NOT NULL COMMENT '賓客姓名',
  `join_status` int(1) NOT NULL DEFAULT 0 COMMENT '參加狀態，0不參加，1參加',
  `join_adult` int(3) DEFAULT 0 COMMENT '成年人數',
  `join_children` int(3) DEFAULT 0 COMMENT '兒童人數',
  `need_send` int(1) NOT NULL DEFAULT 0 COMMENT '需要郵寄0不需要1需要',
  `guest_phone` varchar(20) DEFAULT NULL COMMENT '手機號碼',
  `guest_email` varchar(50) DEFAULT NULL COMMENT '郵箱',
  `guest_address` varchar(200) DEFAULT NULL COMMENT '地址'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `customer_wedding` (
  `id` int(7) NOT NULL,
  `customer_id` int(7) NOT NULL COMMENT '客戶ID',
  `bridegroom` varchar(20) NOT NULL COMMENT '新郎',
  `bride` varchar(20) NOT NULL COMMENT '新娘',
  `restaurant` varchar(50) NOT NULL COMMENT '餐廳',
  `wedding_time` varchar(100) NOT NULL COMMENT '婚禮時間',
  `title` varchar(100) NOT NULL COMMENT '標題',
  `content` text NOT NULL COMMENT '敘述內容',
  `restaurant_address` varchar(200) NOT NULL COMMENT '餐廳地址',
  `restaurant_iframe` text DEFAULT NULL COMMENT 'iframe嵌入地圖',
  `bridegroom_father` varchar(50) DEFAULT NULL COMMENT '新郎父親',
  `bridegroom_mother` varchar(50) DEFAULT NULL COMMENT '新郎母親',
  `wedding_date` varchar(50) NOT NULL COMMENT '婚禮日期',
  `title2` varchar(200) DEFAULT NULL,
  `content2` text DEFAULT NULL,
  `bride_father` varchar(50) NOT NULL,
  `bride_mother` varchar(50) NOT NULL,
  `restaurant_phone` varchar(50) NOT NULL,
  `bridegroom_grade` varchar(50) DEFAULT NULL,
  `bride_grade` varchar(50) DEFAULT NULL,
  `groom_member` text DEFAULT NULL COMMENT '男方成員',
  `bride_member` text DEFAULT NULL COMMENT '女方成員',
  `thumb1` varchar(200) DEFAULT NULL,
  `thumb2` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `customer_wedding_album` (
  `id` int(7) NOT NULL,
  `wedding_id` int(7) NOT NULL,
  `images` varchar(250) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `customer_invitation`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `customer_wedding`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `customer_wedding_album`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `customer_invitation`
  MODIFY `id` int(7) NOT NULL AUTO_INCREMENT;
ALTER TABLE `customer_wedding`
  MODIFY `id` int(7) NOT NULL AUTO_INCREMENT;
ALTER TABLE `customer_wedding_album`
  MODIFY `id` int(7) NOT NULL AUTO_INCREMENT;

ALTER TABLE `customer_wedding` ADD `status` TINYINT NOT NULL DEFAULT '1' COMMENT '狀態' AFTER `thumb2`;

ALTER TABLE `customer_wedding_album`
ADD COLUMN `content` TEXT DEFAULT NULL COMMENT '備註',
ADD COLUMN `status` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '是否開啟1開啟0關閉',
ADD COLUMN `sort_id` INT(11) NOT NULL;

INSERT INTO `menu_sub` ( `menu_id`, `name`, `short_name`, `topic`, `short_topic`, `url`, `is_company`, `admin_access_only`, `status`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
( 47, 'wedding_list', 'wedding_list', '電子喜帖列表', '電子喜帖列表', '/cms_customer/wedding_list', 0, 0, 1, 7, 'admin', '2024-01-03 20:56:50', '0000-00-00 00:00:00');





/* 預約系統 */
INSERT INTO `menu` ( `name`, `topic`, `icon`, `status`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
('cms_appointment', '預約定位管理', 'fa-cutlery', 1, 15, 'admin', '2024-02-25 16:55:36', '0000-00-00 00:00:00');

INSERT INTO `menu_sub` (`menu_id`, `name`, `short_name`, `topic`, `short_topic`, `url`, `is_company`, `status`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
(48, 'setting', 'setting', '預約系統設置', '預約系統設置', '/cms_appointment/setting', 0, 1, 3, 'admin', '2024-02-25 16:58:19', '0000-00-00 00:00:00'),
(48, 'holiday', 'holiday', '每月假期設定', '每月假期設定', '/cms_appointment/holiday', 0, 1, 4, 'admin', '2024-02-25 17:06:48', '0000-00-00 00:00:00'),
(48, 'singlehour', 'singlehour', '每日時段設定', '每日時段設定', '/cms_appointment/singlehour', 0, 1, 5, 'admin', '2024-02-25 17:39:26', '0000-00-00 00:00:00'),
(48, 'auditlist', 'auditlist', '預約列表', '預約列表', '/cms_appointment/auditlist', 0, 1, 2, 'admin', '2024-02-25 17:58:24', '0000-00-00 00:00:00'),
(48, 'confirmlist', 'confirmlist', '預約行事曆', '預約行事曆', '/cms_appointment/confirmlist', 0, 1, 1, 'admin', '2024-02-25 17:58:24', '2024-02-01 00:00:00');

ALTER TABLE `admin_user`
ADD COLUMN `manager_id` INT(11) NOT NULL COMMENT '管理者ID' AFTER `competence`, 
ADD COLUMN `level` INT(11) NOT NULL COMMENT '層級' AFTER `is_company`, 
ADD COLUMN `pid` INT(7) NOT NULL COMMENT '父層ID' AFTER `level`, 
ADD COLUMN `path` VARCHAR(200) NULL COMMENT '路徑' AFTER `pid`;


/* 2025-01-20 補上橫幅多語系 */
ALTER TABLE `banner_list` ADD `language_code` VARCHAR(100) NOT NULL DEFAULT 'tw' AFTER `id`;
ALTER TABLE `inbanner_list` ADD `language_code` VARCHAR(100) NOT NULL DEFAULT 'tw' AFTER `id`;

/* 2025-02-07 新增會員頁面權限控管功能 */
CREATE TABLE pages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL COMMENT '頁面名稱',
    page_url VARCHAR(255) NOT NULL COMMENT '頁面 URL',
    is_public TINYINT(1) NOT NULL DEFAULT 0 COMMENT '是否為公共頁面 (0: 否, 1: 是)',
    status TINYINT(1) NOT NULL DEFAULT 1 COMMENT '狀態: 0=關閉, 1=開啟',
    modifier VARCHAR(100) NOT NULL COMMENT '編輯者',
    create_time DATETIME NOT NULL DEFAULT NOW() COMMENT '建立時間',
    modify_time DATETIME NOT NULL DEFAULT NOW() ON UPDATE NOW() COMMENT '最後修改時間'
);

CREATE TABLE page_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY COMMENT '主鍵 ID',
    page_id INT NOT NULL COMMENT '頁面 ID',
    member_category_id INT NOT NULL COMMENT '會員分類 ID',
    create_time DATETIME NOT NULL DEFAULT NOW() COMMENT '建立時間',
    modify_time DATETIME NOT NULL DEFAULT NOW() ON UPDATE NOW() COMMENT '最後修改時間'
);

-- 定義外鍵約束
ALTER TABLE page_permissions
ADD CONSTRAINT fk_page_id FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE;

ALTER TABLE page_permissions
ADD CONSTRAINT fk_member_category_id FOREIGN KEY (member_category_id) REFERENCES member_category(id) ON DELETE CASCADE;

ALTER TABLE `member_list`
ADD COLUMN `review_status` TINYINT(1) NOT NULL DEFAULT -1 COMMENT '會員審核狀態 (-2: 已停權會員, -1: 無權限訪客, 0: 待審核會員, 1: 正式會員)';

/* 2025-02-11 新增通過審核後預設轉換會員分類 */
ALTER TABLE `member_category` ADD `permission_default` TINYINT NOT NULL DEFAULT '0' COMMENT '預設通過審核權限後的會員分類(0:否、1:是)' AFTER `default_status`;

INSERT INTO `menu_sub` ( `menu_id`, `name`, `short_name`, `topic`, `short_topic`, `url`, `is_company`, `admin_access_only`, `status`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
( 8, 'page_set', 'page_set', '頁面權限設定', '頁面權限設定', '/cms_website/page_set', 0, 1, 1, 4, 'admin', '2016-02-15 16:05:48', '2018-04-26 09:27:05');

UPDATE `system_conf` SET `content` = '{\"black_list\":\"1\",\"white_list\":\"0\",\"mailchimp\":\"0\",\"page_permission\":\"1\",\"modify_time\":\"2022-05-18 17:18:08\",\"modifier\":\"admin\"}' WHERE `system_conf`.`code` = 'SYSTEM_STATUS';
UPDATE `system_conf` SET `instructions` = '寄信黑名單,登入白名單,EDM mailchimp,會員頁面權限狀態(0:關閉;1:啟用)' WHERE `system_conf`.`code` = 'SYSTEM_STATUS';


/* 2025-01-15 新增關於我們圖片列表樣式 */
ALTER TABLE `company_list`
ADD COLUMN `code` VARCHAR(100) DEFAULT NULL AFTER `id`,
ADD COLUMN `type` VARCHAR(20) DEFAULT NULL COMMENT '類型:pic:單張圖片、pic_list:圖片列表、text_editor:文字編輯器、youtube_list:youtube列表' AFTER `group_code`;

CREATE TABLE `company_picture` (
  `id` int(11) NOT NULL,
  `foreign_id` int(11) NOT NULL COMMENT 'FK:block_list，首頁區塊ID',
  `language_code` varchar(100) NOT NULL DEFAULT 'tw',
  `pic_pc` varchar(50) NOT NULL COMMENT '電腦圖片',
  `pic_mobile` varchar(50) NOT NULL COMMENT '手機圖片',
  `title` varchar(100) DEFAULT NULL,
  `sub_title` varchar(200) DEFAULT NULL,
  `sub_title2` varchar(200) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `url_link` varchar(200) NOT NULL COMMENT '網址',
  `sort_id` int(11) NOT NULL COMMENT '順序',
  `is_open_another` tinyint(3) NOT NULL COMMENT '是否另開視窗:0:否、1:是',
  `status` tinyint(3) NOT NULL COMMENT '狀態:0:關閉、1:開啟',
  `modifier` varchar(100) NOT NULL COMMENT '編輯者',
  `create_time` datetime NOT NULL COMMENT '建立時間',
  `modify_time` datetime NOT NULL COMMENT '編輯時間'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='關於我們區塊圖片' ROW_FORMAT=COMPACT;

-- 新增主鍵和索引
ALTER TABLE `company_picture`
  ADD PRIMARY KEY (`id`),
  ADD KEY `index_foreign_id` (`foreign_id`);

-- 修改 `id` 欄位為自動遞增
ALTER TABLE `company_picture`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;