<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006~2018 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: liu21st <liu21st@gmail.com>
// +----------------------------------------------------------------------
use think\facade\Route;

// 学生管理相关路由
Route::group('/api/v1/student', function () {

    // 招生管理
    Route::group('recruitment', function () {
        // 精确匹配路由优先
        // 获取招生列表
        Route::get('list', 'student.Recruitment/list');
        // 导出招生信息
        Route::get('export', 'student.Recruitment/export');
        // 添加招生信息
        Route::post('', 'student.Recruitment/save');
        // 更新招生信息
        Route::put('', 'student.Recruitment/update');
        // 更新支付状态
        Route::put('payment-status', 'student.Recruitment/updatePaymentStatus');
        // 更新财务确认状态
        Route::put('finance-confirm', 'student.Recruitment/updateFinanceConfirm');
        // 分配班级
        Route::put('assign-class', 'student.Recruitment/assignClass');
        // 登记意向
        Route::put('register-intention', 'student.Recruitment/registerIntention');
        // 批量删除招生信息
        Route::delete('batch', 'student.Recruitment/batchDelete');

        // 获取专业列表
        Route::get('major/list', 'student.RecruitmentMajor/list');
        // 获取毕业学校列表
        Route::get('school/list', 'student.RecruitmentSchool/list');
        // 获取学校详情
        Route::get('school/:id', 'student.RecruitmentSchool/detail');

        // 带参数的路由放在后面
        // 获取招生详情
        Route::get(':id', 'student.Recruitment/read');
        // 删除招生信息
        Route::delete(':id', 'student.Recruitment/delete');
    });

    // 收费记录管理
    Route::group('fee-record', function () {
        // 获取收费记录列表
        Route::get('list', 'student_management.FeeHistoryController/list');
        // 批量审核收费记录
        Route::post('confirm', 'student_management.FeeHistoryController/updateFinanceConfirm');
    });

    // 学生档案管理
    Route::group('archive', function () {
        // 精确匹配路由优先
        // 获取档案列表
        Route::get('list', 'student.Archive/list');
        // 导出档案信息
        Route::get('export', 'student.Archive/export');
        // 下载导入模板
        Route::get('download-template', 'student.Archive/downloadTemplate');
        // 添加档案信息
        Route::post('', 'student.Archive/save');
        // 更新档案信息
        Route::put('', 'student.Archive/update');
        // 学校转移
        Route::post('transfer-school', 'student.Archive/transferSchool');
        // 班级转移
        Route::post('transfer-class', 'student.Archive/transferClass');
        // 转入学生
        Route::post('transfer-in', 'student.Archive/transferIn');
        // 导入档案
        Route::post('import', 'student.Archive/import');
        // 批量删除档案
        Route::delete('batch', 'student.Archive/batchDelete');
        // 批量更新档案
        Route::put('batch', 'student.Archive/batchUpdate');
        // 批量导入档案
        Route::post('batch-import', 'student.Archive/batchImport');

        // 获取班级列表
        Route::get('class/list', 'student.Archive/getClassList');
        // 获取年级列表
        Route::get('grade/list', 'student.Archive/getGradeList');
        // 获取专业列表
        Route::get('major/list', 'student.Archive/getMajorList');

        // 宿舍相关接口
        // 获取宿舍楼列表
        Route::get('dormitory/buildings', 'student.Archive/getDormitoryBuildings');
        // 获取宿舍楼层列表
        Route::get('dormitory/floors/:buildingId', 'student.Archive/getDormitoryFloors');
        // 获取宿舍房间列表
        Route::get('dormitory/rooms', 'student.Archive/getDormitoryRooms');
        // 获取宿舍详情
        Route::get('dormitory/:dormitoryId', 'student.Archive/getDormitoryDetail');

        // 带参数的路由放在后面
        // 获取操作日志
        Route::get('logs/:studentId', 'student.Archive/getOperationLogs');
        // 获取档案详情
        Route::get(':id', 'student.Archive/read');
        // 删除档案
        Route::delete(':id', 'student.Archive/delete');
    });

    // 学籍管理
    Route::group('status', function () {
        // 精确匹配路由优先
        // 获取学籍列表
        Route::get('list', 'student.Status/list');
        // 导出学籍信息
        Route::get('export', 'student.Status/export');
        // 添加学籍信息
        Route::post('', 'student.Status/save');
        // 更新学籍信息
        Route::put('', 'student.Status/update');
        // 批量删除学籍
        Route::delete('batch', 'student.Status/batchDelete');
        // 批量更新学籍
        Route::put('batch', 'student.Status/batchUpdate');
        // 批量更新学籍状态
        Route::put('batch-status', 'student.Status/batchUpdateStatus');
        // 获取班级列表
        Route::get('class/list', 'student.Status/getClassList');
        // 获取学生简要列表
        Route::get('brief/list', 'student.Status/getStudentBriefList');

        // 带参数的路由放在后面
        // 获取学籍历史记录
        Route::get('history/:statusId', 'student.Status/getStatusHistory');
        // 获取学籍详情
        Route::get(':id', 'student.Status/read');
        // 删除学籍信息
        Route::delete(':id', 'student.Status/delete');
    });

    // 考勤管理
    Route::group('attendance', function () {
        // 精确匹配路由优先
        // 获取考勤列表
        Route::get('list', 'student.Attendance/list');
        // 获取考勤统计
        Route::get('statistics', 'student.Attendance/getStats');
        // 导出考勤统计
        Route::get('export', 'student.Attendance/exportStats');
        // 获取班级考勤统计
        Route::get('class', 'student.Attendance/getClassStats');
        // 添加考勤记录
        Route::post('', 'student.Attendance/save');
        // 批量添加考勤记录
        Route::post('batch', 'student.Attendance/batchAdd');
        // 更新考勤记录
        Route::put('', 'student.Attendance/update');
        // 批量删除考勤记录
        Route::delete('batch', 'student.Attendance/batchDelete');

        // 请假管理
        // 获取请假列表
        Route::get('leave/list', 'student.Attendance/leaveList');
        // 申请请假
        Route::post('leave/apply', 'student.Attendance/applyLeave');
        // 记录学生出校
        Route::put('leave/leave-school', 'student.Attendance/leaveSchool');
        // 记录学生回校
        Route::put('leave/return-school', 'student.Attendance/returnSchool');

        // 带参数的路由放在后面
        // 获取请假详情
        Route::get('leave/:id', 'student.Attendance/leaveDetail');
        // 获取考勤详情
        Route::get(':id', 'student.Attendance/read');
        // 删除考勤记录
        Route::delete(':id', 'student.Attendance/delete');
    });
});

