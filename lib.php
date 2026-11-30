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
 * Page module block external library
 *
 * @package   block_page_module
 * @author    Mark Nielsen, Valery Fremaux (valery.fremaux@gmail.com)
 * @copyright       2016 onwards Valery Fremaux (valery.fremaux@gmail.com)
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL
 */

defined('MOODLE_INTERNAL') || die();

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

// Errors should be always traced when trace is on.
define('BLOCK_PAGE_MODULE_TRACE_ERRORS', 1);
// Notices are important notices in normal execution.
define('BLOCK_PAGE_MODULE_TRACE_NOTICE', 3);
// Debug are debug time notices that should be burried in debug_fine level when debug is ok.
define('BLOCK_PAGE_MODULE_TRACE_DEBUG', 5);
// Data level is when requiring to see data structures content.
define('BLOCK_PAGE_MODULE_TRACE_DATA', 8);
// Debug fine are control points we want to keep when code is refactored and debug needs to be reactivated.
define('BLOCK_PAGE_MODULE_TRACE_DEBUG_FINE', 10);

use format_page\course_page;

/*
 * Our global cache variable
 */
global $pagemodulecache;

/**
 * External function for retrieving module data.
 *
 * Using external method so we can cache results
 * to improve performance for all page_module
 * instances.
 *
 * @param int $cmid Course Module ID
 * @return array
 * phpcs:disable moodle.Commenting.ValidTags.Invalid
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 */
function block_page_module_init($cmid) {
    global $COURSE, $CFG, $pagemodulecache, $DB;

    static $page = false;
    $baseurl = '';

    if (!$page) {
        if (!$page = course_page::get_current_page()) {
            $page = new stdClass();
            $page->id = 0;
        }

        // Then build our cache.
        if (!empty($page->id)) {
            // Since we know what page will be printed, lets get all of our records in bulk and cache the results.
            $sql = "
                SELECT
                    c.*
                FROM
                    {course_modules} c,
                    {format_page} p,
                    {format_page_items} i
                WHERE
                    i.cmid = c.id AND
                    p.id = i.pageid AND
                    p.id = ?
            ";

            if ($cms = $DB->get_records_sql($sql, [$page->id])) {
                // Save for later.
                $pagemodulecache['cms'] = $cms;

                if ($modules = $DB->get_records('modules')) {
                    // Save for later.
                    $pagemodulecache['modules'] = $modules;

                    $mods = [];
                    foreach ($cms as $cm) {
                        $mods[$modules[$cm->module]->name][] = $cm->instance;
                    }
                    $instances = [];
                    foreach ($mods as $modname => $instanceids) {
                        if ($records = $DB->get_records_list($modname, 'id', $instanceids)) {
                            $instances[$modname] = $records;
                        }
                    }
                    // Save for later.
                    $pagemodulecache['instances'] = $instances;
                }
            }
        } else {
            // OK, we cannot do anything cool, make sure we dont break rest of the script.
            $pagemodulecache = ['cms' => [], 'modules' => [], 'instances' => []];
        }
    }

    if ($COURSE->id == SITEID) {
        $baseurl = new moodle_url('/index.php', ['id' => $COURSE->id, 'page' => $page->id]);
    } else {
        $baseurl = new moodle_url('/course/view.php', ['id' => $COURSE->id, 'page' => $page->id]);
    }

    if (!$cm = block_page_module_get_cm($cmid, $page->id)) {
        return false;
    }
    if (!$module = block_page_module_get_module($cm->module)) {
        return false;
    }
    if (!$moduleinstance = block_page_module_get_instance($module->name, $cm->instance)) {
        return false;
    }

    return [$cm, $module, $moduleinstance, $COURSE, $page, $baseurl];
}

/**
 * Get the Course Module Record
 *
 * @param int $cmid Course Module ID
 * @return mixed
 **/
function block_page_module_get_cm($cmid) {
    global $pagemodulecache, $DB;

    $cms = &$pagemodulecache['cms'];

    if (empty($cms[$cmid])) {
        if (!$cm = $DB->get_record('course_modules', ['id' => $cmid])) {
            return false;
        }
        $cms[$cm->id] = $cm;
    }

    return $cms[$cmid];
}

/**
 * Get the Module Record
 *
 * @param int $moduleid Module ID
 * @return mixed
 **/
