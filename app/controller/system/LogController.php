<?php

declare(strict_types=1);

namespace app\controller\system;

use app\BaseController;
use app\model\SysOperationLog;
use app\model\SysUser;
use think\facade\Db;
use think\facade\Request;

/**
 * 系统日志控制器
 */
class LogController extends BaseController
{
    /**
     * 获取操作日志列表
     * 
     * @return \think\Response
     */
    public function list()
    {
        // 获取请求参数
        $page = Request::param('page', 1, 'intval');
        $limit = Request::param('limit', 10, 'intval');
        $userId = Request::param('user_id', 0, 'intval');
        $module = Request::param('module', '', 'trim');
        $operation = Request::param('operation', '', 'trim');
        $status = Request::param('status', '', 'trim');
        $username = Request::param('username', '', 'trim');
        $startTime = Request::param('start_time', '', 'trim');
        $endTime = Request::param('end_time', '', 'trim');
        $keyword = Request::param('keyword', '', 'trim');

        // 构建查询
        $query = SysOperationLog::alias('l')
            ->leftJoin('sys_user u', 'l.user_id = u.id')
            ->field('l.*, u.username');

        // 应用筛选条件
        if ($userId > 0) {
            $query = $query->where('l.user_id', $userId);
        }

        if (!empty($username)) {
            $query = $query->where('u.username', 'like', "%{$username}%");
        }

        if (!empty($module)) {
            $query = $query->where('l.module', $module);
        }

        if (!empty($operation)) {
            $query = $query->where('l.operation', $operation);
        }

        if ($status !== '') {
            $query = $query->where('l.status', $status);
        }

        if (!empty($startTime)) {
            $query = $query->where('l.created_at', '>=', $startTime);
        }

        if (!empty($endTime)) {
            $query = $query->where('l.created_at', '<=', $endTime);
        }

        if (!empty($keyword)) {
            $query = $query->where(function ($q) use ($keyword) {
                $q->where('l.url', 'like', "%{$keyword}%")
                    ->whereOr('l.params', 'like', "%{$keyword}%")
                    ->whereOr('l.error_message', 'like', "%{$keyword}%");
            });
        }

        // 获取总记录数
        $total = $query->count();

        // 获取分页数据
        $list = $query->page($page, $limit)
            ->order('l.id DESC')
            ->select()
            ->each(function ($item) {
                $item['status_text'] = SysOperationLog::getStatusText($item['status']);
                $item['operation_text'] = SysOperationLog::getOperationText($item['operation']);
                $item['module_text'] = SysOperationLog::getModuleText($item['module']);
                return $item;
            });

        // 返回结果
        return json([
            'code' => 200,
            'message' => 'success',
            'data' => [
                'list' => $list,
                'total' => $total,
                'page' => $page,
                'limit' => $limit
            ],
            'request_id' => Request::instance()->id ?? uniqid()
        ]);
    }

    /**
     * 获取日志详情
     * 
     * @return \think\Response
     */
    public function detail($id)
    {
        $id = Request::param('id', 0, 'intval');

        if ($id <= 0) {
            return json([
                'code' => 400,
                'message' => 'ID不能为空',
                'data' => null,
                'request_id' => Request::instance()->id ?? uniqid()
            ])->code(400);
        }

        // 查询日志详情
        $log = SysOperationLog::alias('l')
            ->leftJoin('sys_user u', 'l.user_id = u.id')
            ->field('l.*, u.username, u.realname')
            ->where('l.id', $id)
            ->find();

        if (!$log) {
            return json([
                'code' => 404,
                'message' => '日志不存在',
                'data' => null,
                'request_id' => Request::instance()->id ?? uniqid()
            ])->code(404);
        }

        // 格式化字段
        $log['status_text'] = SysOperationLog::getStatusText($log['status']);
        $log['operation_text'] = SysOperationLog::getOperationText($log['operation']);
        $log['module_text'] = SysOperationLog::getModuleText($log['module']);

        // 尝试解析JSON参数
        if (!empty($log['params'])) {
            try {
                $log['params_array'] = json_decode($log['params'], true);
            } catch (\Exception $e) {
                $log['params_array'] = [];
            }
        }

        // 尝试解析JSON结果
        if (!empty($log['result'])) {
            try {
                $log['result_array'] = json_decode($log['result'], true);
            } catch (\Exception $e) {
                $log['result_array'] = [];
            }
        }

        return json([
            'code' => 200,
            'message' => 'success',
            'data' => $log,
            'request_id' => Request::instance()->id ?? uniqid()
        ]);
    }

