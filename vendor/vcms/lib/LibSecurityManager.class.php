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

namespace vcms;

class LibSecurityManager
{
    private const POSSIBLE_OFFICES = [
        'senior', 'consenior', 'fuchsmajor', 'fuchsmajor2', 'scriptor', 'quaestor', 'jubelsenior',
        'ahv_senior', 'ahv_consenior', 'ahv_keilbeauftragter', 'ahv_scriptor', 'ahv_quaestor', 'ahv_beisitzer1', 'ahv_beisitzer2',
        'hv_vorsitzender', 'hv_kassierer', 'hv_beisitzer1', 'hv_beisitzer2',
        'archivar', 'ausflugswart',
        'bierwart', 'bootshauswart',
        'couleurartikelwart',
        'dachverbandsberichterstatter', 'datenpflegewart',
        'fechtwart', 'ferienordner', 'fotowart',
        'hauswart', 'huettenwart',
        'internetwart',
        'kuehlschrankwart',
        'musikwart',
        'redaktionswart',
        'sportwart', 'stammtischwart',
        'technikwart', 'thekenwart',
        'wirtschaftskassenwart', 'wichswart',
        'vop', 'vovp', 'vopxx', 'vopxxx', 'vopxxxx'];

    /** @return list<string> */
    public static function getPossibleOffices(): array
    {
        return self::POSSIBLE_OFFICES;
    }

    /*
    * Null stands for an unknown page or include, e.g. from LibModuleHandler::getPage(), and grants
    * no access
    */
    public static function hasAccess(\vcms\module\LibRestrictableElement|\vcms\menu\LibMenuElement|null $element): bool
    {
        if ($element === null) {
            return false;
        }

        // Public page
        if (!$element->hasAccessRestriction()) {
            return true;
        }

        // Internal page
        if (!LibAuth::isLoggedIn()) {
            return false;
        }

        $restriction = $element->getAccessRestriction();

        return $restriction !== null && $restriction->isFulfilledBy(LibAuth::getGroup(), LibAuth::getOffices());
    }

    /** @param list<\vcms\module\LibAccessRestriction> $restrictions */
    public static function generateAggregatedAccessRestriction(array $restrictions): \vcms\module\LibAccessRestriction
    {
        $groups = [];
        $modifyGroups = true;
        $freshGroups = true;

        $offices = [];
        $modifyOffices = true;
        $freshOffices = true;

        for ($i = 0; $i < count($restrictions); $i++) {
            $restriction = $restrictions[$i];

            /*
            * Groups: the union of the groups of all restrictions, or no group restriction if one element has none
            */
            if ($modifyGroups) {
                if (!$restriction->hasGroupsRestriction()) {
                    // An element without group restriction lifts the group restriction for good
                    $groups = [];
                    $modifyGroups = false;
                    $freshGroups = false;
                }
                // An element with group restriction
                else {
                    // First restriction with groups
                    if ($freshGroups) {
                        $groups = $restriction->getGroups() ?? [];
                        $freshGroups = false;
                    } else {
                        // Union, as a member of any of these groups may access one of the elements
                        $groups = array_unique(array_merge(
                            $groups,
                            $restriction->getGroups() ?? [],
                        ));
                    }
                }
            }

            /*
            * Offices: the union of the offices of all restrictions, or no office restriction if one element has none
            */
            if ($modifyOffices) {
                if (!$restriction->hasOfficesRestriction()) {
                    // An element without office restriction lifts the office restriction for good
                    $offices = [];
                    $modifyOffices = false;
                    $freshOffices = false;
                }
                // An element with office restriction
                else {
                    // First restriction with offices
                    if ($freshOffices) {
                        $offices = $restriction->getOffices() ?? [];
                        $freshOffices = false;
                    } else {
                        // Union, as the holder of any of these offices may access one of the elements
                        $offices = array_unique(array_merge(
                            $offices,
                            $restriction->getOffices() ?? [],
                        ));
                    }
                }
            }
        }

        if (count($groups) == 0) {
            $groups = null;
        } else {
            $groups = array_values(array_unique($groups));
        }

        if (count($offices) == 0) {
            $offices = null;
        } else {
            $offices = array_values(array_unique($offices));
        }

        return new \vcms\module\LibAccessRestriction($groups, $offices);
    }
}
