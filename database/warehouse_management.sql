-- 产品类型表
CREATE TABLE IF NOT EXISTS `product_type` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '产品类型ID',
  `name` varchar(50) NOT NULL COMMENT '类型名称(如固定资产、消耗品)',
  `created_by` varchar(50) NOT NULL COMMENT '添加人',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='产品类型表';

-- 入库记录表
CREATE TABLE IF NOT EXISTS `inbound_record` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '入库记录ID',
  `product_type_id` int(11) NOT NULL COMMENT '产品类型ID',
  `product_name` varchar(100) NOT NULL COMMENT '产品名称',
  `product_model` varchar(100) NOT NULL COMMENT '产品型号',
  `specification` varchar(255) NOT NULL COMMENT '产品规格',
  `quantity` int(11) NOT NULL COMMENT '产品数量',
  `unit` varchar(20) NOT NULL COMMENT '产品单位',
  `purchaser` varchar(50) NOT NULL COMMENT '采购人',
  `purchase_time` date NOT NULL COMMENT '采购时间',
  `inbound_user` varchar(50) NOT NULL COMMENT '入库员',
  `inbound_time` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '入库时间',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_product_type_id` (`product_type_id`),
  KEY `idx_product_name` (`product_name`),
  KEY `idx_purchase_time` (`purchase_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='入库记录表';

-- 库存记录表
CREATE TABLE IF NOT EXISTS `inventory_record` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '库存记录ID',
  `product_type_id` int(11) NOT NULL COMMENT '产品类型ID',
  `product_name` varchar(100) NOT NULL COMMENT '产品名称',
  `product_model` varchar(100) NOT NULL COMMENT '产品型号',
  `specification` varchar(255) NOT NULL COMMENT '产品规格',
  `quantity` int(11) NOT NULL COMMENT '产品数量',
  `unit` varchar(20) NOT NULL COMMENT '产品单位',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_product_info` (`product_type_id`, `product_name`, `product_model`, `specification`),
  KEY `idx_product_type_id` (`product_type_id`),
  KEY `idx_product_name` (`product_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='库存记录表';

-- 出库记录表
CREATE TABLE IF NOT EXISTS `outbound_record` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '出库记录ID',
  `product_type_id` int(11) NOT NULL COMMENT '产品类型ID',
  `product_name` varchar(100) NOT NULL COMMENT '产品名称',
  `product_model` varchar(100) NOT NULL COMMENT '产品型号',
  `specification` varchar(255) NOT NULL COMMENT '产品规格',
  `quantity` int(11) NOT NULL COMMENT '产品数量',
  `unit` varchar(20) NOT NULL COMMENT '产品单位',
  `recipient` varchar(50) NOT NULL COMMENT '领用人',
  `receive_time` date NOT NULL COMMENT '领用时间',
  `department_id` int(11) NOT NULL COMMENT '领用部门ID',
  `outbound_user` varchar(50) NOT NULL COMMENT '出库员',
  `outbound_time` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '出库时间',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_product_type_id` (`product_type_id`),
  KEY `idx_product_name` (`product_name`),
  KEY `idx_recipient` (`recipient`),
  KEY `idx_department_id` (`department_id`),
  KEY `idx_receive_time` (`receive_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='出库记录表';

-- 添加固定资产产品类型（用于系统初始化）
INSERT INTO `product_type` (`name`, `created_by`) VALUES ('固定资产', 'system');
INSERT INTO `product_type` (`name`, `created_by`) VALUES ('消耗品', 'system'); 