<?php
declare(strict_types=1);

namespace App\Service\Email\Template;

use App\Models\Email\EmailTemplateModel;
use Illuminate\Support\Facades\DB;

/**
 * 更新邮件模板
 */
class Update
{
    public function __construct(
        protected EmailTemplateModel $templateModel
    ) {}

    public function handle(array $data): bool
    {
        DB::beginTransaction();
        try {
            $template = $this->templateModel->find($data['id']);
            !$template && paramError('邮件模板不存在');

            $template->update($data);
            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
