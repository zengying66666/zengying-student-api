-- 创建教师表
CREATE TABLE IF NOT EXISTS `teacher` (
    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '教师ID',
    `name` varchar(50) NOT NULL COMMENT '教师姓名',
    `code` varchar(20) NOT NULL COMMENT '教师工号',
    `gender` tinyint(1) NOT NULL DEFAULT '1' COMMENT '性别：0-女，1-男',
    `birth_date` date DEFAULT NULL COMMENT '出生日期',
    `phone` varchar(20) DEFAULT NULL COMMENT '联系电话',
    `email` varchar(100) DEFAULT NULL COMMENT '电子邮箱',
    `department_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT '所属部门ID',
    `position` varchar(50) DEFAULT NULL COMMENT '职位',
    `remark` text COMMENT '备注',
    `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：0-禁用，1-启用',
    `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_code` (`code`),
    KEY `idx_name` (`name`),
    KEY `idx_department` (`department_id`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='教师表'; 