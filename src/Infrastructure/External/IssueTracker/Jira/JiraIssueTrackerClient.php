<?php

declare(strict_types=1);

namespace App\Infrastructure\External\IssueTracker\Jira;

use App\Domain\IssueTracker\Entity\IssueStatus;
use App\Domain\IssueTracker\Entity\TrackerType;
use App\Domain\IssueTracker\Port\IssueTrackerException;
use App\Domain\IssueTracker\ValueObject\NewIssue;
use App\Domain\IssueTracker\ValueObject\RemoteIssue;
use App\Infrastructure\External\IssueTracker\AbstractIssueTrackerClient;

final readonly class JiraIssueTrackerClient extends AbstractIssueTrackerClient
{
    private const string FIELDS = 'summary,status,labels,assignee';

    public function getType(): TrackerType
    {
        return TrackerType::Jira;
    }

    public function isConfigured(): bool
    {
        return $this->setting('JIRA_BASE_URL') !== ''
            && $this->setting('JIRA_EMAIL') !== ''
            && $this->setting('JIRA_API_TOKEN') !== '';
    }

    public function fetchIssues(string $resource): array
    {
        $jql       = sprintf('project = "%s" ORDER BY created DESC', $this->projectKey($resource));
        $issues    = [];
        $pageToken = null;

        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            $query = ['jql' => $jql, 'maxResults' => self::PAGE_SIZE, 'fields' => self::FIELDS];
            if ($pageToken !== null) {
                $query['nextPageToken'] = $pageToken;
            }

            $body = $this->requestJson('GET', $this->baseUrl() . '/rest/api/3/search/jql', [
                'headers' => $this->headers(),
                'query'   => $query,
            ]);

            foreach (self::rows($body, 'issues') as $raw) {
                $issues[] = $this->map($raw);
            }

            $pageToken = self::string($body, 'nextPageToken');
            if ($pageToken === null || self::value($body, 'isLast') === true) {
                break;
            }
        }

        return $issues;
    }

    public function createIssue(string $resource, NewIssue $issue): RemoteIssue
    {
        $created = $this->requestJson('POST', $this->baseUrl() . '/rest/api/3/issue', [
            'headers' => $this->headers(),
            'json'    => [
                'fields' => [
                    'project'     => ['key' => $this->projectKey($resource)],
                    'summary'     => $issue->title,
                    'issuetype'   => ['name' => 'Task'],
                    'description' => [
                        'type'    => 'doc',
                        'version' => 1,
                        'content' => [[
                            'type'    => 'paragraph',
                            'content' => [['type' => 'text', 'text' => $issue->description]],
                        ]],
                    ],
                ],
            ],
        ]);

        $key = (string) self::string($created, 'key');

        return new RemoteIssue(
            externalId: (string) self::string($created, 'id'),
            number: self::trailingNumber($key),
            title: $issue->title,
            status: IssueStatus::Open,
            url: $this->baseUrl() . '/browse/' . $key,
        );
    }

    private function projectKey(string $resource): string
    {
        if (preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $resource) !== 1) {
            throw IssueTrackerException::invalidResource($this->getType(), $resource);
        }

        return strtoupper($resource);
    }

    private function baseUrl(): string
    {
        return rtrim($this->setting('JIRA_BASE_URL'), '/');
    }

    /** @return array<string, string> */
    private function headers(): array
    {
        $credentials = $this->setting('JIRA_EMAIL') . ':' . $this->setting('JIRA_API_TOKEN');

        return [
            'Authorization' => 'Basic ' . base64_encode($credentials),
            'Accept'        => 'application/json',
        ];
    }

    /** @param array<mixed> $raw */
    private function map(array $raw): RemoteIssue
    {
        $key    = self::string($raw, 'key');
        $status = match (self::string($raw, 'fields', 'status', 'statusCategory', 'key')) {
            'indeterminate' => IssueStatus::InProgress,
            'done'          => IssueStatus::Resolved,
            default         => IssueStatus::Open,
        };

        $labels = self::value($raw, 'fields', 'labels');

        return new RemoteIssue(
            externalId: (string) (self::string($raw, 'id') ?? $key),
            number: self::trailingNumber($key),
            title: (string) self::string($raw, 'fields', 'summary'),
            status: $status,
            url: $key !== null ? $this->baseUrl() . '/browse/' . $key : null,
            assignee: self::string($raw, 'fields', 'assignee', 'displayName'),
            labels: is_array($labels) ? array_values(array_filter($labels, is_string(...))) : [],
        );
    }
}
