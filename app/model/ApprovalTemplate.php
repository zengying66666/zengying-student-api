<?php

namespace app\model;

use think\Model;

class ApprovalTemplate extends Model
{
    // 设置表名
    protected $name = 'approval_template';

    // 自动写入时间戳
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

    // 设置JSON类型字段
    protected $json = ['form_items'];
    protected $jsonAssoc = true;

    // 类型获取器
    public function getTypeTextAttr($value, $data)
    {
        $types = [
            1 => '请假申请',
            2 => '报销申请',
            3 => '出差申请',
        ];
        return isset($types[$data['type']]) ? $types[$data['type']] : '未知类型';
    }

    // 状态获取器
    public function getStatusTextAttr($value, $data)
    {
        return $data['status'] == 1 ? '启用' : '禁用';
    }
}
