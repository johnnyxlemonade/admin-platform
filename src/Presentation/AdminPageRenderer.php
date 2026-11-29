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

namespace Lemonade\Admin\Presentation;

use Lemonade\Admin\Assets\AdminAssetManifest;
use Lemonade\Admin\Auth\CurrentUserProvider;
use Lemonade\Admin\Authorization\AuthorizationService;
use Lemonade\Admin\Localization\ClientTranslationVersion;
use Lemonade\Admin\Navigation\AdminNavigation;
use Lemonade\Admin\Presentation\Models\AdminFileModel;
use Lemonade\Framework\View\ViewRendererInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Renders administrative pages with a shared layout and navigation
 */
final readonly class AdminPageRenderer
{
    /**
     * Sets the renderer, navigation, current user, and translation version
     */
    public function __construct(
        private ViewRendererInterface $views,
        private AdminNavigation $navigation,
        private CurrentUserProvider $currentUser,
        private AuthorizationService $authorization,
        private ClientTranslationVersion $translationVersion,
        private AdminBranding $branding,
        private AdminAssetManifest $assets,
        private AdminFileModel $files,
        private AdminThumbnailComponent $thumbnails,
    ) {}

    /**
     * Renders the page content into administrative layouts
     *
     * @param array<string, mixed> $data
     */
    public function render(string $view, array $data = [], int $status = 200, bool $withNavigation = true): ResponseInterface
    {
        $currentUser = $this->currentUser->currentUser();
        $avatarInitials = AdminAvatarInitials::resolve($currentUser);
        $avatar = $currentUser === null
            ? $this->thumbnails->fallback($avatarInitials, 'compact', 'circle')
            : $this->avatar($currentUser->id(), $avatarInitials);

        $pageData = [
            'activeAdminModule' => null,
            ...$data,
            'navigation' => $withNavigation ? $this->navigation->items() : [],
            'currentUser' => $currentUser,
            'isRootUser' => $currentUser !== null && $this->authorization->isRoot($currentUser),
            'avatar' => $avatar,
            'clientTranslationVersion' => $this->translationVersion,
            'branding' => $this->branding,
            'adminAssets' => $this->assets,
        ];

        $layoutData = [
            ...$pageData,
            'content' => $this->views->content($view, $pageData),
        ];

        return $this->views->render(
            'admin::layouts.admin',
            $layoutData,
            $status,
        );
    }

    /**
     * Generates a topbar avatar from active shared file records or initials fallback
     */
    private function avatar(int $userId, string $fallback): AdminThumbnail
    {
        $file = $this->files->findActiveImageForEntity('system.users', $userId, 'thumbnail');
        if ($file === null) {
            return $this->thumbnails->fallback($fallback, 'compact', 'circle');
        }

        return $this->thumbnails->image(
            fileId: (int) $file['id'],
            fallback: $fallback,
            size: 'compact',
            shape: 'circle',
            presentation: 'datagrid',
        );
    }
}
