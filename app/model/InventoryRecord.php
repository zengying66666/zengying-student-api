<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 库存记录模型
 */
class InventoryRecord extends Model
{
    // 设置表名
    protected $name = 'inventory_record';

    // 设置主键
    protected $pk = 'id';

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;

    // 定义时间戳字段名
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';

    /**
     * 关联产品类型
     */
    public function productType()
    {
        return $this->belongsTo(ProductType::class, 'product_type_id', 'id');
    }

    /**
     * 查找或创建库存记录
     *
     * @param array $data 库存数据
     * @return InventoryRecord
     */
    public static function findOrCreate(array $data)
    {
        // 查找匹配的库存记录
        $inventory = self::where([
            'product_type_id' => $data['product_type_id'],
            'product_name' => $data['product_name'],
            'product_model' => $data['product_model'],
            'specification' => $data['specification']
        ])->find();

        // 如果不存在则创建
        if (!$inventory) {
            $inventory = new self();
            $inventory->save([
                'product_type_id' => $data['product_type_id'],
                'product_name' => $data['product_name'],
                'product_model' => $data['product_model'],
                'specification' => $data['specification'],
                'quantity' => $data['quantity'],
                'unit' => $data['unit'],
                'remark' => $data['remark'] ?? ''
            ]);
        } else {
            // 如果存在则更新数量
            $inventory->quantity += $data['quantity'];
            $inventory->save();
        }

        return $inventory;
    }

    /**
     * 减少库存数量
     *
     * @param array $data 出库数据
     * @return boolean 是否成功
     */
    public static function reduceQuantity(array $data)
    {
        // 查找匹配的库存记录
        $inventory = self::where([
            'product_type_id' => $data['product_type_id'],
            'product_name' => $data['product_name'],
            'product_model' => $data['product_model'],
            'specification' => $data['specification']
        ])->find();

        // 如果不存在或库存不足则返回失败
        if (!$inventory || $inventory->quantity < $data['quantity']) {
            return false;
        }

        // 减少库存数量
        $inventory->quantity -= $data['quantity'];
        $inventory->save();

        return true;
    }
}
