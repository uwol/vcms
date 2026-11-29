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

/*
* Icons from the SVG sprite vendor/vcms/styles/icons.svg, which bin/build-icons builds from
* Lucide and, for brand logos, Simple Icons. An icon is an inline <svg> that references a symbol
* of the sprite, takes the colour of the text and is as large as the font, unless size utilities
* such as size-5 override the component class ui-icon.
*/
final class LibIcon
{
    public const SPRITE = 'vendor/vcms/styles/icons.svg';

    /*
    * The markup of the icon with the symbol id $name, e.g. 'trash-2'. $class adds utilities, e.g.
    * 'size-[1.25em]'. Icons are decorative and hidden from screen readers; a button that shows
    * nothing but an icon needs a title or aria-label.
    */
    public static function get(string $name, string $class = ''): string
    {
        $classes = trim('ui-icon ' . $class);
        $href = LibString::addCacheVersion(self::SPRITE) . '#' . $name;

        return '<svg class="' . LibString::protectXSS($classes) . '" aria-hidden="true"><use href="' . LibString::protectXSS($href) . '"></use></svg>';
    }
}
