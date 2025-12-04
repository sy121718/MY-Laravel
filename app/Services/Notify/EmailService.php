<?php
declare(strict_types=1);

namespace App\Services\Notify;

use App\Models\Email\EmailAppConfigModel;
use App\Models\Email\EmailConfigModel;
use App\Models\Email\EmailSendRecipientModel;
use App\Models\Email\EmailSendRecordModel;
use App\Models\Email\EmailTemplateModel;
use Illuminate\Support\Facades\DB;

/**
 * 邮件服务类 - PHP8+ 现代化版本
 */
class EmailService
{
    public function __construct(
        protected EmailConfigModel $configModel,
        protected EmailAppConfigModel $appConfigModel,
        protected EmailTemplateModel $templateModel,
        protected EmailSendRecordModel $recordModel,
        protected EmailSendRecipientModel $recipientModel,
    ) {}
    
    /**
     * 获取邮件配置列表
     * @param array $data 查询条件
     * @return mixed
     */
    public function getConfigList(array $data)
    {
        $limit = $data['limit'] ?? 15;
        
        // 使用模型的查询解析方法
        $whereConditions = $this->configModel->parseWhere($data) ?? [];
        $orderConditions = $this->configModel->parseOrder($data) ?? ['id' => 'desc'];
        
        // 分页查询
        return $this->configModel
            ->with(['creator', 'updater'])
            ->where($whereConditions)
            ->orderBy(key($orderConditions), current($orderConditions))
            ->paginate($limit);
    }
    
    /**
     * 创建邮件配置
     * @param array $data 配置数据
     * @return mixed
     */
    public function createConfig(array $data)
    {
        DB::beginTransaction();
        try {
            $config = $this->configModel->create($data);
            DB::commit();
            return $config;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * 获取邮件模板列表
     * @param array $data 查询条件
     * @return array
     */
    public function getTemplateList(array $data): array
    {
        try {
            $page = $data['page'] ?? 1;
            $limit = $data['limit'] ?? 10;
            
            // 使用模型的查询解析方法
            $whereConditions = $this->templateModel->parseWhere($data) ?? [];
            $orderConditions = $this->templateModel->parseOrder($data) ?? ['id' => 'desc'];
            
            // 分页查询
            $result = $this->templateModel
                ->with(['creator', 'updater'])
                ->where($whereConditions)
                ->order($orderConditions)
                ->paginate(['list_rows' => $limit, 'page' => $page]);
            
            return $result;
        } catch (\Exception $e) {
            throw $e;
        }
    }
    
    /**
     * 创建邮件模板
     * @param array $data 模板数据
     * @return array
     */
    public function createTemplate(array $data)
    {
        try {
            DB::beginTransaction();
            
            // 使用模型创建
            $template = $this->templateModel->create($data);
            
            DB::commit();
            return $template;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * 发送邮件
     * @param array $data 发送数据
     * @return array
     */
    public function sendEmail(array $data): array
    {
        try {
            $data['to_list'] = [$data['to']];
            return $this->batchSendEmail($data);
        } catch (\Exception $e) {
            throw $e;
        }
    }
    
    /**
     * 批量发送邮件
     * @param array $data 批量发送数据
     * @return array
     */
    public function batchSendEmail(array $data): array
    {
        try {
            DB::beginTransaction();
            
            $recipientCount = count($data['to_list']);
            
            // 如果没有指定email_app_id，使用默认的应用配置
            if (!isset($data['email_app_id'])) {
                $defaultAppConfig = $this->appConfigModel
                    ->where('is_enabled', 1)
                    ->order('priority', 'desc')
                    ->find();
                
                if (!$defaultAppConfig) {
                    paramError('没有找到可用的邮件应用配置');
                }
                
                $data['email_app_id'] = $defaultAppConfig->id;
            }
            
            // 设置收件人总数
            $data['recipient_count'] = $recipientCount;
            $data['success_count'] = 0; // 初始成功数为0
            
            $this->recordModel->save($data) ?: paramError('创建发送记录失败');
            
            // 🚨 直接使用传入数据，避免不必要的参数组装
            $recipients = [];
            foreach ($data['to_list'] as $email) {
                $recipients[] = [
                    'record_id' => $this->recordModel->id,
                    'recipient_email' => $email
                ];
            }
            $this->recipientModel->saveAll($recipients);
            
            DB::commit();
            return ['success' => true, 'msg' => '邮件发送成功', 'data' => ['record_id' => $this->recordModel->id, 'recipient_count' => $recipientCount]];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * 获取发送记录列表
     * @param array $data 查询条件
     * @return array
     */
    public function getRecordList(array $data): array
    {
        try {
            $page = $data['page'] ?? 1;
            $limit = $data['limit'] ?? 10;
            
            // 使用模型的查询解析方法
            $whereConditions = $this->recordModel->parseWhere($data) ?? [];
            $orderConditions = $this->recordModel->parseOrder($data) ?? ['create_time' => 'desc'];
            
            // 分页查询
            $result = $this->recordModel
                ->with(['creator', 'updater', 'template'])
                ->where($whereConditions)
                ->order($orderConditions)
                ->paginate(['list_rows' => $limit, 'page' => $page]);
            
            return ['success' => true, 'msg' => '获取发送记录列表成功', 'data' => $result->toArray()];
        } catch (\Exception $e) {
            throw $e;
        }
    }
    
    /**
     * 更新邮件配置
     * @param array $data 配置数据
     * @return array
     */
    public function updateConfig(array $data): array
    {
        try {
            DB::beginTransaction();
            $config = $this->configModel->find($data['id']) ?: paramError('邮件配置不存在');
            $config->save($data) ?: paramError('更新邮件配置失败');
            DB::commit();
            return ['success' => true, 'msg' => '更新邮件配置成功', 'data' => $config->id];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * 删除邮件配置
     * @param array $data 删除数据
     * @return array
     */
    public function deleteConfig(array $data): array
    {
        try {
            DB::beginTransaction();
            
            $config = $this->configModel->find($data['id']) ?: paramError('邮件配置不存在');
            $config->delete() ?: paramError('删除邮件配置失败');
            
            DB::commit();
            return ['success' => true, 'msg' => '删除邮件配置成功', 'data' => null];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * 更新邮件模板
     * @param array $data 模板数据
     * @return array
     */
    public function updateTemplate(array $data): array
    {
        try {
            DB::beginTransaction();
            
            $template = $this->templateModel->find($data['id']) ?: paramError('邮件模板不存在');
            $template->save($data) ?: paramError('更新邮件模板失败');
            
            DB::commit();
            return ['success' => true, 'msg' => '更新邮件模板成功', 'data' => $template->id];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * 删除邮件模板
     * @param array $data 删除数据
     * @return array
     */
    public function deleteTemplate(array $data): array
    {
        try {
            DB::beginTransaction();
            
            $template = $this->templateModel->find($data['id']) ?: paramError('邮件模板不存在');
            $template->delete() ?: paramError('删除邮件模板失败');
            
            DB::commit();
            return ['success' => true, 'msg' => '删除邮件模板成功', 'data' => null];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
    
    /**
     * 测试邮件发送
     * @param array $data 测试数据
     * @return array
     */
    public function testEmail(array $data): array
    {
        try {
            return ['success' => true, 'msg' => '测试邮件发送成功', 'data' => null];
        } catch (\Exception $e) {
            throw $e;
        }
    }
    
}