<?php

declare(strict_types=1);

namespace Modules\Home\Controllers;

use App\Foundation\Application;
use App\Foundation\Site\SiteContext;
use Cycle\Database\DatabaseProviderInterface;
use Modules\Home\Sections\SectionRegistry;
use Witals\Framework\Http\AbstractController;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

class HomeController extends AbstractController
{
    public function __construct(
        private readonly Application $app,
        private readonly SiteContext $site,
        private readonly SectionRegistry $sections,
        private readonly DatabaseProviderInterface $dbal,
    ) {
    }

    public function index(Request $request): Response
    {
        $context = $this->site->build();
        $config = $this->configSections();

        // Trang chủ dùng title/description của category gốc (id 46) như live.
        try {
            $rows = $this->dbal->database()->select()->from('categories')
                ->where('id', 46)->limit(1)->fetchAll();
            $rows = \App\Support\Legacy::mapAll($rows, 'category');
            $cat = $rows[0] ?? null;
        } catch (\Throwable) {
            $cat = null;
        }
        if ($cat !== null) {
            $context['page_title'] = (string) ($cat['title'] ?? $context['page_title']);
            $context['page_description'] = (string) ($cat['description'] ?? '');
            $context['page_keywords'] = (string) ($cat['keywords'] ?? '');
        }
        $context['page_url'] = SiteContext::HOST . '/';

        $context['slideshow'] = $this->sections->render([['type' => 'slideshow']], $context);
        $body = $this->sections->render($config, $context);

        $factory = $this->app->make(\Witals\Framework\Contracts\View\Factory::class);

        $html = $factory->make('layouts/base', array_merge($context, ['content' => $body]))->render();

        return Response::html($html);
    }

    /** @return array<int, array<string, mixed>> */
    private function configSections(): array
    {
        $file = dirname(__DIR__, 2) . '/module.json';
        if (is_file($file)) {
            $meta = json_decode((string) file_get_contents($file), true);
            $sections = $meta['config']['sections'] ?? null;
            if (is_array($sections)) {
                return array_values(array_filter($sections, 'is_array'));
            }
        }

        return [];
    }
}