// 用户相关路由
Route::group('/api/v1/users', function () {
    // 获取当前登录用户信息
    Route::get('me', 'user.UserController/getCurrentUser');
});

// 公共数据相关路由
Route::group('/api/v1/common', function () {
    // 地区管理
    Route::group('area', function () {
        // 获取地区列表
        Route::get('list', 'common.AreaController/list');
        // 获取地区树
        Route::get('tree', 'common.AreaController/tree');
    });
});

// 班级和年级相关路由 - 精确匹配路由
Route::get('/api/v1/class/list', 'ClassController/list');
Route::get('/api/v1/grade/list', 'Grade/list');

// 教学管理相关路由
Route::group('/api/v1/teaching-management', function () {
    // 年级设置
    Route::group('grade', function () {
        // 精确匹配路由优先
        // 获取年级类型选项
        Route::get('options', 'teaching.Grade/options');
        // 获取年级类型(含ID)
        Route::get('type', 'teaching.Grade/type');
        // 获取年级列表
        Route::get('list', 'teaching.Grade/list');
        // 添加年级信息
        Route::post('', 'teaching.Grade/save');
        // 更新年级信息
        Route::put('', 'teaching.Grade/update');
        // 更新指定年级的状态
        Route::put(':id/status', 'teaching.Grade/updateStatusById');
        // 更新年级状态
        Route::put('status', 'teaching.Grade/updateStatus');

        // 带参数的路由放在后面
        // 获取年级详情
        Route::get(':id', 'teaching.Grade/read');
        // 删除年级信息
        Route::delete(':id', 'teaching.Grade/delete');
    });

    // 班级管理
    Route::group('class', function () {
        // 精确匹配路由优先
        // 获取班级列表
        Route::get('list', 'teaching.ClassController/list');
        // 获取班级下拉选项
        Route::get('options', 'teaching.ClassController/options');
        // 添加班级
        Route::post('', 'teaching.ClassController/save');
        // 更新班级
        Route::put('', 'teaching.ClassController/update');
        // 更新班级状态
        Route::put('status', 'teaching.ClassController/updateStatus');
        // 更新指定班级的状态
        Route::put(':id/status', 'teaching.ClassController/updateStatusById');
        // 初始化所有班级的学生数量
        Route::get('initialize-student-count', 'teaching.ClassController/initializeStudentCount');

        // 带参数的路由放在后面
        // 获取班级详情
        Route::get(':id', 'teaching.ClassController/read');
        // 删除班级
        Route::delete(':id', 'teaching.ClassController/delete');
    });

    // 专业管理
    Route::group('major', function () {
        // 精确匹配路由优先
        // 获取专业列表
        Route::get('list', 'teaching.MajorController/list');
        // 获取专业下拉选项
        Route::get('options', 'teaching.MajorController/options');
        // 添加专业
        Route::post('', 'teaching.MajorController/save');
        // 更新专业
        Route::put('', 'teaching.MajorController/update');
        // 更新专业状态
        Route::put('status', 'teaching.MajorController/updateStatus');
        // 更新指定专业的状态
        Route::put(':id/status', 'teaching.MajorController/updateStatusById');
        // 获取年级选项
        Route::get('grade/options', 'teaching.MajorController/gradeOptions');

        // 带参数的路由放在后面
        // 获取专业详情
        Route::get(':id', 'teaching.MajorController/read');
        // 删除专业
        Route::delete(':id', 'teaching.MajorController/delete');
    });

    // 专业调整
    Route::group('major-adjustment', function () {
        // 获取专业调整列表
        Route::get('list', 'teaching.MajorAdjustmentController/list');
        // 提交专业调整申请
        Route::post('', 'teaching.MajorAdjustmentController/submit');
        // 更新专业调整申请
        Route::put(':id', 'teaching.MajorAdjustmentController/update');
        // 删除专业调整申请
        Route::delete(':id', 'teaching.MajorAdjustmentController/delete');
        // 撤回专业调整申请
        Route::put(':id/withdraw', 'teaching.MajorAdjustmentController/withdraw');
        // 获取专业调整详情
        Route::get(':id', 'teaching.MajorAdjustmentController/read');
    });

    // 专业审批
    Route::group('major-approval', function () {
        // 获取待审批列表
        Route::get('list', 'teaching.MajorApprovalController/list');
        // 审批专业调整申请
        Route::put(':id', 'teaching.MajorApprovalController/approve');
        // 获取审批详情
        Route::get(':id', 'teaching.MajorApprovalController/read');
    });

    // 课程设置
    Route::group('course', function () {
        // 精确匹配路由优先
        // 获取课程列表
        Route::get('list', 'teaching.CourseController/list');
        // 获取课程下拉选项
        Route::get('options', 'teaching.CourseController/options');
        // 添加课程
        Route::post('', 'teaching.CourseController/save');
        // 更新课程
        Route::put('', 'teaching.CourseController/update');
        // 更新课程状态
        Route::put('status', 'teaching.CourseController/updateStatus');
        // 更新指定课程的状态
        Route::put(':id/status', 'teaching.CourseController/updateStatusById');

        // 带参数的路由放在后面
        // 获取课程详情
        Route::get(':id', 'teaching.CourseController/read');
        // 删除课程
        Route::delete(':id', 'teaching.CourseController/delete');
    });

    // 课程表管理
    Route::group('schedule', function () {
        // 精确匹配路由优先
        // 获取课程表列表
        Route::get('list', 'teaching.ScheduleController/list');
        // 添加课程表项
        Route::post('', 'teaching.ScheduleController/save');
        // 批量添加课程表项
        Route::post('batch', 'teaching.ScheduleController/batchAdd');
        // 更新课程表项
        Route::put('', 'teaching.ScheduleController/update');
        // 获取课程表视图
        Route::get('view', 'teaching.ScheduleController/view');

        // 带参数的路由放在后面
        // 获取课程表详情
        Route::get(':id', 'teaching.ScheduleController/read');
        // 删除课程表项
        Route::delete(':id', 'teaching.ScheduleController/delete');
    });

    // 宿舍管理
    Route::group('dormitory', function () {
        // 宿舍楼管理
        Route::group('building', function () {
            // 精确匹配路由优先
            // 获取宿舍楼列表
            Route::get('list', 'teaching.dormitory.BuildingController/list');
            // 获取所有宿舍楼
            Route::get('options', 'teaching.dormitory.BuildingController/options');
            // 添加宿舍楼
            Route::post('', 'teaching.dormitory.BuildingController/save');
            // 更新宿舍楼
            Route::put('', 'teaching.dormitory.BuildingController/update');

            // 带参数的路由放在后面
            // 获取宿舍楼详情
            Route::get(':id', 'teaching.dormitory.BuildingController/read');
            // 删除宿舍楼
            Route::delete(':id', 'teaching.dormitory.BuildingController/delete');
        });

        // 宿舍管理
        Route::group('dormitory', function () {
            // 精确匹配路由优先
            // 获取宿舍列表
            Route::get('list', 'teaching.dormitory.DormitoryController/list');
            // 添加宿舍
            Route::post('', 'teaching.dormitory.DormitoryController/save');
            // 更新宿舍
            Route::put('', 'teaching.dormitory.DormitoryController/update');
            // 获取指定宿舍楼的宿舍列表
            Route::get('building/:buildingId', 'teaching.dormitory.DormitoryController/getByBuilding');

            // 带参数的路由放在后面
            // 获取宿舍详情
            Route::get(':id', 'teaching.dormitory.DormitoryController/read');
            // 删除宿舍
            Route::delete(':id', 'teaching.dormitory.DormitoryController/delete');
        });

        // 住宿人员管理
        Route::group('resident', function () {
            // 精确匹配路由优先
            // 获取住宿人员列表
            Route::get('list', 'teaching.dormitory.ResidentController/list');
            // 添加住宿人员
            Route::post('', 'teaching.dormitory.ResidentController/save');
            // 更新住宿人员
            Route::put('', 'teaching.dormitory.ResidentController/update');
            // 获取指定宿舍的住宿人员列表
            Route::get('dormitory/:dormitoryId', 'teaching.dormitory.ResidentController/getByDormitory');

            // 带参数的路由放在后面
            // 获取住宿人员详情
            Route::get(':id', 'teaching.dormitory.ResidentController/read');
            // 删除住宿人员
            Route::delete(':id', 'teaching.dormitory.ResidentController/delete');
        });
    });

    // 日课程管理
    Route::group('daily-course', function () {
        // 精确匹配路由优先
        // 获取日课程列表
        Route::get('list', 'teaching.DailyCourseController/list');
        // 获取所有可用日课程
        Route::get('options', 'teaching.DailyCourseController/options');
        // 添加日课程
        Route::post('', 'teaching.DailyCourseController/save');
        // 更新日课程
        Route::put('', 'teaching.DailyCourseController/update');
        // 更新日课程状态
        Route::put('status', 'teaching.DailyCourseController/updateStatus');
        // 更新指定日课程的状态
        Route::put(':id/status', 'teaching.DailyCourseController/updateStatusById');

        // 带参数的路由放在后面
        // 获取日课程详情
        Route::get(':id', 'teaching.DailyCourseController/read');
        // 删除日课程
        Route::delete(':id', 'teaching.DailyCourseController/delete');
    });
});

