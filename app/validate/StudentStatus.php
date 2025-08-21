<?php

namespace app\validate;

use think\Validate;

/**
 * 学籍信息验证器
 */
class StudentStatus extends Validate
{
    /**
     * 验证规则
     */
    protected $rule = [
        'id' => 'require|number',
        'studentId' => 'require|number',
        'studentNumber' => 'require|alphaNum|length:4,100',
        'admissionDate' => 'require|date',
        'major' => 'require|chsDash|max:100',
        'classId' => 'require|number',
        'originPlace' => 'require|chsDash|max:255',
        'originSchool' => 'require|chsDash|max:255',
        'graduationDate' => 'date',
        'diplomaNumber' => 'alphaNum|max:100',
        'graduationDestination' => 'chsDash|max:255',
        'studentStatus' => 'require|in:1,2,3,4,5',
        'remark' => 'max:500',
        'ids' => 'require|array',
        'updateData' => 'require|array',
        'status' => 'require|in:1,2,3,4,5',
        'reason' => 'require|max:255',
        'relatedDate' => 'date'
    ];

    /**
     * 错误消息
     */
    protected $message = [
        'id.require' => 'ID不能为空',
        'id.number' => 'ID必须为数字',
        'studentId.require' => '学生ID不能为空',
        'studentId.number' => '学生ID必须为数字',
        'studentNumber.require' => '学籍号不能为空',
        'studentNumber.alphaNum' => '学籍号只能包含字母和数字',
        'studentNumber.length' => '学籍号长度必须在4-100个字符之间',
        'admissionDate.require' => '入学时间不能为空',
        'admissionDate.date' => '入学时间格式不正确',
        'major.require' => '专业不能为空',
        'major.chsDash' => '专业名称只能包含汉字、字母、数字和下划线',
        'major.max' => '专业名称最多不能超过100个字符',
        'classId.require' => '班级不能为空',
        'classId.number' => '班级ID必须为数字',
        'originPlace.require' => '生源地不能为空',
        'originPlace.chsDash' => '生源地只能包含汉字、字母、数字和下划线',
        'originPlace.max' => '生源地最多不能超过255个字符',
        'originSchool.require' => '生源学校不能为空',
        'originSchool.chsDash' => '生源学校只能包含汉字、字母、数字和下划线',
        'originSchool.max' => '生源学校最多不能超过255个字符',
        'graduationDate.date' => '毕业时间格式不正确',
        'diplomaNumber.alphaNum' => '毕业证书编号只能包含字母和数字',
        'diplomaNumber.max' => '毕业证书编号最多不能超过100个字符',
        'graduationDestination.chsDash' => '毕业去向只能包含汉字、字母、数字和下划线',
        'graduationDestination.max' => '毕业去向最多不能超过255个字符',
        'studentStatus.require' => '学籍状态不能为空',
        'studentStatus.in' => '学籍状态不正确',
        'remark.max' => '备注最多不能超过500个字符',
        'ids.require' => '学籍ID列表不能为空',
        'ids.array' => '学籍ID列表必须为数组',
        'updateData.require' => '更新数据不能为空',
        'updateData.array' => '更新数据必须为数组',
        'status.require' => '学籍状态不能为空',
        'status.in' => '学籍状态不正确',
        'reason.require' => '原因不能为空',
        'reason.max' => '原因最多不能超过255个字符',
        'relatedDate.date' => '相关日期格式不正确'
    ];

    /**
     * 验证场景
     */
    protected $scene = [
        'add' => [
            'studentId',
            'studentNumber',
            'admissionDate',
            'major',
            'classId',
            'originPlace',
            'originSchool',
            'studentStatus',
            'graduationDate',
            'diplomaNumber',
            'graduationDestination',
            'remark'
        ],
        'update' => [
            'id',
            'studentId',
            'studentNumber',
            'admissionDate',
            'major',
            'classId',
            'originPlace',
            'originSchool',
            'studentStatus',
            'graduationDate',
            'diplomaNumber',
            'graduationDestination',
            'remark'
        ],
        'delete' => ['id'],
        'batch_delete' => ['ids'],
        'batch_update' => ['ids', 'updateData'],
        'batch_update_status' => ['ids', 'status', 'reason', 'relatedDate']
    ];
}
