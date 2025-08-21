<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 课程表模型
 */
class Schedule extends Model
{
    /**
     * 数据表名称
     * @var string
     */
    protected $name = 'schedule';

    /**
     * 自动写入时间戳
     * @var bool
     */
    protected $autoWriteTimestamp = true;

    /**
     * 创建时间字段
     * @var string
     */
    protected $createTime = 'create_time';

    /**
     * 更新时间字段
     * @var string
     */
    protected $updateTime = 'update_time';

    /**
     * 关联班级模型
     * 
     * @return \think\model\relation\BelongsTo
     */
    public function schoolClass()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    /**
     * 关联日课程模型
     * 
     * @return \think\model\relation\BelongsTo
     */
    public function dailyCourse()
    {
        return $this->belongsTo(DailyCourse::class, 'daily_course_id');
    }

    /**
     * 关联课程模型
     * 
     * @return \think\model\relation\BelongsTo
     */
    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * 关联教职工模型
     * 
     * @return \think\model\relation\BelongsTo
     */
    public function teacher()
    {
        return $this->belongsTo(StaffArchive::class, 'teacher_id');
    }
}
