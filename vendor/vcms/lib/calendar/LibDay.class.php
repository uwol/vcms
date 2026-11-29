<?php

/*
This file is part of VCMS.

VCMS is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

VCMS is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with VCMS. If not, see <http://www.gnu.org/licenses/>.
*/

namespace vcms\calendar;

use vcms\LibValue;

class LibDay
{
    public \vcms\calendar\LibMonth $month;
    public int $number = 0;
    public int|string|null $type = null; // 0 - sunday ... 6 - saturday

    public function __construct(\vcms\calendar\LibMonth $month, int $number)
    {
        $this->month = $month;
        $this->number = $number;
        $this->type = $this->getDayOfWeek();
    }

    public function getDayOfWeek(): int
    {
        $year = $this->month->getYear();
        $a = intval((14 - $this->month->getNumber()) / 12);
        $y = $year->getNumber() - $a;
        $m = $this->month->getNumber() + (12 * $a) - 2;

        return ($this->number + $y + intval($y / 4) - intval($y / 100) + intval($y / 400) + intval((31 * $m) / 12)) % 7;
    }

    public function getDayOfWeekByTimestamp(): string
    {
        $year = $this->month->getYear();
        $timestamp = mktime(0, 0, 0, $this->month->getNumber(), $this->number, $year->getNumber());

        if ($timestamp === false) {
            return '';
        }

        return date('w', $timestamp);
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function getType(): int|string|null
    {
        return $this->type;
    }

    public function getDate(): string
    {
        $year = $this->month->getYear();
        $yearNumber = $year->getNumber();
        $monthNumber = str_pad((string) $this->month->getNumber(), 2, '0', STR_PAD_LEFT);
        $dayNumber = str_pad((string) $this->number, 2, '0', STR_PAD_LEFT);
        return $yearNumber . '-' . $monthNumber . '-' . $dayNumber;
    }

    /** @return list<object> */
    public function getEvents(\vcms\calendar\LibCalendarEventSet $eventSet): array
    {
        return $eventSet->getEventsOfDate($this->getDate());
    }

    public function hasEvents(\vcms\calendar\LibCalendarEventSet $eventSet): bool
    {
        $events = $this->getEvents($eventSet);
        return count($events) > 0;
    }

    public function isToday(): bool
    {
        $year = $this->month->getYear();

        if ($this->number == @date('j')) {
            if ($this->month->getNumber() == @date('n')) {
                if ($year->getNumber() == @date('Y')) {
                    return true;
                }
            }
        }

        return false;
    }

    public function toString(\vcms\calendar\LibCalendarEventSet $eventSet): string
    {
        // print events of day
        $hasEvents = $this->hasEvents($eventSet);
        $events = $this->getEvents($eventSet);

        $todayClass = $this->isToday() ? ' today' : '';
        $hiddenClass = $hasEvents ? '' : ' hidden sm:block';

        // header
        $retstr = '';
        $retstr .= '<div class="calendar-cell calendar-day reveal' . $todayClass . $hiddenClass . '">';
        $retstr .= '<div>' . $this->number . '</div>';

        if ($hasEvents) {
            // The events are objects of the modules, see LibCalendarEventSet::addEvent()
            foreach ($events as $event) {
                if (method_exists($event, 'toString')) {
                    $retstr .= LibValue::string($event->toString($this->getDate()));
                }
            }
        }

        // footer
        $retstr .= '</div>' . PHP_EOL;
        return $retstr;
    }
}
