CREATE TABLE IF NOT EXISTS `salary_category` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '类别ID',
  `category_name` varchar(50) NOT NULL COMMENT '类别名称',
  `base_salary` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '基础工资',
  `description` varchar(500) DEFAULT NULL COMMENT '描述',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1-正常，0-禁用',
  `create_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_category_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='工资级别表'; 

-- 插入工资级别模拟数据
INSERT INTO `salary_category` (`category_name`, `base_salary`, `description`, `status`) VALUES 
('初级工资', 5000.00, '适用于初级职称人员', 1),
('中级工资', 7000.00, '适用于中级职称人员', 1),
('副高级工资', 9000.00, '适用于副高级职称人员', 1),
('正高级工资', 12000.00, '适用于正高级职称人员', 1),
('特殊工资', 15000.00, '适用于特殊人才', 1),
('实习工资', 3000.00, '适用于实习教师', 1),
('助教工资', 4500.00, '适用于助教', 1),
('讲师工资', 6500.00, '适用于讲师', 1),
('高级讲师工资', 8000.00, '适用于高级讲师', 1),
('教授工资', 10000.00, '适用于教授', 1); 