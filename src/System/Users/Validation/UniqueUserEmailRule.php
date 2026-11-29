<?php

declare(strict_types=1);

/*
 * This file is part of the Lemonade Framework.
 *
 * (c) Jan Mudrak <honzamudrak@gmail.com>
 *
 * This source file is licensed under the Apache License, Version 2.0.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Lemonade\Admin\System\Users\Validation;

use Lemonade\Admin\Auth\LocalAuthenticationProvider;
use Lemonade\Admin\System\Users\Services\UserService;
use Lemonade\Framework\Validation\Rule\ValidationRuleInterface;

/**
 * Verifies the format and uniqueness of the normalized user email
 */
final readonly class UniqueUserEmailRule implements ValidationRuleInterface
{
    /**
     * Configures the Users service to verify the uniqueness of an email address
     */
    public function __construct(private readonly UserService $users) {}

    /**
     * Verifies that the email address is valid and not already associated with a user record in the current editor
     *
     * @param array<string, mixed> $data
     */
    public function validate(mixed $value, ?string $param, array $data): bool
    {
        unset($data);

        return is_string($value)
            && filter_var($value, FILTER_VALIDATE_EMAIL) !== false
            && $param !== null
            && ctype_digit($param)
            && $this->users->emailAvailable(LocalAuthenticationProvider::normalizeEmail($value), (int) $param);
    }
}
