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

use vcms\LibAuth;
use vcms\LibDb;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

class LibNewsTimelineEvent extends \vcms\timeline\LibTimelineEvent
{
    public function getBadgeClass(): string
    {
        return 'news';
    }

    public function getBadgeIcon(): string
    {
        return '<i class="fa fa-newspaper-o" aria-hidden="true"></i>';
    }
}

/** @param array<mixed> $period */
function addNewsTimelineEvents(\vcms\timeline\LibTimelineEventSet $timeline, array $period): void
{
    $stmt = LibDb::prepare('SELECT mod_news_kategorie.bezeichnung, mod_news_news.eingabedatum, mod_news_news.id, mod_news_news.text, mod_news_news.betroffenesmitglied, mod_news_news.autor FROM mod_news_news LEFT JOIN mod_news_kategorie ON mod_news_news.kategorieid=mod_news_kategorie.id WHERE DATEDIFF(mod_news_news.eingabedatum, :semesterstart) >= 0 AND DATEDIFF(mod_news_news.eingabedatum, :semesterende) <= 0 ORDER BY mod_news_news.eingabedatum DESC');
    $stmt->bindValue(':semesterstart', $period[0]);
    $stmt->bindValue(':semesterende', $period[1]);
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $url = 'index.php?pid=intranet_news&amp;semester=' . LibTime::getSemesterNameAtDate(LibValue::text($row['eingabedatum'])) . '#' . $row['id'];

        $event = new LibNewsTimelineEvent();

        $event->setTitle(LibValue::text($row['bezeichnung']));
        $event->setDatetime(LibValue::text($row['eingabedatum']));
        $event->setDescription('<p>' . nl2br(LibString::protectXSS((string) $row['text'])) . '</p>');
        $event->setAuthorId(LibValue::id($row['autor']));
        $event->setReferencedPersonId(LibValue::id($row['betroffenesmitglied']));
        $event->setUrl($url);

        $timeline->addEvent($event);
    }
}
