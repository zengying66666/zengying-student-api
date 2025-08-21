<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 教师档案模型
 */
class TeacherArchive extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'teacher_archive';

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
     * 类型转换
     * @var array
     */
    protected $type = [
        'gender' => 'integer',
        'age' => 'integer',
        'height' => 'integer',
        'blood_type' => 'integer',
        'is_class_teacher' => 'integer',
        'education' => 'integer',
        'professional_title' => 'integer',
        'political_status' => 'integer',
        'base_salary' => 'float'
    ];

    /**
     * 性别枚举
     */
    const GENDER_MALE = 1;   // 男
    const GENDER_FEMALE = 2; // 女

    /**
     * 血型枚举
     */
    const BLOOD_TYPE_A = 1;     // A型
    const BLOOD_TYPE_B = 2;     // B型
    const BLOOD_TYPE_AB = 3;    // AB型
    const BLOOD_TYPE_O = 4;     // O型
    const BLOOD_TYPE_OTHER = 5; // 其他

    /**
     * 班主任枚举
     */
    const IS_CLASS_TEACHER_NO = 0; // 否
    const IS_CLASS_TEACHER_YES = 1; // 是

    /**
     * 学历枚举
     */
    const EDUCATION_COLLEGE = 1;    // 大专
    const EDUCATION_BACHELOR = 2;   // 本科
    const EDUCATION_MASTER = 3;     // 硕士
    const EDUCATION_DOCTOR = 4;     // 博士
    const EDUCATION_OTHER = 5;      // 其他

    /**
     * 职称枚举
     */
    const TITLE_JUNIOR = 1;           // 初级
    const TITLE_INTERMEDIATE = 2;     // 中级
    const TITLE_ASSOCIATE_SENIOR = 3; // 副高级
    const TITLE_SENIOR = 4;           // 正高级
    const TITLE_OTHER = 5;            // 其他

    /**
     * 政治面貌枚举
     */
    const POLITICAL_PARTY_MEMBER = 1;           // 中共党员
    const POLITICAL_PROBATIONARY_PARTY_MEMBER = 2; // 中共预备党员
    const POLITICAL_LEAGUE_MEMBER = 3;          // 共青团员
    const POLITICAL_DEMOCRATIC_PARTY = 4;       // 民主党派
    const POLITICAL_MASSES = 5;                 // 群众

    /**
     * 性别文本映射
     * @var array
     */
    public static $genderTextMap = [
        self::GENDER_MALE => '男',
        self::GENDER_FEMALE => '女'
    ];

    /**
     * 血型文本映射
     * @var array
     */
    public static $bloodTypeTextMap = [
        self::BLOOD_TYPE_A => 'A型',
        self::BLOOD_TYPE_B => 'B型',
        self::BLOOD_TYPE_AB => 'AB型',
        self::BLOOD_TYPE_O => 'O型',
        self::BLOOD_TYPE_OTHER => '其他'
    ];

    /**
     * 班主任文本映射
     * @var array
     */
    public static $isClassTeacherTextMap = [
        self::IS_CLASS_TEACHER_NO => '否',
        self::IS_CLASS_TEACHER_YES => '是'
    ];

    /**
     * 学历文本映射
     * @var array
     */
    public static $educationTextMap = [
        self::EDUCATION_COLLEGE => '大专',
        self::EDUCATION_BACHELOR => '本科',
        self::EDUCATION_MASTER => '硕士',
        self::EDUCATION_DOCTOR => '博士',
        self::EDUCATION_OTHER => '其他'
    ];

    /**
     * 职称文本映射
     * @var array
     */
    public static $professionalTitleTextMap = [
        self::TITLE_JUNIOR => '初级',
        self::TITLE_INTERMEDIATE => '中级',
        self::TITLE_ASSOCIATE_SENIOR => '副高级',
        self::TITLE_SENIOR => '正高级',
        self::TITLE_OTHER => '其他'
    ];

    /**
     * 政治面貌文本映射
     * @var array
     */
    public static $politicalStatusTextMap = [
        self::POLITICAL_PARTY_MEMBER => '中共党员',
        self::POLITICAL_PROBATIONARY_PARTY_MEMBER => '中共预备党员',
        self::POLITICAL_LEAGUE_MEMBER => '共青团员',
        self::POLITICAL_DEMOCRATIC_PARTY => '民主党派',
        self::POLITICAL_MASSES => '群众'
    ];

    /**
     * 日期字段修改器 - 出生日期
     * @param string|null $value
     * @return string|null
     */
    public function setBirthDateAttr($value)
    {
        return $value === '' ? null : $value;
    }

    /**
     * 日期字段修改器 - 毕业时间
     * @param string|null $value
     * @return string|null
     */
    public function setGraduationTimeAttr($value)
    {
        return $value === '' ? null : $value;
    }

    /**
     * 日期字段修改器 - 入职时间
     * @param string|null $value
     * @return string|null
     */
    public function setEntryTimeAttr($value)
    {
        return $value === '' ? null : $value;
    }

    /**
     * 日期字段修改器 - 职称评定时间
     * @param string|null $value
     * @return string|null
     */
    public function setTitleAssessmentTimeAttr($value)
    {
        return $value === '' ? null : $value;
    }

    /**
     * 日期字段修改器 - 入党入团时间
     * @param string|null $value
     * @return string|null
     */
    public function setJoinPartyTimeAttr($value)
    {
        return $value === '' ? null : $value;
    }

    /**
     * 日期字段修改器 - 资格证发证时间
     * @param string|null $value
     * @return string|null
     */
    public function setCertificateIssuanceTimeAttr($value)
    {
        return $value === '' ? null : $value;
    }

    /**
     * 获取性别文本
     * @param int $value
     * @param array $data
     * @return string
     */
    public function getGenderTextAttr($value, $data)
    {
        $gender = $data['gender'] ?? self::GENDER_MALE;
        return self::$genderTextMap[$gender] ?? '未知';
    }

    /**
     * 获取血型文本
     * @param int $value
     * @param array $data
     * @return string
     */
    public function getBloodTypeTextAttr($value, $data)
    {
        $bloodType = $data['blood_type'] ?? null;
        if ($bloodType === null) {
            return '';
        }
        return self::$bloodTypeTextMap[$bloodType] ?? '未知';
    }

    /**
     * 获取班主任状态文本
     * @param int $value
     * @param array $data
     * @return string
     */
    public function getIsClassTeacherTextAttr($value, $data)
    {
        $isClassTeacher = $data['is_class_teacher'] ?? self::IS_CLASS_TEACHER_NO;
        return self::$isClassTeacherTextMap[$isClassTeacher] ?? '未知';
    }

    /**
     * 获取学历文本
     * @param int $value
     * @param array $data
     * @return string
     */
    public function getEducationTextAttr($value, $data)
    {
        $education = $data['education'] ?? null;
        if ($education === null) {
            return '';
        }
        return self::$educationTextMap[$education] ?? '未知';
    }

    /**
     * 获取职称文本
     * @param int $value
     * @param array $data
     * @return string
     */
    public function getProfessionalTitleTextAttr($value, $data)
    {
        $professionalTitle = $data['professional_title'] ?? null;
        if ($professionalTitle === null) {
            return '';
        }
        return self::$professionalTitleTextMap[$professionalTitle] ?? '未知';
    }

    /**
     * 获取政治面貌文本
     * @param int $value
     * @param array $data
     * @return string
     */
    public function getPoliticalStatusTextAttr($value, $data)
    {
        $politicalStatus = $data['political_status'] ?? null;
        if ($politicalStatus === null) {
            return '';
        }
        return self::$politicalStatusTextMap[$politicalStatus] ?? '未知';
    }

    /**
     * 计算年龄
     * @param int $value
     * @param array $data
     * @return int
     */
    public function getAgeAttr($value, $data)
    {
        if (!empty($data['birth_date'])) {
            $birthYear = date('Y', strtotime($data['birth_date']));
            $currentYear = date('Y');
            return $currentYear - $birthYear;
        }
        return $value;
    }

    /**
     * 获取所属部门
     * @return \think\model\relation\BelongsTo
     */
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * 获取部门名称
     * @param int $value
     * @param array $data
     * @return string
     */
    public function getDepartmentNameAttr($value, $data)
    {
        if (isset($data['department_id']) && !empty($data['department_id'])) {
            // 使用缓存获取部门名称以提高性能
            $department = Department::cache(true, 3600)->find($data['department_id']);
            if ($department) {
                return $department->name;
            }
        }
        return '';
    }
}
