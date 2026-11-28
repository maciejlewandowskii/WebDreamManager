<?php

declare(strict_types=1);

namespace App\Infrastructure\External\IssueTracker\GitHub;

use App\Domain\IssueTracker\Entity\IssueStatus;
use App\Domain\IssueTracker\Entity\TrackerType;
use App\Domain\IssueTracker\Port\IssueTrackerException;
use App\Domain\IssueTracker\ValueObject\NewIssue;
use App\Domain\IssueTracker\ValueObject\RemoteIssue;
use App\Infrastructure\External\IssueTracker\AbstractIssueTrackerClient;

final readonly class GitHubIssueTrackerClient extends AbstractIssueTrackerClient
{
    private const string DEFAULT_API_URL = 'https://api.github.com';

    public function getType(): TrackerType
    {
        return TrackerType::GitHub;
    }

    public function isConfigured(): bool
    {
        return $this->setting('GITHUB_TOKEN') !== '';
    }

    public function fetchIssues(string $resource): array
    {
        $url    = $this->repositoryUrl($resource) . '/issues';
        $issues = [];

        for ($page = 1; $page <= self::MAX_PAGES; $page++) {
            $batch = self::rows($this->requestJson('GET', $url, [
                'headers' => $this->headers(),
                'query'   => ['state' => 'all', 'per_page' => self::PAGE_SIZE, 'page' => $page],
            ]));

            foreach ($batch as $raw) {
                if (!isset($raw['pull_request'])) {
                    $issues[] = $this->map($raw);
                }
            }

            if (count($batch) < self::PAGE_SIZE) {
                break;
            }
        }

        return $issues;
    }

    public function createIssue(string $resource, NewIssue $issue): RemoteIssue
    {
        return $this->map($this->requestJson('POST', $this->repositoryUrl($resource) . '/issues', [
            'headers' => $this->headers(),
            'json'    => ['title' => $issue->title, 'body' => $issue->description],
        ]));
    }

    private function repositoryUrl(string $resource): string
    {
        if (preg_match('#^[\w.-]+/[\w.-]+$#', $resource) !== 1) {
            throw IssueTrackerException::invalidResource($this->getType(), $resource);
        }

        $apiUrl = $this->setting('GITHUB_API_URL');

        return rtrim($apiUrl !== '' ? $apiUrl : self::DEFAULT_API_URL, '/') . '/repos/' . $resource;
    }

    /** @return array<string, string> */
    private function headers(): array
    {
        return [
            'Authorization'        => 'Bearer ' . $this->setting('GITHUB_TOKEN'),
            'Accept'               => 'application/vnd.github+json',
            'X-GitHub-Api-Version' => '2022-11-28',
        ];
    }

    /** @param array<mixed> $raw */
    private function map(array $raw): RemoteIssue
    {
        $status = match (true) {
            self::string($raw, 'state') !== 'closed'              => IssueStatus::Open,
            self::string($raw, 'state_reason') === 'not_planned' => IssueStatus::Cancelled,
            default                                              => IssueStatus::Closed,
        };

        return new RemoteIssue(
            externalId: (string) self::string($raw, 'id'),
            number: self::int($raw, 'number'),
            title: (string) self::string($raw, 'title'),
            status: $status,
            url: self::string($raw, 'html_url'),
            assignee: self::string($raw, 'assignee', 'login'),
            labels: self::names(self::rows($raw, 'labels')),
        );
    }
}
