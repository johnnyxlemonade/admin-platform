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

namespace Lemonade\Admin\System\Media\Http\Controller;

use Lemonade\Admin\Authorization\AuthorizationService;
use Lemonade\Admin\Http\AdminResponseFactory;
use Lemonade\Admin\Presentation\AdminFileOriginalPathResolver;
use Lemonade\Admin\Presentation\Models\AdminFileModel;
use Lemonade\Framework\Http\Response\Responses;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Sends the original file from the media catalog to an authorized administrator
 */
final readonly class MediaDownloadController
{
    /**
     * Configures authorization, shared file metadata, storage resolvers, and download responses
     */
    public function __construct(
        private AuthorizationService $authorization,
        private AdminResponseFactory $adminResponses,
        private AdminFileModel $files,
        private AdminFileOriginalPathResolver $originals,
        private Responses $responses,
    ) {}

    /**
     * Verifies access and sends the existing image or generic original as an attachment
     */
    public function download(int $file, ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->authorization->hasPermission('system.media.view')) {
            return $this->adminResponses->authorizationDenied($request);
        }

        $metadata = $this->files->findForManagement($file);
        if ($metadata === null) {
            return $this->adminResponses->notFound($request);
        }

        $path = $this->originals->pathFor($metadata);
        if ($path === null || !is_file($path)) {
            return $this->adminResponses->notFound($request);
        }

        return $this->responses->download(
            filePath: $path,
            downloadName: $this->filename($metadata),
            contentType: (string) $metadata['mime_type'],
        );
    }

    /**
     * Returns a safe user attachment name from stored metadata
     *
     * @param array<string,mixed> $metadata
     */
    private function filename(array $metadata): string
    {
        $displayName = trim((string) ($metadata['display_name'] ?? ''));
        $filename = $displayName === '' ? (string) $metadata['original_filename'] : $displayName;

        return str_replace(["\r", "\n"], '', basename($filename));
    }
}
