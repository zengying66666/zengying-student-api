<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;
use app\model\Dormitory as DormitoryModel;

/**
 * 宿舍验证器
 */
class Dormitory extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id' => 'integer',
        'building_id' => 'require|integer|gt:0|checkBuilding',
        'floor' => 'require|integer|min:1',
        'room_number' => 'require|max:20|uniqueRoom',
        'occupancy_status' => 'in:vacant,full,partial',
        'capacity' => 'require|integer|min:1',
        'occupied_count' => 'integer|min:0',
        'facilities' => 'max:255',
        'status' => 'in:0,1',
        'remark' => 'max:255',
    ];

    /**
     * 错误消息
     * @var array
     */
    protected $message = [
        'building_id.require' => '宿舍楼ID不能为空',
        'building_id.integer' => '宿舍楼ID必须为整数',
        'building_id.gt' => '宿舍楼ID必须大于0',
        'floor.require' => '楼层不能为空',
        'floor.integer' => '楼层必须为整数',
        'floor.min' => '楼层必须大于0',
        'room_number.require' => '房间号不能为空',
        'room_number.max' => '房间号不能超过20个字符',
        'occupancy_status.in' => '入住状态值无效',
        'capacity.require' => '容量不能为空',
        'capacity.integer' => '容量必须为整数',
        'capacity.min' => '容量必须大于0',
        'occupied_count.integer' => '已住人数必须为整数',
        'occupied_count.min' => '已住人数不能小于0',
        'facilities.max' => '设施不能超过255个字符',
        'status.in' => '状态值只能为0或1',
        'remark.max' => '备注不能超过255个字符',
    ];

    /**
     * 场景定义
     * @var array
     */
    protected $scene = [
        'save' => ['building_id', 'floor', 'room_number', 'capacity', 'facilities', 'status', 'remark'],
        'update' => ['id', 'building_id', 'floor', 'room_number', 'capacity', 'facilities', 'status', 'remark'],
        'delete' => ['id'],
    ];

    /**
     * 更新场景验证
     * @return Dormitory
     */
    public function sceneUpdate()
    {
        return $this->append('id', 'require');
    }

    /**
     * 自定义验证规则：验证宿舍楼是否存在
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    protected function checkBuilding($value, $rule, $data)
    {
        $building = \app\model\Building::findOrEmpty($value);
        if ($building->isEmpty()) {
            return '宿舍楼不存在';
        }
        return true;
    }

    /**
     * 自定义验证规则：验证房间号在同一宿舍楼中的唯一性
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    protected function uniqueRoom($value, $rule, $data)
    {
        $id = $data['id'] ?? 0;
        $buildingId = $data['building_id'] ?? 0;

        if (!$buildingId) {
            return '宿舍楼ID不能为空';
        }

        $query = DormitoryModel::where('room_number', $value)
            ->where('building_id', $buildingId);

        // 如果是更新操作，排除自身
        if ($id > 0) {
            $query->where('id', '<>', $id);
        }

        $count = $query->count();
        if ($count > 0) {
            return '该宿舍楼内已存在相同房间号';
        }

        return true;
    }
}
