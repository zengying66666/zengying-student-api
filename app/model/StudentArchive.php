<?php

declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 学生档案模型
 */
class StudentArchive extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'student_archive';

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
     * 学籍状态枚举
     */
    // 在籍在校    在籍厌学    在籍长假    无籍在校    无籍厌学    在籍毕业 
    const STUDENT_STATUS_IN_SCHOOL = 1;
    const STUDENT_STATUS_IN_SCHOOL_DISLIKE = 2;
    const STUDENT_STATUS_IN_SCHOOL_HOLIDAY = 3;
    const STUDENT_STATUS_NO_SCHOOL = 4;
    const STUDENT_STATUS_NO_SCHOOL_DISLIKE = 5;
    const STUDENT_STATUS_IN_SCHOOL_GRADUATED = 6;

    /**
     * 住宿状态枚举
     */
    const DORMITORY_STATUS_NO = 0;
    const DORMITORY_STATUS_YES = 1;

    /**
     * 学制类型常量
     */
    const EDUCATION_SYSTEM_THREE = '三年制';
    const EDUCATION_SYSTEM_FOUR = '四年制';
    const EDUCATION_SYSTEM_FIVE = '五年制';

    /**
     * 招生季节常量
     */
    const RECRUITMENT_SEASON_SPRING = '春季';
    const RECRUITMENT_SEASON_AUTUMN = '秋季';

    /**
     * 学生类别常量
     */
    const STUDENT_TYPE_REGULAR = '普通学生';
    const STUDENT_TYPE_SPECIAL = '特长生';
    const STUDENT_TYPE_TRANSFERRED = '转校生';

    /**
     * 学习形式常量 
     */
    const STUDY_FORM_FULL_TIME = '全日制';
    const STUDY_FORM_PART_TIME = '非全日制';

    /**
     * 政治面貌常量
     */
    const POLITICAL_STATUS_LEAGUE_MEMBER = '共青团员';
    const POLITICAL_STATUS_PARTY_MEMBER = '党员';
    const POLITICAL_STATUS_MASSES = '群众';

    /**
     * 户口性质常量
     */
    const HOUSEHOLD_TYPE_URBAN = '城镇户口';
    const HOUSEHOLD_TYPE_RURAL = '农村户口';

    /**
     * 居住地类型常量
     */
    const RESIDENCE_TYPE_URBAN = '城市';
    const RESIDENCE_TYPE_RURAL = '农村';
    const RESIDENCE_TYPE_TOWN = '城镇';

    /**
     * 毕业院校类型常量
     */
    const GRADUATION_SCHOOL_TYPE_PRIMARY = '小学';
    const GRADUATION_SCHOOL_TYPE_JUNIOR = '初中';
    const GRADUATION_SCHOOL_TYPE_HIGH = '高中';
    const GRADUATION_SCHOOL_TYPE_TECHNICAL = '职业技术学校';

    // 类型转换
    protected $type = [
        'gender' => 'integer',
        'student_status' => 'integer',
        'dormitory_status' => 'integer',
        'class_id' => 'integer',
        'dormitory_id' => 'integer',
        'building_id' => 'integer',
        'floor' => 'integer'
    ];

    /**
     * 班级关联
     * @return \think\model\relation\BelongsTo
     */
    public function class()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    /**
     * 专业关联
     * @return \think\model\relation\BelongsTo
     */
    public function major()
    {
        return $this->belongsTo(Major::class, 'major_id');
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
     * 操作日志关联
     * @return \think\model\relation\HasMany
     */
    public function logs()
    {
        return $this->hasMany(StudentArchiveLog::class, 'student_id');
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
     * 学籍状态获取器
     * @param mixed $value
     * @return string
     */
    public function getStudentStatusTextAttr($value, $data)
    {
        $status = $data['student_status'] ?? self::STUDENT_STATUS_IN_SCHOOL;
        $map = [
            self::STUDENT_STATUS_IN_SCHOOL => '在籍在校',
            self::STUDENT_STATUS_IN_SCHOOL_DISLIKE => '在籍厌学',
            self::STUDENT_STATUS_IN_SCHOOL_HOLIDAY => '在籍长假',
            self::STUDENT_STATUS_NO_SCHOOL => '无籍在校',
            self::STUDENT_STATUS_NO_SCHOOL_DISLIKE => '无籍厌学',
            self::STUDENT_STATUS_IN_SCHOOL_GRADUATED => '在籍毕业',
        ];
        return $map[$status] ?? '未知';
    }

    /**
     * 住宿状态获取器
     * @param mixed $value
     * @return string
     */
    public function getDormitoryStatusTextAttr($value, $data)
    {
        $status = $data['dormitory_status'] ?? self::DORMITORY_STATUS_NO;
        $map = [
            self::DORMITORY_STATUS_NO => '不住宿',
            self::DORMITORY_STATUS_YES => '住宿',
        ];
        return $map[$status] ?? '未知';
    }

    /**
     * 宿舍关联
     * @return \think\model\relation\BelongsTo
     */
    public function dormitory()
    {
        return $this->belongsTo(Dormitory::class, 'dormitory_id');
    }

    /**
     * 宿舍楼关联
     * @return \think\model\relation\BelongsTo
     */
    public function building()
    {
        return $this->belongsTo(Building::class, 'building_id');
    }
}
