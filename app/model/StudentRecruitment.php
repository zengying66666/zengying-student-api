<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 校园招生学生信息模型
 */
class StudentRecruitment extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'student_recruitment';

    /**
     * 主键
     * @var string
     */
    protected $pk = 'id';

    /**
     * 自动写入时间戳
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
     * 性别枚举
     */
    const GENDER_MALE = 1;
    const GENDER_FEMALE = 2;

    /**
     * 缴费状态枚举
     */
    const PAYMENT_STATUS_UNPAID = 0;
    const PAYMENT_STATUS_PAID = 1;

    /**
     * 财务确认状态枚举
     */
    const FINANCE_CONFIRM_NO = 0;
    const FINANCE_CONFIRM_YES = 1;

    /**
     * 学生状态枚举
     */
    const STUDENT_STATUS_INTENTION = 1;
    const STUDENT_STATUS_PAYMENT_PENDING = 2;
    const STUDENT_STATUS_FORMAL = 3;

    /**
     * 班级关联
     * @return \think\model\relation\BelongsTo
     */
    public function class()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    /**
     * 财务确认人关联
     * @return \think\model\relation\BelongsTo
     */
    public function financeConfirmUser()
    {
        return $this->belongsTo('app\model\SysUser', 'finance_confirm_user_id');
    }

    /**
     * 性别获取器
     * @param mixed $value
     * @return string
     */
    public function getGenderTextAttr($value, $data)
    {
        $status = $data['gender'] ?? self::GENDER_MALE;
        $map = [
            self::GENDER_MALE => '男',
            self::GENDER_FEMALE => '女',
        ];
        return $map[$status] ?? '未知';
    }

    /**
     * 缴费状态获取器
     * @param mixed $value
     * @return string
     */
    public function getPaymentStatusTextAttr($value, $data)
    {
        $status = $data['payment_status'] ?? self::PAYMENT_STATUS_UNPAID;
        $map = [
            self::PAYMENT_STATUS_UNPAID => '未交',
            self::PAYMENT_STATUS_PAID => '已交',
        ];
        return $map[$status] ?? '未知';
    }

    /**
     * 财务确认状态获取器
     * @param mixed $value
     * @return string
     */
    public function getFinanceConfirmTextAttr($value, $data)
    {
        $status = $data['finance_confirm'] ?? self::FINANCE_CONFIRM_NO;
        $map = [
            self::FINANCE_CONFIRM_NO => '未确认',
            self::FINANCE_CONFIRM_YES => '已确认',
        ];
        return $map[$status] ?? '未知';
    }

    /**
     * 学生状态获取器
     * @param mixed $value
     * @return string
     */
    public function getStudentStatusTextAttr($value, $data)
    {
        $status = $data['student_status'] ?? self::STUDENT_STATUS_INTENTION;
        $map = [
            self::STUDENT_STATUS_INTENTION => '意愿入校',
            self::STUDENT_STATUS_PAYMENT_PENDING => '费用缴纳待入校',
            self::STUDENT_STATUS_FORMAL => '正式学员',
        ];
        return $map[$status] ?? '未知';
    }

    /**
     * 财务确认时间获取器
     * @param mixed $value
     * @return string|null
     */
    public function getFinanceConfirmTimeAttr($value)
    {
        return $value ? date('Y-m-d H:i:s', strtotime($value)) : null;
    }

    /**
     * 财务确认时间修改器
     * @param string|null $value
     * @return string|null
     */
    public function setFinanceConfirmTimeAttr($value)
    {
        return $value === '' ? null : $value;
    }
}
