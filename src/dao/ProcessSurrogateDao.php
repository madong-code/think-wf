<?php
/**
 *+------------------
 * madong
 *+------------------
 * Copyright (c) https://gitee.com/motion-code  All rights reserved.
 *+------------------
 * Author: Mr. April (405784684@qq.com)
 *+------------------
 * Official Website: http://www.madong.tech
 */

namespace madong\think\wf\dao;

use madong\think\wf\basic\BaseDao;
use madong\ingenious\libs\utils\ArrayHelper;
use madong\think\wf\model\ProcessSurrogate;
use madong\think\wf\model\ProcessDefine;
use think\facade\Db;
use madong\helper\DateTime;

class ProcessSurrogateDao extends BaseDao
{

    protected function setModel(): string
    {
        return ProcessSurrogate::class;
    }

    public function getList($where = [], $field = ['*'], $page = 0, $limit = 0, $order = '', $with = []): array
    {
        $psPrefix = 'ps.';
        $pdPrefix = 'pd.';

        $smap = ArrayHelper::filterArray(ArrayHelper::paramsFilter($where, [
            ['surrogate', '', '', $psPrefix . 'surrogate'],
            ['operator', '', '', $psPrefix . 'operator'],
            ['process_define_id', '', '', $psPrefix . 'process_define_id'],
            ['enabled', '', '', $psPrefix . 'enabled'],
        ]));
        $dmap = ArrayHelper::filterArray(ArrayHelper::paramsFilter($where, [
            ['name', '', '', $pdPrefix . 'name'],
            ['display_name', '', '', $pdPrefix . 'display_name'],
        ]));

        //3.组装条件
        $where = array_merge($smap, $dmap);

        $surrogateField = self::prefixFields([
            'id',
            'process_define_id',
            'operator',
            'surrogate',
            'start_time',
            'end_time',
            'enabled',
            'create_time',
            'create_by',
            'update_time',
            'update_by',
        ], $psPrefix);
        $defineField    = self::prefixFields([
            'id',
            'type_id',
            'icon',
            'name',
            'display_name',
            'description',
            'enabled',
            'is_active',
            'content',
            'version',
            'create_time',
            'create_user',
            'update_time',
            'update_user',
            'delete_time',
        ], $pdPrefix);

        //6.合并字段并转换字符串
        $field = self::mergeFieldStrings([$surrogateField, $defineField]);

        // 获取表名
        $surrogate = ProcessSurrogate::getTableName();
        $define    = ProcessDefine::getTableName();

        $connection = null;
        if (function_exists('getWfPluginConfig') && !empty(getWfPluginConfig())) {
            $connection = getWfPluginConfig();
        }

        // 8.查询主模型并关联其他模型
        $main  = explode('.', $psPrefix)[0];
        $query = Db::connect($connection)
            ->table($surrogate)
            ->alias($main)
            ->field($field)
            ->join([$define => 'pd'], 'ps.process_define_id = pd.id')
            ->where($where)
            ->order('ps.create_time', 'desc');

        // 选择字段并获取数据
        $data = $query->page($page, $limit)->select()->toArray();
        // 处理数据，构建嵌套结构
        $result = [];
        foreach ($data as $item) {
            $result[] = [
                'id'                => $item['ps_id'],
                'process_define_id' => $item['ps_process_define_id'],
                'operator'          => $item['ps_operator'],
                'surrogate'         => $item['ps_surrogate'],
                'start_time'        => $item['ps_start_time'],
                'end_time'          => $item['ps_end_time'],
                'enabled'           => $item['ps_enabled'],
                'create_time'       => $item['ps_create_time'],
                'create_by'         => $item['ps_create_by'],
                'update_time'       => $item['ps_update_time'],
                'update_by'         => $item['ps_update_by'],
                'create_date'       => DateTime::timestampToString($item['ps_create_time']),
                'update_date'       => DateTime::timestampToString($item['ps_update_time']),
                'define'            => [
                    'id'           => $item['pd_id'],
                    'type_id'      => $item['pd_type_id'],
                    'icon'         => $item['pd_icon'],
                    'name'         => $item['pd_name'],
                    'display_name' => $item['pd_display_name'],
                    'description'  => $item['pd_description'],
                    'enabled'      => $item['pd_enabled'],
                    'is_active'    => $item['pd_is_active'],
                    'content'      => self::convertToArrayOrObject($item['pd_content'], [], true),  // 进一步处理内容
                    'version'      => $item['pd_version'],
                    'create_time'  => $item['pd_create_time'],
                    'create_user'  => $item['pd_create_user'],
                    'update_time'  => $item['pd_update_time'],
                    'update_user'  => $item['pd_update_user'],
                    'create_date'  => DateTime::timestampToString($item['pd_create_time']),
                    'update_date'  => DateTime::timestampToString($item['pd_update_time']),
                ],
            ];
        }
        return [
            $result,
            $query->count(),
        ];
    }

    /**
     * 将字段数组转换为带前缀的字符串
     * 如果有前缀，则输出为 "前缀字段名" 的形式；后缀格式为 "前缀_字段名"。
     *
     * @param array  $fields 字段数组
     * @param string $prefix 前缀
     *
     * @return string 带前缀的字段字符串
     */
    public static function prefixFields(array $fields, string $prefix = ''): string
    {
        return implode(',', array_map(function ($field) use ($prefix) {
            // 如果有前缀，添加 ' as ' 后缀，后缀格式为 "前缀_字段名"
            return $prefix ? $prefix . $field . ' as ' . str_replace('.', '_', $prefix) . $field : $field;
        }, $fields));
    }

    /**
     * 合并多个以逗号分隔的字段字符串
     *
     * @param array $strings 字符串数组
     *
     * @return string 合并后的字段字符串
     */
    public static function mergeFieldStrings(array $strings): string
    {
        $fields = [];
        foreach ($strings as $string) {
            // 将字符串分割成字段数组
            $fieldArray = explode(',', $string);
            // 将字段添加到唯一字段数组中
            foreach ($fieldArray as $field) {
                $fields[trim($field)] = true; // 使用数组的键来保证唯一性
            }
        }
        return implode(',', array_keys($fields));
    }

    /**
     * 字符串json转数组对象
     *
     * @param string $jsonString
     * @param array  $additionalData
     * @param bool   $toObject
     *
     * @return array|mixed|null
     */
    public static function convertToArrayOrObject(string $jsonString, array $additionalData = [], bool $toObject = false)
    {
        // 将 JSON 字符串转换为数组或对象
        $data = json_decode($jsonString, $toObject);

        // 如果转换为数组，合并其他数据
        if (is_array($data)) {
            return array_merge($data, $additionalData);
        }

        // 如果转换为对象，合并其他数据
        if (is_object($data)) {
            foreach ($additionalData as $key => $value) {
                $data->$key = $value;
            }
            return $data;
        }

        return null; // 如果解析失败，返回 null
    }

}
