<?php

declare(strict_types=1);

namespace app\controller\training;

use app\BaseController as AppBaseController;
use app\model\TrainingBaseUsage;
use app\model\DailyCourse;
use app\validate\TrainingBaseUsage as TrainingBaseUsageValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Request;
use think\Response;

/**
 * 实训基地使用审核控制器
 */
class ApprovalController extends AppBaseController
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
     * 获取使用审核列表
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
        $status = Request::param('status', TrainingBaseUsage::STATUS_PENDING, 'intval'); // 默认查询待审核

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
                $item->usageClasses->each(function ($class) {
                    return $class->class;
                });

                $classes = [];
                $classIds = [];
                foreach ($item->usageClasses as $usageClass) {
                    if (isset($usageClass->class) && $usageClass->class) {
                        $classes[] = [
                            'id' => $usageClass->class->id,
                            'name' => $usageClass->class->name
                        ];
                        $classIds[] = $usageClass->class->id;
                    }
                }

                $item['classes'] = $classes;
                $item['class_ids'] = $classIds;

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
        $usage->usageClasses->each(function ($class) {
            return $class->class;
        });

        $classes = [];
        $classIds = [];
        foreach ($usage->usageClasses as $usageClass) {
            if (isset($usageClass->class) && $usageClass->class) {
                $classes[] = [
                    'id' => $usageClass->class->id,
                    'name' => $usageClass->class->name
                ];
                $classIds[] = $usageClass->class->id;
            }
        }

        $usage['classes'] = $classes;
        $usage['class_ids'] = $classIds;

        // 返回结果
        return $this->success($usage);
    }

    /**
     * 审批使用登记
     *
     * @return Response
     */
    public function approve()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        try {
            // 验证数据
            $this->validate->scene('approve')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询使用登记是否存在
        $usage = TrainingBaseUsage::where('id', $data['id'])
            ->where('is_deleted', 0)
            ->find();

        if (!$usage) {
            return $this->error('使用登记不存在', null, 404);
        }

        // 只有待审核状态可以审批
        if ($usage->status != TrainingBaseUsage::STATUS_PENDING) {
            return $this->error('该记录已审批', null, 403);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新使用登记状态
            $usage->status = $data['status'];
            $usage->remarks = $data['remarks'] ?? '';
            $usage->save();

            // 提交事务
            Db::commit();

            $statusText = '';
            if ($data['status'] == TrainingBaseUsage::STATUS_APPROVED) {
                $statusText = '已批准';
            } elseif ($data['status'] == TrainingBaseUsage::STATUS_REJECTED) {
                $statusText = '已拒绝';
            }

            return $this->success(['success' => true], '审批成功，状态已更新为' . $statusText);
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('审批失败：' . $e->getMessage(), null, 500);
        }
    }
}
