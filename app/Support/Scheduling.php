<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Availability;
use App\Models\BlockedDate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Calcula os horários livres de um terapeuta a partir das janelas semanais
 * cadastradas, descontando dias bloqueados, consultas já marcadas e o passado.
 */
class Scheduling
{
    public function __construct(private User $therapist) {}

    public function hasAvailability(): bool
    {
        return $this->therapist->availabilities()->exists();
    }

    /**
     * Quantidade de horários livres por dia no intervalo.
     *
     * @return array<string, int> 'Y-m-d' => nº de horários livres (só dias com pelo menos 1)
     */
    public function freeCountByDay(CarbonInterface $from, CarbonInterface $to): array
    {
        $context = $this->context($from, $to);
        $counts = [];

        for ($day = CarbonImmutable::instance($from)->startOfDay(); $day <= $to; $day = $day->addDay()) {
            $n = $this->buildDay($day, $context)->count();

            if ($n > 0) {
                $counts[$day->toDateString()] = $n;
            }
        }

        return $counts;
    }

    /** @return Collection<int, array{start: CarbonImmutable, end: CarbonImmutable, minutes: int}> */
    public function slotsFor(CarbonInterface $date): Collection
    {
        $day = CarbonImmutable::instance($date)->startOfDay();

        return $this->buildDay($day, $this->context($day, $day->endOfDay()));
    }

    /** Devolve o horário livre que começa exatamente em $start (ou null). */
    public function slotAt(CarbonInterface $start): ?array
    {
        return $this->slotsFor($start)->first(fn ($s) => $s['start']->equalTo($start));
    }

    private function context(CarbonInterface $from, CarbonInterface $to): array
    {
        $from = CarbonImmutable::instance($from)->startOfDay();
        $to = CarbonImmutable::instance($to)->endOfDay();

        return [
            'availabilities' => $this->therapist->availabilities()->get()->groupBy('weekday'),
            'blocked' => $this->therapist->blockedDates()
                ->whereDate('date', '>=', $from->toDateString())
                ->whereDate('date', '<=', $to->toDateString())
                ->get()->map(fn (BlockedDate $b) => $b->date->toDateString())->flip(),
            'appointments' => $this->therapist->appointments()->overlapping($from, $to)->get(['starts_at', 'ends_at']),
        ];
    }

    private function buildDay(CarbonImmutable $day, array $context): Collection
    {
        if ($context['blocked']->has($day->toDateString())) {
            return collect();
        }

        $now = now();
        $slots = collect();

        /** @var Availability $window */
        foreach ($context['availabilities']->get($day->dayOfWeek, collect()) as $window) {
            $cursor = $day->setTimeFromTimeString($window->start_time);
            $limit = $day->setTimeFromTimeString($window->end_time);

            while ($cursor->addMinutes($window->slot_minutes) <= $limit) {
                $end = $cursor->addMinutes($window->slot_minutes);

                $busy = $context['appointments']->contains(
                    fn (Appointment $a) => $a->starts_at < $end && $a->ends_at > $cursor
                );

                if (! $busy && $cursor > $now) {
                    $slots->push(['start' => $cursor, 'end' => $end, 'minutes' => $window->slot_minutes]);
                }

                $cursor = $end;
            }
        }

        return $slots->sortBy('start')->values();
    }
}
