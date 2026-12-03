<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_moodleoverflow\output;

use core\exception\moodle_exception;
use core\output\renderer_base;
use core\output\templatable;
use core\output\user_picture;
use core_user;
use mod_moodleoverflow\local\models\post;
use mod_moodleoverflow\local\permissions;
use moodle_url;

/**
 * The author of a post as a user sees it: the name (or a pseudonym), and the profile link and picture only where the
 * user may know who wrote the post. This is the only place that loads the author's user record for display.
 *
 * Template data: name, profileurl (null if hidden), picture (HTML, empty if hidden or anonymous).
 *
 * @package    mod_moodleoverflow
 * @copyright  2026 Tamaro Walter
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class author implements templatable {
    /**
     * Constructor.
     * @param post $post
     * @param int $userid The user who sees the post
     */
    public function __construct(
        /** @var post The post whose author is shown */
        private post $post,
        /** @var int The user who sees the post */
        private int $userid
    ) {
    }

    #[\Override]
    public function export_for_template(renderer_base $output): array {
        $author = $this->resolve();
        $courseid = $this->post->get_moodleoverflow()->course;
        return [
            'name' => $author['name'],
            'profileurl' => $author['profileurl'],
            'picture' => $author['user'] ? $output->user_picture($author['user'], ['courseid' => $courseid, 'link' => false]) : '',
        ];
    }

    /**
     * Returns the name of the author as the user sees it: the full name, "You" for the user's own anonymous post, a
     * pseudonym or "Anonymous". For lists without a renderer, e.g. the export.
     * @return string
     */
    public function get_name(): string {
        return $this->resolve()['name'];
    }

    /**
     * Returns what the user may know about the author: the name to show (the full name, "You", a pseudonym or
     * "Anonymous"), and the profile link, the user record and the picture only if the author is not hidden from the user.
     * @return array{name: string, profileurl: ?string, user: ?object, pictureurl: ?moodle_url}
     * @throws moodle_exception|\dml_exception
     */
    public function resolve(): array {
        global $PAGE;
        $authorid = $this->post->get_userid();
        $modflow = $this->post->get_moodleoverflow();
        if (!permissions::can_view_author($this->post, $this->userid)) {
            // Hidden by the anonymity setting, or no author any more (userid 0, set by the privacy provider).
            $name = $authorid
                ? $this->post->get_discussion()->get_pseudonym($authorid)
                : get_string('privacy:anonym_user_name', 'mod_moodleoverflow');
            return ['name' => $name, 'profileurl' => null, 'user' => null, 'pictureurl' => null];
        }

        $profileurl = (new moodle_url('/user/view.php', ['id' => $authorid, 'course' => $modflow->course]))->out(false);
        $user = core_user::get_user($authorid, '*', MUST_EXIST);
        $pictureurl = (new user_picture($user))->get_url($PAGE);
        if ($authorid === $this->userid && permissions::is_author_hidden($this->post)) {
            // The user's own post, which the others see anonymously; the user still sees the own picture.
            return [
                'name' => get_string('anonym_you', 'mod_moodleoverflow'),
                'profileurl' => $profileurl,
                'user' => $user,
                'pictureurl' => $pictureurl,
            ];
        }

        return [
            'name' => fullname($user, permissions::can_view_fullnames($modflow, $this->userid)),
            'profileurl' => $profileurl,
            'user' => $user,
            'pictureurl' => $pictureurl,
        ];
    }
}
