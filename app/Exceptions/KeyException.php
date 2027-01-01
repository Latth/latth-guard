<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Anahtar kurallarından birine takılan işlem. Mesaj kullanıcıya gösterilebilir:
 * API İngilizce halini, web sayfaları çevirisini kullanır.
 */
class KeyException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 422,
        public readonly array $params = [],
    ) {
        parent::__construct($message);
    }

    public static function unusable(bool $disabled): self
    {
        return $disabled
            ? new self('This key has been disabled.', 403)
            : new self('This key has expired.', 403);
    }

    public static function wait(int $seconds): self
    {
        return new self('Please wait :seconds seconds before requesting a new code.', 429, ['seconds' => $seconds]);
    }

    public function translated(?string $locale = null): string
    {
        return __($this->getMessage(), $this->params, $locale);
    }
}
