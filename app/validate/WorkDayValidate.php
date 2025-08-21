<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 工作日验证器
 */
class WorkDayValidate extends Validate
{
    // 验证规则
    protected $rule = [
        'id' => 'require|number|gt:0',
        'date' => 'require|date',
        'is_work_day' => 'require|boolean',
        'year' => 'require|number|egt:2000|elt:2100',
        'month' => 'require|number|egt:1|elt:12',
        'day' => 'require|number|egt:1|elt:31',
        'weekday' => 'require|number|egt:0|elt:6',
        'type' => 'require|in:1,2,3,4',
        'remark' => 'max:255',
        'dates' => 'require|array',
    ];

    // 错误消息
    protected $message = [
        'id.require' => '工作日ID不能为空',
        'id.number' => '工作日ID必须为数字',
        'id.gt' => '工作日ID必须大于0',
        'date.require' => '日期不能为空',
        'date.date' => '日期格式不正确',
        'is_work_day.require' => '是否为工作日不能为空',
        'is_work_day.boolean' => '是否为工作日必须为布尔值',
        'year.require' => '年份不能为空',
        'year.number' => '年份必须为数字',
        'year.egt' => '年份不能小于2000',
        'year.elt' => '年份不能大于2100',
        'month.require' => '月份不能为空',
        'month.number' => '月份必须为数字',
        'month.egt' => '月份不能小于1',
        'month.elt' => '月份不能大于12',
        'day.require' => '日不能为空',
        'day.number' => '日必须为数字',
        'day.egt' => '日不能小于1',
        'day.elt' => '日不能大于31',
        'weekday.require' => '星期几不能为空',
        'weekday.number' => '星期几必须为数字',
        'weekday.egt' => '星期几不能小于0',
        'weekday.elt' => '星期几不能大于6',
        'type.require' => '类型不能为空',
        'type.in' => '类型必须为1-4之间的值',
        'remark.max' => '备注不能超过255个字符',
        'dates.require' => '日期列表不能为空',
        'dates.array' => '日期列表必须为数组',
    ];

    // 验证场景
    protected $scene = [
        'create' => ['date', 'is_work_day', 'year', 'month', 'day', 'weekday', 'type', 'remark'],
        'update' => ['id', 'date', 'is_work_day', 'year', 'month', 'day', 'weekday', 'type', 'remark'],
        'batch_set' => ['dates', 'is_work_day', 'type', 'remark'],
        'import' => ['year'],
        'reset' => ['year', 'month'],
    ];
}
