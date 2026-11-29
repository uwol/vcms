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

namespace vcms\timeline;

use vcms\LibValue;

class LibTimelineEventSet
{
    /** @var list<\vcms\timeline\LibTimelineEvent> */
    public array $events = [];

    public function addEvent(\vcms\timeline\LibTimelineEvent $event): void
    {
        $this->events[] = $event;
    }

    public function sortEvents(): void
    {
        usort($this->events, function ($a, $b): int {
            return strcmp(LibValue::string($b->datetime), LibValue::string($a->datetime));
        });
    }

    /** @return list<\vcms\timeline\LibTimelineEvent> */
    public function getEvents(): array
    {
        return $this->events;
    }
}
