<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 报废记录模型
 */
class ScrapRecord extends Model
{
    // 设置表名
    protected $name = 'scrap_record';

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
        'scrap_time' => 'date'
    ];

    /**
     * 获取所属资产
     */
    public function asset()
    {
        return $this->belongsTo(AssetInfo::class, 'asset_id', 'id');
    }

    /**
     * 处理报废后的资产状态更新
     * 
     * @param string $operator 操作人
     * @return bool
     */
    public function handleAssetStatusUpdate($operator = null)
    {
        // 获取相关资产
        $asset = $this->asset;

        if (!$asset) {
            return false;
        }

        // 更新资产状态
        if ($this->scrap_quantity == $asset->quantity) {
            // 如果全部报废，将资产状态更改为已报废
            $asset->updateAssetStatus(
                AssetInfo::STATUS_SCRAPPED,
                '资产全部报废',
                $this->id,
                'scrap',
                $this->scrap_quantity,
                $operator
            );
        } else {
            // 如果部分报废，资产状态保持正常，但减少可用数量
            $asset->updateAssetStatus(
                AssetInfo::STATUS_NORMAL,
                '资产部分报废',
                $this->id,
                'scrap',
                $this->scrap_quantity,
                $operator
            );
        }

        // 更新可用数量
        return $asset->updateAvailableQuantity(-$this->scrap_quantity);
    }
}
