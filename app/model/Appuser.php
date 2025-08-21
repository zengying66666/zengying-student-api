<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 小程序用户模型
 */
class Appuser extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'appuser';

    /**
     * 主键
     * @var string
     */
    protected $pk = 'id';

    /**
     * 自动写入时间戳
     * @var bool
     */
    protected $autoWriteTimestamp = false; // 关闭自动写入时间戳

    /**
     * 创建时间字段
     * @var string|bool
     */
    protected $createTime = false; // 表中没有created_at字段，关闭自动写入

    /**
     * 更新时间字段
     * @var string
     */
    protected $updateTime = 'updated_at'; // 仅保留更新时间字段

    /**
     * 用户类型常量
     */
    const USER_TYPE_PARENT = '1';    // 家长
    const USER_TYPE_TEACHER = '2';   // 教职工

    /**
     * 教师类型常量
     */
    const TEACHER_TYPE_NORMAL = '0';     // 普通教职工
    const TEACHER_TYPE_MANAGER = '1';    // 管理人员
    const TEACHER_TYPE_OTHER = '2';      // 其他

    /**
     * 获取用户类型文本
     * @param string $value
     * @param array $data
     * @return string
     */
    public function getUserTypeTextAttr($value, $data)
    {
        $ifUser = $data['ifUser'] ?? '';
        if ($ifUser === self::USER_TYPE_PARENT) {
            return '家长';
        } elseif ($ifUser === self::USER_TYPE_TEACHER) {
            return '教职工';
        } else {
            return '未知';
        }
    }

    /**
     * 获取教师类型文本
     * @param string $value
     * @param array $data
     * @return string
     */
    public function getTeacherTypeTextAttr($value, $data)
    {
        $ifTeaType = $data['ifTeaType'] ?? '';
        if ($ifTeaType === self::TEACHER_TYPE_NORMAL) {
            return '普通教职工';
        } elseif ($ifTeaType === self::TEACHER_TYPE_MANAGER) {
            return '管理人员';
        } elseif ($ifTeaType === self::TEACHER_TYPE_OTHER) {
            return '其他';
        } else {
            return '未知';
        }
    }

    /**
     * updated_at时间获取器
     * 确保时间字段正确格式化
     * @param string|null $value
     * @param array $data
     * @return string
     */
    public function getUpdatedAtAttr($value, $data)
    {
        if (isset($data['updated_at']) && !empty($data['updated_at'])) {
            return $data['updated_at'];
        }
        return '';
    }

    /**
     * 关联学生信息
     * @return \think\model\relation\BelongsTo
     */
    public function student()
    {
        return $this->belongsTo('app\model\Student', 'stuId', 'id');
    }

    /**
     * 关联教师信息
     * @return \think\model\relation\BelongsTo
     */
    public function teacher()
    {
        return $this->belongsTo('app\model\StaffArchive', 'teaId', 'id');
    }

    /**
     * 关联角色
     * @return \think\model\relation\BelongsToMany
     */
    public function roles()
    {
        return $this->belongsToMany(AppRole::class, 'app_user_role', 'role_id', 'appuser_id');
    }
}
