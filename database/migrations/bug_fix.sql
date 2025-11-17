
-- 修正關聯id的欄位型別
ALTER TABLE `connection_list` CHANGE `contact_person_number` `contact_person_number` INT NOT NULL;
ALTER TABLE `inquire_list` CHANGE `contact_person_number` `contact_person_number` INT NOT NULL;
