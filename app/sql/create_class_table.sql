-- 创建班级表
CREATE TABLE IF NOT EXISTS `class` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '班级ID',
  `name` varchar(50) NOT NULL COMMENT '班级名称',
  `grade_id` int(11) UNSIGNED NOT NULL COMMENT '年级ID',
  `major_id` int(11) UNSIGNED NOT NULL COMMENT '专业ID',
  `head_teacher_id` int(11) UNSIGNED DEFAULT NULL COMMENT '班主任ID',
  `head_teacher_name` varchar(50) DEFAULT NULL COMMENT '班主任姓名',
  `counselor_id` int(11) UNSIGNED DEFAULT NULL COMMENT '辅导员ID',
  `counselor_name` varchar(50) DEFAULT NULL COMMENT '辅导员姓名',
  `college_id` int(11) UNSIGNED DEFAULT NULL COMMENT '学院ID',
  `college_name` varchar(100) DEFAULT NULL COMMENT '学院名称',
  `major_name` varchar(100) DEFAULT NULL COMMENT '专业名称',
  `student_count` int(11) UNSIGNED DEFAULT 0 COMMENT '学生人数',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：0-禁用，1-启用',
  `create_time` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_name` (`name`) COMMENT '班级名称唯一索引',
  KEY `idx_grade_id` (`grade_id`) COMMENT '年级ID索引',
  KEY `idx_major_id` (`major_id`) COMMENT '专业ID索引',
  KEY `idx_college_id` (`college_id`) COMMENT '学院ID索引'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='班级表';

-- 初始化一些默认数据
INSERT INTO `class` (`name`, `grade_id`, `major_id`, `major_name`, `head_teacher_id`, `head_teacher_name`, `counselor_id`, `counselor_name`, `college_id`, `college_name`, `student_count`, `status`) VALUES
('计算机科学1班', 1, 1, '计算机科学与技术', 1, '张老师', 2, '李辅导员', 1, '信息工程学院', 35, 1),
('软件工程2班', 1, 2, '软件工程', 3, '王老师', 2, '李辅导员', 1, '信息工程学院', 40, 1),
('数据科学1班', 2, 3, '数据科学', 4, '刘老师', 5, '赵辅导员', 1, '信息工程学院', 38, 1); 