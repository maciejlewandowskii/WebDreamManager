<?php

declare(strict_types=1);

namespace App\Infrastructure\External\IssueTracker;

use App\Domain\IssueTracker\Port\IssueTrackerClientInterface;
use App\Domain\IssueTracker\Port\IssueTrackerException;
use App\Domain\System\Repository\SystemSettingRepositoryInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

abstract readonly class AbstractIssueTrackerClient implements IssueTrackerClientInterface
{
    protected const int PAGE_SIZE = 100;

    protected const int MAX_PAGES = 50;

    public function __construct(
        private HttpClientInterface $httpClient,
        private SystemSettingRepositoryInterface $settings,
    ) {
    }

    protected function setting(string $key): string
    {
        $value = $this->settings->get($key) ?? $_ENV[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    /**
     * @param array<string, mixed> $options
     * @return array<mixed>
     * @throws IssueTrackerException
     */
    protected function requestJson(string $method, string $url, array $options = []): array
    {
        try {
            return $this->httpClient->request($method, $url, $options + ['timeout' => 30])->toArray();
        } catch (ExceptionInterface $e) {
            throw IssueTrackerException::requestFailed($this->getType(), $e);
        }
    }

    /** @param array<mixed> $data */
    protected static function value(array $data, string ...$path): mixed
    {
        $current = $data;
        foreach ($path as $key) {
            if (!is_array($current) || !array_key_exists($key, $current)) {
                return null;
            }
            $current = $current[$key];
        }

        return $current;
    }

    /** @param array<mixed> $data */
    protected static function string(array $data, string ...$path): ?string
    {
        $value = self::value($data, ...$path);

        return is_string($value) || is_int($value) ? (string) $value : null;
    }

    /** @param array<mixed> $data */
    protected static function int(array $data, string ...$path): ?int
    {
        $value = self::value($data, ...$path);

        return is_int($value) || (is_string($value) && ctype_digit($value)) ? (int) $value : null;
    }

    /**
     * @param array<mixed> $data
     * @return list<array<mixed>>
     */
    protected static function rows(array $data, string ...$path): array
    {
        $value = $path === [] ? $data : self::value($data, ...$path);
        if (!is_array($value)) {
            return [];
        }

        $rows = [];
        foreach ($value as $row) {
            if (is_array($row)) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * @param list<array<mixed>> $rows
     * @return string[]
     */
    protected static function names(array $rows, string $key = 'name'): array
    {
        $names = [];
        foreach ($rows as $row) {
            $name = self::string($row, $key);
            if ($name !== null && $name !== '') {
                $names[] = $name;
            }
        }

        return $names;
    }

    protected static function trailingNumber(?string $key): ?int
    {
        if ($key === null || preg_match('/-(\d+)$/', $key, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }
}
