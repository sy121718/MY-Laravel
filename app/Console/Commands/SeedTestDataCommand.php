<?php
declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Admin\SysAdminModel;
use App\Models\Admin\SysAdminSessionsModel;
use App\Models\Attachment\SysAttachmentModel;
use App\Models\Config\SysConfigModel;
use App\Models\CronJob\SysCronJobModel;
use App\Models\Dict\SysDictModel;
use App\Models\Email\EmailSendRecordModel;
use App\Models\Email\EmailTemplateModel;
use App\Models\FileCategory\SysFileCategoryModel;
use App\Models\IpBlacklist\IpBlacklistModel;
use App\Models\Log\SysLoginLogModel;
use App\Models\Log\SysOperationLogsModel;
use App\Models\Menu\SysMenusModel;
use App\Models\Notice\NoticeModel;
use App\Models\Permission\SysPermissionDictModel;
use App\Models\Role\SysRoleModel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 插入测试数据
 *
 * 用法: php artisan test-data:seed
 */
class SeedTestDataCommand extends Command
{
    protected $signature = 'test-data:seed {--count=1000000 : 总数据量}';
    protected $description = '插入大量测试数据用于性能测试（附件系统占80%）';

    public function handle(): int
    {
        $totalCount = (int) $this->option('count');

        // 计算各部分数量：附件占80%，其他数据占20%
        $attachmentCount = (int) ($totalCount * 0.8);  // 80% 附件
        $remainingCount = $totalCount - $attachmentCount;  // 剩余20%

        // 其他数据平均分配剩余的20%（约24种数据类型）
        $otherCount = max(1, (int) ($remainingCount / 24));

        $this->info("开始插入测试数据...");
        $this->info("总目标: {$totalCount} 条");
        $this->info("├─ 附件系统: {$attachmentCount} 条 (80%)");
        $this->info("└─ 其他数据: " . ($otherCount * 24) . " 条 (20%)");
        $this->newLine();

        $startTime = microtime(true);

        // 1. 确保有基础管理员
        $this->seedAdmins();

        // 2. 插入角色数据
        $this->seedRoles($otherCount);

        // 3. 插入菜单数据
        $this->seedMenus(min($otherCount, 1000));

        // 4. 插入登录日志
        $this->seedLoginLogs($otherCount);

        // 5. 插入操作日志
        $this->seedOperationLogs($otherCount);

        // 6. 插入系统配置
        $this->seedConfigs(min($otherCount, 100));

        // 7. 插入通知
        $this->seedNotices($otherCount);

        // 8. 插入定时任务
        $this->seedCronJobs(min($otherCount, 50));

        // 9. 插入IP黑名单
        $this->seedIpBlacklist(min($otherCount, 500));

        // 10. 插入邮件模板
        $this->seedEmailTemplates(min($otherCount, 50));

        // 11. 插入邮件发送记录
        $this->seedEmailSendRecords($otherCount);

        // 12. 插入邮件收件人
        $this->seedEmailRecipients($otherCount);

        // 13. 插入字典数据
        $this->seedDicts(min($otherCount, 20));

        // 14. 插入文件分类（附件相关，多分配一些）
        $this->seedFileCategories(min($otherCount * 2, 10));

        // 15. 插入附件（核心数据，占80%）
        $this->seedAttachments($attachmentCount);

        // 16. 插入权限字典
        $this->seedPermissions(min($otherCount, 100));

        // 17. 插入管理员会话
        $this->seedAdminSessions(min($otherCount, 200));

        // 18. 插入管理员角色关联
        $this->seedAdminRoles(min($otherCount, 200));

        // 19. 插入角色菜单关联
        $this->seedRoleMenus(min($otherCount, 500));

        // 20. 插入菜单权限关联
        $this->seedMenuPermissions(min($otherCount, 500));

        // 21. 插入通知目标
        $this->seedNoticeTargets($otherCount);

        // 22. 插入通知阅读记录
        $this->seedNoticeReads($otherCount);

        // 23. 插入管理员站点关联
        $this->seedAdminSites(min($otherCount, 100));

        // 24. 插入管理员社交账号
        $this->seedAdminSocials(min($otherCount, 50));

        $duration = round(microtime(true) - $startTime, 2);

        $this->newLine();
        $this->info("✅ 测试数据插入完成！耗时 {$duration} 秒");
        $this->newLine();

        $this->displayStatistics();

        return Command::SUCCESS;
    }

    /**
     * 确保有基础管理员
     */
    private function seedAdmins(): void
    {
        $this->info('✓ 确保有测试管理员...');
        if (SysAdminModel::count() === 0) {
            SysAdminModel::create([
                'id' => 1,
                'username' => 'admin',
                'name' => '超级管理员',
                'password' => bcrypt('123456'),
                'email' => 'admin@example.com',
                'is_admin' => 1,
                'status' => 1,
                'create_by' => 0,
                'update_by' => 0,
            ]);
        }
    }

