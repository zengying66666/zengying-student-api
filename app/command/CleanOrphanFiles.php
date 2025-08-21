<?php

declare(strict_types=1);

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\input\Option;
use think\console\Output;
use app\service\OssService;

class CleanOrphanFiles extends Command
{
    protected function configure()
    {
        $this->setName('clean:orphan-files')
            ->setDescription('清理OSS上的孤儿文件')
            ->addOption('dry-run', null, Option::VALUE_NONE, '仅列出将要删除的文件，不执行实际删除')
            ->addOption('days', null, Option::VALUE_OPTIONAL, '指定要清理的天数，默认为30天', 30)
            ->addOption('directory', null, Option::VALUE_OPTIONAL, '指定要清理的目录，例如staff_cert', null);
        // 在configure()方法中添加:
        $this->addOption('details', null, Option::VALUE_NONE, '显示更多详细信息');
    }

    protected function execute(Input $input, Output $output)
    {
        $dryRun = $input->getOption('dry-run');
        $days = (int)$input->getOption('days');
        $directory = $input->getOption('directory');

        // 验证参数
        if ($days < 1) {
            $output->error('天数必须大于0');
            return 1;
        }

        // 输出当前模式
        if ($dryRun) {
            $output->info('正在执行[测试模式]，不会真正删除文件');
        } else {
            $output->info('正在执行[真实模式]，将会真正删除符合条件的文件');
        }

        try {
            // 获取OSS服务实例
            $ossService = OssService::getInstance();
            $ossClient = $ossService->getOssClient();
            $bucket = config('oss.bucket');

            // 如果配置为空，则退出
            if (empty($bucket)) {
                $output->error('OSS配置信息不完整，请检查配置');
                return 1;
            }

            // 获取所有文件列表
            $output->info('正在获取OSS文件列表...');
            $fileList = $this->getAllOssFiles($ossClient, $bucket, $directory);
            $output->info("共发现 " . count($fileList) . " 个文件");

            // 在execute()方法中找到"共发现 x 个文件"这行代码后添加:
            if ($input->getOption('details')) {
                $output->info("文件详情:");
                foreach ($fileList as $file) {
                    $output->info("文件名: {$file['key']}");
                    $output->info("大小: " . $this->formatSize($file['size']));
                    $output->info("最后修改: {$file['last_modified']}");
                    $output->info("---------------------------------------------");
                }
            }

            // 获取已使用的文件列表
            $output->info('正在获取数据库中的文件引用...');
            $usedFiles = $this->getUsedFiles($directory);
            $output->info("数据库中共引用了 " . count($usedFiles) . " 个文件");

            // 计算孤儿文件
            $orphanFiles = [];
            $cutoffTime = time() - ($days * 86400); // N天前的时间戳

            foreach ($fileList as $file) {
                $objectName = $file['key'];
                $lastModified = strtotime($file['last_modified']);

                // 检查文件是否在数据库中使用，且是否超过指定天数
                if (!in_array($objectName, $usedFiles) && $lastModified < $cutoffTime) {
                    $orphanFiles[] = [
                        'key' => $objectName,
                        'size' => $file['size'],
                        'last_modified' => $file['last_modified']
                    ];
                }
            }

            $output->info("发现 " . count($orphanFiles) . " 个超过 {$days} 天未被引用的孤儿文件");

            // 如果没有孤儿文件，则结束
            if (empty($orphanFiles)) {
                $output->info("没有需要清理的孤儿文件");
                return 0;
            }

            // 输出将要删除的文件信息
            $output->info("以下文件将被删除：");
            $totalSize = 0;
            foreach ($orphanFiles as $file) {
                $output->info("- {$file['key']} (大小: " . $this->formatSize($file['size']) . ", 最后修改: {$file['last_modified']})");
                $totalSize += $file['size'];
            }
            $output->info("共计: " . $this->formatSize($totalSize));

            // 如果是测试模式，则结束
            if ($dryRun) {
                $output->info("测试模式，跳过删除操作");
                return 0;
            }

            // 确认删除
            $output->info("开始删除孤儿文件...");
            $deleteCount = 0;
            foreach ($orphanFiles as $file) {
                try {
                    $ossClient->deleteObject($bucket, $file['key']);
                    $output->info("已删除: {$file['key']}");
                    $deleteCount++;
                } catch (\Exception $e) {
                    $output->error("删除 {$file['key']} 时出错: " . $e->getMessage());
                }
            }

            $output->info("清理完成，共删除 {$deleteCount} 个孤儿文件");
            return 0;
        } catch (\Exception $e) {
            $output->error('执行过程中发生错误: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * 获取OSS上的所有文件
     * 
     * @param OssClient $ossClient
     * @param string $bucket
     * @param string|null $prefix
     * @return array
     */
    private function getAllOssFiles($ossClient, $bucket, $prefix = null)
    {
        $fileList = [];
        $nextMarker = '';

        do {
            // 每次最多获取1000个文件
            $options = [
                'max-keys' => 1000,
                'marker' => $nextMarker
            ];

            // 如果有前缀，则添加到选项中
            if (!empty($prefix)) {
                $options['prefix'] = $prefix;
            }

            // 获取文件列表
            $listObjectInfo = $ossClient->listObjects($bucket, $options);
            $nextMarker = $listObjectInfo->getNextMarker();
            $objectList = $listObjectInfo->getObjectList();

            if (!empty($objectList)) {
                foreach ($objectList as $objectInfo) {
                    // 跳过目录（以/结尾的键）
                    if (substr($objectInfo->getKey(), -1) === '/') {
                        continue;
                    }

                    $fileList[] = [
                        'key' => $objectInfo->getKey(),
                        'size' => $objectInfo->getSize(),
                        'last_modified' => $objectInfo->getLastModified()
                    ];
                }
            }
        } while ($nextMarker !== '');

        return $fileList;
    }

    /**
     * 从数据库中获取已使用的文件列表
     * 
     * @param string|null $directory 只获取特定目录的文件
     * @return array
     */
    private function getUsedFiles($directory = null)
    {
        $usedFiles = [];

        // 获取所有可能包含文件引用的表和字段
        $fileFields = [
            ['table' => 'staff_archive', 'field' => 'teacher_certificate'],
            // 可以添加其他表和字段
        ];

        foreach ($fileFields as $item) {
            $table = $item['table'];
            $field = $item['field'];

            // 查询数据库中使用的文件URL
            $query = \think\facade\Db::table($table)
                ->whereNotNull($field)
                ->where($field, '<>', '');

            if ($directory !== null) {
                $query->whereLike($field, "%{$directory}%");
            }

            $records = $query->field($field)->select();

            foreach ($records as $record) {
                $url = $record[$field];
                // 使用OssService提供的方法从URL中提取对象键
                $objectKey = OssService::getInstance()->extractObjectName($url);
                if ($objectKey !== null) {
                    $usedFiles[] = $objectKey;
                }
            }
        }

        return $usedFiles;
    }

    /**
     * 格式化文件大小
     * 
     * @param int $size
     * @return string
     */
    private function formatSize($size)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }
        return round($size, 2) . ' ' . $units[$i];
    }
}
