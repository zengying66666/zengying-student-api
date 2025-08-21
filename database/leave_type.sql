CREATE TABLE `leave_type` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '请假类型ID',
  `name` varchar(50) NOT NULL COMMENT '请假类型名称',
  `code` varchar(30) NOT NULL COMMENT '请假类型编码',
  `max_days` int(11) NOT NULL DEFAULT '0' COMMENT '最大请假天数，0表示不限制',
  `require_proof` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否需要证明材料：0-不需要，1-需要',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：0-禁用，1-启用',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='请假类型表';

-- 初始数据
INSERT INTO `leave_type` (`name`, `code`, `max_days`, `require_proof`, `status`, `remark`) VALUES
('病假', 'SICK', 15, 1, 1, '用于员工因病不能工作时请假'),
('事假', 'PERSONAL', 5, 0, 1, '用于员工因个人事务请假'),
('婚假', 'MARRIAGE', 10, 1, 1, '用于员工结婚时请假'),
('产假', 'MATERNITY', 90, 1, 1, '用于女员工生育时请假'),
('陪产假', 'PATERNITY', 15, 1, 1, '用于男员工陪产时请假'),
('丧假', 'FUNERAL', 5, 1, 1, '用于员工直系亲属去世时请假'),
('年假', 'ANNUAL', 0, 0, 1, '用于员工使用带薪年假'),
('公假', 'PUBLIC', 0, 1, 1, '用于员工因工作需要请假'); 