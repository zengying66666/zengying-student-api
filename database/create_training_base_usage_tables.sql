-- 创建实训基地使用登记表
CREATE TABLE IF NOT EXISTS `training_base_usage` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `training_base_id` int(11) NOT NULL COMMENT '实训基地ID',
  `use_start_time` datetime NOT NULL COMMENT '使用开始时间',
  `use_end_time` datetime NOT NULL COMMENT '使用结束时间',
  `purpose` varchar(200) NOT NULL COMMENT '使用目的',
  `student_count` int(11) NOT NULL DEFAULT '0' COMMENT '学生人数',
  `teacher_id` int(11) NOT NULL COMMENT '负责教师ID',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '状态：0待审核 1已批准 2已拒绝',
  `remarks` varchar(500) DEFAULT NULL COMMENT '备注',
  `created_at` datetime DEFAULT NULL COMMENT '创建时间',
  `updated_at` datetime DEFAULT NULL COMMENT '更新时间',
  `delete_time` int(11) NOT NULL DEFAULT '0' COMMENT '删除时间',
  `is_deleted` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否删除',
  PRIMARY KEY (`id`),
  KEY `idx_training_base_id` (`training_base_id`),
  KEY `idx_teacher_id` (`teacher_id`),
  KEY `idx_status` (`status`),
  KEY `idx_usage_time` (`use_start_time`, `use_end_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='实训基地使用登记表';

-- 创建实训基地使用班级关联表
CREATE TABLE IF NOT EXISTS `training_base_usage_class` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `usage_id` int(11) NOT NULL COMMENT '使用登记ID',
  `class_id` int(11) NOT NULL COMMENT '班级ID',
  `created_at` datetime DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_usage_class` (`usage_id`, `class_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='实训基地使用班级关联表';

-- 添加示例数据
INSERT INTO `training_base_usage` (`training_base_id`, `use_start_time`, `use_end_time`, `purpose`, `student_count`, `teacher_id`, `status`, `remarks`, `created_at`, `updated_at`, `delete_time`, `is_deleted`) VALUES
(1, '2023-10-15 08:00:00', '2023-10-15 12:00:00', '计算机网络实验', 30, 1, 1, '已批准使用', NOW(), NOW(), 0, 0),
(2, '2023-10-16 13:00:00', '2023-10-16 17:00:00', '数据库实训课程', 25, 2, 0, NULL, NOW(), NOW(), 0, 0),
(1, '2023-10-17 09:00:00', '2023-10-17 16:00:00', '软件开发实训', 35, 3, 2, '该时间段已被其他班级使用', NOW(), NOW(), 0, 0),
(3, '2023-10-18 08:00:00', '2023-10-18 17:00:00', '电子技术实验', 28, 1, 0, NULL, NOW(), NOW(), 0, 0),
(2, '2023-10-19 13:00:00', '2023-10-19 17:00:00', '软件测试实验', 20, 2, 1, '请准时到达', NOW(), NOW(), 0, 0);

-- 添加班级关联示例数据
INSERT INTO `training_base_usage_class` (`usage_id`, `class_id`, `created_at`) VALUES
(1, 101, NOW()),
(1, 102, NOW()),
(2, 103, NOW()),
(3, 104, NOW()),
(3, 105, NOW()),
(4, 106, NOW()),
(5, 107, NOW()); 