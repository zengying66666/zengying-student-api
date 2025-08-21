CREATE TABLE `work_day` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '工作日ID',
  `date` date NOT NULL COMMENT '日期',
  `is_work_day` tinyint(1) NOT NULL DEFAULT '1' COMMENT '是否为工作日：0-非工作日，1-工作日',
  `year` int(4) NOT NULL COMMENT '年份',
  `month` int(2) NOT NULL COMMENT '月份',
  `day` int(2) NOT NULL COMMENT '日',
  `weekday` int(1) NOT NULL COMMENT '星期几：0-周日，1-周一，..., 6-周六',
  `type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '类型：1-正常工作日，2-休息日，3-法定节假日，4-调休工作日',
  `remark` varchar(255) DEFAULT NULL COMMENT '标记说明',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_date` (`date`),
  KEY `idx_year_month` (`year`, `month`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='工作日表'; 