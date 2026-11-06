<?php

declare(strict_types=1);

namespace App\Infrastructure\External\IssueTracker\YouTrack;

use App\Domain\IssueTracker\Entity\IssueStatus;
use App\Domain\IssueTracker\Entity\TrackerType;
use App\Domain\IssueTracker\Port\IssueTrackerException;
use App\Domain\IssueTracker\ValueObject\NewIssue;
use App\Domain\IssueTracker\ValueObject\RemoteIssue;
use App\Infrastructure\External\IssueTracker\AbstractIssueTrackerClient;

final readonly class YouTrackIssueTrackerClient extends AbstractIssueTrackerClient
{
    private const string ISSUE_FIELDS = 'id,idReadable,summary,resolved,tags(name),customFields(name,value(name,login,fullName))';

    private const array CLOSED_STATES = ['closed', 'fixed', 'done', 'verified'];

    private const array CANCELLED_STATES = ["won't fix", 'obsolete', 'duplicate', "can't reproduce"];

    public function getType(): TrackerType
    {
        return TrackerType::YouTrack;
    }

    public function isConfigured(): bool
    {
        return $this->setting('YOUTRACK_BASE_URL') !== '' && $this->setting('YOUTRACK_TOKEN') !== '';
    }

    public function fetchIssues(string $resource): array
    {
        $query  = sprintf('project: {%s}', $this->shortName($resource));
        $issues = [];

        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            $batch = self::rows($this->requestJson('GET', $this->baseUrl() . '/api/issues', [
                'headers' => $this->headers(),
                'query'   => [
                    'query'  => $query,
                    'fields' => self::ISSUE_FIELDS,
                    '$top'   => self::PAGE_SIZE,
                    '$skip'  => $page * self::PAGE_SIZE,
                ],
            ]));

            foreach ($batch as $raw) {
                $issues[] = $this->map($raw);
            }

            if (count($batch) < self::PAGE_SIZE) {
                break;
            }
        }

        return $issues;
    }

    public function createIssue(string $resource, NewIssue $issue): RemoteIssue
    {
        return $this->map($this->requestJson('POST', $this->baseUrl() . '/api/issues', [
            'headers' => $this->headers(),
            'query'   => ['fields' => self::ISSUE_FIELDS],
            'json'    => [
                'project'     => ['id' => $this->projectId($resource)],
                'summary'     => $issue->title,
                'description' => $issue->description,
            ],
        ]));
    }

    private function projectId(string $resource): string
    {
        $shortName = $this->shortName($resource);
        $projects  = self::rows($this->requestJson('GET', $this->baseUrl() . '/api/admin/projects', [
            'headers' => $this->headers(),
            'query'   => ['fields' => 'id,shortName', 'query' => $shortName, '$top' => self::PAGE_SIZE],
        ]));

        foreach ($projects as $project) {
            if (strcasecmp((string) self::string($project, 'shortName'), $shortName) === 0) {
                return (string) self::string($project, 'id');
            }
        }

        throw IssueTrackerException::invalidResource($this->getType(), $resource);
    }

    private function shortName(string $resource): string
    {
        if (preg_match('/^[\w-]+$/', $resource) !== 1) {
            throw IssueTrackerException::invalidResource($this->getType(), $resource);
        }

        return $resource;
    }

    private function baseUrl(): string
    {
        return rtrim($this->setting('YOUTRACK_BASE_URL'), '/');
    }

    /** @return array<string, string> */
    private function headers(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->setting('YOUTRACK_TOKEN'),
            'Accept'        => 'application/json',
        ];
    }

    /** @param array<mixed> $raw */
    private function map(array $raw): RemoteIssue
    {
        $state    = null;
        $assignee = null;
        foreach (self::rows($raw, 'customFields') as $field) {
            $name = self::string($field, 'name');
            if ($name === 'State') {
                $state = self::string($field, 'value', 'name');
            } elseif ($name === 'Assignee') {
                $assignee = self::string($field, 'value', 'fullName') ?? self::string($field, 'value', 'login');
            }
        }

        $readableId = self::string($raw, 'idReadable');

        return new RemoteIssue(
            externalId: (string) self::string($raw, 'id'),
            number: self::trailingNumber($readableId),
            title: (string) self::string($raw, 'summary'),
            status: $this->status($state, self::value($raw, 'resolved') !== null),
            url: $readableId !== null ? $this->baseUrl() . '/issue/' . $readableId : null,
            assignee: $assignee,
            labels: self::names(self::rows($raw, 'tags')),
        );
    }

    private function status(?string $state, bool $resolved): IssueStatus
    {
        $normalized = mb_strtolower((string) $state);

        return match (true) {
            in_array($normalized, self::CANCELLED_STATES, true) => IssueStatus::Cancelled,
            in_array($normalized, self::CLOSED_STATES, true)    => IssueStatus::Closed,
            $resolved                                           => IssueStatus::Resolved,
            str_contains($normalized, 'progress')               => IssueStatus::InProgress,
            default                                             => IssueStatus::Open,
        };
    }
}
