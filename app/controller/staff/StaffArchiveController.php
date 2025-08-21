<?php

declare(strict_types=1);

namespace app\controller\staff;

use app\BaseController;
use app\model\Department;
use app\model\StaffArchive;
use app\validate\StaffArchiveValidate;
use app\service\OssService;
use think\exception\ValidateException;
use think\facade\Request;
use think\facade\Db;
use think\Response;
use think\facade\Validate;

/**
 * 教职工档案控制器
 */
class StaffArchiveController extends BaseController
{
    /**
     * 获取教职工档案列表
     *
     * @return Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('page/d', 1);
        $pageSize = Request::param('pageSize/d', 10000);
        $name = Request::param('name/s', '');
        $departmentId = Request::param('departmentId/d', null);
        $position = Request::param('position/s', '');
        $isHeadTeacher = Request::has('isHeadTeacher') ? (bool)Request::param('isHeadTeacher/d', null) : null;
        $status = Request::param('status/d', null);
        $staffType = Request::param('staffType/d', null);
        $attendanceStatus = Request::param('attendanceStatus/d', null);
        $phone = Request::param('phone/s', '');

        // 构建查询
        $query = StaffArchive::alias('s')
            ->leftJoin('department d', 's.department_id = d.id')
            ->field('s.*, d.name as department_name');

        // 应用筛选条件
        if (!empty($name)) {
            $query->where('s.name', 'like', "%{$name}%");
        }
        if ($departmentId !== null) {
            $query->where('s.department_id', $departmentId);
        }
        if (!empty($position)) {
            $query->where('s.position', 'like', "%{$position}%");
        }
        if ($isHeadTeacher !== null) {
            $query->where('s.is_head_teacher', $isHeadTeacher);
        }
        if ($status !== null) {
            $query->where('s.status', $status);
        }
        if ($staffType !== null) {
            $query->where('s.staff_type', $staffType);
        }
        if ($attendanceStatus !== null) {
            $query->where('s.attendance_status', $attendanceStatus);
        }
        if (!empty($phone)) {
            $query->where('s.phone', 'like', "%{$phone}%");
        }

        // 执行分页查询
        $list = $query->order('s.id', 'desc')
            ->paginate([
                'list_rows' => $pageSize,
                'page' => $page,
            ])
            ->toArray();

        // 处理数据，添加状态文本
        foreach ($list['data'] as &$item) {
            // 添加考勤状态文本
            $item['attendance_status_text'] = isset($item['attendance_status']) ?
                StaffArchive::$attendanceStatusTextMap[$item['attendance_status']] ?? '未知' : '未知';

            // 添加其他状态文本（如果前端需要）
            $item['status_text'] = isset($item['status']) ?
                StaffArchive::$statusTextMap[$item['status']] ?? '未知' : '未知';

            $item['staff_type_text'] = isset($item['staff_type']) ?
                StaffArchive::$staffTypeTextMap[$item['staff_type']] ?? '未知' : '未知';

            $item['gender_text'] = isset($item['gender']) ?
                StaffArchive::$genderTextMap[$item['gender']] ?? '未知' : '未知';
        }

        // 返回结果
        return $this->success([
            'list' => $list['data'],
            'total' => $list['total']
        ]);
    }

    /**
     * 获取教职工档案详情
     *
     * @param int $id 教职工ID
     * @return Response
     */
    public function read($id)
    {
        // 查询教职工档案
        $staff = StaffArchive::alias('s')
            ->leftJoin('department d', 's.department_id = d.id')
            ->field('s.*, d.name as department_name')
            ->where('s.id', $id)
            ->find();

        if (!$staff) {
            return $this->error('教职工档案不存在', null, 404);
        }

        // 添加状态文本
        $staff['attendance_status_text'] = isset($staff['attendance_status']) ?
            StaffArchive::$attendanceStatusTextMap[$staff['attendance_status']] ?? '未知' : '未知';

        // 添加其他状态文本（如果前端需要）
        if (!isset($staff['status_text']) && isset($staff['status'])) {
            $staff['status_text'] = StaffArchive::$statusTextMap[$staff['status']] ?? '未知';
        }

        if (!isset($staff['staff_type_text']) && isset($staff['staff_type'])) {
            $staff['staff_type_text'] = StaffArchive::$staffTypeTextMap[$staff['staff_type']] ?? '未知';
        }

        if (!isset($staff['gender_text']) && isset($staff['gender'])) {
            $staff['gender_text'] = StaffArchive::$genderTextMap[$staff['gender']] ?? '未知';
        }

        // 返回结果
        return $this->success($staff);
    }

