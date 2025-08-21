-- 实训基地表
CREATE TABLE IF NOT EXISTS `training_base` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `type` tinyint(1) unsigned NOT NULL COMMENT '基地类型：1=实验室，2=实训中心，3=实习基地',
  `name` varchar(100) NOT NULL COMMENT '基地名称',
  `department_id` int(11) unsigned NOT NULL COMMENT '所属部门ID',
  `introduction` text COMMENT '基地功能介绍',
  `capacity` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '可容纳人数',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `delete_time` int(11) unsigned DEFAULT '0' COMMENT '删除时间（软删除）',
  `is_deleted` tinyint(1) unsigned DEFAULT '0' COMMENT '是否删除：0=未删除，1=已删除',
  PRIMARY KEY (`id`),
  KEY `idx_type` (`type`),
  KEY `idx_department` (`department_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='实训基地表';

-- 实训基地设备设施表
CREATE TABLE IF NOT EXISTS `training_base_equipment` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `training_base_id` int(11) unsigned NOT NULL COMMENT '实训基地ID',
  `name` varchar(100) NOT NULL COMMENT '设备名称',
  `quantity` int(11) NOT NULL DEFAULT '1' COMMENT '数量',
  `unit` varchar(20) NOT NULL DEFAULT '台' COMMENT '单位',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_training_base` (`training_base_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='实训基地设备设施表'; 