This module is NOT for direct use. 
It is part of the Page Course Format implementation.

Increment X.X.0004 (2025120100)
===================================
block_page_module: do not request the format_page renderer outside a format_page course page (fixes noformatpagecourse exception on site-level and report pages)

Increment X.X.0005 (2025120100)
===================================
Fix php8.3 compatibility related to undeclared class attributes.

Increment X.X.0006 (2025120100)
===================================
block_page_module: do not rebuild the course cache at each view for course modules that do not belong to the course or do not exist anymore (rebuild at most once per request, and only for a cm of the current course). Ignore page references pointing to pages of another course.

Increment X.X.0007 (2025120100)
===================================
A faulty page item hook (mod/<name>/pageitem.php or format_page plugin) can no more break the whole course page : any error thrown by the hook is logged and the block falls back to the standard module rendering.

Increment X.X.0008 (2025120100)
===================================
Fix "Cannot access protected property block_page_module::$cm" : the context attributes (cm, module, moduleinstance, course, coursepage, baseurl, modinfo, coursemodinfo, completioninfo) were made protected by the php8.3 compatibility fix of X.X.0005, but they are read by the pageitem hooks of the activity modules (customlabel, learningtimecheck, etc.) through the block reference. They are public again.

Increment X.X.0009 (2025120100)
===================================
A page module is only rendered on effective page format course pages (pagetype course-view-page with a format_page layout), never on annex pages (user/index.php, module pages, reports...) even if loaded there by a standard block manager. Saving the block configuration through the core edit form no more detaches the block from its page (subpagepattern restored, see format_page\block_scope). Requires format_page X.X.0030.

Increment X.X.0010 (2025120100)
===================================
Unpublished pages and low power roles : the current page may be missing (no visible page for the user), the protected page test no more fails on a null page. Calls the format_page memory guard so a runaway request ends with a readable call chain.

Increment X.X.0013 (2026113000)
===================================
Vanilla Moodle (no core patch) : the page section is only forced into the course module info (cm_info::$section, used to evaluate the availability in the page section) when the format_page core patch of lib/modinfolib.php is installed. Without it, core refused the change with a debugging message on every page module display (and failed the unit tests). Requires format_page X.X.0037 (format_page_core_patched()).

Increment X.X.0015 (2026113000)
Coding style: the PSR12 operator spacing rules are now disabled at the top of the PHP files, as string concatenations are
written without spaces. No functional change.

Increment X.X.0016 (2026113000)
===================================
Coding style: phpcs and phpmd fixes (docblocks, short arrays, language strings order, unused variables...). No
functional change.
