<?php

declare(strict_types=1);

namespace Byfareska\Crud\Twig;

use Byfareska\Crud\Translation\CrudText;
use Byfareska\Crud\Translation\WallClock;
use DateTimeImmutable;
use DateTimeInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Attribute\AsTwigFilter;

/**
 * How long ago something happened, as people say it: "przed chwilą", "5 min temu", "3 godz. temu", "wczoraj";
 * a week and older is the date itself, in the zone the panel shows times in ({@see WallClock}).
 * `{{ login.createdAt|time_ago }}` (a date or its ISO 8601 text).
 */
final readonly class TimeAgoExtension
{
    public function __construct(
        private TranslatorInterface $translator,
        private WallClock $clock,
    ) {
    }

    #[AsTwigFilter('time_ago')]
    public function ago(DateTimeInterface|string|null $at, ?DateTimeInterface $now = null): string
    {
        if ($at === null || $at === '') {
            return '';
        }
        $at = is_string($at) ? new DateTimeImmutable($at) : $at;
        $seconds = max(0, ($now ?? new DateTimeImmutable())->getTimestamp() - $at->getTimestamp());

        return match (true) {
            $seconds < 60 => $this->text('now'),
            $seconds < 3600 => $this->text('minutes', ['count' => intdiv($seconds, 60)]),
            $seconds < 86400 => $this->text('hours', ['count' => intdiv($seconds, 3600)]),
            $seconds < 7 * 86400 => $this->text('days', ['count' => intdiv($seconds, 86400)]),
            default => $this->text('date', ['at' => $this->clock->of($at)]),
        };
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function text(string $name, array $parameters = []): string
    {
        return $this->translator->trans('ui.time_ago.' . $name, $parameters, CrudText::DOMAIN);
    }
}
