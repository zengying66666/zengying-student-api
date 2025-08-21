CREATE TABLE `department_staff` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '人员ID',
  `name` varchar(50) NOT NULL COMMENT '姓名',
  `department_id` bigint(20) UNSIGNED NOT NULL COMMENT '所属部门ID',
  `office_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT '所属科室ID',
  `position` varchar(100) DEFAULT NULL COMMENT '职位',
  `phone` varchar(20) DEFAULT NULL COMMENT '联系电话',
  `email` varchar(100) DEFAULT NULL COMMENT '邮箱',
  `entry_date` date DEFAULT NULL COMMENT '入职日期',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-在职，0-离职',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_name` (`name`),
  KEY `idx_department_id` (`department_id`),
  KEY `idx_office_id` (`office_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='部门人员表'; 