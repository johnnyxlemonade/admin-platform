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

namespace Lemonade\Admin\Icon;

/**
 * Defines the icons used in the administration interface
 */
enum AdminIcon: string
{
    case Activity = 'activity';
    case ArrowClockwise = 'arrow-clockwise';
    case ArrowCounterclockwise = 'arrow-counterclockwise';
    case ArrowDown = 'arrow-down';
    case ArrowLeft = 'arrow-left';
    case ArrowUp = 'arrow-up';
    case ArrowsMove = 'arrows-move';
    case Bell = 'bell';
    case BoxArrowRight = 'box-arrow-right';
    case BoxArrowUpRight = 'box-arrow-up-right';
    case Boxes = 'boxes';
    case Building = 'building';
    case CalendarEvent = 'calendar-event';
    case CheckCircle = 'check-circle';
    case CheckLg = 'check-lg';
    case Check2 = 'check2';
    case Check2All = 'check2-all';
    case ChevronBarLeft = 'chevron-bar-left';
    case ChevronDown = 'chevron-down';
    case ChevronUp = 'chevron-up';
    case Circle = 'circle';
    case ClockHistory = 'clock-history';
    case Display = 'display';
    case Export = 'download';
    case Envelope = 'envelope';
    case ExclamationCircle = 'exclamation-circle';
    case ExclamationTriangle = 'exclamation-triangle';
    case Eye = 'eye';
    case FileEarmarkText = 'file-earmark-text';
    case Files = 'files';
    case Floppy = 'floppy';
    case Funnel = 'funnel';
    case Gear = 'gear';
    case Grid1x2 = 'grid-1x2';
    case GripVertical = 'grip-vertical';
    case Hammer = 'hammer';
    case HouseDoor = 'house-door';
    case Image = 'image';
    case Images = 'images';
    case Inbox = 'inbox';
    case InfoCircle = 'info-circle';
    case JournalText = 'journal-text';
    case Key = 'key';
    case ListNested = 'list-nested';
    case Lock = 'lock';
    case MoonStars = 'moon-stars';
    case Newspaper = 'newspaper';
    case PauseCircle = 'pause-circle';
    case Paperclip = 'paperclip';
    case PencilSquare = 'pencil-square';
    case People = 'people';
    case Person = 'person';
    case PersonAdd = 'person-add';
    case PersonGear = 'person-gear';
    case PlusLg = 'plus-lg';
    case QuestionCircle = 'question-circle';
    case Search = 'search';
    case Shield = 'shield';
    case ShieldCheck = 'shield-check';
    case ShieldLock = 'shield-lock';
    case Sliders = 'sliders';
    case Star = 'star';
    case Sun = 'sun';
    case Tags = 'tags';
    case ThreeDots = 'three-dots';
    case Trash3 = 'trash3';
    case Upload = 'upload';
    case XCircle = 'x-circle';
    case XLg = 'x-lg';

    /**
     * Returns the Bootstrap CSS classes for rendering the icon
     */
    public function cssClass(): string
    {
        return 'bi bi-' . $this->value;
    }
}
