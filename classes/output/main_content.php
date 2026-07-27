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

/**
 * Main content renderable for block_excellencepoints.
 *
 * @package    block_excellencepoints
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

namespace block_excellencepoints\output;

use block_excellencepoints\point_calculator;

/**
 * Exports the block's template context.
 *
 * The dashboard read path is a single indexed lookup on the totals table;
 * activity source tables are never touched here.
 *
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
class main_content implements \renderable, \templatable {

    /** @var int The user whose points are displayed. */
    protected int $userid;

    /**
     * Constructor.
     *
     * @param int $userid The user whose points are displayed.
     */
    public function __construct(int $userid) {
        $this->userid = $userid;
    }

    /**
     * Export the context for the main_content template.
     *
     * @param \renderer_base $output The renderer.
     * @return \stdClass
     */
    public function export_for_template(\renderer_base $output): \stdClass {
        global $DB;

        $totals = $DB->get_record('block_excellencepoints_totals', ['userid' => $this->userid]);

        $criteria = [];
        $total = 0;
        foreach (point_calculator::CRITERIA as $criterion) {
            if (!point_calculator::is_enabled($criterion)) {
                continue;
            }
            $field = $criterion . '_points';
            $points = $totals ? (int) $totals->$field : 0;
            $total += $points;
            $criteria[] = [
                'key' => $criterion,
                'label' => get_string('criterion_' . $criterion, 'block_excellencepoints'),
                'points' => $points,
                'is' . $criterion => true,
            ];
        }

        return (object) [
            'criteria' => $criteria,
            'hascriteria' => !empty($criteria),
            'total' => $total,
            'uniqid' => \html_writer::random_id('block_excellencepoints'),
        ];
    }
}
