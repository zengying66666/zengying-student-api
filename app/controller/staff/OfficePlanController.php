<?php

declare(strict_types=1);

namespace app\controller\staff;

use app\BaseController;
use app\common\ExcelHandler;
use app\model\OfficePlan;
use app\model\OfficePlanTask;
use app\model\OfficePlanFeedback;
use app\validate\OfficePlan as OfficePlanValidate;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Request;

/**
 * 科室计划控制器
 */
class OfficePlanController extends BaseController
{
    /**
     * 科室计划验证器
     * @var OfficePlanValidate
     */
    protected $validate;

    /**
     * 构造函数
     */
    public function initialize()
    {
        parent::initialize();
        $this->validate = new OfficePlanValidate();
    }

    /**
     * 获取计划列表
     * 
     * @return \think\Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('pageNum', 1, 'intval');
        $pageSize = Request::param('pageSize', 10, 'intval');
        $keywords = Request::param('keywords', '', 'trim');
        $departmentId = Request::param('departmentId', '', 'intval');
        $status = Request::param('status', '', 'intval');
        $hasFeedback = Request::param('hasFeedback', '', 'boolval');
        $startDate = Request::param('startDate', '', 'trim');
        $endDate = Request::param('endDate', '', 'trim');

        // 构建查询
        $query = OfficePlan::where('1=1');

        // 应用筛选条件
        if (!empty($keywords)) {
            $query = $query->where('task_name|content', 'like', "%{$keywords}%");
        }

        if ($departmentId !== '') {
            $query = $query->where('department_id', $departmentId);
        }

        if ($status !== '') {
            $query = $query->where('status', $status);
        }

        if ($hasFeedback !== '') {
            if ($hasFeedback) {
                $query = $query->where(function ($q) {
                    $q->where('feedback_content', '<>', '')
                        ->whereOr('feedback_content', '<>', null)
                        ->whereOr(function ($q2) {
                            $q2->whereExists(function ($q3) {
                                $q3->table('office_plan_feedbacks')
                                    ->where('office_plan_feedbacks.plan_id = office_plan.id');
                            });
                        });
                });
            } else {
                $query = $query->where(function ($q) {
                    $q->where('feedback_content', 'null')
                        ->whereOr('feedback_content', '')
                        ->whereOr(function ($q2) {
                            $q2->whereNotExists(function ($q3) {
                                $q3->table('office_plan_feedbacks')
                                    ->where('office_plan_feedbacks.plan_id = office_plan.id');
                            });
                        });
                });
            }
        }

        if (!empty($startDate)) {
            $query = $query->where('start_time', '>=', $startDate);
        }

        if (!empty($endDate)) {
            $query = $query->where('end_time', '<=', $endDate);
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $plans = $query->page($page, $pageSize)
            ->order('id DESC')
            ->select();

        // 处理数据
        $list = [];
        foreach ($plans as $plan) {
            $planArray = $plan->toArray();
            $planArray['status_text'] = $plan->status_text;
            $planArray['has_feedback'] = $plan->has_feedback;

            // 加载任务项及其反馈
            $tasks = OfficePlanTask::where('plan_id', $plan->id)
                ->where('status', OfficePlanTask::STATUS_ACTIVE)
                ->order('order_num', 'asc')
                ->select();

            $tasksArray = [];
            foreach ($tasks as $task) {
                $taskArray = $task->toArray();
                // 查询任务的反馈
                $feedback = OfficePlanFeedback::where('task_id', $task->id)->find();
                $taskArray['feedback'] = $feedback ? $feedback->toArray() : null;
                $tasksArray[] = $taskArray;
            }

            $planArray['tasks'] = $tasksArray;
            $list[] = $planArray;
        }

        // 返回结果
        return $this->success([
            'list' => $list,
            'total' => $total
        ]);
    }

    /**
     * 获取计划详情
     * 
     * @param int $id 计划ID
     * @return \think\Response
     */
    public function read($id)
    {
        // 查询计划详情
        $plan = OfficePlan::find($id);

        if (!$plan) {
            return $this->error('计划不存在', null, 404);
        }

        $planArray = $plan->toArray();
        $planArray['status_text'] = $plan->status_text;
        $planArray['has_feedback'] = $plan->has_feedback;

        // 加载任务项及其反馈
        $tasks = OfficePlanTask::where('plan_id', $plan->id)
            ->where('status', OfficePlanTask::STATUS_ACTIVE)
            ->order('order_num', 'asc')
            ->select();

        $tasksArray = [];
        foreach ($tasks as $task) {
            $taskArray = $task->toArray();
            // 查询任务的反馈
            $feedback = OfficePlanFeedback::where('task_id', $task->id)->find();
            $taskArray['feedback'] = $feedback ? $feedback->toArray() : null;
            $tasksArray[] = $taskArray;
        }

        $planArray['tasks'] = $tasksArray;

        return $this->success($planArray);
    }

