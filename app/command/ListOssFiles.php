<?php

declare(strict_types=1);

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\input\Option;
use think\console\Output;
use app\service\OssService;

class ListOssFiles extends Command
{
    protected function configure()
    {
        $this->setName('oss:list')
            ->setDescription('列出OSS上的文件')
            ->addOption('directory', null, Option::VALUE_OPTIONAL, '指定目录', null);
    }

    protected function execute(Input $input, Output $output)
    {
        $directory = $input->getOption('directory');

        try {
            // 使用OssService获取OSS客户端
            $ossService = OssService::getInstance();
            $ossClient = $ossService->getOssClient();
            $bucket = config('oss.bucket');

            $options = [];
            if ($directory) {
                $options['prefix'] = $directory;
            }

            $listObjectInfo = $ossClient->listObjects($bucket, $options);
            $objectList = $listObjectInfo->getObjectList();

            $output->info("OSS文件列表 (" . count($objectList) . " 个文件):");
            $output->info("=================================");

            foreach ($objectList as $objectInfo) {
                $output->info("文件名: " . $objectInfo->getKey());
                $output->info("大小: " . $this->formatSize($objectInfo->getSize()));
                $output->info("最后修改: " . $objectInfo->getLastModified());
                $output->info("---------------------------------------------");
            }

            return 0;
        } catch (\Exception $e) {
            $output->error('出错: ' . $e->getMessage());
            return 1;
        }
    }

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
