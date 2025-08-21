<?php

declare(strict_types=1);

namespace app\validate;

use think\Validate;
use app\model\Dormitory;
use app\model\Resident as ResidentModel;

/**
 * 宿舍住宿人员验证器
 */
class Resident extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'id' => 'integer',
        'dormitory_id' => 'require|integer|gt:0|checkDormitory',
        'student_name' => 'require|max:30',
        'student_number' => 'require|max:30|uniqueStudent',
        'gender' => 'in:1,2',
        'phone' => 'mobile',
        'check_in_time' => 'require|date',
        'expected_check_out_time' => 'date',
        'actual_check_out_time' => 'date',
        'status' => 'in:0,1',
        'remark' => 'max:255',
    ];

    /**
     * 错误消息
     * @var array
     */
    protected $message = [
        'dormitory_id.require' => '宿舍ID不能为空',
        'dormitory_id.integer' => '宿舍ID必须为整数',
        'dormitory_id.gt' => '宿舍ID必须大于0',
        'student_name.require' => '学生姓名不能为空',
        'student_name.max' => '学生姓名不能超过30个字符',
        'student_number.require' => '学号不能为空',
        'student_number.max' => '学号不能超过30个字符',
        'gender.in' => '性别值只能为1或2',
        'phone.mobile' => '手机号码格式不正确',
        'check_in_time.require' => '入住时间不能为空',
        'check_in_time.date' => '入住时间格式不正确',
        'expected_check_out_time.date' => '预计离开时间格式不正确',
        'actual_check_out_time.date' => '实际离开时间格式不正确',
        'status.in' => '状态值只能为0或1',
        'remark.max' => '备注不能超过255个字符',
    ];

    /**
     * 场景定义
     * @var array
     */
    protected $scene = [
        'save' => ['dormitory_id', 'student_name', 'student_number', 'gender', 'phone', 'check_in_time', 'expected_check_out_time', 'status', 'remark'],
        'update' => ['id', 'dormitory_id', 'student_name', 'student_number', 'gender', 'phone', 'check_in_time', 'expected_check_out_time', 'actual_check_out_time', 'status', 'remark'],
        'delete' => ['id'],
    ];

    /**
     * 更新场景验证
     * @return Resident
     */
    public function sceneUpdate()
    {
        return $this->append('id', 'require');
    }

    /**
     * 自定义验证规则：验证宿舍是否存在
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    protected function checkDormitory($value, $rule, $data)
    {
        $dormitory = Dormitory::findOrEmpty($value);
        if ($dormitory->isEmpty()) {
            return '宿舍不存在';
        }

        // 如果是添加操作并且状态是在住，则验证宿舍是否已满
        if (!isset($data['id']) && isset($data['status']) && $data['status'] == 1) {
            $occupiedCount = ResidentModel::where('dormitory_id', $value)
                ->where('status', 1)
                ->count();

            if ($occupiedCount >= $dormitory['capacity']) {
                return '该宿舍已满，不能继续添加人员';
            }
        }

        return true;
    }

    /**
     * 自定义验证规则：验证学生在同一时间只能住在一个宿舍
     * @param mixed $value
     * @param mixed $rule
     * @param array $data
     * @return bool|string
     */
    protected function uniqueStudent($value, $rule, $data)
    {
        // 如果状态不是在住，不需要验证唯一性
        if (isset($data['status']) && $data['status'] != 1) {
            return true;
        }

        $id = $data['id'] ?? 0;

        $query = ResidentModel::where('student_number', $value)
            ->where('status', 1);

        // 如果是更新操作，排除自身
        if ($id > 0) {
            $query->where('id', '<>', $id);
        }

        $count = $query->count();
        if ($count > 0) {
            return '该学生已在其他宿舍入住';
        }

        return true;
    }
}