function block_page_module_get_module($moduleid) {
    global $pagemodulecache, $DB;

    $modules = &$pagemodulecache['modules'];

    if (empty($modules[$moduleid])) {
        if (!$module = $DB->get_record('modules', ['id' => $moduleid])) {
            return false;
        }
        $modules[$module->id] = $module;
    }

    return $modules[$moduleid];
}

/**
 * Get the Module Instance Record
 *
 * @param string $name Module name
 * @param int $id instance ID
 * @return mixed
 **/
function block_page_module_get_instance($name, $id) {
    global $pagemodulecache, $DB;

    $instances = &$pagemodulecache['instances'];

    if (empty($instances[$name]) || empty($instances[$name][$id])) {
        if (!$moduleinstance = $DB->get_record($name, ['id' => $id])) {
            return false;
        }
        $instances[$name][$id] = $moduleinstance;
    }

    return $instances[$name][$id];
}

/**
 * Call a page item hook.
 *
 * Locations where the hook can be located:
 *    mod/modname/pageitem.php
 *    mod/modname/pageitem{$view}.php // View alternative.
 *    course/format/page/plugins/pageitem.modname.php
 *    course/format/page/plugins/pageitem{$view}.modname.php // View alternative.
 *
 * If above fail, will call default method in course/format/page/plugins/pageitem.php
 *
 * @param string $moduleview Module view to route to. Views are alternate ways of displaying the module.
 * @param string $method Function that will be called (A prefix will be added)
 * @param mixed $args This will be passed to the hook function, as an array containing the block reference.
 * @return mixed
 */
function block_page_module_hook($moduleview, $method, $args = []) {
    global $CFG;

    $result = false;

    if (!is_array($args)) {
        $args = [$args];
    }

    /*
     * Moduleview can be a simple modulename, routing to default view.
     * Default view is a pageitem_default.php file residing in the view locations.
     */
    if (strpos($moduleview, '/') === false) {
        $module = $moduleview;
        $view = '';
    } else {
        list($module, $view) = explode('/', $moduleview);
    }

    if ($view != 'default' && !empty($view)) {
        $view = '_'.$view;
    } else {
        $view = '';
    }

    /*
     * Path and function mappings.
     * Will usually search first in plugin install directory, then try to
     * get a default format_page implementation in page format (f.e. for moodle core modules
     * that do not know anything about paged format).
     */
    $paths = [
        $CFG->dirroot."/mod/{$module}/pageitem{$view}.php" => "{$module}{$view}_$method",
        $CFG->dirroot."/course/format/page/plugins/{$module}{$view}.php" => "{$module}{$view}_$method",
    ];

    foreach ($paths as $path => $function) {
        if (file_exists($path)) {
            /*
             * A faulty hook (missing class, partial deployment, broken module...) must not take down
             * the whole course page. The block falls back to the standard module rendering.
             */
            try {
                require_once($path);
                if (is_callable($function)) {
                    $result = call_user_func_array($function, $args);
                    break;
                }
            } catch (\Throwable $t) {
                $msg = "Page item hook $function failed in $path : ".$t->getMessage().' at '.$t->getFile().':'.$t->getLine();
                debugging($msg, DEBUG_DEVELOPER);
                block_page_module_debug_trace($msg, BLOCK_PAGE_MODULE_TRACE_ERRORS);
                $result = false;
                break;
            }
        }
    }

    return $result;
}

/**
 * This function allows the tool_dbcleaner to register integrity checks
 */
function block_page_module_dbcleaner_add_keys() {
    $keys = [
        [
            'block_page_module_access',
            'cmid',
            'format_page_items',
            'id',
            '',
        ],
        [
            'block_page_module_access',
            'userid',
            'user',
            'id',
            '',
        ],
    ];

    return $keys;
}

/**
 * A wrapper to APL debug. Do not use trace constants here because they may be not installed.
 * @param string $msg
 * @param int $level
 * @param string $label
 * @param int $backtracelevel
 */
function block_page_module_debug_trace($msg, $level = BLOCK_PAGE_MODULE_TRACE_NOTICE, $label = '', $backtracelevel = 1) {
    if (function_exists('debug_trace')) {
        debug_trace($msg, $level, $label, $backtracelevel + 1);
    }
}
