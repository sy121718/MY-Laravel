<?php
declare(strict_types=1);

namespace App\Services\Notify;

use App\Models\Notice\NoticeModel;
use App\Models\Notice\NoticeReadModel;
use App\Models\Notice\NoticeTargetModel;
use App\Models\System\SysAdminModel;
use App\Models\System\SysDepartmentModel;
use App\Models\System\SysRoleModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 通知服务类 - PHP8+ 现代化版本
 */
class NoticeService
{
    public function __construct(
        protected NoticeModel $noticeModel,
        protected NoticeTargetModel $targetModel,
        protected NoticeReadModel $readModel,
        protected SysAdminModel $adminModel,
        protected SysRoleModel $roleModel,
        protected SysDepartmentModel $deptModel,
        protected EmailService $emailService,
    ) {}
    
    /**
     * 获取通知列表
     * @param array $data 查询条件
     * @return mixed
     */
    public function getList(array $data)
    {
        $limit = $data['limit'] ?? 15;
        
        // 使用模型的查询解析方法
        $whereConditions = $this->noticeModel->parseWhere($data) ?? [];
        $orderConditions = $this->noticeModel->parseOrder($data) ?? ['is_top' => 'desc', 'publish_time' => 'desc'];
        
        // 分页查询
        return $this->noticeModel
            ->with(['creator', 'updater', 'targets'])
            ->where($whereConditions)
            ->orderBy(key($orderConditions), current($orderConditions))
            ->paginate($limit);
    }
    
