<?php

declare(strict_types=1);

namespace app\controller\student;

use app\BaseController;
use think\facade\Db;
use think\facade\Request;

/**
 * 招生学校控制器
 */
class RecruitmentSchool extends BaseController
{
    /**
     * 获取学校列表
     * 
     * @return \think\Response
     */
    public function list()
    {
        // 构建查询
        $query = Db::table('f_admissions_personnel')->alias('a');

        // 获取学校列表 - 使用ANY_VALUE聚合函数处理非GROUP BY字段
        $list = $query->field('MIN(a.id) as id, a.school_name as schoolName, 
                             ANY_VALUE(a.Admissions_personnel) as admissionsPersonnel, 
                             ANY_VALUE(a.admissions_officer) as admissionsOfficer')
            ->group('a.school_name')
            ->order('a.school_name ASC')
            ->select()
            ->toArray();

        // 返回结果
        return $this->success($list);
    }

    /**
     * 获取学校详情
     * 
     * @param int $id 学校ID
     * @return \think\Response
     */
    public function detail($id)
    {
        // 查询学校详情
        $school = Db::table('f_admissions_personnel')
            ->where('id', $id)
            ->field('id, school_name as schoolName, Admissions_personnel as admissionsPersonnel, admissions_officer as admissionsOfficer')
            ->find();

        if (!$school) {
            return $this->error('学校不存在', null, 404);
        }

        // 返回结果
        return $this->success($school);
    }
}
