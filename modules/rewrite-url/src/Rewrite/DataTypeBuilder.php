<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Rewrite;

/**
 * Builder for DataTypeDefinition — fluent registration of one data type
 * into both registries (tier-2 object sources + tier-3 formats/handlers).
 *
 *   Rewrite::type('product')
 *       ->table('product')->pk('id_product')
 *       ->slugColumn('url')->category('category', 'id_category')
 *       ->handler([PagesController::class, 'showDetail'])
 *       ->format('/{cat}/{slug}')
 *       ->build();
 *
 * Omit table() for types that only use explicit object registrations.
 */
final class DataTypeBuilder
{
    private string $table = '';
    private string $pk = 'id';
    private string $kind = DataTypeDefinition::KIND_EXPLICIT;
    private string $urlColumn = 'url';
    private ?string $categoryTable = null;
    private string $categoryFk = 'id_category';
    private string $categoryPk = 'id_category';
    private string $categoryUrlColumn = 'url';
    private string $activeColumn = 'active';
    private mixed $handler = null;
    private mixed $objectHandler = null;

    /** @var array<int, array{pattern: string, action: mixed, route: bool}> */
    private array $formats = [];

    /** @var array<string, mixed> */
    private array $meta = [];

    public function __construct(
        private readonly string $type,
        private readonly ObjectUrlRegistry $objects,
        private readonly DataTypeRegistry $types,
    ) {
    }

    public function table(string $table): static
    {
        $this->table = $table;

        return $this;
    }

    public function pk(string $pk): static
    {
        $this->pk = $pk;

        return $this;
    }

    /** Stored url column IS the full public path (category/term style). */
    public function pathColumn(string $column = 'url'): static
    {
        $this->kind = DataTypeDefinition::KIND_PATH;
        $this->urlColumn = $column;

        return $this;
    }

    /** Stored url column is a slug inside a category (product/news style). */
    public function slugColumn(string $column = 'url'): static
    {
        $this->kind = DataTypeDefinition::KIND_CATEGORIZED;
        $this->urlColumn = $column;

        return $this;
    }

    public function category(
        string $table = 'category',
        string $fk = 'id_category',
        string $pk = 'id_category',
        string $urlColumn = 'url',
    ): static {
        $this->categoryTable = $table;
        $this->categoryFk = $fk;
        $this->categoryPk = $pk;
        $this->categoryUrlColumn = $urlColumn;
        if ($this->kind === DataTypeDefinition::KIND_EXPLICIT) {
            $this->kind = DataTypeDefinition::KIND_CATEGORIZED;
        }

        return $this;
    }

    /** Column marking live rows; pass '' to accept every row. */
    public function activeColumn(string $column): static
    {
        $this->activeColumn = $column;

        return $this;
    }

    /** Default action: formats without action + object matches. */
    public function handler(mixed $handler): static
    {
        $this->handler = $handler;

        return $this;
    }

    /** Action for tier-2 object matches (defaults to handler()). */
    public function objectHandler(mixed $handler): static
    {
        $this->objectHandler = $handler;

        return $this;
    }

    /**
     * Tier-3 format. $action defaults to handler() at build time;
     * $route = false keeps the format generation-only (no route).
     */
    public function format(string $pattern, mixed $action = null, bool $route = true): static
    {
        $this->formats[] = ['pattern' => $pattern, 'action' => $action, 'route' => $route];

        return $this;
    }

    public function meta(string $key, mixed $value): static
    {
        $this->meta[$key] = $value;

        return $this;
    }

    public function build(): DataTypeDefinition
    {
        $formats = array_map(
            fn (array $f) => [
                'pattern' => $f['pattern'],
                'action' => $f['action'] ?? $this->handler,
                'route' => $f['route'],
            ],
            $this->formats,
        );

        $definition = new DataTypeDefinition(
            type: $this->type,
            table: $this->table,
            pk: $this->pk,
            kind: $this->kind,
            urlColumn: $this->urlColumn,
            categoryTable: $this->categoryTable,
            categoryFk: $this->categoryFk,
            categoryPk: $this->categoryPk,
            categoryUrlColumn: $this->categoryUrlColumn,
            activeColumn: $this->activeColumn,
            formats: $formats,
            handler: $this->handler,
            objectHandler: $this->objectHandler,
            meta: $this->meta,
        );

        $this->objects->registerDefinition($definition);
        $this->types->registerDefinition($definition);

        return $definition;
    }
}
