<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 宿舍模型
 */
class Dormitory extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'dormitory';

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
     * 入住状态常量
     */
    const OCCUPANCY_STATUS_VACANT = 'vacant'; // 空闲
    const OCCUPANCY_STATUS_FULL = 'full'; // 已满
    const OCCUPANCY_STATUS_PARTIAL = 'partial'; // 部分入住

    /**
     * 获取所属宿舍楼
     */
    public function building()
    {
        return $this->belongsTo(Building::class, 'building_id', 'id');
    }

    /**
     * 获取宿舍的住宿人员
     */
    public function residents()
    {
        return $this->hasMany(Resident::class, 'dormitory_id', 'id');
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
            0 => '禁用',
            1 => '正常',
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

        if (!empty($data['building_id'])) {
            $building = Building::findOrEmpty($data['building_id']);
            return $building->isEmpty() ? '' : $building['building_number'];
        }

        return '';
    }

    /**
     * 获取入住状态文本
     */
    public function getOccupancyStatusTextAttr($value, $data)
    {
        $status = [
            self::OCCUPANCY_STATUS_VACANT => '空闲',
            self::OCCUPANCY_STATUS_FULL => '已满',
            self::OCCUPANCY_STATUS_PARTIAL => '部分入住',
        ];
        return $status[$data['occupancy_status']] ?? '未知';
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
}
