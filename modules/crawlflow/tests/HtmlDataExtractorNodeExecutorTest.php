<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Tests;

use PHPUnit\Framework\TestCase;
use Modules\CrawlFlow\Flow\ExecutionContext;
use Modules\CrawlFlow\Flow\FlowConfig;
use Modules\CrawlFlow\Flow\Executors\HtmlDataExtractorNodeExecutor;

final class HtmlDataExtractorNodeExecutorTest extends TestCase
{
    public function testExtractsDataFromResourceHtml(): void
    {
        $html = '<html><head><title>Test Post</title><meta property="og:title" content="OG Title"></head>'
            . '<body><div class="post-content">Content here<p>First paragraph.</p></div>'
            . '<img src="a.png"/><a rel="tag" href="/category/x">Cat X</a></body></html>';

        $context = new ExecutionContext(FlowConfig::fromArray(['nodes' => [['id' => 'n', 'type' => 'start']], 'edges' => []]));
        $context->addResource(['url' => 'https://a.com/1', 'html' => $html]);

        $executor = new HtmlDataExtractorNodeExecutor();
        $result = $executor->execute(['id' => 'e', 'type' => 'html-data-extractor'], $context);

        $this->assertTrue($result->isSuccess());
        $this->assertCount(1, $result->getOutput());
        $data = $result->getOutput()[0];
        $this->assertSame('OG Title', $data['title']);
        $this->assertStringContainsString('Content here', $data['content']);
        $this->assertSame(['a.png'], $data['images']);
        $this->assertSame(['Cat X'], $data['categories']);
    }
}
