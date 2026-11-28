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

use vcms\LibPerson;
use vcms\LibString;
use vcms\LibTime;

class LibTimelineEvent
{
    /** @var ?string */
    public $title;
    /** @var ?string */
    public $datetime;
    /** @var ?string */
    public $description;
    /** @var int|string|null */
    public $referencedPersonId;
    /** @var int|string|null */
    public $authorId;
    /** @var ?string */
    public $url;
    /** @var ?string */
    public $form;

    /** @var ?bool */
    public $hideAuthorSignature;
    /** @var ?bool */
    public $hideReferencedPersonSignature;

    /** @return string */
    public function getBadgeClass()
    {
        return '';
    }

    /** @return string */
    public function getBadgeIcon()
    {
        return '';
    }

    /** @return void */
    public function hideAuthorSignature()
    {
        $this->hideAuthorSignature = true;
    }

    /** @return void */
    public function hideReferencedPersonSignature()
    {
        $this->hideReferencedPersonSignature = true;
    }

    /** @return bool */
    public function isFullWidth()
    {
        return false;
    }

    /** @return void */
    public function setAuthorId(int|string|null $authorId)
    {
        $this->authorId = $authorId;
    }

    /** @return void */
    public function setDatetime(?string $datetime)
    {
        $this->datetime = $datetime;
    }

    /** @return void */
    public function setDescription(?string $description)
    {
        $this->description = $description;
    }

    /** @return void */
    public function setForm(?string $form)
    {
        $this->form = $form;
    }

    /** @return void */
    public function setReferencedPersonId(int|string|null $referencedPersonId)
    {
        $this->referencedPersonId = $referencedPersonId;
    }

    /** @return void */
    public function setTitle(?string $title)
    {
        $this->title = $title;
    }

    /** @return void */
    public function setUrl(?string $url)
    {
        $this->url = $url;
    }

    /** @return string */
    public function toString()
    {
        $retstr = '<article class="timeline-event">';

        if (!$this->isFullWidth()) {
            $retstr .= '<div class="timeline-badge ' .$this->getBadgeClass(). '">';
            $retstr .= '<span class="reveal">' .$this->getBadgeIcon(). '</span>';
            $retstr .= '</div>';
        }

        $panelTypeClass = $this->isFullWidth() ? 'full-width' : 'with-badge';
        $retstr .= '<div class="timeline-panel ' .$panelTypeClass. ' ui-card mb-2">';

        /*
        * heading
        */
        $retstr .= '<div class="ui-card-header">';
        $retstr .= '<h3 class="ui-card-title">';

        if ($this->datetime != '') {
            $retstr .= '<time datetime="' .LibTime::formatUtcString($this->datetime). '">';
            $retstr .= LibTime::formatDateString($this->datetime);
            $retstr .= '</time> ';
        }

        if ($this->url != '') {
            $retstr .= '<a href="' .$this->url. '">';
        }

        $retstr .= LibString::protectXSS((string) $this->title);

        if ($this->url != '') {
            $retstr .=  '</a>';
        }

        $retstr .= '</h3>';
        $retstr .= '</div>';

        /*
        * body
        */
        $retstr .= '<div class="ui-card-body">';

        /*
        * Description. The grid starts at sm, where the person column appears: on phones the
        * panel is narrower than the eleven gaps of a twelve-column grid (264px) and would overflow.
        */
        $hasPersonColumn = ($this->authorId != '' && !$this->hideAuthorSignature)
                || ($this->referencedPersonId != '' && !$this->hideReferencedPersonSignature);

        // Without content the row is omitted, it would add a gap above the form
        $hasDescriptionRow = $this->description != '' || $hasPersonColumn;

        if ($hasDescriptionRow) {
            $retstr .= '<div class="sm:grid sm:grid-cols-12 sm:gap-x-6">';
        }

        if ($this->description != '') {
            $retstr .= $hasPersonColumn ? '<div class="col-span-12 sm:col-span-9 flex flex-col gap-4">' : '<div class="col-span-12 flex flex-col gap-4">';
            $retstr .= trim((string) $this->description);
            $retstr .= '</div>';
        }

        if ($hasPersonColumn) {
            $retstr .= '<div class="hidden sm:flex sm:flex-col gap-4 col-span-12 sm:col-span-3">';

            if ($this->authorId != '' && !$this->hideAuthorSignature) {
                $retstr .= LibPerson::getSignature($this->authorId);
            }

            if ($this->referencedPersonId != '' && !$this->hideReferencedPersonSignature) {
                $retstr .= LibPerson::getSignature($this->referencedPersonId);
            }

            $retstr .= '</div>';
        }

        if ($hasDescriptionRow) {
            $retstr .= '</div>';
        }

        // form
        if ($this->form != '') {
            $retstr .= $this->form;
        }

        $retstr .= '</div>';
        $retstr .= '</div>';
        $retstr .= '</article>';

        return $retstr;
    }
}
