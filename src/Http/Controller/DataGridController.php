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

namespace Lemonade\Admin\Http\Controller;

use InvalidArgumentException;
use Lemonade\Admin\Authorization\AuthorizationService;
use Lemonade\Admin\DataGrid\Query\DataGridQueryValidator;
use Lemonade\Admin\Http\AdminAuthorizationResponseHandler;
use Lemonade\Admin\Http\AdminErrorCode;
use Lemonade\Admin\Localization\AdminUiLocale;
use Lemonade\Admin\Module\AdminModuleAccessPolicy;
use Lemonade\Admin\Module\AdminModuleRouteResolver;
use Lemonade\Admin\Module\Exception\AdminModuleNotFoundException;
use Lemonade\Admin\Module\ModuleProviderResolver;
use Lemonade\Framework\Core\Http\RequestData;
use Lemonade\Framework\Http\HttpStatus as HttpStatusCode;
use Lemonade\Framework\Http\Response\Responses;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Handles HTTP requests for the data grid
 */
final readonly class DataGridController
{
    /**
     * Configures the dependencies required for request processing
     */
    public function __construct(
        private AdminModuleRouteResolver $routes,
        private AdminModuleAccessPolicy $moduleAccess,
        private ModuleProviderResolver $providers,
        private DataGridQueryValidator $queries,
        private AuthorizationService $authorization,
        private AdminAuthorizationResponseHandler $authorizationResponses,
        private AdminUiLocale $locale,
        private Responses $responses,
    ) {}

    /**
     * Retrieves or renders the data required by the administrative page
     */
    public function index(string $module, ServerRequestInterface $request): ResponseInterface
    {
        try {
            $definition = $this->routes->resolve($module);
        } catch (AdminModuleNotFoundException) {
            return $this->notFound(AdminErrorCode::MODULE_NOT_FOUND, 'Module not found.');
        }
        $moduleCode = $definition->code();

        if (!$this->moduleAccess->canAccess($definition)) {
            return $this->responses->json($this->authorizationResponses->forbiddenPayload(), HttpStatusCode::FORBIDDEN->value);
        }

        if (!$this->providers->hasDataGrid($moduleCode)) {
            return $this->notFound(AdminErrorCode::DATAGRID_NOT_SUPPORTED, 'Module does not provide a DataGrid.');
        }

        $grid = $this->providers->dataGrid($moduleCode);
        if (!$this->authorization->hasPermission($grid->permission())) {
            return $this->responses->json($this->authorizationResponses->forbiddenPayload(), HttpStatusCode::FORBIDDEN->value);
        }
        $requestData = new RequestData($request);
        $this->locale->activate(null, (string) $requestData->cookie('lemonade_locale', ''));
        $dataGridDefinition = $grid->dataGridDefinition();
        try {
            $query = $this->queries->validate($dataGridDefinition, $requestData->queryAll());
        } catch (InvalidArgumentException $error) {
            return $this->responses->json(['error' => ['code' => AdminErrorCode::VALIDATION_FAILED->value, 'message' => $error->getMessage()]], HttpStatusCode::UNPROCESSABLE_ENTITY->value);
        }
        $result = $grid->execute($query);

        return $this->responses->json([
            'columns' => array_map(static fn($column): array => [
                'key' => $column->key(), 'translationKey' => $column->translationKey(), 'sortable' => $column->sortKey() !== null, 'sortKey' => $column->sortKey(), 'class' => $column->class(), 'configurable' => $column->configurable(), 'visibleByDefault' => $column->visibleByDefault(),
            ], $dataGridDefinition->columns()),
            'filters' => array_map(static fn($filter): array => [
                'key' => $filter->key(), 'options' => $filter->options(), 'value' => $query->filter($filter->key()),
            ], $dataGridDefinition->filters()),
            'items' => array_map(static fn($item): array => $item->toArray(), $result->items()),
            'tree' => $dataGridDefinition->treeColumnKey() === null
                ? null
                : ['columnKey' => $dataGridDefinition->treeColumnKey()],
            'sort' => ['column' => $query->sortKey() !== '' ? $query->sortKey() : null, 'direction' => $query->sortDirection() !== '' ? $query->sortDirection() : null],
            'pagination' => [
                'enabled' => $dataGridDefinition->paginationEnabled(), 'page' => $result->page(), 'perPage' => $result->perPage(), 'total' => $result->total(), 'pages' => $result->total() === 0 ? 0 : (int) ceil($result->total() / $result->perPage()),
            ],
        ]);
    }

    /**
     * Returns a response for a not found administrative target
     */
    private function notFound(AdminErrorCode $code, string $message): ResponseInterface
    {
        return $this->responses->json(['error' => ['code' => $code->value, 'message' => $message]], HttpStatusCode::NOT_FOUND->value);
    }
}
