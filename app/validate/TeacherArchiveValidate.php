<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 教师档案验证器
 */
class TeacherArchiveValidate extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id'                        => 'integer',
        'name'                      => 'require|max:50',
        'gender'                    => 'require|in:1,2',
        'birth_date'                => 'require|date',
        'id_number'                 => 'require|max:18|idCard|unique:teacher_archive',
        'height'                    => 'integer|between:100,250',
        'blood_type'                => 'in:1,2,3,4,5',
        'native_place'              => 'max:100',
        'major'                     => 'require|max:100',
        'teaching_major'            => 'require|max:100',
        'is_class_teacher'          => 'require|in:0,1',
        'graduation_time'           => 'require|date',
        'education'                 => 'require|in:1,2,3,4,5',
        'professional_title'        => 'require|in:1,2,3,4,5',
        'title_assessment_time'     => 'date',
        'graduate_school'           => 'require|max:100',
        'entry_time'                => 'require|date',
        'appointed_position'        => 'max:100',
        'salary_level'              => 'max:50',
        'base_salary'               => 'float|egt:0',
        'political_status'          => 'in:1,2,3,4,5',
        'join_party_time'           => 'date',
        'teacher_certificate'       => 'max:255',
        'certificate_issuance_time' => 'date',
        'award_situation'           => 'max:500',
        'department_id'             => 'integer'
    ];

    /**
     * 错误信息
     * @var array
     */
    protected $message = [
        'id.integer'                           => 'ID必须是整数',
        'name.require'                         => '姓名不能为空',
        'name.max'                             => '姓名长度不能超过50个字符',
        'gender.require'                       => '性别不能为空',
        'gender.in'                            => '性别参数错误',
        'birth_date.require'                   => '出生日期不能为空',
        'birth_date.date'                      => '出生日期格式错误',
        'id_number.require'                    => '身份证号不能为空',
        'id_number.max'                        => '身份证号长度不能超过18个字符',
        'id_number.idCard'                     => '身份证号格式错误',
        'id_number.unique'                     => '该身份证号已存在',
        'height.integer'                       => '身高必须是整数',
        'height.between'                       => '身高必须在100-250厘米之间',
        'blood_type.in'                        => '血型参数错误',
        'native_place.max'                     => '籍贯长度不能超过100个字符',
        'major.require'                        => '所学专业不能为空',
        'major.max'                            => '所学专业长度不能超过100个字符',
        'teaching_major.require'               => '教授专业不能为空',
        'teaching_major.max'                   => '教授专业长度不能超过100个字符',
        'is_class_teacher.require'             => '是否班主任不能为空',
        'is_class_teacher.in'                  => '是否班主任参数错误',
        'graduation_time.require'              => '毕业时间不能为空',
        'graduation_time.date'                 => '毕业时间格式错误',
        'education.require'                    => '学历不能为空',
        'education.in'                         => '学历参数错误',
        'professional_title.require'           => '职称不能为空',
        'professional_title.in'                => '职称参数错误',
        'title_assessment_time.date'           => '职称评定时间格式错误',
        'graduate_school.require'              => '毕业院校不能为空',
        'graduate_school.max'                  => '毕业院校长度不能超过100个字符',
        'entry_time.require'                   => '入职时间不能为空',
        'entry_time.date'                      => '入职时间格式错误',
        'appointed_position.max'               => '聘任职务长度不能超过100个字符',
        'salary_level.max'                     => '工资级别长度不能超过50个字符',
        'base_salary.float'                    => '基础工资必须是数字',
        'base_salary.egt'                      => '基础工资必须大于或等于0',
        'political_status.in'                  => '政治面貌参数错误',
        'join_party_time.date'                 => '入党入团时间格式错误',
        'teacher_certificate.max'              => '教师资格证长度不能超过255个字符',
        'certificate_issuance_time.date'       => '资格证发证时间格式错误',
        'award_situation.max'                  => '获奖情况长度不能超过500个字符',
        'department_id.integer'                => '部门ID必须是整数'
    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'create' => [
            'name',
            'gender',
            'birth_date',
            'id_number',
            'height',
            'blood_type',
            'native_place',
            'major',
            'teaching_major',
            'is_class_teacher',
            'graduation_time',
            'education',
            'professional_title',
            'title_assessment_time',
            'graduate_school',
            'entry_time',
            'appointed_position',
            'salary_level',
            'base_salary',
            'political_status',
            'join_party_time',
            'teacher_certificate',
            'certificate_issuance_time',
            'award_situation',
            'department_id'
        ],
        'update' => [
            'id',
            'name',
            'gender',
            'birth_date',
            'id_number',
            'height',
            'blood_type',
            'native_place',
            'major',
            'teaching_major',
            'is_class_teacher',
            'graduation_time',
            'education',
            'professional_title',
            'title_assessment_time',
            'graduate_school',
            'entry_time',
            'appointed_position',
            'salary_level',
            'base_salary',
            'political_status',
            'join_party_time',
            'teacher_certificate',
            'certificate_issuance_time',
            'award_situation',
            'department_id'
        ],
        'batch_update' => [
            'ids',
            'update_data'
        ]
    ];

    /**
     * 验证身份证号格式
     * @param string $value
     * @return bool
     */
    protected function idCard($value)
    {
        // 简单验证
        if (strlen($value) !== 18) {
            return false;
        }

        // 检查前17位是否为数字
        if (!preg_match('/^\d{17}(\d|X|x)$/', $value)) {
            return false;
        }

        return true;
    }
}
