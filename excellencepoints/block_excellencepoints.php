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
 * Excellence Points block definition.
 *
 * @package    block_excellencepoints
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Excellence Points block class.
 *
 * Displays the current user's excellence points on their Dashboard. The
 * render path performs a single indexed lookup on the totals table; it never
 * queries activity source tables.
 *
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
class block_excellencepoints extends block_base {

    /**
     * Initialise the block title.
     *
     * @return void
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_excellencepoints');
    }

    /**
     * This block has a global settings page.
     *
     * @return bool
     */
    public function has_config() {
        return true;
    }

    /**
     * The block may only be added to the Dashboard (My) page.
     *
     * @return array
     */
    public function applicable_formats() {
        return ['my' => true, 'all' => false];
    }

    /**
     * Only one instance of this block per page.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return false;
    }

    /**
     * Produce the block content.
     *
     * @return stdClass|null
     */
    public function get_content() {
        global $USER;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new stdClass();
        $this->content->footer = '';
        $this->content->text = '';

        if (!isloggedin() || isguestuser()) {
            return $this->content;
        }

        // Strictly student-facing: admins and staff (teacher/manager roles)
        // get empty content, which hides the block entirely outside editing
        // mode. While editing (e.g. arranging the Default Dashboard) a short
        // hint is shown so the block does not look broken.
        if (!\block_excellencepoints\point_calculator::can_view_points((int) $USER->id)) {
            if ($this->page->user_is_editing()) {
                $this->content->text = html_writer::div(
                    get_string('onlystudents', 'block_excellencepoints'),
                    'ep-adminhint'
                );
            }
            return $this->content;
        }

        $renderable = new \block_excellencepoints\output\main_content((int) $USER->id);
        $renderer = $this->page->get_renderer('core');
        $this->content->text = $renderer->render_from_template(
            'block_excellencepoints/main_content',
            $renderable->export_for_template($renderer)
        );

        return $this->content;
    }
}
