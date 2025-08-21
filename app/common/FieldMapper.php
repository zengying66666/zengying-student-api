<?php

declare(strict_types=1);

namespace app\common;

/**
 * 字段映射工具类
 * 用于前后端字段名称格式转换
 */
class FieldMapper
{
    /**
     * 驼峰命名转下划线命名
     *
     * @param string $input 输入字符串
     * @return string 转换后的字符串
     */
    public static function camelToSnake($input)
    {
        if (empty($input)) {
            return $input;
        }

        // 将大写字母前添加下划线并全部转为小写
        $pattern = '/([a-z])([A-Z])/';
        $replacement = '$1_$2';
        return strtolower(preg_replace($pattern, $replacement, $input));
    }

    /**
     * 下划线命名转驼峰命名
     *
     * @param string $input 输入字符串
     * @param bool $firstCapital 首字母是否大写（默认false, 即小驼峰）
     * @return string 转换后的字符串
     */
    public static function snakeToCamel($input, $firstCapital = false)
    {
        if (empty($input)) {
            return $input;
        }

        // 将下划线后的字母转为大写
        $output = preg_replace_callback(
            '/_([a-z])/',
            function ($matches) {
                return strtoupper($matches[1]);
            },
            $input
        );

        // 是否将首字母大写
        if ($firstCapital) {
            $output = ucfirst($output);
        }

        return $output;
    }

    /**
     * 转换数组中的所有键名（驼峰转下划线）
     *
     * @param array $data 输入数组
     * @return array 转换后的数组
     */
    public static function convertArrayKeysToSnake($data)
    {
        if (!is_array($data)) {
            return $data;
        }

        $result = [];
        foreach ($data as $key => $value) {
            // 只处理字符串键
            if (is_string($key)) {
                $newKey = self::camelToSnake($key);

                // 如果是数组，递归转换
                if (is_array($value)) {
                    $result[$newKey] = self::convertArrayKeysToSnake($value);
                } else {
                    $result[$newKey] = $value;
                }
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    /**
     * 转换数组中的所有键名（下划线转驼峰）
     *
     * @param array $data 输入数组
     * @param bool $firstCapital 首字母是否大写
     * @return array 转换后的数组
     */
    public static function convertArrayKeysToCamel($data, $firstCapital = false)
    {
        if (!is_array($data)) {
            return $data;
        }

        $result = [];
        foreach ($data as $key => $value) {
            // 只处理字符串键
            if (is_string($key)) {
                $newKey = self::snakeToCamel($key, $firstCapital);

                // 如果是数组，递归转换
                if (is_array($value)) {
                    $result[$newKey] = self::convertArrayKeysToCamel($value, $firstCapital);
                } else {
                    $result[$newKey] = $value;
                }
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }
}
