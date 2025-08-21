<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 出库记录模型
 */
class OutboundRecord extends Model
{
    // 设置表名
    protected $name = 'outbound_record';

    // 设置主键
    protected $pk = 'id';

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;

    // 定义时间戳字段名
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    /**
     * 日期字段自动格式化
     */
    protected $type = [
        'receive_time' => 'date',
        'outbound_time' => 'timestamp'
    ];

    /**
     * 关联产品类型
     */
    public function productType()
    {
        return $this->belongsTo(ProductType::class, 'product_type_id', 'id');
    }

    /**
     * 关联部门
     */
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id', 'id');
    }
}
