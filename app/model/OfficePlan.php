<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 科室计划模型
 */
class OfficePlan extends Model
{
    // 设置表名
    protected $name = 'office_plan';

    // 设置字段信息
    protected $schema = [
        'id'                  => 'int',
        'task_name'          => 'string',
        'start_time'         => 'date',
        'end_time'           => 'date',
        'department_id'      => 'int',
        'department_name'    => 'string',
        'manager_id'         => 'int',
        'manager_name'       => 'string',
        'create_time'        => 'datetime',
        'content'            => 'string',
        'status'             => 'int',
        'feedback_content'   => 'string',
        'feedback_operator_id' => 'int',
        'feedback_operator'  => 'string',
        'feedback_time'      => 'datetime',
    ];

    // 状态常量
    const STATUS_ACTIVE = 1; // 有效
    const STATUS_VOID = 0;   // 作废

    // 状态文本映射
    public static $statusText = [
        self::STATUS_ACTIVE => '有效',
        self::STATUS_VOID => '作废'
    ];

    // 获取状态文本
    public function getStatusTextAttr($value, $data)
    {
        return self::$statusText[$data['status']] ?? '未知';
    }

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;
    protected $createTime = 'create_time';
    protected $updateTime = false;

    /**
     * 获取任务项列表
     * @return \think\model\relation\HasMany
     */
    public function tasks()
    {
        return $this->hasMany(OfficePlanTask::class, 'plan_id')->order('order_num', 'asc');
    }

    /**
     * 获取是否有反馈的属性
     * @param $value
     * @param $data
     * @return bool
     */
    public function getHasFeedbackAttr($value, $data)
    {
        if (!empty($data['feedback_content']) || !empty($data['feedback_time'])) {
            return true;
        }

        // 如果没有旧的反馈数据，则检查是否有新的任务反馈
        $feedbackCount = OfficePlanFeedback::where('plan_id', $data['id'])->count();
        return $feedbackCount > 0;
    }

    /**
     * 检查是否所有任务都有反馈
     * @return bool
     */
    public function allTasksHaveFeedback()
    {
        $tasks = $this->tasks()->select();
        if ($tasks->isEmpty()) {
            return !empty($this->feedback_content);
        }

        foreach ($tasks as $task) {
            if (empty($task->feedback)) {
                return false;
            }
        }

        return true;
    }
}
