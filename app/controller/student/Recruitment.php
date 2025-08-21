<?php

declare(strict_types=1);

namespace app\controller\student;

use app\BaseController;
use app\model\ClassModel as SchoolClass;
use app\model\StudentRecruitment;
use app\validate\StudentRecruitment as StudentRecruitmentValidate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Request;

/**
 * 校园招生控制器
 */
class Recruitment extends BaseController
{
    /**
     * 招生学生验证器
     * @var StudentRecruitmentValidate
     */
    protected $validate;

    /**
     * 构造函数
     */
    public function initialize()
    {
        parent::initialize();
        $this->validate = new StudentRecruitmentValidate();
    }

    /**
     * 获取学生列表
     * 
     * @return \think\Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('pageNum', Request::param('page', 1, 'intval'), 'intval');
        $pageSize = Request::param('pageSize', 10, 'intval');
        $name = Request::param('name', '', 'trim');
        $idNumber = Request::param('idNumber', '', 'trim');
        $studentStatus = Request::param('studentStatus', '', 'intval');
        $paymentStatus = Request::param('paymentStatus', '', 'intval');
        $financeConfirm = Request::param('financeConfirm', '', 'intval');
        $confirmSignature = Request::param('confirmSignature', '', 'trim');
        $recruiter = Request::param('recruiter', '', 'trim');
        $multiRoleFilter = Request::param('multiRoleFilter', false, 'boolval');
        $recruitTimeStart = Request::param('recruitTimeStart', '', 'trim');
        $recruitTimeEnd = Request::param('recruitTimeEnd', '', 'trim');
        $admissionTicket = Request::param('admissionTicket', '', 'trim');
        $intermediateExam = Request::param('intermediateExam', '', 'trim');
        $registrationDirection = Request::param('registrationDirection', '', 'trim');
        $graduationType = Request::param('graduationType', '', 'trim');

        // 构建查询
        $query = StudentRecruitment::alias('s')
            ->leftJoin('class c', 's.class_id = c.id')
            ->leftJoin('sys_user u', 's.finance_confirm_user_id = u.id')
            ->field('s.*, c.name as class_name, u.realname as finance_confirm_user_name');

        // 应用筛选条件
        if (!empty($name)) {
            $query = $query->where('s.name', 'like', "%{$name}%");
        }

        if (!empty($idNumber)) {
            $query = $query->where('s.id_number', 'like', "%{$idNumber}%");
        }

        if ($studentStatus !== '') {
            $query = $query->where('s.student_status', $studentStatus);
        }

        if ($paymentStatus !== '') {
            $query = $query->where('s.payment_status', $paymentStatus);
        }

        if ($financeConfirm !== '') {
            $query = $query->where('s.finance_confirm', $financeConfirm);
        }

        // 处理confirmSignature和recruiter的OR查询
        if ((!empty($confirmSignature) && !empty($recruiter)) || $multiRoleFilter === true) {
            $query = $query->where(function ($q) use ($confirmSignature, $recruiter) {
                if (!empty($confirmSignature)) {
                    $q = $q->whereOr('s.confirm_signature', 'like', "%{$confirmSignature}%");
                }
                if (!empty($recruiter)) {
                    $q = $q->whereOr('s.recruiter', 'like', "%{$recruiter}%");
                }
                return $q;
            });
        } else {
            // 单独处理各自的条件
            if (!empty($confirmSignature)) {
                $query = $query->where('s.confirm_signature', 'like', "%{$confirmSignature}%");
            }

            if (!empty($recruiter)) {
                $query = $query->where('s.recruiter', 'like', "%{$recruiter}%");
            }
        }

        // 添加招生时间范围查询
        if (!empty($recruitTimeStart)) {
            $query = $query->where('s.recruit_time', '>=', $recruitTimeStart);
        }

        if (!empty($recruitTimeEnd)) {
            $query = $query->where('s.recruit_time', '<=', $recruitTimeEnd);
        }

        // 添加新增字段筛选条件
        if (!empty($admissionTicket)) {
            $query = $query->where('s.admission_ticket', 'like', "%{$admissionTicket}%");
        }

        if (!empty($intermediateExam)) {
            $query = $query->where('s.intermediate_exam', 'like', "%{$intermediateExam}%");
        }

        if (!empty($registrationDirection)) {
            $query = $query->where('s.registration_direction', 'like', "%{$registrationDirection}%");
        }

        if (!empty($graduationType)) {
            $query = $query->where('s.graduation_type', 'like', "%{$graduationType}%");
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $pageSize)
            ->order('s.id DESC')
            ->select()
            ->each(function ($item) {
                $item['gender_text'] = $item->gender_text;
                $item['payment_status_text'] = $item->payment_status_text;
                $item['finance_confirm_text'] = $item->finance_confirm_text;
                $item['student_status_text'] = $item->student_status_text;
                return $item;
            })
            ->toArray(); // 确保转换为普通数组

        // 返回结果
        return $this->success([
            'list' => $list,
            'total' => $total
        ]);
    }

    /**
     * 获取学生详情
     * 
     * @param int $id 学生ID
     * @return \think\Response
     */
    public function read($id)
    {
        // 查询学生详情
        $student = StudentRecruitment::alias('s')
            ->leftJoin('school_class c', 's.class_id = c.id')
            ->leftJoin('sys_user u', 's.finance_confirm_user_id = u.id')
            ->field('s.*, c.class_name, u.realname as finance_confirm_user_name')
            ->where('s.id', $id)
            ->find();

        if (!$student) {
            return $this->error('学生不存在', null, 404);
        }

        $student['gender_text'] = $student->gender_text;
        $student['payment_status_text'] = $student->payment_status_text;
        $student['finance_confirm_text'] = $student->finance_confirm_text;
        $student['student_status_text'] = $student->student_status_text;

        // 转换为数组
        if ($student instanceof \think\Model) {
            $student = $student->toArray();
        }

        return $this->success($student);
    }

