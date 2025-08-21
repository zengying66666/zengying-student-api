-- 添加财务收费确认字段
ALTER TABLE `student_recruitment` 
ADD COLUMN `finance_confirm` tinyint(1) NOT NULL DEFAULT '0' COMMENT '财务收费确认(0:未确认,1:已确认)' AFTER `payment_status`,
ADD COLUMN `finance_confirm_user_id` bigint(20) unsigned DEFAULT NULL COMMENT '财务确认人ID' AFTER `finance_confirm`,
ADD COLUMN `finance_confirm_time` datetime DEFAULT NULL COMMENT '财务确认时间' AFTER `finance_confirm_user_id`;

-- 为已缴费的学生添加索引，便于查询
ALTER TABLE `student_recruitment`
ADD INDEX `idx_finance_confirm` (`finance_confirm`),
ADD INDEX `idx_payment_and_finance` (`payment_status`, `finance_confirm`);

-- 更新现有数据(可选)，已缴费但未进行财务确认的学生
-- UPDATE `student_recruitment` SET `finance_confirm` = 0 WHERE `payment_status` = 1; 