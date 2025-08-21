-- 创建课程表项表
CREATE TABLE IF NOT EXISTS `schedule` (
    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '课程表项ID',
    `class_id` bigint(20) UNSIGNED NOT NULL COMMENT '班级ID',
    `date` date NOT NULL COMMENT '日期',
    `daily_course_id` bigint(20) UNSIGNED NOT NULL COMMENT '日课程ID',
    `course_id` bigint(20) UNSIGNED NOT NULL COMMENT '课程ID',
    `teacher_id` bigint(20) UNSIGNED NOT NULL COMMENT '教师ID',
    `remark` varchar(255) DEFAULT NULL COMMENT '备注',
    `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '状态：0-未完成，1-已完成',
    `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_class_date_course` (`class_id`, `date`, `daily_course_id`),
    KEY `idx_date` (`date`),
    KEY `idx_course` (`course_id`),
    KEY `idx_teacher` (`teacher_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='课程表项表'; 