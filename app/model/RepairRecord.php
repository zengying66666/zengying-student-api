<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 维修记录模型
 */
class RepairRecord extends Model
{
    // 设置表名
    protected $name = 'repair_record';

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
        'repair_time' => 'date'
    ];

    /**
     * 维修状态常量
     */
    const STATUS_REPAIRING = 1;   // 维修中
    const STATUS_REPAIRED = 2;    // 已修复
    const STATUS_UNREPAIRABLE = 3; // 无法修复

    /**
     * 状态文本映射
     */
    public static $statusTextMap = [
        self::STATUS_REPAIRING => '维修中',
        self::STATUS_REPAIRED => '已修复',
        self::STATUS_UNREPAIRABLE => '无法修复'
    ];

    /**
     * 获取状态文本
     * 
     * @param int $value
     * @param array $data
     * @return string
     */
    public function getStatusTextAttr($value, $data)
    {
        $status = $data['status'] ?? self::STATUS_REPAIRING;
        return self::$statusTextMap[$status] ?? '未知';
    }

    /**
     * 获取所属资产
     */
    public function asset()
    {
        return $this->belongsTo(AssetInfo::class, 'asset_id', 'id');
    }

    /**
     * 完成维修
     * 
     * @param int $status 维修结果状态
     * @param string $operator 操作人
     * @return bool
     */
    public function completeRepair($status, $operator = null)
    {
        // 更新维修记录状态
        $this->status = $status;
        $result = $this->save();

        if ($result) {
            // 获取相关资产
            $asset = $this->asset;

            // 如果维修成功，将资产状态更改为正常
            if ($status == self::STATUS_REPAIRED) {
                // 若全部资产都已修复，则恢复资产状态
                if ($asset->quantity == $this->repair_quantity) {
                    $asset->updateAssetStatus(
                        AssetInfo::STATUS_NORMAL,
                        '维修完成',
                        $this->id,
                        'repair',
                        $this->repair_quantity,
                        $operator
                    );
                }

                // 恢复可用数量
                $asset->updateAvailableQuantity($this->repair_quantity);
            }
            // 如果无法修复，考虑报废
            else if ($status == self::STATUS_UNREPAIRABLE) {
                // 创建报废记录的逻辑可以在控制器中实现
                // 这里仅更新状态
                $asset->updateAssetStatus(
                    AssetInfo::STATUS_SCRAPPED,
                    '无法修复，已报废',
                    $this->id,
                    'repair',
                    $this->repair_quantity,
                    $operator
                );
            }
        }

        return $result;
    }
}
