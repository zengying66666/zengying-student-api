<?php

declare(strict_types=1);

namespace app;

use app\common\FieldMapper;
use think\App;
use think\exception\ValidateException;
use think\facade\Request;
use think\Validate;

/**
 * 控制器基础类
 */
abstract class BaseController
{
    /**
     * Request实例
     * @var \think\Request
     */
    protected $request;

    /**
     * 应用实例
     * @var \think\App
     */
    protected $app;

    /**
     * 是否批量验证
     * @var bool
     */
    protected $batchValidate = false;

    /**
     * 控制器中间件
     * @var array
     */
    protected $middleware = [];

    /**
     * 构造方法
     * @access public
     * @param  App  $app  应用对象
     */
    public function __construct(App $app)
    {
        $this->app     = $app;
        $this->request = $this->app->request;

        // 控制器初始化
        $this->initialize();
    }

    // 初始化
    protected function initialize() {}

    /**
     * 验证数据
     * @access protected
     * @param  array        $data     数据
     * @param  string|array $validate 验证器名或者验证规则数组
     * @param  array        $message  提示信息
     * @param  bool         $batch    是否批量验证
     * @return array|string|true
     * @throws ValidateException
     */
    protected function validate(array $data, $validate, array $message = [], bool $batch = false)
    {
        // 字段映射：驼峰命名转下划线命名
        $data = $this->convertRequestFields($data);

        if (is_array($validate)) {
            $v = new Validate();
            $v->rule($validate);
        } else {
            if (strpos($validate, '.')) {
                // 支持场景
                [$validate, $scene] = explode('.', $validate);
            }
            $class = false !== strpos($validate, '\\') ? $validate : $this->app->parseClass('validate', $validate);
            $v     = new $class();
            if (!empty($scene)) {
                $v->scene($scene);
            }
        }

        $v->message($message);

        // 是否批量验证
        if ($batch || $this->batchValidate) {
            $v->batch(true);
        }

        return $v->failException(true)->check($data);
    }

    /**
     * 获取输入参数并转换字段命名
     * 
     * @param string $method 请求方法
     * @return array
     */
    protected function getInputData($method = 'param')
    {
        $data = $this->request->$method();
        return $this->convertRequestFields($data);
    }

    /**
     * 转换请求字段（驼峰命名转下划线命名）
     * 
     * @param array $data 原始数据
     * @return array 转换后的数据
     */
    protected function convertRequestFields(array $data): array
    {
        return FieldMapper::convertArrayKeysToSnake($data);
    }

    /**
     * 转换响应字段（下划线命名转驼峰命名）
     * 
     * @param array $data 原始数据
     * @return array 转换后的数据
     */
    protected function convertResponseFields(array $data): array
    {
        return FieldMapper::convertArrayKeysToCamel($data);
    }

    /**
     * 成功响应
     *
     * @param mixed $data 响应数据
     * @param string $message 响应消息
     * @param int $code 响应状态码
     * @return \think\Response
     */
    protected function success($data = null, string $message = 'success', int $code = 200)
    {
        // 如果是数组，将字段转换为驼峰命名
        if (is_array($data)) {
            $data = $this->convertResponseFields($data);
        }

        return json([
            'code' => $code,
            'message' => $message,
            'data' => $data,
            'request_id' => Request::instance()->id ?? uniqid()
        ]);
    }

    /**
     * 错误响应
     *
     * @param string $message 错误消息
     * @param mixed $data 响应数据
     * @param int $code 错误码
     * @return \think\Response
     */
    protected function error(string $message = 'error', $data = null, int $code = 400)
    {
        return json([
            'code' => $code,
            'message' => $message,
            'data' => $data,
            'request_id' => Request::instance()->id ?? uniqid()
        ])->code($code);
    }

    /**
     * 验证上传文件
     * 
     * @param \think\file\UploadedFile $file 文件对象
     * @param array $rules 验证规则，例如：['fileSize' => 10240, 'fileExt' => 'jpg,jpeg,png,gif']
     * @return bool|string 验证通过返回true，失败返回错误消息
     */
    protected function validateFile($file, array $rules = [])
    {
        if (!$file) {
            return '文件不存在';
        }

        // 设置默认规则
        $rules = array_merge([
            'fileSize' => 10 * 1024 * 1024,  // 默认10MB
            'fileExt' => 'jpg,jpeg,png,gif' // 默认图片格式
        ], $rules);

        // 构建验证规则
        $validateRules = [];
        foreach ($rules as $key => $value) {
            $validateRules[] = $key . ':' . $value;
        }

        $validate = \think\facade\Validate::rule([
            'file' => implode('|', $validateRules)
        ]);

        if (!$validate->check(['file' => $file])) {
            return $validate->getError();
        }

        return true;
    }

    /**
     * 上传文件到OSS
     * 
     * @param \think\file\UploadedFile $file 文件对象
     * @param string $directory OSS目录
     * @param array $rules 文件验证规则
     * @return array ['success' => 是否成功, 'url' => 文件URL, 'error' => 错误信息]
     */
    protected function uploadToOss($file, string $directory = 'uploads', array $rules = [])
    {
        // 验证文件
        $validateResult = $this->validateFile($file, $rules);
        if ($validateResult !== true) {
            return ['success' => false, 'error' => $validateResult];
        }

        try {
            // 使用OssService上传文件
            $ossUrl = \app\service\OssService::getInstance()->uploadFile($file, $directory);
            return ['success' => true, 'url' => $ossUrl];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => '上传失败: ' . $e->getMessage()];
        }
    }
}
