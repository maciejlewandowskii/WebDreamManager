<?php

declare(strict_types=1);

namespace App\Infrastructure\External\IssueTracker\Trello;

use App\Domain\IssueTracker\Entity\IssueStatus;
use App\Domain\IssueTracker\Entity\TrackerType;
use App\Domain\IssueTracker\Port\IssueTrackerException;
use App\Domain\IssueTracker\ValueObject\NewIssue;
use App\Domain\IssueTracker\ValueObject\RemoteIssue;
use App\Infrastructure\External\IssueTracker\AbstractIssueTrackerClient;

final readonly class TrelloIssueTrackerClient extends AbstractIssueTrackerClient
{
    private const string BASE_URL = 'https://api.trello.com/1';

    private const string CARD_FIELDS = 'name,url,labels,closed,idShort,idList';

    public function getType(): TrackerType
    {
        return TrackerType::Trello;
    }

    public function isConfigured(): bool
    {
        return $this->setting('TRELLO_API_KEY') !== '' && $this->setting('TRELLO_TOKEN') !== '';
    }

    public function fetchIssues(string $resource): array
    {
        $listNames = [];
        foreach ($this->lists($resource, 'all') as $list) {
            $listNames[(string) self::string($list, 'id')] = [
                'name'   => (string) self::string($list, 'name'),
                'closed' => self::value($list, 'closed') === true,
            ];
        }

        $cards = self::rows($this->requestJson('GET', $this->boardUrl($resource) . '/cards/all', [
            'query' => $this->auth() + ['fields' => self::CARD_FIELDS],
        ]));

        $issues = [];
        foreach ($cards as $card) {
            $list     = $listNames[(string) self::string($card, 'idList')] ?? ['name' => '', 'closed' => false];
            $issues[] = $this->map($card, $list['name'], $list['closed']);
        }

        return $issues;
    }

    public function createIssue(string $resource, NewIssue $issue): RemoteIssue
    {
        $listId = self::string($this->lists($resource, 'open')[0] ?? [], 'id');
        if ($listId === null) {
            throw IssueTrackerException::invalidResource($this->getType(), $resource);
        }

        $card = $this->requestJson('POST', self::BASE_URL . '/cards', [
            'query' => $this->auth() + ['idList' => $listId, 'name' => $issue->title, 'desc' => $issue->description],
        ]);

        return $this->map($card, '', false);
    }

    /** @return list<array<mixed>> */
    private function lists(string $resource, string $filter): array
    {
        return self::rows($this->requestJson('GET', $this->boardUrl($resource) . '/lists', [
            'query' => $this->auth() + ['fields' => 'name,closed', 'filter' => $filter],
        ]));
    }

    private function boardUrl(string $resource): string
    {
        if (preg_match('/^[A-Za-z0-9]+$/', $resource) !== 1) {
            throw IssueTrackerException::invalidResource($this->getType(), $resource);
        }

        return self::BASE_URL . '/boards/' . $resource;
    }

    /** @return array<string, string> */
    private function auth(): array
    {
        return [
            'key'   => $this->setting('TRELLO_API_KEY'),
            'token' => $this->setting('TRELLO_TOKEN'),
        ];
    }

    /** @param array<mixed> $card */
    private function map(array $card, string $listName, bool $listClosed): RemoteIssue
    {
        $list   = mb_strtolower($listName);
        $status = match (true) {
            self::value($card, 'closed') === true, $listClosed                => IssueStatus::Closed,
            str_contains($list, 'done'), str_contains($list, 'complete')     => IssueStatus::Resolved,
            str_contains($list, 'progress'), str_contains($list, 'doing')    => IssueStatus::InProgress,
            default                                                          => IssueStatus::Open,
        };

        $labels = [];
        foreach (self::rows($card, 'labels') as $label) {
            $name = self::string($label, 'name');
            $labels[] = $name !== null && $name !== '' ? $name : (string) self::string($label, 'color');
        }

        return new RemoteIssue(
            externalId: (string) self::string($card, 'id'),
            number: self::int($card, 'idShort'),
            title: (string) self::string($card, 'name'),
            status: $status,
            url: self::string($card, 'url'),
            labels: array_values(array_filter($labels)),
        );
    }
}
