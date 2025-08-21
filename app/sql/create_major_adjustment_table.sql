-- 创建专业调整表
CREATE TABLE IF NOT EXISTS `major_adjustment` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '调整ID',
  `apply_user` varchar(50) NOT NULL COMMENT '申请人',
  `apply_user_id` varchar(50) NOT NULL COMMENT '申请人ID',
  `adjustment_type` tinyint(1) NOT NULL COMMENT '调整类型：1-新增，2-停办，3-更新',
  `apply_time` datetime NOT NULL COMMENT '申请时间',
  `approver` varchar(50) DEFAULT NULL COMMENT '审批人',
  `approver_id` varchar(50) DEFAULT NULL COMMENT '审批人ID',
  `approval_time` datetime DEFAULT NULL COMMENT '审批时间',
  `approval_opinion` varchar(500) DEFAULT NULL COMMENT '审批意见',
  `approval_status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '审批状态：0-待审批，1-已通过，2-已拒绝',
  `major_id` int(11) UNSIGNED DEFAULT NULL COMMENT '原专业ID（停办和更改时）',
  `new_major` text NOT NULL COMMENT '新专业信息（JSON格式）',
  `included_courses` text COMMENT '包含课程（逗号分隔）',
  `create_time` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_major_id` (`major_id`) COMMENT '原专业ID索引',
  KEY `idx_approval_status` (`approval_status`) COMMENT '审批状态索引',
  KEY `idx_adjustment_type` (`adjustment_type`) COMMENT '调整类型索引',
  KEY `idx_apply_time` (`apply_time`) COMMENT '申请时间索引',
  KEY `idx_apply_user_id` (`apply_user_id`) COMMENT '申请人ID索引'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='专业调整表';

-- 初始化一些示例数据
INSERT INTO `major_adjustment` 
(`apply_user`, `apply_user_id`, `adjustment_type`, `apply_time`, `approval_status`, `major_id`, `new_major`, `included_courses`) VALUES
('张三', '1001', 1, '2023-09-15 10:30:00', 0, NULL, '{"name":"智能制造技术","code":"07030101","gradeId":5,"foundingYear":2023,"trainingObjectives":"培养从事智能制造系统的设计、实施和运维的高级技术人才"}', '机械制图,工程力学,电工电子技术,PLC原理及应用,智能制造技术基础,机器人技术'),

('王五', '1003', 3, '2023-09-17 16:45:00', 1, 1, '{"id":1,"name":"计算机科学与技术","code":"08010101","gradeId":1,"foundingYear":2019,"trainingObjectives":"培养具备计算机系统、人工智能、大数据分析等方面专业知识，能在科研院所、高科技企业从事研究、开发工作的高级技术人才"}', '高等数学,离散数学,数据结构,计算机组成原理,操作系统,计算机网络,数据库原理,软件工程,人工智能导论,机器学习'),

('钱七', '1005', 3, '2023-09-22 11:20:00', 0, 2, '{"id":2,"name":"软件工程","code":"08010102","gradeId":1,"foundingYear":2019,"trainingObjectives":"培养具备扎实的软件工程理论基础和丰富的项目实践经验，能够从事软件设计、开发、测试、维护和项目管理工作的高级技术人才"}', '高等数学,离散数学,C/C++程序设计,Java程序设计,数据结构,算法分析与设计,数据库系统,软件工程,软件测试,项目管理'); 