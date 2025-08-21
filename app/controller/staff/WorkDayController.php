<?php

declare(strict_types=1);

namespace app\controller\staff;

use app\BaseController;
use app\model\WorkDay;
use app\validate\WorkDayValidate;
use think\exception\ValidateException;
use think\facade\Request;
use think\facade\Db;
use think\Response;

/**
 * 工作日管理控制器
 */
class WorkDayController extends BaseController
{
    /**
     * 获取工作日列表
     *
     * @return Response
     */
    public function list()
    {
        // 获取请求参数
        $year = Request::param('year/d', date('Y'));  // 默认当前年
        $month = Request::param('month/d', date('n'));  // 默认当前月
        $isWorkDay = Request::has('isWorkDay') ? (bool)Request::param('isWorkDay/d', 1) : null;
        $type = Request::param('type/d', null);

        // 检查并确保数据库中存在该月数据
        $this->ensureMonthData($year, $month);

        // 构建查询
        $query = WorkDay::where('1=1');

        // 应用筛选条件
        if ($year !== null) {
            $query->where('year', $year);
        }
        if ($month !== null) {
            $query->where('month', $month);
        }
        if ($isWorkDay !== null) {
            $query->where('is_work_day', $isWorkDay);
        }
        if ($type !== null) {
            $query->where('type', $type);
        }

        // 执行查询
        $list = $query->order('date', 'asc')
            ->select()
            ->toArray();

        // 返回结果
        return $this->success($list);
    }

