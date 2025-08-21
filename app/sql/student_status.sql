-- 学籍管理数据表
CREATE TABLE `student_status` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `student_id` bigint(20) UNSIGNED NOT NULL COMMENT '学生ID',
  `student_number` varchar(100) NOT NULL COMMENT '学籍号',
  `admission_date` date NOT NULL COMMENT '入学时间',
  `major` varchar(100) NOT NULL COMMENT '专业',
  `class_id` bigint(20) UNSIGNED NOT NULL COMMENT '班级ID',
  `origin_place` varchar(255) NOT NULL COMMENT '生源地',
  `origin_school` varchar(255) NOT NULL COMMENT '生源学校',
  `graduation_date` date DEFAULT NULL COMMENT '毕业时间',
  `diploma_number` varchar(100) DEFAULT NULL COMMENT '毕业证书编号',
  `graduation_destination` varchar(255) DEFAULT NULL COMMENT '毕业去向',
  `student_status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '学籍状态：1在校 2转学 3休学 4复学 5毕业',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `created_by` varchar(50) DEFAULT NULL COMMENT '创建人',
  `updated_by` varchar(50) DEFAULT NULL COMMENT '更新人',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_student_number` (`student_number`),
  KEY `idx_student_id` (`student_id`),
  KEY `idx_class_id` (`class_id`),
  KEY `idx_status` (`student_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='学籍信息表';

-- 学籍状态变更历史表
CREATE TABLE `student_status_history` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `status_id` bigint(20) UNSIGNED NOT NULL COMMENT '学籍信息ID',
  `student_id` bigint(20) UNSIGNED NOT NULL COMMENT '学生ID',
  `old_status` tinyint(1) NOT NULL COMMENT '原状态',
  `new_status` tinyint(1) NOT NULL COMMENT '新状态',
  `change_date` date NOT NULL COMMENT '变更日期',
  `reason` varchar(500) NOT NULL COMMENT '变更原因',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `created_by` varchar(50) DEFAULT NULL COMMENT '创建人',
  PRIMARY KEY (`id`),
  KEY `idx_status_id` (`status_id`),
  KEY `idx_student_id` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='学籍状态变更历史表'; 