    /**
     * 新增计划
     * 
     * @return \think\Response
     */
    public function save()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('post');

        try {
            // 验证数据
            $this->validate->scene('add')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 开始事务
        Db::startTrans();

        try {
            // 创建计划
            $plan = new OfficePlan();
            $tasks = $data['tasks'] ?? [];
            unset($data['tasks']); // 从计划数据中移除任务项

            $plan->save($data);

            // 保存任务项
            if (!empty($tasks)) {
                $this->saveTasks($plan->id, $tasks);
            } else if (!empty($data['content'])) {
                // 如果没有任务项但有内容，创建一个默认任务项
                $this->saveTasks($plan->id, [['content' => $data['content'], 'order_num' => 1]]);
            }

            Db::commit();
            return $this->success(['id' => $plan->id], '添加成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('添加失败：' . $e->getMessage());
        }
    }

    /**
     * 更新计划
     * 
     * @return \think\Response
     */
    public function update()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('put');

        try {
            // 验证数据
            $this->validate->scene('update')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询计划是否存在
        $plan = OfficePlan::find($data['id']);
        if (!$plan) {
            return $this->error('计划不存在', null, 404);
        }

        // 开始事务
        Db::startTrans();

        try {
            // 更新计划
            $tasks = $data['tasks'] ?? [];
            unset($data['tasks']); // 从计划数据中移除任务项

            $plan->save($data);

            // 更新任务项
            $this->updateTasks($plan->id, $tasks);

            Db::commit();
            return $this->success(['success' => true], '更新成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('更新失败：' . $e->getMessage());
        }
    }

    /**
     * 删除计划
     * 
     * @param int $id 计划ID
     * @return \think\Response
     */
    public function delete($id)
    {
        // 查询计划是否存在
        $plan = OfficePlan::find($id);
        if (!$plan) {
            return $this->error('计划不存在', null, 404);
        }

        // 删除计划
        $plan->delete();

        return $this->success(null, '删除成功');
    }

    /**
     * 提交计划反馈
     * 
     * @return \think\Response
     */
    public function feedback()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('post');

        try {
            // 验证数据
            $this->validate->scene('feedback')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询计划是否存在
        $plan = OfficePlan::find($data['plan_id']);
        if (!$plan) {
            return $this->error('计划不存在', null, 404);
        }

        // 开始事务
        Db::startTrans();

        try {
            $currentTime = date('Y-m-d H:i:s');

            // 如果是旧数据格式的反馈
            if (isset($data['feedback_content'])) {
                $plan->save([
                    'feedback_content' => $data['feedback_content'],
                    'feedback_operator_id' => $data['operator_id'] ?? null,
                    'feedback_operator' => $data['operator_name'] ?? null,
                    'feedback_time' => $currentTime
                ]);
            }
            // 新的反馈格式
            else if (isset($data['feedbacks']) && is_array($data['feedbacks'])) {
                foreach ($data['feedbacks'] as $feedbackData) {
                    // 检查任务项是否存在
                    $task = OfficePlanTask::where('id', $feedbackData['task_id'])
                        ->where('plan_id', $data['plan_id'])
                        ->where('status', OfficePlanTask::STATUS_ACTIVE)
                        ->find();

                    if (!$task) {
                        continue; // 跳过不存在的任务项
                    }

                    // 检查是否已有反馈
                    $feedback = OfficePlanFeedback::where('task_id', $feedbackData['task_id'])->find();

                    if ($feedback) {
                        // 更新反馈
                        $feedback->content = $feedbackData['content'];
                        $feedback->operator_id = $data['operator_id'];
                        $feedback->operator_name = $data['operator_name'];
                        $feedback->save();
                    } else {
                        // 添加新反馈
                        $newFeedback = new OfficePlanFeedback([
                            'plan_id' => $data['plan_id'],
                            'task_id' => $feedbackData['task_id'],
                            'content' => $feedbackData['content'],
                            'operator_id' => $data['operator_id'],
                            'operator_name' => $data['operator_name']
                        ]);
                        $newFeedback->save();
                    }
                }
            }

            Db::commit();
            return $this->success(['success' => true], '反馈提交成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('反馈提交失败：' . $e->getMessage());
        }
    }

    /**
     * 导出计划数据
     * 
     * @return \think\Response
     */
    public function export()
    {
        // 获取请求参数
        $keywords = Request::param('keywords', '', 'trim');
        $departmentId = Request::param('departmentId', '', 'intval');
        $status = Request::param('status', '', 'intval');
        $hasFeedback = Request::param('hasFeedback', '', 'boolval');
        $startDate = Request::param('startDate', '', 'trim');
        $endDate = Request::param('endDate', '', 'trim');

        // 构建查询
        $query = OfficePlan::where('1=1');

        // 应用筛选条件
        if (!empty($keywords)) {
            $query = $query->where('task_name|content', 'like', "%{$keywords}%");
        }

        if ($departmentId !== '') {
            $query = $query->where('department_id', $departmentId);
        }

        if ($status !== '') {
            $query = $query->where('status', $status);
        }

        if ($hasFeedback !== '') {
            if ($hasFeedback) {
                $query = $query->where(function ($q) {
                    $q->where('feedback_content', '<>', '')
                        ->whereOr('feedback_content', '<>', null)
                        ->whereOr(function ($q2) {
                            $q2->whereExists(function ($q3) {
                                $q3->table('office_plan_feedbacks')
                                    ->where('office_plan_feedbacks.plan_id = office_plan.id');
                            });
                        });
                });
            } else {
                $query = $query->where(function ($q) {
                    $q->where('feedback_content', 'null')
                        ->whereOr('feedback_content', '')
                        ->whereOr(function ($q2) {
                            $q2->whereNotExists(function ($q3) {
                                $q3->table('office_plan_feedbacks')
                                    ->where('office_plan_feedbacks.plan_id = office_plan.id');
                            });
                        });
                });
            }
        }

        if (!empty($startDate)) {
            $query = $query->where('start_time', '>=', $startDate);
        }

        if (!empty($endDate)) {
            $query = $query->where('end_time', '<=', $endDate);
        }

        // 获取数据
        $plans = $query->order('id DESC')->select();

        // 如果没有数据
        if ($plans->isEmpty()) {
            return $this->error('没有符合条件的数据', null, 404);
        }

        // 处理导出数据
        $exportData = [];

        foreach ($plans as $plan) {
            $planData = [
                'task_name' => $plan->task_name,
                'start_time' => $plan->start_time,
                'end_time' => $plan->end_time,
                'department_name' => $plan->department_name,
                'manager_name' => $plan->manager_name,
                'content' => $plan->content,
                'status_text' => $plan->status_text,
            ];

            // 获取任务项
            $tasks = OfficePlanTask::where('plan_id', $plan->id)
                ->where('status', OfficePlanTask::STATUS_ACTIVE)
                ->order('order_num', 'asc')
                ->select();

            if ($tasks->isEmpty() && !empty($plan->content)) {
                // 旧数据，只有一个整体的内容和反馈
                $planData['task_content'] = $plan->content;
                $planData['feedback_content'] = $plan->feedback_content ?: '';
                $planData['feedback_operator'] = $plan->feedback_operator ?: '';
                $planData['feedback_time'] = $plan->feedback_time ?: '';

                $exportData[] = $planData;
            } else {
                // 新数据，有多个任务项和反馈
                foreach ($tasks as $task) {
                    $feedback = OfficePlanFeedback::where('task_id', $task->id)->find();

                    $taskData = $planData;
                    $taskData['task_content'] = $task->content;
                    $taskData['feedback_content'] = $feedback ? $feedback->content : '';
                    $taskData['feedback_operator'] = $feedback ? $feedback->operator_name : '';
                    $taskData['feedback_time'] = $feedback ? $feedback->create_time : '';

                    $exportData[] = $taskData;
                }
            }
        }

        // 设置表头
        $headers = [
            '任务名称',
            '开始时间',
            '结束时间',
            '部门名称',
            '负责人',
            '计划描述',
            '状态',
            '任务内容',
            '反馈内容',
            '反馈人',
            '反馈时间'
        ];

        // 设置列字段
        $columns = [
            'task_name',
            'start_time',
            'end_time',
            'department_name',
            'manager_name',
            'content',
            'status_text',
            'task_content',
            'feedback_content',
            'feedback_operator',
            'feedback_time'
        ];

        // 导出Excel
        ExcelHandler::export($exportData, $headers, $columns, '科室计划数据_' . date('YmdHis'));
    }

    /**
     * 导入计划数据
     * 
     * @return \think\Response
     */
    public function import()
    {
        // 获取上传的文件
        $file = Request::file('file');
        if (!$file) {
            return $this->error('请选择要导入的文件');
        }

        // 验证文件类型
        $fileExt = $file->getOriginalExtension();
        if (!in_array($fileExt, ['xlsx', 'xls'])) {
            return $this->error('文件格式不正确，请上传Excel文件');
        }

        try {
            // 读取Excel文件
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getPathname());
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();

            // 移除表头
            array_shift($rows);

            // 开启事务
            Db::startTrans();

            $successCount = 0;
            foreach ($rows as $row) {
                if (empty($row[0])) continue;

                // 构建数据
                $data = [
                    'task_name' => $row[0],
                    'start_time' => $row[1],
                    'end_time' => $row[2],
                    'department_id' => $row[3],
                    'department_name' => $row[4],
                    'manager_id' => $row[5],
                    'manager_name' => $row[6],
                    'content' => $row[7],
                    'status' => OfficePlan::STATUS_ACTIVE
                ];

                // 验证数据
                try {
                    $this->validate->scene('add')->check($data);
                } catch (ValidateException $e) {
                    continue;
                }

                // 创建计划
                $plan = new OfficePlan();
                $plan->save($data);

                // 创建一个默认任务项
                if (!empty($data['content'])) {
                    $this->saveTasks($plan->id, [['content' => $data['content'], 'order_num' => 1]]);
                }

                $successCount++;
            }

            Db::commit();
            return $this->success(['count' => $successCount], '导入成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('导入失败：' . $e->getMessage());
        }
    }

    /**
     * 保存任务项
     * 
     * @param int $planId 计划ID
     * @param array $tasks 任务项数组
     */
    protected function saveTasks($planId, $tasks)
    {
        $orderNum = 1;
        foreach ($tasks as $task) {
            $taskModel = new OfficePlanTask([
                'plan_id' => $planId,
                'content' => $task['content'],
                'order_num' => $task['order_num'] ?? $orderNum,
                'status' => OfficePlanTask::STATUS_ACTIVE
            ]);
            $taskModel->save();
            $orderNum++;
        }
    }

    /**
     * 更新任务项
     * 
     * @param int $planId 计划ID
     * @param array $tasks 任务项数组
     */
    protected function updateTasks($planId, $tasks)
    {
        if (empty($tasks)) {
            return;
        }

        // 获取现有的任务项
        $existingTasks = OfficePlanTask::where('plan_id', $planId)
            ->where('status', OfficePlanTask::STATUS_ACTIVE)
            ->select();

        $existingTaskIds = [];
        foreach ($existingTasks as $task) {
            $existingTaskIds[$task->id] = $task;
        }

        // 处理任务项
        $orderNum = 1;
        $updatedTaskIds = [];

        foreach ($tasks as $task) {
            if (isset($task['id']) && !empty($task['id'])) {
                // 更新现有任务项
                if (isset($existingTaskIds[$task['id']])) {
                    $taskModel = $existingTaskIds[$task['id']];
                    $taskModel->content = $task['content'];
                    $taskModel->order_num = $task['order_num'] ?? $orderNum;
                    $taskModel->save();
                    $updatedTaskIds[] = $task['id'];
                }
            } else {
                // 添加新任务项
                $taskModel = new OfficePlanTask([
                    'plan_id' => $planId,
                    'content' => $task['content'],
                    'order_num' => $task['order_num'] ?? $orderNum,
                    'status' => OfficePlanTask::STATUS_ACTIVE
                ]);
                $taskModel->save();
                $updatedTaskIds[] = $taskModel->id;
            }
            $orderNum++;
        }

        // 将未更新的任务项标记为无效
        foreach ($existingTaskIds as $id => $task) {
            if (!in_array($id, $updatedTaskIds)) {
                $task->status = OfficePlanTask::STATUS_VOID;
                $task->save();
            }
        }
    }
}
