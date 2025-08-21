<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 系统用户模型
 */
class SysUser extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'sys_user';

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
     * 隐藏字段
     * @var array
     */
    protected $hidden = ['password'];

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
     * 状态获取器
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getStatusTextAttr($value, $data)
    {
        return $data['status'] == 1 ? '启用' : '禁用';
    }

    /**
     * 中层领导获取器
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getIsMiddleLeaderTextAttr($value, $data)
    {
        return isset($data['is_middle_leader']) && $data['is_middle_leader'] == 1 ? '是' : '否';
    }

    /**
     * 身份证号获取器 - 隐藏部分数字
     * 
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getIdCardMaskAttr($value, $data)
    {
        if (empty($data['id_card'])) {
            return '';
        }

        $idCard = $data['id_card'];
        $length = strlen($idCard);

        if ($length >= 18) {
            // 隐藏中间10位数字，只显示前4位和后4位
            return substr($idCard, 0, 4) . str_repeat('*', 10) . substr($idCard, -4);
        } elseif ($length > 6) {
            // 隐藏中间部分
            return substr($idCard, 0, 3) . str_repeat('*', $length - 6) . substr($idCard, -3);
        } else {
            return $idCard;
        }
    }

    /**
     * 判断用户是否为中层领导
     * @return bool
     */
    public function isMiddleLeader()
    {
        return $this->is_middle_leader == 1;
    }

    /**
     * 获取用户的角色
     * @return \think\model\relation\BelongsToMany
     */
    public function roles()
    {
        return $this->belongsToMany(SysRole::class, \app\model\SysUserRole::class, 'role_id', 'user_id');
    }

    /**
     * 获取用户所属部门
     * @return \think\model\relation\BelongsTo
     */
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * 获取用户关联的教职工信息
     * 
     * @return \think\model\relation\HasOne
     */
    public function staff()
    {
        // 使用StaffArchive表的id_number字段与用户的id_card字段关联
        return $this->hasOne('StaffArchive', 'id_number', 'id_card');
    }

    /**
     * 密码修改器
     * @param string $value
     * @return string
     */
    public function setPasswordAttr($value)
    {
        return password_hash($value, PASSWORD_BCRYPT);
    }

    /**
     * 验证密码
     * @param string $password
     * @return bool
     */
    public function verifyPassword($password)
    {
        return password_verify($password, $this->password);
    }

    /**
     * 获取用户角色名称列表
     * @return array
     */
    public function getRoleNames()
    {
        $roles = $this->roles()->where('status', 1)->column('name');
        return $roles;
    }

    /**
     * 获取用户角色ID列表
     * @return array
     */
    public function getRoleIds()
    {
        $roleIds = SysUserRole::where('user_id', $this->id)->column('role_id');
        return $roleIds;
    }

    /**
     * 获取用户完整角色信息
     * @return array
     */
    public function getRoleInfo()
    {
        $roles = SysRole::alias('r')
            ->join('sys_user_role ur', 'r.id = ur.role_id')
            ->where('ur.user_id', $this->id)
            ->where('r.status', 1)
            ->field('r.id, r.name, r.role_key')
            ->select()
            ->toArray();

        return $roles;
    }

    /**
     * 获取用户部门名称
     * @return string
     */
    public function getDepartmentName()
    {
        if (empty($this->department_id)) {
            return '';
        }

        $department = Department::where('id', $this->department_id)->value('name');
        return $department ?: '';
    }
}
