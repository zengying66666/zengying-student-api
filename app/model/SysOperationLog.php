<?php

declare(strict_types=1);

namespace app\model;

use think\Model;
use think\facade\Db;

/**
 * 系统操作日志模型
 */
class SysOperationLog extends Model
{
    /**
     * 数据表名
     * @var string
     */
    protected $name = 'sys_operation_log';

    /**
     * 主键
     * @var string
     */
    protected $pk = 'id';

    /**
     * 自动写入时间戳
     * @var bool
     */
    protected $autoWriteTimestamp = false;

    /**
     * 获取用户关联
     * @return \think\model\relation\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(SysUser::class, 'user_id');
    }

    /**
     * 获取状态文本
     * @param int $status 状态值
     * @return string
     */
    public static function getStatusText($status)
    {
        $statusMap = [
            0 => '失败',
            1 => '成功',
            200 => '成功',
            400 => '失败',
            500 => '失败',
            401 => '未授权',
            403 => '拒绝访问',
            404 => '未找到',
            405 => '方法不允许',
            406 => '不接受',
            407 => '需要代理认证',
            408 => '请求超时',
        ];
        return $statusMap[$status] ?? '未知';
    }

    /**
     * 获取操作类型文本
     * @param string $operation 操作类型
     * @return string
     */
    public static function getOperationText($operation)
    {
        $operationMap = [
            'create' => '创建',
            'update' => '更新',
            'delete' => '删除',
            'enable' => '启用',
            'disable' => '禁用',
            'import' => '导入',
            'export' => '导出',
            'login' => '登录',
            'logout' => '登出',
            'status' => '状态变更',
            'upload' => '上传',
            'download' => '下载',
            'other' => '其他'
        ];
        return $operationMap[$operation] ?? '未知';
    }

    /**
     * 获取模块名称文本
     * @param string $module 模块名
     * @return string
     */
    public static function getModuleText($module)
    {
        // 使用静态缓存存储模块映射，避免重复查询数据库
        static $moduleMap = null;
        static $modulePathMap = null;

        if ($moduleMap === null) {
            // 基础映射，作为备用选项
            $moduleMap = [
                'system' => '系统管理',
                'user' => '用户管理',
                'role' => '角色管理',
                'menu' => '菜单管理',
                'permission' => '权限管理',
                'department' => '部门管理',
                'student' => '学生管理',
                'archive' => '档案管理',
                'auth' => '认证模块',
                'staff' => '教职工管理',
                'staffArchive' => '教职工档案'
            ];

            $modulePathMap = [];

            try {
                // 从菜单表获取模块映射
                $menus = Db::name('sys_menu')
                    ->field('name, title, path')
                    ->where('type', 'in', [0, 1]) // 类型为目录或菜单
                    ->where('status', 1) // 状态为启用
                    ->select();

                // 将菜单表中的数据添加到映射中
                foreach ($menus as $menu) {
                    if (!empty($menu['name']) && !empty($menu['title'])) {
                        // 处理不同命名风格

                        // 1. 大驼峰命名 (StaffManagement)
                        $key = $menu['name'];
                        $moduleMap[$key] = $menu['title'];

                        // 2. 小驼峰命名 (staffManagement)
                        $lcfirstKey = lcfirst($key);
                        $moduleMap[$lcfirstKey] = $menu['title'];

                        // 3. path风格命名 (staff-management)
                        if (!empty($menu['path'])) {
                            $pathKey = $menu['path'];
                            // 去掉前导斜杠
                            if (substr($pathKey, 0, 1) === '/') {
                                $pathKey = substr($pathKey, 1);
                            }
                            // 去掉后面的路径参数
                            if (($pos = strpos($pathKey, ':')) !== false) {
                                $pathKey = substr($pathKey, 0, $pos);
                            }
                            // 去掉末尾斜杠
                            $pathKey = rtrim($pathKey, '/');

                            $modulePathMap[$pathKey] = $menu['title'];

                            // 只取path的最后一段
                            $pathParts = explode('/', $pathKey);
                            if (count($pathParts) > 0) {
                                $lastPart = end($pathParts);
                                $modulePathMap[$lastPart] = $menu['title'];

                                // 连字符转小驼峰
                                if (strpos($lastPart, '-') !== false) {
                                    $camelKey = self::dashToCamelCase($lastPart);
                                    $moduleMap[$camelKey] = $menu['title'];
                                }
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
                // 查询出错时使用默认映射
                \think\facade\Log::error('获取菜单模块映射失败: ' . $e->getMessage());
            }
        }

        // 先尝试直接匹配
        if (isset($moduleMap[$module])) {
            return $moduleMap[$module];
        }

        // 再尝试path映射匹配
        if (isset($modulePathMap[$module])) {
            return $modulePathMap[$module];
        }

        // 尝试连字符转换匹配
        if (strpos($module, '-') !== false) {
            $camelModule = self::dashToCamelCase($module);
            if (isset($moduleMap[$camelModule])) {
                return $moduleMap[$camelModule];
            }
        }

        // 尝试小驼峰转连字符匹配
        if (preg_match('/^[a-z]+[A-Z][a-zA-Z]*$/', $module)) {
            $dashModule = self::camelCaseToDash($module);
            if (isset($modulePathMap[$dashModule])) {
                return $modulePathMap[$dashModule];
            }
        }

        return '未知模块';
    }

    /**
     * 将连字符形式转换为小驼峰
     * 
     * @param string $string
     * @return string
     */
    protected static function dashToCamelCase($string)
    {
        $result = str_replace(' ', '', ucwords(str_replace('-', ' ', $string)));
        return lcfirst($result);
    }

    /**
     * 将小驼峰转换为连字符形式
     * 
     * @param string $string
     * @return string
     */
    protected static function camelCaseToDash($string)
    {
        return strtolower(preg_replace('/([a-zA-Z])(?=[A-Z])/', '$1-', $string));
    }
}