    /**
     * 添加教职工档案
     *
     * @return Response
     */
    public function save()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        // 处理日期字段，将空字符串转为null
        $this->processDateFields($data);

        // 处理证书图片上传
        $certFile = Request::file('teacher_certificate');
        if ($certFile) {
            $uploadResult = $this->uploadToOss($certFile, 'staff_cert');
            if (!$uploadResult['success']) {
                return $this->error('证书图片上传失败: ' . $uploadResult['error']);
            }
            $data['teacher_certificate'] = $uploadResult['url'];
        }

        // 验证数据
        try {
            validate(StaffArchiveValidate::class)
                ->scene('create')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 开始事务
        Db::startTrans();
        try {
            // 创建教职工档案
            $staff = new StaffArchive();
            $staff->save($data);

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(['id' => $staff->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('添加失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新教职工档案
     *
     * @return Response
     */
    public function update()
    {
        // 获取请求数据
        $data = $this->getInputData('put');

        // 处理日期字段，将空字符串转为null
        $this->processDateFields($data);

        // 处理证书图片上传
        $certFile = Request::file('teacher_certificate');
        if ($certFile) {
            // 如果是更新操作且已有证书，需要删除旧文件
            if (isset($data['id']) && !empty($data['id'])) {
                $oldRecord = StaffArchive::find($data['id']);
                if ($oldRecord && !empty($oldRecord->teacher_certificate)) {
                    OssService::getInstance()->deleteFile($oldRecord->teacher_certificate);
                }
            }

            $uploadResult = $this->uploadToOss($certFile, 'staff_cert');
            if (!$uploadResult['success']) {
                return $this->error('证书图片上传失败: ' . $uploadResult['error']);
            }
            $data['teacher_certificate'] = $uploadResult['url'];
        }

        // 验证数据
        try {
            validate(StaffArchiveValidate::class)
                ->scene('update')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查教职工是否存在
        $staff = StaffArchive::find($data['id']);
        if (!$staff) {
            return $this->error('教职工档案不存在', null, 404);
        }

        // 开始事务
        Db::startTrans();
        try {
            // 更新教职工档案
            $staff->save($data);

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(['success' => true], '更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('更新失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 删除教职工档案
     *
     * @param int $id 教职工ID
     * @return Response
     */
    public function delete($id)
    {
        // 检查教职工是否存在
        $staff = StaffArchive::find($id);
        if (!$staff) {
            return $this->error('教职工档案不存在', null, 404);
        }

        // 开始事务
        Db::startTrans();
        try {
            // 删除关联的OSS证书文件
            if (!empty($staff->teacher_certificate)) {
                OssService::getInstance()->deleteFile($staff->teacher_certificate);
            }

            // 删除教职工档案
            $staff->delete();

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(null, '删除成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('删除失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 批量删除教职工档案
     *
     * @return Response
     */
    public function batchDelete()
    {
        // 获取请求数据
        $data = $this->getInputData('delete');
        $ids = $data['ids'] ?? [];

        if (empty($ids)) {
            return $this->error('请选择要删除的教职工档案');
        }

        // 开始事务
        Db::startTrans();
        try {
            // 查询要删除的所有教职工记录
            $staffList = StaffArchive::whereIn('id', $ids)->select();

            // 删除关联的OSS证书文件
            foreach ($staffList as $staff) {
                if (!empty($staff->teacher_certificate)) {
                    OssService::getInstance()->deleteFile($staff->teacher_certificate);
                }
            }

            // 批量删除教职工档案
            StaffArchive::destroy($ids);

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(null, '批量删除成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('批量删除失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 批量更新教职工档案
     *
     * @return Response
     */
    public function batchUpdate()
    {
        // 获取请求数据
        $data = $this->getInputData('put');
        $ids = $data['ids'] ?? [];
        $updateData = $data['update_data'] ?? [];

        if (empty($ids) || empty($updateData)) {
            return $this->error('请选择要更新的教职工档案并提供更新数据');
        }

        // 处理日期字段，将空字符串转为null
        $this->processDateFields($updateData);

        // 开始事务
        Db::startTrans();
        try {
            // 批量更新教职工档案
            StaffArchive::whereIn('id', $ids)->update($updateData);

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(['success' => true], '批量更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('批量更新失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新教职工状态
     *
     * @return Response
     */
    public function updateStatus()
    {
        // 获取请求数据
        $id = Request::param('id/d');
        $status = Request::param('status/d');

        if (!$id || $status === null) {
            return $this->error('参数错误');
        }

        // 检查教职工是否存在
        $staff = StaffArchive::find($id);
        if (!$staff) {
            return $this->error('教职工档案不存在', null, 404);
        }

        // 开始事务
        Db::startTrans();
        try {
            // 更新状态
            $staff->status = $status;
            $staff->save();

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(['success' => true], '状态更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('状态更新失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 获取教职工类型列表
     *
     * @return Response
     */
    public function getStaffTypeList()
    {
        $types = [
            ['id' => StaffArchive::TYPE_TEACHER, 'name' => '教师'],
            ['id' => StaffArchive::TYPE_ADMIN, 'name' => '行政人员'],
            ['id' => StaffArchive::TYPE_OTHER, 'name' => '其他职工']
        ];

        return $this->success($types);
    }

    /**
     * 获取部门列表
     *
     * @return Response
     */
    public function getDepartmentList()
    {
        // 查询部门列表
        $departments = Department::where('status', 1)->select();

        // 返回结果
        return $this->success($departments);
    }

    /**
     * 获取工资级别列表
     *
     * @return Response
     */
    public function getSalaryCategoryList()
    {
        // 从数据库中查询工资级别列表
        $categories = \app\model\SalaryCategory::where('status', 1)
            ->field('id, category_name, base_salary, description')
            ->order('base_salary', 'asc')
            ->select()
            ->toArray();

        // 返回结果
        return $this->success($categories);
    }

    /**
     * 获取班主任列表（用于下拉框）
     *
     * @return Response
     */
    public function getClassTeachers()
    {
        // 查询所有班主任
        $teachers = StaffArchive::where('is_head_teacher', 1)
            // ->where('staff_type', StaffArchive::TYPE_TEACHER) // 确保是教师类型
            ->where('status', StaffArchive::STATUS_WORKING)   // 确保是在职状态
            ->field('id, name')
            ->order('id', 'desc')
            ->select();

        // 转换成前端下拉框需要的label-value格式
        $options = [];
        foreach ($teachers as $item) {
            $options[] = [
                'label' => $item['name'],
                'value' => $item['id']
            ];
        }

        // 返回结果
        return $this->success($options);
    }

    /**
     * 上传教师资格证图片
     *
     * @return Response
     */
    public function uploadCertImage()
    {
        // 获取上传的文件
        $file = Request::file('file');

        if (!$file) {
            return $this->error('请上传文件');
        }

        // 使用BaseController的文件上传方法
        $result = $this->uploadToOss($file, 'staff_cert', [
            'fileSize' => 10 * 1024 * 1024,
            'fileExt' => 'jpg,jpeg,png,gif'
        ]);

        if (!$result['success']) {
            return $this->error($result['error']);
        }

        // 返回结果
        return $this->success([
            'url' => $result['url'],
            'teacher_certificate' => $result['url']
        ], '上传成功');
    }

    /**
     * 删除已上传的证书图片
     *
     * @return Response
     */
    public function deleteCertImage()
    {
        // 获取请求数据
        $data = $this->getInputData('post');
        $url = $data['url'] ?? '';

        if (empty($url)) {
            return $this->error('图片URL不能为空');
        }

        try {
            // 使用OssService删除文件
            $result = OssService::getInstance()->deleteFile($url);

            if ($result) {
                return $this->success(['success' => true], '删除成功');
            } else {
                return $this->error('删除失败');
            }
        } catch (\Exception $e) {
            return $this->error('删除失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 处理日期字段，将空字符串转为null
     *
     * @param array &$data 数据数组
     * @return void
     */
    private function processDateFields(&$data)
    {
        // 需要处理的日期字段
        $dateFields = [
            'birth_date',
            'graduation_time',
            'title_certification_time',
            'entry_time',
            'party_join_time',
            'certificate_time'
        ];

        // 遍历日期字段，将空字符串转为null
        foreach ($dateFields as $field) {
            if (isset($data[$field]) && $data[$field] === '') {
                $data[$field] = null;
            }
        }
    }

    /**
     * 批量导入教职工档案
     * 
     * @return Response
     */
    public function batchImport()
    {
        // 获取请求参数
        $data = $this->getInputData('post');

        // 校验数据结构
        if (empty($data['staff_list']) || !is_array($data['staff_list'])) {
            return $this->error('教职工数据不能为空且必须是数组格式');
        }

        // 开始验证
        $total = count($data['staff_list']);
        $validData = [];
        $errors = [];

        // 第一阶段：验证所有数据
        foreach ($data['staff_list'] as $index => $staffData) {
            try {
                // 处理字段映射
                $archiveData = $this->mapStaffFields($staffData);

                // 对必填字段进行验证
                $this->validateStaffData($archiveData, $staffData);

                // 保存有效数据
                $validData[] = $archiveData;
            } catch (\Exception $e) {
                // 记录错误
                $errors[] = [
                    'index' => $index,
                    'row' => $index + 1, // 给用户看的行号从1开始
                    'reason' => $e->getMessage(),
                    'data' => $staffData
                ];
            }
        }

        // 如果有任何错误，返回错误信息而不执行导入
        if (!empty($errors)) {
            return $this->error('导入前数据校验失败，请修正后重试', [
                'total' => $total,
                'success' => 0,
                'failed' => count($errors),
                'failedRecords' => $errors
            ]);
        }

        // 第二阶段：全部数据校验通过，执行实际导入
        $successCount = 0;

        // 开启事务
        Db::startTrans();

        try {
            // 执行导入
            foreach ($validData as $data) {
                // 创建或更新教职工
                $staff = $this->createOrUpdateStaff($data);
                $successCount++;
            }

            // 提交事务
            Db::commit();

            return $this->success([
                'total' => $total,
                'success' => $successCount,
                'failed' => 0
            ], "导入成功，共导入{$successCount}条记录");
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('导入过程中发生错误：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 验证教职工数据
     * 
     * @param array $archiveData 处理后的数据
     * @param array $originalData 原始数据
     * @throws \Exception 验证失败时抛出异常
     */
    private function validateStaffData($archiveData, $originalData)
    {
        // 验证必填字段
        $requiredFields = [
            'name' => '姓名',
            'gender' => '性别',
            'id_number' => '身份证号',
            'staff_type' => '人员类型',
            'entry_time' => '入职时间',
            'status' => '状态',
            'phone' => '手机号码'
        ];

        foreach ($requiredFields as $field => $label) {
            if (!isset($archiveData[$field]) || $archiveData[$field] === '') {
                throw new \Exception("{$label}不能为空");
            }
        }

        // 验证手机号格式
        if (!empty($archiveData['phone']) && !preg_match('/^1[3-9]\d{9}$/', $archiveData['phone'])) {
            throw new \Exception("手机号格式不正确，应为11位数字且以1开头");
        }

        // 验证身份证号格式
        if (!empty($archiveData['id_number']) && strlen($archiveData['id_number']) != 18) {
            throw new \Exception("身份证号必须为18位");
        }

        // 验证性别
        if (!in_array($archiveData['gender'], [StaffArchive::GENDER_MALE, StaffArchive::GENDER_FEMALE])) {
            throw new \Exception("性别必须为1(男)或2(女)");
        }

        // 验证人员类型
        if (!in_array($archiveData['staff_type'], [StaffArchive::TYPE_TEACHER, StaffArchive::TYPE_ADMIN, StaffArchive::TYPE_OTHER])) {
            throw new \Exception("人员类型必须为1(教师)、2(行政人员)或3(其他职工)");
        }

        // 验证状态
        if (!in_array($archiveData['status'], [StaffArchive::STATUS_WORKING, StaffArchive::STATUS_RESIGNED, StaffArchive::STATUS_RETIRED])) {
            throw new \Exception("状态必须为1(在职)、2(离职)或3(退休)");
        }

        // 验证考勤状态（如果提供）
        if (
            isset($archiveData['attendance_status']) && $archiveData['attendance_status'] !== '' &&
            !in_array($archiveData['attendance_status'], [
                StaffArchive::ATTENDANCE_NORMAL,
                StaffArchive::ATTENDANCE_LATE,
                StaffArchive::ATTENDANCE_ABSENT,
                StaffArchive::ATTENDANCE_LEAVE
            ])
        ) {
            throw new \Exception("考勤状态值无效");
        }

        // 验证教育水平（如果提供）
        if (
            isset($archiveData['education_level']) && $archiveData['education_level'] !== '' &&
            !in_array($archiveData['education_level'], [
                StaffArchive::EDUCATION_DOCTOR,
                StaffArchive::EDUCATION_MASTER,
                StaffArchive::EDUCATION_BACHELOR,
                StaffArchive::EDUCATION_JUNIOR_COLLEGE,
                StaffArchive::EDUCATION_HIGH_SCHOOL,
                StaffArchive::EDUCATION_OTHER
            ])
        ) {
            throw new \Exception("教育水平值无效");
        }

        // 验证职称（如果提供）
        if (
            isset($archiveData['professional_title']) && $archiveData['professional_title'] !== '' &&
            !in_array($archiveData['professional_title'], [
                StaffArchive::TITLE_PRIMARY,
                StaffArchive::TITLE_INTERMEDIATE,
                StaffArchive::TITLE_ASSOCIATE_SENIOR,
                StaffArchive::TITLE_SENIOR,
                StaffArchive::TITLE_OTHER,
                StaffArchive::TITLE_NONE
            ])
        ) {
            throw new \Exception("职称值无效");
        }

        // 验证是否班主任（如果提供）
        if (
            isset($archiveData['is_head_teacher']) && $archiveData['is_head_teacher'] !== '' &&
            !in_array($archiveData['is_head_teacher'], [0, 1])
        ) {
            throw new \Exception("是否班主任必须为0(否)或1(是)");
        }

        // 验证日期格式
        $dateFields = [
            'entry_time' => '入职时间',
            'birth_date' => '出生日期',
            'graduation_time' => '毕业时间',
            'title_certification_time' => '职称评定时间',
            'party_join_time' => '入党/入团时间',
            'certificate_time' => '资格证发证时间'
        ];

        foreach ($dateFields as $field => $label) {
            if (!empty($archiveData[$field])) {
                if (!$this->isValidDate($archiveData[$field])) {
                    throw new \Exception("{$label}格式错误：{$archiveData[$field]}，应为YYYY-MM-DD格式");
                }
            }
        }

        // 验证身份证号是否重复（对新增记录）
        if (!empty($archiveData['id_number'])) {
            $existingStaff = StaffArchive::where('id_number', $archiveData['id_number'])->find();
            if ($existingStaff && (!isset($archiveData['id']) || $existingStaff->id != $archiveData['id'])) {
                // 如果是导入更新，不抛出异常
                if (!isset($originalData['_isUpdate']) || !$originalData['_isUpdate']) {
                    throw new \Exception("身份证号「{$archiveData['id_number']}」已存在");
                }
            }
        }

        // 如果是更新记录，验证记录是否存在
        if (isset($archiveData['id']) && $archiveData['id'] > 0) {
            $staff = StaffArchive::find($archiveData['id']);
            if (!$staff) {
                throw new \Exception("ID为{$archiveData['id']}的教职工不存在");
            }
        }
    }

    /**
     * 验证日期格式是否正确
     * 
     * @param string $date 日期字符串
     * @return bool 是否有效
     */
    private function isValidDate($date)
    {
        $format = 'Y-m-d';
        $d = \DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }

    /**
     * 创建或更新教职工记录
     * 
     * @param array $data 教职工数据
     * @return StaffArchive
     */
    private function createOrUpdateStaff($data)
    {
        // 查找是否存在相同身份证号的教职工
        $staff = null;
        if (!empty($data['id_number'])) {
            $staff = StaffArchive::where('id_number', $data['id_number'])->find();
        }

        if ($staff) {
            // 更新现有教职工记录
            $staff->save($data);
        } else {
            // 创建新的教职工记录
            $staff = new StaffArchive();
            $staff->save($data);
        }

        return $staff;
    }

    /**
     * 映射教职工字段
     * 
     * @param array $data 原始数据
     * @return array 处理后的数据
     */
    private function mapStaffFields($data)
    {
        $result = [];

        // 基础字段映射
        $fieldMap = [
            'name' => 'name',
            'gender' => 'gender',
            'id_number' => 'id_number',
            'birth_date' => 'birth_date',
            'age' => 'age',
            'height' => 'height',
            'blood_type' => 'blood_type',
            'native_place' => 'native_place',
            'specialty' => 'specialty',
            'teaching_subject' => 'teaching_subject',
            'position' => 'position',
            'job_title' => 'job_title',
            'is_head_teacher' => 'is_head_teacher',
            'graduation_time' => 'graduation_time',
            'graduation_school' => 'graduation_school',
            'education_level' => 'education_level',
            'professional_title' => 'professional_title',
            'title_certification_time' => 'title_certification_time',
            'department_id' => 'department_id',
            'salary_category_id' => 'salary_category_id',
            'base_salary' => 'base_salary',
            'political_status' => 'political_status',
            'party_join_time' => 'party_join_time',
            'certificate_time' => 'certificate_time',
            'award_info' => 'award_info',
            'phone' => 'phone',
            'attendance_status' => 'attendance_status',
            'remark' => 'remark',
            'staff_type' => 'staff_type',
            'entry_time' => 'entry_time',
            'status' => 'status'
        ];

        foreach ($fieldMap as $sourceKey => $targetKey) {
            if (isset($data[$sourceKey])) {
                $result[$targetKey] = $data[$sourceKey];
            }
        }

        // 根据部门名称查找部门ID
        if (!empty($data['department_name']) && empty($result['department_id'])) {
            $department = Department::where('name', $data['department_name'])->find();
            if (!$department) {
                // 如果部门不存在，可以创建新部门
                $department = new Department();
                $department->name = $data['department_name'];
                $department->status = 1; // 默认启用
                $department->save();
            }
            $result['department_id'] = $department->id;
        }

        return $result;
    }

    /**
     * 获取考勤状态列表
     *
     * @return Response
     */
    public function getAttendanceStatusList()
    {
        $statuses = [
            ['id' => StaffArchive::ATTENDANCE_NORMAL, 'name' => '正常'],
            ['id' => StaffArchive::ATTENDANCE_LATE, 'name' => '迟到'],
            ['id' => StaffArchive::ATTENDANCE_ABSENT, 'name' => '缺勤'],
            ['id' => StaffArchive::ATTENDANCE_LEAVE, 'name' => '请假']
        ];

        return $this->success($statuses);
    }
}
