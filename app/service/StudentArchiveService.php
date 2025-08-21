<?php

namespace app\service;

use app\model\StudentArchive;
use app\model\OperationLog;
use app\model\ClassInfo;
use think\facade\Db;
use think\facade\Cache;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\IOFactory;

class StudentArchiveService
{
    /**
     * 批量更新学生档案
     */
    public function batchUpdate($ids, $updateData)
    {
        // 检查班级ID，如果有班级ID，也要更新班级名称
        if (isset($updateData['class_id'])) {
            $classInfo = ClassInfo::find($updateData['class_id']);
            if ($classInfo) {
                $updateData['class_name'] = $classInfo['name'];
            }
        }

        // 更新时间
        $updateData['update_time'] = date('Y-m-d H:i:s');

        // 批量更新
        Db::name('student_archive')->whereIn('id', $ids)->update($updateData);

        // 记录操作日志
        foreach ($ids as $id) {
            OperationLog::create([
                'student_id' => $id,
                'operation_type' => '批量修改',
                'operation_detail' => '批量修改学生档案',
                'operation_time' => date('Y-m-d H:i:s'),
                'operator' => session('admin_name') ?: '管理员'
            ]);
        }

        return true;
    }

    /**
     * 学生转校处理
     */
    public function transferSchool($ids, $transferToSchool, $transferReason, $transferDate)
    {
        // 开启事务
        Db::startTrans();
        try {
            // 更新学生状态为转学
            Db::name('student_archive')->whereIn('id', $ids)->update([
                'student_status' => 2, // 转学状态
                'update_time' => date('Y-m-d H:i:s')
            ]);

            // 记录操作日志
            foreach ($ids as $id) {
                OperationLog::create([
                    'student_id' => $id,
                    'operation_type' => '转校',
                    'operation_detail' => "转校至{$transferToSchool}，原因：{$transferReason}，日期：{$transferDate}",
                    'operation_time' => date('Y-m-d H:i:s'),
                    'operator' => session('admin_name') ?: '管理员'
                ]);
            }

            // 清除缓存
            Cache::tag('student_archive')->clear();

            Db::commit();
            return true;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 学生转班处理
     */
    public function transferClass($ids, $targetClassId, $transferReason, $transferDate)
    {
        // 获取目标班级信息
        $classInfo = ClassInfo::find($targetClassId);
        if (!$classInfo) {
            throw new \Exception('目标班级不存在');
        }

        // 开启事务
        Db::startTrans();
        try {
            // 更新学生班级
            Db::name('student_archive')->whereIn('id', $ids)->update([
                'class_id' => $targetClassId,
                'class_name' => $classInfo['name'],
                'update_time' => date('Y-m-d H:i:s')
            ]);

            // 记录操作日志
            foreach ($ids as $id) {
                OperationLog::create([
                    'student_id' => $id,
                    'operation_type' => '转班',
                    'operation_detail' => "转入班级{$classInfo['name']}，原因：{$transferReason}，日期：{$transferDate}",
                    'operation_time' => date('Y-m-d H:i:s'),
                    'operator' => session('admin_name') ?: '管理员'
                ]);
            }

            // 清除缓存
            Cache::tag('student_archive')->clear();

            Db::commit();
            return true;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 学生转入处理
     */
    public function transferIn($studentInfo, $transferReason, $originalSchool, $transferDate)
    {
        // 将驼峰命名转为下划线命名
        $studentInfo = $this->convertToUnderScore($studentInfo);

        // 获取班级信息
        $classInfo = ClassInfo::find($studentInfo['class_id']);
        if (!$classInfo) {
            throw new \Exception('班级不存在');
        }

        // 开启事务
        Db::startTrans();
        try {
            // 设置创建时间和更新时间
            $studentInfo['create_time'] = date('Y-m-d H:i:s');
            $studentInfo['update_time'] = date('Y-m-d H:i:s');
            $studentInfo['class_name'] = $classInfo['name'];

            // 新增学生档案
            $studentId = Db::name('student_archive')->insertGetId($studentInfo);

            // 记录操作日志
            OperationLog::create([
                'student_id' => $studentId,
                'operation_type' => '转入',
                'operation_detail' => "从{$originalSchool}转入，原因：{$transferReason}，日期：{$transferDate}",
                'operation_time' => date('Y-m-d H:i:s'),
                'operator' => session('admin_name') ?: '管理员'
            ]);

            // 清除缓存
            Cache::tag('student_archive')->clear();

            Db::commit();
            return true;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 导出学生档案
     */
    public function exportArchives($params)
    {
        // 构建查询条件
        $where = [];
        if (!empty($params['name'])) {
            $where[] = ['name', 'like', '%' . $params['name'] . '%'];
        }
        if (!empty($params['idNumber'])) {
            $where[] = ['id_number', 'like', '%' . $params['idNumber'] . '%'];
        }
        if (!empty($params['studentNumber'])) {
            $where[] = ['student_number', 'like', '%' . $params['studentNumber'] . '%'];
        }
        if (!empty($params['classId'])) {
            $where[] = ['class_id', '=', $params['classId']];
        }
        if (isset($params['studentStatus'])) {
            $where[] = ['student_status', '=', $params['studentStatus']];
        }

        // 查询数据
        $list = Db::name('student_archive')
            ->alias('sa')
            ->leftJoin('class_info ci', 'sa.class_id = ci.id')
            ->where($where)
            ->field('sa.*, ci.name as class_name')
            ->select()
            ->toArray();

        // 处理数据，设置枚举值的文本
        $genderMap = [1 => '男', 2 => '女'];
        $statusMap = [1 => '在校', 2 => '转学', 3 => '休学', 4 => '复学', 5 => '毕业'];
        $dormitoryMap = [0 => '不住宿', 1 => '住宿'];

        foreach ($list as &$item) {
            $item['gender_text'] = isset($genderMap[$item['gender']]) ? $genderMap[$item['gender']] : '';
            $item['student_status_text'] = isset($statusMap[$item['student_status']]) ? $statusMap[$item['student_status']] : '';
            $item['dormitory_status_text'] = isset($dormitoryMap[$item['dormitory_status']]) ? $dormitoryMap[$item['dormitory_status']] : '';
        }

        // 创建Excel对象
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // 设置表头
        $headers = [
            '学生姓名',
            '性别',
            '出生日期',
            '民族',
            '身份证号',
            '户籍所在地',
            '入学时间',
            '学籍号',
            '班级',
            '年级',
            '专业',
            '疾病史',
            '过敏史',
            '监护人关系',
            '监护人姓名',
            '监护人电话',
            '监护人职业',
            '监护人地址',
            '学籍状态',
            '是否住宿',
            '宿舍号'
        ];

        // 将表头写入Excel
        foreach ($headers as $key => $value) {
            $sheet->setCellValue($this->getColumnLetter($key + 1) . '1', $value);
        }

        // 写入数据
        $row = 2;
        foreach ($list as $item) {
            $sheet->setCellValue('A' . $row, $item['name']);
            $sheet->setCellValue('B' . $row, $item['gender_text']);
            $sheet->setCellValue('C' . $row, $item['birth_date']);
            $sheet->setCellValue('D' . $row, $item['nation']);
            $sheet->setCellValue('E' . $row, $item['id_number']);
            $sheet->setCellValue('F' . $row, $item['residence_location']);
            $sheet->setCellValue('G' . $row, $item['admission_date']);
            $sheet->setCellValue('H' . $row, $item['student_number']);
            $sheet->setCellValue('I' . $row, $item['class_name']);
            $sheet->setCellValue('J' . $row, $item['grade']);
            $sheet->setCellValue('K' . $row, $item['major']);
            $sheet->setCellValue('L' . $row, $item['disease_history'] ?? '');
            $sheet->setCellValue('M' . $row, $item['allergy_history'] ?? '');
            $sheet->setCellValue('N' . $row, $item['guardian_relation']);
            $sheet->setCellValue('O' . $row, $item['guardian_name']);
            $sheet->setCellValue('P' . $row, $item['guardian_phone']);
            $sheet->setCellValue('Q' . $row, $item['guardian_occupation']);
            $sheet->setCellValue('R' . $row, $item['guardian_address']);
            $sheet->setCellValue('S' . $row, $item['student_status_text']);
            $sheet->setCellValue('T' . $row, $item['dormitory_status_text']);
            $sheet->setCellValue('U' . $row, $item['dormitory_number'] ?? '');
            $row++;
        }

        // 设置样式
        $sheet->getStyle('A1:U1')->getFont()->setBold(true);
        $sheet->getStyle('A1:U1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // 输出Excel文件
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="学生档案.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * 下载导入模板
     */
    public function downloadTemplate()
    {
        // 创建Excel对象
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // 设置表头
        $headers = [
            '学生姓名(必填)',
            '性别(必填,1男/2女)',
            '出生日期(必填,格式:YYYY-MM-DD)',
            '民族(必填)',
            '身份证号(必填)',
            '户籍所在地(必填)',
            '入学时间(必填,格式:YYYY-MM-DD)',
            '学籍号(必填)',
            '班级ID(必填)',
            '年级(必填)',
            '专业(必填)',
            '疾病史',
            '过敏史',
            '监护人关系(必填)',
            '监护人姓名(必填)',
            '监护人电话(必填)',
            '监护人职业(必填)',
            '监护人地址(必填)',
            '心理评估',
            '备注',
            '学籍状态(必填,1在校/2转学/3休学/4复学/5毕业)',
            '是否住宿(必填,0不住宿/1住宿)',
            '宿舍号'
        ];

        // 将表头写入Excel
        foreach ($headers as $key => $value) {
            $sheet->setCellValue($this->getColumnLetter($key + 1) . '1', $value);
        }

        // 设置样式
        $sheet->getStyle('A1:W1')->getFont()->setBold(true);
        $sheet->getStyle('A1:W1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // 设置列宽
        for ($i = 1; $i <= count($headers); $i++) {
            $sheet->getColumnDimension($this->getColumnLetter($i))->setWidth(20);
        }

        // 输出Excel文件
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="学生档案导入模板.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * 导入学生档案
     */
    public function importArchives($filePath)
    {
        // 加载Excel文件
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();

        // 初始化结果
        $success = 0;
        $fail = 0;
        $failDetail = [];

        // 开启事务
        Db::startTrans();
        try {
            // 从第2行开始读取数据（第1行是表头）
            for ($row = 2; $row <= $highestRow; $row++) {
                $data = [
                    'name' => $sheet->getCell('A' . $row)->getValue(),
                    'gender' => $sheet->getCell('B' . $row)->getValue(),
                    'birth_date' => $sheet->getCell('C' . $row)->getValue(),
                    'nation' => $sheet->getCell('D' . $row)->getValue(),
                    'id_number' => $sheet->getCell('E' . $row)->getValue(),
                    'residence_location' => $sheet->getCell('F' . $row)->getValue(),
                    'admission_date' => $sheet->getCell('G' . $row)->getValue(),
                    'student_number' => $sheet->getCell('H' . $row)->getValue(),
                    'class_id' => $sheet->getCell('I' . $row)->getValue(),
                    'grade' => $sheet->getCell('J' . $row)->getValue(),
                    'major' => $sheet->getCell('K' . $row)->getValue(),
                    'disease_history' => $sheet->getCell('L' . $row)->getValue(),
                    'allergy_history' => $sheet->getCell('M' . $row)->getValue(),
                    'guardian_relation' => $sheet->getCell('N' . $row)->getValue(),
                    'guardian_name' => $sheet->getCell('O' . $row)->getValue(),
                    'guardian_phone' => $sheet->getCell('P' . $row)->getValue(),
                    'guardian_occupation' => $sheet->getCell('Q' . $row)->getValue(),
                    'guardian_address' => $sheet->getCell('R' . $row)->getValue(),
                    'psychological_assessment' => $sheet->getCell('S' . $row)->getValue(),
                    'remark' => $sheet->getCell('T' . $row)->getValue(),
                    'student_status' => $sheet->getCell('U' . $row)->getValue(),
                    'dormitory_status' => $sheet->getCell('V' . $row)->getValue(),
                    'dormitory_number' => $sheet->getCell('W' . $row)->getValue(),
                    'create_time' => date('Y-m-d H:i:s'),
                    'update_time' => date('Y-m-d H:i:s')
                ];

                // 查找班级名称
                $classInfo = ClassInfo::find($data['class_id']);
                if ($classInfo) {
                    $data['class_name'] = $classInfo['name'];
                } else {
                    $data['class_name'] = '';
                }

                // 数据验证
                $validate = validate([
                    'name' => 'require',
                    'gender' => 'require|in:1,2',
                    'birth_date' => 'require|date',
                    'nation' => 'require',
                    'id_number' => 'require|length:18',
                    'student_number' => 'require',
                    'class_id' => 'require|number'
                ]);

                if (!$validate->check($data)) {
                    $fail++;
                    $failDetail[] = [
                        'row' => $row,
                        'message' => $validate->getError()
                    ];
                    continue;
                }

                // 检查身份证号和学籍号是否已存在
                $exists = Db::name('student_archive')
                    ->where('id_number', $data['id_number'])
                    ->whereOr('student_number', $data['student_number'])
                    ->find();

                if ($exists) {
                    $fail++;
                    $failDetail[] = [
                        'row' => $row,
                        'message' => '身份证号或学籍号已存在'
                    ];
                    continue;
                }

                // 添加学生档案
                Db::name('student_archive')->insert($data);

                $success++;
            }

            // 清除缓存
            Cache::tag('student_archive')->clear();

            Db::commit();

            // 删除临时文件
            @unlink($filePath);

            return [
                'success' => $success,
                'fail' => $fail,
                'failDetail' => $failDetail
            ];
        } catch (\Exception $e) {
            Db::rollback();
            // 删除临时文件
            @unlink($filePath);
            throw $e;
        }
    }

    /**
     * 获取Excel列名
     */
    private function getColumnLetter($columnIndex)
    {
        $columnLetter = '';
        while ($columnIndex > 0) {
            $modulo = ($columnIndex - 1) % 26;
            $columnLetter = chr(65 + $modulo) . $columnLetter;
            $columnIndex = (int)(($columnIndex - $modulo) / 26);
        }
        return $columnLetter;
    }

    /**
     * 将驼峰命名转为下划线命名
     */
    private function convertToUnderScore($data)
    {
        $result = [];
        foreach ($data as $key => $value) {
            $newKey = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $key));
            $result[$newKey] = $value;
        }
        return $result;
    }
}
