<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace tool_fileredact\local\pdf;

/**
 * PDF flattening quality presets.
 *
 * @package   tool_fileredact
 * @copyright Catalyst IT
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
enum quality: string {
    case DEFAULT = 'default';
    case DPI_150 = '150';
    case DPI_225 = '225';
    case DPI_300 = '300';

    /**
     * Return the localized label for this preset.
     *
     * @return string
     */
    public function label(): string {
        return get_string('pdfquality:' . $this->value, 'tool_fileredact');
    }

    /**
     * Return the Ghostscript monochrome image resolution, or null for the default.
     *
     * @return int|null
     */
    public function get_monochrome_resolution(): ?int {
        return match ($this) {
            self::DEFAULT => null,
            self::DPI_150 => 300,
            self::DPI_225 => 450,
            self::DPI_300 => 600,
        };
    }
}
