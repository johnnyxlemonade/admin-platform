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

use Lemonade\Admin\System\Users\Services\UserService;
use Lemonade\Framework\Validation\Rule\ValidationRuleInterface;

/**
 * Verifies the user's identity and the existence of the role specified in the Users editor
 */
final readonly class RoleAssignmentsRule implements ValidationRuleInterface
{
    /**
     * Configures the Users service to verify the active role
     */
    public function __construct(private readonly UserService $users) {}

    /**
     * Accepts an empty input or an existing positive role identifier
     *
     * @param array<string, mixed> $data
     */
    public function validate(mixed $value, ?string $param, array $data): bool
    {
        unset($param, $data);

        if ($value === null) {
            return true;
        }

        if ((!is_int($value) && !(is_string($value) && ctype_digit($value))) || (int) $value < 1) {
            return false;
        }

        return $this->users->roleExists((int) $value);
    }
}
