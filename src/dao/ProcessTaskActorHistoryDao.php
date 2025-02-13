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
use madong\think\wf\model\ProcessTaskActorHistory;
use madong\think\wf\model\ProcessTaskHistory;
use madong\think\wf\model\ProcessInstanceHistory;
use madong\think\wf\model\ProcessDefine;
use think\facade\Db;
use madong\helper\DateTime;
use madong\ingenious\enums\ProcessConstEnum;

class ProcessTaskActorHistoryDao extends BaseDao
{

    protected function setModel(): string
    {
        return ProcessTaskActorHistory::class;
    }

    public function getList($where = [], $field = ['*'], $page = 0, $limit = 0, $order = '', $with = []): array
    {
        //1.表前缀
        $paPrefix = 'pa.';
        $ptPrefix = 'pt.';
        $pdPrefix = 'pd.';
        $piPrefix = 'pi.';

        //2.过滤条件
        $amap = ArrayHelper::filterArray(ArrayHelper::paramsFilter($where, [
            ['actor_id', '', '', $paPrefix . 'actor_id'],
        ]));
        $tmap = ArrayHelper::filterArray(ArrayHelper::paramsFilter($where, [
            ['task_name', '', '', $ptPrefix . 'name'],
            ['task_state', '', '', $ptPrefix . 'task_state'],
            ['perform_type', '', '', $ptPrefix . 'perform_type'],
            ['task_display_name', '', '', $ptPrefix . 'display_name'],
            ['operator', '', '', $ptPrefix . 'operator'],
        ]));
        $imap = ArrayHelper::filterArray(ArrayHelper::paramsFilter($where, [
            ['business_no', '', '', $piPrefix . 'business_no'],
            ['instance_name', '', '', $piPrefix . 'name'],
            ['instance_display_name', '', '', $piPrefix . 'display_name'],
        ]));

        $dmap = ArrayHelper::filterArray(ArrayHelper::paramsFilter($where, [
            ['process_name', '', '', $pdPrefix . 'name'],
            ['process_display_name', '', '', $pdPrefix . 'display_name'],
        ]));

        //3.组装条件
        $where = array_merge($amap, $tmap, $imap, $dmap);

        //4. 获取表名
        $actor    = ProcessTaskActorHistory::getTableName();
        $task     = ProcessTaskHistory::getTableName();
        $define   = ProcessDefine::getTableName();
        $instance = ProcessInstanceHistory::getTableName();

        //5.定义表字段
        $actorField = self::prefixFields([
            'id',
            'process_task_id',
            'actor_id',
            'create_time',
            'create_by',
            'update_time',
            'update_by',
        ], $paPrefix);
        $taskField  = self::prefixFields([
            'id',
            'process_instance_id',
            'task_name',
            'display_name',
            'task_type',
            'perform_type',
            'task_state',
            'operator',
            'finish_time',
            'expire_time',
            'form_key',
            'task_parent_id',
            'variable',
            'create_time',
            'create_by',
            'update_time',
            'update_by',
        ], $ptPrefix);

        $instanceField = self::prefixFields([
            'id',
            'parent_id',
            'process_define_id',
            'state',
            'parent_node_name',
            'business_no',
            'operator',
            'variable',
            'expire_time',
            'create_time',
            'create_user',
            'update_time',
            'update_user',
        ], $piPrefix);

        $defineField = self::prefixFields([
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
        $field = self::mergeFieldStrings([$actorField, $taskField, $instanceField, $defineField]);

        //7.获取数据库链接
        $connection = null;
        if (function_exists('getWfPluginConfig') && !empty(getWfPluginConfig())) {
            $connection = getWfPluginConfig();
        }

        // 8.查询主模型并关联其他模型
        $main  = explode('.', $paPrefix)[0];
        $query = Db::connect($connection)
            ->table($actor)
            ->alias($main)
            ->field($field)
            ->join([$task => 'pt'], 'pa.process_task_id = pt.id')
            ->join([$instance => 'pi'], 'pt.process_instance_id = pi.id')
            ->join([$define => 'pd'], 'pi.process_define_id = pd.id')
            ->where($where)
            ->order('pa.create_time', 'desc');

        // 选择字段并获取数据
        $data = $query->page($page, $limit)->select()->toArray();
        // 处理数据，构建嵌套结构
        $result = [];
        foreach ($data as $item) {
            $result[] = [
                'id'              => $item['pa_id'],
                'process_task_id' => $item['pa_process_task_id'],
                'actor_id'        => $item['pa_actor_id'],
                'create_time'     => $item['pa_create_time'],
                'create_by'       => $item['pa_create_by'],
                'update_time'     => $item['pa_update_time'],
                'update_by'       => $item['pa_update_by'],
                'create_date'     => DateTime::timestampToString($item['pa_create_time']),
                'update_date'     => DateTime::timestampToString($item['pa_update_time']),
                'task'            => [
                    'id'                  => $item['pt_id'],
                    'process_instance_id' => $item['pt_process_instance_id'],
                    'task_name'           => $item['pt_task_name'],
                    'display_name'        => $item['pt_display_name'],
                    'task_type'           => $item['pt_task_type'],
                    'perform_type'        => $item['pt_perform_type'],
                    'task_state'          => $item['pt_task_state'],
                    'operator'            => $item['pt_operator'],
                    'finish_time'         => $item['pt_finish_time'],
                    'expire_time'         => $item['pt_expire_time'],
                    'variable'            => self::convertToArrayOrObject($item['pt_variable'], [], true), // 如果需要，可以进一步处理
                    'create_time'         => $item['pt_create_time'],
                    'create_by'           => $item['pt_create_by'],
                    'update_time'         => $item['pt_update_time'],
                    'update_by'           => $item['pt_update_by'],
                    'create_date'         => DateTime::timestampToString($item['pt_create_time']),
                    'update_date'         => DateTime::timestampToString($item['pt_update_time']),
                    'expire_date'         => DateTime::timestampToString($item['pt_expire_time']),
                ],
                'instance'        => [
                    'id'                => $item['pi_id'],
                    'parent_id'         => $item['pi_parent_id'],
                    'process_define_id' => $item['pi_process_define_id'],
                    'state'             => $item['pi_state'],
                    'business_no'       => $item['pi_business_no'],
                    'operator'          => $item['pi_operator'],
                    'variable'          => self::convertToArrayOrObject($item['pi_variable'], [], true), // 如果需要，可以进一步处理
                    'form_data'         => $this->getFormData($item['pi_variable']),
                    'create_time'       => $item['pi_create_time'],
                    'create_user'       => $item['pi_create_user'],
                    'update_time'       => $item['pi_update_time'],
                    'update_user'       => $item['pi_update_user'],
                    'create_date'       => DateTime::timestampToString($item['pi_create_time']),
                    'update_date'       => DateTime::timestampToString($item['pi_update_time']),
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

    /**
     * 筛选表单数据
     *
     * @param mixed $ext
     *
     * @return \stdClass
     */
    public function getFormData(mixed $ext): \stdClass
    {
        $formData = new \stdClass();
        if (empty($ext)) {
            return $formData;
        }

        if (is_string($ext)) {
            $ext = json_decode($ext, true);
        }

        if ($ext instanceof \stdClass) {
            $ext = (array)$ext;
        }

        // 过滤以 'f_' 开头的键
        $formDataKeys = array_filter(array_keys($ext), function ($key) {
            return str_starts_with($key, ProcessConstEnum::FORM_DATA_PREFIX->value);
        });
        foreach ($formDataKeys as $key) {
            $formData->{$key} = $ext[$key];
        }
        return $formData;
    }
}
