<?php

namespace app\common;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class ExcelHandler
{
    /**
     * 导出Excel
     * @param array $data 数据
     * @param array $headers 表头
     * @param array $columns 列字段
     * @param string $fileName 文件名
     * @return void
     */
    public static function export(array $data, array $headers, array $columns, string $fileName): void
    {
        // 创建Excel对象
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // 设置表头
        foreach ($headers as $key => $value) {
            $sheet->setCellValue(self::getColumnLetter($key + 1) . '1', $value);
        }

        // 写入数据
        $row = 2;
        foreach ($data as $item) {
            $col = 1;
            foreach ($columns as $field) {
                $value = isset($item[$field]) ? $item[$field] : '';
                $sheet->setCellValue(self::getColumnLetter($col) . $row, $value);
                $col++;
            }
            $row++;
        }

        // 设置样式
        $sheet->getStyle('A1:' . self::getColumnLetter(count($headers)) . '1')->getFont()->setBold(true);
        $sheet->getStyle('A1:' . self::getColumnLetter(count($headers)) . '1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // 输出
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * 获取列字母
     * @param int $columnIndex 列索引
     * @return string
     */
    public static function getColumnLetter(int $columnIndex): string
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
     * 将Excel导出为响应对象，而不直接输出
     * @param array $data 数据
     * @param array $headers 表头
     * @param array $columns 列字段
     * @param string $fileName 文件名
     * @return \think\Response
     */
    public static function exportAsResponse(array $data, array $headers, array $columns, string $fileName): \think\Response
    {
        // 创建Excel对象
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // 设置表头
        foreach ($headers as $key => $value) {
            $sheet->setCellValue(self::getColumnLetter($key + 1) . '1', $value);
        }

        // 写入数据
        $row = 2;
        foreach ($data as $item) {
            $col = 1;
            foreach ($columns as $field) {
                $value = isset($item[$field]) ? $item[$field] : '';
                $sheet->setCellValue(self::getColumnLetter($col) . $row, $value);
                $col++;
            }
            $row++;
        }

        // 设置样式
        $sheet->getStyle('A1:' . self::getColumnLetter(count($headers)) . '1')->getFont()->setBold(true);
        $sheet->getStyle('A1:' . self::getColumnLetter(count($headers)) . '1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // 设置自动列宽
        foreach (range('A', self::getColumnLetter(count($headers))) as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        // 保存到临时文件
        $tempFile = tempnam(sys_get_temp_dir(), 'excel_');
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempFile);

        // 读取临时文件内容
        $content = file_get_contents($tempFile);

        // 删除临时文件
        @unlink($tempFile);

        // 返回响应对象
        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment;filename="' . $fileName . '.xlsx"',
            'Cache-Control' => 'max-age=0',
            'Content-Length' => strlen($content)
        ]);
    }

    /**
     * 下载导入模板
     * @param array $headers 表头
     * @param string $fileName 文件名
     * @return void
     */
    public static function downloadTemplate(array $headers, string $fileName): void
    {
        // 创建Excel对象
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // 设置表头
        foreach ($headers as $key => $value) {
            $sheet->setCellValue(self::getColumnLetter($key + 1) . '1', $value);
        }

        // 设置样式
        $sheet->getStyle('A1:' . self::getColumnLetter(count($headers)) . '1')->getFont()->setBold(true);
        $sheet->getStyle('A1:' . self::getColumnLetter(count($headers)) . '1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // 设置列宽
        for ($i = 1; $i <= count($headers); $i++) {
            $sheet->getColumnDimension(self::getColumnLetter($i))->setWidth(20);
        }

        // 输出
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $fileName . '.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
