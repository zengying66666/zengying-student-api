<?php

declare(strict_types=1);

namespace app\controller\student;

use app\BaseController;
use app\model\ClassModel as SchoolClass;
use app\model\StudentArchive;
use app\model\StudentArchiveLog;
use app\model\Grade;
use app\model\Major;
use app\model\Building;
use app\model\Dormitory;
use app\validate\StudentArchive as StudentArchiveValidate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Request;
use think\facade\Validate;

/**
 * 学生档案控制器
 */
class Archive extends BaseController
{
    /**
     * 学生档案验证器
     * @var StudentArchiveValidate
     */
    protected $validate;

    /**
     * 构造函数
     */
    public function initialize()
    {
        parent::initialize();
        $this->validate = new StudentArchiveValidate();
    }

    /**
     * 获取学生档案列表
     * 
     * @return \think\Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('pageNum', 1, 'intval');
        $pageSize = Request::param('pageSize', 10, 'intval');
        $name = Request::param('name', '', 'trim');
        $idNumber = Request::param('idNumber', '', 'trim');
        $studentNumber = Request::param('studentNumber', '', 'trim');
        $classId = Request::param('classId', '', 'intval');
        $majorId = Request::param('majorId', '', 'intval');
        $gradeId = Request::param('gradeId', '', 'intval');
        $studentStatus = Request::param('studentStatus', '', 'intval');
        $dormitoryStatus = Request::param('dormitoryStatus', '', 'intval');
        $buildingId = Request::param('buildingId', '', 'intval');
        $roomNumber = Request::param('roomNumber', '', 'trim');

        // 构建查询
        $query = StudentArchive::alias('s')
            ->leftJoin('class c', 's.class_id = c.id')
            ->leftJoin('major m', 's.major_id = m.id')
            ->leftJoin('grade g', 's.grade_id = g.id')
            ->leftJoin('dormitory d', 's.dormitory_id = d.id')
            ->leftJoin('building b', 'd.building_id = b.id')
            ->field('s.*, c.name as class_name, m.name as major_name, g.name as grade_name, 
                    b.building_number, d.room_number as dormitory_room_number');

        // 应用筛选条件
        if (!empty($name)) {
            $query = $query->where('s.name', 'like', "%{$name}%");
        }

        if (!empty($idNumber)) {
            $query = $query->where('s.id_number', 'like', "%{$idNumber}%");
        }

        if (!empty($studentNumber)) {
            $query = $query->where('s.student_number', 'like', "%{$studentNumber}%");
        }

        if (!empty($classId)) {
            $query = $query->where('s.class_id', $classId);
        }

        if (!empty($majorId)) {
            $query = $query->where('s.major_id', $majorId);
        }

        if (!empty($gradeId)) {
            $query = $query->where('s.grade_id', $gradeId);
        }

        if ($studentStatus !== '') {
            $query = $query->where('s.student_status', $studentStatus);
        }

        // 住宿状态筛选
        if ($dormitoryStatus !== '') {
            $query = $query->where('s.dormitory_status', $dormitoryStatus);
        }

        // 宿舍楼筛选
        if (!empty($buildingId)) {
            $query = $query->where('s.building_id', $buildingId);
        }

        // 宿舍房间号筛选
        if (!empty($roomNumber)) {
            $query = $query->where('s.room_number', 'like', "%{$roomNumber}%");
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $pageSize)
            ->order('s.id DESC')
            ->select()
            ->each(function ($item) {
                $item['gender_text'] = $item->gender_text;
                $item['student_status_text'] = $item->student_status_text;
                $item['dormitory_status_text'] = $item->dormitory_status_text;

                // 添加宿舍完整信息
                if ($item['dormitory_id'] && !empty($item['building_number']) && !empty($item['dormitory_room_number'])) {
                    $item['dormitory_info'] = $item['building_number'] . '-' . $item['dormitory_room_number'];
                } else {
                    $item['dormitory_info'] = '';
                }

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
     * 获取学生档案详情
     * 
     * @param int $id 学生ID
     * @return \think\Response
     */
    public function read($id)
    {
        $id = Request::param('id', 0, 'intval');

        if ($id <= 0) {
            return $this->error('ID不能为空');
        }

        // 查询学生详情
        $student = StudentArchive::alias('s')
            ->leftJoin('class c', 's.class_id = c.id')
            ->leftJoin('major m', 's.major_id = m.id')
            ->leftJoin('grade g', 's.grade_id = g.id')
            ->leftJoin('dormitory d', 's.dormitory_id = d.id')
            ->leftJoin('building b', 'd.building_id = b.id')
            ->field('s.*, c.name as class_name, m.name as major_name, g.name as grade_name, 
                    b.building_number, d.room_number, d.floor, d.capacity, d.occupied_count')
            ->where('s.id', $id)
            ->find();

        if (!$student) {
            return $this->error('学生不存在', null, 404);
        }

        $student['gender_text'] = $student->gender_text;
        $student['student_status_text'] = $student->student_status_text;
        $student['dormitory_status_text'] = $student->dormitory_status_text;

        // 添加宿舍完整信息
        if ($student['dormitory_id'] && !empty($student['building_number']) && !empty($student['room_number'])) {
            $student['dormitory_info'] = $student['building_number'] . '-' . $student['room_number'];
        } else {
            $student['dormitory_info'] = '';
        }

        // 转换为数组
        if ($student instanceof \think\Model) {
            $student = $student->toArray();
        }

        return $this->success($student);
    }

    /**
     * 新增学生档案
     * 
     * @return \think\Response
     */
    public function save()
    {
        // 获取请求参数
        $data = $this->getInputData('post');

        try {
            // 验证数据
            $this->validate->scene('add')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 手动检查身份证号和学籍号是否已存在
        if (!empty($data['id_number'])) {
            $existingIdNumber = StudentArchive::where('id_number', $data['id_number'])->find();
            if ($existingIdNumber) {
                return $this->error('身份证号已存在，请检查后重试');
            }
        }

        if (!empty($data['student_number'])) {
            $existingStudentNumber = StudentArchive::where('student_number', $data['student_number'])->find();
            if ($existingStudentNumber) {
                return $this->error('学籍号已存在，请检查后重试');
            }
        }

        // 查询班级是否存在
        $class = SchoolClass::find($data['class_id']);
        if (!$class) {
            return $this->error('班级不存在', null, 404);
        }

        // 查询专业是否存在
        $major = Major::find($data['major_id']);
        if (!$major) {
            return $this->error('专业不存在', null, 404);
        }

        // 查询年级是否存在
        $grade = Grade::find($data['grade_id']);
        if (!$grade) {
            return $this->error('年级不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 检查宿舍信息是否有效
            if (!empty($data['dormitory_id']) || !empty($data['building_id'])) {
                // 如果提供了宿舍ID，需要验证宿舍是否存在
                if (!empty($data['dormitory_id'])) {
                    $dormitory = Dormitory::findOrEmpty($data['dormitory_id']);
                    if ($dormitory->isEmpty()) {
                        throw new \Exception('所选宿舍不存在');
                    }

                    // 自动填充宿舍楼信息
                    $data['building_id'] = $dormitory['building_id'];
                    $data['floor'] = $dormitory['floor'];
                    $data['room_number'] = $dormitory['room_number'];
                }

                // 如果提供了宿舍楼ID但没有宿舍ID，则确保宿舍楼存在
                elseif (!empty($data['building_id'])) {
                    $building = Building::findOrEmpty($data['building_id']);
                    if ($building->isEmpty()) {
                        throw new \Exception('所选宿舍楼不存在');
                    }
                }

                // 设置住宿状态
                if (!empty($data['dormitory_id'])) {
                    $data['dormitory_status'] = 1; // 住宿
                }
            } else {
                // 如果没有宿舍信息，确保住宿状态为0
                $data['dormitory_status'] = 0; // 不住宿
                $data['dormitory_id'] = null;
                $data['building_id'] = null;
                $data['floor'] = null;
                $data['room_number'] = null;
            }

            // 创建学生档案
            $student = new StudentArchive();
            $student->save($data);

            // 如果学生分配了宿舍，同步创建住宿人员记录
            if (!empty($data['dormitory_id']) && $data['dormitory_status'] == 1) {
                // 创建住宿人员记录
                $resident = new \app\model\Resident();
                $resident->save([
                    'dormitory_id' => $data['dormitory_id'],
                    'student_name' => $data['name'],
                    'student_number' => $data['student_number'],
                    'gender' => $data['gender'],
                    'phone' => $data['student_phone'] ?? '',
                    'check_in_time' => date('Y-m-d H:i:s'),
                    'status' => 1, // 在住
                    'remark' => '从学生档案自动创建'
                ]);

                // 更新宿舍入住状态
                $this->updateDormitoryOccupancy($data['dormitory_id']);
            }

            // 记录操作日志
            $this->createOperationLog($student->id, '新增', '新增学生档案');

            // 提交事务
            Db::commit();

            return $this->success(['id' => $student->id], '添加成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 处理数据库唯一约束异常
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                if (strpos($e->getMessage(), 'idx_id_number') !== false) {
                    return $this->error('身份证号已存在，请检查后重试');
                } elseif (strpos($e->getMessage(), 'idx_student_number') !== false) {
                    return $this->error('学籍号已存在，请检查后重试');
                }
            }

            return $this->error('添加失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 更新学生档案
     * 
     * @return \think\Response
     */
    public function update()
    {
        // 获取请求参数
        $data = $this->getInputData('put');

        try {
            // 验证数据
            $this->validate->scene('update')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询学生是否存在
        $student = StudentArchive::find($data['id']);
        if (!$student) {
            return $this->error('学生不存在', null, 404);
        }

        // 手动检查身份证号和学籍号是否已被其他记录使用
        if (!empty($data['id_number']) && $data['id_number'] !== $student->id_number) {
            $existingIdNumber = StudentArchive::where('id_number', $data['id_number'])
                ->where('id', '<>', $data['id'])
                ->find();
            if ($existingIdNumber) {
                return $this->error('身份证号已存在，请检查后重试');
            }
        }

        if (!empty($data['student_number']) && $data['student_number'] !== $student->student_number) {
            $existingStudentNumber = StudentArchive::where('student_number', $data['student_number'])
                ->where('id', '<>', $data['id'])
                ->find();
            if ($existingStudentNumber) {
                return $this->error('学籍号已存在，请检查后重试');
            }
        }

        // 查询班级是否存在
        if (!empty($data['class_id']) && $data['class_id'] != $student->class_id) {
            $class = SchoolClass::find($data['class_id']);
            if (!$class) {
                return $this->error('班级不存在', null, 404);
            }
        }

        // 查询专业是否存在
        if (!empty($data['major_id']) && $data['major_id'] != $student->major_id) {
            $major = Major::find($data['major_id']);
            if (!$major) {
                return $this->error('专业不存在', null, 404);
            }
        }

        // 查询年级是否存在
        if (!empty($data['grade_id']) && $data['grade_id'] != $student->grade_id) {
            $grade = Grade::find($data['grade_id']);
            if (!$grade) {
                return $this->error('年级不存在', null, 404);
            }
        }

        // 开启事务
        Db::startTrans();
        try {
            // 记录状态变更
            if (isset($data['student_status']) && $data['student_status'] != $student->student_status) {
                $oldStatus = $student->student_status_text;
                $tempArchive = new StudentArchive();
                $tempArchive->student_status = $data['student_status'];
                $newStatus = $tempArchive->student_status_text;
                $this->createOperationLog($student->id, '状态变更', "学籍状态由【{$oldStatus}】变更为【{$newStatus}】");
            }

            // 处理宿舍信息
            $oldDormitoryId = $student->dormitory_id;
            $newDormitoryId = isset($data['dormitory_id']) ? $data['dormitory_id'] : $oldDormitoryId;

            // 检查宿舍信息是否有效
            if (!empty($data['dormitory_id']) || !empty($data['building_id'])) {
                // 如果提供了宿舍ID，需要验证宿舍是否存在
                if (!empty($data['dormitory_id'])) {
                    $dormitory = Dormitory::findOrEmpty($data['dormitory_id']);
                    if ($dormitory->isEmpty()) {
                        throw new \Exception('所选宿舍不存在');
                    }

                    // 自动填充宿舍楼信息
                    $data['building_id'] = $dormitory['building_id'];
                    $data['floor'] = $dormitory['floor'];
                    $data['room_number'] = $dormitory['room_number'];

                    // 如果宿舍变更了，记录日志
                    if ($oldDormitoryId != $newDormitoryId) {
                        $oldDormitoryInfo = '';
                        if ($oldDormitoryId) {
                            $oldDormitory = Dormitory::findOrEmpty($oldDormitoryId);
                            if (!$oldDormitory->isEmpty()) {
                                $oldBuilding = Building::findOrEmpty($oldDormitory['building_id']);
                                $oldBuildingName = $oldBuilding->isEmpty() ? '' : $oldBuilding['building_number'];
                                $oldDormitoryInfo = $oldBuildingName . $oldDormitory['room_number'];
                            }
                        }

                        $newBuilding = Building::findOrEmpty($dormitory['building_id']);
                        $newBuildingName = $newBuilding->isEmpty() ? '' : $newBuilding['building_number'];
                        $newDormitoryInfo = $newBuildingName . $dormitory['room_number'];

                        $this->createOperationLog(
                            $student->id,
                            '宿舍变更',
                            "宿舍由【{$oldDormitoryInfo}】变更为【{$newDormitoryInfo}】"
                        );
                    }

                    // 设置住宿状态
                    $data['dormitory_status'] = 1; // 住宿
                }
                // 如果提供了宿舍楼ID但没有宿舍ID，则确保宿舍楼存在
                elseif (!empty($data['building_id'])) {
                    $building = Building::findOrEmpty($data['building_id']);
                    if ($building->isEmpty()) {
                        throw new \Exception('所选宿舍楼不存在');
                    }
                }
            } elseif (isset($data['dormitory_status']) && $data['dormitory_status'] == 0) {
                // 如果明确设置为不住宿，清空宿舍信息
                $data['dormitory_id'] = null;
                $data['building_id'] = null;
                $data['floor'] = null;
                $data['room_number'] = null;

                // 如果之前有宿舍，记录退宿日志
                if ($oldDormitoryId) {
                    $oldDormitory = Dormitory::findOrEmpty($oldDormitoryId);
                    if (!$oldDormitory->isEmpty()) {
                        $oldBuilding = Building::findOrEmpty($oldDormitory['building_id']);
                        $oldBuildingName = $oldBuilding->isEmpty() ? '' : $oldBuilding['building_number'];
                        $oldDormitoryInfo = $oldBuildingName . $oldDormitory['room_number'];

                        $this->createOperationLog(
                            $student->id,
                            '退宿',
                            "退出宿舍【{$oldDormitoryInfo}】"
                        );
                    }
                }
            }

            // 如果宿舍变更了或住宿状态变更了，需要处理住宿人员记录
            if (
                $oldDormitoryId != $newDormitoryId ||
                (isset($data['dormitory_status']) && $data['dormitory_status'] != $student->dormitory_status)
            ) {

                // 查找是否存在相关住宿记录
                $existingResident = \app\model\Resident::where('student_number', $student->student_number)
                    ->where('status', 1) // 在住状态
                    ->find();

                // 情况1: 退宿 - 将状态改为已离开
                if (isset($data['dormitory_status']) && $data['dormitory_status'] == 0 && $existingResident) {
                    $existingResident->save([
                        'status' => 0, // 已离开
                        'actual_check_out_time' => date('Y-m-d H:i:s')
                    ]);

                    // 更新宿舍入住状态
                    $this->updateDormitoryOccupancy($existingResident->dormitory_id);
                }

                // 情况2: 新分配宿舍或者换宿舍
                elseif (!empty($data['dormitory_id']) && $data['dormitory_status'] == 1) {
                    // 如果存在旧记录且宿舍变更了，先将旧记录标记为已离开
                    if ($existingResident && $existingResident->dormitory_id != $data['dormitory_id']) {
                        $oldDormitoryId = $existingResident->dormitory_id;

                        $existingResident->save([
                            'status' => 0, // 已离开
                            'actual_check_out_time' => date('Y-m-d H:i:s')
                        ]);

                        // 创建新的住宿记录
                        $newResident = new \app\model\Resident();
                        $newResident->save([
                            'dormitory_id' => $data['dormitory_id'],
                            'student_name' => $student->name,
                            'student_number' => $student->student_number,
                            'gender' => $student->gender,
                            'phone' => $student->student_phone ?? '',
                            'check_in_time' => date('Y-m-d H:i:s'),
                            'status' => 1, // 在住
                            'remark' => '学生换宿自动创建'
                        ]);

                        // 更新旧宿舍和新宿舍的入住状态
                        $this->updateDormitoryOccupancy($oldDormitoryId);
                        $this->updateDormitoryOccupancy($data['dormitory_id']);
                    }
                    // 如果不存在旧记录，直接创建新记录
                    elseif (!$existingResident) {
                        $newResident = new \app\model\Resident();
                        $newResident->save([
                            'dormitory_id' => $data['dormitory_id'],
                            'student_name' => $student->name,
                            'student_number' => $student->student_number,
                            'gender' => $student->gender,
                            'phone' => $student->student_phone ?? '',
                            'check_in_time' => date('Y-m-d H:i:s'),
                            'status' => 1, // 在住
                            'remark' => '从学生档案自动创建'
                        ]);

                        // 更新宿舍入住状态
                        $this->updateDormitoryOccupancy($data['dormitory_id']);
                    }
                }
            }

            // 更新学生档案
            $student->save($data);

            // 记录操作日志
            $this->createOperationLog($student->id, '修改', '修改学生档案信息');

            // 提交事务
            Db::commit();

            return $this->success(null, '更新成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 处理数据库唯一约束异常
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                if (strpos($e->getMessage(), 'idx_id_number') !== false) {
                    return $this->error('身份证号已存在，请检查后重试');
                } elseif (strpos($e->getMessage(), 'idx_student_number') !== false) {
                    return $this->error('学籍号已存在，请检查后重试');
                }
            }

            return $this->error('更新失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 删除学生档案
     * 
     * @param int $id 学生ID
     * @return \think\Response
     */
    public function delete($id)
    {
        $id = Request::param('id', 0, 'intval');

        if ($id <= 0) {
            return $this->error('ID不能为空');
        }

        // 查询学生是否存在
        $student = StudentArchive::find($id);
        if (!$student) {
            return $this->error('学生不存在', null, 404);
        }

        // 获取班级ID
        $classId = $student->class_id;

        // 开启事务
        Db::startTrans();
        try {
            // 检查学生是否住宿，如果是，更新住宿人员记录为已离开状态
            if ($student->dormitory_status == 1 && $student->dormitory_id) {
                // 查找学生的住宿记录
                $resident = \app\model\Resident::where('student_number', $student->student_number)
                    ->where('status', 1) // 在住状态
                    ->find();

                if ($resident) {
                    $resident->save([
                        'status' => 0, // 已离开
                        'actual_check_out_time' => date('Y-m-d H:i:s'),
                        'remark' => $resident->remark . '（学生档案已删除）'
                    ]);

                    // 更新宿舍入住状态
                    $this->updateDormitoryOccupancy($resident->dormitory_id);
                }
            }

            // 删除学生档案及相关日志
            $student->delete();
            StudentArchiveLog::where('student_id', $id)->delete();

            // 更新班级学生数量
            if ($classId) {
                $class = SchoolClass::find($classId);
                if ($class) {
                    $studentCount = StudentArchive::where('class_id', $classId)->count();
                    $class->student_count = $studentCount;
                    $class->save();
                }
            }

            Db::commit();
            return $this->success(null, '删除成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('删除失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 批量删除学生档案
     * 
     * @return \think\Response
     */
    public function batchDelete()
    {
        // 获取请求参数
        $data = $this->getInputData('delete');

        if (empty($data['ids'])) {
            return $this->error('ID不能为空');
        }

        // 查询学生信息，获取班级ID
        $students = StudentArchive::where('id', 'in', $data['ids'])->select();
        $classIds = [];
        foreach ($students as $student) {
            if ($student->class_id && !in_array($student->class_id, $classIds)) {
                $classIds[] = $student->class_id;
            }
        }

        // 开启事务
        Db::startTrans();
        try {
            // 处理学生宿舍相关的住宿人员记录
            foreach ($students as $student) {
                if ($student->dormitory_status == 1 && $student->dormitory_id) {
                    // 查找学生的住宿记录
                    $resident = \app\model\Resident::where('student_number', $student->student_number)
                        ->where('status', 1) // 在住状态
                        ->find();

                    if ($resident) {
                        $resident->save([
                            'status' => 0, // 已离开
                            'actual_check_out_time' => date('Y-m-d H:i:s'),
                            'remark' => $resident->remark . '（学生档案已删除）'
                        ]);

                        // 更新宿舍入住状态
                        $this->updateDormitoryOccupancy($resident->dormitory_id);
                    }
                }
            }

            // 批量删除学生档案及相关日志
            StudentArchive::destroy($data['ids']);
            StudentArchiveLog::where('student_id', 'in', $data['ids'])->delete();

            // 更新班级学生数量
            foreach ($classIds as $classId) {
                $class = SchoolClass::find($classId);
                if ($class) {
                    $studentCount = StudentArchive::where('class_id', $classId)->count();
                    $class->student_count = $studentCount;
                    $class->save();
                }
            }

            Db::commit();
            return $this->success(null, '批量删除成功');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('批量删除失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 批量更新学生档案
     * 
     * @return \think\Response
     */
    public function batchUpdate()
    {
        // 获取请求参数
        $data = $this->getInputData('put');

        // 验证数据
        $validate = Validate::rule([
            'ids' => 'require|array',
            'update_data' => 'require|array'
        ]);

        if (!$validate->check($data)) {
            return $this->error($validate->getError());
        }

        $ids = $data['ids'];
        $updateData = $data['update_data'];

        // 检查班级变更
        $classChanged = isset($updateData['class_id']);
        $newClassId = $classChanged ? $updateData['class_id'] : 0;

        // 检查专业变更
        $majorChanged = isset($updateData['major_id']);
        $newMajorId = $majorChanged ? $updateData['major_id'] : 0;

        // 检查年级变更
        $gradeChanged = isset($updateData['grade_id']);
        $newGradeId = $gradeChanged ? $updateData['grade_id'] : 0;

        // 如果有班级变更，查询班级是否存在
        if ($classChanged) {
            $class = SchoolClass::find($newClassId);
            if (!$class) {
                return $this->error('班级不存在', null, 404);
            }
        }

        // 如果有专业变更，查询专业是否存在
        if ($majorChanged) {
            $major = Major::find($newMajorId);
            if (!$major) {
                return $this->error('专业不存在', null, 404);
            }
        }

        // 如果有年级变更，查询年级是否存在
        if ($gradeChanged) {
            $grade = Grade::find($newGradeId);
            if (!$grade) {
                return $this->error('年级不存在', null, 404);
            }
        }

        // 查询学生信息，获取班级ID
        $students = StudentArchive::where('id', 'in', $ids)->select();
        $oldClassIds = [];
        foreach ($students as $student) {
            if ($student->class_id && !in_array($student->class_id, $oldClassIds)) {
                $oldClassIds[] = $student->class_id;
            }
        }

        // 开启事务
        Db::startTrans();
        try {
            // 检查是否批量修改了宿舍状态或宿舍ID
            $dormitoryStatusChanged = isset($updateData['dormitory_status']);
            $dormitoryIdChanged = isset($updateData['dormitory_id']);

            // 如果更新了宿舍信息，需要验证和处理
            if ($dormitoryIdChanged) {
                $newDormitoryId = $updateData['dormitory_id'];

                // 验证宿舍是否存在
                if (!empty($newDormitoryId)) {
                    $dormitory = Dormitory::findOrEmpty($newDormitoryId);
                    if ($dormitory->isEmpty()) {
                        throw new \Exception('所选宿舍不存在');
                    }

                    // 自动填充宿舍楼信息
                    $updateData['building_id'] = $dormitory['building_id'];
                    $updateData['floor'] = $dormitory['floor'];
                    $updateData['room_number'] = $dormitory['room_number'];

                    // 如果分配了宿舍，将住宿状态设为1
                    $updateData['dormitory_status'] = 1;
                }
            }

            // 如果将住宿状态设为不住宿(0)，则清空宿舍信息
            if ($dormitoryStatusChanged && $updateData['dormitory_status'] == 0) {
                $updateData['dormitory_id'] = null;
                $updateData['building_id'] = null;
                $updateData['floor'] = null;
                $updateData['room_number'] = null;
            }

            // 批量更新学生档案
            $affectedRows = StudentArchive::whereIn('id', $ids)->update($updateData);

            // 处理住宿人员记录
            if ($dormitoryStatusChanged || $dormitoryIdChanged) {
                foreach ($students as $student) {
                    // 如果是退宿（住宿状态从1变为0）
                    if ($dormitoryStatusChanged && $updateData['dormitory_status'] == 0 && $student->dormitory_status == 1) {
                        // 查找学生的住宿记录
                        $resident = \app\model\Resident::where('student_number', $student->student_number)
                            ->where('status', 1) // 在住状态
                            ->find();

                        if ($resident) {
                            $dormitoryId = $resident->dormitory_id;

                            $resident->save([
                                'status' => 0, // 已离开
                                'actual_check_out_time' => date('Y-m-d H:i:s'),
                                'remark' => $resident->remark . '（批量操作退宿）'
                            ]);

                            // 更新宿舍入住状态
                            $this->updateDormitoryOccupancy($dormitoryId);
                        }
                    }
                    // 如果是分配新宿舍或变更宿舍
                    elseif ($dormitoryIdChanged && !empty($updateData['dormitory_id'])) {
                        // 查找学生的现有住宿记录
                        $resident = \app\model\Resident::where('student_number', $student->student_number)
                            ->where('status', 1) // 在住状态
                            ->find();

                        // 如果存在记录且宿舍变更了，先将旧记录标记为已离开
                        if ($resident && $resident->dormitory_id != $updateData['dormitory_id']) {
                            $oldDormitoryId = $resident->dormitory_id;

                            $resident->save([
                                'status' => 0, // 已离开
                                'actual_check_out_time' => date('Y-m-d H:i:s'),
                                'remark' => $resident->remark . '（批量操作换宿）'
                            ]);

                            // 创建新的住宿记录
                            $newResident = new \app\model\Resident();
                            $newResident->save([
                                'dormitory_id' => $updateData['dormitory_id'],
                                'student_name' => $student->name,
                                'student_number' => $student->student_number,
                                'gender' => $student->gender,
                                'phone' => $student->student_phone ?? '',
                                'check_in_time' => date('Y-m-d H:i:s'),
                                'status' => 1, // 在住
                                'remark' => '批量操作分配宿舍'
                            ]);

                            // 更新旧宿舍和新宿舍的入住状态
                            $this->updateDormitoryOccupancy($oldDormitoryId);
                            $this->updateDormitoryOccupancy($updateData['dormitory_id']);
                        }
                        // 如果不存在记录且新增住宿，直接创建新记录
                        elseif (!$resident && $student->dormitory_status == 0) {
                            $newResident = new \app\model\Resident();
                            $newResident->save([
                                'dormitory_id' => $updateData['dormitory_id'],
                                'student_name' => $student->name,
                                'student_number' => $student->student_number,
                                'gender' => $student->gender,
                                'phone' => $student->student_phone ?? '',
                                'check_in_time' => date('Y-m-d H:i:s'),
                                'status' => 1, // 在住
                                'remark' => '批量操作分配宿舍'
                            ]);

                            // 更新宿舍入住状态
                            $this->updateDormitoryOccupancy($updateData['dormitory_id']);
                        }
                    }
                }
            }

            // 记录操作日志
            foreach ($ids as $studentId) {
                $log = new StudentArchiveLog();
                $log->student_id = $studentId;
                $log->operation_type = '批量更新';
                $log->operation_detail = '批量更新学生档案';
                $log->operation_time = date('Y-m-d H:i:s');
                $log->operator = Request::param('operatorName', '系统');
                $log->save();
            }

            // 如果班级变更，更新班级学生数量
            if ($classChanged) {
                // 更新旧班级的学生数量
                foreach ($oldClassIds as $oldClassId) {
                    $oldClass = SchoolClass::find($oldClassId);
                    if ($oldClass) {
                        $oldStudentCount = StudentArchive::where('class_id', $oldClassId)->count();
                        $oldClass->student_count = $oldStudentCount;
                        $oldClass->save();
                    }
                }

                // 更新新班级的学生数量
                $newStudentCount = StudentArchive::where('class_id', $newClassId)->count();
                $class->student_count = $newStudentCount;
                $class->save();
            }

            Db::commit();
            return $this->success(['affected' => $affectedRows], '批量更新成功，影响' . $affectedRows . '条记录');
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error('批量更新失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 学生转校
     * 
     * @return \think\Response
     */
    // public function transferSchool()
    // {
    //     // 获取请求参数
    //     $data = $this->getInputData('post');

    //     try {
    //         // 验证数据
    //         $this->validate->scene('transfer_school')->check($data);
    //     } catch (ValidateException $e) {
    //         return $this->error($e->getMessage());
    //     }

    //     // 开启事务
    //     Db::startTrans();
    //     try {
    //         // 查询学生信息
    //         $students = StudentArchive::whereIn('id', $data['ids'])->select();
    //         if ($students->isEmpty()) {
    //             return $this->error('未找到有效的学生信息', null, 404);
    //         }

    //         // 更新学生状态为转学
    //         foreach ($students as $student) {
    //             // 保存原状态
    //             $oldStatus = $student->student_status_text;

    //             // 更新状态
    //             $student->student_status = StudentArchive::STUDENT_STATUS_TRANSFERRED;
    //             $student->save();

    //             // 记录转学日志
    //             $newStatus = $student->student_status_text;
    //             $this->createOperationLog(
    //                 $student->id,
    //                 '转校',
    //                 "学生从【{$oldStatus}】状态转校到【{$data['transfer_to_school']}】，原因：{$data['transfer_reason']}，日期：{$data['transfer_date']}"
    //             );
    //         }

    //         // 提交事务
    //         Db::commit();

    //         return $this->success(null, '转校操作成功');
    //     } catch (\Exception $e) {
    //         // 回滚事务
    //         Db::rollback();
    //         return $this->error('转校操作失败：' . $e->getMessage(), null, 500);
    //     }
    // }

    /**
     * 学生转班
     * 
     * @return \think\Response
     */
    public function transferClass()
    {
        // 获取请求参数
        $data = $this->getInputData('post');

        try {
            // 验证数据
            $this->validate->scene('transfer_class')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 查询目标班级是否存在
        $targetClass = SchoolClass::find($data['target_class_id']);
        if (!$targetClass) {
            return $this->error('目标班级不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 查询学生信息
            $students = StudentArchive::alias('s')
                ->leftJoin('class c', 's.class_id = c.id')
                ->field('s.*, c.name as class_name')
                ->whereIn('s.id', $data['ids'])
                ->select();

            if ($students->isEmpty()) {
                return $this->error('未找到有效的学生信息', null, 404);
            }

            // 更新学生班级
            foreach ($students as $student) {
                // 保存原班级
                $oldClassName = $student->class_name ?? '无班级';

                // 更新班级
                $student->class_id = $data['target_class_id'];
                $student->save();

                // 记录转班日志
                $this->createOperationLog(
                    $student->id,
                    '转班',
                    "学生从【{$oldClassName}】转入【{$targetClass->name}】，原因：{$data['transfer_reason']}，日期：{$data['transfer_date']}"
                );
            }

            // 提交事务
            Db::commit();

            return $this->success(null, '转班操作成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('转班操作失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 学生转入
     * 
     * @return \think\Response
     */
    public function transferIn()
    {
        // 获取请求参数
        $data = $this->getInputData('post');

        try {
            // 验证数据
            $this->validate->scene('transfer_in')->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 检查班级是否存在
        $class = SchoolClass::find($data['student_info']['class_id']);
        if (!$class) {
            return $this->error('班级不存在', null, 404);
        }

        // 开启事务
        Db::startTrans();
        try {
            // 手动检查身份证号和学籍号是否重复
            $studentInfo = $data['student_info'];

            if (!empty($studentInfo['id_number'])) {
                $existingIdNumber = StudentArchive::where('id_number', $studentInfo['id_number'])->find();
                if ($existingIdNumber) {
                    return $this->error('身份证号已存在，请检查后重试');
                }
            }

            if (!empty($studentInfo['student_number'])) {
                $existingStudentNumber = StudentArchive::where('student_number', $studentInfo['student_number'])->find();
                if ($existingStudentNumber) {
                    return $this->error('学籍号已存在，请检查后重试');
                }
            }

            // 检查宿舍信息（如果有）
            if (!empty($studentInfo['dormitory_id'])) {
                $dormitory = Dormitory::findOrEmpty($studentInfo['dormitory_id']);
                if ($dormitory->isEmpty()) {
                    return $this->error('所选宿舍不存在');
                }

                // 自动填充宿舍楼信息
                $studentInfo['building_id'] = $dormitory['building_id'];
                $studentInfo['floor'] = $dormitory['floor'];
                $studentInfo['room_number'] = $dormitory['room_number'];
                $studentInfo['dormitory_status'] = 1; // 住宿
            } else {
                // 确保住宿状态为不住宿
                $studentInfo['dormitory_status'] = 0;
            }

            // 创建学生档案
            $student = new StudentArchive();
            $student->save($studentInfo);

            // 如果学生分配了宿舍，同步创建住宿人员记录
            if (!empty($studentInfo['dormitory_id']) && $studentInfo['dormitory_status'] == 1) {
                // 创建住宿人员记录
                $resident = new \app\model\Resident();
                $resident->save([
                    'dormitory_id' => $studentInfo['dormitory_id'],
                    'student_name' => $studentInfo['name'],
                    'student_number' => $studentInfo['student_number'],
                    'gender' => $studentInfo['gender'],
                    'phone' => $studentInfo['student_phone'] ?? '',
                    'check_in_time' => date('Y-m-d H:i:s'),
                    'status' => 1, // 在住
                    'remark' => '转入学生自动创建'
                ]);

                // 更新宿舍入住状态
                $this->updateDormitoryOccupancy($studentInfo['dormitory_id']);
            }

            // 记录转入日志
            $this->createOperationLog(
                $student->id,
                '转入',
                "学生从【{$data['original_school']}】转入，原因：{$data['transfer_reason']}，日期：{$data['transfer_date']}"
            );

            // 提交事务
            Db::commit();

            return $this->success(['id' => $student->id], '转入操作成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 处理数据库唯一约束异常
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                if (strpos($e->getMessage(), 'idx_id_number') !== false) {
                    return $this->error('身份证号已存在，请检查后重试');
                } elseif (strpos($e->getMessage(), 'idx_student_number') !== false) {
                    return $this->error('学籍号已存在，请检查后重试');
                }
            }

            return $this->error('转入操作失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 获取操作日志
     * 
     * @param int $studentId 学生ID
     * @return \think\Response
     */
    public function getOperationLogs($studentId)
    {
        // 查询学生是否存在
        $student = StudentArchive::find($studentId);
        if (!$student) {
            return $this->error('学生不存在', null, 404);
        }

        // 查询操作日志
        $logs = StudentArchiveLog::where('student_id', $studentId)
            ->order('operation_time DESC')
            ->select()
            ->toArray();

        return $this->success($logs);
    }

    /**
     * 获取班级列表
     * 
     * @return \think\Response
     */
    public function getClassList()
    {
        $classList = SchoolClass::field('id, name')->select();
        return $this->success($classList);
    }

    /**
     * 获取年级列表
     * 
     * @return \think\Response
     */
    public function getGradeList()
    {
        $gradeList = Grade::where('status', Grade::STATUS_ENABLED)
            ->field('id, name')
            ->select();
        return $this->success($gradeList);
    }

    /**
     * 获取专业列表
     * 
     * @return \think\Response
     */
    public function getMajorList()
    {
        $majorList = Major::where('status', 1)
            ->field('id, name, grade_id')
            ->select();
        return $this->success($majorList);
    }

    /**
     * 创建操作日志
     * 
     * @param int $studentId 学生ID
     * @param string $operationType 操作类型
     * @param string $operationDetail 操作详情
     * @return StudentArchiveLog
     */
    protected function createOperationLog($studentId, $operationType, $operationDetail)
    {
        $username = request()->userInfo['username'];
        $log = new StudentArchiveLog();
        $log->student_id = $studentId;
        $log->operation_type = $operationType;
        $log->operation_detail = $operationDetail;
        $log->operation_time = date('Y-m-d H:i:s');
        $log->operator = $username;
        $log->save();

        return $log;
    }

    /**
     * 导出学生档案
     * 
     * @return \think\Response
     */
    public function export()
    {
        // 获取筛选条件
        $name = Request::param('name', '', 'trim');
        $idNumber = Request::param('idNumber', '', 'trim');
        $studentNumber = Request::param('studentNumber', '', 'trim');
        $classId = Request::param('classId', '', 'intval');
        $majorId = Request::param('majorId', '', 'intval');
        $gradeId = Request::param('gradeId', '', 'intval');
        $studentStatus = Request::param('studentStatus', '', 'intval');

        // 构建查询
        $query = StudentArchive::alias('s')
            ->leftJoin('class c', 's.class_id = c.id')
            ->leftJoin('major m', 's.major_id = m.id')
            ->leftJoin('grade g', 's.grade_id = g.id')
            ->field('s.*, c.name as class_name, m.name as major_name, g.name as grade_name');

        // 应用筛选条件
        if (!empty($name)) {
            $query = $query->where('s.name', 'like', "%{$name}%");
        }

        if (!empty($idNumber)) {
            $query = $query->where('s.id_number', 'like', "%{$idNumber}%");
        }

        if (!empty($studentNumber)) {
            $query = $query->where('s.student_number', 'like', "%{$studentNumber}%");
        }

        if (!empty($classId)) {
            $query = $query->where('s.class_id', $classId);
        }

        if (!empty($majorId)) {
            $query = $query->where('s.major_id', $majorId);
        }

        if (!empty($gradeId)) {
            $query = $query->where('s.grade_id', $gradeId);
        }

        if ($studentStatus !== '') {
            $query = $query->where('s.student_status', $studentStatus);
        }

        // 获取数据
        $list = $query->order('s.id ASC')->select();

        if ($list->isEmpty()) {
            return $this->error('没有符合条件的数据', null, 404);
        }

        // 创建Excel对象
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // 设置表头
        $sheet->setCellValue('A1', '序号');
        $sheet->setCellValue('B1', '姓名');
        $sheet->setCellValue('C1', '性别');
        $sheet->setCellValue('D1', '出生日期');
        $sheet->setCellValue('E1', '民族');
        $sheet->setCellValue('F1', '身份证号');
        $sheet->setCellValue('G1', '户籍所在地');
        $sheet->setCellValue('H1', '入学时间');
        $sheet->setCellValue('I1', '学籍号');
        $sheet->setCellValue('J1', '班级');
        $sheet->setCellValue('K1', '年级');
        $sheet->setCellValue('L1', '专业');
        $sheet->setCellValue('M1', '学制');
        $sheet->setCellValue('N1', '招生季节');
        $sheet->setCellValue('O1', '学生类别');
        $sheet->setCellValue('P1', '学习形式');
        $sheet->setCellValue('Q1', '政治面貌');
        $sheet->setCellValue('R1', '户口性质');
        $sheet->setCellValue('S1', '学生居住地类型');
        $sheet->setCellValue('T1', '毕业院校');
        $sheet->setCellValue('U1', '联系方式（学生）');
        $sheet->setCellValue('V1', '监护人关系');
        $sheet->setCellValue('W1', '监护人姓名');
        $sheet->setCellValue('X1', '监护人联系电话');
        $sheet->setCellValue('Y1', '学籍状态');
        $sheet->setCellValue('Z1', '住宿状态');
        $sheet->setCellValue('AA1', '宿舍号');
        $sheet->setCellValue('AB1', '备注');

        // 填充数据
        $row = 2;
        foreach ($list as $key => $student) {
            $sheet->setCellValue('A' . $row, $key + 1);
            $sheet->setCellValue('B' . $row, $student->name);
            $sheet->setCellValue('C' . $row, $student->gender_text);
            $sheet->setCellValue('D' . $row, $student->birth_date);
            $sheet->setCellValue('E' . $row, $student->nation);
            $sheet->setCellValue('F' . $row, $student->id_number);
            $sheet->setCellValue('G' . $row, $student->residence_location);
            $sheet->setCellValue('H' . $row, $student->admission_date);
            $sheet->setCellValue('I' . $row, $student->student_number);
            $sheet->setCellValue('J' . $row, $student->class_name);
            $sheet->setCellValue('K' . $row, $student->grade_name);
            $sheet->setCellValue('L' . $row, $student->major_name);
            $sheet->setCellValue('M' . $row, $student->education_system);
            $sheet->setCellValue('N' . $row, $student->recruitment_season);
            $sheet->setCellValue('O' . $row, $student->student_type);
            $sheet->setCellValue('P' . $row, $student->study_form);
            $sheet->setCellValue('Q' . $row, $student->political_status);
            $sheet->setCellValue('R' . $row, $student->household_type);
            $sheet->setCellValue('S' . $row, $student->residence_type);
            $sheet->setCellValue('T' . $row, $student->graduation_school);
            $sheet->setCellValue('U' . $row, $student->student_phone);
            $sheet->setCellValue('V' . $row, $student->guardian_relation);
            $sheet->setCellValue('W' . $row, $student->guardian_name);
            $sheet->setCellValue('X' . $row, $student->guardian_phone);
            $sheet->setCellValue('Y' . $row, $student->student_status_text);
            $sheet->setCellValue('Z' . $row, $student->dormitory_status_text);
            $sheet->setCellValue('AA' . $row, $student->dormitory_number);
            $sheet->setCellValue('AB' . $row, $student->remark);
            $row++;
        }

        // 设置列宽
        foreach (range('A', 'Z') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->getColumnDimension('AA')->setAutoSize(true);
        $sheet->getColumnDimension('AB')->setAutoSize(true);

        // 生成文件
        $writer = new Xlsx($spreadsheet);
        $filename = '学生档案导出_' . date('YmdHis') . '.xlsx';

        // 设置头信息
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename=' . $filename);
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    /**
     * 下载导入模板
     * 
     * @return \think\Response
     */
    public function downloadTemplate()
    {
        // 创建Excel对象
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // 设置表头
        $sheet->setCellValue('A1', '姓名*');
        $sheet->setCellValue('B1', '性别*(男/女)');
        $sheet->setCellValue('C1', '出生日期*(YYYY-MM-DD)');
        $sheet->setCellValue('D1', '民族*');
        $sheet->setCellValue('E1', '身份证号*');
        $sheet->setCellValue('F1', '户籍所在地*');
        $sheet->setCellValue('G1', '入学时间*(YYYY-MM-DD)');
        $sheet->setCellValue('H1', '学籍号*');
        $sheet->setCellValue('I1', '班级ID*');
        $sheet->setCellValue('J1', '年级ID*');
        $sheet->setCellValue('K1', '专业ID*');
        $sheet->setCellValue('L1', '学制');
        $sheet->setCellValue('M1', '招生季节');
        $sheet->setCellValue('N1', '学生类别');
        $sheet->setCellValue('O1', '学习形式');
        $sheet->setCellValue('P1', '政治面貌');
        $sheet->setCellValue('Q1', '户口性质');
        $sheet->setCellValue('R1', '学生居住地类型');
        $sheet->setCellValue('S1', '毕业院校');
        $sheet->setCellValue('T1', '联系方式（学生）');
        $sheet->setCellValue('U1', '疾病史');
        $sheet->setCellValue('V1', '过敏史');
        $sheet->setCellValue('W1', '监护人关系');
        $sheet->setCellValue('X1', '监护人姓名');
        $sheet->setCellValue('Y1', '监护人联系电话');
        $sheet->setCellValue('Z1', '监护人职业');
        $sheet->setCellValue('AA1', '监护人家庭地址');
        $sheet->setCellValue('AB1', '心理评估');
        $sheet->setCellValue('AC1', '备注');
        $sheet->setCellValue('AD1', '学籍状态*(1:在校,2:转学,3:休学,4:复学,5:毕业)');
        $sheet->setCellValue('AE1', '住宿状态*(0:不住宿,1:住宿)');
        $sheet->setCellValue('AF1', '宿舍号');

        // 获取班级、年级和专业列表（供参考）
        $classes = SchoolClass::column('name', 'id');
        $grades = Grade::column('name', 'id');
        $majors = Major::column('name', 'id');

        // 添加帮助信息
        $sheet->setCellValue('AH1', '可用班级ID参考:');
        $sheet->setCellValue('AI1', '可用年级ID参考:');
        $sheet->setCellValue('AJ1', '可用专业ID参考:');

        $row = 2;
        foreach ($classes as $id => $name) {
            $sheet->setCellValue('AH' . $row, $id . ' - ' . $name);
            $row++;
        }

        $row = 2;
        foreach ($grades as $id => $name) {
            $sheet->setCellValue('AI' . $row, $id . ' - ' . $name);
            $row++;
        }

        $row = 2;
        foreach ($majors as $id => $name) {
            $sheet->setCellValue('AJ' . $row, $id . ' - ' . $name);
            $row++;
        }

        // 设置列宽
        foreach (range('A', 'Z') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->getColumnDimension('AA')->setAutoSize(true);
        $sheet->getColumnDimension('AB')->setAutoSize(true);
        $sheet->getColumnDimension('AC')->setAutoSize(true);
        $sheet->getColumnDimension('AD')->setAutoSize(true);
        $sheet->getColumnDimension('AE')->setAutoSize(true);
        $sheet->getColumnDimension('AF')->setAutoSize(true);
        $sheet->getColumnDimension('AH')->setAutoSize(true);
        $sheet->getColumnDimension('AI')->setAutoSize(true);
        $sheet->getColumnDimension('AJ')->setAutoSize(true);

        // 生成文件
        $writer = new Xlsx($spreadsheet);
        $filename = '学生档案导入模板.xlsx';

        // 设置头信息
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename=' . $filename);
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    /**
     * 导入学生档案
     * 
     * @return \think\Response
     */
    public function import()
    {
        // 获取上传的文件
        $file = Request::file('file');
        if (!$file) {
            return $this->error('请上传文件');
        }

        // 校验文件
        try {
            validate(['file' => [
                'fileSize' => 10 * 1024 * 1024, // 10MB
                'fileExt' => 'xlsx,xls',
                'fileMime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel'
            ]])->check(['file' => $file]);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 保存文件到临时目录
        $saveName = \think\facade\Filesystem::disk('public')->putFile('import', $file);
        $filePath = public_path() . 'storage/' . $saveName;

        // 读取Excel
        try {
            $reader = IOFactory::createReader(IOFactory::identify($filePath));
            $spreadsheet = $reader->load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            // 移除表头
            array_shift($rows);

            // 验证数据
            if (empty($rows)) {
                return $this->error('导入文件中没有数据');
            }

            // 开启事务
            Db::startTrans();
            $successCount = 0;
            $errorCount = 0;
            $errors = [];

            foreach ($rows as $key => $row) {
                // 构造数据
                $data = [
                    'name' => $row[0] ?? '',
                    'gender' => ($row[1] == '男') ? StudentArchive::GENDER_MALE : StudentArchive::GENDER_FEMALE,
                    'birth_date' => $row[2] ?? '',
                    'nation' => $row[3] ?? '',
                    'id_number' => $row[4] ?? '',
                    'residence_location' => $row[5] ?? '',
                    'admission_date' => $row[6] ?? '',
                    'student_number' => $row[7] ?? '',
                    'class_id' => $row[8] ?? 0,
                    'grade_id' => $row[9] ?? 0,
                    'major_id' => $row[10] ?? 0,
                    'education_system' => $row[11] ?? '',
                    'recruitment_season' => $row[12] ?? '',
                    'student_type' => $row[13] ?? '',
                    'study_form' => $row[14] ?? '',
                    'political_status' => $row[15] ?? '',
                    'household_type' => $row[16] ?? '',
                    'residence_type' => $row[17] ?? '',
                    'graduation_school' => $row[18] ?? '',
                    'student_phone' => $row[19] ?? '',
                    'disease_history' => $row[20] ?? '',
                    'allergy_history' => $row[21] ?? '',
                    'guardian_relation' => $row[22] ?? '',
                    'guardian_name' => $row[23] ?? '',
                    'guardian_phone' => $row[24] ?? '',
                    'guardian_occupation' => $row[25] ?? '',
                    'guardian_address' => $row[26] ?? '',
                    'psychological_assessment' => $row[27] ?? '',
                    'remark' => $row[28] ?? '',
                    'student_status' => $row[29] ?? StudentArchive::STUDENT_STATUS_IN_SCHOOL,
                    'dormitory_status' => $row[30] ?? StudentArchive::DORMITORY_STATUS_NO,
                    'dormitory_number' => $row[31] ?? ''
                ];

                // 使用验证器验证单行数据
                try {
                    $this->validate->scene('add')->check($data);

                    // 查询班级是否存在
                    $class = SchoolClass::find($data['class_id']);
                    if (!$class) {
                        throw new \Exception('班级不存在');
                    }

                    // 创建学生档案
                    $student = new StudentArchive();
                    $student->save($data);

                    // 记录操作日志
                    $this->createOperationLog($student->id, '导入', '批量导入学生档案');

                    $successCount++;
                } catch (\Exception $e) {
                    $errorCount++;
                    $errors[] = "第" . ($key + 2) . "行：" . $e->getMessage();
                }
            }

            // 提交事务
            Db::commit();

            // 删除临时文件
            if (file_exists($filePath)) {
                unlink($filePath);
            }

            return $this->success([
                'success_count' => $successCount,
                'error_count' => $errorCount,
                'errors' => $errors
            ], "导入完成，成功：{$successCount}条，失败：{$errorCount}条");
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 删除临时文件
            if (file_exists($filePath)) {
                unlink($filePath);
            }

            return $this->error('导入失败：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 批量导入学生档案
     * 
     * @return \think\Response
     */
    public function batchImport()
    {
        // 获取请求参数
        $data = $this->getInputData('post');

        // 校验数据结构
        if (empty($data['students']) || !is_array($data['students'])) {
            return $this->error('学生数据不能为空且必须是数组格式');
        }

        // 开始验证
        $total = count($data['students']);
        $validData = [];
        $errors = [];

        // 第一阶段：验证所有数据
        foreach ($data['students'] as $index => $studentData) {
            try {
                // 处理字段映射
                $archiveData = $this->mapStudentFields($studentData);

                // 对必填字段进行验证
                $this->validateStudentData($archiveData, $studentData);

                // 保存有效数据
                $validData[] = $archiveData;
            } catch (\Exception $e) {
                // 记录错误
                $errors[] = [
                    'index' => $index,
                    'row' => $index + 1, // 给用户看的行号从1开始
                    'reason' => $e->getMessage(),
                    'data' => $studentData
                ];
            }
        }

        // 如果有任何错误，返回错误信息而不执行导入
        if (!empty($errors)) {
            return $this->error('导入前数据校验失败，请修正后重试', [
                'total' => $total,
                'validCount' => count($validData),
                'errorCount' => count($errors),
                'errors' => $errors
            ]);
        }

        // 第二阶段：全部数据校验通过，执行实际导入
        $successCount = 0;

        // 开启事务
        Db::startTrans();

        try {
            // 执行导入
            foreach ($validData as $data) {
                // 创建或更新学生
                $student = $this->createOrUpdateStudent($data);
                $successCount++;
            }

            // 提交事务
            Db::commit();

            return $this->success([
                'total' => $total,
                'success' => $successCount
            ], "导入成功，共导入{$successCount}条记录");
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            return $this->error('导入过程中发生错误：' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 验证学生数据
     * 
     * @param array $archiveData 处理后的数据
     * @param array $originalData 原始数据
     * @throws \Exception 验证失败时抛出异常
     */
    private function validateStudentData($archiveData, $originalData)
    {
        // 验证必填字段
        $requiredFields = [
            'name' => '姓名',
            'gender' => '性别',
            'id_number' => '身份证号',
            'student_number' => '学籍号'
        ];

        foreach ($requiredFields as $field => $label) {
            if (empty($archiveData[$field])) {
                throw new \Exception("{$label}不能为空");
            }
        }

        // 验证身份证号格式
        // if (!empty($archiveData['id_number']) && strlen($archiveData['id_number']) != 18) {
        //     throw new \Exception("身份证号必须为18位");
        // }

        // 验证班级、年级、专业是否存在
        if (empty($archiveData['class_id'])) {
            if (empty($originalData['className'])) {
                throw new \Exception("班级不能为空");
            } else {
                throw new \Exception("班级「{$originalData['className']}」不存在");
            }
        }

        if (empty($archiveData['grade_id'])) {
            if (empty($originalData['gradeName'])) {
                throw new \Exception("年级不能为空");
            } else {
                throw new \Exception("年级「{$originalData['gradeName']}」不存在");
            }
        }

        if (empty($archiveData['major_id'])) {
            if (empty($originalData['majorName'])) {
                throw new \Exception("专业不能为空");
            } else {
                throw new \Exception("专业「{$originalData['majorName']}」不存在");
            }
        }

        // 验证学籍号是否重复（对新增记录）
        if (!empty($archiveData['student_number'])) {
            $existingStudent = StudentArchive::where('student_number', $archiveData['student_number'])->find();
            if ($existingStudent && (!isset($archiveData['id']) || $existingStudent->id != $archiveData['id'])) {
                throw new \Exception("学籍号「{$archiveData['student_number']}」已存在");
            }
        }

        // 验证身份证号是否重复（对新增记录）
        if (!empty($archiveData['id_number'])) {
            $existingStudent = StudentArchive::where('id_number', $archiveData['id_number'])->find();
            if ($existingStudent && (!isset($archiveData['id']) || $existingStudent->id != $archiveData['id'])) {
                throw new \Exception("身份证号「{$archiveData['id_number']}」已存在");
            }
        }

        // 如果是更新记录，验证记录是否存在
        if (isset($archiveData['id']) && $archiveData['id'] > 0) {
            $student = StudentArchive::find($archiveData['id']);
            if (!$student) {
                throw new \Exception("ID为{$archiveData['id']}的学生不存在");
            }
        }

        // 验证日期格式
        $dateFields = [
            'birth_date' => '出生日期',
            'admission_date' => '入学时间'
        ];

        foreach ($dateFields as $field => $label) {
            if (!empty($archiveData[$field])) {
                if (!$this->isValidDate($archiveData[$field])) {
                    throw new \Exception("{$label}格式错误：{$archiveData[$field]}，应为YYYY-MM-DD格式");
                }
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
     * 创建或更新学生记录
     * 
     * @param array $data 学生数据
     * @return StudentArchive
     */
    private function createOrUpdateStudent($data)
    {
        // 查找是否存在相同学籍号或身份证号的学生
        $student = null;
        if (!empty($data['student_number'])) {
            $student = StudentArchive::where('student_number', $data['student_number'])->find();
        }

        if (!$student && !empty($data['id_number'])) {
            $student = StudentArchive::where('id_number', $data['id_number'])->find();
        }

        if ($student) {
            // 更新现有学生记录
            // 防止唯一字段重复检查
            if ($student->id_number === $data['id_number']) {
                unset($data['id_number']);
            }
            if ($student->student_number === $data['student_number']) {
                unset($data['student_number']);
            }

            $student->save($data);

            // 记录操作日志
            $this->createOperationLog($student->id, '批量导入', '更新学生档案');
        } else {
            // 创建新的学生记录
            $student = new StudentArchive();
            $student->save($data);

            // 记录操作日志
            $this->createOperationLog($student->id, '批量导入', '新增学生档案');
        }

        return $student;
    }

    /**
     * 返回部分成功的结果
     * 
     * @param mixed $data 数据
     * @param string $msg 消息
     * @param int $code 状态码
     * @return \think\Response
     */
    protected function partialSuccess($data, $msg = '', $code = 207)
    {
        return json([
            'success' => true,
            'partial_success' => true,
            'message' => $msg,
            'data' => $data,
            'code' => $code
        ]);
    }

    /**
     * 映射学生字段
     * 
     * @param array $data 原始数据
     * @return array 处理后的数据
     */
    private function mapStudentFields($data)
    {
        $result = [];

        // 基础字段映射
        $fieldMap = [
            'name' => 'name',
            'gender' => 'gender',
            'birthDate' => 'birth_date',
            'nation' => 'nation',
            'idNumber' => 'id_number',
            'residenceLocation' => 'residence_location',
            'admissionDate' => 'admission_date',
            'studentNumber' => 'student_number',
            'studentStatus' => 'student_status',
            'guardianRelation' => 'guardian_relation',
            'guardianName' => 'guardian_name',
            'guardianPhone' => 'guardian_phone',
            'guardianOccupation' => 'guardian_occupation',
            'guardianAddress' => 'guardian_address',
            'diseaseHistory' => 'disease_history',
            'allergyHistory' => 'allergy_history',
            'psychologicalAssessment' => 'psychological_assessment',
            'remark' => 'remark',
            'student_phone' => 'student_phone',
            'political_status' => 'political_status',
            'household_type' => 'household_type',
            'residence_type' => 'residence_type',
            'education_system' => 'education_system',
            'recruitment_season' => 'recruitment_season',
            'student_type' => 'student_type',
            'graduation_school' => 'graduation_school',
            'study_form' => 'study_form'
        ];

        foreach ($fieldMap as $sourceKey => $targetKey) {
            if (isset($data[$sourceKey])) {
                $result[$targetKey] = $data[$sourceKey];
            }
        }

        // 设置默认值
        if (!isset($result['dormitory_status'])) {
            $result['dormitory_status'] = StudentArchive::DORMITORY_STATUS_NO;
        }

        // 根据班级名称查找班级ID
        if (!empty($data['className'])) {
            $class = SchoolClass::where('name', $data['className'])->find();
            if (!$class) {
                throw new \Exception("班级不存在: " . $data['className']);
            }
            $result['class_id'] = $class->id;
        }

        // 根据年级名称查找年级ID
        if (!empty($data['gradeName'])) {
            $grade = Grade::where('name', $data['gradeName'])->find();
            if (!$grade) {
                throw new \Exception("年级不存在: " . $data['gradeName']);
            }
            $result['grade_id'] = $grade->id;
        }

        // 根据专业名称查找专业ID
        if (!empty($data['majorName'])) {
            $major = Major::where('name', $data['majorName'])->find();
            if (!$major) {
                throw new \Exception("专业不存在: " . $data['majorName']);
            }
            $result['major_id'] = $major->id;
        }

        return $result;
    }

    /**
     * 获取宿舍楼列表
     */
    public function getDormitoryBuildings()
    {
        // 获取所有启用的宿舍楼
        $buildings = Building::where('status', 1)
            ->field('id, building_number, floors, room_count, status, remark')
            ->order('building_number', 'asc')
            ->select();

        return $this->success($buildings);
    }

    /**
     * 获取宿舍楼层列表
     * @param int $buildingId 宿舍楼ID
     */
    public function getDormitoryFloors($buildingId)
    {
        // 验证宿舍楼ID
        if (empty($buildingId) || !is_numeric($buildingId)) {
            return $this->error('宿舍楼ID无效');
        }

        // 查询宿舍楼
        $building = Building::findOrEmpty($buildingId);
        if ($building->isEmpty()) {
            return $this->error('宿舍楼不存在');
        }

        // 生成楼层列表
        $floors = [];
        for ($i = 1; $i <= $building['floors']; $i++) {
            $floors[] = [
                'floor' => $i,
                'building_id' => $buildingId
            ];
        }

        return $this->success($floors);
    }

    /**
     * 获取宿舍房间列表
     * @param int $buildingId 宿舍楼ID
     * @param int $floor 楼层
     */
    public function getDormitoryRooms()
    {
        // 获取参数
        $params = $this->getInputData();
        $buildingId = isset($params['building_id']) ? intval($params['building_id']) : 0;
        $floor = isset($params['floor']) ? intval($params['floor']) : 0;
        $search = $params['search'] ?? '';

        // 验证参数
        if (empty($buildingId)) {
            return $this->error('宿舍楼ID不能为空');
        }

        if (empty($floor)) {
            return $this->error('楼层不能为空');
        }

        // 查询指定宿舍楼和楼层的房间
        $query = Dormitory::where('building_id', $buildingId)
            ->where('floor', $floor)
            ->where('status', 1);

        // 如果有搜索关键字，添加搜索条件
        if (!empty($search)) {
            $query->where('room_number', 'like', "%{$search}%");
        }

        // 获取房间列表
        $rooms = $query->field('id, building_id, floor, room_number, occupancy_status, capacity, occupied_count, status')
            ->order('room_number', 'asc')
            ->select();

        return $this->success($rooms);
    }

    /**
     * 获取宿舍详情
     * @param int $dormitoryId 宿舍ID
     */
    public function getDormitoryDetail($dormitoryId)
    {
        // 验证宿舍ID
        if (empty($dormitoryId) || !is_numeric($dormitoryId)) {
            return $this->error('宿舍ID无效');
        }

        // 查询宿舍详情
        $dormitory = Dormitory::with(['building' => function ($query) {
            $query->field('id, building_number');
        }])->findOrEmpty($dormitoryId);

        if ($dormitory->isEmpty()) {
            return $this->error('宿舍不存在');
        }

        return $this->success($dormitory);
    }

    /**
     * 更新宿舍入住状态
     * @param int $dormitoryId 宿舍ID
     */
    private function updateDormitoryOccupancy($dormitoryId)
    {
        $dormitory = \app\model\Dormitory::findOrEmpty($dormitoryId);
        if ($dormitory->isEmpty()) {
            return;
        }

        // 计算在住人数
        $occupiedCount = \app\model\Resident::where('dormitory_id', $dormitoryId)
            ->where('status', 1)
            ->count();

        // 确定入住状态
        if ($occupiedCount <= 0) {
            $occupancyStatus = \app\model\Dormitory::OCCUPANCY_STATUS_VACANT;
        } elseif ($occupiedCount >= $dormitory['capacity']) {
            $occupancyStatus = \app\model\Dormitory::OCCUPANCY_STATUS_FULL;
        } else {
            $occupancyStatus = \app\model\Dormitory::OCCUPANCY_STATUS_PARTIAL;
        }

        // 更新宿舍信息
        $dormitory->save([
            'occupied_count' => $occupiedCount,
            'occupancy_status' => $occupancyStatus
        ]);
    }
}
