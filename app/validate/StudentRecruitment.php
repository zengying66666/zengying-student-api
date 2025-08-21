<?php

namespace app\validate;

use think\Validate;

/**
 * 校园招生验证器
 */
class StudentRecruitment extends Validate
{
    /**
     * 验证规则
     */
    protected $rule = [
        'id' => 'require|number',
        'name' => 'require|max:50',
        'gender' => 'require|in:1,2',
        'birth_date' => 'require|date',
        'nation' => 'require|max:20',
        'id_number' => 'require|max:18|unique:student_recruitment',
        'contact_phone' => 'max:20',
        'residence_location' => 'max:255',
        'major' => 'max:50',
        'graduate_school' => 'max:100',
        'guardian_relation' => 'max:20',
        'guardian_name' => 'max:50',
        'guardian_phone' => 'max:20',
        'guardian_occupation' => 'max:50',
        'guardian_address' => 'max:255',
        'remark' => 'max:500',
        'payment_status' => 'require|in:0,1',
        'finance_confirm' => 'in:0,1',
        'payment_amount' => 'float',
        'payment_method' => 'max:20',
        'student_status' => 'require|in:1,2,3',
        'class_id' => 'integer',
        'ids' => 'array',
        'recruiter' => 'max:50',
        'recruit_time' => 'date',
        'confirm_signature' => 'max:50',
        'admission_ticket' => 'max:50',
        'intermediate_exam' => 'max:20',
        'registration_direction' => 'max:100',
        'Volunteer2' => 'max:100',
        'Volunteer3' => 'max:100',
        'id_number_jh' => 'max:18',
        'graduation_type' => 'max:50'
    ];

    /**
     * 错误消息
     */
    protected $message = [
        'id.require' => 'ID不能为空',
        'id.number' => 'ID必须为数字',
        'name.require' => '姓名不能为空',
        'name.max' => '姓名最多不能超过50个字符',
        'gender.require' => '性别不能为空',
        'gender.in' => '性别只能为男或女',
        'birth_date.require' => '出生日期不能为空',
        'birth_date.date' => '出生日期格式不正确',
        'nation.require' => '民族不能为空',
        'nation.max' => '民族最多不能超过20个字符',
        'id_number.require' => '身份证号不能为空',
        'id_number.max' => '身份证号最多不能超过18个字符',
        'id_number.unique' => '身份证号已存在',
        'contact_phone.max' => '学生联系方式最多不能超过20个字符',
        'residence_location.max' => '户籍所在地最多不能超过255个字符',
        'major.max' => '专业最多不能超过50个字符',
        'graduate_school.max' => '毕业院校最多不能超过100个字符',
        'guardian_relation.max' => '监护人关系最多不能超过20个字符',
        'guardian_name.max' => '监护人姓名最多不能超过50个字符',
        'guardian_phone.max' => '监护人电话最多不能超过20个字符',
        'guardian_occupation.max' => '监护人职业最多不能超过50个字符',
        'guardian_address.max' => '监护人地址最多不能超过255个字符',
        'remark.max' => '备注最多不能超过500个字符',
        'payment_status.require' => '缴费状态不能为空',
        'payment_status.in' => '缴费状态只能为0或1',
        'finance_confirm.in' => '财务收费确认状态只能为0或1',
        'payment_amount.float' => '缴费金额必须为浮点数',
        'payment_method.max' => '收费方式最多不能超过20个字符',
        'student_status.require' => '学生状态不能为空',
        'student_status.in' => '学生状态只能为1,2或3',
        'class_id.integer' => '班级ID必须为整数',
        'ids.array' => 'IDs必须为数组',
        'recruiter.max' => '招生负责人最多不能超过50个字符',
        'recruit_time.date' => '招生时间格式不正确',
        'confirm_signature.max' => '负责确认签字最多不能超过50个字符',
        'admission_ticket.max' => '准考证号最多不能超过50个字符',
        'intermediate_exam.max' => '中考成绩最多不能超过20个字符',
        'registration_direction.max' => '报名方向最多不能超过100个字符',
        'Volunteer2.max' => '志愿2最多不能超过100个字符',
        'Volunteer3.max' => '志愿3最多不能超过100个字符',
        'id_number_jh.max' => '监护人身份证最多不能超过18个字符',
        'graduation_type.max' => '毕业类型最多不能超过50个字符'
    ];

    /**
     * 验证场景
     */
    protected $scene = [
        'add' => [
            'name',
            'gender',
            'birth_date',
            'nation',
            'id_number',
            'contact_phone',
            'residence_location',
            'major',
            'graduate_school',
            'guardian_relation',
            'guardian_name',
            'guardian_phone',
            'guardian_occupation',
            'guardian_address',
            'remark',
            'payment_status',
            'payment_amount',
            'payment_method',
            'student_status',
            'class_id',
            'recruiter',
            'recruit_time',
            'confirm_signature',
            'admission_ticket',
            'intermediate_exam',
            'registration_direction',
            'Volunteer2',
            'Volunteer3',
            'id_number_jh',
            'graduation_type'
        ],
        'update' => [
            'id',
            'name',
            'gender',
            'birth_date',
            'nation',
            'id_number',
            'contact_phone',
            'residence_location',
            'major',
            'graduate_school',
            'guardian_relation',
            'guardian_name',
            'guardian_phone',
            'guardian_occupation',
            'guardian_address',
            'remark',
            'payment_status',
            'payment_amount',
            'payment_method',
            'student_status',
            'class_id',
            'recruiter',
            'recruit_time',
            'confirm_signature',
            'admission_ticket',
            'intermediate_exam',
            'registration_direction',
            'Volunteer2',
            'Volunteer3',
            'id_number_jh',
            'graduation_type'
        ],
        'payment_status' => ['ids', 'payment_status', 'payment_amount'],
        'finance_confirm' => ['ids', 'finance_confirm'],
        'assign_class' => ['ids', 'class_id'],
        'register_intention' => ['ids', 'student_status'],
        'batch_delete' => ['ids']
    ];
}
