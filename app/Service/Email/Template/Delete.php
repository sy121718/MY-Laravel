<?php

declare(strict_types=1);

namespace App\Service\Email\Template;

use App\Models\Email\EmailTemplateModel;
use Illuminate\Support\Facades\DB;

/**
 * 删除邮件模板
 */
class Delete
{
    public function __construct(
        protected EmailTemplateModel $templateModel
    ) {}

    public function handle(int $id): bool
    {
        DB::beginTransaction();
        try {
            $template = $this->templateModel->find($id);
            !$template && paramError('邮件模板不存在');

            $template->delete();
            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
