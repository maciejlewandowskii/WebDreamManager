<?php

declare(strict_types=1);

namespace App\Infrastructure\Scheduler;

use App\Domain\System\Repository\SystemSettingRepositoryInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Cache\CacheInterface;

#[AsSchedule('issue_tracker')]
final class IssueTrackerSchedule implements ScheduleProviderInterface
{
    private const string INTERVAL_SETTING = 'ISSUE_TRACKER_SYNC_INTERVAL_MINUTES';

    public function __construct(
        private readonly CacheInterface $cache,
        private readonly SystemSettingRepositoryInterface $settings,
        #[Autowire('%app.issue_tracker_sync_interval%')] private readonly int $defaultIntervalMinutes,
    ) {}

    public function getSchedule(): Schedule
    {
        $interval = sprintf('%d minutes', $this->intervalMinutes());

        return new Schedule()
            ->stateful($this->cache)
            ->processOnlyLastMissedRun(true)
            ->add(RecurringMessage::every($interval, new SyncTrackedProjectsMessage()));
    }

    private function intervalMinutes(): int
    {
        $configured = trim((string) $this->settings->get(self::INTERVAL_SETTING));
        $minutes    = ctype_digit($configured) ? (int) $configured : $this->defaultIntervalMinutes;

        return max(1, $minutes);
    }
}
