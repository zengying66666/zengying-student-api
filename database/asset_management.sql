-- 资产信息表
CREATE TABLE IF NOT EXISTS `asset_info` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '资产ID',
  `name` varchar(100) NOT NULL COMMENT '资产名称',
  `department_id` int(11) NOT NULL COMMENT '所属部门ID',
  `model` varchar(100) NOT NULL COMMENT '型号',
  `specification` varchar(255) NOT NULL COMMENT '规格',
  `quantity` int(11) NOT NULL DEFAULT 1 COMMENT '数量',
  `unit` varchar(20) NOT NULL COMMENT '单位',
  `location` varchar(255) NOT NULL COMMENT '存放地点',
  `user` varchar(50) NOT NULL COMMENT '使用人',
  `issue_time` date NOT NULL COMMENT '领用时间',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_department_id` (`department_id`),
  KEY `idx_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='资产信息表';

-- 维修记录表
CREATE TABLE IF NOT EXISTS `repair_record` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '维修记录ID',
  `asset_id` int(11) NOT NULL COMMENT '所属资产ID',
  `repair_time` date NOT NULL COMMENT '维修时间',
  `repair_content` varchar(500) NOT NULL COMMENT '维修内容',
  `repair_cost` decimal(10,2) NOT NULL COMMENT '维修费用',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_asset_id` (`asset_id`),
  KEY `idx_repair_time` (`repair_time`),
  CONSTRAINT `fk_repair_asset` FOREIGN KEY (`asset_id`) REFERENCES `asset_info` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='维修记录表';

-- 报废记录表
CREATE TABLE IF NOT EXISTS `scrap_record` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '报废记录ID',
  `asset_id` int(11) NOT NULL COMMENT '所属资产ID',
  `scrap_time` date NOT NULL COMMENT '报废时间',
  `scrap_reason` varchar(500) NOT NULL COMMENT '报废原因',
  `residual_value` decimal(10,2) NOT NULL COMMENT '报废残值',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_asset_id` (`asset_id`),
  KEY `idx_scrap_time` (`scrap_time`),
  CONSTRAINT `fk_scrap_asset` FOREIGN KEY (`asset_id`) REFERENCES `asset_info` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='报废记录表'; 