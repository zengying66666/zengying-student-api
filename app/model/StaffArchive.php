<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 教职工档案模型
 */
class StaffArchive extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'staff_archive';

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
     * 状态常量
     */
    const STATUS_WORKING = 1;   // 在职
    const STATUS_RESIGNED = 2;  // 离职
    const STATUS_RETIRED = 3;   // 退休

    /**
     * 状态文本映射
     * @var array
     */
    public static $statusTextMap = [
        self::STATUS_WORKING => '在职',
        self::STATUS_RESIGNED => '离职',
        self::STATUS_RETIRED => '退休'
    ];

    /**
     * 考勤状态常量
     */
    const ATTENDANCE_NORMAL = 1;     // 正常
    const ATTENDANCE_LATE = 2;       // 迟到
    const ATTENDANCE_ABSENT = 3;     // 缺勤
    const ATTENDANCE_LEAVE = 4;      // 请假

    /**
     * 考勤状态文本映射
     * @var array
     */
    public static $attendanceStatusTextMap = [
        self::ATTENDANCE_NORMAL => '正常',
        self::ATTENDANCE_LATE => '迟到',
        self::ATTENDANCE_ABSENT => '缺勤',
        self::ATTENDANCE_LEAVE => '请假'
    ];

    /**
     * 人员类型常量
     */
    const TYPE_TEACHER = 1;     // 教师
    const TYPE_ADMIN = 2;       // 行政人员
    const TYPE_OTHER = 3;       // 其他职工

    /**
     * 人员类型文本映射
     * @var array
     */
    public static $staffTypeTextMap = [
        self::TYPE_TEACHER => '教师',
        self::TYPE_ADMIN => '行政人员',
        self::TYPE_OTHER => '其他职工'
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
     * 日期字段修改器 - 职称评定时间
     * @param string|null $value
     * @return string|null
     */
    public function setTitleCertificationTimeAttr($value)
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
     * 日期字段修改器 - 入党/入团时间
     * @param string|null $value
     * @return string|null
     */
    public function setPartyJoinTimeAttr($value)
    {
        return $value === '' ? null : $value;
    }

    /**
     * 日期字段修改器 - 资格证发证时间
     * @param string|null $value
     * @return string|null
     */
    public function setCertificateTimeAttr($value)
    {
        return $value === '' ? null : $value;
    }

    /**
     * 获取状态文本
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getStatusTextAttr($value, $data)
    {
        $status = $data['status'] ?? self::STATUS_WORKING;
        return self::$statusTextMap[$status] ?? '未知状态';
    }

    /**
     * 获取考勤状态文本
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getAttendanceStatusTextAttr($value, $data)
    {
        $status = $data['attendance_status'] ?? self::ATTENDANCE_NORMAL;
        return self::$attendanceStatusTextMap[$status] ?? '未知状态';
    }

    /**
     * 获取人员类型文本
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getStaffTypeTextAttr($value, $data)
    {
        $type = $data['staff_type'] ?? self::TYPE_TEACHER;
        return self::$staffTypeTextMap[$type] ?? '未知类型';
    }

    /**
     * 性别常量
     */
    const GENDER_MALE = 1;   // 男
    const GENDER_FEMALE = 2; // 女

    /**
     * 性别文本映射
     * @var array
     */
    public static $genderTextMap = [
        self::GENDER_MALE => '男',
        self::GENDER_FEMALE => '女'
    ];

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
     * 教育水平常量
     */
    const EDUCATION_DOCTOR = 4;         // 博士
    const EDUCATION_MASTER = 3;         // 硕士
    const EDUCATION_BACHELOR = 2;       // 本科
    const EDUCATION_JUNIOR_COLLEGE = 1; // 专科
    const EDUCATION_HIGH_SCHOOL = 5;    // 高中及以下
    const EDUCATION_OTHER = 9;          // 其他

    /**
     * 教育水平文本映射
     * @var array
     */
    public static $educationTextMap = [
        self::EDUCATION_DOCTOR => '博士',
        self::EDUCATION_MASTER => '硕士',
        self::EDUCATION_BACHELOR => '本科',
        self::EDUCATION_JUNIOR_COLLEGE => '专科',
        self::EDUCATION_HIGH_SCHOOL => '高中及以下',
        self::EDUCATION_OTHER => '其他'
    ];

    /**
     * 获取教育水平文本
     * @param int $value
     * @param array $data
     * @return string
     */
    public function getEducationLevelTextAttr($value, $data)
    {
        $level = $data['education_level'] ?? self::EDUCATION_BACHELOR;
        return self::$educationTextMap[$level] ?? '未知';
    }

    /**
     * 职称常量 (已调整为与新表一致)
     */
    const TITLE_PRIMARY = 1;           // 初级
    const TITLE_INTERMEDIATE = 2;      // 中级
    const TITLE_ASSOCIATE_SENIOR = 3;  // 副高级
    const TITLE_SENIOR = 4;            // 正高级
    const TITLE_OTHER = 5;             // 其他
    const TITLE_NONE = 9;              // 未评定

    /**
     * 职称文本映射
     * @var array
     */
    public static $titleTextMap = [
        self::TITLE_PRIMARY => '初级',
        self::TITLE_INTERMEDIATE => '中级',
        self::TITLE_ASSOCIATE_SENIOR => '副高级',
        self::TITLE_SENIOR => '正高级',
        self::TITLE_OTHER => '其他',
        self::TITLE_NONE => '未评定'
    ];

    /**
     * 获取职称文本
     * @param int $value
     * @param array $data
     * @return string
     */
    public function getProfessionalTitleTextAttr($value, $data)
    {
        $title = $data['professional_title'] ?? self::TITLE_NONE;
        return self::$titleTextMap[$title] ?? '未知';
    }

    /**
     * 血型常量
     */
    const BLOOD_TYPE_A = 1;    // A型
    const BLOOD_TYPE_B = 2;    // B型
    const BLOOD_TYPE_AB = 3;   // AB型
    const BLOOD_TYPE_O = 4;    // O型
    const BLOOD_TYPE_OTHER = 5; // 其他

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
     * 获取血型文本
     * @param int $value
     * @param array $data
     * @return string
     */
    public function getBloodTypeTextAttr($value, $data)
    {
        $bloodType = $data['blood_type'] ?? self::BLOOD_TYPE_OTHER;
        return self::$bloodTypeTextMap[$bloodType] ?? '未知';
    }

    /**
     * 政治面貌常量
     */
    const POLITICS_PARTY_MEMBER = 1;     // 中共党员
    const POLITICS_PRE_PARTY_MEMBER = 2; // 中共预备党员
    const POLITICS_LEAGUE_MEMBER = 3;    // 共青团员
    const POLITICS_DEMOCRATIC_PARTY = 4; // 民主党派
    const POLITICS_MASSES = 5;           // 群众

    /**
     * 政治面貌文本映射
     * @var array
     */
    public static $politicsTextMap = [
        self::POLITICS_PARTY_MEMBER => '中共党员',
        self::POLITICS_PRE_PARTY_MEMBER => '中共预备党员',
        self::POLITICS_LEAGUE_MEMBER => '共青团员',
        self::POLITICS_DEMOCRATIC_PARTY => '民主党派',
        self::POLITICS_MASSES => '群众'
    ];

    /**
     * 获取政治面貌文本
     * @param int $value
     * @param array $data
     * @return string
     */
    public function getPoliticalStatusTextAttr($value, $data)
    {
        $status = $data['political_status'] ?? self::POLITICS_MASSES;
        return self::$politicsTextMap[$status] ?? '未知';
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
     * 文件字段获取器 - 教师资格证图片
     * 自动处理OSS图片路径
     * @param string|null $value
     * @param array $data
     * @return string|null
     */
    public function getTeacherCertificateAttr($value, $data)
    {
        if (empty($value)) {
            return null;
        }

        // 如果已经是完整URL，则直接返回
        if (strpos($value, 'http') === 0) {
            return $value;
        }

        // 如果是相对路径，则根据配置拼接URL
        $cdnDomain = config('oss.cdn_domain');
        $bucket = config('oss.bucket');
        $endpoint = config('oss.endpoint');

        if (!empty($cdnDomain)) {
            return 'https://' . $cdnDomain . '/' . ltrim($value, '/');
        } else if (!empty($bucket) && !empty($endpoint)) {
            return 'https://' . $bucket . '.' . $endpoint . '/' . ltrim($value, '/');
        }

        // 默认返回相对路径
        return $value;
    }
}
