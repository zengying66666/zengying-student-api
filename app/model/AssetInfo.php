<?php

declare(strict_types=1);

namespace app\model;

use think\Model;
use think\facade\Db;

/**
 * 资产信息模型
 */
class AssetInfo extends Model
{
    // 设置表名
    protected $name = 'asset_info';

    // 自动写入时间戳
    protected $autoWriteTimestamp = true;

    // 状态常量
    const STATUS_NORMAL = 1;        // 正常
    const STATUS_REPAIRING = 2;     // 维修中
    const STATUS_SCRAPPED = 3;      // 已报废

    // 状态文本映射
    public static $statusTextMap = [
        self::STATUS_NORMAL => '正常',
        self::STATUS_REPAIRING => '维修中',
        self::STATUS_SCRAPPED => '已报废',
    ];

    /**
     * 状态文本获取器
     */
    public function getStatusTextAttr()
    {
        return self::$statusTextMap[$this->status] ?? '未知';
    }

    /**
     * 更新资产状态
     * 现在只用于整体状态更新，而不负责数量的变更
     *
     * @param int $newStatus 新状态
     * @param string $reason 变更原因
     * @param int|null $recordId 相关记录ID
     * @param string|null $recordType 相关记录类型
     * @param int $changeQuantity 变更数量
     * @param string $operator 操作人
     * @return bool
     */
    public function updateAssetStatus(int $newStatus, string $reason, ?int $recordId, ?string $recordType, int $changeQuantity, string $operator)
    {
        // 记录之前的状态
        $previousStatus = $this->status;

        // 更新状态
        $this->status = $newStatus;
        $this->save();

        // 记录状态变更历史
        return Db::table('asset_status_history')->insert([
            'asset_id' => $this->id,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'change_reason' => $reason,
            'related_record_id' => $recordId,
            'related_record_type' => $recordType,
            'change_quantity' => $changeQuantity,
            'operator' => $operator,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * 更新资产可用数量
     *
     * @param int $changeValue 变更值(正数增加，负数减少)
     * @return bool
     */
    public function updateAvailableQuantity(int $changeValue)
    {
        if ($changeValue == 0) {
            return true;
        }

        $newAvailable = $this->available_quantity + $changeValue;

        // 确保可用数量不小于0且不大于总数量
        $newAvailable = max(0, $newAvailable);
        $newAvailable = min($this->quantity, $newAvailable);

        $this->available_quantity = $newAvailable;
        return $this->save();
    }

    /**
     * 检查资产可用数量是否足够
     *
     * @param int $requiredQuantity 需要的数量
     * @return bool
     */
    public function hasEnoughAvailableQuantity(int $requiredQuantity)
    {
        return $this->available_quantity >= $requiredQuantity;
    }

    /**
     * 更新各状态数量
     * 
     * @return bool
     */
    public function updateStatusQuantities()
    {
        // 查询各状态数量
        $repairingQuantity = Db::name('repair_record')
            ->where('asset_id', $this->id)
            ->where('status', \app\model\RepairRecord::STATUS_REPAIRING)
            ->sum('repair_quantity');

        $scrappedQuantity = Db::name('scrap_record')
            ->where('asset_id', $this->id)
            ->sum('scrap_quantity');

        // 计算正常数量
        $normalQuantity = $this->quantity - $repairingQuantity - $scrappedQuantity;
        $normalQuantity = max(0, $normalQuantity);

        // 更新数量
        $this->normal_quantity = $normalQuantity;
        $this->repairing_quantity = $repairingQuantity;
        $this->scrapped_quantity = $scrappedQuantity;

        // 更新资产整体状态
        if ($normalQuantity == 0 && $repairingQuantity > 0 && $scrappedQuantity == 0) {
            // 全部维修中
            $this->status = self::STATUS_REPAIRING;
        } else if ($normalQuantity == 0 && $repairingQuantity == 0 && $scrappedQuantity > 0) {
            // 全部已报废
            $this->status = self::STATUS_SCRAPPED;
        } else if ($normalQuantity > 0) {
            // 只要有正常的，就算正常(部分正常)
            $this->status = self::STATUS_NORMAL;
        }

        // 保存更改
        return $this->save();
    }

    /**
     * 同步资产可用数量
     * 
     * @return bool
     */
    public function syncAvailableQuantity()
    {
        // 可用数量 = 总数量 - 维修中数量 - 已报废数量
        $available = $this->quantity - $this->repairing_quantity - $this->scrapped_quantity;
        $available = max(0, $available);

        $this->available_quantity = $available;
        return $this->save();
    }

    /**
     * 增加资产维修数量
     * 
     * @param int $quantity 维修数量
     * @return bool
     */
    public function addRepairingQuantity(int $quantity)
    {
        if ($quantity <= 0) return true;

        // 检查是否有足够的正常数量
        if ($this->normal_quantity < $quantity) {
            throw new \Exception('资产正常状态数量不足，无法维修');
        }

        // 增加维修中数量，减少正常数量
        $this->repairing_quantity += $quantity;
        $this->normal_quantity -= $quantity;

        // 更新资产整体状态
        if ($this->normal_quantity == 0 && $this->scrapped_quantity == 0) {
            $this->status = self::STATUS_REPAIRING;
        }

        // 同步可用数量
        $this->available_quantity = $this->normal_quantity;

        return $this->save();
    }

    /**
     * 减少资产维修数量(维修完成)
     * 
     * @param int $quantity 维修完成数量
     * @return bool
     */
    public function reduceRepairingQuantity(int $quantity)
    {
        if ($quantity <= 0) return true;

        // 检查维修中数量是否足够
        if ($this->repairing_quantity < $quantity) {
            throw new \Exception('资产维修中数量不足，无法完成维修');
        }

        // 减少维修中数量，增加正常数量
        $this->repairing_quantity -= $quantity;
        $this->normal_quantity += $quantity;

        // 更新资产整体状态
        $this->updateStatusFromQuantities();

        // 同步可用数量
        $this->available_quantity = $this->normal_quantity;

        return $this->save();
    }

    /**
     * 增加资产报废数量
     * 
     * @param int $quantity 报废数量
     * @param bool $fromRepairing 是否来自维修状态
     * @return bool
     */
    public function addScrappedQuantity(int $quantity, bool $fromRepairing = false)
    {
        if ($quantity <= 0) return true;

        if ($fromRepairing) {
            // 从维修中报废
            if ($this->repairing_quantity < $quantity) {
                throw new \Exception('资产维修中数量不足，无法报废');
            }

            // 减少维修中数量，增加报废数量
            $this->repairing_quantity -= $quantity;
            $this->scrapped_quantity += $quantity;
        } else {
            // 从正常状态报废
            if ($this->normal_quantity < $quantity) {
                throw new \Exception('资产正常状态数量不足，无法报废');
            }

            // 减少正常数量，增加报废数量
            $this->normal_quantity -= $quantity;
            $this->scrapped_quantity += $quantity;

            // 减少可用数量
            $this->available_quantity = $this->normal_quantity;
        }

        // 更新资产整体状态
        $this->updateStatusFromQuantities();

        return $this->save();
    }

    /**
     * 减少资产报废数量(取消报废)
     * 
     * @param int $quantity 取消报废数量
     * @return bool
     */
    public function reduceScrappedQuantity(int $quantity)
    {
        if ($quantity <= 0) return true;

        // 检查报废数量是否足够
        if ($this->scrapped_quantity < $quantity) {
            throw new \Exception('资产报废数量不足，无法取消报废');
        }

        // 减少报废数量，增加正常数量
        $this->scrapped_quantity -= $quantity;
        $this->normal_quantity += $quantity;

        // 更新资产整体状态
        $this->updateStatusFromQuantities();

        // 同步可用数量
        $this->available_quantity = $this->normal_quantity;

        return $this->save();
    }

    /**
     * 根据各状态数量更新资产整体状态
     * 
     * @return void
     */
    protected function updateStatusFromQuantities()
    {
        if ($this->normal_quantity == 0 && $this->repairing_quantity > 0 && $this->scrapped_quantity == 0) {
            // 全部维修中
            $this->status = self::STATUS_REPAIRING;
        } else if ($this->normal_quantity == 0 && $this->repairing_quantity == 0 && $this->scrapped_quantity > 0) {
            // 全部已报废
            $this->status = self::STATUS_SCRAPPED;
        } else if ($this->normal_quantity > 0) {
            // 只要有正常的，就算正常(部分正常)
            $this->status = self::STATUS_NORMAL;
        }
    }

    /**
     * 获取资产数量状态摘要信息
     * 
     * @return array
     */
    public function getQuantitySummary()
    {
        return [
            'total' => $this->quantity,
            'normal' => $this->normal_quantity,
            'repairing' => $this->repairing_quantity,
            'scrapped' => $this->scrapped_quantity,
            'available' => $this->available_quantity
        ];
    }

    /**
     * 初始化状态数量
     * 用于数据迁移或修复
     * 
     * @return bool
     */
    public function initStatusQuantities()
    {
        // 先查询维修中和报废的数量
        $this->updateStatusQuantities();

        // 同步可用数量
        return $this->syncAvailableQuantity();
    }
}
