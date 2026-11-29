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

class LibCalendarEventSet
{
    /** @var array<string, list<object>> Events of modules by date; they are duck-typed, see addEvent() */
    public array $events = [];

    /*
    * Events are not typed, as modules define event classes of their own; they need the methods
    * getStartDate() and getEndDate()
    */
    public function addEvent(object $event): void
    {
        if (!method_exists($event, 'getStartDate') || !method_exists($event, 'getEndDate')) {
            return;
        }

        $startDate = $event->getStartDate();
        $endDate = $event->getEndDate();

        if ($startDate != '' && $startDate != '0000-00-00') {
            if ($endDate == '0000-00-00' || $endDate == '' || $endDate < $startDate) {
                $this->events[LibValue::string($startDate)][] = $event;
            } else {
                $datesIncludingBetweenDates = $this->getDatesIncludingBetweenDates(LibValue::text($startDate), LibValue::text($endDate));

                foreach ($datesIncludingBetweenDates as $date) {
                    $this->events[$date][] = $event;
                }
            }
        }
    }

    /** @return list<object> The events of the date, empty if there are none */
    public function getEventsOfDate(string $date): array
    {
        return $this->events[$date] ?? [];
    }

    /**
     * @return list<string>
     */
    public function getDatesIncludingBetweenDates(?string $startDate, ?string $endDate): array
    {
        $startDate = (string) $startDate;
        $endDate = (string) $endDate;

        $dates = [];
        $dates[] = $startDate;
        $currentDate = $startDate;

        while ($currentDate < $endDate) {
            $timestamp = strtotime($currentDate);
            $nextTimestamp = $timestamp === false ? false : strtotime('+1 day', $timestamp);

            // An invalid date would otherwise never reach the end date
            if ($nextTimestamp === false) {
                break;
            }

            $currentDate = date('Y-m-d', $nextTimestamp);
            $dates[] = $currentDate;
        }

        return $dates;
    }
}