    /**
     * 插入角色数据
     */
    private function seedRoles(int $count): void
    {
        $this->info("✓ 插入 {$count} 条角色数据...");
        $chunks = array_chunk(range(1, $count), 1000);
        $adminId = SysAdminModel::first()?->id ?? 1;

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $data[] = [
                    'role_name' => "测试角色_{$i}",
                    'role_code' => "test_role_{$i}",
                    'role_type' => rand(1, 3),
                    'remark' => "这是测试角色 {$i} 的备注",
                    'status' => rand(0, 1),
                    'sort_order' => rand(0, 1000),
                    'create_by' => $adminId,
                    'update_by' => $adminId,
                    'create_time' => date('Y-m-d H:i:s'),
                    'update_time' => date('Y-m-d H:i:s'),
                ];
            }
            DB::table('sys_role')->insertOrIgnore($data);
        }
    }

    /**
     * 插入菜单数据
     */
    private function seedMenus(int $count): void
    {
        $this->info("✓ 插入 {$count} 条菜单数据...");
        $chunks = array_chunk(range(1, $count), 1000);
        $adminId = SysAdminModel::first()?->id ?? 1;

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $data[] = [
                    'menu_name' => "测试菜单_{$i}",
                    'menu_code' => "test_menu_{$i}",
                    'parent_id' => rand(0, 10),
                    'type' => rand(0, 3),
                    'icon' => 'icon-' . rand(1, 100),
                    'sort_order' => rand(0, 1000),
                    'status' => rand(0, 1),
                    'is_hidden' => rand(0, 1),
                    'is_public' => rand(0, 1),
                    'create_by' => $adminId,
                    'update_by' => $adminId,
                    'create_time' => date('Y-m-d H:i:s'),
                    'update_time' => date('Y-m-d H:i:s'),
                ];
            }
            DB::table('sys_menus')->insertOrIgnore($data);
        }
    }

    /**
     * 插入登录日志
     */
    private function seedLoginLogs(int $count): void
    {
        $this->info("✓ 插入 {$count} 条登录日志...");
        $chunks = array_chunk(range(1, $count), 1000);
        $adminId = SysAdminModel::first()?->id ?? 1;
        $admin = SysAdminModel::find($adminId);

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $loginTime = date('Y-m-d H:i:s', time() - rand(0, 86400 * 30));
                $data[] = [
                    'user_id' => $adminId,
                    'username' => $admin?->username ?? 'admin',
                    'ip_address' => long2ip(rand(0x1000000, 0xFE000000)),
                    'location' => $this->getRandomLocation(),
                    'user_agent' => $this->getRandomUserAgent(),
                    'device_type' => ['desktop', 'mobile', 'tablet'][$i % 3],
                    'login_time' => $loginTime,
                    'status' => rand(0, 1),
                    'msg' => rand(0, 1) ? '登录成功' : '密码错误',
                    'session_id' => 'session_' . md5((string) ($i + time())),
                ];
            }
            DB::table('sys_login_log')->insertOrIgnore($data);
        }
    }

    /**
     * 插入操作日志
     */
    private function seedOperationLogs(int $count): void
    {
        $this->info("✓ 插入 {$count} 条操作日志...");
        $chunks = array_chunk(range(1, $count), 1000);
        $adminId = SysAdminModel::first()?->id ?? 1;

        $operations = [
            '创建数据', '更新数据', '删除数据', '查询数据', '导出数据',
            '导入数据', '审核通过', '审核拒绝', '发布内容', '下线内容',
            '用户登录', '用户注销', '修改密码', '重置密码', '权限变更',
        ];

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $createTime = date('Y-m-d H:i:s', time() - rand(0, 86400 * 30));
                $data[] = [
                    'admin_id' => $adminId,
                    'menu_id' => rand(1, min(100, $count)),
                    'operation' => $operations[array_rand($operations)],
                    'api_path' => '/api/' . rand(1, 100) . '/' . rand(1, 100),
                    'http_method' => ['GET', 'POST', 'PUT', 'DELETE'][rand(0, 3)],
                    'request_data' => json_encode(['test' => 'data', 'id' => $i], JSON_UNESCAPED_UNICODE),
                    'response_data' => json_encode(['success' => true, 'data' => ['id' => $i]], JSON_UNESCAPED_UNICODE),
                    'ip' => long2ip(rand(0x1000000, 0xFE000000)),
                    'location' => $this->getRandomLocation(),
                    'user_agent' => $this->getRandomUserAgent(),
                    'result' => rand(0, 1),
                    'content' => rand(0, 1) ? '操作成功' : '操作失败',
                    'execution_time' => rand(10, 1000),
                    'create_by' => $adminId,
                    'create_time' => $createTime,
                ];
            }
            DB::table('sys_operation_logs')->insertOrIgnore($data);
        }
    }

    /**
     * 插入系统配置
     */
    private function seedConfigs(int $count): void
    {
        $this->info("✓ 插入 {$count} 条系统配置...");
        $adminId = SysAdminModel::first()?->id ?? 1;

        // 定义不同类型的配置模板
        $configTemplates = [
            // 邮箱配置
            [
                'group_key' => 'email_smtp',
                'group_name' => 'SMTP邮箱配置',
                'config_data' => [
                    'host' => 'smtp.example.com',
                    'port' => 465,
                    'username' => 'noreply@example.com',
                    'password' => 'encrypted_password',
                    'encryption' => 'ssl',
                    'from_address' => 'noreply@example.com',
                    'from_name' => '系统通知',
                ],
                'remark' => '系统邮件发送服务器配置',
            ],
            [
                'group_key' => 'email_imap',
                'group_name' => 'IMAP邮箱配置',
                'config_data' => [
                    'host' => 'imap.example.com',
                    'port' => 993,
                    'username' => 'receive@example.com',
                    'password' => 'encrypted_password',
                    'encryption' => 'tls',
                ],
                'remark' => '邮件接收服务器配置',
            ],
            // 云存储配置
            [
                'group_key' => 'storage_aliyun_oss',
                'group_name' => '阿里云OSS配置',
                'config_data' => [
                    'access_key' => 'LTAI5txxxxxx',
                    'secret_key' => 'encrypted_secret',
                    'bucket' => 'my-bucket',
                    'endpoint' => 'oss-cn-hangzhou.aliyuncs.com',
                    'cdn_domain' => 'cdn.example.com',
                    'is_cname' => true,
                    'prefix' => 'uploads/',
                ],
                'remark' => '阿里云对象存储配置',
            ],
            [
                'group_key' => 'storage_qcloud_cos',
                'group_name' => '腾讯云COS配置',
                'config_data' => [
                    'secret_id' => 'AKIDxxxxxx',
                    'secret_key' => 'encrypted_secret',
                    'bucket' => 'my-bucket-1234567890',
                    'region' => 'ap-guangzhou',
                    'cdn_domain' => 'cdn.example.com',
                    'prefix' => 'uploads/',
                ],
                'remark' => '腾讯云对象存储配置',
            ],
            [
                'group_key' => 'storage_aws_s3',
                'group_name' => 'AWS S3配置',
                'config_data' => [
                    'access_key' => 'AKIAxxxxxx',
                    'secret_key' => 'encrypted_secret',
                    'bucket' => 'my-bucket',
                    'region' => 'us-east-1',
                    'endpoint' => 's3.amazonaws.com',
                    'path_style' => false,
                ],
                'remark' => 'AWS S3存储配置',
            ],
            [
                'group_key' => 'storage_minio',
                'group_name' => 'MinIO配置',
                'config_data' => [
                    'endpoint' => 'http://localhost:9000',
                    'access_key' => 'minioadmin',
                    'secret_key' => 'minioadmin',
                    'bucket' => 'laravel-uploads',
                    'use_ssl' => false,
                ],
                'remark' => '自建MinIO对象存储配置',
            ],
            // 短信配置
            [
                'group_key' => 'sms_aliyun',
                'group_name' => '阿里云短信配置',
                'config_data' => [
                    'access_key' => 'LTAI5txxxxxx',
                    'secret_key' => 'encrypted_secret',
                    'sign_name' => '系统通知',
                    'template_code' => 'SMS_123456789',
                ],
                'remark' => '阿里云短信服务配置',
            ],
            [
                'group_key' => 'sms_qcloud',
                'group_name' => '腾讯云短信配置',
                'config_data' => [
                    'secret_id' => 'AKIDxxxxxx',
                    'secret_key' => 'encrypted_secret',
                    'sdk_app_id' => '1234567890',
                    'sign_name' => '系统通知',
                    'template_id' => '123456',
                ],
                'remark' => '腾讯云短信服务配置',
            ],
            // 系统配置
            [
                'group_key' => 'system_basic',
                'group_name' => '系统基础配置',
                'config_data' => [
                    'site_name' => '管理系统',
                    'site_url' => 'https://example.com',
                    'timezone' => 'Asia/Shanghai',
                    'language' => 'zh-CN',
                    'logo' => '/uploads/logo.png',
                ],
                'remark' => '系统基础设置',
            ],
            [
                'group_key' => 'system_security',
                'group_name' => '系统安全配置',
                'config_data' => [
                    'password_min_length' => 6,
                    'password_require_uppercase' => false,
                    'password_require_number' => true,
                    'password_require_special' => false,
                    'login_max_attempts' => 5,
                    'login_lockout_duration' => 30,
                    'session_lifetime' => 120,
                ],
                'remark' => '系统安全策略设置',
            ],
            [
                'group_key' => 'system_upload',
                'group_name' => '文件上传配置',
                'config_data' => [
                    'max_file_size' => 10485760,
                    'allowed_image_types' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
                    'allowed_document_types' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt'],
                    'allowed_video_types' => ['mp4', 'avi', 'mov'],
                    'storage_type' => 'local',
                ],
                'remark' => '文件上传限制配置',
            ],
        ];

        // 先插入模板配置（使用 insertOrIgnore 避免重复键冲突）
        foreach ($configTemplates as $template) {
            DB::table('sys_config')->insertOrIgnore([
                'group_key' => $template['group_key'],
                'group_name' => $template['group_name'],
                'config_data' => json_encode($template['config_data'], JSON_UNESCAPED_UNICODE),
                'remark' => $template['remark'],
                'status' => 1,
                'create_by' => $adminId,
                'update_by' => $adminId,
                'create_time' => date('Y-m-d H:i:s'),
                'update_time' => date('Y-m-d H:i:s'),
            ]);
        }

        // 插入额外的随机配置数据以达到指定数量
        $remainingCount = $count - count($configTemplates);
        if ($remainingCount > 0) {
            $chunks = array_chunk(range(1, $remainingCount), 100);
            foreach ($chunks as $chunk) {
                $data = [];
                foreach ($chunk as $i) {
                    $type = rand(1, 5);
                    $configData = match($type) {
                        1 => [ // 自定义配置
                            'key1' => "value_{$i}",
                            'key2' => rand(100, 999),
                            'enabled' => rand(0, 1) === 1,
                        ],
                        2 => [ // API配置
                            'api_url' => "https://api{$i}.example.com",
                            'api_key' => "key_{$i}",
                            'api_secret' => "secret_{$i}",
                            'timeout' => rand(5, 30),
                        ],
                        3 => [ // 数据库配置
                            'host' => "db{$i}.example.com",
                            'port' => 3306,
                            'database' => "db_{$i}",
                            'charset' => 'utf8mb4',
                        ],
                        4 => [ // 缓存配置
                            'driver' => 'redis',
                            'host' => '127.0.0.' . ($i % 256),
                            'port' => 6379,
                            'password' => null,
                            'database' => $i % 16,
                        ],
                        default => [ // 其他配置
                            'setting1' => "value1_{$i}",
                            'setting2' => "value2_{$i}",
                            'nested' => [
                                'level1' => "nested_{$i}",
                                'level2' => rand(1, 100),
                            ],
                        ],
                    };

                    $data[] = [
                        'group_key' => "custom_config_{$i}",
                        'group_name' => "自定义配置_{$i}",
                        'config_data' => json_encode($configData, JSON_UNESCAPED_UNICODE),
                        'remark' => "这是自定义测试配置 {$i}",
                        'status' => rand(0, 1),
                        'create_by' => $adminId,
                        'update_by' => $adminId,
                        'create_time' => date('Y-m-d H:i:s'),
                        'update_time' => date('Y-m-d H:i:s'),
                    ];
                }
                DB::table('sys_config')->insertOrIgnore($data);
            }
        }
    }

    /**
     * 插入通知
     */
    private function seedNotices(int $count): void
    {
        $this->info("✓ 插入 {$count} 条通知...");
        $chunks = array_chunk(range(1, $count), 1000);
        $adminId = SysAdminModel::first()?->id ?? 1;

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $data[] = [
                    'title' => "测试通知_{$i}",
                    'content' => "这是测试通知 {$i} 的内容，包含了一些详细信息。",
                    'notice_type' => rand(1, 3),
                    'is_top' => rand(0, 1),
                    'is_popup' => rand(0, 1),
                    'publish_time' => date('Y-m-d H:i:s'),
                    'expire_time' => date('Y-m-d H:i:s', strtotime('+7 days')),
                    'read_count' => rand(0, 1000),
                    'status' => rand(0, 1),
                    'create_by' => $adminId,
                    'update_by' => $adminId,
                    'create_time' => date('Y-m-d H:i:s'),
                    'update_time' => date('Y-m-d H:i:s'),
                ];
            }
            DB::table('notice')->insertOrIgnore($data);
        }
    }

    /**
     * 插入定时任务
     */
    private function seedCronJobs(int $count): void
    {
        $this->info("✓ 插入 {$count} 条定时任务...");
        $chunks = array_chunk(range(1, $count), 100);

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $data[] = [
                    'job_name' => "测试任务_{$i}",
                    'job_category' => "test_category_" . rand(1, 5),
                    'description' => "这是测试任务 {$i}",
                    'cron_expression' => '* * * * *',
                    'command' => "php artisan test:command --id={$i}",
                    'status' => rand(0, 1),
                    'sort_order' => rand(0, 100),
                    'last_sync_time' => rand(0, 1) ? date('Y-m-d H:i:s', time() - rand(0, 86400)) : null,
                    'create_time' => date('Y-m-d H:i:s'),
                    'update_time' => date('Y-m-d H:i:s'),
                ];
             }
            DB::table('sys_cron_job')->insertOrIgnore($data);
        }
    }

    /**
     * 插入IP黑名单
     */
    private function seedIpBlacklist(int $count): void
    {
        $this->info("✓ 插入 {$count} 条IP黑名单...");
        $chunks = array_chunk(range(1, $count), 100);

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $ip = long2ip(rand(0x1000000, 0xFE000000));
                $bannedAt = date('Y-m-d H:i:s', time() - rand(0, 86400 * 30));
                $banDuration = rand(5, 120);
                $data[] = [
                    'ip_address' => $ip,
                    'error_type' => ['login_failure', 'api_abuse', 'sql_injection', 'xss_attack', 'other'][rand(0, 4)],
                    'ban_reason' => "恶意访问_{$i}",
                    'ban_duration' => $banDuration,
                    'banned_at' => $bannedAt,
                    'banned_until' => date('Y-m-d H:i:s', strtotime($bannedAt) + $banDuration * 60),
                    'ban_count' => rand(1, 10),
                    'operator_id' => rand(1, 10),
                    'status' => rand(0, 2),
                    'remark' => "备注信息_{$i}",
                    'create_time' => $bannedAt,
                    'update_time' => date('Y-m-d H:i:s'),
                ];
            }
            DB::table('ip_blacklist')->insertOrIgnore($data);
        }
    }

    /**
     * 插入邮件模板
     */
    private function seedEmailTemplates(int $count): void
    {
        $this->info("✓ 插入 {$count} 条邮件模板...");
        $chunks = array_chunk(range(1, $count), 100);
        $adminId = SysAdminModel::first()?->id ?? 1;

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $data[] = [
                    'template_name' => "测试模板_{$i}",
                    'template_code' => "test_template_{$i}",
                    'subject' => "测试邮件主题 {$i}",
                    'content' => "<p>这是测试邮件 {$i} 的内容</p>",
                    'template_type' => ['notification', 'verification', 'promotion'][$i % 3],
                    'variables' => json_encode(['name' => '用户名', 'code' => '验证码'], JSON_UNESCAPED_UNICODE),
                    'status' => rand(0, 1),
                    'create_by' => $adminId,
                    'update_by' => $adminId,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
            }
            DB::table('email_template')->insertOrIgnore($data);
        }
    }

    /**
     * 插入邮件发送记录
     */
    private function seedEmailSendRecords(int $count): void
    {
        $this->info("✓ 插入 {$count} 条邮件发送记录...");
        $chunks = array_chunk(range(1, $count), 100);
        $adminId = SysAdminModel::first()?->id ?? 1;
        $templateIds = DB::table('email_template')->pluck('id')->toArray();

        if (empty($templateIds)) {
            $templateIds = [1];
        }

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $status = ['pending', 'sending', 'success', 'failed'][rand(0, 3)];
                $total = rand(1, 100);
                $success = $status === 'success' ? $total : ($status === 'failed' ? 0 : rand(0, $total));
                $failed = $total - $success;

                $data[] = [
                    'template_id' => $templateIds[array_rand($templateIds)],
                    'subject' => "测试邮件 {$i}",
                    'content' => "<p>测试内容 {$i}</p>",
                    'status' => $status,
                    'total_recipients' => $total,
                    'success_count' => $success,
                    'failed_count' => $failed,
                    'error_message' => $failed > 0 ? '部分发送失败' : null,
                    'sent_at' => $status === 'success' ? date('Y-m-d H:i:s') : null,
                    'create_by' => $adminId,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
            }
            DB::table('email_send_record')->insertOrIgnore($data);
        }
    }

    /**
     * 插入邮件收件人
     */
    private function seedEmailRecipients(int $count): void
    {
        $this->info("✓ 插入 {$count} 条邮件收件人...");
        $chunks = array_chunk(range(1, $count), 100);
        $recordIds = DB::table('email_send_record')->pluck('id')->toArray();

        if (empty($recordIds)) {
            $this->warn('  跳过：没有邮件发送记录');
            return;
        }

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $status = ['pending', 'sent', 'failed'][rand(0, 2)];
                $data[] = [
                    'record_id' => $recordIds[array_rand($recordIds)],
                    'email' => "user{$i}@example.com",
                    'name' => "用户 {$i}",
                    'status' => $status,
                    'error_message' => $status === 'failed' ? '发送失败' : null,
                    'sent_at' => $status === 'sent' ? date('Y-m-d H:i:s') : null,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
            }
            DB::table('email_send_recipient')->insertOrIgnore($data);
        }
    }

    /**
     * 插入字典数据
     */
    private function seedDicts(int $count): void
    {
        $this->info("✓ 插入 {$count} 条字典数据...");
        $chunks = array_chunk(range(1, $count), 50);
        $adminId = SysAdminModel::first()?->id ?? 1;

        $dictTypes = ['user_status', 'order_status', 'payment_type', 'shipping_type', 'product_category'];

        foreach ($chunks as $chunk) {
            $dictData = [];
            foreach ($chunk as $i) {
                $dictType = $dictTypes[$i % count($dictTypes)];
                $dictData[] = [
                    'dict_name' => "{$dictType}_{$i}",
                    'dict_code' => "{$dictType}_code_{$i}",
                    'dict_type' => $dictType,
                    'status' => rand(0, 1),
                    'create_by' => $adminId,
                    'update_by' => $adminId,
                    'create_time' => date('Y-m-d H:i:s'),
                    'update_time' => date('Y-m-d H:i:s'),
                ];
            }
            // 批量插入字典（忽略重复）
            DB::table('sys_dict')->insertOrIgnore($dictData);

            // 为每个字典添加字典项
            foreach ($chunk as $i) {
                $dictType = $dictTypes[$i % count($dictTypes)];
                $dict = DB::table('sys_dict')
                    ->where('dict_name', "{$dictType}_{$i}")
                    ->where('dict_code', "{$dictType}_code_{$i}")
                    ->first();

                if ($dict) {
                    $items = [];
                    for ($j = 1; $j <= rand(3, 8); $j++) {
                        $items[] = [
                            'dict_id' => $dict->id,
                            'item_label' => "选项 {$j}",
                            'item_value' => "value_{$j}",
                            'sort_order' => $j,
                            'status' => rand(0, 1),
                            'create_by' => $adminId,
                            'update_by' => $adminId,
                            'create_time' => date('Y-m-d H:i:s'),
                            'update_time' => date('Y-m-d H:i:s'),
                        ];
                    }
                    if (!empty($items)) {
                        DB::table('sys_dict_item')->insertOrIgnore($items);
                    }
                }
            }
        }
    }

    /**
     * 插入文件分类
     */
    private function seedFileCategories(int $count): void
    {
        $this->info("✓ 插入 {$count} 条文件分类...");
        $chunks = array_chunk(range(1, $count), 50);
        $adminId = SysAdminModel::first()?->id ?? 1;

        $categoryTypes = ['image', 'document', 'video', 'audio', 'other'];
        $icons = ['icon-image', 'icon-doc', 'icon-video', 'icon-audio', 'icon-file'];

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $typeIndex = $i % count($categoryTypes);
                $data[] = [
                    'category_name' => "{$categoryTypes[$typeIndex]}分类_{$i}",
                    'category_code' => "{$categoryTypes[$typeIndex]}_cat_{$i}",
                    'parent_id' => rand(0, 5),
                    'sort_order' => rand(0, 100),
                    'icon' => $icons[$typeIndex],
                    'status' => rand(0, 1),
                    'create_by' => $adminId,
                    'update_by' => $adminId,
                    'create_time' => date('Y-m-d H:i:s'),
                    'update_time' => date('Y-m-d H:i:s'),
                ];
            }
            DB::table('sys_file_category')->insertOrIgnore($data);
        }
    }

    /**
     * 插入附件（批量优化版本）
     */
    private function seedAttachments(int $count): void
    {
        $this->info("✓ 插入 {$count} 条附件...");
        // 使用批量大小（避免超过MySQL占位符限制）
        $chunkSize = 1000;
        $chunks = array_chunk(range(1, $count), $chunkSize);
        $adminId = SysAdminModel::first()?->id ?? 1;
        $categoryIds = DB::table('sys_file_category')->pluck('id')->toArray();

        if (empty($categoryIds)) {
            $categoryIds = [null];
        }

        $fileTypes = ['image', 'document', 'video', 'audio'];
        $mimeTypes = ['image/jpeg', 'application/pdf', 'video/mp4', 'audio/mpeg'];
        $storageTypes = ['local', 'oss', 'cos', 's3', 'minio'];

        $bar = $this->output->createProgressBar(count($chunks));
        $bar->start();

        foreach ($chunks as $chunkIndex => $chunk) {
            $data = [];
            $baseOffset = $chunkIndex * $chunkSize;
            $currentTime = date('Y-m-d H:i:s');

            foreach ($chunk as $i) {
                $actualIndex = $baseOffset + $i;
                $typeIndex = $actualIndex % count($fileTypes);
                $categoryId = $categoryIds[$actualIndex % count($categoryIds)];

                $data[] = [
                    'category_id' => $categoryId,
                    'file_name' => "test_file_{$actualIndex}.{$fileTypes[$typeIndex]}",
                    'file_path' => "/uploads/" . date('Y/m/d') . "/file_{$actualIndex}.{$fileTypes[$typeIndex]}",
                    'file_size' => rand(1024, 10485760),
                    'file_type' => $fileTypes[$typeIndex],
                    'mime_type' => $mimeTypes[$typeIndex],
                    'storage_type' => $storageTypes[$actualIndex % count($storageTypes)],
                    'storage_path' => "storage/path/{$actualIndex}",
                    'url' => "https://example.com/files/{$actualIndex}",
                    'md5' => md5((string) $actualIndex),
                    'extra_info' => json_encode(['width' => rand(100, 1920), 'height' => rand(100, 1080)], JSON_UNESCAPED_UNICODE),
                    'status' => rand(0, 1),
                    'create_by' => $adminId,
                    'update_by' => $adminId,
                    'create_time' => $currentTime,
                    'update_time' => $currentTime,
                ];
            }

            DB::table('sys_attachment')->insertOrIgnore($data);
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
    }

    /**
     * 插入权限字典
     */
    private function seedPermissions(int $count): void
    {
        $this->info("✓ 插入 {$count} 条权限字典...");
        $chunks = array_chunk(range(1, $count), 100);
        $adminId = SysAdminModel::first()?->id ?? 1;

        $resources = ['admin', 'role', 'menu', 'permission', 'config', 'notice'];
        $actions = ['create', 'update', 'delete', 'view', 'export'];
        $methods = ['GET', 'POST', 'PUT', 'DELETE'];

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $resource = $resources[$i % count($resources)];
                $action = $actions[$i % count($actions)];
                $data[] = [
                    'perm_name' => "{$resource}.{$action}",
                    'perm_code' => "{$resource}:{$action}",
                    'parent_id' => rand(0, 10),
                    'api_path' => "/api/{$resource}/{$action}",
                    'http_method' => $methods[$i % count($methods)],
                    'controller_method' => "{$resource}Controller@{$action}",
                    'is_public' => rand(0, 1),
                    'rate_limit' => rand(60, 600),
                    'route_priority' => rand(1, 100),
                    'remark' => "权限 {$i}",
                    'status' => rand(0, 1),
                    'create_by' => $adminId,
                    'create_time' => date('Y-m-d H:i:s'),
                    'update_by' => $adminId,
                    'update_time' => date('Y-m-d H:i:s'),
                ];
            }
            DB::table('sys_permission_dict')->insertOrIgnore($data);
        }
    }

    /**
     * 插入管理员会话
     */
    private function seedAdminSessions(int $count): void
    {
        $this->info("✓ 插入 {$count} 条管理员会话...");
        $chunks = array_chunk(range(1, $count), 100);
        $adminIds = SysAdminModel::pluck('id')->toArray();

        if (empty($adminIds)) {
            $this->warn('  跳过：没有管理员');
            return;
        }

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $loginTime = date('Y-m-d H:i:s', time() - rand(0, 86400 * 7));
                $data[] = [
                    'admin_id' => $adminIds[array_rand($adminIds)],
                    'device_type' => ['pc', 'mobile', 'app'][$i % 3],
                    'device_info' => json_encode(['os' => 'Windows', 'browser' => 'Chrome'], JSON_UNESCAPED_UNICODE),
                    'jwt_token' => 'jwt_token_' . md5((string) ($i + time())),
                    'login_ip' => long2ip(rand(0x1000000, 0xFE000000)),
                    'login_time' => $loginTime,
                    'last_active_time' => date('Y-m-d H:i:s', strtotime($loginTime) + rand(0, 3600)),
                    'expires_at' => date('Y-m-d H:i:s', strtotime($loginTime) + 7200),
                    'status' => rand(0, 1),
                    'create_time' => $loginTime,
                    'update_time' => date('Y-m-d H:i:s'),
                ];
            }
            DB::table('sys_admin_sessions')->insertOrIgnore($data);
        }
    }

    /**
     * 插入管理员角色关联
     */
    private function seedAdminRoles(int $count): void
    {
        $this->info("✓ 插入 {$count} 条管理员角色关联...");
        $chunks = array_chunk(range(1, $count), 100);
        $adminIds = SysAdminModel::pluck('id')->toArray();
        $roleIds = SysRoleModel::pluck('id')->toArray();

        if (empty($adminIds) || empty($roleIds)) {
            $this->warn('  跳过：没有管理员或角色');
            return;
        }

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $data[] = [
                    'admin_id' => $adminIds[array_rand($adminIds)],
                    'role_id' => $roleIds[array_rand($roleIds)],
                    'create_by' => $adminIds[0],
                    'create_time' => date('Y-m-d H:i:s'),
                    'update_time' => date('Y-m-d H:i:s'),
                ];
            }
            DB::table('sys_admin_role')->insertOrIgnore($data);
        }
    }

    /**
     * 插入角色菜单关联
     */
    private function seedRoleMenus(int $count): void
    {
        $this->info("✓ 插入 {$count} 条角色菜单关联...");
        $chunks = array_chunk(range(1, $count), 100);
        $roleIds = SysRoleModel::pluck('id')->toArray();
        $menuIds = SysMenusModel::pluck('id')->toArray();

        if (empty($roleIds) || empty($menuIds)) {
            $this->warn('  跳过：没有角色或菜单');
            return;
        }

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $data[] = [
                    'role_id' => $roleIds[array_rand($roleIds)],
                    'menu_id' => $menuIds[array_rand($menuIds)],
                    'create_by' => 1,
                    'create_time' => date('Y-m-d H:i:s'),
                    'update_time' => date('Y-m-d H:i:s'),
                ];
            }
            DB::table('sys_role_menu')->insertOrIgnore($data);
        }
    }

    /**
     * 插入菜单权限关联
     */
    private function seedMenuPermissions(int $count): void
    {
        $this->info("✓ 插入 {$count} 条菜单权限关联...");
        $chunks = array_chunk(range(1, $count), 100);
        $menuIds = SysMenusModel::pluck('id')->toArray();
        $permIds = DB::table('sys_permission_dict')->pluck('id')->toArray();

        if (empty($menuIds) || empty($permIds)) {
            $this->warn('  跳过：没有菜单或权限');
            return;
        }

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $data[] = [
                    'menu_id' => $menuIds[array_rand($menuIds)],
                    'permission_id' => $permIds[array_rand($permIds)],
                    'create_by' => 1,
                    'create_time' => date('Y-m-d H:i:s'),
                    'update_time' => date('Y-m-d H:i:s'),
                ];
            }
            DB::table('sys_menu_permission')->insertOrIgnore($data);
        }
    }

    /**
     * 插入通知目标
     */
    private function seedNoticeTargets(int $count): void
    {
        $this->info("✓ 插入 {$count} 条通知目标...");
        $chunks = array_chunk(range(1, $count), 100);
        $noticeIds = NoticeModel::pluck('id')->toArray();
        $adminIds = SysAdminModel::pluck('id')->toArray();

        if (empty($noticeIds) || empty($adminIds)) {
            $this->warn('  跳过：没有通知或管理员');
            return;
        }

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $data[] = [
                    'notice_id' => $noticeIds[array_rand($noticeIds)],
                    'target_type' => rand(1, 3),
                    'target_id' => $adminIds[array_rand($adminIds)],
                ];
            }
            DB::table('notice_target')->insertOrIgnore($data);
        }
    }

    /**
     * 插入通知阅读记录
     */
    private function seedNoticeReads(int $count): void
    {
        $this->info("✓ 插入 {$count} 条通知阅读记录...");
        $chunks = array_chunk(range(1, $count), 100);
        $noticeIds = NoticeModel::pluck('id')->toArray();
        $adminIds = SysAdminModel::pluck('id')->toArray();

        if (empty($noticeIds) || empty($adminIds)) {
            $this->warn('  跳过：没有通知或管理员');
            return;
        }

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $data[] = [
                    'notice_id' => $noticeIds[array_rand($noticeIds)],
                    'user_id' => $adminIds[array_rand($adminIds)],
                    'read_time' => date('Y-m-d H:i:s', time() - rand(0, 86400 * 7)),
                ];
            }
            DB::table('notice_read')->insertOrIgnore($data);
        }
    }

    /**
     * 插入管理员站点关联
     */
    private function seedAdminSites(int $count): void
    {
        $this->info("✓ 插入 {$count} 条管理员站点关联...");
        $chunks = array_chunk(range(1, $count), 100);
        $adminIds = SysAdminModel::pluck('id')->toArray();

        if (empty($adminIds)) {
            $this->warn('  跳过：没有管理员');
            return;
        }

        // 假设站点 ID 范围 1-10
        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $data[] = [
                    'admin_id' => $adminIds[array_rand($adminIds)],
                    'site_id' => rand(1, 10),
                ];
            }
            DB::table('sys_admin_site')->insertOrIgnore($data);
        }
    }

    /**
     * 插入管理员社交账号
     */
    private function seedAdminSocials(int $count): void
    {
        $this->info("✓ 插入 {$count} 条管理员社交账号...");
        $chunks = array_chunk(range(1, $count), 50);
        $adminIds = SysAdminModel::pluck('id')->toArray();

        if (empty($adminIds)) {
            $this->warn('  跳过：没有管理员');
            return;
        }

        $providers = ['wechat', 'qq', 'weibo', 'github', 'dingtalk'];

        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $i) {
                $provider = $providers[$i % count($providers)];
                $adminId = $adminIds[array_rand($adminIds)];
                $bindTime = date('Y-m-d H:i:s', time() - rand(0, 86400 * 30));
                $data[] = [
                    'admin_id' => $adminId,
                    'provider_code' => $provider,
                    'open_id' => "{$provider}_{$adminId}_" . md5((string) $i),
                    'union_id' => "union_id_" . md5((string) ($i + 1000)),
                    'access_token' => 'access_token_' . md5((string) $i),
                    'expires_in' => rand(3600, 2592000),
                    'refresh_token' => 'refresh_token_' . md5((string) ($i + 1)),
                    'bind_time' => $bindTime,
                    'last_login_time' => date('Y-m-d H:i:s', strtotime($bindTime) + rand(0, 86400)),
                    'status' => rand(0, 1),
                ];
            }
            DB::table('sys_admin_social')->insertOrIgnore($data);
        }
    }

    /**
     * 显示统计信息
     */
    private function displayStatistics(): void
    {
        $this->table(['表名', '记录数'], [
            ['管理员', SysAdminModel::count()],
            ['角色', SysRoleModel::count()],
            ['菜单', SysMenusModel::count()],
            ['登录日志', SysLoginLogModel::count()],
            ['操作日志', SysOperationLogsModel::count()],
            ['系统配置', SysConfigModel::count()],
            ['通知', NoticeModel::count()],
            ['定时任务', SysCronJobModel::count()],
            ['IP黑名单', IpBlacklistModel::count()],
            ['邮件模板', EmailTemplateModel::count()],
            ['邮件发送记录', EmailSendRecordModel::count()],
            ['邮件收件人', DB::table('email_send_recipient')->count()],
            ['字典', SysDictModel::count()],
            ['文件分类', SysFileCategoryModel::count()],
            ['附件', SysAttachmentModel::count()],
            ['权限字典', SysPermissionDictModel::count()],
            ['管理员会话', SysAdminSessionsModel::count()],
            ['通知目标', DB::table('notice_target')->count()],
            ['通知阅读', DB::table('notice_read')->count()],
        ]);
    }

    /**
     * 获取随机位置
     */
    private function getRandomLocation(): string
    {
        $locations = [
            '北京市', '上海市', '广州市', '深圳市', '杭州市',
            '成都市', '武汉市', '西安市', '南京市', '重庆市',
            '天津市', '苏州市', '长沙市', '郑州市', '青岛市',
        ];
        return $locations[array_rand($locations)];
    }

    /**
     * 获取随机 User-Agent
     */
    private function getRandomUserAgent(): string
    {
        $agents = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
            'Mozilla/5.0 (Linux; Android 10; SM-G981B) AppleWebKit/537.36',
            'Mozilla/5.0 (iPhone; CPU iPhone OS 14_7_1 like Mac OS X) AppleWebKit/605.1.15',
        ];
        return $agents[array_rand($agents)];
    }
}
