<?php

declare(strict_types=1);

namespace App\Foundation\Embroidery\Builder;

/**
 * File-based repository for Embroidery Builder data (pages, templates, schemes, chrome).
 */
final class FileBuilderStorage
{
    public function __construct(
        private readonly string $dataDir,
        private readonly string $publicDir,
    ) {
    }

    public function getPage(string $id): ?array
    {
        $id = $this->sanitizeId($id);
        $file = $this->dataDir . '/' . $id . '.page.json';
        if (is_file($file)) {
            $data = json_decode((string) file_get_contents($file), true);
            if (is_array($data)) {
                return $data;
            }
        }

        // Fallback 1: check store.json pages
        $store = $this->getJsonFile('store.json', []);
        if (isset($store['pages'][$id]) && is_array($store['pages'][$id])) {
            return $store['pages'][$id];
        }

        // Fallback 2: for 'home', check legacy-home.page.json or stempler-home.page.json
        if ($id === 'home') {
            foreach (['legacy-home.page.json', 'stempler-home.page.json'] as $fallback) {
                $fallbackFile = $this->dataDir . '/' . $fallback;
                if (is_file($fallbackFile)) {
                    $data = json_decode((string) file_get_contents($fallbackFile), true);
                    if (is_array($data)) {
                        $data['id'] = 'home';
                        return $data;
                    }
                }
            }
        }

        return null;
    }

    public function savePage(string $id, array $data): array
    {
        $id = $this->sanitizeId($id);
        if (!is_dir($this->dataDir)) {
            mkdir($this->dataDir, 0775, true);
        }
        $data['id'] = $id;
        $data['updatedAt'] = date('c');
        $file = $this->dataDir . '/' . $id . '.page.json';
        file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $data;
    }

    public function listPages(): array
    {
        if (!is_dir($this->dataDir)) {
            return [];
        }
        $pages = [];
        foreach (glob($this->dataDir . '/*.page.json') ?: [] as $file) {
            $data = json_decode((string) file_get_contents($file), true);
            if (is_array($data)) {
                $pages[] = [
                    'id' => $data['id'] ?? basename($file, '.page.json'),
                    'title' => $data['title'] ?? ($data['id'] ?? basename($file, '.page.json')),
                    'status' => $data['status'] ?? 'draft',
                    'updatedAt' => $data['updatedAt'] ?? date('c', (int) filemtime($file)),
                ];
            }
        }
        return $pages;
    }

    public function getJsonFile(string $filename, array $default = []): array
    {
        $file = $this->dataDir . '/' . ltrim($filename, '/');
        if (!is_file($file)) {
            return $default;
        }
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) ? $data : $default;
    }

    public function saveJsonFile(string $filename, array $data): array
    {
        if (!is_dir($this->dataDir)) {
            mkdir($this->dataDir, 0775, true);
        }
        $file = $this->dataDir . '/' . ltrim($filename, '/');
        file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $data;
    }

    public function listTemplates(): array
    {
        $dir = $this->dataDir . '/templates';
        if (!is_dir($dir)) {
            return [];
        }
        $templates = [];
        foreach (glob($dir . '/*.json') ?: [] as $file) {
            $data = json_decode((string) file_get_contents($file), true);
            if (is_array($data)) {
                $templates[] = $data;
            }
        }
        return $templates;
    }

    public function getShapeSvg(string $name): ?string
    {
        $name = preg_replace('/[^a-zA-Z0-9_-]/', '', $name);
        $file = $this->publicDir . '/assets/shapes/' . $name . '.svg';
        if (!is_file($file)) {
            return null;
        }
        return (string) file_get_contents($file);
    }

    private function sanitizeId(string $id): string
    {
        $clean = preg_replace('/[^a-zA-Z0-9_-]/', '', $id);
        return $clean !== '' ? $clean : 'home';
    }
}
