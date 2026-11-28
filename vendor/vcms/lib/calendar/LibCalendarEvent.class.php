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

use vcms\LibString;
use vcms\LibTime;

class LibCalendarEvent
{
    //time infos
    public ?string $startDateTime = null; //2008-12-24 20:15:00
    public ?string $endDateTime = null;
    public ?bool $allDay = null;

    //event infos
    public int|string|null $id = null;
    public ?string $summary = null;
    public ?string $description = null;
    public ?string $category = null;
    public ?string $status = null;
    public ?string $location = null;
    public ?string $linkUrl = null;
    public ?string $imageUrl = null;

    //meta infos
    public ?bool $attended = null;
    public ?string $attendedIcon = null;

    //-------------------------------------------------

    public function __construct(?string $startDateTime)
    {
        $this->startDateTime = $startDateTime;
    }

    public function setEndDateTime(?string $endDateTime): void
    {
        $this->endDateTime = $endDateTime;
    }

    public function isAllDay(?bool $allDay): void
    {
        $this->allDay = $allDay;
    }

    public function setId(int|string|null $id): void
    {
        $this->id = $id;
    }

    public function setSummary(?string $summary): void
    {
        $this->summary = $summary;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function setCategory(?string $category): void
    {
        $this->category = $category;
    }

    public function setStatus(?string $status): void
    {
        $this->status = $status;
    }

    public function setLocation(?string $location): void
    {
        $this->location = $location;
    }

    public function setLinkUrl(?string $linkUrl): void
    {
        $this->linkUrl = $linkUrl;
    }

    public function setImageUrl(?string $imageUrl): void
    {
        $this->imageUrl = $imageUrl;
    }

    public function isAttended(?bool $attended): void
    {
        $this->attended = $attended;
    }

    public function setAttendedIcon(?string $attendedIcon): void
    {
        $this->attendedIcon = $attendedIcon;
    }

    public function getStartDateTime(): ?string
    {
        return $this->startDateTime;
    }

    public function getStartDate(): string
    {
        return $this->getDateOfDateTime($this->startDateTime);
    }

    public function getEndDateTime(): ?string
    {
        return $this->endDateTime;
    }

    public function getEndDate(): string
    {
        return $this->getDateOfDateTime($this->endDateTime);
    }

    public function getDateOfDateTime(?string $dateTime): string
    {
        return substr((string) $dateTime, 0, 10);
    }

    public function toString(?string $forDate = ''): string
    {
        //optionally, $forDate contains the date this event should be printed for
        //this is relevant for multi-day events, that should not contain time information for
        //days between startDate and endDate

        $retstr = '';
        $timeString = '';

        //format timeString
        if (!$this->allDay) { //event with timeinfo?
            if ($forDate == $this->getStartDate()) {
                $timeString = LibTime::formatTimeString($this->startDateTime);
            }
        }

        /*
        * print event
        */
        $retstr .= '<div id="t' .$this->id. '_' .$forDate. '" class="calendar-event">';
        $retstr .= '<div><time datetime="' .LibTime::formatUtcString($this->startDateTime). '">' .$timeString. '</time></div>';

        //link
        if ($this->linkUrl != '') {
            $retstr .= '<a href="' .$this->linkUrl. '">';
        }

        //summary
        $retstr .= '<div>';
        $retstr .= LibString::protectXSS((string) $this->summary);
        $retstr .= '</div>';

        //image
        if ($this->imageUrl != '') {
            $retstr .= '<div class="ui-card ui-card-img">';
            $retstr .= '<div class="img-frame">';
            $retstr .= '<img src="' .$this->imageUrl. '" alt="Foto" />';
            $retstr .= '</div>';
            $retstr .= '</div>';
        }

        if ($this->linkUrl != '') {
            $retstr .= '</a>';
        }

        //description
        if ($this->description != '') {
            $retstr .= '<div>';
            $retstr .= LibString::protectXSS((string) $this->description);
            $retstr .= '</div>';
        }

        //location
        $retstr .= '<address>';

        if ($this->location != '') {
            $retstr .= '<span>' .LibString::protectXSS((string) $this->location). '</span>';
        }

        $retstr .= '</address>';

        //attended
        if ($this->attended && $this->attendedIcon != '') {
            $retstr .= $this->attendedIcon. ' ';
        }

        //status
        if ($this->status != '') {
            $retstr .= '<span class="status">';
            $retstr .= LibString::protectXSS((string) $this->status);
            $retstr .= '</span>';
        }

        //footer
        $retstr .= '</div>';

        return $retstr;
    }
}
