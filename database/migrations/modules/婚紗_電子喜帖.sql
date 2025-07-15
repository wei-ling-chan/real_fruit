/* 模組功能紀錄
依據更新日期舊到新排列以免執行發生錯誤, 
更新線上公版網站時必須透過匯入該SQL代碼更新以確保代碼正常
*/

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
