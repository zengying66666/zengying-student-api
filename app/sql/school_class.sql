CREATE TABLE `school_class` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `class_name` varchar(50) NOT NULL COMMENT '班级名称',
  `grade_level` varchar(20) NOT NULL COMMENT '年级',
  `head_teacher_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT '班主任ID',
  `head_teacher_name` varchar(50) DEFAULT NULL COMMENT '班主任姓名',
  `student_count` int(11) DEFAULT '0' COMMENT '学生数量',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_class_name` (`class_name`),
  KEY `idx_grade_level` (`grade_level`),
  KEY `idx_head_teacher_id` (`head_teacher_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='班级信息表'; 