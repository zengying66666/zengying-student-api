-- 修改资产信息表，添加状态和可用数量字段
ALTER TABLE `asset_info`
ADD COLUMN `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '状态：1-正常，2-维修中，3-已报废',
ADD COLUMN `available_quantity` int(11) NOT NULL DEFAULT 1 COMMENT '可用数量';

-- 更新现有资产记录的可用数量为当前数量
UPDATE `asset_info` SET `available_quantity` = `quantity`;

-- 修改维修记录表，添加维修数量字段和状态字段
ALTER TABLE `repair_record`
ADD COLUMN `repair_quantity` int(11) NOT NULL DEFAULT 1 COMMENT '维修数量',
ADD COLUMN `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '状态：1-维修中，2-已修复，3-无法修复';

-- 修改报废记录表，添加报废数量字段
ALTER TABLE `scrap_record`
ADD COLUMN `scrap_quantity` int(11) NOT NULL DEFAULT 1 COMMENT '报废数量';

-- 创建资产状态历史表
CREATE TABLE `asset_status_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '历史记录ID',
  `asset_id` int(11) NOT NULL COMMENT '资产ID',
  `previous_status` tinyint(1) NOT NULL COMMENT '之前状态',
  `new_status` tinyint(1) NOT NULL COMMENT '新状态',
  `change_reason` varchar(100) NOT NULL COMMENT '变更原因',
  `related_record_id` int(11) DEFAULT NULL COMMENT '相关记录ID',
  `related_record_type` varchar(50) DEFAULT NULL COMMENT '相关记录类型：repair/scrap',
  `change_quantity` int(11) NOT NULL DEFAULT 0 COMMENT '变更数量',
  `operator` varchar(50) DEFAULT NULL COMMENT '操作人',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_asset_id` (`asset_id`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_history_asset` FOREIGN KEY (`asset_id`) REFERENCES `asset_info` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='资产状态历史表'; 