-- 创建监控设备表
CREATE TABLE IF NOT EXISTS `surveillance_device` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `name` varchar(100) NOT NULL DEFAULT '' COMMENT '设备名称',
  `ip` varchar(50) NOT NULL COMMENT '设备IP地址',
  `port` varchar(10) NOT NULL COMMENT '设备端口',
  `username` varchar(50) NOT NULL COMMENT '设备用户名',
  `password` varchar(100) NOT NULL COMMENT '设备密码',
  `is_default` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否默认设备：0-否，1-是',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：0-禁用，1-启用',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='监控设备表';

-- 插入默认设备记录
INSERT INTO `surveillance_device` (`name`, `ip`, `port`, `username`, `password`, `is_default`, `status`, `create_time`, `update_time`)
VALUES ('默认监控设备', '112.234.170.201', '50081', 'admin', 'A1b2c3d4', 1, 1, NOW(), NOW()); 