    /**
     * 批量设置工作日
     *
     * @return Response
     */
    public function batchSet()
    {
        // 获取请求数据
        $data = $this->getInputData('post');

        // 验证数据
        try {
            validate(WorkDayValidate::class)
                ->scene('batch_set')
                ->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 开始事务
        Db::startTrans();
        try {
            foreach ($data['dates'] as $dateStr) {
                // 验证日期格式
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
                    throw new \Exception('日期格式不正确');
                }

                // 解析日期
                $timestamp = strtotime($dateStr);
                $year = date('Y', $timestamp);
                $month = date('n', $timestamp);
                $day = date('j', $timestamp);
                $weekday = date('w', $timestamp);

                // 查找记录
                $workDay = WorkDay::where('date', $dateStr)->find();

                // 构建数据
                $workDayData = [
                    'date' => $dateStr,
                    'is_work_day' => $data['is_work_day'],
                    'year' => $year,
                    'month' => $month,
                    'day' => $day,
                    'weekday' => $weekday,
                    'type' => $data['type'],
                    'remark' => $data['remark'] ?? null
                ];

                // 更新或创建记录
                if ($workDay) {
                    $workDay->save($workDayData);
                } else {
                    WorkDay::create($workDayData);
                }
            }

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(null, '设置成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('设置失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 导入节假日数据
     *
     * @return Response
     */
    public function importHolidays()
    {
        // 获取请求数据
        $year = Request::param('year/d', null);

        // 验证数据
        try {
            validate(WorkDayValidate::class)
                ->scene('import')
                ->check(['year' => $year]);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 开始事务
        Db::startTrans();
        try {
            // 调用国家法定节假日API获取数据
            $holidays = $this->fetchHolidaysFromAPI($year);

            if (empty($holidays)) {
                throw new \Exception('获取节假日数据失败或无数据');
            }

            foreach ($holidays as $holiday) {
                $dateStr = $holiday['date'];
                $timestamp = strtotime($dateStr);
                $month = date('n', $timestamp);
                $day = date('j', $timestamp);
                $weekday = date('w', $timestamp);

                // 查找记录
                $workDay = WorkDay::where('date', $dateStr)->find();

                // 构建数据
                $workDayData = [
                    'date' => $dateStr,
                    'is_work_day' => $holiday['is_work_day'],
                    'year' => $year,
                    'month' => $month,
                    'day' => $day,
                    'weekday' => $weekday,
                    'type' => $holiday['type'],
                    'remark' => $holiday['remark']
                ];

                // 更新或创建记录
                if ($workDay) {
                    $workDay->save($workDayData);
                } else {
                    WorkDay::create($workDayData);
                }
            }

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(null, '导入成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('导入失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 从API获取节假日数据
     * 
     * @param int $year 年份
     * @return array 节假日数据
     * @throws \Exception 获取失败时抛出异常
     */
    private function fetchHolidaysFromAPI($year)
    {
        // 天行数据API接口地址
        $apiUrl = "https://apis.tianapi.com/jiejiari/index";

        // 接口参数
        $params = [
            'key' => '048434cb585e39f54d8ad71d33121288',  // 替换为实际的API密钥
            'date' => $year,          // 查询年份
            'type' => 1,              // 1表示按年查询
            'mode' => 0               // 查询模式，0为默认
        ];

        try {
            // 发起HTTP请求
            $response = $this->httpGet($apiUrl, $params);
            $result = json_decode($response, true);

            // 检查API返回结果
            if (!isset($result['code']) || $result['code'] != 200) {
                throw new \Exception('API返回错误: ' . ($result['msg'] ?? '未知错误'));
            }

            // 处理API返回数据，转换为系统所需格式
            $holidays = [];

            // 根据实际API返回格式处理数据
            if (isset($result['result']['list']) && is_array($result['result']['list'])) {
                $holidayList = $result['result']['list'];
            } elseif (isset($result['list']) && is_array($result['list'])) {
                $holidayList = $result['list'];
            } else {
                throw new \Exception('API返回数据格式不正确');
            }

            foreach ($holidayList as $item) {
                // 处理节假日
                if (!empty($item['vacation'])) {
                    // 将字符串格式的日期拆分为数组
                    $vacationDates = strpos($item['vacation'], '|') !== false
                        ? explode('|', $item['vacation'])
                        : [$item['vacation']];

                    foreach ($vacationDates as $date) {
                        if (empty($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                            continue;
                        }

                        $holidays[] = [
                            'date' => $date,
                            'is_work_day' => false,
                            'type' => 3,  // 3-法定节假日
                            'remark' => $item['name'] ?? '法定节假日'
                        ];
                    }
                }

                // 处理调休工作日
                if (!empty($item['remark'])) {
                    // 将字符串格式的日期拆分为数组
                    $remarkDates = strpos($item['remark'], '|') !== false
                        ? explode('|', $item['remark'])
                        : [$item['remark']];

                    foreach ($remarkDates as $date) {
                        if (empty($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                            continue;
                        }

                        $holidays[] = [
                            'date' => $date,
                            'is_work_day' => true,
                            'type' => 4,  // 4-调休工作日
                            'remark' => ($item['name'] ?? '') . '调休'
                        ];
                    }
                }
            }

            \think\facade\Log::info('成功从天行数据API获取到' . count($holidays) . '条节假日数据');
            return $holidays;
        } catch (\Exception $e) {
            // 如果API调用失败，回退到使用模拟数据
            \think\facade\Log::error('节假日API调用失败: ' . $e->getMessage());
            // return $this->getHolidaysForYear($year);
        }
    }

    /**
     * 发起HTTP GET请求
     * 
     * @param string $url 请求URL
     * @param array $params 请求参数
     * @return string 响应内容
     */
    private function httpGet($url, $params = [])
    {
        // 构建完整URL
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        // 创建一个新cURL资源
        $ch = curl_init();

        // 设置URL和相应的选项
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');

        // 抓取URL并把它传递给浏览器
        $response = curl_exec($ch);

        // 检查是否有错误发生
        if (curl_errno($ch)) {
            throw new \Exception('cURL错误: ' . curl_error($ch));
        }

        // 关闭cURL资源，并且释放系统资源
        curl_close($ch);

        return $response;
    }

    /**
     * 重置工作日设置
     *
     * @return Response
     */
    public function reset()
    {
        // 获取请求数据
        $year = Request::param('year/d', null);
        $month = Request::param('month/d', null);

        // 验证数据
        try {
            validate(WorkDayValidate::class)
                ->scene('reset')
                ->check(['year' => $year, 'month' => $month]);
        } catch (ValidateException $e) {
            return $this->error($e->getMessage());
        }

        // 开始事务
        Db::startTrans();
        try {
            // 构建查询条件
            $query = WorkDay::where('year', $year);
            if ($month !== null) {
                $query->where('month', $month);
            }

            // 获取所有符合条件的记录
            $workDays = $query->select();

            // 重置工作日设置
            foreach ($workDays as $workDay) {
                // 周一至周五为工作日，周六周日为休息日
                $isWorkDay = $workDay->weekday > 0 && $workDay->weekday < 6;
                $type = $isWorkDay ? 1 : 2; // 1-正常工作日，2-休息日

                $workDay->is_work_day = $isWorkDay;
                $workDay->type = $type;
                $workDay->remark = null;
                $workDay->save();
            }

            // 提交事务
            Db::commit();

            // 返回结果
            return $this->success(null, '重置成功');
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            // 返回错误信息
            return $this->error('重置失败: ' . $e->getMessage(), null, 500);
        }
    }

    /**
     * 获取指定年份的节假日数据（模拟数据）
     *
     * @param int $year 年份
     * @return array
     */
    private function getHolidaysForYear($year)
    {
        // 模拟节假日数据
        $holidays = [
            // 元旦
            ['date' => "{$year}-01-01", 'is_work_day' => false, 'type' => 3, 'remark' => '元旦'],
            // 春节
            ['date' => "{$year}-01-22", 'is_work_day' => false, 'type' => 3, 'remark' => '春节'],
            ['date' => "{$year}-01-23", 'is_work_day' => false, 'type' => 3, 'remark' => '春节'],
            ['date' => "{$year}-01-24", 'is_work_day' => false, 'type' => 3, 'remark' => '春节'],
            ['date' => "{$year}-01-25", 'is_work_day' => false, 'type' => 3, 'remark' => '春节'],
            ['date' => "{$year}-01-26", 'is_work_day' => false, 'type' => 3, 'remark' => '春节'],
            ['date' => "{$year}-01-27", 'is_work_day' => false, 'type' => 3, 'remark' => '春节'],
            // 春节调休
            ['date' => "{$year}-01-28", 'is_work_day' => true, 'type' => 4, 'remark' => '春节调休'],
            ['date' => "{$year}-01-29", 'is_work_day' => true, 'type' => 4, 'remark' => '春节调休'],
            // 清明节
            ['date' => "{$year}-04-05", 'is_work_day' => false, 'type' => 3, 'remark' => '清明节'],
            // 劳动节
            ['date' => "{$year}-05-01", 'is_work_day' => false, 'type' => 3, 'remark' => '劳动节'],
            ['date' => "{$year}-05-02", 'is_work_day' => false, 'type' => 3, 'remark' => '劳动节'],
            ['date' => "{$year}-05-03", 'is_work_day' => false, 'type' => 3, 'remark' => '劳动节'],
            // 劳动节调休
            ['date' => "{$year}-04-29", 'is_work_day' => true, 'type' => 4, 'remark' => '劳动节调休'],
            // 端午节
            ['date' => "{$year}-06-22", 'is_work_day' => false, 'type' => 3, 'remark' => '端午节'],
            // 中秋节
            ['date' => "{$year}-09-29", 'is_work_day' => false, 'type' => 3, 'remark' => '中秋节'],
            // 国庆节
            ['date' => "{$year}-10-01", 'is_work_day' => false, 'type' => 3, 'remark' => '国庆节'],
            ['date' => "{$year}-10-02", 'is_work_day' => false, 'type' => 3, 'remark' => '国庆节'],
            ['date' => "{$year}-10-03", 'is_work_day' => false, 'type' => 3, 'remark' => '国庆节'],
            ['date' => "{$year}-10-04", 'is_work_day' => false, 'type' => 3, 'remark' => '国庆节'],
            ['date' => "{$year}-10-05", 'is_work_day' => false, 'type' => 3, 'remark' => '国庆节'],
            ['date' => "{$year}-10-06", 'is_work_day' => false, 'type' => 3, 'remark' => '国庆节'],
            ['date' => "{$year}-10-07", 'is_work_day' => false, 'type' => 3, 'remark' => '国庆节'],
            // 国庆节调休
            ['date' => "{$year}-09-30", 'is_work_day' => true, 'type' => 4, 'remark' => '国庆节调休'],
            ['date' => "{$year}-10-12", 'is_work_day' => true, 'type' => 4, 'remark' => '国庆节调休'],
        ];

        return $holidays;
    }

    /**
     * 获取日期的工作日详情
     *
     * @param string $date 日期，格式为YYYY-MM-DD
     * @return array
     */
    private function getWorkDayDetail($date)
    {
        // 查找记录
        $workDay = WorkDay::where('date', $date)->find();

        if ($workDay) {
            return $workDay->toArray();
        }

        // 解析日期
        $timestamp = strtotime($date);
        $year = date('Y', $timestamp);
        $month = date('n', $timestamp);
        $day = date('j', $timestamp);
        $weekday = date('w', $timestamp);

        // 默认周一至周五为工作日，周六周日为休息日
        $isWorkDay = $weekday > 0 && $weekday < 6;
        $type = $isWorkDay ? 1 : 2; // 1-正常工作日，2-休息日

        return [
            'date' => $date,
            'is_work_day' => $isWorkDay,
            'year' => $year,
            'month' => $month,
            'day' => $day,
            'weekday' => $weekday,
            'type' => $type,
            'remark' => null
        ];
    }

    /**
     * 确保指定年月的数据存在于数据库中
     *
     * @param int $year 年份
     * @param int $month 月份
     * @return void
     */
    private function ensureMonthData($year, $month)
    {
        // 检查该月第一天是否存在于数据库
        $firstDay = sprintf('%04d-%02d-01', $year, $month);
        $exists = WorkDay::where('date', $firstDay)->count();

        // 如果数据已存在，无需处理
        if ($exists > 0) {
            return;
        }

        // 获取月份天数
        $daysInMonth = date('t', strtotime($firstDay));

        // 开始事务
        Db::startTrans();
        try {
            // 获取当前月份已存在的日期记录
            $existingDates = WorkDay::where('year', $year)
                ->where('month', $month)
                ->column('date');
            $existingDatesMap = array_flip($existingDates);

            // 为该月每一天生成数据（如果不存在）
            for ($day = 1; $day <= $daysInMonth; $day++) {
                $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);

                // 检查日期是否已存在，如存在则跳过
                if (isset($existingDatesMap[$dateStr])) {
                    continue;
                }

                $timestamp = strtotime($dateStr);
                $weekday = date('w', $timestamp);

                // 默认周一至周五为工作日，周六周日为休息日
                $isWorkDay = $weekday > 0 && $weekday < 6;
                $type = $isWorkDay ? 1 : 2;  // 1-正常工作日，2-休息日

                // 创建工作日记录
                WorkDay::create([
                    'date' => $dateStr,
                    'year' => $year,
                    'month' => $month,
                    'day' => $day,
                    'weekday' => $weekday,
                    'is_work_day' => $isWorkDay,
                    'type' => $type,
                    'remark' => null
                ]);
            }

            // 提交事务
            Db::commit();
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();
            throw $e;
        }
    }
}
