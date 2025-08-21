<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 宿舍住宿人员模型
 */
class Resident extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'resident';

    /**
     * 自动时间戳
     * @var bool
     */
    protected $autoWriteTimestamp = true;

    /**
     * 创建时间字段
     * @var string
     */
    protected $createTime = 'created_at';

    /**
     * 更新时间字段
     * @var string
     */
    protected $updateTime = 'updated_at';

    /**
     * 隐藏字段
     * @var array
     */
    protected $hidden = ['deleted_at'];

    /**
     * 只读字段
     * @var array
     */
    protected $readonly = ['id'];

    /**
     * 获取关联宿舍
     */
    public function dormitory()
    {
        return $this->belongsTo(Dormitory::class, 'dormitory_id', 'id');
    }

    /**
     * 获取性别文本
     * @param int $value 性别值
     * @param array $data 所有数据
     * @return string 性别文本
     */
    public function getGenderTextAttr($value, $data)
    {
        $genders = [
            1 => '男',
            2 => '女',
        ];
        return $genders[$data['gender']] ?? '未知';
    }

    /**
     * 获取状态文本
     * @param int $value 状态值
     * @param array $data 所有数据
     * @return string 状态文本
     */
    public function getStatusTextAttr($value, $data)
    {
        $status = [
            0 => '已离开',
            1 => '在住',
        ];
        return $status[$data['status']] ?? '未知';
    }

    /**
     * 获取宿舍楼名称
     */
    public function getBuildingNameAttr($value, $data)
    {
        if (!empty($value)) {
            return $value;
        }

        if (!empty($data['dormitory_id'])) {
            $dormitory = Dormitory::findOrEmpty($data['dormitory_id']);
            if (!$dormitory->isEmpty() && !empty($dormitory['building_id'])) {
                $building = Building::findOrEmpty($dormitory['building_id']);
                return $building->isEmpty() ? '' : $building['building_number'];
            }
        }

        return '';
    }

    /**
     * 获取房间号
     */
    public function getRoomNumberAttr($value, $data)
    {
        if (!empty($value)) {
            return $value;
        }

        if (!empty($data['dormitory_id'])) {
            $dormitory = Dormitory::findOrEmpty($data['dormitory_id']);
            return $dormitory->isEmpty() ? '' : $dormitory['room_number'];
        }

        return '';
    }

    /**
     * 创建时间格式化
     */
    public function getCreatedTimeAttr()
    {
        return $this->getData('created_at') ? date('Y-m-d H:i:s', strtotime($this->getData('created_at'))) : '';
    }

    /**
     * 更新时间格式化
     */
    public function getUpdatedTimeAttr()
    {
        return $this->getData('updated_at') ? date('Y-m-d H:i:s', strtotime($this->getData('updated_at'))) : '';
    }

    /**
     * 入住时间格式化
     */
    public function getCheckInTimeAttr($value)
    {
        return !empty($value) ? date('Y-m-d H:i:s', strtotime($value)) : '';
    }

    /**
     * 预计离开时间格式化
     */
    public function getExpectedCheckOutTimeAttr($value)
    {
        return !empty($value) ? date('Y-m-d H:i:s', strtotime($value)) : '';
    }

    /**
     * 实际离开时间格式化
     */
    public function getActualCheckOutTimeAttr($value)
    {
        return !empty($value) ? date('Y-m-d H:i:s', strtotime($value)) : '';
    }
}
