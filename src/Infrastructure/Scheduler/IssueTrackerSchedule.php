<?php

declare(strict_types=1);

namespace App\Infrastructure\Scheduler;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Cache\CacheInterface;

#[AsSchedule('issue_tracker')]
final class IssueTrackerSchedule implements ScheduleProviderInterface
{
    public function __construct(
        private readonly CacheInterface $cache,
        #[Autowire('%app.issue_tracker_sync_interval%')] private readonly int $intervalMinutes,
    ) {}

    public function getSchedule(): Schedule
    {
        $interval = sprintf('%d minutes', max(1, $this->intervalMinutes));

        return new Schedule()
            ->stateful($this->cache)
            ->processOnlyLastMissedRun(true)
            ->add(RecurringMessage::every($interval, new SyncTrackedProjectsMessage()));
    }
}
