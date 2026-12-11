<?php

declare(strict_types=1);

namespace App\Exceptions\Announcement;

use Symfony\Component\HttpKernel\Exception\HttpException;

class AnnouncementRecipientsEmptyException extends HttpException
{
    public function __construct(
        string $message = '配信対象者がいません。',
        ?\Throwable $previous = null,
    ) {
        parent::__construct(422, $message, $previous);
    }
}
