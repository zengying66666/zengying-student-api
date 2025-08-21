-- 考勤主表
CREATE TABLE `student_attendance` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `student_id` bigint(20) UNSIGNED NOT NULL COMMENT '学生ID',
  `class_id` bigint(20) UNSIGNED NOT NULL COMMENT '班级ID',
  `attendance_date` date NOT NULL COMMENT '考勤日期',
  `attendance_type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '考勤类型(1:上午,2:下午,3:晚自习)',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '考勤状态(1:正常,2:迟到,3:早退,4:请假,5:旷课)',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `created_by` varchar(50) DEFAULT NULL COMMENT '创建人',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_student_id` (`student_id`),
  KEY `idx_class_id` (`class_id`),
  KEY `idx_attendance_date` (`attendance_date`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='学生考勤表';

-- 考勤统计表
CREATE TABLE `student_attendance_stats` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `student_id` bigint(20) UNSIGNED NOT NULL COMMENT '学生ID',
  `class_id` bigint(20) UNSIGNED NOT NULL COMMENT '班级ID',
  `month` varchar(7) NOT NULL COMMENT '统计月份(格式:YYYY-MM)',
  `normal_count` int(11) NOT NULL DEFAULT '0' COMMENT '正常出勤次数',
  `late_count` int(11) NOT NULL DEFAULT '0' COMMENT '迟到次数',
  `early_leave_count` int(11) NOT NULL DEFAULT '0' COMMENT '早退次数',
  `leave_count` int(11) NOT NULL DEFAULT '0' COMMENT '请假次数',
  `absent_count` int(11) NOT NULL DEFAULT '0' COMMENT '旷课次数',
  `attendance_rate` decimal(5,2) NOT NULL DEFAULT '0.00' COMMENT '出勤率',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_unique` (`student_id`, `month`),
  KEY `idx_class_id` (`class_id`),
  KEY `idx_month` (`month`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='学生考勤统计表';

-- 请假记录表
CREATE TABLE `student_leave` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `student_id` bigint(20) UNSIGNED NOT NULL COMMENT '学生ID',
  `class_id` bigint(20) UNSIGNED NOT NULL COMMENT '班级ID',
  `leave_type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '请假类型(1:事假,2:病假,3:其他)',
  `start_date` date NOT NULL COMMENT '开始日期',
  `end_date` date NOT NULL COMMENT '结束日期',
  `days` decimal(5,1) NOT NULL DEFAULT '0.0' COMMENT '请假天数',
  `reason` varchar(500) NOT NULL COMMENT '请假原因',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态(1:待审批,2:已批准,3:已拒绝)',
  `approve_by` varchar(50) DEFAULT NULL COMMENT '审批人',
  `approve_time` datetime DEFAULT NULL COMMENT '审批时间',
  `approve_remark` varchar(500) DEFAULT NULL COMMENT '审批备注',
  `created_by` varchar(50) DEFAULT NULL COMMENT '创建人',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_student_id` (`student_id`),
  KEY `idx_class_id` (`class_id`),
  KEY `idx_start_date` (`start_date`),
  KEY `idx_end_date` (`end_date`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='学生请假记录表'; 