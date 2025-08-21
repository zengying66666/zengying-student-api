-- 创建年级表
CREATE TABLE IF NOT EXISTS `grade` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '年级ID',
  `name` varchar(50) NOT NULL COMMENT '年级名称',
  `type` varchar(20) NOT NULL COMMENT '年级类型',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：0-禁用，1-启用',
  `create_time` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_name` (`name`) COMMENT '年级名称唯一索引'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='年级表';

-- 初始化一些默认数据
INSERT INTO `grade` (`name`, `type`, `status`) VALUES ('2021届', '中职', 1);
INSERT INTO `grade` (`name`, `type`, `status`) VALUES ('2022届', '中职', 1);
INSERT INTO `grade` (`name`, `type`, `status`) VALUES ('2023届', '高职', 1);
INSERT INTO `grade` (`name`, `type`, `status`) VALUES ('2023届专升本', '专升本', 1);
INSERT INTO `grade` (`name`, `type`, `status`) VALUES ('2024届', '本科', 1); 