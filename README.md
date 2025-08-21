# 校园管理系统 - 学生档案模块

## 项目介绍
本系统为校园管理系统的学生档案模块，提供学生档案的增删改查、转班转校、导入导出等功能。

## 技术架构
- 后端：ThinkPHP 6.x
- 前端：Vue 3.x + Element UI
- 数据库：MySQL 5.7+

## 环境要求
- PHP >= 7.3.4
- MySQL >= 5.7
- Composer

## 安装步骤

1. 克隆代码
```bash
git clone https://github.com/your-username/school_management_system.git
cd school_management_system
```

2. 安装依赖
```bash
composer install
```

3. 配置数据库
修改 `.env` 文件中的数据库配置
```bash
cp .example.env .env
```

编辑 `.env` 文件，修改数据库配置：

```
APP_DEBUG = true

[APP]
DEFAULT_TIMEZONE = Asia/Shanghai

[DATABASE]
TYPE = mysql
HOSTNAME = 127.0.0.1
DATABASE = school_management  # 您的数据库名称
USERNAME = root              # 您的数据库用户名
PASSWORD = root              # 您的数据库密码
HOSTPORT = 3306
CHARSET = utf8mb4
DEBUG = true

[CACHE]
DRIVER = redis
```

4. 创建数据库并导入表结构
```bash
# 创建数据库
mysql -u root -p -e "CREATE DATABASE school_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"

# 导入表结构
mysql -u root -p school_management < database/migrations/student_archive.sql
```

5. 启动服务
```bash
php think run
```

## 接口文档

### 学生档案相关接口
1. 获取学生档案列表 - GET /student/archive/list
2. 获取学生档案详情 - GET /student/archive/detail/{id}
3. 新增学生档案 - POST /student/archive/add
4. 更新学生档案 - PUT /student/archive/update
5. 删除学生档案 - DELETE /student/archive/delete/{id}
6. 批量删除学生档案 - DELETE /student/archive/batch-delete
7. 批量更新学生档案 - PUT /student/archive/batch-update
8. 导出学生档案 - GET /student/archive/export
9. 下载导入模板 - GET /student/archive/download-template
10. 导入学生档案 - POST /student/archive/import
11. 学生转校 - POST /student/archive/transfer-school
12. 学生转班 - POST /student/archive/transfer-class
13. 学生转入 - POST /student/archive/transfer-in
14. 获取操作日志 - GET /student/archive/logs/{studentId}

### 班级和年级相关接口
15. 获取班级列表 - GET /class/list
16. 获取年级列表 - GET /grade/list

## 性能优化
1. 使用Redis缓存高频查询接口的结果，预计可提升查询性能300%+
2. 为学生档案表的主要查询字段添加索引，提高查询速度
3. 批量操作使用事务保证数据一致性
4. 文件导入导出使用异步处理，避免阻塞主线程

# 学校管理系统 - 教学管理模块

## 安装配置步骤

### 1. 环境配置

复制示例环境配置文件并修改数据库连接信息：

```bash
cp .example.env .env
```

编辑 `.env` 文件，修改数据库配置：

```
[DATABASE]
TYPE = mysql
HOSTNAME = 127.0.0.1
DATABASE = school_management  # 您的数据库名称
USERNAME = root              # 您的数据库用户名
PASSWORD = root              # 您的数据库密码
HOSTPORT = 3306
CHARSET = utf8mb4
DEBUG = true
```

### 2. 数据库配置

使用PHPStudy管理面板或其他MySQL客户端，创建数据库：

```sql
CREATE DATABASE IF NOT EXISTS school_management DEFAULT CHARSET utf8mb4 COLLATE utf8mb4_general_ci;
```

然后执行项目根目录下的SQL文件来创建相关表：

```sql
USE school_management;
SOURCE ./create_grade_table.sql;
SOURCE ./create_class_table.sql;
SOURCE ./create_major_table.sql;
SOURCE ./create_major_adjustment_table.sql;
```

### 3. 接口说明

#### 年级管理模块

1. 获取年级列表 
   - 路径: `/api/v1/teaching-management/grade/list`
   - 方法: GET
   - 参数: 
     - pageNum: 页码(默认1)
     - pageSize: 每页条数(默认10)
     - keywords: 搜索关键词
     - type: 年级类型
     - status: 状态(0-禁用,1-启用)

2. 获取年级详情
   - 路径: `/api/v1/teaching-management/grade/:id`
   - 方法: GET
   - 参数: id(年级ID)

3. 添加年级
   - 路径: `/api/v1/teaching-management/grade`
   - 方法: POST
   - 参数: 
     - name: 年级名称
     - type: 年级类型
     - status: 状态

