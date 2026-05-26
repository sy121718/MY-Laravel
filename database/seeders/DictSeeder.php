<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Dict\SysDictModel;
use App\Models\Dict\SysDictItemModel;
use Illuminate\Database\Seeder;

/**
 * 字典数据填充
 *
 * 简化方案：
 * - dict_name: 表名（如 sys_admin）或分类标识（如 common）
 * - dict_code: 字段名（如 status）或字典编码（如 gender）
 * - 通过 dict_name + dict_code 唯一确定一个字典
 */
class DictSeeder extends Seeder
{
    /**
     * 字典数据定义
     */
    private array $dicts = [
        // ==================== 表字段字典 ====================

        [
            'dict_name' => 'sys_admin',
            'dict_code' => 'status',
            'dict_label' => '管理员状态',
            'items' => [
                ['item_label' => '禁用', 'item_value' => '0', 'sort_order' => 1],
                ['item_label' => '正常', 'item_value' => '1', 'sort_order' => 2],
                ['item_label' => '锁定', 'item_value' => '2', 'sort_order' => 3],
            ],
        ],
        [
            'dict_name' => 'sys_admin',
            'dict_code' => 'is_admin',
            'dict_label' => '是否超管',
            'items' => [
                ['item_label' => '否', 'item_value' => '0', 'sort_order' => 1],
                ['item_label' => '是', 'item_value' => '1', 'sort_order' => 2],
            ],
        ],
        [
            'dict_name' => 'sys_menus',
            'dict_code' => 'type',
            'dict_label' => '菜单类型',
            'items' => [
                ['item_label' => '目录', 'item_value' => '1', 'sort_order' => 1],
                ['item_label' => '菜单', 'item_value' => '2', 'sort_order' => 2],
                ['item_label' => '按钮', 'item_value' => '3', 'sort_order' => 3],
            ],
        ],
        [
            'dict_name' => 'sys_menus',
            'dict_code' => 'status',
            'dict_label' => '菜单状态',
            'items' => [
                ['item_label' => '禁用', 'item_value' => '0', 'sort_order' => 1],
                ['item_label' => '启用', 'item_value' => '1', 'sort_order' => 2],
            ],
        ],
        [
            'dict_name' => 'sys_role',
            'dict_code' => 'status',
            'dict_label' => '角色状态',
            'items' => [
                ['item_label' => '禁用', 'item_value' => '0', 'sort_order' => 1],
                ['item_label' => '启用', 'item_value' => '1', 'sort_order' => 2],
            ],
        ],
        [
            'dict_name' => 'sys_login_log',
            'dict_code' => 'status',
            'dict_label' => '登录状态',
            'items' => [
                ['item_label' => '失败', 'item_value' => '0', 'sort_order' => 1],
                ['item_label' => '成功', 'item_value' => '1', 'sort_order' => 2],
                ['item_label' => '退出', 'item_value' => '2', 'sort_order' => 3],
            ],
        ],
        [
            'dict_name' => 'sys_cron_job',
            'dict_code' => 'status',
            'dict_label' => '任务状态',
            'items' => [
                ['item_label' => '禁用', 'item_value' => '0', 'sort_order' => 1],
                ['item_label' => '启用', 'item_value' => '1', 'sort_order' => 2],
            ],
        ],
        [
            'dict_name' => 'ip_blacklist',
            'dict_code' => 'status',
            'dict_label' => '黑名单状态',
            'items' => [
                ['item_label' => '已过期', 'item_value' => '0', 'sort_order' => 1],
                ['item_label' => '生效中', 'item_value' => '1', 'sort_order' => 2],
                ['item_label' => '已解封', 'item_value' => '2', 'sort_order' => 3],
            ],
        ],

        // ==================== 通用字典 ====================

        [
            'dict_name' => 'common',
            'dict_code' => 'gender',
            'dict_label' => '性别',
            'items' => [
                ['item_label' => '未知', 'item_value' => '0', 'sort_order' => 1],
                ['item_label' => '男', 'item_value' => '1', 'sort_order' => 2],
                ['item_label' => '女', 'item_value' => '2', 'sort_order' => 3],
            ],
        ],
        [
            'dict_name' => 'common',
            'dict_code' => 'yes_no',
            'dict_label' => '是否',
            'items' => [
                ['item_label' => '否', 'item_value' => '0', 'sort_order' => 1],
                ['item_label' => '是', 'item_value' => '1', 'sort_order' => 2],
            ],
        ],
        [
            'dict_name' => 'common',
            'dict_code' => 'file_type',
            'dict_label' => '文件类型',
            'items' => [
                ['item_label' => '图片', 'item_value' => 'image', 'sort_order' => 1],
                ['item_label' => '文档', 'item_value' => 'document', 'sort_order' => 2],
                ['item_label' => '视频', 'item_value' => 'video', 'sort_order' => 3],
                ['item_label' => '音频', 'item_value' => 'audio', 'sort_order' => 4],
                ['item_label' => '压缩包', 'item_value' => 'archive', 'sort_order' => 5],
                ['item_label' => '其他', 'item_value' => 'other', 'sort_order' => 99],
            ],
        ],
        [
            'dict_name' => 'common',
            'dict_code' => 'storage_type',
            'dict_label' => '存储类型',
            'items' => [
                ['item_label' => '本地存储', 'item_value' => 'local', 'sort_order' => 1],
                ['item_label' => '阿里云OSS', 'item_value' => 'oss', 'sort_order' => 2],
                ['item_label' => 'OSS CDN', 'item_value' => 'oss-cdn', 'sort_order' => 3],
                ['item_label' => '腾讯云COS', 'item_value' => 'cos', 'sort_order' => 4],
                ['item_label' => '七牛云', 'item_value' => 'qiniu', 'sort_order' => 5],
                ['item_label' => 'AWS S3', 'item_value' => 's3', 'sort_order' => 6],
            ],
        ],
        [
            'dict_name' => 'common',
            'dict_code' => 'notice_type',
            'dict_label' => '通知类型',
            'items' => [
                ['item_label' => '系统通知', 'item_value' => '1', 'sort_order' => 1],
                ['item_label' => '公告', 'item_value' => '2', 'sort_order' => 2],
                ['item_label' => '提醒', 'item_value' => '3', 'sort_order' => 3],
                ['item_label' => '警告', 'item_value' => '4', 'sort_order' => 4],
            ],
        ],
        [
            'dict_name' => 'common',
            'dict_code' => 'notice_target_type',
            'dict_label' => '通知目标类型',
            'items' => [
                ['item_label' => '全部用户', 'item_value' => '1', 'sort_order' => 1],
                ['item_label' => '指定管理员', 'item_value' => '2', 'sort_order' => 2],
                ['item_label' => '指定角色', 'item_value' => '3', 'sort_order' => 3],
                ['item_label' => '指定部门', 'item_value' => '4', 'sort_order' => 4],
            ],
        ],
        [
            'dict_name' => 'common',
            'dict_code' => 'cron_job_category',
            'dict_label' => '定时任务分类',
            'items' => [
                ['item_label' => '数据同步', 'item_value' => 'sync', 'sort_order' => 1],
                ['item_label' => '数据清理', 'item_value' => 'cleanup', 'sort_order' => 2],
                ['item_label' => '报表生成', 'item_value' => 'report', 'sort_order' => 3],
                ['item_label' => '数据备份', 'item_value' => 'backup', 'sort_order' => 4],
                ['item_label' => '数据统计', 'item_value' => 'statistics', 'sort_order' => 5],
                ['item_label' => '系统监控', 'item_value' => 'monitor', 'sort_order' => 6],
                ['item_label' => '消息通知', 'item_value' => 'notification', 'sort_order' => 7],
                ['item_label' => '其他', 'item_value' => 'other', 'sort_order' => 99],
            ],
        ],
        [
            'dict_name' => 'common',
            'dict_code' => 'error_type',
            'dict_label' => '错误类型',
            'items' => [
                ['item_label' => '登录失败', 'item_value' => 'login_failure', 'sort_order' => 1],
                ['item_label' => 'SQL注入', 'item_value' => 'sql_injection', 'sort_order' => 2],
                ['item_label' => 'XSS攻击', 'item_value' => 'xss_attack', 'sort_order' => 3],
                ['item_label' => 'CSRF攻击', 'item_value' => 'csrf_attack', 'sort_order' => 4],
                ['item_label' => '命令注入', 'item_value' => 'command_injection', 'sort_order' => 5],
                ['item_label' => '频繁请求', 'item_value' => 'rate_limit', 'sort_order' => 6],
            ],
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = \millisecond();

        foreach ($this->dicts as $dict) {
            // 创建或获取字典（使用 dict_name + dict_code 唯一约束）
            $dictModel = SysDictModel::updateOrCreate(
                [
                    'dict_name' => $dict['dict_name'],
                    'dict_code' => $dict['dict_code'],
                ],
                [
                    'status' => 1,
                    'update_time' => $now,
                ]
            );

            // 如果是新创建的，设置 create_time
            if ($dictModel->wasRecentlyCreated) {
                $dictModel->create_time = $now;
                $dictModel->save();
            }

            // 删除旧的字典项
            SysDictItemModel::where('dict_id', $dictModel->id)->delete();

            // 创建新的字典项
            foreach ($dict['items'] as $item) {
                SysDictItemModel::create([
                    'dict_id' => $dictModel->id,
                    'item_label' => $item['item_label'],
                    'item_value' => $item['item_value'],
                    'sort_order' => $item['sort_order'],
                    'status' => 1,
                    'create_time' => $now,
                ]);
            }

            $this->command->info("✓ 字典 [{$dict['dict_name']}.{$dict['dict_code']}] 填充完成");
        }

        $this->command->info('字典数据填充完成！');
        $this->command->comment('提示: 使用 DictCache::warmUp() 预热缓存');
    }
}
