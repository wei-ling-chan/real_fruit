/* 模組功能紀錄
依據更新日期舊到新排列以免執行發生錯誤, 
更新線上公版網站時必須透過匯入該SQL代碼更新以確保代碼正常
*/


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