    /**
     * 新增学生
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

        // 手动检查身份证号是否已存在
        if (!empty($data['id_number'])) {
            $existingIdNumber = StudentRecruitment::where('id_number', $data['id_number'])->find();
            if ($existingIdNumber) {
                return $this->error('身份证号已存在，请检查后重试');
            }
        }

        try {
            // 创建学生
            $student = new StudentRecruitment();
            $student->save($data);

            return $this->success(null, '添加成功');
        } catch (\Exception $e) {
            // 处理数据库唯一约束异常
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                if (strpos($e->getMessage(), 'idx_id_number') !== false) {
                    return $this->error('身份证号已存在，请检查后重试');
                }
            }

            return $this->error('添加失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新学生信息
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

        // 查询学生是否存在
        $student = StudentRecruitment::find($data['id']);
        if (!$student) {
            return $this->error('学生不存在', null, 404);
        }

        // 手动检查身份证号是否已被其他记录使用
        if (!empty($data['id_number']) && $data['id_number'] !== $student->id_number) {
            $existingIdNumber = StudentRecruitment::where('id_number', $data['id_number'])
                ->where('id', '<>', $data['id'])
                ->find();
            if ($existingIdNumber) {
                return $this->error('身份证号已存在，请检查后重试');
            }
        }

        try {
            // 更新学生信息
            $student->save($data);

            return $this->success(null, '更新成功');
        } catch (\Exception $e) {
            // 处理数据库唯一约束异常
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                if (strpos($e->getMessage(), 'idx_id_number') !== false) {
                    return $this->error('身份证号已存在，请检查后重试');
                }
            }

            return $this->error('更新失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 删除学生
     * 
     * @param int $id 学生ID
     * @return Response
     */
    public function delete($id)
    {
        // 查询学生是否存在
        $student = StudentRecruitment::find($id);
        if (!$student) {
            return $this->error('学生不存在', null, 404);
        }

        // 保存学生关键信息用于返回
        $studentInfo = [
            'id' => $student->id,
            'name' => $student->name,
            'id_number' => $student->id_number,
            'gender_text' => $student->gender_text,
            'student_status_text' => $student->student_status_text
        ];

        // 删除学生
        $student->delete();

        return $this->success([
            'deleted_info' => $studentInfo
        ], '删除成功');
    }

