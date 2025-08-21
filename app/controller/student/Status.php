<?php

declare(strict_types=1);

namespace app\controller\student;

use app\BaseController;
use app\model\ClassModel as SchoolClass;
use app\model\StudentArchive;
use app\model\StudentStatus;
use app\model\StudentStatusHistory;
use app\validate\StudentStatus as StudentStatusValidate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Request;
use think\facade\Validate;

/**
 * 学籍管理控制器
 */
class Status extends BaseController
{
    /**
     * 验证器
     * @var StudentStatusValidate
     */
    protected $validate;

    /**
     * 初始化
     */
    protected function initialize()
    {
        parent::initialize();
        $this->validate = new StudentStatusValidate();
    }

    /**
     * 获取学籍信息列表
     *
     * @return \think\Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('pageNum', 1, 'intval');
        $pageSize = Request::param('pageSize', 10, 'intval');
        $studentName = Request::param('studentName', '', 'trim');
        $studentNumber = Request::param('studentNumber', '', 'trim');
        $classId = Request::param('classId', '', 'intval');
        $studentStatus = Request::param('studentStatus', '', 'intval');

        // 构建查询
        $query = StudentStatus::alias('s')
            ->leftJoin('student_archive a', 's.student_id = a.id')
            ->leftJoin('school_class c', 's.class_id = c.id')
            ->field('s.*, a.name as student_name, a.student_number as student_number_old, c.class_name');

        // 应用筛选条件
        if (!empty($studentName)) {
            $query = $query->where('a.name', 'like', "%{$studentName}%");
        }

        if (!empty($studentNumber)) {
            $query = $query->where('s.student_number', 'like', "%{$studentNumber}%");
        }

        if (!empty($classId)) {
            $query = $query->where('s.class_id', $classId);
        }

        if ($studentStatus !== '') {
            $query = $query->where('s.student_status', $studentStatus);
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $pageSize)
            ->order('s.id DESC')
            ->select()
            ->each(function ($item) {
                // 格式化日期
                $item['status_text'] = $item->status_text;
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
     * 获取学籍信息详情
     *
     * @param int $id 学籍ID
     * @return \think\Response
     */
    public function read($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询学籍详情
        $status = StudentStatus::alias('s')
            ->leftJoin('student_archive a', 's.student_id = a.id')
            ->leftJoin('school_class c', 's.class_id = c.id')
            ->field('s.*, a.name as student_name, c.class_name')
            ->where('s.id', $id)
            ->find();

        if (!$status) {
            return $this->error('学籍信息不存在', null, 404);
        }

        // 查询状态变更历史
        $history = StudentStatusHistory::alias('h')
            ->where('h.status_id', $id)
            ->order('h.id DESC')
            ->select()
            ->each(function ($item) {
                $item['old_status_text'] = $item->old_status_text;
                $item['new_status_text'] = $item->new_status_text;
                return $item;
            })
            ->toArray();

        // 返回数据
        $status['status_text'] = $status->status_text;
        $status['history'] = $history;

        // 转换为数组
        if ($status instanceof \think\Model) {
            $status = $status->toArray();
        }

        return $this->success($status);
    }