// 认证相关
Route::group('/api/v1/auth', function () {
    // 登录
    Route::post('login', 'auth.LoginController/login');
    // 刷新令牌
    Route::post('refresh-token', 'auth.LoginController/refreshToken');
});

// 系统管理相关
Route::group('/api/v1/system', function () {

    // 小程序权限管理
    Route::group('app-permission', function () {
        // 获取教师列表
        Route::get('staff/list', 'apppermission.AppPermissionController/list');
        // 获取教师权限
        Route::get(':staff_archive_id', 'apppermission.AppPermissionController/read');
        // 创建教师权限
        Route::post('create', 'apppermission.AppPermissionController/create');
        // 更新教师权限
        Route::post('update', 'apppermission.AppPermissionController/update');
        // 删除教师权限
        Route::delete(':id', 'apppermission.AppPermissionController/delete');
    });

    // 小程序管理相关路由
    Route::group('applet', function () {
        // 用户管理
        Route::group('user', function () {
            // 搜索学生列表（用于关联家长）
            Route::get('student-list', 'applet.UserController/getStudentList');
            // 搜索教师列表（用于关联教职工）
            Route::get('staff-archive-list', 'applet.UserController/getStaffArchiveList');
            // 获取用户列表
            Route::get('list', 'applet.UserController/list');
            // 获取用户详情
            Route::get(':id', 'applet.UserController/read');
            // 添加用户
            Route::post('', 'applet.UserController/save');
            // 更新用户
            Route::put('', 'applet.UserController/update');
            // 删除用户
            Route::delete(':id', 'applet.UserController/delete');
        });

        // 角色管理
        Route::group('role', function () {
            // 获取角色列表
            Route::get('list', 'applet.RoleController/list');
            // 获取所有角色(不分页)
            Route::get('list/all', 'applet.RoleController/listAll');
            // 获取角色详情
            Route::get(':id', 'applet.RoleController/read');
            // 添加角色
            Route::post('', 'applet.RoleController/save');
            // 更新角色
            Route::put('', 'applet.RoleController/update');
            // 删除角色
            Route::delete(':id', 'applet.RoleController/delete');
            // 更新角色状态
            Route::put('status', 'applet.RoleController/updateStatus');
            // 获取角色权限
            Route::get('permissions/:roleId', 'applet.RoleController/permissions');
            // 分配角色权限
            Route::put('permissions', 'applet.RoleController/assignPermissions');
        });

        // 权限管理
        Route::group('permission', function () {
            // 获取角色权限
            Route::get('role/:roleId', 'applet.PermissionController/rolePermissions');
            // 获取权限列表
            Route::get('list', 'applet.PermissionController/list');
            // 获取所有权限(不分页)
            Route::get('all', 'applet.PermissionController/all');
            // 获取权限详情
            Route::get(':id', 'applet.PermissionController/read');
            // 添加权限
            Route::post('', 'applet.PermissionController/save');
            // 更新权限
            Route::put('', 'applet.PermissionController/update');
            // 删除权限
            Route::delete(':id', 'applet.PermissionController/delete');
            // 更新权限状态
            Route::put('status', 'applet.PermissionController/updateStatus');
        });

        // 用户角色管理
        Route::group('user-role', function () {
            // 获取用户角色
            Route::get(':userId', 'applet.UserController/getUserRoles');
            // 分配用户角色
            Route::post('', 'applet.UserController/assignRoles');
        });

        // 权限分配
        Route::group('permission-assign', function () {
            // 分配权限
            Route::post('assign', 'applet.PermissionAssignController/assign');
        });
    });

    // 用户管理
    Route::group('user', function () {
        // 精确匹配路由优先
        // 获取用户列表
        Route::get('list', 'system.UserController/list');
        // 获取当前用户信息
        Route::get('info', 'system.UserController/info');
        // 获取当前用户权限
        Route::get('permissions', 'system.UserController/permissions');
        // 新增用户
        Route::post('', 'system.UserController/save');
        // 更新用户
        Route::put('', 'system.UserController/update');
        // 更新用户状态
        Route::put('status', 'system.UserController/updateStatus');
        // 修改密码
        Route::put('password', 'system.UserController/changePassword');
        // 带参数的路由放在后面
        // 获取用户详情
        Route::get(':id', 'system.UserController/read');
        // 删除用户
        Route::delete(':id', 'system.UserController/delete');
        // 重置用户密码
        Route::put('reset-password/:id', 'system.UserController/resetPassword');
    });

    // 角色管理
    Route::group('role', function () {
        // 精确匹配路由优先
        // 获取所有角色
        Route::get('list/all', 'system.RoleController/listAll');
        // 获取角色列表
        Route::get('list', 'system.RoleController/list');
        // 新增角色
        Route::post('', 'system.RoleController/save');
        // 更新角色
        Route::put('', 'system.RoleController/update');
        // 更新角色状态
        Route::put('status', 'system.RoleController/updateStatus');
        // 分配角色菜单权限
        Route::put('menus', 'system.RoleController/assignMenus');
        // 带参数的路由放在后面
        // 获取角色详情
        Route::get(':id', 'system.RoleController/read');
        // 删除角色
        Route::delete(':id', 'system.RoleController/delete');
        // 获取角色菜单权限
        Route::get('menus/:roleId', 'system.RoleController/menus');
    });

    // 菜单管理
    Route::group('menu', function () {
        // 精确匹配路由优先
        // 获取菜单树形数据
        Route::get('tree', 'system.MenuController/tree');
        // 获取菜单列表
        Route::get('list', 'system.MenuController/list');
        // 获取菜单树形数据(带角色筛选)
        Route::get('treeWithRole/:roleId?', 'system.MenuController/treeWithRole');
        // 新增菜单
        Route::post('', 'system.MenuController/save');
        // 更新菜单
        Route::put('', 'system.MenuController/update');
        // 更新菜单状态
        Route::put('status', 'system.MenuController/updateStatus');
        // 带参数的路由放在后面
        // 获取菜单详情
        Route::get(':id', 'system.MenuController/read');
        // 删除菜单
        Route::delete(':id', 'system.MenuController/delete');
        // 根据角色获取菜单树
        Route::get('roleMenuTree/:roleId', 'system.MenuController/roleMenuTree');
    });

    // 权限管理
    Route::group('permission', function () {
        // 精确匹配路由优先
        // 获取菜单选项
        Route::get('menus/:moduleId', 'system.PermissionController/menus');
        // 获取角色的权限
        Route::get('role/:roleId', 'system.PermissionController/rolePermissions');
        // 获取权限列表
        Route::get('list', 'system.PermissionController/list');
        // 获取所有权限（不分页）
        Route::get('all', 'system.PermissionController/all');
        // 获取权限树
        Route::get('tree', 'system.PermissionController/tree');
        // 获取模块选项
        Route::get('modules', 'system.PermissionController/modules');
        // 新增权限
        Route::post('', 'system.PermissionController/save');
        // 更新权限
        Route::put('', 'system.PermissionController/update');
        // 更新权限状态
        Route::put('status', 'system.PermissionController/updateStatus');
        // 带参数的路由放在后面
        // 获取权限详情
        Route::get(':id', 'system.PermissionController/read');
        // 删除权限
        Route::delete(':id', 'system.PermissionController/delete');
    });

    // 权限分配
    Route::group('permission-assign', function () {
        // 分配角色权限
        Route::post('assign', 'system.PermissionAssignController/assign');
    });

    // 部门管理
    Route::group('department', function () {
        // 精确匹配路由优先
        // 获取部门列表
        Route::get('list', 'system.DepartmentController/list');
        // 获取部门树形数据
        Route::get('tree', 'system.DepartmentController/tree');
        // 新增部门
        Route::post('', 'system.DepartmentController/save');
        // 更新部门
        Route::put('', 'system.DepartmentController/update');
        // 更新部门状态
        Route::put('status', 'system.DepartmentController/updateStatus');
        // 带参数的路由放在后面
        // 获取部门详情
        Route::get(':id', 'system.DepartmentController/read');
        // 删除部门
        Route::delete(':id', 'system.DepartmentController/delete');
    });

    // 日志管理
    Route::group('log', function () {
        // 精确匹配路由优先
        // 获取日志列表
        Route::get('list', 'system.LogController/list');
        // 获取日志统计数据
        Route::get('stats', 'system.LogController/stats');
        // 获取日志筛选选项
        Route::get('options', 'system.LogController/options');
        // 导出日志
        Route::get('export', 'system.LogController/export');
        // 清空日志
        Route::delete('clear', 'system.LogController/clear');
        // 带参数的路由放在后面
        // 获取日志详情
        Route::get(':id', 'system.LogController/detail');
    });

    // 系统相关接口
    Route::group('system', function () {
        // 获取用户列表
        Route::get('users', 'approval.SystemController/users');
        // 获取角色列表
        Route::get('roles', 'approval.SystemController/roles');
        // 获取部门列表
        Route::get('departments', 'approval.SystemController/departments');
        // 获取请假类型列表
        Route::get('leave-types', 'approval.SystemController/leaveTypes');
        // 文件上传
        Route::post('upload', 'approval.SystemController/upload');
    });
});

