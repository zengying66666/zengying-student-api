<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 学生收费记录模型
 */
class FeeRecord extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'fee_record';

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
     * 支付方式枚举
     */
    const PAYMENT_METHOD_CASH = 'cash';
    const PAYMENT_METHOD_BANK = 'bank';
    const PAYMENT_METHOD_WECHAT = 'wechat';
    const PAYMENT_METHOD_ALIPAY = 'alipay';
    const PAYMENT_METHOD_OTHER = 'other';

    /**
     * 财务确认状态枚举
     */
    const FINANCE_CONFIRM_NO = 0;
    const FINANCE_CONFIRM_YES = 1;

    /**
     * 学生关联
     * @return \think\model\relation\BelongsTo
     */
    public function student()
    {
        return $this->belongsTo(StudentArchive::class, 'student_id');
    }

    /**
     * 班级关联
     * @return \think\model\relation\BelongsTo
     */
    public function class()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    /**
     * 年级关联
     * @return \think\model\relation\BelongsTo
     */
    public function grade()
    {
        return $this->belongsTo(Grade::class, 'grade_id');
    }

    /**
     * 费用类型关联
     * @return \think\model\relation\BelongsTo
     */
    public function feeType()
    {
        return $this->belongsTo(FeeType::class, 'fee_type_id');
    }

    /**
     * 支付方式获取器
     * @param mixed $value
     * @return string
     */
    public function getPaymentMethodTextAttr($value, $data)
    {
        $method = $data['payment_method'] ?? self::PAYMENT_METHOD_CASH;
        $map = [
            self::PAYMENT_METHOD_CASH => '现金',
            self::PAYMENT_METHOD_BANK => '银行转账',
            self::PAYMENT_METHOD_WECHAT => '微信支付',
            self::PAYMENT_METHOD_ALIPAY => '支付宝',
            self::PAYMENT_METHOD_OTHER => '其他'
        ];
        return $map[$method] ?? '未知';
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
