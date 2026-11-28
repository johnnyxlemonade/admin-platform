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

use Lemonade\Framework\Validation\Rule\ValidationRuleInterface;

/**
 * Overuje tvar pozadovanych allow a deny permission overrides
 */
final readonly class PermissionOverridesRule implements ValidationRuleInterface
{
    /**
     * Prijme pouze mapu permission kodu na editorove boolean hodnoty
     *
     * @param array<string, mixed> $data
     */
    public function validate(mixed $value, ?string $param, array $data): bool
    {
        unset($param, $data);
        if ($value === null) {
            return true;
        }
        if (!is_array($value)) {
            return false;
        }
        foreach ($value as $code => $effect) {
            if (!is_string($code) || !in_array((string) $effect, ['0', '1'], true)) {
                return false;
            }
        }
        return true;
    }
}
