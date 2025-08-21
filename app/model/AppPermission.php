<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 小程序权限模型
 */
class AppPermission extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'app_permission';

    /**
     * 主键
     * @var string
     */
    protected $pk = 'id';

    /**
     * 自动写入时间戳
     * @var bool
     */
    protected $autoWriteTimestamp = true;

    /**
     * 创建时间字段
     * @var string
     */
    protected $createTime = 'created_at';

    /**
     * 更新时间字段
     * @var string
     */
    protected $updateTime = 'updated_at';

    /**
     * 权限项列表
     */
    public static $permissionItems = [
        '08' => '个人档案',
        '09' => '课程查看',
        '10' => '请假管理',
        '11' => '加班管理',
        '12' => '工作计划',
        '13' => '学生档案',
        '14' => '学生考勤汇总',
        '15' => '班级管理',
        '16' => '宿舍管理',
        '17' => '学生管理',
        '18' => '课程调整',
        '19' => '成绩管理',
        '20' => '教职工管理',
        '21' => '教职工考勤',
        '22' => '课程安排',
        '23' => '学科管理',
        '24' => '实训基地管理',
        '25' => '部门管理',
        '26' => '工作计划处理',
        '27' => '实训基地预约',
        '28' => '学科建设',
        '29' => '校园安防',
    ];

    /**
     * 关联教职工档案
     * @return \think\model\relation\BelongsTo
     */
    public function staffArchive()
    {
        return $this->belongsTo(StaffArchive::class, 'staff_archive_id', 'id');
    }
}
