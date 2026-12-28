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
 * Form to choose view
 *
 * @package    block_page_module
 * @author Mark Nielsen, Valery Fremaux
 * @copyright       2016 onwards Valery Fremaux (valery.fremaux@gmail.com)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_page_module\form;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir.'/formslib.php');

use moodleform;
use stdClass;

/**
 * Form class.
 */
class chooseview_form extends moodleform {
    /**
     * Standard definition
     */
    public function definition() {
        global $PAGE, $COURSE, $CFG;

        $mform = $this->_form;

        $theblock = $this->_customdata['theblock'];
        $renderer = $PAGE->get_renderer('format_page');

        $result = block_page_module_init($theblock->config->cmid);

        if ($result !== false && is_array($result)) {
            // Get all of the variables out.
            [
                $theblock->cm,
                 $theblock->module,
                 $theblock->moduleinstance,
                 $theblock->course,
                 $theblock->coursepage,
                 $theblock->baseurl,
            ] = $result;
        }

        $views = $theblock->get_views();

        foreach ($views as $view => $viewname) {
            $mform->addElement('radio', 'chooseview', '', $viewname, $view);

            if ($view == 'default') {
                $coursemodinfo = get_fast_modinfo($COURSE);
                $cm = $coursemodinfo->cms[$theblock->config->cmid];
                $viewcontent = '<div class="block-page-module-view section">'.$renderer->print_cm($COURSE, $cm, []).'</div>';
                $viewcontent = preg_replace('/<form[^>]*>/', '', $viewcontent);
                $viewcontent = preg_replace('/<input type="hidden"[^>]*>/', '', $viewcontent);
                $viewcontent = preg_replace('/<input name="id[^>]*>/', '', $viewcontent);
                $viewcontent = preg_replace('/<input name="sesskey[^>]*>/', '', $viewcontent);
                $viewcontent = preg_replace('/<input name="action[^>]*>/', '', $viewcontent);
                $viewcontent = preg_replace('/<\/form>/', '', $viewcontent);
            } else {
                $viewfile = str_replace('/', '_', $view);

                if (file_exists($CFG->dirroot.'/course/format/page/plugins/'.$viewfile.'.php')) {
                    include_once($CFG->dirroot.'/course/format/page/plugins/'.$viewfile.'.php');
                    $modname = $viewfile;
                    $viewname = '';
                } else {
                    [$modname, $viewname] = explode('/', $view);
                    if ($viewname != 'default') {
                        $viewname = '_'.$viewname;
                    } else {
                        $viewname = '';
                    }
                    include_once($CFG->dirroot.'/mod/'.$modname.'/pageitem'.$viewname.'.php');
                }
                $fakeblock = clone($theblock);
                $fakeblock->content = new stdClass();
                $func = $modname.$viewname.'_set_instance';
                $func($fakeblock);
                if (empty($fakeblock->content->text)) {
                    $emptystr = get_string('emptyview', 'block_page_module');
                    $fakeblock->content->text = '<div class="block-page-module-emptyview">'.$emptystr.'</div>';
                }
                $viewcontent = '<div class="block-page-module-view section">'.$fakeblock->content->text.'</div>';
                $viewcontent = preg_replace('/<form[^>]*>/', '', $viewcontent);
                $viewcontent = preg_replace('/<input type="hidden"[^>]*>/', '', $viewcontent);
                $viewcontent = preg_replace('/<input name="id[^>]*>/', '', $viewcontent);
                $viewcontent = preg_replace('/<input name="sesskey[^>]*>/', '', $viewcontent);
                $viewcontent = preg_replace('/<input name="action[^>]*>/', '', $viewcontent);
                $viewcontent = preg_replace('/<\/form>/', '', $viewcontent);
            }

            $mform->addElement('static', 'view_'.$view, $viewname, $viewcontent);
        }

        $this->add_action_buttons();
    }
}
