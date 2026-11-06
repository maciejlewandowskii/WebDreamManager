<?php

declare(strict_types=1);

namespace App\Infrastructure\External\IssueTracker\ClickUp;

use App\Domain\IssueTracker\Entity\IssueStatus;
use App\Domain\IssueTracker\Entity\TrackerType;
use App\Domain\IssueTracker\Port\IssueTrackerException;
use App\Domain\IssueTracker\ValueObject\NewIssue;
use App\Domain\IssueTracker\ValueObject\RemoteIssue;
use App\Infrastructure\External\IssueTracker\AbstractIssueTrackerClient;

final readonly class ClickUpIssueTrackerClient extends AbstractIssueTrackerClient
{
    private const string BASE_URL = 'https://api.clickup.com/api/v2';

    public function getType(): TrackerType
    {
        return TrackerType::ClickUp;
    }

    public function isConfigured(): bool
    {
        return $this->setting('CLICKUP_API_TOKEN') !== '';
    }

    public function fetchIssues(string $resource): array
    {
        $url    = $this->listUrl($resource) . '/task';
        $issues = [];

        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            $body = $this->requestJson('GET', $url, [
                'headers' => $this->headers(),
                'query'   => ['page' => $page, 'include_closed' => 'true', 'subtasks' => 'true'],
            ]);

            $tasks = self::rows($body, 'tasks');
            foreach ($tasks as $task) {
                $issues[] = $this->map($task);
            }

            if ($tasks === [] || self::value($body, 'last_page') !== false) {
                break;
            }
        }

        return $issues;
    }

    public function createIssue(string $resource, NewIssue $issue): RemoteIssue
    {
        return $this->map($this->requestJson('POST', $this->listUrl($resource) . '/task', [
            'headers' => $this->headers(),
            'json'    => ['name' => $issue->title, 'description' => $issue->description],
        ]));
    }

    private function listUrl(string $resource): string
    {
        if (preg_match('/^[A-Za-z0-9]+$/', $resource) !== 1) {
            throw IssueTrackerException::invalidResource($this->getType(), $resource);
        }

        return self::BASE_URL . '/list/' . $resource;
    }

    /** @return array<string, string> */
    private function headers(): array
    {
        return ['Authorization' => $this->setting('CLICKUP_API_TOKEN')];
    }

    /** @param array<mixed> $task */
    private function map(array $task): RemoteIssue
    {
        $status = match (self::string($task, 'status', 'type')) {
            'custom' => IssueStatus::InProgress,
            'done'   => IssueStatus::Resolved,
            'closed' => IssueStatus::Closed,
            default  => IssueStatus::Open,
        };

        $assignees = self::rows($task, 'assignees');

        return new RemoteIssue(
            externalId: (string) self::string($task, 'id'),
            number: self::trailingNumber(self::string($task, 'custom_id')),
            title: (string) self::string($task, 'name'),
            status: $status,
            url: self::string($task, 'url'),
            assignee: $assignees !== [] ? self::string($assignees[0], 'username') : null,
            labels: self::names(self::rows($task, 'tags')),
        );
    }
}