// 教师管理相关路由
Route::group('/api/v1/staff', function () {
    // 教师档案管理
    Route::group('teacher-archive', function () {
        // 精确匹配路由优先
        // 获取教师档案列表
        Route::get('list', 'staff.TeacherArchiveController/list');
        // 导出教师档案
        Route::get('export', 'staff.TeacherArchiveController/export');
        // 下载导入模板
        Route::get('download-template', 'staff.TeacherArchiveController/downloadTemplate');
        // 添加教师档案
        Route::post('', 'staff.TeacherArchiveController/save');
        // 更新教师档案
        Route::put('', 'staff.TeacherArchiveController/update');
        // 批量删除教师档案
        Route::delete('batch', 'staff.TeacherArchiveController/batchDelete');
        // 批量更新教师档案
        Route::put('batch', 'staff.TeacherArchiveController/batchUpdate');
        // 导入教师档案
        Route::post('import', 'staff.TeacherArchiveController/import');
        // 获取班主任列表（用于下拉框）
        // Route::get('options', 'staff.TeacherArchiveController/getClassTeachers');
        // 获取班主任列表（用于下拉框）
        Route::get('options', 'staff.StaffArchiveController/getClassTeachers');

        // 带参数的路由放在后面
        // 获取教师档案详情
        Route::get(':id', 'staff.TeacherArchiveController/read');
        // 删除教师档案
        Route::delete(':id', 'staff.TeacherArchiveController/delete');
    });

    // 部门管理
    Route::group('department', function () {
        // 精确匹配路由优先
        // 获取部门列表
        Route::get('list', 'staff.DepartmentController/list');
        // 获取部门树形数据
        Route::get('tree', 'staff.DepartmentController/tree');
        // 添加部门
        Route::post('', 'staff.DepartmentController/save');
        // 更新部门
        Route::put('', 'staff.DepartmentController/update');
        // 更新部门状态
        Route::put('status', 'staff.DepartmentController/updateStatus');

        // 带参数的路由放在后面
        // 获取部门详情
        Route::get(':id', 'staff.DepartmentController/read');
        // 删除部门
        Route::delete(':id', 'staff.DepartmentController/delete');
    });

    // 部门科室管理
    Route::group('department-office', function () {
        // 精确匹配路由优先
        // 获取科室列表
        Route::get('list', 'staff.DepartmentOfficeController/list');
        // 添加科室
        Route::post('', 'staff.DepartmentOfficeController/save');
        // 更新科室
        Route::put('', 'staff.DepartmentOfficeController/update');
        // 更新科室状态
        Route::put('status', 'staff.DepartmentOfficeController/updateStatus');
        // 获取指定部门的科室列表
        Route::get('department/:departmentId', 'staff.DepartmentOfficeController/getByDepartment');

        // 带参数的路由放在后面
        // 获取科室详情
        Route::get(':id', 'staff.DepartmentOfficeController/read');
        // 删除科室
        Route::delete(':id', 'staff.DepartmentOfficeController/delete');
    });

    // 部门人员管理
    Route::group('department-staff', function () {
        // 精确匹配路由优先
        // 获取人员列表
        Route::get('list', 'staff.DepartmentStaffController/list');
        // 添加人员
        Route::post('', 'staff.DepartmentStaffController/save');
        // 更新人员
        Route::put('', 'staff.DepartmentStaffController/update');
        // 更新人员状态
        Route::put('status', 'staff.DepartmentStaffController/updateStatus');
        // 获取指定部门的人员列表
        Route::get('department/:departmentId', 'staff.DepartmentStaffController/getByDepartment');
        // 获取指定科室的人员列表
        Route::get('office/:officeId', 'staff.DepartmentStaffController/getByOffice');

        // 带参数的路由放在后面
        // 获取人员详情
        Route::get(':id', 'staff.DepartmentStaffController/read');
        // 删除人员
        Route::delete(':id', 'staff.DepartmentStaffController/delete');
    });

    // 教职工档案管理
    Route::group('staff-archive', function () {
        // 精确匹配路由优先
        // 获取教职工档案列表
        Route::get('list', 'staff.StaffArchiveController/list');
        // 获取教职工类型列表
        Route::get('staff-type/list', 'staff.StaffArchiveController/getStaffTypeList');
        // 获取部门列表
        Route::get('department/list', 'staff.StaffArchiveController/getDepartmentList');
        // 获取工资级别列表
        Route::get('salary-category/list', 'staff.StaffArchiveController/getSalaryCategoryList');
        // 添加教职工档案
        Route::post('', 'staff.StaffArchiveController/save');
        // 更新教职工档案
        Route::put('', 'staff.StaffArchiveController/update');
        // 批量删除教职工档案
        Route::delete('batch', 'staff.StaffArchiveController/batchDelete');
        // 批量更新教职工档案
        Route::put('batch', 'staff.StaffArchiveController/batchUpdate');
        // 更新教职工状态
        Route::put('status', 'staff.StaffArchiveController/updateStatus');
        // 上传教师资格证图片
        Route::post('upload-cert', 'staff.StaffArchiveController/uploadCertImage');
        // 删除教师资格证图片
        Route::post('delete-cert', 'staff.StaffArchiveController/deleteCertImage');
        // 批量导入教职工档案
        Route::post('batch-import', 'staff.StaffArchiveController/batchImport');

        // 带参数的路由放在后面
        // 获取教职工档案详情
        Route::get(':id', 'staff.StaffArchiveController/read');
        // 删除教职工档案
        Route::delete(':id', 'staff.StaffArchiveController/delete');
    });

    // 科室计划管理
    Route::group('office-plan', function () {
        // 精确匹配路由优先
        // 获取计划列表
        Route::get('list', 'staff.OfficePlanController/list');
        // 导出计划数据
        Route::get('export', 'staff.OfficePlanController/export');
        // 添加计划
        Route::post('', 'staff.OfficePlanController/save');
        // 更新计划
        Route::put('', 'staff.OfficePlanController/update');
        // 导入计划数据
        Route::post('import', 'staff.OfficePlanController/import');
        // 提交计划反馈
        Route::post('feedback', 'staff.OfficePlanController/feedback');

        // 带参数的路由放在后面
        // 获取计划详情
        Route::get(':id', 'staff.OfficePlanController/read');
        // 删除计划
        Route::delete(':id', 'staff.OfficePlanController/delete');
    });
});

