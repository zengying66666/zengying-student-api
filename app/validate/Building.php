<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 宿舍楼验证器
 */
class Building extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id' => 'integer',
        'building_number' => 'require|max:20|unique:building',
        'floors' => 'require|integer|min:1',
        'floor_plan' => 'max:255',
        'room_count' => 'require|integer|min:1',
        'status' => 'in:0,1',
        'remark' => 'max:255',
    ];

    /**
     * 错误消息
     * @var array
     */
    protected $message = [
        'building_number.require' => '楼号不能为空',
        'building_number.max' => '楼号不能超过20个字符',
        'building_number.unique' => '楼号已存在',
        'floors.require' => '楼层数不能为空',
        'floors.integer' => '楼层数必须为整数',
        'floors.min' => '楼层数必须大于0',
        'floor_plan.max' => '平面图地址不能超过255个字符',
        'room_count.require' => '房间总数不能为空',
        'room_count.integer' => '房间总数必须为整数',
        'room_count.min' => '房间总数必须大于0',
        'status.in' => '状态值只能为0或1',
        'remark.max' => '备注不能超过255个字符',
    ];

    /**
     * 场景定义
     * @var array
     */
    protected $scene = [
        'save' => ['building_number', 'floors', 'floor_plan', 'room_count', 'status', 'remark'],
        'update' => ['id', 'building_number', 'floors', 'floor_plan', 'room_count', 'status', 'remark'],
        'delete' => ['id'],
    ];

    /**
     * 更新场景验证
     * @return Building
     */
    public function sceneUpdate()
    {
        return $this->remove('building_number', 'unique')
            ->append('id', 'require')
            ->append('building_number', 'uniqueBuilding');
    }

    /**
     * 自定义验证规则：更新时验证楼号唯一性
     * @param string $value 字段值
     * @param array $data 所有数据
     * @return bool|string
     */
    protected function uniqueBuilding($value, $data)
    {
        // 获取当前ID
        $id = $data['id'] ?? 0;
        if (empty($id)) {
            return true;
        }

        // 获取原始记录
        $original = \app\model\Building::find($id);
        if (!$original) {
            return true;
        }

        // 如果楼号没有变化，直接返回true
        if ($original->building_number == $value) {
            return true;
        }

        // 排除自身的唯一性验证
        $count = \app\model\Building::where('building_number', $value)
            ->where('id', '<>', $id)
            ->count();

        return $count ? '楼号已存在' : true;
    }
}
