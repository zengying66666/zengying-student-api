<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 菜单验证器
 */
class MenuValidate extends Validate
{
    /**
     * 定义验证规则
     * @var array
     */
    protected $rule = [
        'name'        => 'require|max:50',
        'title'       => 'max:50',
        'parent_id'   => 'number|egt:0',
        'path'        => 'max:100',
        'component'   => 'max:255',
        'redirect'    => 'max:255',
        'perms'       => 'max:100',
        'type'        => 'in:0,1,2',
        'icon'        => 'max:100',
        'el_icon'     => 'max:50',
        'svg_icon'    => 'max:50',
        'order_num'   => 'number|egt:0',
        'hidden'      => 'in:0,1',
        'status'      => 'in:0,1',
        'keep_alive'  => 'in:0,1',
        'always_show' => 'in:0,1',
        'breadcrumb'  => 'in:0,1',
        'affix'       => 'in:0,1',
        'active_menu' => 'max:255',
        'remark'      => 'max:255',
    ];

    /**
     * 定义错误信息
     * @var array
     */
    protected $message = [
        'name.require'      => '菜单名称不能为空',
        'name.max'          => '菜单名称最多不能超过50个字符',
        'title.max'         => '菜单标题最多不能超过50个字符',
        'parent_id.number'  => '父菜单ID必须为数字',
        'parent_id.egt'     => '父菜单ID必须大于等于0',
        'path.max'          => '路由路径最多不能超过100个字符',
        'component.max'     => '组件路径最多不能超过255个字符',
        'redirect.max'      => '重定向地址最多不能超过255个字符',
        'perms.max'         => '权限标识最多不能超过100个字符',
        'type.in'           => '菜单类型只能为0、1或2',
        'icon.max'          => '图标最多不能超过100个字符',
        'el_icon.max'       => 'Element图标最多不能超过50个字符',
        'svg_icon.max'      => 'SVG图标最多不能超过50个字符',
        'order_num.number'  => '排序必须为数字',
        'order_num.egt'     => '排序必须大于等于0',
        'hidden.in'         => '隐藏状态只能为0或1',
        'status.in'         => '状态只能为0或1',
        'keep_alive.in'     => '缓存状态只能为0或1',
        'always_show.in'    => '总是显示状态只能为0或1',
        'breadcrumb.in'     => '面包屑显示状态只能为0或1',
        'affix.in'          => '固定标签状态只能为0或1',
        'active_menu.max'   => '激活菜单路径最多不能超过255个字符',
        'remark.max'        => '备注最多不能超过255个字符',
    ];

    /**
     * 定义验证场景
     * @var array
     */
    protected $scene = [
        'create' => ['name', 'title', 'parent_id', 'path', 'component', 'redirect', 'perms', 'type', 'icon', 'el_icon', 'svg_icon', 'order_num', 'hidden', 'status', 'keep_alive', 'always_show', 'breadcrumb', 'affix', 'active_menu', 'remark'],
        'update' => ['name', 'title', 'parent_id', 'path', 'component', 'redirect', 'perms', 'type', 'icon', 'el_icon', 'svg_icon', 'order_num', 'hidden', 'status', 'keep_alive', 'always_show', 'breadcrumb', 'affix', 'active_menu', 'remark'],
    ];
}