// 考勤规则管理相关路由
Route::group('/api/v1/attendance', function () {
    // 请假类型管理
    Route::group('leave-type', function () {
        // 精确匹配路由优先
        // 获取请假类型列表
        Route::get('list', 'staff.LeaveTypeController/list');
        // 添加请假类型
        Route::post('', 'staff.LeaveTypeController/save');
        // 更新请假类型
        Route::put('', 'staff.LeaveTypeController/update');
        // 更新请假类型状态
        Route::put('status', 'staff.LeaveTypeController/updateStatus');

        // 带参数的路由放在后面
        // 获取请假类型详情
        Route::get(':id', 'staff.LeaveTypeController/read');
        // 删除请假类型
        Route::delete(':id', 'staff.LeaveTypeController/delete');
    });

    // 工作日管理
    Route::group('work-day', function () {
        // 精确匹配路由优先
        // 获取工作日列表
        Route::get('list', 'staff.WorkDayController/list');
        // 批量设置工作日
        Route::post('batch-set', 'staff.WorkDayController/batchSet');
        // 导入节假日数据
        Route::post('import-holidays/:year', 'staff.WorkDayController/importHolidays');
        // 重置工作日设置(整年)
        Route::post('reset/:year', 'staff.WorkDayController/reset');
        // 重置工作日设置(指定月份)
        Route::post('reset', 'staff.WorkDayController/reset');
    });
});

