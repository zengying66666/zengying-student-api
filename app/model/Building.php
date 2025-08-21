<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 宿舍楼模型
 */
class Building extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'building';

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
     * 获取宿舍楼关联的宿舍
     */
    public function dormitories()
    {
        return $this->hasMany(Dormitory::class, 'building_id', 'id');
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
