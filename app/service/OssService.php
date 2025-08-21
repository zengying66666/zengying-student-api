<?php

declare(strict_types=1);

namespace app\service;

use OSS\OssClient;
use OSS\Core\OssException;
use think\facade\Log;

/**
 * 阿里云OSS服务类
 */
class OssService
{
    /**
     * 单例实例
     * @var OssService
     */
    private static $instance = null;

    /**
     * OSS客户端实例
     * @var OssClient
     */
    private $ossClient = null;

    /**
     * OSS配置
     * @var array
     */
    private $config = [];

    /**
     * 私有构造函数，防止外部实例化
     */
    private function __construct()
    {
        // 加载配置
        $this->config = [
            'access_key_id' => config('oss.access_key_id'),
            'access_key_secret' => config('oss.access_key_secret'),
            'endpoint' => config('oss.endpoint'),
            'bucket' => config('oss.bucket'),
            'cdn_domain' => config('oss.cdn_domain'),
            'timeout' => config('oss.timeout', 3600),
        ];

        // 验证配置
        if (
            empty($this->config['access_key_id']) ||
            empty($this->config['access_key_secret']) ||
            empty($this->config['endpoint']) ||
            empty($this->config['bucket'])
        ) {
            throw new \Exception('OSS配置不完整，请检查配置文件');
        }

        // 初始化OSS客户端
        try {
            $this->ossClient = new OssClient(
                $this->config['access_key_id'],
                $this->config['access_key_secret'],
                $this->config['endpoint']
            );
        } catch (OssException $e) {
            throw new \Exception('初始化OSS客户端失败: ' . $e->getMessage());
        }
    }

    /**
     * 获取实例（单例模式）
     * 
     * @return OssService
     */
    public static function getInstance(): OssService
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * 上传文件到OSS
     * 
     * @param \think\file\UploadedFile $file 上传的文件对象
     * @param string $directory 存储目录
     * @param string|null $customFileName 自定义文件名（不含扩展名）
     * @return string 返回访问URL
     * @throws \Exception
     */
    public function uploadFile($file, string $directory = 'uploads', ?string $customFileName = null): string
    {
        try {
            // 验证文件对象
            if (empty($file)) {
                throw new \Exception('无效的文件对象');
            }

            // 获取文件信息
            $originalName = $file->getOriginalName(); // 获取原始文件名
            $extension = pathinfo($originalName, PATHINFO_EXTENSION);
            $filePath = $file->getRealPath();

            // 生成文件名
            if ($customFileName) {
                $fileName = $customFileName . '.' . $extension;
            } else {
                $fileName = md5(uniqid((string)mt_rand(), true)) . '.' . $extension;
            }

            // 构建完整的对象名
            $objectName = $directory . '/' . date('Ymd') . '/' . $fileName;

            // 添加调试日志
            Log::info('上传文件信息: ' . json_encode([
                'originalName' => $originalName,
                'extension' => $extension,
                'filePath' => $filePath,
                'objectName' => $objectName
            ]));

            // 上传文件到OSS
            $this->ossClient->uploadFile(
                $this->config['bucket'],
                $objectName,
                $filePath
            );

            // 返回访问URL
            return $this->getFileUrl($objectName);
        } catch (OssException $e) {
            Log::error('OSS上传失败: ' . $e->getMessage());
            throw new \Exception('文件上传失败: ' . $e->getMessage());
        }
    }

    /**
     * 删除OSS文件
     * 
     * @param string $fileUrl 文件URL或对象名
     * @return bool 是否删除成功
     */
    public function deleteFile(string $fileUrl): bool
    {
        try {
            // 解析文件URL获取对象名
            $objectName = $this->extractObjectName($fileUrl);

            if (empty($objectName)) {
                return false;
            }

            // 删除文件
            $this->ossClient->deleteObject($this->config['bucket'], $objectName);
            return true;
        } catch (OssException $e) {
            Log::error('OSS删除文件失败: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 获取文件URL
     * 
     * @param string $objectName 对象名称
     * @return string 文件URL
     */
    public function getFileUrl(string $objectName): string
    {
        // 优先使用CDN域名
        if (!empty($this->config['cdn_domain'])) {
            return 'https://' . $this->config['cdn_domain'] . '/' . ltrim($objectName, '/');
        }

        // 否则使用OSS默认域名
        return 'https://' . $this->config['bucket'] . '.' . $this->config['endpoint'] . '/' . ltrim($objectName, '/');
    }

    /**
     * 从URL中提取对象名
     * 
     * @param string $fileUrl 文件URL
     * @return string|null 对象名
     */
    public function extractObjectName(string $fileUrl): ?string
    {
        // 如果使用的是CDN域名
        if (!empty($this->config['cdn_domain']) && strpos($fileUrl, $this->config['cdn_domain']) !== false) {
            return str_replace('https://' . $this->config['cdn_domain'] . '/', '', $fileUrl);
        }

        // 如果使用的是默认OSS域名
        if (strpos($fileUrl, $this->config['bucket'] . '.' . $this->config['endpoint']) !== false) {
            return str_replace('https://' . $this->config['bucket'] . '.' . $this->config['endpoint'] . '/', '', $fileUrl);
        }

        // 如果是相对路径，直接作为对象名
        if (strpos($fileUrl, '/') === 0) {
            return ltrim($fileUrl, '/');
        }

        // 如果存储的是完整对象名
        if (strpos($fileUrl, 'https://') === false && strpos($fileUrl, 'http://') === false) {
            return $fileUrl;
        }

        return null;
    }

    /**
     * 获取OSS客户端
     * 
     * @return OssClient
     */
    public function getOssClient()
    {
        return $this->ossClient;
    }
}
