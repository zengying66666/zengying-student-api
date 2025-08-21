CREATE TABLE `department_office` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '科室ID',
  `name` varchar(100) NOT NULL COMMENT '科室名称',
  `department_id` bigint(20) UNSIGNED NOT NULL COMMENT '所属部门ID',
  `manager_name` varchar(50) DEFAULT NULL COMMENT '负责人姓名',
  `manager_phone` varchar(20) DEFAULT NULL COMMENT '负责人联系方式',
  `responsibility` varchar(500) DEFAULT NULL COMMENT '科室职责',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-正常，0-禁用',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_name` (`name`),
  KEY `idx_department_id` (`department_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='部门科室表'; 