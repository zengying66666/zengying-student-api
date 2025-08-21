-- 创建宿舍楼表
CREATE TABLE IF NOT EXISTS `building` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `building_number` varchar(20) NOT NULL COMMENT '楼号',
  `floors` int unsigned NOT NULL COMMENT '楼层数',
  `floor_plan` varchar(255) DEFAULT NULL COMMENT '平面图',
  `room_count` int unsigned NOT NULL COMMENT '房间总数',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1正常，0禁用',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  `created_at` timestamp NULL DEFAULT NULL COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT NULL COMMENT '更新时间',
  `deleted_at` timestamp NULL DEFAULT NULL COMMENT '删除时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_building_number` (`building_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='宿舍楼表';

-- 创建宿舍表
CREATE TABLE IF NOT EXISTS `dormitory` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `building_id` int unsigned NOT NULL COMMENT '宿舍楼ID',
  `floor` int unsigned NOT NULL COMMENT '楼层',
  `room_number` varchar(20) NOT NULL COMMENT '房间号',
  `occupancy_status` varchar(10) NOT NULL DEFAULT 'vacant' COMMENT '入住状态：vacant空闲，full已满，partial部分入住',
  `capacity` int unsigned NOT NULL COMMENT '容量',
  `occupied_count` int unsigned NOT NULL DEFAULT '0' COMMENT '已住人数',
  `facilities` varchar(255) DEFAULT NULL COMMENT '设施',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1正常，0禁用',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  `created_at` timestamp NULL DEFAULT NULL COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT NULL COMMENT '更新时间',
  `deleted_at` timestamp NULL DEFAULT NULL COMMENT '删除时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_building_room` (`building_id`, `room_number`),
  KEY `idx_occupancy_status` (`occupancy_status`),
  CONSTRAINT `fk_dormitory_building` FOREIGN KEY (`building_id`) REFERENCES `building` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='宿舍表';

-- 创建住宿人员表
CREATE TABLE IF NOT EXISTS `resident` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `dormitory_id` int unsigned NOT NULL COMMENT '宿舍ID',
  `student_name` varchar(30) NOT NULL COMMENT '学生姓名',
  `student_number` varchar(30) NOT NULL COMMENT '学号',
  `gender` tinyint(1) DEFAULT NULL COMMENT '性别：1男，2女',
  `phone` varchar(20) DEFAULT NULL COMMENT '联系电话',
  `check_in_time` timestamp NOT NULL COMMENT '入住时间',
  `expected_check_out_time` timestamp NULL DEFAULT NULL COMMENT '预计离开时间',
  `actual_check_out_time` timestamp NULL DEFAULT NULL COMMENT '实际离开时间',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1在住，0已离开',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  `created_at` timestamp NULL DEFAULT NULL COMMENT '创建时间',
  `updated_at` timestamp NULL DEFAULT NULL COMMENT '更新时间',
  `deleted_at` timestamp NULL DEFAULT NULL COMMENT '删除时间',
  PRIMARY KEY (`id`),
  KEY `idx_dormitory` (`dormitory_id`),
  KEY `idx_student_status` (`student_number`, `status`),
  CONSTRAINT `fk_resident_dormitory` FOREIGN KEY (`dormitory_id`) REFERENCES `dormitory` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='住宿人员表';