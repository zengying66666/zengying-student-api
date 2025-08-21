<?php

declare(strict_types=1);

namespace app\middleware;

use think\facade\Request;
use think\facade\Db;
use think\Response;
use app\service\JwtService;

/**
 * 操作日志中间件
 * 记录用户的所有操作行为
 */
class LogOperation
{
    /**
     * 不需要记录日志的请求类型
     * @var array
     */
    protected $excludeMethods = ['GET', 'OPTIONS', 'HEAD'];

    /**
     * 不需要记录日志的请求路径
     * @var array
     */
    protected $excludePaths = [
        '/api/v1/auth/login',
        '/api/v1/auth/refresh-token',
        '/api/v1/system/user/info',
    ];

    /**
     * 处理请求
     *
     * @param \think\Request $request
     * @param \Closure $next
     * @return Response
     */
    public function handle($request, \Closure $next)
    {
        // 获取响应
        $response = $next($request);

        // 异步记录日志，不影响正常请求响应
        if ($this->shouldLogOperation($request)) {
            $this->recordLog($request, $response);
        }

        return $response;
    }

    /**
     * 判断是否需要记录操作日志
     *
     * @param \think\Request $request
     * @return bool
     */
    protected function shouldLogOperation($request)
    {
        // 排除特定请求方法
        if (in_array($request->method(), $this->excludeMethods)) {
            return false;
        }

        // 排除特定路径
        $path = $request->pathinfo();
        foreach ($this->excludePaths as $excludePath) {
            if (strpos('/' . $path, $excludePath) === 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * 记录操作日志
     *
     * @param \think\Request $request
     * @param \think\Response $response
     */
    protected function recordLog($request, $response)
    {
        try {
            // 获取当前用户ID
            $userId = $this->getUserId($request);

            // 获取请求参数（移除敏感信息）
            $params = $this->filterSensitiveData($request->param());

            // 获取响应结果
            $result = $response->getData();
            if (is_array($result)) {
                $code = $result['code'] ?? 0;
                $message = $result['message'] ?? '';
            } else {
                $code = $response->getCode();
                $message = '';
            }

            // 获取操作模块和操作类型
            list($module, $operation) = $this->getModuleAndOperation($request->pathinfo());

            // 记录IP地址
            $ip = $request->ip();
            $ipInfo = $this->getIpInfo($ip);

            // 记录操作日志
            Db::name('sys_operation_log')->insert([
                'user_id' => $userId,
                'module' => $module,
                'operation' => $operation,
                'method' => $request->method(),
                'url' => $request->url(),
                'params' => json_encode($params, JSON_UNESCAPED_UNICODE),
                'result' => is_array($result) ? json_encode(array_slice($result, 0, 1000), JSON_UNESCAPED_UNICODE) : '',
                'status' => $code >= 200 && $code < 300 ? 1 : 0,
                'error_message' => $message,
                'ip' => $ip,
                'location' => $ipInfo,
                'user_agent' => $request->header('user-agent'),
                'created_at' => date('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {
            // 日志记录失败不应影响正常业务
            \think\facade\Log::error('记录操作日志失败: ' . $e->getMessage());
        }
    }

    /**
     * 获取当前用户ID
     *
     * @param \think\Request $request
     * @return int
     */
    protected function getUserId($request)
    {
        // 从请求对象中获取中间件设置的用户信息
        if (isset($request->userInfo) && isset($request->userInfo['uid'])) {
            return $request->userInfo['uid'];
        }

        // 从JWT Token中获取
        $token = $request->header('Authorization');
        if ($token) {
            $token = str_replace('Bearer ', '', $token);
            try {
                $payload = JwtService::validateToken($token);
                return $payload['uid'] ?? 0;
            } catch (\Exception $e) {
                return 0;
            }
        }

        return 0;
    }

    /**
     * 过滤敏感数据
     *
     * @param array $data
     * @return array
     */
    protected function filterSensitiveData($data)
    {
        $sensitiveFields = ['password', 'pwd', 'secret', 'token', 'refresh_token'];

        foreach ($sensitiveFields as $field) {
            if (isset($data[$field])) {
                $data[$field] = '******';
            }
        }

        return $data;
    }

    /**
     * 获取操作模块和操作类型
     *
     * @param string $path
     * @return array
     */
    protected function getModuleAndOperation($path)
    {
        $pathParts = explode('/', $path);

        // 默认值
        $module = 'system';
        $operation = 'other';

        // 从路径中提取模块和操作
        if (count($pathParts) >= 3) {
            // 找到API版本号的位置
            $versionIndex = -1;
            foreach ($pathParts as $index => $part) {
                if (preg_match('/^v\d+$/', $part)) {  // 匹配 v1, v2 等API版本号格式
                    $versionIndex = $index;
                    break;
                }
            }

            // 如果找到了API版本号，提取模块
            if ($versionIndex >= 0 && isset($pathParts[$versionIndex + 1])) {
                // 主模块是API版本后的第一个部分
                $module = $pathParts[$versionIndex + 1];

                // 如果有子模块（如staff-archive），优先使用它
                if (
                    isset($pathParts[$versionIndex + 2]) &&
                    strpos($pathParts[$versionIndex + 2], $module) === 0 &&
                    strpos($pathParts[$versionIndex + 2], '-') !== false
                ) {
                    $module = $pathParts[$versionIndex + 2];
                }
            }
            // 兼容旧逻辑
            elseif (isset($pathParts[2])) {
                $module = $pathParts[2];
            }

            // 规范化模块名称 - 将连字符格式(staff-archive)转为小驼峰(staffArchive)用于查找
            $module = $this->normalizeModuleName($module);

            // 推断操作类型
            $method = Request::method();
            if ($method === 'POST') {
                $operation = 'create';
            } elseif ($method === 'PUT') {
                $operation = 'update';
            } elseif ($method === 'DELETE') {
                $operation = 'delete';
            }

            // 根据特定路径判断操作
            $lastPart = end($pathParts);
            if (in_array($lastPart, ['enable', 'disable'])) {
                $operation = $lastPart;
            } elseif ($lastPart === 'status') {
                $operation = 'status';
            } elseif (in_array($lastPart, ['import', 'export'])) {
                $operation = $lastPart;
            } elseif ($lastPart === 'login') {
                $operation = 'login';
            } elseif ($lastPart === 'logout') {
                $operation = 'logout';
            } elseif (strpos($lastPart, 'upload') === 0) {
                $operation = 'upload';
            } elseif (strpos($lastPart, 'download') === 0) {
                $operation = 'download';
            }
        }

        return [$module, $operation];
    }

    /**
     * 规范化模块名称，处理不同命名风格
     *
     * @param string $module 原始模块名
     * @return string 规范化后的模块名
     */
    protected function normalizeModuleName($module)
    {
        // 已经是驼峰命名的情况下直接返回
        if (preg_match('/^[a-z]+[A-Z][a-zA-Z]*$/', $module)) {
            return $module;
        }

        // 连字符格式转为小驼峰(staff-archive -> staffArchive)
        if (strpos($module, '-') !== false) {
            $parts = explode('-', $module);
            $camelCase = $parts[0];
            for ($i = 1; $i < count($parts); $i++) {
                $camelCase .= ucfirst($parts[$i]);
            }
            return $camelCase;
        }

        return $module;
    }

    /**
     * 获取IP地址信息
     *
     * @param string $ip
     * @return string
     */
    protected function getIpInfo($ip)
    {
        // 本地IP
        if ($ip === '127.0.0.1' || $ip === '::1') {
            return '本地访问';
        }

        // 内网IP
        if (strpos($ip, '192.168.') === 0 || strpos($ip, '10.') === 0) {
            return '内网IP';
        }

        // TODO: 可以接入IP地址库获取地理位置
        return '';
    }
}
