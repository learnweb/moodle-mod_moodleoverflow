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
 * Implements reviewing functionality
 *
 * @module     mod_moodleoverflow/reviewing
 * @copyright  2022 Justus Dieckmann WWU
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import Notification from 'core/notification';
import Prefetch from 'core/prefetch';
import Templates from 'core/templates';
import {get_string as getString} from 'core/str';
import {request} from 'mod_moodleoverflow/api';

/**
 * Init function.
 */
export function init() {
    Prefetch.prefetchTemplates([
        'mod_moodleoverflow/pages/discussion/reject_post_form',
        'mod_moodleoverflow/pages/discussion/review_buttons',
    ]);
    Prefetch.prefetchStrings('mod_moodleoverflow',
        ['post_was_approved',
               'jump_to_next_post_needing_review',
               'there_are_no_posts_needing_review',
               'post_was_rejected']);

    const root = document.getElementById('moodleoverflow-posts');
    root.onclick = async(e) => {
        const button = e.target;
        const action = button.getAttribute('data-moodleoverflow-action');
        if (!action) {
            return;
        }

        const post = button.closest('*[data-moodleoverflow-postid]');
        const postid = post.getAttribute('data-moodleoverflow-postid');
        if (action === 'approve') {
            if (await submitReview(button, `post/${postid}/approve`, null, 'post_was_approved')) {
                post.classList.remove('pendingreview');
            }
        } else if (action === 'reject') {
            await showTemplate(button, 'reject_post_form');
        } else if (action === 'reject-submit') {
            const reason = post.querySelector('textarea.reject-reason').value.trim();
            await submitReview(button, `post/${postid}/reject`, {reason}, 'post_was_rejected');
        } else if (action === 'reject-cancel') {
            await showTemplate(button, 'review_buttons');
        }
    };
}

/**
 * Sends the review decision and shows the result.
 *
 * @param {HTMLButtonElement} button
 * @param {string} path
 * @param {object|null} body
 * @param {string} messagekey
 * @returns {Promise<boolean>} Whether the request succeeded
 */
const submitReview = async(button, path, body, messagekey) => {
    const reviewRow = button.closest('.reviewrow');
    button.disabled = true;
    try {
        const {nexturl} = await request('POST', path, body);
        const next = nexturl
            ? `<a href="${nexturl}">${await getString('jump_to_next_post_needing_review', 'mod_moodleoverflow')}</a>`
            : await getString('there_are_no_posts_needing_review', 'mod_moodleoverflow');
        reviewRow.innerHTML = `${await getString(messagekey, 'mod_moodleoverflow')} ${next}`;
        return true;
    } catch (error) {
        button.disabled = false;
        Notification.exception(error);
        return false;
    }
};

/**
 * Replaces the content of the review row with a template.
 *
 * @param {HTMLElement} button
 * @param {string} name The name of the template
 */
const showTemplate = async(button, name) => {
    const reviewRow = button.closest('.reviewrow');
    reviewRow.innerHTML = await Templates.render(`mod_moodleoverflow/pages/discussion/${name}`, {});
};