// 费用管理相关路由
Route::group('/api/v1/fee', function () {
    // 费用类型管理
    Route::group('type', function () {
        // 获取费用类型列表
        Route::get('list', 'fee.TypeController/list');
        // 获取费用类型下拉选项
        Route::get('options', 'fee.TypeController/options');
        // 添加费用类型
        Route::post('', 'fee.TypeController/save');
        // 获取费用类型详情
        Route::get(':id', 'fee.TypeController/read');
        // 更新费用类型
        Route::put(':id', 'fee.TypeController/update');
        // 删除费用类型
        Route::delete(':id', 'fee.TypeController/delete');
    });

    // 收费计划管理
    Route::group('plan', function () {
        // 获取收费计划列表
        Route::get('list', 'fee.PlanController/list');
        // 获取年级列表（用于下拉选择）
        Route::get('grade/list', 'fee.PlanController/getGradeList');
        // 添加收费计划
        Route::post('', 'fee.PlanController/save');
        // 获取收费计划详情
        Route::get(':id', 'fee.PlanController/read');
        // 更新收费计划
        Route::put(':id', 'fee.PlanController/update');
        // 删除收费计划
        Route::delete(':id', 'fee.PlanController/delete');
    });
});

// 实训基地管理相关路由
Route::group('/api/v1/training-base', function () {
    Route::group('base', function () {
        // 获取实训基地列表
        Route::get('list', 'training.BaseController/list');
        // 添加实训基地
        Route::post('', 'training.BaseController/save');
        // 获取实训基地详情
        Route::get(':id', 'training.BaseController/read');
        // 更新实训基地
        Route::put(':id', 'training.BaseController/update');
        // 删除实训基地
        Route::delete(':id', 'training.BaseController/delete');
    });

    // 实训基地使用登记
    Route::group('usage-registration', function () {
        // 获取使用登记列表
        Route::get('list', 'training.UsageController/list');
        // 添加使用登记
        Route::post('', 'training.UsageController/save');
        // 获取使用登记详情
        Route::get(':id', 'training.UsageController/read');
        // 更新使用登记
        Route::put(':id', 'training.UsageController/update');
        // 删除使用登记
        Route::delete(':id', 'training.UsageController/delete');
    });

    // 实训基地使用审核
    Route::group('usage-approval', function () {
        // 获取审核列表
        Route::get('list', 'training.ApprovalController/list');
        // 获取使用登记详情
        Route::get(':id', 'training.ApprovalController/read');
        // 审批使用登记
        Route::post('approve', 'training.ApprovalController/approve');
    });

    // 获取实训基地简单列表（用于下拉选择）
    Route::get('simple-list', 'training.UsageController/simpleList');
});

