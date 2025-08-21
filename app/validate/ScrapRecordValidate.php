<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 报废记录验证器
 */
class ScrapRecordValidate extends Validate
{
    /**
     * 验证规则
     */
    protected $rule = [
        'id' => 'require|number',
        'asset_id' => 'require|number',
        'scrap_time' => 'require|date',
        'scrap_reason' => 'require|max:500',
        'residual_value' => 'require|float|egt:0',
        'scrap_quantity' => 'require|number|gt:0|checkQuantity',
        'remark' => 'max:500'
    ];

    /**
     * 错误消息
     */
    protected $message = [
        'id.require' => '报废记录ID不能为空',
        'id.number' => '报废记录ID必须为数字',
        'asset_id.require' => '所属资产不能为空',
        'asset_id.number' => '所属资产ID必须为数字',
        'scrap_time.require' => '报废时间不能为空',
        'scrap_time.date' => '报废时间格式不正确',
        'scrap_reason.require' => '报废原因不能为空',
        'scrap_reason.max' => '报废原因不能超过500个字符',
        'residual_value.require' => '报废残值不能为空',
        'residual_value.float' => '报废残值必须为数字',
        'residual_value.egt' => '报废残值必须大于等于0',
        'scrap_quantity.require' => '报废数量不能为空',
        'scrap_quantity.number' => '报废数量必须为数字',
        'scrap_quantity.gt' => '报废数量必须大于0',
        'scrap_quantity.checkQuantity' => '报废数量不能超过资产可用数量',
        'remark.max' => '备注不能超过500个字符',
    ];

    /**
     * 验证场景
     */
    protected $scene = [
        'create' => ['asset_id', 'scrap_time', 'scrap_reason', 'residual_value', 'scrap_quantity', 'remark'],
        'update' => ['id', 'asset_id', 'scrap_time', 'scrap_reason', 'residual_value', 'scrap_quantity', 'remark'],
    ];

    /**
     * 检查报废数量是否合理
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
                return '报废数量不能超过资产可用数量(' . $asset->available_quantity . ')';
            }
        }
        // 更新记录时
        else {
            $record = \app\model\ScrapRecord::find($data['id']);
            if ($record && $value > ($asset->available_quantity + $record->scrap_quantity)) {
                return '报废数量不能超过资产可用数量加原报废数量(' . ($asset->available_quantity + $record->scrap_quantity) . ')';
            }
        }

        return true;
    }
}
