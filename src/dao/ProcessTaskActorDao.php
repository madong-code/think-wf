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
use madong\think\wf\basic\BaseModel;
use madong\think\wf\model\ProcessTaskActor;
use madong\think\wf\model\ProcessTask;
use madong\think\wf\model\ProcessInstance;
use madong\think\wf\model\ProcessDefine;
use think\facade\Db;

class ProcessTaskActorDao extends BaseDao
{

    protected function setModel(): string
    {
        return ProcessTaskActor::class;
    }

    public function getList($where = [], $field = ['*'], $page = 0, $limit = 0, $order = '', $with = []): array
    {
        $amap = ArrayHelper::filterArray(ArrayHelper::paramsFilter($where, [
            ['actor_id'],
        ]));
        $tmap = ArrayHelper::filterArray(ArrayHelper::paramsFilter($where, [
            ['task_name', '', '', 'name'],
            ['task_state'],
            ['perform_type'],
            ['task_display_name', '', '', 'display_name'],
            ['operator'],
        ]));
        $imap = ArrayHelper::filterArray(ArrayHelper::paramsFilter($where, [
            ['business_no'],
            ['instance_name', '', '', 'name'],
            ['instance_display_name', '', '', 'display_name'],
        ]));

        $dmap = ArrayHelper::filterArray(ArrayHelper::paramsFilter($where, [
            ['process_name', '', '', 'name'],
            ['process_display_name', '', '', 'display_name'],
        ]));

        $actor    = ProcessTaskActor::getTableName();
        $task     = ProcessTask::getTableName();
        $define   = ProcessDefine::getTableName();
        $instance = ProcessInstance::getTableName();

        $actorField = self::prefixFields([
            'id',
            'process_task_id',
            'actor_id',
            'create_time',
            'create_by',
            'update_time',
            'update_by',
        ], 'pta.');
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
        ], 'pt.');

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
        ], 'pi.');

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
        ], 'pd.');

        $field = self::mergeFieldStrings([$actorField, $taskField,$instanceField, $defineField]);

        $connection = null;
        if (function_exists('getWfPluginConfig') && !empty(getWfPluginConfig())) {
            $connection = getWfPluginConfig();
        }

        // 查询主模型并关联其他模型
        $query = Db::connect($connection)
            ->table($actor)
            ->alias('pta')
            ->field($field)
            ->join([$task => 'pt'], 'pta.process_task_id = pt.id')
            ->join([$instance => 'pi'], 'pt.process_instance_id = pi.id')
            ->join([$define => 'pd'], 'pi.process_define_id = pd.id')
            ->order('pta.create_time', 'desc');

        // 选择字段并获取数据
        $data = $query->page($page, $limit)->select()->toArray();
        // 处理数据，构建嵌套结构
        $result = [];
        foreach ($data as $item) {
            $result[] = [
                'id'              => $item['pta_id'],
                'process_task_id' => $item['pta_process_task_id'],
                'actor_id'        => $item['pta_actor_id'],
                'create_time'     => $item['pta_create_time'],
                'create_by'       => $item['pta_create_by'],
                'update_time'     => $item['pta_update_time'],
                'update_by'       => $item['pta_update_by'],
//                'create_date'     => $item['pta_create_date'],
//                'update_date'     => $item['pta_update_date'],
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
                    'variable'            => $item['pt_variable'], // 如果需要，可以进一步处理
                    'create_time'         => $item['pt_create_time'],
                    'create_by'           => $item['pt_create_by'],
                    'update_time'         => $item['pt_update_time'],
                    'update_by'           => $item['pt_update_by'],
//                    'create_date'         => $item['pt_create_date'],
//                    'update_date'         => $item['pt_update_date'],
//                    'expire_date'         => $item['pt_expire_date'],
                ],
                'instance'        => [
                    'id'                => $item['pi_id'],
                    'parent_id'         => $item['pi_parent_id'],
                    'process_define_id' => $item['pi_process_define_id'],
                    'state'             => $item['pi_state'],
                    'business_no'       => $item['pi_business_no'],
                    'operator'          => $item['pi_operator'],
                    'variable'          => $item['pi_variable'], // 如果需要，可以进一步处理
                    'create_time'       => $item['pi_create_time'],
                    'create_user'       => $item['pi_create_user'],
                    'update_time'       => $item['pi_update_time'],
                    'update_user'       => $item['pi_update_user'],
//                    'create_date'       => $item['pi_.create_date'],
//                    'update_date'       => $item['pi_.update_date'],
                    'define'            => [
                        'id'           => $item['pd_id'],
                        'type_id'      => $item['pd_type_id'],
                        'icon'         => $item['pd_icon'],
                        'name'         => $item['pd_name'],
                        'display_name' => $item['pd_display_name'],
                        'description'  => $item['pd_description'],
                        'enabled'      => $item['pd_enabled'],
                        'is_active'    => $item['pd_is_active'],
                        'content'      => $item['pd_content'], // 进一步处理内容
                        'version'      => $item['pd_version'],
                        'create_time'  => $item['pd_create_time'],
                        'create_user'  => $item['pd_create_user'],
                        'update_time'  => $item['pd_update_time'],
                        'update_user'  => $item['pd_update_user'],
//                        'create_date'  => $item['pd_.create_date'],
//                        'update_date'  => $item['pd_.update_date'],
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
}