    /**
     * 批量删除学生
     * 
     * @return Response
     */
    public function batchDelete()
    {
        // 获取请求参数
        $data = ['ids' => Request::param('ids/a')];

        try {
            // 验证数据
            $this->validate->scene('batch_delete')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询即将删除的学生信息
        $students = StudentRecruitment::whereIn('id', $data['ids'])
            ->field('id, name, id_number, gender, student_status')
            ->select();

        if ($students->isEmpty()) {
            return $this->error('未找到要删除的学生', null, 404);
        }

        // 保存学生关键信息用于返回
        $deletedList = [];
        foreach ($students as $student) {
            $deletedList[] = [
                'id' => $student->id,
                'name' => $student->name,
                'id_number' => $student->id_number,
                'gender_text' => $student->gender_text,
                'student_status_text' => $student->student_status_text
            ];
        }

        // 批量删除学生
        StudentRecruitment::destroy($data['ids']);

        return $this->success([
            'deleted_count' => count($deletedList),
            'deleted_list' => $deletedList
        ], '批量删除成功');
    }

    /**
     * 更新学生缴费状态
     * 
     * @return \think\Response
     */
    public function updatePaymentStatus()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('put');

        try {
            // 验证数据
            $this->validate->scene('payment_status')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新缴费状态
            $updateData = [
                'payment_status' => $data['payment_status']
            ];

            // 如果已缴费，更新缴费金额
            if ($data['payment_status'] == StudentRecruitment::PAYMENT_STATUS_PAID) {
                $updateData['payment_amount'] = $data['payment_amount'];
            }

            // 如果需要更新学生状态
            if (!empty($data['update_student_status']) && $data['update_student_status']) {
                $updateData['student_status'] = StudentRecruitment::STUDENT_STATUS_PAYMENT_PENDING;
            }

            // 批量更新学生
            StudentRecruitment::whereIn('id', $data['ids'])->update($updateData);

            Db::commit();
            return $this->success(null, '更新缴费状态成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('更新缴费状态失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 批量更新财务收费确认状态
     * 
     * @return Response
     */
    public function updateFinanceConfirm()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('put');

        try {
            // 验证数据
            $this->validate->scene('finance_confirm')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查选中的学生是否都已缴费
        $unpaidCount = StudentRecruitment::whereIn('id', $data['ids'])
            ->where('payment_status', StudentRecruitment::PAYMENT_STATUS_UNPAID)
            ->count();

        if ($unpaidCount > 0) {
            return $this->error('只能对已缴费的学生进行财务收费确认');
        }

        // 检查学生当前的确认状态是否与要设置的状态相同
        $currentStatus = $data['finance_confirm'] == StudentRecruitment::FINANCE_CONFIRM_YES ?
            StudentRecruitment::FINANCE_CONFIRM_YES :
            StudentRecruitment::FINANCE_CONFIRM_NO;

        $wrongStatusCount = StudentRecruitment::whereIn('id', $data['ids'])
            ->where('finance_confirm', $currentStatus)
            ->count();

        if ($wrongStatusCount > 0) {
            $statusText = $currentStatus == StudentRecruitment::FINANCE_CONFIRM_YES ? '已确认' : '未确认';
            return $this->error("选中的学生中有{$wrongStatusCount}个状态已经是{$statusText}，不能重复操作");
        }

        // 开启事务
        Db::startTrans();
        try {
            // 准备更新数据
            $updateData = [
                'finance_confirm' => $data['finance_confirm']
            ];

            // 如果是确认操作，记录确认人和确认时间
            if ($data['finance_confirm'] == StudentRecruitment::FINANCE_CONFIRM_YES) {
                // 获取当前登录用户ID
                $userId = request()->userInfo['uid'] ?? 0;

                $updateData['finance_confirm_user_id'] = $userId;
                $updateData['finance_confirm_time'] = date('Y-m-d H:i:s');
            } else {
                // 取消确认时，清空确认人和确认时间
                $updateData['finance_confirm_user_id'] = null;
                $updateData['finance_confirm_time'] = null;
            }

            // 批量更新财务确认状态
            StudentRecruitment::whereIn('id', $data['ids'])->update($updateData);

            // 提交事务
            Db::commit();

            $message = $data['finance_confirm'] == StudentRecruitment::FINANCE_CONFIRM_YES ?
                '财务收费确认成功' : '取消财务收费确认成功';
            return $this->success(null, $message);
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            return $this->error('财务收费确认状态更新失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 分配班级
     * 
     * @return \think\Response
     */
    public function assignClass()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('put');

        try {
            // 验证数据
            $this->validate->scene('assign_class')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询班级是否存在
        $class = SchoolClass::find($data['class_id']);
        if (!$class) {
            return $this->error('班级不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新班级
            $updateData = [
                'class_id' => $data['class_id']
            ];

            // 如果需要更新学生状态
            if (!empty($data['update_student_status']) && $data['update_student_status']) {
                $updateData['student_status'] = StudentRecruitment::STUDENT_STATUS_FORMAL;
            }

            // 批量更新学生
            StudentRecruitment::whereIn('id', $data['ids'])->update($updateData);

            // 更新班级学生数量
            $studentCount = StudentRecruitment::where('class_id', $data['class_id'])->count();
            $class->student_count = $studentCount;
            $class->save();

            Db::commit();
            return $this->success(null, '分配班级成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('分配班级失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 登记入校意愿
     * 
     * @return \think\Response
     */
    public function registerIntention()
    {
        // 获取请求参数并自动转换字段名
        $data = $this->getInputData('put');

        try {
            // 验证数据
            $this->validate->scene('register_intention')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 批量更新学生状态
        StudentRecruitment::whereIn('id', $data['ids'])->update([
            'student_status' => $data['student_status']
        ]);

        return $this->success(null, '入校意愿登记成功');
    }

    /**
     * 导出学生数据
     * 
     * @return \think\Response
     */
    public function export()
    {
        // 获取请求参数
        $name = Request::param('name', '', 'trim');
        $idNumber = Request::param('idNumber', '', 'trim');
        $studentStatus = Request::param('studentStatus', '', 'intval');
        $paymentStatus = Request::param('paymentStatus', '', 'intval');
        $financeConfirm = Request::param('financeConfirm', '', 'intval');
        $recruitTimeStart = Request::param('recruitTimeStart', '', 'trim');
        $recruitTimeEnd = Request::param('recruitTimeEnd', '', 'trim');
        $admissionTicket = Request::param('admissionTicket', '', 'trim');
        $intermediateExam = Request::param('intermediateExam', '', 'trim');
        $registrationDirection = Request::param('registrationDirection', '', 'trim');
        $graduationType = Request::param('graduationType', '', 'trim');

        // 构建查询
        $query = StudentRecruitment::alias('s')
            ->leftJoin('class c', 's.class_id = c.id')
            ->leftJoin('sys_user u', 's.finance_confirm_user_id = u.id')
            ->field('s.*, c.name as class_name, u.realname as finance_confirm_user_name');

        // 应用筛选条件
        if (!empty($name)) {
            $query = $query->where('s.name', 'like', "%{$name}%");
        }

        if (!empty($idNumber)) {
            $query = $query->where('s.id_number', 'like', "%{$idNumber}%");
        }

        if ($studentStatus !== '') {
            $query = $query->where('s.student_status', $studentStatus);
        }

        if ($paymentStatus !== '') {
            $query = $query->where('s.payment_status', $paymentStatus);
        }

        if ($financeConfirm !== '') {
            $query = $query->where('s.finance_confirm', $financeConfirm);
        }

        // 添加招生时间范围查询
        if (!empty($recruitTimeStart)) {
            $query = $query->where('s.recruit_time', '>=', $recruitTimeStart);
        }

        if (!empty($recruitTimeEnd)) {
            $query = $query->where('s.recruit_time', '<=', $recruitTimeEnd);
        }

        // 添加新增字段筛选条件
        if (!empty($admissionTicket)) {
            $query = $query->where('s.admission_ticket', 'like', "%{$admissionTicket}%");
        }

        if (!empty($intermediateExam)) {
            $query = $query->where('s.intermediate_exam', 'like', "%{$intermediateExam}%");
        }

        if (!empty($registrationDirection)) {
            $query = $query->where('s.registration_direction', 'like', "%{$registrationDirection}%");
        }

        if (!empty($graduationType)) {
            $query = $query->where('s.graduation_type', 'like', "%{$graduationType}%");
        }

        // 获取学生数据
        $list = $query->limit(5000)->select();

        // 如果没有数据
        if ($list->isEmpty()) {
            return $this->error('没有符合条件的数据', null, 404);
        }

        // 处理数据，转换为可导出的格式
        $exportData = [];
        foreach ($list as $item) {
            $exportData[] = [
                'name' => $item['name'],
                'gender_text' => $item->gender_text,
                'birth_date' => $item['birth_date'],
                'id_number' => $item['id_number'],
                'contact_phone' => $item['contact_phone'],
                'major' => $item['major'],
                'graduate_school' => $item['graduate_school'],
                'class_name' => $item['class_name'] ?? '',
                'payment_status_text' => $item->payment_status_text,
                'finance_confirm_text' => $item->finance_confirm_text,
                'finance_confirm_user_name' => $item['finance_confirm_user_name'] ?? '',
                'finance_confirm_time' => $item['finance_confirm_time'] ?? '',
                'payment_amount' => $item['payment_amount'],
                'payment_method' => $item['payment_method'],
                'student_status_text' => $item->student_status_text,
                'guardian_name' => $item['guardian_name'],
                'guardian_phone' => $item['guardian_phone'],
                'recruiter' => $item['recruiter'],
                'recruit_time' => $item['recruit_time'],
                'confirm_signature' => $item['confirm_signature'],
                'remark' => $item['remark'],
                'admission_ticket' => $item['admission_ticket'] ?? '',
                'intermediate_exam' => $item['intermediate_exam'] ?? '',
                'registration_direction' => $item['registration_direction'] ?? '',
                'Volunteer2' => $item['Volunteer2'] ?? '',
                'Volunteer3' => $item['Volunteer3'] ?? '',
                'id_number_jh' => $item['id_number_jh'] ?? '',
                'graduation_type' => $item['graduation_type'] ?? '',
            ];
        }

        // 定义表头和列
        $headers = [
            '姓名',
            '性别',
            '出生日期',
            '身份证号',
            '学生联系方式',
            '专业',
            '毕业院校',
            '班级',
            '缴费状态',
            '财务确认状态',
            '财务确认人',
            '财务确认时间',
            '缴费金额',
            '收费方式',
            '学生状态',
            '监护人姓名',
            '监护人电话',
            '招生负责人',
            '招生时间',
            '负责确认签字',
            '备注',
            '准考证号',
            '中考成绩',
            '报名方向',
            '志愿2',
            '志愿3',
            '监护人身份证',
            '毕业类型'
        ];

        $columns = [
            'name',
            'gender_text',
            'birth_date',
            'id_number',
            'contact_phone',
            'major',
            'graduate_school',
            'class_name',
            'payment_status_text',
            'finance_confirm_text',
            'finance_confirm_user_name',
            'finance_confirm_time',
            'payment_amount',
            'payment_method',
            'student_status_text',
            'guardian_name',
            'guardian_phone',
            'recruiter',
            'recruit_time',
            'confirm_signature',
            'remark',
            'admission_ticket',
            'intermediate_exam',
            'registration_direction',
            'Volunteer2',
            'Volunteer3',
            'id_number_jh',
            'graduation_type'
        ];

        // 使用ExcelHandler导出Excel并返回响应对象
        return \app\common\ExcelHandler::exportAsResponse(
            $exportData,
            $headers,
            $columns,
            '校园招生学生数据_' . date('YmdHis')
        );
    }
}
