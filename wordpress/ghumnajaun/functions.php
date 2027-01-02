<?php

/**
 * Load the theme's features in dependency order.
 *
 * @package Ghumnajaun
 */

defined( 'ABSPATH' ) || exit;

require_once get_template_directory() . '/includes/link-repairs.php';
require_once get_template_directory() . '/includes/setup.php';
require_once get_template_directory() . '/includes/languages.php';
require_once get_template_directory() . '/includes/readiness.php';
require_once get_template_directory() . '/includes/fields.php';
require_once get_template_directory() . '/includes/content.php';
require_once get_template_directory() . '/includes/destination-sections.php';
require_once get_template_directory() . '/includes/content-formatting.php';
require_once get_template_directory() . '/includes/site-data.php';
require_once get_template_directory() . '/includes/templates.php';
require_once get_template_directory() . '/includes/faqs.php';
require_once get_template_directory() . '/includes/popularity.php';
require_once get_template_directory() . '/includes/internal-links.php';
require_once get_template_directory() . '/includes/blog.php';
require_once get_template_directory() . '/includes/blog-popularity.php';
require_once get_template_directory() . '/includes/performance.php';
require_once get_template_directory() . '/includes/seo.php';
require_once get_template_directory() . '/includes/contact.php';
require_once get_template_directory() . '/includes/destination-update.php';
require_once get_template_directory() . '/includes/updates.php';
require_once get_template_directory() . '/includes/travel-tags.php';
require_once get_template_directory() . '/includes/facebook-sharing.php';
require_once get_template_directory() . '/includes/destination-feedback.php';
require_once get_template_directory() . '/includes/businesses.php';
require_once get_template_directory() . '/includes/business-requests.php';
