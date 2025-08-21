# 阿里云OSS文件管理与定时清理配置指南

## 安装依赖

执行以下命令安装阿里云OSS SDK：

```bash
composer require aliyuncs/oss-sdk-php:^2.6
```

## 配置阿里云OSS

1. 复制`.example.env`为`.env`，并配置以下参数：

```
[OSS]
OSS_ACCESS_KEY_ID = 您的AccessKey ID
OSS_ACCESS_KEY_SECRET = 您的AccessKey Secret
OSS_ENDPOINT = oss-cn-hangzhou.aliyuncs.com  # 根据您的区域修改
OSS_BUCKET = 您的Bucket名称
OSS_CDN_DOMAIN = cdn.example.com  # 如果有CDN加速域名，则填写
```

## 设置定时任务

在Linux服务器上，使用crontab定时执行文件清理任务：

1. 编辑crontab配置：

```bash
crontab -e
```

2. 添加以下内容（每天凌晨3点执行）：

```
0 3 * * * cd /path/to/your/project && php think cron:task >> /path/to/your/project/runtime/log/crontab.log 2>&1
```

3. 保存并退出。

## 手动清理孤儿文件

您也可以手动执行以下命令来清理孤儿文件：

```bash
# 查看将要删除的文件（不实际删除）
php think clean:orphan-files --dry-run

# 清理超过30天的孤儿文件
php think clean:orphan-files --days=30

# 只清理特定目录下的孤儿文件
php think clean:orphan-files --directory=staff_cert
```

## 注意事项

1. 务必确保在生产环境执行前，使用`--dry-run`参数先查看会被删除的文件。
2. 默认只清理30天前的未引用文件，可以通过`--days`参数调整时间。
3. 系统会自动在添加、修改和删除教职工档案时同步处理证书图片文件。 