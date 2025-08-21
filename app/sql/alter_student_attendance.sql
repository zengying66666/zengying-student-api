ALTER TABLE `student_attendance` 
ADD COLUMN `leave_type` tinyint(1) DEFAULT NULL COMMENT '请假类型(1:事假,2:病假,3:其他)',
ADD COLUMN `start_date` date DEFAULT NULL COMMENT '请假开始日期',
ADD COLUMN `end_date` date DEFAULT NULL COMMENT '请假结束日期',
ADD COLUMN `days` decimal(5,1) DEFAULT '0.0' COMMENT '请假天数',
ADD COLUMN `approve_by` varchar(50) DEFAULT NULL COMMENT '审批人',
ADD COLUMN `approve_time` datetime DEFAULT NULL COMMENT '审批时间',
ADD COLUMN `approve_remark` varchar(500) DEFAULT NULL COMMENT '审批备注',
ADD INDEX `idx_leave_type` (`leave_type`),
ADD INDEX `idx_start_date` (`start_date`),
ADD INDEX `idx_end_date` (`end_date`),
ADD INDEX `idx_approve_by` (`approve_by`); 