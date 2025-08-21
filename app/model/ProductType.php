<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 产品类型模型
 */
class ProductType extends Model
{
    // 设置表名
    protected $name = 'product_type';

    // 设置主键
    protected $pk = 'id';

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;

    // 定义时间戳字段名
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    /**
     * 常量定义 - 固定资产类型ID (用于后续判断)
     */
    const FIXED_ASSET_TYPE = 1;
    const CONSUMABLE_TYPE = 2;

    /**
     * 关联入库记录
     */
    public function inboundRecords()
    {
        return $this->hasMany(InboundRecord::class, 'product_type_id', 'id');
    }

    /**
     * 关联库存记录
     */
    public function inventoryRecords()
    {
        return $this->hasMany(InventoryRecord::class, 'product_type_id', 'id');
    }

    /**
     * 关联出库记录
     */
    public function outboundRecords()
    {
        return $this->hasMany(OutboundRecord::class, 'product_type_id', 'id');
    }
}
