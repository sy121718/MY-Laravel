<?php
declare(strict_types=1);

namespace App\Service\Email\Send;

/**
 * 发送单个邮件
 */
class Send
{
    public function __construct(
        protected BatchSend $batchSendAction
    ) {}

    public function handle(array $data): array
    {
        $data['to_list'] = [$data['to']];

        return $this->batchSendAction->handle($data);
    }
}
