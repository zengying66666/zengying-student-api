<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 工作日模型
 * 
 * @property int $id 工作日ID
 * @property string $date 日期
 * @property bool $is_work_day 是否为工作日
 * @property int $year 年份
 * @property int $month 月份
 * @property int $day 日
 * @property int $weekday 星期几
 * @property int $type 类型：1-正常工作日，2-休息日，3-法定节假日，4-调休工作日
 * @property string $remark 标记说明
 * @property string $create_time 创建时间
 * @property string $update_time 更新时间
 */
class WorkDay extends Model
{
    // 设置表名
    protected $name = 'work_day';

    // 设置主键
    protected $pk = 'id';

    // 自动时间戳
    protected $autoWriteTimestamp = true;

    // 日期格式自动转换
    protected $dateFormat = 'Y-m-d H:i:s';

    // 日期字段
    protected $datetime = ['create_time', 'update_time'];

    // 类型转换
    protected $type = [
        'id' => 'integer',
        'is_work_day' => 'boolean',
        'year' => 'integer',
        'month' => 'integer',
        'day' => 'integer',
        'weekday' => 'integer',
        'type' => 'integer',
    ];

    // 属性修改器
    public function getIsWorkDayAttr($value)
    {
        return (bool)$value;
    }
}
