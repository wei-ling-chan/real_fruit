-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- 主機： 127.0.0.1:3307
-- 產生時間： 2025-07-15 08:10:27
-- 伺服器版本： 10.4.24-MariaDB
-- PHP 版本： 7.4.29

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

--
-- 資料表結構 `faq`
--

CREATE TABLE `faq` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `sort_id` int(11) DEFAULT NULL,
  `path_name` varchar(100) NOT NULL,
  `hot` tinyint(4) NOT NULL DEFAULT 0 COMMENT '熱門',
  `status` tinyint(1) NOT NULL,
  `modifier` varchar(100) NOT NULL,
  `create_time` datetime NOT NULL,
  `modify_time` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 資料表結構 `faq_category`
--

CREATE TABLE `faq_category` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `path_name` varchar(100) NOT NULL,
  `sort_id` int(11) DEFAULT NULL,
  `status` tinyint(1) NOT NULL,
  `modifier` varchar(100) NOT NULL,
  `create_time` datetime NOT NULL,
  `modify_time` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


--
-- 資料表結構 `faq_category_trans`
--

CREATE TABLE `faq_category_trans` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `language_code` varchar(50) NOT NULL,
  `category_name` varchar(100) NOT NULL COMMENT '分類標題名稱',
  `sub_title` varchar(200) DEFAULT NULL COMMENT '子標題',
  `sub_title2` varchar(200) DEFAULT NULL COMMENT '子標題2',
  `content` text NOT NULL COMMENT '分類列表顯示內容',  
  `modifier` varchar(100) NOT NULL,
  `create_time` datetime NOT NULL,
  `modify_time` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 資料表結構 `faq_trans`
--

CREATE TABLE `faq_trans` (
  `id` int(11) NOT NULL,
  `faq_id` int(11) NOT NULL,
  `language_code` varchar(50) NOT NULL,
  `title` varchar(100) NOT NULL,
  `sub_title` varchar(200) DEFAULT NULL COMMENT '子標題',
  `sub_title2` varchar(200) DEFAULT NULL COMMENT '子標題2',
  `list_intro` varchar(200) NOT NULL COMMENT '列表簡述',
  `content` text NOT NULL COMMENT '內頁顯示內容',
  `pic_pc` varchar(500) DEFAULT NULL COMMENT '電腦版圖片',
  `pic_mobile` varchar(500) DEFAULT NULL COMMENT '手機版圖片',
  `pic_title` varchar(200) DEFAULT NULL,  
  `modifier` varchar(100) NOT NULL,
  `create_time` datetime NOT NULL,
  `modify_time` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 資料表索引 `faq`
--
ALTER TABLE `faq`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `faq_category`
--
ALTER TABLE `faq_category`
  ADD PRIMARY KEY (`id`);

--
-- 資料表索引 `faq_category_trans`
--
ALTER TABLE `faq_category_trans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `faq_category_ibfk_1` (`category_id`);

--
-- 資料表索引 `faq_trans`
--
ALTER TABLE `faq_trans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `faq_ibfk_1` (`faq_id`);

--
-- 在傾印的資料表使用自動遞增(AUTO_INCREMENT)
--

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `faq`
--
ALTER TABLE `faq`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `faq_category`
--
ALTER TABLE `faq_category`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `faq_category_trans`
--
ALTER TABLE `faq_category_trans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- 使用資料表自動遞增(AUTO_INCREMENT) `faq_trans`
--
ALTER TABLE `faq_trans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- 已傾印資料表的限制式
--

--
-- 資料表的限制式 `faq_category_trans`
--
ALTER TABLE `faq_category_trans`
  ADD CONSTRAINT `faq_category_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `faq_category` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 資料表的限制式 `faq_trans`
--
ALTER TABLE `faq_trans`
  ADD CONSTRAINT `faq_ibfk_1` FOREIGN KEY (`faq_id`) REFERENCES `faq` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/* 2025-07-16 新增FAQ標籤(保留功能) */
CREATE TABLE `faq_tag` (
  `id` int(11) NOT NULL,
  `sort_id` int(11) NOT NULL COMMENT '排序',
  `status` tinyint(4) NOT NULL COMMENT '狀態(0:關閉1:開啟)',
  `create_time` datetime NOT NULL,
  `modify_time` datetime NOT NULL,
  `modifier` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `faq_tag`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `faq_tag`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

CREATE TABLE `faq_tag_trans` (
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

ALTER TABLE `faq_tag_trans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `faq_ibfk_1` (`tag_id`);

ALTER TABLE `faq_tag_trans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `faq_tag_trans`
  ADD CONSTRAINT `faq_tag_ibfk_1` FOREIGN KEY (`tag_id`) REFERENCES `faq_tag` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;


ALTER TABLE `faq` ADD `topic_tags` VARCHAR(200) NULL AFTER `hot`;
ALTER TABLE `faq_tag` ADD `type` VARCHAR(200) NOT NULL AFTER `id`;


/* 後台選單 - menu_sub 須依據實際 menu 新增後的id調整 */
INSERT INTO `menu` (`name`, `topic`, `icon`, `status`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
('cms_faq', '常見問題', 'fa-quora', 1, 7, 'mukidev', '2015-07-08 12:55:06', '2021-10-15 14:51:09');

INSERT INTO `menu_sub` (`menu_id`, `name`, `short_name`, `topic`, `short_topic`, `url`, `is_company`, `admin_access_only`, `status`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
(49, 'faq_category', 'faq_category', '常見問題分類', '常見問題分類', '/cms_faq/faq_category', 0, 0, 1, 1, 'mukidev', '2018-08-22 10:12:20', '0000-00-00 00:00:00'),
(49, 'faq_list', 'faq_list', '常見問題列表', '常見問題列表', '/cms_faq/faq_list', 0, 0, 1, 2, 'mukidev', '2018-08-22 10:12:20', '0000-00-00 00:00:00');

INSERT INTO `menu_sub` ( `menu_id`, `name`, `short_name`, `topic`, `short_topic`, `url`, `is_company`, `admin_access_only`, `status`, `sort_id`, `modifier`, `create_time`, `modify_time`) VALUES
( 49, 'faq_tag', 'faq_tag', '分類標籤', '分類標籤', '/cms_faq/faq_tag', 0, 0, 1, 3, 'admin', '2016-02-15 16:07:15', '2018-04-26 10:17:37');

