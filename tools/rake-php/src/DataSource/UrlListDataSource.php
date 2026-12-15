<?php

namespace Rake\DataSource;

use RuntimeException;

/**
 * Url List Data Source
 *
 * Reads a list of URLs from a file (one URL per line) or from a string.
 * Each line must be a full http(s) URL. Blank lines are skipped.
 */
class UrlListDataSource extends AbstractDataSource
{
    public function fetch(): array
    {
        $content = $this->getConfigValue('content');
        if ($content === null || $content === '') {
            $file = $this->getConfigValue('file');
            if (empty($file) || !is_file($file)) {
                throw new RuntimeException('UrlListDataSource requires a file or content');
            }
            $content = (string) file_get_contents($file);
        }

        $items = [];
        $seen = [];
        foreach (preg_split('/\r\n|\r|\n/', $content) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (!preg_match('#^https?://#i', $line)) {
                continue;
            }
            if (!isset($seen[$line])) {
                $seen[$line] = true;
                $items[] = ['url' => $line];
            }
        }

        return $items;
    }

    public function getType(): string
    {
        return 'url-list';
    }

    public function validate(): bool
    {
        if (empty($this->getConfigValue('content')) && empty($this->getConfigValue('file'))) {
            return false;
        }

        return true;
    }
}
