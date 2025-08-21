<?php

declare(strict_types=1);

namespace app\controller\training;

use app\BaseController as AppBaseController;
use app\model\TrainingBase;
use app\model\TrainingBaseUsage;
use app\model\TrainingBaseUsageClass;
use app\model\StaffArchive;
use app\model\ClassModel;
use app\model\DailyCourse; // Added DailyCourse model
use app\validate\TrainingBaseUsage as TrainingBaseUsageValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Request;
use think\Response;

/**
 * 实训基地使用登记控制器
 */
class UsageController extends AppBaseController
{
    /**
     * 实训基地使用登记验证器
     * @var TrainingBaseUsageValidate
     */
    protected $validate;

    /**
     * 初始化
     */
    protected function initialize()
    {
        parent::initialize();
        $this->validate = new TrainingBaseUsageValidate();
    }

    /**
     * 获取使用登记列表
     *
     * @return Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('page', 1, 'intval');
        $limit = Request::param('limit', 10, 'intval');
        $keywords = Request::param('keywords', '', 'trim');
        $trainingBaseId = Request::param('trainingBaseId', '', 'intval');
        $startTime = Request::param('startTime', '', 'trim');
        $endTime = Request::param('endTime', '', 'trim');
        $status = Request::param('status', '', 'intval');

        // 构建查询
        $query = TrainingBaseUsage::alias('u')
            ->leftJoin('training_base t', 'u.training_base_id = t.id')
            ->leftJoin('staff_archive sa', 'u.teacher_id = sa.id')
            ->leftJoin('daily_course dc', 'u.time_id = dc.id')
            ->field('u.*, t.name as training_base_name, sa.name as teacher_name, 
                    dc.name as use_course_name, dc.start_time as time_start_time, dc.end_time as time_end_time')
            ->where('u.is_deleted', 0);

        // 应用筛选条件
        if (!empty($keywords)) {
            $query->where('t.name', 'like', "%{$keywords}%");
        }

        if (!empty($trainingBaseId)) {
            $query->where('u.training_base_id', $trainingBaseId);
        }

        if (!empty($startTime)) {
            $query->where('u.use_time', '>=', $startTime);
        }

        if (!empty($endTime)) {
            $query->where('u.use_time', '<=', $endTime);
        }

        if ($status !== '') {
            $query->where('u.status', $status);
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $limit)
            ->order('u.id', 'desc')
            ->select()
            ->each(function ($item) {
                // 添加状态文本
                $item['status_text'] = $item->status_text;

                // 查询关联的班级
                $usageClasses = TrainingBaseUsageClass::alias('uc')
                    ->leftJoin('class c', 'uc.class_id = c.id')
                    ->where('uc.usage_id', $item['id'])
                    ->field('c.id, c.name')
                    ->select();

                $item['classes'] = $usageClasses;

                // 获取班级ID列表
                $classIds = [];
                foreach ($usageClasses as $class) {
                    $classIds[] = $class['id'];
                }
                $item['class_ids'] = $classIds;

                // 格式化时间
                $item['created_at'] = $item['created_at'];
                $item['updated_at'] = $item['updated_at'];

                return $item;
            })
            ->toArray();

        // 返回结果
        return $this->success([
            'list' => $list,
            'total' => $total
        ]);
    }

    /**
     * 获取使用登记详情
     *
     * @param int $id 使用登记ID
     * @return Response
     */
    public function read($id)
    {
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询使用登记
        $usage = TrainingBaseUsage::alias('u')
            ->leftJoin('training_base t', 'u.training_base_id = t.id')
            ->leftJoin('staff_archive sa', 'u.teacher_id = sa.id')
            ->leftJoin('daily_course dc', 'u.time_id = dc.id')
            ->field('u.*, t.name as training_base_name, sa.name as teacher_name,
                    dc.name as use_course_name, dc.start_time as time_start_time, dc.end_time as time_end_time')
            ->where('u.id', $id)
            ->where('u.is_deleted', 0)
            ->find();

        if (!$usage) {
            return $this->error('使用登记不存在', null, 404);
        }

        // 添加状态文本
        $usage['status_text'] = $usage->status_text;

        // 查询关联的班级
        $usageClasses = TrainingBaseUsageClass::alias('uc')
            ->leftJoin('class c', 'uc.class_id = c.id')
            ->where('uc.usage_id', $id)
            ->field('c.id, c.name')
            ->select();

        $usage['classes'] = $usageClasses;

        // 获取班级ID列表
        $classIds = [];
        foreach ($usageClasses as $class) {
            $classIds[] = $class['id'];
        }
        $usage['class_ids'] = $classIds;

        // 返回结果
        return $this->success($usage);
    }

    /**
     * 新增使用登记
     *
     * @return Response
     */
    public function save()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        try {
            // 验证数据
            $this->validate->scene('add')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查实训基地是否存在
        $trainingBase = TrainingBase::find($data['training_base_id']);
        if (!$trainingBase) {
            return $this->error('实训基地不存在');
        }

        // 检查教师是否存在
        $teacher = StaffArchive::find($data['teacher_id']);
        if (!$teacher) {
            return $this->error('教师不存在');
        }

        // 检查班级是否都存在
        if (!empty($data['class_ids'])) {
            $classCount = ClassModel::whereIn('id', $data['class_ids'])->count();
            if ($classCount != count($data['class_ids'])) {
                return $this->error('部分班级不存在');
            }
        }

        // 检查日课程是否存在
        if (!empty($data['time_id'])) {
            $dailyCourse = DailyCourse::find($data['time_id']);
            if (!$dailyCourse) {
                return $this->error('所选课程时间不存在');
            }

            // 检查是否存在时间冲突
            $conflict = $this->checkTimeConflict($data['training_base_id'], $data['use_time'], $data['time_id']);
            if ($conflict) {
                return $this->error('该时间段已被预约，请选择其他时间');
            }

            // 使用日课程时间生成完整的开始和结束时间
            $useDate = $data['use_time'];
            $data['use_start_time'] = $useDate . ' ' . $dailyCourse['start_time'];
            $data['use_end_time'] = $useDate . ' ' . $dailyCourse['end_time'];

            // 设置课程名称
            if (empty($data['use_course'])) {
                $data['use_course'] = $dailyCourse['name'];
            }
        }

        // 开启事务
        Db::startTrans();
        try {
            // 设置初始状态为待审核
            $data['status'] = TrainingBaseUsage::STATUS_PENDING;

            // 创建使用登记
            $usage = new TrainingBaseUsage();
            $usage->save($data);

            // 保存关联班级
            if (!empty($data['class_ids'])) {
                $usageClasses = [];
                foreach ($data['class_ids'] as $classId) {
                    $usageClasses[] = [
                        'usage_id' => $usage->id,
                        'class_id' => $classId,
                        'created_at' => date('Y-m-d H:i:s')
                    ];
                }
                (new TrainingBaseUsageClass)->saveAll($usageClasses);
            }

            // 提交事务
            Db::commit();
            return $this->success(['id' => $usage->id], '提交成功，等待审批');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('提交失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新使用登记
     *
     * @param int $id 使用登记ID
     * @return Response
     */
    public function update($id)
    {
        // 获取请求数据
        $data = $this->getInputData('put');
        $data['id'] = $id;

        try {
            // 验证数据
            $this->validate->scene('edit')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询使用登记是否存在
        $usage = TrainingBaseUsage::where('id', $id)
            ->where('is_deleted', 0)
            ->find();

        if (!$usage) {
            return $this->error('使用登记不存在', null, 404);
        }

        // 只有待审核状态可以修改
        if ($usage->status != TrainingBaseUsage::STATUS_PENDING) {
            return $this->error('只有待审核状态的记录可以修改', null, 403);
        }

        // 检查实训基地是否存在
        $trainingBase = TrainingBase::find($data['training_base_id']);
        if (!$trainingBase) {
            return $this->error('实训基地不存在');
        }

        // 检查教师是否存在
        $teacher = StaffArchive::find($data['teacher_id']);
        if (!$teacher) {
            return $this->error('教师不存在');
        }

        // 检查班级是否都存在
        if (!empty($data['class_ids'])) {
            $classCount = ClassModel::whereIn('id', $data['class_ids'])->count();
            if ($classCount != count($data['class_ids'])) {
                return $this->error('部分班级不存在');
            }
        }

        // 检查日课程是否存在
        if (!empty($data['time_id'])) {
            $dailyCourse = DailyCourse::find($data['time_id']);
            if (!$dailyCourse) {
                return $this->error('所选课程时间不存在');
            }

            // 检查是否存在时间冲突
            $conflict = $this->checkTimeConflict($data['training_base_id'], $data['use_time'], $data['time_id'], $id);
            if ($conflict) {
                return $this->error('该时间段已被预约，请选择其他时间');
            }

            // 使用日课程时间生成完整的开始和结束时间
            $useDate = $data['use_time'];
            $data['use_start_time'] = $useDate . ' ' . $dailyCourse['start_time'];
            $data['use_end_time'] = $useDate . ' ' . $dailyCourse['end_time'];

            // 设置课程名称
            if (empty($data['use_course'])) {
                $data['use_course'] = $dailyCourse['name'];
            }
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新使用登记
            $usage->save($data);

            // 更新关联班级
            // 先删除原有关联
            TrainingBaseUsageClass::where('usage_id', $id)->delete();

            // 添加新关联
            if (!empty($data['class_ids'])) {
                $usageClasses = [];
                foreach ($data['class_ids'] as $classId) {
                    $usageClasses[] = [
                        'usage_id' => $id,
                        'class_id' => $classId,
                        'created_at' => date('Y-m-d H:i:s')
                    ];
                }
                (new TrainingBaseUsageClass)->saveAll($usageClasses);
            }

            // 提交事务
            Db::commit();
            return $this->success(['success' => true], '更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('更新失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 删除使用登记
     *
     * @param int $id 使用登记ID
     * @return Response
     */
    public function delete($id)
    {
        // 验证参数
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询使用登记是否存在
        $usage = TrainingBaseUsage::where('id', $id)
            ->where('is_deleted', 0)
            ->find();

        if (!$usage) {
            return $this->error('使用登记不存在', null, 404);
        }

        // 只有待审核状态可以删除
        if ($usage->status != TrainingBaseUsage::STATUS_PENDING) {
            return $this->error('只有待审核状态的记录可以删除', null, 403);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 逻辑删除
            $usage->is_deleted = 1;
            $usage->save();

            // 提交事务
            Db::commit();
            return $this->success(['success' => true], '删除成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('删除失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 获取简单实训基地列表（用于下拉选择）
     *
     * @return Response
     */
    public function simpleList()
    {
        // 查询所有启用状态的实训基地
        $bases = TrainingBase::where('is_deleted', 0)
            ->field('id, name, type, capacity')
            ->select()
            ->each(function ($item) {
                $item['type_text'] = $item->type_text;
                return $item;
            })
            ->toArray();

        // 返回结果
        return $this->success($bases);
    }

    /**
     * 获取日课程列表（用于下拉选择）
     *
     * @return Response
     */
    public function getDailyCourseList()
    {
        // 查询所有启用状态的日课程
        $dailyCourses = DailyCourse::where('status', DailyCourse::STATUS_ENABLED)
            ->field('id, name, start_time, end_time, sort')
            ->order('sort', 'asc')
            ->select()
            ->toArray();

        // 返回结果
        return $this->success($dailyCourses);
    }

    /**
     * 检查时间段是否冲突
     *
     * @param int $trainingBaseId 实训基地ID
     * @param string $useTime 使用时间
     * @param int $timeId 日课程ID
     * @param int|null $currentUsageId 当前使用登记ID (用于排除自身)
     * @return bool 是否冲突
     */
    private function checkTimeConflict($trainingBaseId, $useTime, $timeId, $currentUsageId = null)
    {
        // 查询该实训基地在该时间段内是否有其他使用登记
        $query = TrainingBaseUsage::where('training_base_id', $trainingBaseId)
            ->where('use_time', $useTime)
            ->where('time_id', $timeId)
            ->where('is_deleted', 0);

        // 如果是更新操作，排除自身
        if ($currentUsageId !== null) {
            $query->where('id', '<>', $currentUsageId);
        }

        $conflictUsage = $query->find();

        return $conflictUsage !== null;
    }
}
