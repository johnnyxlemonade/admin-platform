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

namespace Lemonade\Admin\Editor\AdminEditor\Field;

/**
 * Provides a stateless factory entry point for specific editor fields
 */
final class Field
{
    /**
     * Prevents the creation of a stateless factory facade instance
     */
    private function __construct() {}

    /**
     * Creates a single-line text input
     */
    public static function text(string $name, string $label = '', ?string $labelKey = null): TextInputField
    {
        return TextInputField::create($name, NativeInputType::Text, $label, $labelKey);
    }

    /**
     * Creates an email input field
     */
    public static function email(string $name, string $label = '', ?string $labelKey = null): TextInputField
    {
        return TextInputField::create($name, NativeInputType::Email, $label, $labelKey);
    }

    /**
     * Creates a telephone input field
     */
    public static function tel(string $name, string $label = '', ?string $labelKey = null): TextInputField
    {
        return TextInputField::create($name, NativeInputType::Tel, $label, $labelKey);
    }

    /**
     * Creates a numerical input
     */
    public static function number(string $name, string $label = '', ?string $labelKey = null): TextInputField
    {
        return TextInputField::create($name, NativeInputType::Number, $label, $labelKey);
    }

    /**
     * Creates a date input
     */
    public static function date(string $name, string $label = '', ?string $labelKey = null): TextInputField
    {
        return TextInputField::create($name, NativeInputType::Date, $label, $labelKey);
    }

    /**
     * Creates a local date and time input
     */
    public static function datetimeLocal(string $name, string $label = '', ?string $labelKey = null): TextInputField
    {
        return TextInputField::create($name, NativeInputType::DatetimeLocal, $label, $labelKey);
    }

    /**
     * Creates a multi-line text input
     */
    public static function textarea(string $name, string $label = '', ?string $labelKey = null): TextareaField
    {
        return TextareaField::create($name, $label, $labelKey);
    }

    /**
     * Creates a select input
     */
    public static function select(string $name, string $label = '', ?string $labelKey = null): SelectField
    {
        return SelectField::create($name, $label, $labelKey);
    }

    /**
     * Creates a single select with a separate module action
     */
    public static function actionSelect(
        string $name,
        string $actionKey,
        string $label = '',
        ?string $labelKey = null,
        string $actionLabel = '',
        ?string $actionLabelKey = null,
    ): ActionSelectField {
        return ActionSelectField::create(
            $name,
            $actionKey,
            $label,
            $labelKey,
            $actionLabel,
            $actionLabelKey,
        );
    }

    /**
     * Creates a checkbox input
     */
    public static function checkbox(string $name, string $label = '', ?string $labelKey = null): BooleanField
    {
        return BooleanField::create($name, false, $label, $labelKey);
    }

    /**
     * Creates a toggle input
     */
    public static function toggle(string $name, string $label = '', ?string $labelKey = null): BooleanField
    {
        return BooleanField::create($name, true, $label, $labelKey);
    }

    /**
     * Creates a hidden transport input
     */
    public static function hidden(string $name): HiddenField
    {
        return HiddenField::create($name);
    }

    /**
     * Creates a displayable text output
     */
    public static function readonlyDisplay(string $name, string $label = '', ?string $labelKey = null): ReadonlyDisplayField
    {
        return ReadonlyDisplayField::create($name, $label, $labelKey);
    }

    /**
     * Creates a status display
     */
    public static function statusDisplay(
        string $name,
        string $label = '',
        ?string $labelKey = null,
        AdminEditorStatusVariant $variant = AdminEditorStatusVariant::Muted,
    ): StatusDisplayField {
        return StatusDisplayField::create($name, $label, $labelKey, $variant);
    }

    /**
     * Creates a field that can be explicitly unlocked
     */
    public static function readonlyEditable(string $name, string $label = '', ?string $labelKey = null): ReadonlyEditableField
    {
        return ReadonlyEditableField::create($name, $label, $labelKey);
    }

    /**
     * Creates a URL segment with a separate action transport
     */
    public static function urlSegment(
        string $name,
        string $label = '',
        ?string $labelKey = 'admin.url_segment.label',
    ): UrlSegmentField {
        return UrlSegmentField::create($name, $label, $labelKey)
            ->help('', 'admin.url_segment.help');
    }
}
