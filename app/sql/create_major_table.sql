-- 创建专业表
CREATE TABLE IF NOT EXISTS `major` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '专业ID',
  `name` varchar(100) NOT NULL COMMENT '专业名称',
  `code` varchar(20) NOT NULL COMMENT '专业代码',
  `grade_id` int(11) UNSIGNED NOT NULL COMMENT '年级ID',
  `parent_major` varchar(100) DEFAULT NULL COMMENT '所属专业',
  `founding_year` int(4) NOT NULL COMMENT '开设年份',
  `training_objectives` varchar(500) NOT NULL COMMENT '培养目标',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：0-禁用，1-启用',
  `create_time` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_name_grade` (`name`, `grade_id`) COMMENT '年级下专业名称唯一索引',
  UNIQUE KEY `idx_code` (`code`) COMMENT '专业代码唯一索引',
  KEY `idx_grade_id` (`grade_id`) COMMENT '年级ID索引'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='专业表';

-- 初始化一些默认数据
INSERT INTO `major` (`name`, `code`, `grade_id`, `parent_major`, `founding_year`, `training_objectives`, `status`) VALUES
('计算机科学与技术', '08010101', 1, '计算机类', 2019, '培养从事计算机科学与技术领域的高级技术人才', 1),
('软件工程', '08010102', 1, '计算机类', 2019, '培养从事软件开发和系统维护的高级技术人才', 1),
('电子信息工程', '05020101', 2, '电子信息类', 2020, '培养从事电子信息工程领域的高级技术人才', 1),
('会计学', '07020101', 3, '财经商贸类', 2021, '培养从事会计核算、财务管理等工作的高级专业人才', 1),
('护理学', '03020101', 4, '医药卫生类', 2022, '培养从事护理工作的高级专业人才', 1),
('电气自动化', '02020101', 5, '电力技术类', 2023, '培养从事电气自动化系统的设计、开发和维护的高级技术人才', 0); 