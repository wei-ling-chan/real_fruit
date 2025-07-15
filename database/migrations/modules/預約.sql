/* 模組功能紀錄
依據更新日期舊到新排列以免執行發生錯誤, 
更新線上公版網站時必須透過匯入該SQL代碼更新以確保代碼正常
*/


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

