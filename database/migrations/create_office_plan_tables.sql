-- 创建科室计划任务项表
CREATE TABLE IF NOT EXISTS `office_plan_tasks` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '任务项ID',
  `plan_id` int(11) NOT NULL COMMENT '关联的计划ID',
  `content` varchar(500) NOT NULL COMMENT '任务内容',
  `order_num` int(11) DEFAULT 0 COMMENT '排序号',
  `status` tinyint(1) DEFAULT 1 COMMENT '状态：1-有效，0-无效',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_plan_id` (`plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='科室计划任务项表';

-- 创建科室计划任务反馈表
CREATE TABLE IF NOT EXISTS `office_plan_feedbacks` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '反馈ID',
  `plan_id` int(11) NOT NULL COMMENT '关联的计划ID',
  `task_id` int(11) NOT NULL COMMENT '关联的任务项ID',
  `content` varchar(500) NOT NULL COMMENT '反馈内容',
  `operator_id` int(11) NOT NULL COMMENT '反馈人ID',
  `operator_name` varchar(50) NOT NULL COMMENT '反馈人姓名',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '反馈时间',
  PRIMARY KEY (`id`),
  KEY `idx_plan_id` (`plan_id`),
  KEY `idx_task_id` (`task_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='科室计划任务反馈表';

-- 对现有数据的迁移脚本：将原有计划内容转为任务项
INSERT INTO `office_plan_tasks` (`plan_id`, `content`, `order_num`, `status`)
SELECT `id`, `content`, 1, 1 FROM `office_plan` 
WHERE `content` IS NOT NULL AND `content` != ''
AND NOT EXISTS (SELECT 1 FROM `office_plan_tasks` WHERE `office_plan_tasks`.`plan_id` = `office_plan`.`id`);

-- 对现有数据的迁移脚本：将原有反馈转为任务项反馈
INSERT INTO `office_plan_feedbacks` (`plan_id`, `task_id`, `content`, `operator_id`, `operator_name`, `create_time`)
SELECT 
    op.id, 
    opt.id, 
    op.feedback_content, 
    IFNULL(op.feedback_operator_id, 0), 
    IFNULL(op.feedback_operator, ''), 
    IFNULL(op.feedback_time, CURRENT_TIMESTAMP) 
FROM `office_plan` op
JOIN `office_plan_tasks` opt ON op.id = opt.plan_id
WHERE op.feedback_content IS NOT NULL AND op.feedback_content != ''
AND NOT EXISTS (SELECT 1 FROM `office_plan_feedbacks` WHERE `office_plan_feedbacks`.`task_id` = opt.id); 