<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 日课程验证器
 */
class DailyCourse extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id' => 'require|number',
        'name' => 'require|max:50|unique:daily_course',
        'start_time' => 'require|checkTimeFormat:H:i:s',
        'end_time' => 'require|checkTimeFormat:H:i:s|gt:start_time',
        'sort' => 'number|egt:0',
        'remark' => 'max:255',
        'status' => 'in:0,1'
    ];

    /**
     * 错误消息
     * @var array
     */
    protected $message = [
        'id.require' => '日课程ID不能为空',
        'id.number' => '日课程ID必须是数字',
        'name.require' => '日课程名称不能为空',
        'name.max' => '日课程名称不能超过50个字符',
        'name.unique' => '日课程名称已存在',
        'start_time.require' => '开始时间不能为空',
        'start_time.checkTimeFormat' => '开始时间格式不正确',
        'end_time.require' => '结束时间不能为空',
        'end_time.checkTimeFormat' => '结束时间格式不正确',
        'end_time.gt' => '结束时间必须大于开始时间',
        'sort.number' => '排序必须是数字',
        'sort.egt' => '排序必须大于或等于0',
        'remark.max' => '备注不能超过255个字符',
        'status.in' => '状态只能是0或1'
    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'save' => ['name', 'start_time', 'end_time', 'sort', 'remark', 'status'],
        'update' => ['id', 'name', 'start_time', 'end_time', 'sort', 'remark', 'status'],
        'delete' => ['id'],
        'updateStatus' => ['id', 'status']
    ];

    /**
     * 时间格式验证
     * 
     * @param string $value 时间值
     * @param string $rule 规则
     * @param array $data 所有数据
     * @return bool|string
     */
    protected function checkTimeFormat($value, $rule, $data = [])
    {
        $pattern = '/^\d{2}:\d{2}:\d{2}$/';
        if (!preg_match($pattern, $value)) {
            return false;
        }

        $parts = explode(':', $value);
        if (count($parts) !== 3) {
            return false;
        }

        $hour = (int)$parts[0];
        $minute = (int)$parts[1];
        $second = (int)$parts[2];

        return ($hour >= 0 && $hour <= 23 && $minute >= 0 && $minute <= 59 && $second >= 0 && $second <= 59);
    }
}
