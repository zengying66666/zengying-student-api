<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 维修记录验证器
 */
class RepairRecordValidate extends Validate
{
    /**
     * 验证规则
     */
    protected $rule = [
        'id' => 'require|number',
        'asset_id' => 'require|number',
        'repair_time' => 'require|date',
        'repair_content' => 'require|max:500',
        'repair_cost' => 'require|float|egt:0',
        'repair_quantity' => 'require|number|gt:0|checkQuantity',
        'status' => 'number|in:1,2,3',
        'remark' => 'max:500'
    ];

    /**
     * 错误消息
     */
    protected $message = [
        'id.require' => '维修记录ID不能为空',
        'id.number' => '维修记录ID必须为数字',
        'asset_id.require' => '所属资产不能为空',
        'asset_id.number' => '所属资产ID必须为数字',
        'repair_time.require' => '维修时间不能为空',
        'repair_time.date' => '维修时间格式不正确',
        'repair_content.require' => '维修内容不能为空',
        'repair_content.max' => '维修内容不能超过500个字符',
        'repair_cost.require' => '维修费用不能为空',
        'repair_cost.float' => '维修费用必须为数字',
        'repair_cost.egt' => '维修费用必须大于等于0',
        'repair_quantity.require' => '维修数量不能为空',
        'repair_quantity.number' => '维修数量必须为数字',
        'repair_quantity.gt' => '维修数量必须大于0',
        'repair_quantity.checkQuantity' => '维修数量不能超过资产总数量',
        'status.number' => '状态必须为数字',
        'status.in' => '状态值不正确',
        'remark.max' => '备注不能超过500个字符',
    ];

    /**
     * 验证场景
     */
    protected $scene = [
        'create' => ['asset_id', 'repair_time', 'repair_content', 'repair_cost', 'repair_quantity', 'status', 'remark'],
        'update' => ['id', 'asset_id', 'repair_time', 'repair_content', 'repair_cost', 'repair_quantity', 'status', 'remark'],
        'complete' => ['id', 'status'],
    ];

    /**
     * 检查维修数量是否合理
     * 
     * @param mixed $value 数值
     * @param mixed $rule 规则
     * @param array $data 所有数据
     * @return bool|string
     */
    protected function checkQuantity($value, $rule, $data)
    {
        if (!isset($data['asset_id'])) {
            return true;
        }

        $assetId = $data['asset_id'];
        $asset = \app\model\AssetInfo::find($assetId);

        if (!$asset) {
            return '资产不存在';
        }

        // 新增记录时
        if (!isset($data['id'])) {
            if ($value > $asset->available_quantity) {
                return '维修数量不能超过资产可用数量(' . $asset->available_quantity . ')';
            }
        }
        // 更新记录时
        else {
            $record = \app\model\RepairRecord::find($data['id']);
            if ($record && $value > ($asset->available_quantity + $record->repair_quantity)) {
                return '维修数量不能超过资产可用数量加原维修数量(' . ($asset->available_quantity + $record->repair_quantity) . ')';
            }
        }

        return true;
    }
}