    /**
     * 获取日志统计
     * 
     * @return \think\Response
     */
    public function stats()
    {
        // 获取请求参数
        $days = Request::param('days', 7, 'intval');
        $days = max(1, min(30, $days)); // 限制天数范围1-30天

        // 计算开始日期
        $startDate = date('Y-m-d', strtotime("-{$days} days"));
        $endDate = date('Y-m-d');

        // 总日志数
        $totalLogs = SysOperationLog::count();

        // 今日日志数
        $todayLogs = SysOperationLog::whereDay('created_at')->count();

        // 成功与失败操作数
        $successCount = SysOperationLog::where('status', 1)->count();
        $failCount = SysOperationLog::where('status', 0)->count();

        // 获取每日日志数量
        $dailyStats = Db::query("
            SELECT 
                DATE_FORMAT(created_at, '%Y-%m-%d') as day,
                COUNT(*) as count,
                SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as success_count,
                SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as fail_count
            FROM sys_operation_log
            WHERE created_at >= '{$startDate}'
            GROUP BY DATE_FORMAT(created_at, '%Y-%m-%d')
            ORDER BY day ASC
        ");

        // 补全空缺的日期
        $fullStats = [];
        $currentDate = strtotime($startDate);
        $endTimestamp = strtotime($endDate);

        while ($currentDate <= $endTimestamp) {
            $currentDay = date('Y-m-d', $currentDate);
            $found = false;

            foreach ($dailyStats as $stat) {
                if ($stat['day'] === $currentDay) {
                    $fullStats[] = $stat;
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                $fullStats[] = [
                    'day' => $currentDay,
                    'count' => 0,
                    'success_count' => 0,
                    'fail_count' => 0
                ];
            }

            $currentDate = strtotime('+1 day', $currentDate);
        }

        // 获取操作类型分布
        $operationStats = Db::query("
            SELECT 
                operation,
                COUNT(*) as count
            FROM sys_operation_log
            GROUP BY operation
            ORDER BY count DESC
            LIMIT 10
        ");

        // 获取模块访问分布
        $moduleStats = Db::query("
            SELECT 
                module,
                COUNT(*) as count
            FROM sys_operation_log
            GROUP BY module
            ORDER BY count DESC
            LIMIT 10
        ");

        // 活跃用户统计
        $activeUsers = Db::query("
            SELECT 
                l.user_id,
                u.username,
                COUNT(*) as operation_count
            FROM sys_operation_log l
            LEFT JOIN sys_user u ON l.user_id = u.id
            GROUP BY l.user_id
            ORDER BY operation_count DESC
            LIMIT 10
        ");

        return json([
            'code' => 200,
            'message' => 'success',
            'data' => [
                'total_logs' => $totalLogs,
                'today_logs' => $todayLogs,
                'success_count' => $successCount,
                'fail_count' => $failCount,
                'daily_stats' => $fullStats,
                'operation_stats' => $operationStats,
                'module_stats' => $moduleStats,
                'active_users' => $activeUsers
            ],
            'request_id' => Request::instance()->id ?? uniqid()
        ]);
    }

    /**
     * 清空操作日志
     * 危险操作，需要特殊权限
     * 
     * @return \think\Response
     */
    public function clear()
    {
        // 此处应该添加特殊权限验证

        try {
            // 执行清空，但保留最近7天的日志
            $date = date('Y-m-d H:i:s', strtotime('-7 days'));
            $count = Db::name('sys_operation_log')
                ->where('created_at', '<', $date)
                ->delete();

            return json([
                'code' => 200,
                'message' => '成功清除' . $count . '条日志记录',
                'data' => $count,
                'request_id' => Request::instance()->id ?? uniqid()
            ]);
        } catch (\Exception $e) {
            return json([
                'code' => 500,
                'message' => '清除日志失败: ' . $e->getMessage(),
                'data' => null,
                'request_id' => Request::instance()->id ?? uniqid()
            ])->code(500);
        }
    }

    /**
     * 导出日志
     * 
     * @return \think\Response
     */
    public function export()
    {
        // 获取请求参数
        $userId = Request::param('user_id', 0, 'intval');
        $module = Request::param('module', '', 'trim');
        $operation = Request::param('operation', '', 'trim');
        $status = Request::param('status', '', 'trim');
        $startTime = Request::param('start_time', '', 'trim');
        $endTime = Request::param('end_time', '', 'trim');

        // 构建查询
        $query = SysOperationLog::alias('l')
            ->leftJoin('sys_user u', 'l.user_id = u.id')
            ->field('l.id, l.user_id, u.username, l.module, l.operation, l.method, l.url, l.status, l.ip, l.created_at');

        // 应用筛选条件
        if ($userId > 0) {
            $query = $query->where('l.user_id', $userId);
        }

        if (!empty($module)) {
            $query = $query->where('l.module', $module);
        }

        if (!empty($operation)) {
            $query = $query->where('l.operation', $operation);
        }

        if ($status !== '') {
            $query = $query->where('l.status', $status);
        }

        if (!empty($startTime)) {
            $query = $query->where('l.created_at', '>=', $startTime);
        }

        if (!empty($endTime)) {
            $query = $query->where('l.created_at', '<=', $endTime);
        }

        // 限制导出数量
        $list = $query->limit(10000)
            ->order('l.id DESC')
            ->select();

        // 准备CSV数据
        $data = [];
        $data[] = ['ID', '用户ID', '用户名', '模块', '操作类型', '请求方法', '请求URL', '状态', 'IP地址', '操作时间'];

        foreach ($list as $item) {
            $data[] = [
                $item['id'],
                $item['user_id'],
                $item['username'],
                SysOperationLog::getModuleText($item['module']),
                SysOperationLog::getOperationText($item['operation']),
                $item['method'],
                $item['url'],
                SysOperationLog::getStatusText($item['status']),
                $item['ip'],
                $item['created_at']
            ];
        }

        // 生成CSV内容
        $content = '';
        foreach ($data as $row) {
            $content .= implode(',', array_map(function ($cell) {
                return '"' . str_replace('"', '""', $cell) . '"';
            }, $row)) . "\r\n";
        }

        // 设置文件名
        $filename = '操作日志_' . date('YmdHis') . '.csv';

        // 发送下载头
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename=' . $filename);
        header('Cache-Control: max-age=0');

        return response($content, 200, [], 'csv');
    }

    /**
     * 获取日志筛选选项
     * 
     * @return \think\Response
     */
    public function options()
    {
        // 获取模块选项
        $modules = Db::name('sys_operation_log')
            ->field('module')
            ->group('module')
            ->select();

        $moduleOptions = [];
        foreach ($modules as $module) {
            if (!empty($module['module'])) {
                $moduleOptions[] = [
                    'value' => $module['module'],
                    'label' => SysOperationLog::getModuleText($module['module'])
                ];
            }
        }

        // 获取菜单表中的其他可能模块
        $menuModules = Db::name('sys_menu')
            ->field('name, title')
            ->where('type', 'in', [0, 1]) // 类型为目录或菜单的项
            ->where('status', 1) // 状态为启用
            ->select();

        // 处理菜单项，转换为模块选项格式
        foreach ($menuModules as $menu) {
            if (!empty($menu['name'])) {
                // 处理路径名称，提取最后一段作为模块标识
                $moduleName = strtolower($menu['name']);
                $parts = explode('/', $moduleName);
                if (count($parts) > 0) {
                    $shortName = end($parts);

                    // 检查是否已存在该模块
                    $exists = false;
                    foreach ($moduleOptions as $option) {
                        if ($option['value'] == $shortName || $option['value'] == $moduleName) {
                            $exists = true;
                            break;
                        }
                    }

                    // 不存在则添加
                    if (!$exists) {
                        $moduleOptions[] = [
                            'value' => $shortName,
                            'label' => $menu['title']
                        ];
                    }
                }
            }
        }

        // 获取操作类型选项
        $operations = Db::name('sys_operation_log')
            ->field('operation')
            ->group('operation')
            ->select();

        $operationOptions = [];
        foreach ($operations as $operation) {
            if (!empty($operation['operation'])) {
                $operationOptions[] = [
                    'value' => $operation['operation'],
                    'label' => SysOperationLog::getOperationText($operation['operation'])
                ];
            }
        }

        // 状态选项
        $statusOptions = [
            ['value' => 1, 'label' => '成功'],
            ['value' => 0, 'label' => '失败']
        ];

        // 获取用户选项（只取活跃用户）
        $users = Db::name('sys_operation_log')
            ->alias('l')
            ->join('sys_user u', 'l.user_id = u.id')
            ->field('l.user_id, u.username')
            ->group('l.user_id')
            ->limit(100)
            ->select();

        $userOptions = [];
        foreach ($users as $user) {
            if (!empty($user['user_id'])) {
                $userOptions[] = [
                    'value' => $user['user_id'],
                    'label' => $user['username']
                ];
            }
        }

        return json([
            'code' => 200,
            'message' => 'success',
            'data' => [
                'module_options' => $moduleOptions,
                'operation_options' => $operationOptions,
                'status_options' => $statusOptions,
                'user_options' => $userOptions
            ],
            'request_id' => Request::instance()->id ?? uniqid()
        ]);
    }
}
