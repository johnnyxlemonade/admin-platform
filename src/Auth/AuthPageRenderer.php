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

namespace Lemonade\Admin\Auth;

use Lemonade\Admin\Assets\AdminAssetManifest;
use Lemonade\Admin\Presentation\AdminBranding;
use Lemonade\Framework\View\ViewRendererInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Renders login pages within the shared admin layout
 */
final readonly class AuthPageRenderer
{
    /**
     * Sets the login template renderer
     */
    public function __construct(
        private ViewRendererInterface $views,
        private AdminBranding $branding,
        private AdminAssetManifest $assets,
    ) {}

    /**
     * Renders the login page with its content and HTTP status
     *
     * @param array<string, mixed> $data
     */
    public function render(string $view, array $data = [], int $status = 200): ResponseInterface
    {
        $pageData = [...$data, 'branding' => $this->branding, 'adminAssets' => $this->assets];

        return $this->views->render('admin-auth::layouts.auth', [
            ...$pageData,
            'content' => $this->views->content($view, $pageData),
        ], $status);
    }
}