    /**
     * 添加学籍信息
     *
     * @return \think\Response
     */
    public function save()
    {
        // 获取请求参数
        $params = $this->getInputData('post');

        try {
            // 参数验证
            $this->validate->scene('add')->check($params);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查学生是否存在
        $student = StudentArchive::find($params['student_id']);
        if (!$student) {
            return $this->error('学生不存在');
        }

        // 检查班级是否存在
        $class = SchoolClass::find($params['class_id']);
        if (!$class) {
            return $this->error('班级不存在');
        }

        // 检查学籍号是否已存在
        $exists = StudentStatus::where('student_number', $params['student_number'])->find();
        if ($exists) {
            return $this->error('学籍号已存在');
        }

        // 检查学生是否已有学籍信息
        $studentExists = StudentStatus::where('student_id', $params['student_id'])->find();
        if ($studentExists) {
            return $this->error('该学生已有学籍信息');
        }

        // 开启事务
        Db::startTrans();
        try {
            // 创建学籍信息
            $status = new StudentStatus();
            $status->student_id = $params['student_id'];
            $status->student_number = $params['student_number'];
            $status->admission_date = $params['admission_date'];
            $status->major = $params['major'];
            $status->class_id = $params['class_id'];
            $status->origin_place = $params['origin_place'];
            $status->origin_school = $params['origin_school'];
            $status->student_status = $params['student_status'];
            $status->remark = $params['remark'] ?? '';

            // 如果是毕业状态，设置毕业相关信息
            if ($params['student_status'] == StudentStatus::STATUS_GRADUATED) {
                $status->graduation_date = $params['graduation_date'] ?? date('Y-m-d');
                $status->diploma_number = $params['diploma_number'] ?? '';
                $status->graduation_destination = $params['graduation_destination'] ?? '';
            }

            // 设置创建人
            $status->created_by = Request::param('operatorName', '系统');
            $status->updated_by = Request::param('operatorName', '系统');

            // 保存学籍信息
            $status->save();

            // 如果不是"在校"状态，创建状态变更历史
            if ($params['student_status'] != StudentStatus::STATUS_IN_SCHOOL) {
                $history = new StudentStatusHistory();
                $history->status_id = $status->id;
                $history->old_status = StudentStatus::STATUS_IN_SCHOOL;
                $history->new_status = $params['student_status'];
                $history->change_reason = $params['reason'] ?? '新建学籍';
                $history->change_time = date('Y-m-d H:i:s');
                $history->operator = Request::param('operatorName', '系统');
                $history->save();
            }

            // 提交事务
            Db::commit();
            return $this->success(['id' => $status->id], '新增学籍信息成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('新增学籍信息失败：' . $e->getMessage());
        }
    }

    /**
     * 更新学籍信息
     *
     * @return \think\Response
     */
    public function update()
    {
        // 获取请求参数
        $params = $this->getInputData('put');

        try {
            // 参数验证
            $this->validate->scene('update')->check($params);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询学籍信息
        $status = StudentStatus::find($params['id']);
        if (!$status) {
            return $this->error('学籍信息不存在', null, 404);
        }

        // 检查学籍号是否已存在（排除当前记录）
        if (!empty($params['student_number']) && $params['student_number'] !== $status->student_number) {
            $exists = StudentStatus::where('student_number', $params['student_number'])
                ->where('id', '<>', $params['id'])
                ->find();
            if ($exists) {
                return $this->error('学籍号已存在');
            }
        }

        // 如果更新班级，检查班级是否存在
        if (!empty($params['class_id']) && $params['class_id'] != $status->class_id) {
            $class = SchoolClass::where('id', $params['class_id'])->find();
            if (!$class) {
                return $this->error('班级不存在');
            }
        }

        // 更新学籍信息
        if (!empty($params['student_number'])) {
            $status->student_number = $params['student_number'];
        }
        if (!empty($params['admission_date'])) {
            $status->admission_date = $params['admission_date'];
        }
        if (!empty($params['major'])) {
            $status->major = $params['major'];
        }
        if (!empty($params['class_id'])) {
            $status->class_id = $params['class_id'];
        }
        if (isset($params['origin_place'])) {
            $status->origin_place = $params['origin_place'];
        }
        if (isset($params['origin_school'])) {
            $status->origin_school = $params['origin_school'];
        }
        if (isset($params['graduation_date'])) {
            $status->graduation_date = $params['graduation_date'];
        }
        if (isset($params['diploma_number'])) {
            $status->diploma_number = $params['diploma_number'];
        }
        if (isset($params['graduation_destination'])) {
            $status->graduation_destination = $params['graduation_destination'];
        }
        if (isset($params['remark'])) {
            $status->remark = $params['remark'];
        }
        if (isset($params['student_status'])) {
            $status->student_status = $params['student_status'];
        }

        // 设置更新人
        $status->updated_by = Request::param('operatorName', '系统');

        // 保存更新
        $result = $status->save();

        if ($result) {
            return $this->success(null, '更新成功');
        } else {
            return $this->error('更新失败', null, 500);
        }
    }

    /**
     * 删除学籍信息
     *
     * @param int $id 学籍ID
     * @return \think\Response
     */
    public function delete($id)
    {
        // 参数验证
        if (empty($id) || !is_numeric($id)) {
            return $this->error('ID不能为空');
        }

        // 查询学籍信息
        $status = StudentStatus::find($id);
        if (!$status) {
            return $this->error('学籍信息不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 删除状态变更历史
            StudentStatusHistory::where('status_id', $id)->delete();

            // 删除学籍信息
            $status->delete();

            // 提交事务
            Db::commit();

            return $this->success(null, '删除成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            return $this->error('删除失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 批量删除学籍信息
     *
     * @return \think\Response
     */
    public function batchDelete()
    {
        // 获取请求参数
        $params = $this->getInputData('delete');

        try {
            // 参数验证
            $this->validate->scene('batch_delete')->check($params);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        $ids = $params['ids'];

        // 开启事务
        Db::startTrans();
        try {
            // 删除状态变更历史
            StudentStatusHistory::where('status_id', 'in', $ids)->delete();

            // 删除学籍信息
            StudentStatus::destroy($ids);

            // 提交事务
            Db::commit();

            return $this->success(null, '批量删除成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            return $this->error('批量删除失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 批量更新学籍信息
     *
     * @return \think\Response
     */
    public function batchUpdate()
    {
        // 获取请求参数
        $params = $this->getInputData('put');

        try {
            // 参数验证
            $this->validate->scene('batch_update')->check($params);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        $ids = $params['ids'];
        $updateData = $params['update_data'];

        // 检查更新字段是否合法
        $allowFields = ['major', 'class_id', 'origin_place', 'origin_school', 'remark'];
        $updateFields = [];

        foreach ($updateData as $key => $value) {
            if (in_array($key, $allowFields)) {
                $updateFields[$key] = $value;
            }
        }

        if (empty($updateFields)) {
            return $this->error('没有有效的更新字段');
        }

        // 如果更新班级，检查班级是否存在
        if (isset($updateFields['class_id'])) {
            $class = SchoolClass::where('id', $updateFields['class_id'])->find();
            if (!$class) {
                return $this->error('班级不存在');
            }
        }

        // 设置更新人
        $updateFields['updated_by'] = Request::param('operatorName', '系统');
        $updateFields['updated_at'] = date('Y-m-d H:i:s');

        try {
            // 批量更新
            $result = StudentStatus::whereIn('id', $ids)->update($updateFields);

            return $this->success(['affected' => $result], '批量更新成功，共更新' . $result . '条记录');
        } catch (\Exception $e) {
            return $this->error('批量更新失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 批量更新学籍状态
     *
     * @return \think\Response
     */
    public function batchUpdateStatus()
    {
        // 获取请求参数
        $params = $this->getInputData('put');

        try {
            // 参数验证
            $this->validate->scene('batch_update_status')->check($params);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        $ids = $params['ids'];
        $newStatus = $params['status'];
        $reason = $params['reason'];
        $relatedDate = $params['related_date'];
        $currentUser = Request::param('operatorName', '系统');

        // 开启事务
        Db::startTrans();
        try {
            // 查询要更新的记录
            $statusList = StudentStatus::whereIn('id', $ids)->select();

            if ($statusList->isEmpty()) {
                // 回滚事务
                Db::rollback();
                return $this->error('没有找到符合条件的记录', null, 404);
            }

            $updateCount = 0;
            $historyList = [];

            foreach ($statusList as $status) {
                // 如果状态没有变化，跳过
                if ($status->student_status == $newStatus) {
                    continue;
                }

                $oldStatus = $status->student_status;

                // 更新学籍状态
                $status->student_status = $newStatus;
                $status->updated_by = $currentUser;

                // 如果是毕业状态，设置毕业日期
                if ($newStatus == StudentStatus::STATUS_GRADUATED) {
                    $status->graduation_date = $relatedDate;
                }

                if ($status->save()) {
                    $updateCount++;

                    // 创建状态变更历史
                    $history = new StudentStatusHistory();
                    $history->status_id = $status->id;
                    $history->student_id = $status->student_id;
                    $history->old_status = $oldStatus;
                    $history->new_status = $newStatus;
                    $history->change_date = $relatedDate;
                    $history->reason = $reason;
                    $history->created_by = $currentUser;
                    $historyList[] = $history->toArray();
                }
            }

            // 批量插入状态变更历史
            if (!empty($historyList)) {
                (new StudentStatusHistory())->saveAll($historyList);
            }

            // 提交事务
            Db::commit();

            return $this->success(['affected' => $updateCount], '状态更新成功，共更新' . $updateCount . '条记录');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            return $this->error('状态更新失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 导出学籍信息
     *
     * @return \think\Response
     */
    public function export()
    {
        // 获取请求参数
        $studentName = Request::param('studentName', '', 'trim');
        $studentNumber = Request::param('studentNumber', '', 'trim');
        $classId = Request::param('classId', '', 'intval');
        $studentStatus = Request::param('studentStatus', '', 'intval');

        // 构建查询
        $query = StudentStatus::alias('s')
            ->leftJoin('student_archive a', 's.student_id = a.id')
            ->leftJoin('school_class c', 's.class_id = c.id')
            ->field('s.*, a.name as student_name, a.student_number as student_number_old, c.class_name');

        // 应用筛选条件
        if (!empty($studentName)) {
            $query = $query->where('a.name', 'like', "%{$studentName}%");
        }

        if (!empty($studentNumber)) {
            $query = $query->where('s.student_number', 'like', "%{$studentNumber}%");
        }

        if (!empty($classId)) {
            $query = $query->where('s.class_id', $classId);
        }

        if ($studentStatus !== '') {
            $query = $query->where('s.student_status', $studentStatus);
        }

        // 获取数据
        $list = $query->order('s.id DESC')->select();

        if ($list->isEmpty()) {
            return $this->error('没有找到符合条件的数据', null, 404);
        }

        try {
            // 创建Spreadsheet对象
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            // 设置表头
            $sheet->setCellValue('A1', '序号');
            $sheet->setCellValue('B1', '学生姓名');
            $sheet->setCellValue('C1', '学籍号');
            $sheet->setCellValue('D1', '专业');
            $sheet->setCellValue('E1', '班级');
            $sheet->setCellValue('F1', '入学时间');
            $sheet->setCellValue('G1', '生源地');
            $sheet->setCellValue('H1', '生源学校');
            $sheet->setCellValue('I1', '学籍状态');
            $sheet->setCellValue('J1', '毕业时间');
            $sheet->setCellValue('K1', '毕业证书编号');
            $sheet->setCellValue('L1', '毕业去向');
            $sheet->setCellValue('M1', '备注');

            // 填充数据
            $row = 2;
            foreach ($list as $key => $item) {
                $sheet->setCellValue('A' . $row, $key + 1);
                $sheet->setCellValue('B' . $row, $item['student_name']);
                $sheet->setCellValue('C' . $row, $item['student_number']);
                $sheet->setCellValue('D' . $row, $item['major']);
                $sheet->setCellValue('E' . $row, $item['class_name']);
                $sheet->setCellValue('F' . $row, $item['admission_date']);
                $sheet->setCellValue('G' . $row, $item['origin_place']);
                $sheet->setCellValue('H' . $row, $item['origin_school']);
                $sheet->setCellValue('I' . $row, $item->status_text);
                $sheet->setCellValue('J' . $row, $item['graduation_date'] ?? '');
                $sheet->setCellValue('K' . $row, $item['diploma_number'] ?? '');
                $sheet->setCellValue('L' . $row, $item['graduation_destination'] ?? '');
                $sheet->setCellValue('M' . $row, $item['remark'] ?? '');
                $row++;
            }

            // 调整列宽
            foreach (range('A', 'M') as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }

            // 设置文件名
            $filename = '学籍信息表-' . date('YmdHis') . '.xlsx';

            // 创建Writer对象
            $writer = new Xlsx($spreadsheet);

            // 设置响应头
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '"');
            header('Cache-Control: max-age=0');

            // 输出文件
            $writer->save('php://output');
            exit;
        } catch (\Exception $e) {
            return $this->error('导出失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 获取班级列表（用于下拉选择）
     *
     * @return \think\Response
     */
    public function getClassList()
    {
        $list = SchoolClass::field('id, class_name as name')
            ->order('id ASC')
            ->select();

        return $this->success($list);
    }

    /**
     * 获取学生档案简要信息列表（用于关联选择）
     *
     * @return \think\Response
     */
    public function getStudentBriefList()
    {
        // 获取请求参数
        $keyword = Request::param('keyword', '', 'trim');
        $pageSize = Request::param('pageSize', 10, 'intval');
        $page = Request::param('pageNum', 1, 'intval');

        // 构建查询
        $query = StudentArchive::alias('s')
            ->leftJoin('student_status ss', 's.id = ss.student_id')
            ->field('s.id, s.name, s.student_number')
            ->where('ss.id', 'null') // 只查询没有学籍信息的学生
            ->orderRaw('CONVERT(s.student_number, SIGNED) ASC'); // 按学号数字大小排序

        if (!empty($keyword)) {
            $query = $query->where(function ($q) use ($keyword) {
                $q->where('s.name', 'like', "%{$keyword}%")
                    ->whereOr('s.student_number', 'like', "%{$keyword}%");
            });
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $pageSize)->select();

        // 返回结果
        return $this->success([
            'total' => $total,
            'list' => $list
        ]);
    }

    /**
     * 将驼峰命名转换为下划线命名
     *
     * @param string $value
     * @return string
     */
    protected function convertToCamelCase($value)
    {
        $pattern = '/[A-Z]/';
        $replacement = function ($matches) {
            return '_' . strtolower($matches[0]);
        };

        return preg_replace_callback($pattern, $replacement, $value);
    }

    /**
     * 获取学籍状态变更历史记录
     * 
     * @param int $statusId 学籍ID
     * @return \think\Response
     */
    public function getStatusHistory($statusId)
    {
        // 参数验证
        if (empty($statusId) || !is_numeric($statusId)) {
            return $this->error('学籍ID不能为空');
        }

        // 查询状态变更历史
        $history = StudentStatusHistory::alias('h')
            ->leftJoin('student_status s', 'h.status_id = s.id')
            ->leftJoin('student_archive a', 's.student_id = a.id')
            ->field('h.*, a.name as student_name')
            ->where('h.status_id', $statusId)
            ->order('h.created_at DESC')
            ->select()
            ->each(function ($item) {
                $item['old_status_text'] = $item->old_status_text;
                $item['new_status_text'] = $item->new_status_text;
                return $item;
            })
            ->toArray();

        // 返回结果
        return $this->success($history);
    }
}
