<?php

declare(strict_types=1);

namespace Modules\RewriteUrl\Providers;

use App\Http\Routing\Contracts\RouteRegistryInterface;
use Cycle\Database\DatabaseProviderInterface;
use Modules\News\Controllers\NewsController;
use Modules\NotFound\Controllers\NotFoundController;
use Modules\Pages\Controllers\PagesController;
use Modules\RewriteUrl\Controllers\RewriteController;
use Modules\RewriteUrl\Rewrite\DataTypeBuilder;
use Modules\RewriteUrl\Rewrite\DataTypeRegistry;
use Modules\RewriteUrl\Rewrite\ObjectUrlRegistry;
use Modules\RewriteUrl\Rewrite\UrlGenerator;
use Witals\Framework\Support\ServiceProvider;

/**
 * Rewrite URL nhiều tầng:
 *  1. Code routes  (PRIORITY_MODULE / PRIORITY_NATIVE) — framework, modules,
 *     routes/web.php, routes/api.php. Luôn thắng, module này không đụng tới.
 *  2. Object URL   (PRIORITY_OBJECT) — ResolverChain phân giải URL riêng của
 *     từng object: đăng ký explicit > stored path > categorized slug.
 *  3. Data type    (PRIORITY_DATATYPE) — format chung, đăng ký route thật.
 *  4. 404          (PRIORITY_FALLBACK) — NotFoundController.
 *
 * Mọi loại data gắn URL bất kỳ: khai báo bằng DataTypeBuilder (xem
 * Rewrite::type()) hoặc như các module khác: Rewrite::object(...) cho từng
 * object, Rewrite::resolver(...) cho strategy tùy biến.
 */
class RewriteUrlServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ObjectUrlRegistry::class, function ($app) {
            $dbal = $app->has(DatabaseProviderInterface::class)
                ? $app->make(DatabaseProviderInterface::class)
                : null;

            return new ObjectUrlRegistry($dbal);
        });

        $this->app->singleton(DataTypeRegistry::class, static fn () => new DataTypeRegistry());
        $this->app->singleton(UrlGenerator::class, function ($app) {
            return new UrlGenerator(
                $app->make(ObjectUrlRegistry::class),
                $app->make(DataTypeRegistry::class),
            );
        });

        $this->configure($this->app->make(ObjectUrlRegistry::class), $this->app->make(DataTypeRegistry::class));
    }

    public function boot(): void
    {
        /** @var RouteRegistryInterface $registry */
        $registry = $this->app->make(RouteRegistryInterface::class);
        /** @var DataTypeRegistry $types */
        $types = $this->app->make(DataTypeRegistry::class);

        // Tier 2 — object URLs.
        $registry->addRoute(
            'GET',
            '/{path:.*}',
            [RewriteController::class, 'object'],
            RouteRegistryInterface::PRIORITY_OBJECT,
            ['name' => 'rewrite.object', 'rewrite_tier' => 'object'],
        );

        // Tier 3 — common format per data type.
        foreach ($types->all() as $type => $definition) {
            foreach ($definition->formats as $format) {
                if (($format['route'] ?? true) === false) {
                    continue;
                }
                $registry->addRoute(
                    'GET',
                    $format['pattern'],
                    $format['action'],
                    RouteRegistryInterface::PRIORITY_DATATYPE,
                    ['rewrite_tier' => 'datatype', 'rewrite_type' => $type],
                );
            }
        }

        // Tier 4 — 404.
        $registry->addRoute(
            'GET',
            '/{path:.*}',
            [NotFoundController::class, 'index'],
            RouteRegistryInterface::PRIORITY_FALLBACK,
            ['name' => 'rewrite.404', 'rewrite_tier' => '404'],
        );
    }

    private function configure(ObjectUrlRegistry $objects, DataTypeRegistry $types): void
    {
        $type = fn (string $name) => (new DataTypeBuilder($name, $objects, $types));

        // category (taxonomy term): stored url IS the full public path.
        $type('category')
            ->table('categories')->pk('id')->pathColumn('url')->activeColumn('is_active')
            ->handler([PagesController::class, 'show'])
            ->format('/{alias}', [PagesController::class, 'show'])
            ->format('/{alias}/', [PagesController::class, 'show'])
            ->format('/{alias}/page-{page:\d+}', [PagesController::class, 'showPage'])
            ->format('/{alias}/page-{page:\d+}/', [PagesController::class, 'showPage'])
            ->build();

        // product: slug inside a category -> category.url + slug.
        $type('product')
            ->table('products')->pk('id')
            ->slugColumn('url')->category('categories', 'category_id', 'id')
            ->activeColumn('is_active')
            ->handler([PagesController::class, 'showDetail'])
            ->format('/{cat}/{slug}')
            ->build();

        // News detail shares the '/{cat}/{slug}' shape with product, so its
        // format is generation-only: tier-2 object resolution routes news
        // objects to NewsController; a generic tier-3 route would be ambiguous.
        // Bảng `content` gộp news/page/service — không có đụng url khác type.
        $type('news')
            ->table('content')->pk('id')
            ->slugColumn('url')->category('categories', 'category_id', 'id')
            ->activeColumn('is_active')
            ->handler([NewsController::class, 'show'])
            ->format('/{cat}/{slug}', null, route: false)
            ->build();

        // Synthetic category (no DB row, mirrors PagesController::findCategory):
        $objects->registerObject('category', 46, '/tin-tuc', null, [
            'row' => [
                'id_category' => 46,
                'name' => 'Tin tức',
                'url' => '/tin-tuc/',
                'data_type' => 'news',
                'parentid' => 0,
                'active' => 1,
            ],
        ]);
    }
}
