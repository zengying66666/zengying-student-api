<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 入库记录模型
 */
class InboundRecord extends Model
{
    // 设置表名
    protected $name = 'inbound_record';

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
        'purchase_time' => 'date',
        'inbound_time' => 'datetime'
    ];

    /**
     * 关联产品类型
     */
    public function productType()
    {
        return $this->belongsTo(ProductType::class, 'product_type_id', 'id');
    }
}
