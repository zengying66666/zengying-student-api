<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 科室计划任务反馈模型
 */
class OfficePlanFeedback extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'office_plan_feedbacks';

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
    protected $createTime = 'create_time';

    /**
     * 更新时间字段
     * @var null
     */
    protected $updateTime = null;

    /**
     * 获取关联的计划
     * @return \think\model\relation\BelongsTo
     */
    public function plan()
    {
        return $this->belongsTo(OfficePlan::class, 'plan_id');
    }

    /**
     * 获取关联的任务项
     * @return \think\model\relation\BelongsTo
     */
    public function task()
    {
        return $this->belongsTo(OfficePlanTask::class, 'task_id');
    }
}