4. 更新年级
   - 路径: `/api/v1/teaching-management/grade`
   - 方法: PUT
   - 参数: 
     - id: 年级ID
     - name: 年级名称
     - type: 年级类型
     - status: 状态

5. 更新年级状态
   - 路径: `/api/v1/teaching-management/grade/status`
   - 方法: PUT
   - 参数: 
     - id: 年级ID
     - status: 状态

6. 删除年级
   - 路径: `/api/v1/teaching-management/grade/:id`
   - 方法: DELETE
   - 参数: id(年级ID)

#### 班级管理模块

1. 获取班级列表 
   - 路径: `/api/v1/teaching-management/class/list`
   - 方法: GET
   - 参数: 
     - pageNum: 页码(默认1)
     - pageSize: 每页条数(默认10)
     - keywords: 搜索关键词
     - gradeId: 年级ID
     - majorId: 专业ID
     - collegeId: 学院ID
     - status: 状态(0-禁用,1-启用)

2. 获取班级详情
   - 路径: `/api/v1/teaching-management/class/:id`
   - 方法: GET
   - 参数: id(班级ID)

3. 添加班级
   - 路径: `/api/v1/teaching-management/class`
   - 方法: POST
   - 参数: 
     - name: 班级名称
     - gradeId: 年级ID
     - majorId: 专业ID
     - headTeacherId: 班主任ID(可选)
     - headTeacherName: 班主任姓名(可选)
     - counselorId: 辅导员ID(可选)
     - counselorName: 辅导员姓名(可选)
     - collegeId: 学院ID(可选)
     - collegeName: 学院名称(可选)
     - majorName: 专业名称(可选)
     - studentCount: 学生人数
     - status: 状态

4. 更新班级
   - 路径: `/api/v1/teaching-management/class`
   - 方法: PUT
   - 参数: 
     - id: 班级ID
     - name: 班级名称
     - gradeId: 年级ID
     - majorId: 专业ID
     - headTeacherId: 班主任ID(可选)
     - headTeacherName: 班主任姓名(可选)
     - counselorId: 辅导员ID(可选)
     - counselorName: 辅导员姓名(可选)
     - collegeId: 学院ID(可选)
     - collegeName: 学院名称(可选)
     - majorName: 专业名称(可选)
     - studentCount: 学生人数
     - status: 状态

5. 更新班级状态
   - 路径: `/api/v1/teaching-management/class/status`
   - 方法: PUT
   - 参数: 
     - id: 班级ID
     - status: 状态

6. 删除班级
   - 路径: `/api/v1/teaching-management/class/:id`
   - 方法: DELETE
   - 参数: id(班级ID)

#### 专业管理模块

1. 获取专业列表 
   - 路径: `/api/v1/teaching-management/major/list`
   - 方法: GET
   - 参数: 
     - pageNum: 页码(默认1)
     - pageSize: 每页条数(默认10)
     - keywords: 搜索关键词
     - gradeId: 年级ID
     - status: 状态(0-禁用,1-启用)

2. 获取专业详情
   - 路径: `/api/v1/teaching-management/major/:id`
   - 方法: GET
   - 参数: id(专业ID)

3. 添加专业
   - 路径: `/api/v1/teaching-management/major`
   - 方法: POST
   - 参数: 
     - name: 专业名称
     - code: 专业代码
     - gradeId: 年级ID
     - parentMajor: 所属专业(可选)
     - foundingYear: 开设年份
     - trainingObjectives: 培养目标
     - status: 状态

4. 更新专业
   - 路径: `/api/v1/teaching-management/major`
   - 方法: PUT
   - 参数: 
     - id: 专业ID
     - name: 专业名称
     - code: 专业代码
     - gradeId: 年级ID
     - parentMajor: 所属专业(可选)
     - foundingYear: 开设年份
     - trainingObjectives: 培养目标
     - status: 状态

5. 更新专业状态
   - 路径: `/api/v1/teaching-management/major/status`
   - 方法: PUT
   - 参数: 
     - id: 专业ID
     - status: 状态

6. 删除专业
   - 路径: `/api/v1/teaching-management/major/:id`
   - 方法: DELETE
   - 参数: id(专业ID)

7. 获取年级选项
   - 路径: `/api/v1/teaching-management/major/grade/options`
   - 方法: GET
   - 参数: 无

#### 专业调整模块

1. 获取专业调整列表 
   - 路径: `/api/v1/teaching-management/major-adjustment/list`
   - 方法: GET
   - 参数: 
     - pageNum: 页码(默认1)
     - pageSize: 每页条数(默认10)
     - keywords: 搜索关键词
     - adjustmentType: 调整类型(1-新增,2-停办,3-更新)
     - approvalStatus: 审批状态(0-待审批,1-已通过,2-已拒绝)
     - startTime: 开始时间
     - endTime: 结束时间