// 班级学生管理相关路由
Route::group('/api/v1/student-management', function () {
    // 班级管理
    Route::group('class', function () {
        // 获取班级列表
        Route::get('list', 'student_management.ClassManagementController/getClassList');
        // 获取班级下的学生列表
        Route::get('students', 'student_management.ClassManagementController/getStudentsByClass');
        // 导出学生数据
        Route::get('export-students', 'student_management.ClassManagementController/exportStudents');
        // 获取年级列表（用于下拉框）
        Route::get('grade-options', 'student_management.ClassManagementController/getGradeList');
        // 获取班主任列表（用于下拉框）
        Route::get('teacher-options', 'student_management.ClassManagementController/getTeacherList');
    });

    // 学生请假管理
    Route::group('leave', function () {
        // 获取学生请假记录
        Route::get('records', 'student_management.ClassManagementController/getStudentLeaveRecords');
        // 添加学生请假记录
        Route::post('add', 'student_management.ClassManagementController/addStudentLeave');
        // 记录学生出校
        Route::post('leave-school', 'student_management.ClassManagementController/recordStudentLeaveSchool');
        // 记录学生回校
        Route::post('return-school', 'student_management.ClassManagementController/recordStudentReturnSchool');
        // 销假
        Route::post('close', 'student_management.ClassManagementController/closeStudentLeave');
    });

    // 学生收费管理
    Route::group('fee', function () {
        // 获取学生收费记录
        Route::get('records', 'student_management.ClassManagementController/getStudentFeeRecords');
        // 添加学生收费记录
        Route::post('add', 'student_management.ClassManagementController/addStudentFee');
        // 修改学生缴费记录
        Route::put('update-record', 'student_management.ClassManagementController/updateStudentFeeRecord');
        // 删除学生缴费记录
        Route::delete('delete-record', 'student_management.ClassManagementController/deleteStudentFeeRecord');
        // 获取收费类型列表（用于下拉框）
        Route::get('type-options', 'student_management.ClassManagementController/getFeeTypeList');
        // 获取收费计划列表
        Route::get('plan-list', 'student_management.ClassManagementController/getFeePlanList');
        // 获取班级收费计划列表
        Route::get('class-plans', 'student_management.ClassManagementController/getClassFeePlans');
        // 获取带学生缴费状态的班级收费计划列表
        Route::get('student-class-plans', 'student_management.ClassManagementController/getStudentClassFeePlans');
    });

    // 费用类型
    Route::get('fee/type-options', 'student_management.FeeTypeController/options');
});

// 资产管理相关路由
Route::group('/api/v1/asset-management', function () {
    // 资产信息管理
    Route::group('assets', function () {
        // 获取资产状态历史
        Route::get(':assetId/status-history', 'asset.AssetInfoController/getStatusHistory');
        // 获取资产维修记录
        Route::get(':assetId/repairs', 'asset.RepairRecordController/getAssetRepairs');
        // 获取资产报废记录
        Route::get(':assetId/scraps', 'asset.ScrapRecordController/getAssetScraps');
        // 获取资产列表
        Route::get('', 'asset.AssetInfoController/list');
        // 添加资产信息
        Route::post('', 'asset.AssetInfoController/save');
        // 获取资产详情
        Route::get(':id', 'asset.AssetInfoController/read');
        // 更新资产信息
        Route::put(':id', 'asset.AssetInfoController/update');
        // 删除资产信息
        Route::delete(':id', 'asset.AssetInfoController/delete');
    });

    // 维修记录管理
    Route::group('repairs', function () {
        // 维修完成
        Route::put(':id/complete', 'asset.RepairRecordController/completeRepair');
        // 获取维修记录列表
        Route::get('', 'asset.RepairRecordController/list');
        // 添加维修记录
        Route::post('', 'asset.RepairRecordController/save');
        // 获取维修记录详情
        Route::get(':id', 'asset.RepairRecordController/read');
        // 更新维修记录
        Route::put(':id', 'asset.RepairRecordController/update');
        // 删除维修记录
        Route::delete(':id', 'asset.RepairRecordController/delete');
    });

    // 报废记录管理
    Route::group('scraps', function () {
        // 从维修记录创建报废记录
        Route::post('from-repair/:repairId', 'asset.ScrapRecordController/createFromRepair');
        // 获取报废记录列表
        Route::get('', 'asset.ScrapRecordController/list');
        // 添加报废记录
        Route::post('', 'asset.ScrapRecordController/save');
        // 获取报废记录详情
        Route::get(':id', 'asset.ScrapRecordController/read');
        // 更新报废记录
        Route::put(':id', 'asset.ScrapRecordController/update');
        // 删除报废记录
        Route::delete(':id', 'asset.ScrapRecordController/delete');
    });
});

