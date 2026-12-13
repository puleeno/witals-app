<?php

declare(strict_types=1);

namespace Modules\CrawlFlow\Tests;

use PHPUnit\Framework\TestCase;
use Modules\CrawlFlow\Flow\FlowConfig;

final class FlowConfigTest extends TestCase
{
    public function testFromArrayParsesNodesEdgesAndProjectSettings(): void
    {
        $config = FlowConfig::fromArray([
            'projectSettings' => ['name' => 'test'],
            'nodes' => [['id' => 'n1', 'type' => 'start']],
            'edges' => [],
        ]);

        $this->assertSame(['name' => 'test'], $config->getProjectSettings());
        $this->assertSame([['id' => 'n1', 'type' => 'start']], $config->getNodes());
        $this->assertSame([], $config->getEdges());
    }

    public function testFromArrayRequiresNodes(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        FlowConfig::fromArray([]);
    }

    public function testValidateRequiresStartAndRepositoryNodes(): void
    {
        $config = FlowConfig::fromArray([
            'nodes' => [['id' => 'n1', 'type' => 'repository']],
        ]);

        $errors = $config->validate();
        $this->assertStringContainsString('start node', $errors[0]);
    }

    public function testGetNodeAndEdgesValidation(): void
    {
        $config = FlowConfig::fromArray([
            'nodes' => [
                ['id' => 'a', 'type' => 'start'],
                ['id' => 'b', 'type' => 'repository'],
            ],
            'edges' => [['source' => 'a', 'target' => 'b']],
        ]);

        $this->assertSame('b', $config->getNode('b')['id']);
        $this->assertNull($config->getNode('missing'));
        $this->assertSame([], $config->validate());

        $bad = FlowConfig::fromArray([
            'nodes' => [['id' => 'a', 'type' => 'start'], ['id' => 'b', 'type' => 'repository']],
            'edges' => [['source' => 'a', 'target' => 'ghost']],
        ]);
        $errors = $bad->validate();
        $this->assertStringContainsString('non-existent target node: ghost', $errors[0]);
    }
}