2. 获取专业调整详情
   - 路径: `/api/v1/teaching-management/major-adjustment/:id`
   - 方法: GET
   - 参数: id(专业调整ID)

3. 提交专业调整申请
   - 路径: `/api/v1/teaching-management/major-adjustment`
   - 方法: POST
   - 参数: 
     - applyUser: 申请人
     - applyUserId: 申请人ID
     - adjustmentType: 调整类型(1-新增,2-停办,3-更新)
     - majorId: 原专业ID(停办和更新时)
     - newMajor: 新专业信息(对象)
     - includedCourses: 包含课程(可选)

4. 更新专业调整申请
   - 路径: `/api/v1/teaching-management/major-adjustment/:id`
   - 方法: PUT
   - 参数: 
     - adjustmentType: 调整类型
     - majorId: 原专业ID(停办和更新时)
     - newMajor: 新专业信息(对象)
     - includedCourses: 包含课程(可选)

5. 删除专业调整申请
   - 路径: `/api/v1/teaching-management/major-adjustment/:id`
   - 方法: DELETE
   - 参数: id(专业调整ID)

6. 撤回专业调整申请
   - 路径: `/api/v1/teaching-management/major-adjustment/:id/withdraw`
   - 方法: PUT
   - 参数: id(专业调整ID)

#### 专业审批模块

1. 获取专业审批列表 
   - 路径: `/api/v1/teaching-management/major-approval/list`
   - 方法: GET
   - 参数: 
     - pageNum: 页码(默认1)
     - pageSize: 每页条数(默认10)
     - keywords: 搜索关键词
     - adjustmentType: 调整类型(1-新增,2-停办,3-更新)
     - approvalStatus: 审批状态(0-待审批,1-已通过,2-已拒绝)
     - startTime: 开始时间
     - endTime: 结束时间

2. 获取专业审批详情
   - 路径: `/api/v1/teaching-management/major-approval/:id`
   - 方法: GET
   - 参数: id(专业调整ID)

3. 审批专业调整申请
   - 路径: `/api/v1/teaching-management/major-approval/:id`
   - 方法: PUT
   - 参数: 
     - approvalStatus: 审批状态(1-通过,2-拒绝)
     - approvalOpinion: 审批意见(可选)

#### 课程设置模块

1. 获取课程列表 
   - 路径: `/api/v1/teaching-management/course/list`
   - 方法: GET
   - 参数: 
     - pageNum: 页码(默认1)
     - pageSize: 每页条数(默认10)
     - keywords: 搜索关键词
     - gradeId: 年级ID
     - majorId: 专业ID
     - nature: 课程性质(1-必修,2-选修,3-任选)
     - semester: 开课学期
     - status: 状态(0-禁用,1-启用)

2. 获取课程详情
   - 路径: `/api/v1/teaching-management/course/:id`
   - 方法: GET
   - 参数: id(课程ID)

3. 添加课程
   - 路径: `/api/v1/teaching-management/course`
   - 方法: POST
   - 参数: 
     - name: 课程名称
     - code: 课程代码
     - gradeId: 年级ID
     - majorId: 专业ID
     - category: 学科门类
     - nature: 课程性质(1-必修,2-选修,3-任选)
     - credit: 学分
     - hours: 学时
     - semester: 开课学期
     - description: 课程描述(可选)
     - status: 状态(0-禁用,1-启用)

4. 更新课程
   - 路径: `/api/v1/teaching-management/course`
   - 方法: PUT
   - 参数: 
     - id: 课程ID
     - name: 课程名称
     - code: 课程代码
     - gradeId: 年级ID
     - majorId: 专业ID
     - category: 学科门类
     - nature: 课程性质(1-必修,2-选修,3-任选)
     - credit: 学分
     - hours: 学时
     - semester: 开课学期
     - description: 课程描述(可选)
     - status: 状态(0-禁用,1-启用)

5. 更新课程状态
   - 路径: `/api/v1/teaching-management/course/status`
   - 方法: PUT
   - 参数: 
     - id: 课程ID
     - status: 状态(0-禁用,1-启用)

6. 更新指定课程的状态
   - 路径: `/api/v1/teaching-management/course/:id/status`
   - 方法: PUT
   - 参数: 
     - id: 课程ID(路径参数)
     - status: 状态(0-禁用,1-启用)

7. 删除课程
   - 路径: `/api/v1/teaching-management/course/:id`
   - 方法: DELETE
   - 参数: id(课程ID)

## 前后端字段命名转换说明

前端使用驼峰命名法(如 createTime)，后端数据库使用下划线命名法(如 create_time)。系统会自动处理字段名转换：

- 请求时：前端驼峰命名 -> 后端下划线命名
- 响应时：后端下划线命名 -> 前端驼峰命名

无需手动处理字段命名转换。
