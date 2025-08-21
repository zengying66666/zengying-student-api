-- 1. 创建新的合并表结构
CREATE TABLE IF NOT EXISTS `staff_archive` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT COMMENT '教职工ID',
  `name` varchar(50) NOT NULL COMMENT '姓名',
  `gender` tinyint(1) NOT NULL COMMENT '性别(1:男,2:女)',
  `birth_date` date DEFAULT NULL COMMENT '出生日期',
  `id_number` varchar(18) NOT NULL COMMENT '身份证号',
  `age` int(11) DEFAULT NULL COMMENT '年龄',
  `height` decimal(5,2) DEFAULT NULL COMMENT '身高(cm)',
  `blood_type` tinyint(1) DEFAULT NULL COMMENT '血型(1:A型,2:B型,3:AB型,4:O型,5:其他)',
  `native_place` varchar(100) DEFAULT NULL COMMENT '籍贯',
  `specialty` varchar(100) DEFAULT NULL COMMENT '所学专业',
  `teaching_subject` varchar(100) DEFAULT NULL COMMENT '教授专业',
  `is_head_teacher` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否班主任(0:否,1:是)',
  `graduation_time` date DEFAULT NULL COMMENT '毕业时间',
  `education_level` tinyint(1) DEFAULT NULL COMMENT '学历(1:专科,2:本科,3:硕士,4:博士,5:高中及以下,9:其他)',
  `professional_title` tinyint(1) DEFAULT NULL COMMENT '职称(1:初级,2:中级,3:副高级,4:正高级,5:其他,9:未评定)',
  `title_certification_time` date DEFAULT NULL COMMENT '职称评定时间',
  `graduation_school` varchar(100) DEFAULT NULL COMMENT '毕业院校',
  `entry_time` date DEFAULT NULL COMMENT '入职时间',
  `position` varchar(100) DEFAULT NULL COMMENT '聘任职务',
  `job_title` varchar(50) DEFAULT NULL COMMENT '岗位名称',
  `salary_category_id` bigint(20) unsigned DEFAULT NULL COMMENT '工资级别ID',
  `base_salary` decimal(10,2) DEFAULT '0.00' COMMENT '基础工资',
  `political_status` tinyint(1) DEFAULT NULL COMMENT '政治面貌(1:中共党员,2:中共预备党员,3:共青团员,4:民主党派,5:群众)',
  `party_join_time` date DEFAULT NULL COMMENT '入党入团时间',
  `teacher_certificate` varchar(255) DEFAULT NULL COMMENT '教师资格证',
  `certificate_time` date DEFAULT NULL COMMENT '资格证发证时间',
  `award_info` text COMMENT '获奖情况',
  `department_id` bigint(20) unsigned DEFAULT NULL COMMENT '所属部门ID',
  `staff_type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '人员类型(1:教师,2:行政人员,3:其他职工)',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态(1:在职,2:离职,3:退休)',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_id_number` (`id_number`),
  KEY `idx_name` (`name`),
  KEY `idx_department_id` (`department_id`),
  KEY `idx_is_head_teacher` (`is_head_teacher`),
  KEY `idx_status` (`status`),
  KEY `idx_staff_type` (`staff_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='教职工档案表';

-- 2. 从旧的教师档案表迁移数据到新表
INSERT INTO staff_archive (
  id, name, gender, birth_date, id_number, age, height, blood_type, 
  native_place, specialty, teaching_subject, is_head_teacher, 
  graduation_time, education_level, professional_title, 
  title_certification_time, graduation_school, entry_time, 
  position, base_salary, political_status, party_join_time, 
  teacher_certificate, certificate_time, award_info, 
  department_id, staff_type, created_at, updated_at
)
SELECT 
  id, name, gender, birth_date, id_number, age, height, blood_type, 
  native_place, major, teaching_major, is_class_teacher, 
  graduation_time, 
  CASE education -- 学历映射调整
    WHEN 1 THEN 4  -- 大专->专科(1)
    WHEN 2 THEN 3  -- 本科->本科(2)
    WHEN 3 THEN 2  -- 硕士->硕士(3)
    WHEN 4 THEN 1  -- 博士->博士(4)
    WHEN 5 THEN 9  -- 其他->其他(9)
    ELSE 9
  END, 
  CASE professional_title -- 职称映射调整
    WHEN 1 THEN 2  -- 初级->中级(2)
    WHEN 2 THEN 3  -- 中级->副高级(3)
    WHEN 3 THEN 4  -- 副高级->正高级(4)
    WHEN 4 THEN 4  -- 正高级->正高级(4)
    WHEN 5 THEN 5  -- 其他->其他(5)
    ELSE 9 
  END,
  title_assessment_time, graduate_school, entry_time, 
  appointed_position, base_salary, 
  CASE political_status -- 政治面貌映射调整
    WHEN 1 THEN 1  -- 中共党员->中共党员(1)
    WHEN 2 THEN 2  -- 中共预备党员->中共预备党员(2)
    WHEN 3 THEN 3  -- 共青团员->共青团员(3)
    WHEN 4 THEN 4  -- 民主党派->民主党派(4)
    WHEN 5 THEN 5  -- 群众->群众(5)
    ELSE 5 
  END, 
  join_party_time, teacher_certificate, certificate_issuance_time, award_situation, 
  department_id, 1, created_at, updated_at 
FROM teacher_archive;

-- 3. 从旧的教职工档案表迁移数据到新表(避免冲突)
-- 注意：此处假设旧表 staff_archive 的 ID 与 teacher_archive 表不冲突
INSERT INTO staff_archive (
  name, gender, birth_date, id_number, age, height, blood_type, 
  native_place, specialty, teaching_subject, is_head_teacher, 
  graduation_time, education_level, professional_title, 
  title_certification_time, graduation_school, entry_time, 
  position, job_title, salary_category_id, base_salary, political_status, party_join_time, 
  teacher_certificate, certificate_time, award_info, 
  department_id, staff_type, status, created_at, updated_at
)
SELECT 
  staff_name, gender, birth_date, id_card_no, age, height, 
  CASE blood_type -- 血型映射
    WHEN 'A' THEN 1 
    WHEN 'B' THEN 2 
    WHEN 'AB' THEN 3 
    WHEN 'O' THEN 4 
    ELSE 5 
  END,
  native_place, specialty, teaching_subject, is_head_teacher, 
  graduation_time, education_level, professional_title, 
  title_certification_time, graduation_school, entry_time, 
  position, job_title, salary_category_id, base_salary, 
  CASE political_status -- 政治面貌映射调整
    WHEN 1 THEN 1  -- 党员->中共党员(1)
    WHEN 2 THEN 3  -- 团员->共青团员(3)
    WHEN 3 THEN 5  -- 群众->群众(5)
    WHEN 4 THEN 4  -- 民主党派->民主党派(4)
    WHEN 9 THEN 5  -- 其他->群众(5)
    ELSE 5 
  END,
  party_join_time, teacher_cert_image, certification_time, award_info, 
  department_id, 
  CASE -- 确定人员类型
    WHEN teaching_subject IS NOT NULL AND teaching_subject != '' THEN 1  -- 有教授专业的是教师
    ELSE 2  -- 其他为行政人员
  END,
  status, create_time, update_time
FROM old_staff_archive; 