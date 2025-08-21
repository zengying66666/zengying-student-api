<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 教职工档案验证器
 */
class StaffArchiveValidate extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id' => 'integer',
        'name' => 'require|max:50',
        'gender' => 'require|in:1,2',
        'birth_date' => 'require|date',
        'id_number' => 'require|max:18|idCard',
        'age' => 'integer|between:18,100',
        'height' => 'float|between:100,250',
        'blood_type' => 'integer|in:1,2,3,4,5',
        'native_place' => 'max:100',
        'specialty' => 'max:100',
        'teaching_subject' => 'max:100',
        'position' => 'max:100',
        'job_title' => 'max:50',
        'is_head_teacher' => 'boolean',
        'graduation_time' => 'date',
        'graduation_school' => 'max:100',
        'education_level' => 'integer|in:1,2,3,4,5,9',
        'professional_title' => 'integer|in:1,2,3,4,5,9',
        'title_certification_time' => 'date',
        'entry_time' => 'require|date',
        'salary_category_id' => 'integer|gt:0',
        'base_salary' => 'float|egt:0',
        'political_status' => 'integer|in:1,2,3,4,5',
        'party_join_time' => 'date',
        'teacher_certificate' => 'max:500',
        'certificate_time' => 'date',
        'award_info' => 'max:1000',
        'department_id' => 'require|integer|gt:0',
        'staff_type' => 'require|integer|in:1,2,3',
        'status' => 'integer|in:1,2,3',
        'phone' => 'require|mobile',
        'attendance_status' => 'integer|in:1,2,3,4'
    ];

    /**
     * 错误提示
     * @var array
     */
    protected $message = [
        'name.require' => '姓名不能为空',
        'name.max' => '姓名最多50个字符',
        'gender.require' => '性别不能为空',
        'gender.in' => '性别值不正确',
        'birth_date.require' => '出生日期不能为空',
        'birth_date.date' => '出生日期格式不正确',
        'id_number.require' => '身份证号不能为空',
        'id_number.max' => '身份证号最多18个字符',
        'id_number.idCard' => '身份证号格式不正确',
        'age.integer' => '年龄必须是整数',
        'age.between' => '年龄必须在18到100之间',
        'height.float' => '身高必须是数字',
        'height.between' => '身高必须在100到250厘米之间',
        'blood_type.integer' => '血型必须是整数',
        'blood_type.in' => '血型值不正确',
        'education_level.integer' => '学历必须是整数',
        'education_level.in' => '学历值不正确',
        'professional_title.integer' => '职称必须是整数',
        'professional_title.in' => '职称值不正确',
        'title_certification_time.date' => '职称评定时间格式不正确',
        'entry_time.require' => '入职时间不能为空',
        'entry_time.date' => '入职时间格式不正确',
        'salary_category_id.integer' => '工资级别ID必须是整数',
        'salary_category_id.gt' => '工资级别ID必须大于0',
        'base_salary.float' => '基础工资必须是数字',
        'base_salary.egt' => '基础工资不能小于0',
        'political_status.integer' => '政治面貌必须是整数',
        'political_status.in' => '政治面貌值不正确',
        'party_join_time.date' => '入党时间格式不正确',
        'teacher_certificate.max' => '教师资格证图片路径最多500个字符',
        'certificate_time.date' => '资格证发证时间格式不正确',
        'award_info.max' => '获奖情况最多1000个字符',
        'department_id.require' => '所属部门不能为空',
        'department_id.integer' => '部门ID必须是整数',
        'department_id.gt' => '部门ID必须大于0',
        'staff_type.require' => '人员类型不能为空',
        'staff_type.integer' => '人员类型必须是整数',
        'staff_type.in' => '人员类型值不正确',
        'status.integer' => '状态必须是整数',
        'status.in' => '状态值不正确',
        'phone.require' => '手机号码不能为空',
        'phone.mobile' => '手机号码格式不正确',
        'attendance_status.integer' => '考勤状态必须是整数',
        'attendance_status.in' => '考勤状态值不正确'
    ];

    /**
     * 验证场景
     * @var array
     */
    protected $scene = [
        'create' => ['name', 'gender', 'birth_date', 'id_number', 'entry_time', 'department_id', 'staff_type', 'phone'],
        'update' => ['id', 'name', 'gender', 'birth_date', 'id_number', 'entry_time', 'department_id', 'phone']
    ];

    /**
     * 身份证号验证
     * @param $value
     * @return bool|string
     */
    protected function idCard($value)
    {
        // 简单验证，实际应用中可以更严格检查身份证号规则
        if (!preg_match('/^\d{17}[\dX]$/', $value)) {
            return '身份证号格式不正确';
        }
        return true;
    }

    /**
     * 手机号验证
     * @param $value
     * @return bool|string
     */
    protected function mobile($value)
    {
        if (!preg_match('/^1[3-9]\d{9}$/', $value)) {
            return '手机号码格式不正确';
        }
        return true;
    }
}
