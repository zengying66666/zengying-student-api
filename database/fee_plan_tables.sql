-- 收费计划表
CREATE TABLE IF NOT EXISTS `fee_plan` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `fee_type_id` int(11) unsigned NOT NULL COMMENT '费用类型ID',
  `fee_name` varchar(100) NOT NULL COMMENT '费用名称',
  `amount` decimal(10,2) NOT NULL COMMENT '收费金额',
  `start_time` date NOT NULL COMMENT '收费开始时间',
  `end_time` date NOT NULL COMMENT '收费截止时间',
  `operator` varchar(50) DEFAULT NULL COMMENT '操作人',
  `operate_time` datetime DEFAULT NULL COMMENT '操作时间',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `delete_time` int(11) unsigned DEFAULT 0 COMMENT '删除时间',
  `is_deleted` tinyint(1) unsigned DEFAULT 0 COMMENT '是否删除：0未删除，1已删除',
  PRIMARY KEY (`id`),
  KEY `idx_fee_type` (`fee_type_id`),
  KEY `idx_time` (`start_time`, `end_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='收费计划表';

-- 收费计划班级关联表
CREATE TABLE IF NOT EXISTS `fee_plan_class` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `fee_plan_id` int(11) unsigned NOT NULL COMMENT '收费计划ID',
  `class_id` int(11) unsigned NOT NULL COMMENT '班级ID',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_plan_class` (`fee_plan_id`, `class_id`),
  KEY `idx_class` (`class_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='收费计划班级关联表'; 