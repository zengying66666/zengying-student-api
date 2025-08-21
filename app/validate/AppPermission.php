<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 小程序权限验证器
 */
class AppPermission extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id' => 'integer|>=:1',
        'staff_archive_id' => 'require|integer|>=:1',
        'permission_08' => 'in:0,1',
        'permission_09' => 'in:0,1',
        'permission_10' => 'in:0,1',
        'permission_11' => 'in:0,1',
        'permission_12' => 'in:0,1',
        'permission_13' => 'in:0,1',
        'permission_14' => 'in:0,1',
        'permission_15' => 'in:0,1',
        'permission_16' => 'in:0,1',
        'permission_17' => 'in:0,1',
        'permission_18' => 'in:0,1',
        'permission_19' => 'in:0,1',
        'permission_20' => 'in:0,1',
        'permission_21' => 'in:0,1',
        'permission_22' => 'in:0,1',
        'permission_23' => 'in:0,1',
        'permission_24' => 'in:0,1',
        'permission_25' => 'in:0,1',
        'permission_26' => 'in:0,1',
        'permission_27' => 'in:0,1',
        'permission_28' => 'in:0,1',
        'permission_29' => 'in:0,1',
    ];

    /**
     * 错误提示
     * @var array
     */
    protected $message = [
        'staff_archive_id.require' => '教职工ID不能为空',
        'staff_archive_id.integer' => '教职工ID必须为整数',
        'staff_archive_id.>=:1' => '教职工ID必须大于0',
    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'create' => [
            'staff_archive_id',
            'permission_08',
            'permission_09',
            'permission_10',
            'permission_11',
            'permission_12',
            'permission_13',
            'permission_14',
            'permission_15',
            'permission_16',
            'permission_17',
            'permission_18',
            'permission_19',
            'permission_20',
            'permission_21',
            'permission_22',
            'permission_23',
            'permission_24',
            'permission_25',
            'permission_26',
            'permission_27',
            'permission_28',
            'permission_29'
        ],
        'update' => [
            'id',
            'staff_archive_id',
            'permission_08',
            'permission_09',
            'permission_10',
            'permission_11',
            'permission_12',
            'permission_13',
            'permission_14',
            'permission_15',
            'permission_16',
            'permission_17',
            'permission_18',
            'permission_19',
            'permission_20',
            'permission_21',
            'permission_22',
            'permission_23',
            'permission_24',
            'permission_25',
            'permission_26',
            'permission_27',
            'permission_28',
            'permission_29'
        ],
        'delete' => ['id'],
        'read' => ['staff_archive_id'],
    ];
}