// 仓库管理相关路由
Route::group('/api/v1/asset-management/warehouse', function () {
    // 产品类型管理
    Route::group('product-types', function () {
        // 获取产品类型列表
        Route::get('', 'asset.warehouse.ProductTypeController/list');
        // 获取所有产品类型（用于下拉选择）
        Route::get('all', 'asset.warehouse.ProductTypeController/all');
        // 添加产品类型
        Route::post('', 'asset.warehouse.ProductTypeController/save');
        // 获取产品类型详情
        Route::get(':id', 'asset.warehouse.ProductTypeController/read');
        // 更新产品类型
        Route::put(':id', 'asset.warehouse.ProductTypeController/update');
        // 删除产品类型
        Route::delete(':id', 'asset.warehouse.ProductTypeController/delete');
    });

    // 入库记录管理
    Route::group('inbound', function () {
        // 获取入库记录列表
        Route::get('', 'asset.warehouse.InboundRecordController/list');
        // 添加入库记录
        Route::post('', 'asset.warehouse.InboundRecordController/save');
        // 获取入库记录详情
        Route::get(':id', 'asset.warehouse.InboundRecordController/read');
        // 更新入库记录
        Route::put(':id', 'asset.warehouse.InboundRecordController/update');
        // 删除入库记录
        Route::delete(':id', 'asset.warehouse.InboundRecordController/delete');
    });

    // 库存记录管理
    Route::group('inventory', function () {
        // 获取库存下拉列表
        Route::get('dropdown', 'asset.warehouse.InventoryRecordController/dropdown');
        // 获取库存记录列表
        Route::get('', 'asset.warehouse.InventoryRecordController/list');
        // 获取库存记录详情
        Route::get(':id', 'asset.warehouse.InventoryRecordController/read');
        // 检查库存
        Route::get('check-stock', 'asset.warehouse.InventoryRecordController/checkStock');
    });

    // 出库记录管理
    Route::group('outbound', function () {
        // 获取出库记录列表
        Route::get('', 'asset.warehouse.OutboundRecordController/list');
        // 添加出库记录
        Route::post('', 'asset.warehouse.OutboundRecordController/save');
        // 获取出库记录详情
        Route::get(':id', 'asset.warehouse.OutboundRecordController/read');
        // 更新出库记录
        Route::put(':id', 'asset.warehouse.OutboundRecordController/update');
        // 删除出库记录
        Route::delete(':id', 'asset.warehouse.OutboundRecordController/delete');
    });
});

// 监控设备相关路由
Route::group('/api/v1/surveillance', function () {
    // 获取默认监控设备信息
    Route::get('device/default', 'surveillance.DeviceController/getDefault');
});

// 审批系统相关路由
Route::group('/api/v1/approval-management', function () {
    // 审批模板相关接口
    Route::group('templates', function () {
        // 获取审批模板列表
        Route::get('', 'approval.TemplateController/list');
        // 添加审批模板
        Route::post('', 'approval.TemplateController/save');
        // 获取审批模板详情
        Route::get(':id', 'approval.TemplateController/read');
        // 更新审批模板
        Route::put(':id', 'approval.TemplateController/update');
        // 删除审批模板
        Route::delete(':id', 'approval.TemplateController/delete');
    });

    // 审批流程相关接口
    Route::group('processes', function () {
        // 获取审批流程列表
        Route::get('', 'approval.ProcessController/list');
        // 添加审批流程
        Route::post('', 'approval.ProcessController/save');
        // 获取审批流程详情
        Route::get(':id', 'approval.ProcessController/read');
        // 更新审批流程
        Route::put(':id', 'approval.ProcessController/update');
        // 删除审批流程
        Route::delete(':id', 'approval.ProcessController/delete');
    });

    // 审批节点相关接口
    Route::group('nodes', function () {
        // 获取审批节点列表
        Route::get('', 'approval.NodeController/list');
        // 添加审批节点
        Route::post('', 'approval.NodeController/save');
        // 获取审批节点详情
        Route::get(':id', 'approval.NodeController/read');
        // 更新审批节点
        Route::put(':id', 'approval.NodeController/update');
        // 删除审批节点
        Route::delete(':id', 'approval.NodeController/delete');
    });

    // 审批实例相关接口
    Route::group('instances', function () {
        // 获取审批实例列表
        Route::get('', 'approval.InstanceController/list');
        // 获取审批实例详情
        Route::get(':id', 'approval.InstanceController/read');
    });

    // 我的申请相关接口
    Route::group('my-apply', function () {
        // 获取我的申请列表
        Route::get('', 'approval.MyApplyController/list');
        // 撤回申请
        Route::post(':id/revoke', 'approval.MyApplyController/revoke');
    });

    // 待我审批相关接口
    Route::group('approval', function () {
        // 创建审批实例
        Route::post('instances', 'approval.InstanceController/save');
        // 获取待我审批列表
        Route::get('pending', 'approval.ApprovalController/pending');
        // 获取我已审批列表
        Route::get('approved', 'approval.ApprovalController/approved');
        // 提交审批
        Route::post('approve', 'approval.ApprovalController/approve');
    });

    // 请假申请相关接口
    Route::group('leave', function () {
        // 获取请假列表（用于请假管理）
        Route::get('list', 'approval.LeaveController/list');
        // 批量销假接口
        Route::post('batch-cancel', 'approval.LeaveController/batchCancel');
        // 获取待销假列表
        Route::get('pending-cancel', 'approval.LeaveController/pendingCancelList');
        // 销假接口
        Route::put('cancel/:id', 'approval.LeaveController/cancel');
        // 创建请假申请
        Route::post('', 'approval.LeaveController/save');
        // 获取请假详情
        Route::get(':id', 'approval.LeaveController/read');
    });

    // 系统相关接口
    Route::group('system', function () {
        // 获取用户列表
        Route::get('users', 'approval.SystemController/users');
        // 获取角色列表
        Route::get('roles', 'approval.SystemController/roles');
        // 获取部门列表
        Route::get('departments', 'approval.SystemController/departments');
        // 获取请假类型列表
        Route::get('leave-types', 'approval.SystemController/leaveTypes');
        // 文件上传
        Route::post('upload', 'approval.SystemController/upload');
    });
});