    /**
     * 创建通知
     * @param array $data 通知数据
     * @return array
     */
    public function create(array $data): array
    {
        Db::startTrans();
        try {
            $this->noticeModel->save($data) ?: ServiceError('创建通知失败');
            // 异步记录操作日志
            $this->taskService->pushOperationLogTask([
                'operation' => '创建通知',
                'api_path' => '/notice/create',
                'http_method' => 'POST',
                'request_data' => $data,
                'response_data' => ['notice_id' => $this->noticeModel->id],
                'result' => 1,
                'content' => "创建通知：{$data['title']}"
            ]);
            
            Db::commit();
            return ['success' => true, 'msg' => '创建通知成功', 'data' => $this->noticeModel->id];
            
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }
    
    /**
     * 更新通知
     * @param array $data 更新数据
     * @return array
     */
    public function update(array $data): array
    {
        Db::startTrans();
        try {
            $noticeId = $data['id'];
            $notice = $this->noticeModel->find($noticeId) ?: ServiceError('通知不存在');
            // 已发布的通知只能修改部分字段
            if ($notice->status == 1) {
                $allowedFields = ['is_top', 'is_popup', 'expire_time'];
                $updateData = array_intersect_key($data, array_flip($allowedFields));
            } else {
                $updateData = $data;
            }
            $result = $this->noticeModel->where('id', $noticeId)->update($updateData) ?: ServiceError('更新通知失败');
            Db::commit();
            return ['success' => true, 'msg' => '更新通知成功', 'data' => null];
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }
    
    /**
     * 删除通知
     * @param array $data 删除数据
     * @return array
     */
    public function delete(array $data): array
    {
        Db::startTrans();
        try {
            $noticeId = $data['id'];
            $notice = $this->noticeModel->find($noticeId) ?: ServiceError('通知不存在');
            ($notice->status != 1) ?: ServiceError('已发布的通知不能删除');
            $this->targetModel->where('notice_id', $noticeId)->delete();
            $this->readModel->where('notice_id', $noticeId)->delete();
            $this->noticeModel->where('id', $noticeId)->delete();
            Db::commit();
            return ['success' => true, 'msg' => '删除通知成功', 'data' => null];
            
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }
    
    /**
     * 发布通知
     * @param array $data 发布数据
     * @return array
     */
    public function publish(array $data): array
    {
        Db::startTrans();
        try {
            $noticeId = $data['id'];
            $notice = $this->noticeModel?->find($noticeId) ?: ServiceError('通知不存在');
            ($notice->status != 1) ?: ServiceError('通知已发布');
            
            $updateData = [
                'status' => 1,
                'publish_time' => $data['publish_time'] ?? time() * 1000
            ];
            
            $result = $this->noticeModel->where('id', $noticeId)->update($updateData) ?: ServiceError('发布通知失败');
            
            Db::commit();
            return ['success' => true, 'msg' => '发布通知成功', 'data' => null];
            
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }
    
    /**
     * 撤回通知
     * @param array $data 撤回数据
     * @return array
     */
    public function withdraw(array $data): array
    {
        Db::startTrans();
        try {
            $noticeId = $data['id'];
            $notice = $this->noticeModel->find($noticeId) ?: ServiceError('通知不存在');
            ($notice->status == 1) ?: ServiceError('只能撤回已发布的通知');
            $result = $this->noticeModel->where('id', $noticeId)->update(['status' => 2]) ?: ServiceError('撤回通知失败');
            Db::commit();
            return ['success' => true, 'msg' => '撤回通知成功', 'data' => null];
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }
    
    /**
     * 设置通知目标
     * @param array $data 目标数据
     * @return array
     */
    public function setTargets(array $data): array
    {
        Db::startTrans();
        try {
            $noticeId = $data['id'];
            $targetType = $data['target_type'];
            $targetIds = $data['target_ids'] ?? [];
            
            $notice = $this->noticeModel->find($noticeId) ?: ServiceError('通知不存在');
            
            $this->targetModel->where('notice_id', $noticeId)->delete();
            
            if ($targetType == 1) {
                $this->targetModel->save([
                    'notice_id' => $noticeId,
                    'target_type' => $targetType,
                    'target_id' => null
                ]);
            } else {
                foreach ($targetIds as $targetId) {
                    $this->targetModel->save([
                        'notice_id' => $noticeId,
                        'target_type' => $targetType,
                        'target_id' => $targetId
                    ]);
                }
            }
            
            Db::commit();
            return ['success' => true, 'msg' => '设置通知目标成功', 'data' => null];
            
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }
    
    /**
     * 获取用户通知列表
     * @param array $data 查询条件
     * @return array
     */
    public function getUserNotices(array $data): array
    {
        try {
            $page = $data['page'] ?? 1;
            $limit = $data['limit'] ?? 10;
            $userId = $data['user_id'] ?? 0;
            
            $where = [
                ['status', '=', 1],
                ['expire_time', '>', time() * 1000]
            ];
            
            if (isset($data['notice_type_filter']) && $data['notice_type_filter'] > 0) {
                $where[] = ['notice_type', '=', $data['notice_type_filter']];
            }
            
            $result = $this->noticeModel
                ->where($where)
                ->order(['is_top' => 'desc', 'publish_time' => 'desc'])
                ->paginate(['list_rows' => $limit, 'page' => $page]);
            
            if ($userId > 0) {
                $readNoticeIds = $this->readModel
                    ->where('user_id', $userId)
                    ->column('notice_id');
                
                foreach ($result->items() as $item) {
                    $item['is_read'] = in_array($item['id'], $readNoticeIds) ? 1 : 0;
                }
            }
            
            return ['success' => true, 'msg' => '获取用户通知列表成功', 'data' => $result->toArray()];
        } catch (\Exception $e) {
            throw $e;
        }
    }
    
    /**
     * 标记通知为已读
     * @param array $data 标记数据
     * @return array
     */
    public function markRead(array $data): array
    {
        try {
            $noticeId = $data['notice_id'];
            $userId = $data['user_id'] ?? 0;
            
            ($userId > 0) ?: ServiceError('用户ID不能为空');
            
            $exists = $this->readModel
                ->where('notice_id', $noticeId)
                ->where('user_id', $userId)
                ->find();
            
            if (!$exists) {
                $this->readModel->save([
                    'notice_id' => $noticeId,
                    'user_id' => $userId,
                    'read_time' => time() * 1000
                ]);
                
                $this->noticeModel->where('id', $noticeId)->inc('read_count');
            }
            
            return ['success' => true, 'msg' => '标记已读成功', 'data' => null];
            
        } catch (\Exception $e) {
            throw $e;
        }
    }
    
    /**
     * 获取未读通知数量
     * @param array $data 查询数据
     * @return array
     */
    public function getUnreadCount(array $data): array
    {
        try {
            $userId = $data['user_id'] ?? 0;
            
            ($userId > 0) ?: ServiceError('用户ID不能为空');
            
            $totalCount = $this->noticeModel
                ->where('status', 1)
                ->where('expire_time', '>', time() * 1000)
                ->count();
            
            $readCount = $this->readModel
                ->where('user_id', $userId)
                ->count();
            
            $unreadCount = $totalCount - $readCount;
            
            return ['success' => true, 'msg' => '获取未读数量成功', 'data' => max(0, $unreadCount)];
            
        } catch (\Exception $e) {
            throw $e;
        }
    }
    
    /**
     * 批量推送通知给
     * @param array $data ['notice_id', 'target_users']
     * @return array
     */
    public function batchPushToUsers(array $data): array
    {
        try {
            $noticeId = $data['notice_id'];
            $targetUsers = $data['target_users'];
            
            // 批量创建通知目标记录
            foreach ($targetUsers as $userId) {
                $this->targetModel->save([
                    'notice_id' => $noticeId,
                    'target_type' => 4, // 指定用户
                    'target_id' => $userId
                ]);
            }
            return ['success' => true, 'msg' => '批量推送成功', 'data' => count($targetUsers)];
        } catch (\Exception $e) {
            Log::error('批量通知推送失败: ' . $e->getMessage());
            return ['success' => false, 'msg' => '批量推送失败: ' . $e->getMessage(), 'data' => null];
        }
    }
    
    /**
     * 发送通知邮件
     * @param array $data 发送数据
     * @return array
     */
    public function sendNoticeEmail(array $data): array
    {
        Db::startTrans();
        try {
            $noticeId = $data['notice_id'];
            $userIds = $data['user_ids'] ?? [];
            
            $notice = $this->noticeModel->find($noticeId) ?: ServiceError('通知不存在');
            
            // 获取用户邮箱
            $emails = $this->getUserEmails($userIds);
            !empty($emails) ?: ServiceError('没有找到有效的用户邮箱');
            
            // 发送邮件
            $successCount = 0;
            foreach ($emails as $email) {
                $result = $this->emailService->sendEmail([
                    'to' => $email,
                    'subject' => $notice->title,
                    'content' => $notice->content,
                    'template_id' => $data['template_id'] ?? null
                ]);
                
                if ($result['success']) {
                    $successCount++;
                }
            }
            
            // 异步记录操作日志
            $this->taskService->pushOperationLogTask([
                'operation' => '发送通知邮件',
                'api_path' => '/notice/sendEmail',
                'http_method' => 'POST',
                'request_data' => $data,
                'response_data' => ['notice_id' => $noticeId, 'success_count' => $successCount],
                'result' => 1,
                'content' => "发送通知邮件：{$notice->title}，成功：{$successCount}个"
            ]);
            
            Db::commit();
            return [
                'success' => true, 
                'msg' => '邮件发送完成', 
                'data' => [
                    'total_count' => count($emails),
                    'success_count' => $successCount,
                    'failed_count' => count($emails) - $successCount
                ]
            ];
            
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }
    
    /**
     * 根据用户ID获取邮箱
     * @param array $userIds 用户ID列表
     * @return array
     */
    private function getUserEmails(array $userIds): array
    {
        return $this->adminModel
            ->whereIn('id', $userIds)
            ->where('email', '<>', '')
            ->column('email');
    }
    
    /**
     * 获取通知统计信息
     * @param array $data 查询条件
     * @return array
     */
    public function getStatistics(array $data): array
    {
        try {
            $startDate = $data['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
            $endDate = $data['end_date'] ?? date('Y-m-d');
            
            $startTime = strtotime($startDate) * 1000;
            $endTime = strtotime($endDate . ' 23:59:59') * 1000;
            
            // 按类型统计
            $typeStats = $this->noticeModel
                ->where('create_time', 'between', [$startTime, $endTime])
                ->field('notice_type, count(*) as count')
                ->group('notice_type')
                ->select()
                ->toArray();
            
            // 按状态统计
            $statusStats = $this->noticeModel
                ->where('create_time', 'between', [$startTime, $endTime])
                ->field('status, count(*) as count')
                ->group('status')
                ->select()
                ->toArray();
            
            // 总阅读量
            $totalReadCount = $this->noticeModel
                ->where('create_time', 'between', [$startTime, $endTime])
                ->sum('read_count');
            
            return [
                'success' => true,
                'msg' => '获取统计信息成功',
                'data' => [
                    'type_stats' => $typeStats,
                    'status_stats' => $statusStats,
                    'total_read_count' => $totalReadCount,
                    'date_range' => ['start_date' => $startDate, 'end_date' => $endDate]
                ]
            ];
            
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
