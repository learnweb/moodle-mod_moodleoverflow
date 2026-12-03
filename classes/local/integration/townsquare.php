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

namespace mod_moodleoverflow\local\integration;

use block_townsquare\hook\extend_content;
use block_townsquare\item\post_item;
use core\exception\moodle_exception;
use mod_moodleoverflow\local\service\user_service;
use mod_moodleoverflow\output\author;
use moodle_url;

/**
 * Adds support for the townsquare plugin.
 *
 * @package   mod_moodleoverflow
 * @copyright 2026 Tamaro Walter
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class townsquare {
    /**
     * Adds the moodleoverflow posts that the user can see to Town Square.
     * @param extend_content $hook
     * @return void
     * @throws moodle_exception|\dml_exception
     */
    public static function extend_content(extend_content $hook): void {
        $posts = user_service::get_all_visible_posts($hook->userid, $hook->courseids, $hook->timestart);

        foreach ($posts as $post) {
            $author = (new author($post, $hook->userid))->resolve();
            $discussion = $post->get_discussion();

            $hook->add_post(new post_item(
                courseid: $discussion->get_courseid(),
                cmid: $post->get_coursemodule()->id,
                discussionsubject: $discussion->get_name_formatted(false),
                message: $post->get_message_formatted(),
                time: $post->created,
                url: $post->get_link(),
                authorname: $author['name'],
                authorid: $author['user']?->id,
                authorurl: $author['profileurl'] ? new moodle_url($author['profileurl']) : null,
                pictureurl: $author['pictureurl'],
            ));
        }
    }
}
