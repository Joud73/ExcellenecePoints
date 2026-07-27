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
 * One-time count-up animation for the total points badge.
 *
 * Plain requestAnimationFrame, no libraries. Respects
 * prefers-reduced-motion: reduce by showing the final value instantly.
 *
 * @module     block_excellencepoints/count_up
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

const DURATION = 900;

/**
 * Animate the element with the given id from 0 to its data-target value.
 *
 * @param {string} id The id of the total points element.
 */
export const init = (id) => {
    const el = document.getElementById(id);
    if (!el) {
        return;
    }
    const target = parseInt(el.dataset.target || el.textContent, 10) || 0;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        el.textContent = String(target);
        return;
    }
    const start = performance.now();
    /**
     * One animation frame.
     *
     * @param {number} now Current frame timestamp.
     */
    const step = (now) => {
        const t = Math.min((now - start) / DURATION, 1);
        const eased = 1 - Math.pow(1 - t, 3);
        el.textContent = String(Math.round(target * eased));
        if (t < 1) {
            requestAnimationFrame(step);
        }
    };
    el.textContent = '0';
    requestAnimationFrame(step);
};
