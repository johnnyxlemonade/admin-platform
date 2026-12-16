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

namespace Lemonade\Admin\Presentation\Http\Controller;

use Lemonade\Admin\Editor\AdminEditor\Rendering\AdminEditorRenderContext;
use Lemonade\Admin\Editor\EditorDispatcher;
use Lemonade\Admin\Editor\Exception\EditorCapabilityException;
use Lemonade\Admin\Editor\Exception\EditorEntityNotFoundException;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Presentation\AdminFileMutationService;
use Lemonade\Admin\Presentation\AdminFileRenameModalDefinitionFactory;
use Lemonade\Admin\Presentation\AdminFileUploadComponent;
use Lemonade\Admin\Presentation\AdminFileUsageDefinition;
use Lemonade\Admin\Presentation\AdminFileUsageRegistry;
use Lemonade\Admin\Presentation\Models\AdminFileModel;
use Lemonade\Framework\Core\Http\RequestData;
use Lemonade\Framework\Filesystem\Filesystem;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use Lemonade\Framework\Http\Response\Responses;
use Lemonade\Framework\Localization\TranslatorInterface;
use Lemonade\Framework\Upload\Chunk\ChunkUploadService;
use Lemonade\Framework\Upload\Config\UploadConfig;
use Lemonade\Framework\Upload\Exception\ChunkUploadQuotaExceededException;
use Lemonade\Framework\Upload\Exception\UploadValidationException;
use Lemonade\Framework\Upload\ValueObject\UploadedImage;
use Lemonade\Framework\View\ViewRendererInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

/**
 * Handles shared uploads and the removal of original images for authorized admin editors
 */
