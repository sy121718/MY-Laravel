<?php
declare(strict_types=1);

namespace App\Service\Email\Template;

use App\Models\Email\EmailTemplateModel;
use Illuminate\Support\Facades\DB;

/**
 * 创建邮件模板
 */
class Create
{
    public function __construct(
        protected EmailTemplateModel $templateModel
    ) {}

    public function handle(array $data): mixed
    {
        DB::beginTransaction();
        try {
            $result = $this->templateModel->create($data);
            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
