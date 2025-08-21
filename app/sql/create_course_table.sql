-- 创建课程表
CREATE TABLE IF NOT EXISTS `course` (
    `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '课程ID',
    `name` varchar(100) NOT NULL COMMENT '课程名称',
    `code` varchar(20) NOT NULL COMMENT '课程代码',
    `grade_id` bigint(20) UNSIGNED NOT NULL COMMENT '年级ID',
    `major_id` bigint(20) UNSIGNED NOT NULL COMMENT '专业ID',
    `category` varchar(50) NOT NULL COMMENT '学科门类',
    `nature` tinyint(1) NOT NULL DEFAULT '1' COMMENT '课程性质：1-必修，2-选修，3-任选',
    `credit` decimal(5,2) NOT NULL DEFAULT '0.00' COMMENT '学分',
    `hours` int(11) NOT NULL DEFAULT '0' COMMENT '课时',
    `semester` varchar(50) NOT NULL COMMENT '开课学期',
    `description` text COMMENT '课程描述',
    `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：0-禁用，1-启用',
    `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_code` (`code`),
    KEY `idx_grade_major` (`grade_id`, `major_id`),
    KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='课程表'; 