final readonly class AdminFileUploadController
{
    /**
     * Sets the editor's authorization, image metadata, storage mutations, and JSON responses
     */
    public function __construct(
        private EditorDispatcher $editors,
        private AdminFileMutationService $files,
        private AdminFileUploadComponent $uploads,
        private AdminFileUsageRegistry $usages,
        private AdminFileModel $fileModel,
        private AdminFileRenameModalDefinitionFactory $renameModal,
        private ChunkUploadService $chunks,
        private UploadConfig $uploadConfig,
        private Filesystem $filesystem,
        private Responses $responses,
        private TranslatorInterface $translator,
        private ViewRendererInterface $views,
        private LoggerInterface $logger,
    ) {}

    /**
     * Creates a server-side session with an authorized, immutable target context
     */
    public function start(string $module, string $usage, int $entity, ServerRequestInterface $request): ResponseInterface
    {
        if (($response = $this->authorize($module, $entity)) !== null) {
            return $response;
        }

        try {
            $definition = $this->usages->require($module, $usage);
            $data = new RequestData($request);
            $filename = trim((string) $data->input('filename', ''));
            $size = filter_var($data->input('size'), FILTER_VALIDATE_INT);
            if ($filename === '' || !is_int($size) || $size <= 0) {
                throw new \InvalidArgumentException('Upload filename and size are required.');
            }
            $pipeline = $this->uploadPipeline($definition, $filename);
            if (($validation = $this->startValidationError($pipeline['kind'], $pipeline['profile'], $filename, $size)) !== null) {
                return $validation;
            }
            $session = $this->chunks->start(
                kind: $pipeline['kind'],
                profile: $pipeline['profile'],
                originalFilename: $filename,
                declaredSize: $size,
                context: [
                    'module_code' => $module,
                    'entity_id' => $entity,
                    'usage' => $usage,
                ],
            );
        } catch (\Throwable $exception) {
            return $this->uploadError($exception);
        }

        return $this->responses->json([
            'success' => true,
            'uploadId' => $session->uploadId(),
            'offset' => $session->currentOffset(),
            'chunkBytes' => $this->chunks->chunkBytes(),
        ]);
    }

    /**
     * Returns the currently active files for a specific, authorized target owner
     */
    public function collection(string $module, string $usage, int $entity): ResponseInterface
    {
        if (($response = $this->authorize($module, $entity, false)) !== null) {
            return $response;
        }

        try {
            $this->usages->require($module, $usage);
        } catch (\Throwable $exception) {
            return $this->uploadError($exception);
        }

        return $this->responses->json([
            'success' => true,
            'files' => $this->uploads->collectionState($module, $entity, $usage),
        ]);
    }

    /**
     * Appends a single sequential chunk based on authorization against the server context
     */
    public function append(string $uploadId, ServerRequestInterface $request): ResponseInterface
    {
        try {
            $session = $this->chunks->session($uploadId);
        } catch (UploadValidationException $exception) {
            return $this->sessionUnavailable($exception);
        } catch (\Throwable $exception) {
            return $this->uploadError($exception);
        }

        try {
            if (($response = $this->authorizeSession($session->context)) !== null) {
                return $response;
            }
            $offset = filter_var((new RequestData($request))->header('Upload-Offset'), FILTER_VALIDATE_INT);
            if (!is_int($offset) || $offset < 0) {
                throw new \InvalidArgumentException('Upload offset is required.');
            }
            if ($offset !== $session->currentOffset) {
                return $this->offsetConflict(
                    $session->currentOffset,
                    $this->matchesLastChunk($session, $offset, $request),
                );
            }
            try {
                $updated = $this->chunks->append($uploadId, $offset, $request->getBody());
            } catch (UploadValidationException $exception) {
                try {
                    $latest = $this->chunks->session($uploadId);
                } catch (UploadValidationException $sessionException) {
                    return $this->sessionUnavailable($sessionException);
                }

                if ($latest->currentOffset !== $offset) {
                    return $this->offsetConflict(
                        $latest->currentOffset,
                        $this->matchesLastChunk($latest, $offset, $request),
                    );
                }

                return $this->uploadError($exception);
            }
        } catch (\Throwable $exception) {
            return $this->uploadError($exception);
        }

        return $this->responses->json(['success' => true, 'offset' => $updated->currentOffset()]);
    }

    /**
     * Finalizes the chunk payload using the Framework profile and returns the canonical shared file state
     */
    public function complete(string $uploadId): ResponseInterface
    {
        try {
            $session = $this->chunks->session($uploadId);
        } catch (UploadValidationException $exception) {
            return $this->sessionUnavailable($exception);
        } catch (\Throwable $exception) {
            return $this->uploadError($exception);
        }

        try {
            if (($response = $this->authorizeSession($session->context)) !== null) {
                return $response;
            }
            $context = $this->targetContext($session->context);
            $definition = $this->usages->require($context['module'], $context['usage']);
            $pipeline = $this->uploadPipeline($definition, $session->originalFilename);
            if ($session->kind !== $pipeline['kind'] || $session->profile !== $pipeline['profile']) {
                throw new \RuntimeException('Chunk upload pipeline no longer matches its registered target.');
            }
            $uploaded = $this->chunks->complete($uploadId);
            if ($session->kind === 'image' && $uploaded instanceof UploadedImage) {
                $fileId = $this->finalizeImage($context, $definition->multiple(), $uploaded, $session->originalFilename);
            } elseif ($session->kind === 'file' && !($uploaded instanceof UploadedImage)) {
                $fileId = $this->files->saveGenericUpload(
                    module: $context['module'],
                    entityId: $context['entity'],
                    usage: $context['usage'],
                    originalFilename: $session->originalFilename,
                    uploaded: $uploaded,
                    multiple: $definition->multiple(),
                    retainOnFailure: true,
                );
            } else {
                $this->filesystem->delete($uploaded->storedPath());

                throw new \RuntimeException('Chunk upload result does not match its server-owned pipeline.');
            }
            $this->chunks->confirm($uploadId);
        } catch (\Throwable $exception) {
            return $this->uploadError($exception);
        }

        return $this->responses->json([
            'success' => true,
            'fileId' => $fileId,
            'files' => $this->uploads->collectionState($context['module'], $context['entity'], $context['usage']),
        ]);
    }

    /**
     * Aborts only the session where the server-side context is editable for the current actor
     */
    public function abort(string $uploadId): ResponseInterface
    {
        try {
            $session = $this->chunks->session($uploadId);
        } catch (UploadValidationException $exception) {
            return $this->sessionUnavailable($exception);
        } catch (\Throwable $exception) {
            return $this->uploadError($exception);
        }

        try {
            if (($response = $this->authorizeSession($session->context, requireUsage: false)) !== null) {
                return $response;
            }
            $this->chunks->abort($uploadId);
        } catch (\Throwable $exception) {
            return $this->uploadError($exception);
        }

        return $this->responses->json(['success' => true]);
    }

    /**
     * Removes a file identity from an explicitly authorized shared target
     */
    public function removeCollectionFile(string $module, string $usage, int $entity, int $file): ResponseInterface
    {
        if (($response = $this->authorize($module, $entity)) !== null) {
            return $response;
        }

        try {
            $this->usages->require($module, $usage);
            $this->files->removeTargetFile($module, $entity, $usage, $file);
        } catch (\Throwable $exception) {
            return $this->uploadError($exception);
        }

        return $this->responses->json([
            'success' => true,
            'files' => $this->uploads->collectionState($module, $entity, $usage),
        ]);
    }

    /**
     * Saves a specific sort order without relying on the identity of individual files
     */
    public function reorder(string $module, string $usage, int $entity, ServerRequestInterface $request): ResponseInterface
    {
        if (($response = $this->authorize($module, $entity)) !== null) {
            return $response;
        }

        try {
            $definition = $this->usages->require($module, $usage);
            if (!$definition->multiple() || !$definition->sortable()) {
                throw new \LogicException('This file usage is not sortable.');
            }
            $fileIds = (new RequestData($request))->input('fileIds', []);
            if (!is_array($fileIds)) {
                throw new \InvalidArgumentException('File order is required.');
            }
            $normalized = [];
            foreach ($fileIds as $fileId) {
                $id = filter_var($fileId, FILTER_VALIDATE_INT);
                if (!is_int($id) || $id <= 0) {
                    throw new \InvalidArgumentException('File order contains an invalid identifier.');
                }
                $normalized[] = $id;
            }
            $this->files->reorder($module, $entity, $usage, $normalized);
        } catch (\Throwable $exception) {
            return $this->uploadError($exception);
        }

        return $this->responses->json([
            'success' => true,
            'files' => $this->uploads->collectionState($module, $entity, $usage),
        ]);
    }

    /**
     * Renders the canonical modal for editing presentation metadata file identity, verified against the target
     */
    public function renameModal(string $module, string $usage, int $entity, int $file): ResponseInterface
    {
        if (($response = $this->authorize($module, $entity)) !== null) {
            return $response;
        }

        try {
            $this->usages->require($module, $usage);
            $targetFile = $this->requireTargetFile($module, $entity, $usage, $file);
        } catch (\Throwable $exception) {
            return $this->notFound();
        }

        return $this->responses->json([
            'success' => true,
            'modalHtml' => $this->views->content('admin::components.admin-editor-modal', [
                'modalId' => 'admin-file-presentation',
                'titleKey' => 'admin.file_upload.edit_title',
                'adminEditor' => $this->renameModal->modal($module, $usage, $entity, $file),
                'adminEditorContext' => new AdminEditorRenderContext(
                    values: [
                        'display_name' => $targetFile['display_name'] ?? $targetFile['original_filename'],
                        'caption' => $targetFile['caption'] ?? '',
                    ],
                    mode: 'edit',
                ),
            ]),
        ]);
    }

    /**
     * Saves presentation metadata for a single file, after performing the same authorization and target checks as the remove operation
     */
    public function rename(string $module, string $usage, int $entity, int $file, ServerRequestInterface $request): ResponseInterface
    {
        if (($response = $this->authorize($module, $entity)) !== null) {
            return $response;
        }

        try {
            $this->usages->require($module, $usage);
            $targetFile = $this->requireTargetFile($module, $entity, $usage, $file);
            $payload = (new RequestData($request))->jsonPayload()['payload'] ?? null;
            $displayName = is_array($payload) && is_string($payload['display_name'] ?? null)
                ? trim($payload['display_name'])
                : '';
            if ($displayName === '') {
                return $this->presentationValidationError('display_name', 'admin.file_upload.display_name_required');
            }
            if (mb_strlen($displayName, 'UTF-8') > 255) {
                return $this->presentationValidationError('display_name', 'admin.file_upload.display_name_max_length');
            }
            $captionInput = is_array($payload) && array_key_exists('caption', $payload)
                ? $payload['caption']
                : $targetFile['caption'] ?? null;
            if (!is_string($captionInput) && $captionInput !== null) {
                return $this->presentationValidationError('caption', 'admin.file_upload.caption_max_length');
            }
            $caption = is_string($captionInput) ? trim($captionInput) : null;
            $caption = $caption === '' ? null : $caption;
            if ($caption !== null && mb_strlen($caption, 'UTF-8') > 500) {
                return $this->presentationValidationError('caption', 'admin.file_upload.caption_max_length');
            }
            $updatedFile = $this->files->updateTargetFilePresentation($module, $entity, $usage, $file, $displayName, $caption);
        } catch (\Throwable $exception) {
            return $this->notFound();
        }

        return $this->responses->json([
            'success' => true,
            'messageKey' => 'admin.file_upload.presentation_updated',
            'file' => $updatedFile,
        ]);
    }

    /**
     * Verifies the existence and read access of the entity; additionally, for file modifications, it verifies the write permission
     */
    private function authorize(string $module, int $entity, bool $saving = true): ?ResponseInterface
    {
        try {
            $this->editors->updateData($module, $entity);
            if ($saving) {
                $this->editors->assertSaveAccess($module, $entity);
            }
        } catch (EditorEntityNotFoundException) {
            return $this->notFound();
        } catch (EditorCapabilityException $exception) {
            $status = $exception->statusCode();

            return $this->responses->json([
                'success' => false,
                'error' => ['code' => $status === HttpStatusCode::FORBIDDEN ? AdminErrorCode::PERMISSION_DENIED->value : AdminErrorCode::NOT_FOUND->value],
            ], $status->value);
        }

        return null;
    }

    /**
     * Returns the file only if it belongs to the specified module, entity, and usage target
     *
     * @return array<string,mixed>
     */
    private function requireTargetFile(string $module, int $entity, string $usage, int $file): array
    {
        $targetFile = $this->fileModel->findForTarget($module, $entity, $usage, $file);
        if ($targetFile === null) {
            throw new \RuntimeException('File not found.');
        }

        return $targetFile;
    }

    /**
     * Returns the field validation in a standard action JSON format
     */
    private function presentationValidationError(string $field, string $translationKey): ResponseInterface
    {
        return $this->responses->json([
            'success' => false,
            'errors' => [$field => $this->translator->get($translationKey)],
        ], HttpStatusCode::UNPROCESSABLE_ENTITY->value);
    }

    /**
     * Verifies target metadata owned by the application, loaded exclusively from the session chunk
     *
     * @param array<string,mixed> $context
     */
    private function authorizeSession(array $context, bool $requireUsage = true): ?ResponseInterface
    {
        $target = $this->targetContext($context);
        // Editor authorization loads deferred module contributions, including their file usages
        if (($response = $this->authorize($target['module'], $target['entity'])) !== null) {
            return $response;
        }

        if ($requireUsage) {
            $this->usages->require($target['module'], $target['usage']);
        }

        return null;
    }

    /**
     * Normalizes the opaque session context to a single, authorized Admin target view
     *
     * @param array<string,mixed> $context
     * @return array{module:string,entity:int,usage:string}
     */
    private function targetContext(array $context): array
    {
        $module = $context['module_code'] ?? null;
        $entity = $context['entity_id'] ?? null;
        $usage = $context['usage'] ?? null;
        if (!is_string($module) || $module === '' || !is_int($entity) || $entity <= 0 || !is_string($usage) || $usage === '') {
            throw new \RuntimeException('Chunk upload target context is invalid.');
        }

        return ['module' => $module, 'entity' => $entity, 'usage' => $usage];
    }

    /**
     * Maps infrastructure and validation failures to a single JSON upload contract
     */
    private function uploadError(\Throwable $exception): ResponseInterface
    {
        if ($exception instanceof ChunkUploadQuotaExceededException) {
            return $this->uploadFailure('quota_exceeded', HttpStatusCode::TOO_MANY_REQUESTS);
        }
        if ($exception instanceof UploadValidationException) {
            return $this->uploadFailure('invalid_file', HttpStatusCode::UNPROCESSABLE_ENTITY, $exception->getMessage());
        }
        if ($exception instanceof \InvalidArgumentException || $exception instanceof \OutOfBoundsException) {
            return $this->uploadFailure('invalid_file', HttpStatusCode::UNPROCESSABLE_ENTITY);
        }

        $this->logger->error('Admin file upload mutation failed.', [
            'exception' => $exception,
            'exception_class' => $exception::class,
        ]);

        return $this->responses->json([
            'success' => false,
            'error' => [
                'code' => AdminErrorCode::UPLOAD_FAILED->value,
                'reason' => 'infrastructure_failure',
            ],
            'errors' => ['file' => $this->translator->get('admin.file_upload.failed')],
        ], HttpStatusCode::INTERNAL_SERVER_ERROR->value);
    }

    /**
     * Returns only errors that can be resolved based on the authoritative upload profile, before starting the chunk session
     */
    private function startValidationError(
        string $kind,
        string $profileName,
        string $filename,
        int $size,
    ): ?ResponseInterface {
        $profile = $kind === 'image'
            ? $this->uploadConfig->images[$profileName] ?? null
            : $this->uploadConfig->files[$profileName] ?? null;
        if ($profile === null) {
            throw new \OutOfBoundsException('Upload profile is not configured.');
        }
        if ($size > $profile->maxBytes()) {
            return $this->uploadValidationError('file_too_large');
        }

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $allowedExtensions = array_map(strtolower(...), $profile->allowedExtensions());
        if ($extension === '' || !in_array($extension, $allowedExtensions, true)) {
            return $this->uploadValidationError('extension_not_allowed');
        }

        return null;
    }

    /**
     * Returns a machine-readable reason for the upload validation failure, without duplicating the upload profile on the client
     */
    private function uploadValidationError(string $reason): ResponseInterface
    {
        return $this->responses->json([
            'success' => false,
            'error' => [
                'code' => AdminErrorCode::VALIDATION_FAILED->value,
                'reason' => $reason,
            ],
            'errors' => ['file' => $this->translator->get('admin.file_upload.failed')],
        ], HttpStatusCode::UNPROCESSABLE_ENTITY->value);
    }

    /**
     * Returns a structured upload failure with specific validation feedback when available
     */
    private function uploadFailure(string $reason, HttpStatusCode $status, ?string $message = null): ResponseInterface
    {
        return $this->responses->json([
            'success' => false,
            'error' => [
                'code' => AdminErrorCode::VALIDATION_FAILED->value,
                'reason' => $reason,
            ],
            'errors' => ['file' => $message ?? $this->translator->get('admin.file_upload.failed')],
        ], $status->value);
    }

    private function offsetConflict(int $offset, bool $acceptedReplay): ResponseInterface
    {
        return $this->responses->json([
            'success' => false,
            'offset' => $offset,
            'acceptedReplay' => $acceptedReplay,
            'error' => [
                'code' => AdminErrorCode::VALIDATION_FAILED->value,
                'reason' => 'offset_conflict',
            ],
            'errors' => ['file' => $this->translator->get('admin.file_upload.failed')],
        ], HttpStatusCode::CONFLICT->value);
    }

    private function matchesLastChunk(
        \Lemonade\Framework\Upload\Chunk\ChunkUploadSessionDescriptor $session,
        int $offset,
        ServerRequestInterface $request,
    ): bool {
        $sha256 = strtolower(trim($request->getHeaderLine('Upload-Chunk-SHA256')));
        $body = $this->requestBodyFingerprint($request);

        return $body !== null
            && preg_match('/^[a-f0-9]{64}$/', $sha256) === 1
            && $session->lastChunkOffset === $offset
            && $session->lastChunkSize === $body['size']
            && $session->currentOffset === $offset + $body['size']
            && is_string($session->lastChunkSha256)
            && hash_equals($session->lastChunkSha256, $sha256)
            && hash_equals($sha256, $body['sha256']);
    }

    /** @return array{size:int,sha256:string}|null */
    private function requestBodyFingerprint(ServerRequestInterface $request): ?array
    {
        $body = $request->getBody();
        $hash = hash_init('sha256');
        $size = 0;

        try {
            if ($body->isSeekable()) {
                $body->rewind();
            }
            while (!$body->eof()) {
                $part = $body->read(8192);
                if ($part === '') {
                    return null;
                }
                hash_update($hash, $part);
                $size += strlen($part);
            }

            return $size > 0 ? ['size' => $size, 'sha256' => hash_final($hash)] : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Hides the difference between an expired and unknown session to avoid conflicts that could cause retries
     */
    private function sessionUnavailable(UploadValidationException $exception): ResponseInterface
    {
        $this->logger->notice('Admin chunk upload session is no longer available.', [
            'exception_class' => $exception::class,
        ]);

        return $this->uploadFailure('session_expired', HttpStatusCode::CONFLICT);
    }

    /**
     * Selects the server-side kind and profile before creating the chunk session based on the allowed image extension
     *
     * @return array{kind:string,profile:string}
     */
    private function uploadPipeline(AdminFileUsageDefinition $definition, string $filename): array
    {
        $imageProfileName = $definition->imageProfile();

        return $definition->uploadPipeline(
            $filename,
            $imageProfileName === null ? null : ($this->uploadConfig->images[$imageProfileName] ?? null),
        );
    }

    /**
     * Binds the Framework image profile output directly as the canonical Admin original
     *
     * @param array{module:string,entity:int,usage:string} $target
     */
    private function finalizeImage(array $target, bool $multiple, UploadedImage $uploaded, string $originalFilename): int
    {
        return $this->files->saveImageUpload(
            module: $target['module'],
            entityId: $target['entity'],
            usage: $target['usage'],
            originalFilename: $originalFilename,
            uploaded: $uploaded,
            multiple: $multiple,
            retainOnFailure: true,
        );
    }

    /**
     * Returns a consistent 404 response without any storage or image metadata information
     */
    private function notFound(): ResponseInterface
    {
        return $this->responses->json([
            'success' => false,
            'error' => ['code' => AdminErrorCode::NOT_FOUND->value],
        ], HttpStatusCode::NOT_FOUND->value);
    }
}
