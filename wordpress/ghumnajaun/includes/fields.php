<?php

/**
 * ACF field groups for guides, translations and site settings.
 *
 * @package Ghumnajaun
 */

defined( 'ABSPATH' ) || exit;
add_action( 'acf/init', function () {
	acf_add_options_page( array(

		'page_title' => 'Ghumna Jaun settings',

		'menu_title' => 'Site settings',

		'menu_slug' => 'gj-settings',

		'capability' => 'edit_theme_options',

		'redirect' => false

	) );
	$field = function ( $name, $label, $type = 'text', $extra = array() ) {
		return array_merge( array( 'key' => 'field_gj_' . $name, 'name' => $name, 'label' => $label, 'type' => $type ), $extra );
	};
	$row = function ( $name, $label, $subs ) use ( $field ) {
		return $field( $name, $label, 'repeater', array( 'layout' => 'block', 'button_label' => 'Add item', 'sub_fields' => $subs ) );
	};
	$fields = array(

		$field( 'section_overview', 'Overview and hero', 'accordion', array( 'open' => 1, 'multi_expand' => 0 ) ),

		$field( 'card_label', 'Card subtitle' ),

		$field( 'address', 'Address' ),

		$field( 'latitude', 'Latitude', 'number', array( 'step' => 'any' ) ),

		$field( 'longitude', 'Longitude', 'number', array( 'step' => 'any' ) ),

		$field( 'guide_location', 'Guide location label' ),

		$field( 'hero_slides', 'Hero banner slides', 'repeater', array(
			'layout' => 'block', 'button_label' => 'Add hero slide', 'collapsed' => 'field_gj_hero_slide_caption',
			'instructions' => 'Add images and short captions in the order they should rotate. Leave empty to keep the existing hero image or gallery.',
			'sub_fields' => array(
				$field( 'hero_slide_image', 'Image', 'image', array( 'return_format' => 'id', 'required' => 1 ) ),
				$field( 'hero_slide_caption', 'Caption', 'text', array( 'instructions' => 'Optional short caption displayed with this image.' ) ),
			),
		) ),

		$field( 'hero_image', 'Hero banner image', 'image', array( 'return_format' => 'id', 'instructions' => 'Optional fallback when Hero banner slides is empty. Leave both empty to use the destination gallery slider.' ) ),

		$row( 'facts', 'Visit facts', array(

			$field( 'fact_label', 'Label' ),

			$field( 'fact_value', 'Value (include units)' ),

			$field( 'fact_note', 'Note' ),

			$field( 'fact_note_url', 'Note link', 'url' )

		) ),

		$field( 'section_visitor_information', 'Quick Visitor Information', 'accordion', array( 'open' => 0, 'multi_expand' => 0 ) ),

		$field( 'quick_info_heading', 'Visitor information heading', 'text', array( 'placeholder' => 'Quick Visitor Information', 'instructions' => 'Optional. Leave empty to use Quick Visitor Information.' ) ),

		$row( 'quick_info', 'Visitor information rows', array(
			$field( 'quick_info_label', 'Visitor information label', 'text', array( 'required' => 1 ) ),
			$field( 'quick_info_value', 'Details (include units)', 'text', array( 'required' => 1 ) ),
		) ),

		$field( 'quick_info_note', 'Visitor information note', 'textarea', array( 'rows' => 2 ) ),

		$field( 'section_important_notice', 'Important Notice / Caution', 'accordion', array( 'open' => 0, 'multi_expand' => 0 ) ),

		$field( 'important_notice_heading', 'Notice heading', 'text', array( 'placeholder' => 'Important Notice', 'instructions' => 'Optional. Leave empty to use Important Notice.' ) ),

		$field( 'important_notice_content', 'Notice content', 'wysiwyg', array( 'tabs' => 'all', 'toolbar' => 'full', 'media_upload' => 1, 'instructions' => 'Add important restrictions, closures or cautions for this destination. A highlighted notice appears above About this destination when content is entered. Leave empty to hide it.' ) ),

		$field( 'section_about', 'About this destination', 'accordion', array( 'open' => 0, 'multi_expand' => 0 ) ),

		$field( 'about_heading', 'About section heading', 'text', array( 'instructions' => 'Enter a heading for this destination. Leave empty to use the standard section label.', 'placeholder' => 'About this destination' ) ),

		$field( 'destination_description', 'About this destination', 'wysiwyg' ),

		$field( 'section_activities', 'Places to visit', 'accordion', array( 'open' => 0, 'multi_expand' => 0 ) ),

		$field( 'things_heading', 'Places to visit heading', 'text', array( 'instructions' => 'Enter a heading for this destination. Leave empty to use the standard section label.', 'placeholder' => 'Places to visit' ) ),

		$row( 'stops', 'Places to visit', array(

			$field( 'stop_title', 'Title' ),

			$field( 'stop_description', 'Description', 'textarea' ),

			$field( 'stop_image', 'Photo', 'image', array( 'return_format' => 'id' ) ),

			$field( 'stop_map', 'Map query' ),

			$field( 'stop_destination', 'Linked destination', 'post_object', array( 'post_type' => array( 'destination' ), 'return_format' => 'id' ) )

		) ),

		$field( 'feature_image', 'Guide feature photo', 'image', array( 'return_format' => 'id' ) ),

		$field( 'feature_caption', 'Feature photo caption' ),

		$row( 'guide_links', 'Guide references', array( $field( 'guide_link_label', 'Link label' ), $field( 'guide_link_url', 'URL', 'url' ) ) ),

		$field( 'section_best_time', 'Best Time to Visit', 'accordion', array( 'open' => 0, 'multi_expand' => 0 ) ),

		$field( 'best_time_heading', 'Best time section heading', 'text', array( 'placeholder' => 'Best Time to Visit', 'instructions' => 'Optional. Enter a destination-specific heading, or leave empty to use Best Time to Visit. The page title is not added automatically.' ) ),

		$field( 'best_time_content', 'Best time to visit content', 'wysiwyg', array( 'tabs' => 'all', 'toolbar' => 'full', 'media_upload' => 1, 'instructions' => 'Add the best seasons, time of day or festival timing. This section appears after Things to do when content is entered.' ) ),

		$field( 'section_travel_tips', 'Visitor Information and Travel Tips', 'accordion', array( 'open' => 0, 'multi_expand' => 0 ) ),

		$field( 'travel_tips_heading', 'Visitor information and travel tips heading', 'text', array( 'placeholder' => 'Visitor Information and Travel Tips', 'instructions' => 'Optional. Leave empty to use Visitor Information and Travel Tips.' ) ),

		$field( 'travel_tips_content', 'Visitor information and travel tips content', 'wysiwyg', array( 'tabs' => 'all', 'toolbar' => 'full', 'media_upload' => 1, 'instructions' => 'Add practical visitor information and travel tips. This section appears after Best Time to Visit when content is entered.' ) ),

		$field( 'section_text_activities', 'Things to do', 'accordion', array( 'open' => 0, 'multi_expand' => 0 ) ),

		$field( 'activities_heading', 'Things to do section heading', 'text', array( 'placeholder' => 'Things to do', 'instructions' => 'Optional section immediately before History. Empty sections stay hidden.' ) ),

		$field( 'activities_intro', 'Things to do introduction', 'wysiwyg', array( 'tabs' => 'all', 'toolbar' => 'full', 'media_upload' => 1 ) ),

		$row( 'activities', 'Things to do', array(
			$field( 'activity_title', 'Activity title', 'text', array( 'required' => 1 ) ),
			$field( 'activity_description', 'Description', 'wysiwyg', array( 'tabs' => 'all', 'toolbar' => 'full', 'media_upload' => 1, 'required' => 1, 'instructions' => 'Use Add Media to insert images directly within the description.' ) ),
		) ),

		$field( 'section_history', 'History', 'accordion', array( 'open' => 0, 'multi_expand' => 0 ) ),

		$field( 'history_heading', 'History section heading', 'text', array( 'instructions' => 'Enter a heading for this destination. Leave empty to use the standard section label.', 'placeholder' => 'History' ) ),

		$field( 'history', 'History', 'wysiwyg' ),

		$field( 'history_source_title', 'History source name' ),

		$field( 'history_source_url', 'History source URL', 'url' ),

		$field( 'section_video', 'Video', 'accordion', array( 'open' => 0, 'multi_expand' => 0 ) ),

		$field( 'video_title', 'Video heading' ),

		$field( 'video_intro', 'Video introduction', 'textarea' ),

		$field( 'video_url', 'Video URL', 'url' ),

		$field( 'section_gallery', 'Photo gallery', 'accordion', array( 'open' => 0, 'multi_expand' => 0 ) ),

		$field( 'gallery_heading', 'Photo gallery heading', 'text', array( 'instructions' => 'Enter a heading for this destination. Leave empty to use the standard section label.', 'placeholder' => 'Photo gallery' ) ),

		$field( 'gallery', 'Photo gallery', 'gallery', array( 'return_format' => 'id' ) ),

		$field( 'section_visit', 'Plan your visit', 'accordion', array( 'open' => 0, 'multi_expand' => 0 ) ),

		$field( 'visit_heading', 'Visit planning heading', 'text', array( 'instructions' => 'Enter a heading for this destination. Leave empty to use the standard section label.', 'placeholder' => 'Plan your visit' ) ),

		$field( 'visit_notes', 'Plan your visit', 'wysiwyg' ),

		$field( 'facilities', 'Facilities and accessibility', 'wysiwyg', array( 'tabs' => 'all', 'toolbar' => 'full', 'media_upload' => 1 ) ),

		$field( 'section_transport', 'Getting there', 'accordion', array( 'open' => 0, 'multi_expand' => 0 ) ),

		$field( 'transport_heading', 'Getting there heading', 'text', array( 'instructions' => 'Enter a heading for this destination. Leave empty to use the standard section label.', 'placeholder' => 'Getting there' ) ),

		$field( 'transport_intro', 'Getting there introduction', 'wysiwyg', array( 'tabs' => 'all', 'toolbar' => 'full', 'media_upload' => 1, 'instructions' => 'Optional introduction displayed above the travel options.' ) ),

		$field( 'transport_first', 'First travel option', 'select', array( 'choices' => array( 'bus' => 'By bus', 'car' => 'By car or taxi', 'motorcycle' => 'By motorcycle' ), 'default_value' => 'bus', 'instructions' => 'Choose which travel option appears first. Existing guides keep their saved order.' ) ),

		$field( 'bus_heading', 'By bus heading', 'text', array( 'placeholder' => 'By bus', 'instructions' => 'Optional heading override for this destination.' ) ),

		$field( 'bus', 'By bus', 'wysiwyg', array( 'tabs' => 'all', 'toolbar' => 'full', 'media_upload' => 1 ) ),

		$field( 'car_heading', 'By car heading', 'text', array( 'placeholder' => 'By car', 'instructions' => 'Optional heading override for this destination.' ) ),

		$field( 'car', 'By car or taxi', 'wysiwyg', array( 'tabs' => 'all', 'toolbar' => 'full', 'media_upload' => 1 ) ),

		$field( 'motorcycle_heading', 'By motorcycle heading', 'text', array( 'placeholder' => 'By motorcycle', 'instructions' => 'Optional heading override for this destination.' ) ),

		$field( 'motorcycle', 'By motorcycle', 'wysiwyg', array( 'tabs' => 'all', 'toolbar' => 'full', 'media_upload' => 1, 'instructions' => 'Optional motorcycle directions. Leave empty to hide this travel option.' ) ),

		$field( 'transport_tips_heading', 'Travel tips heading', 'text', array( 'placeholder' => 'Travel tips', 'instructions' => 'Optional heading override for the Getting there travel tips.' ) ),

		$field( 'transport_tips', 'Travel tips', 'wysiwyg', array( 'tabs' => 'all', 'toolbar' => 'full', 'media_upload' => 1, 'instructions' => 'Optional travel advice displayed above the nearby petrol pump and EV charging links. Leave empty to hide.' ) ),

		$field( 'bus_source_label', 'Bus reference label' ),

		$field( 'bus_source_url', 'Bus reference URL', 'url' ),

		$field( 'transport_pin_label', 'Transport stop label' ),

		$field( 'transport_pin_query', 'Transport stop map query' ),

		$field( 'section_dining', 'Eat and stay', 'accordion', array( 'open' => 0, 'multi_expand' => 0 ) ),

		$field( 'eat_stay_heading', 'Food and accommodation heading', 'text', array( 'instructions' => 'Enter a heading for this destination. Leave empty to use the standard section label.', 'placeholder' => 'Eat & stay' ) ),

		$field( 'meal_note', 'Eat and stay introduction', 'textarea' ),

		$row( 'dining_stays', 'Eat and stay', array(

			$field( 'venue_kind', 'Kind', 'select', array( 'choices' => array( 'meal' => 'Food stop', 'stay' => 'Accommodation' ), 'default_value' => 'meal' ) ),

			$field( 'venue_stage', 'When to visit' ),

			$field( 'venue_title', 'Name' ),

			$field( 'venue_description', 'Details', 'textarea' ),

			$field( 'venue_url', 'Website', 'url' ),

			$row( 'venue_links', 'Links', array( $field( 'venue_link_label', 'Link label' ), $field( 'venue_link_url', 'URL', 'url' ) ) )

		) ),

		$field( 'section_day_plan', 'Day plan and nearby stops', 'accordion', array( 'open' => 0, 'multi_expand' => 0 ) ),

		$field( 'day_plan_heading', 'Day plan heading', 'text', array( 'instructions' => 'Enter a heading for this destination. Leave empty to use the standard section label.', 'placeholder' => 'Make a day of it' ) ),

		$row( 'day_plan', 'Day plan', array(

			$field( 'stage_title', 'Stage' ),

			$field( 'stage_description', 'Description', 'textarea' ),

			$field( 'stage_link_label', 'Linked text' ),

			$field( 'stage_link_url', 'Link destination' )

		) ),

		$field( 'nearby_note', 'Nearby stops note', 'textarea' ),

		$row( 'nearby_stops', 'Nearby stops', array(
			$field( 'nearby_label', 'Name' ),
			$field( 'nearby_image', 'Photo', 'image', array( 'return_format' => 'id', 'instructions' => 'Optional. Leave empty to use the linked destination’s featured image.' ) ),
			$field( 'nearby_description', 'Description', 'textarea', array( 'rows' => 3, 'instructions' => 'Optional. Leave empty to use a short excerpt from the linked destination.' ) ),
			$field( 'nearby_url', 'Map or guide URL', 'url' ),
		) ),

		$field( 'section_faq', 'Frequently asked questions', 'accordion', array( 'open' => 0, 'multi_expand' => 0 ) ),

		$field( 'faq_heading', 'FAQ section heading', 'text', array( 'instructions' => 'Optional. Leave empty to show Frequently asked questions.', 'placeholder' => 'Frequently asked questions' ) ),

		$row( 'faqs', 'Destination FAQs', array(
			$field( 'faq_question', 'Question', 'text', array( 'required' => 1 ) ),
			$field( 'faq_answer', 'Answer', 'wysiwyg', array( 'required' => 1, 'toolbar' => 'basic', 'media_upload' => 0 ) ),
		) ),

		$field( 'section_sources', 'Sources and verification', 'accordion', array( 'open' => 0, 'multi_expand' => 0 ) ),

		$row( 'sources', 'Sources', array( $field( 'source_title', 'Source name' ), $field( 'source_url', 'URL', 'url' ) ) ),

		$field( 'verification_date', 'Last verified', 'date_picker', array( 'return_format' => 'Y-m-d' ) ),

		$field( 'section_related', 'Related destinations', 'accordion', array( 'open' => 0, 'multi_expand' => 0 ) ),

		$field( 'related_heading', 'Related destinations heading', 'text', array( 'instructions' => 'Enter a heading for this destination. Leave empty to use the standard section label.', 'placeholder' => 'Related destinations' ) ),

		$field( 'related', 'Related destinations', 'relationship', array( 'post_type' => array( 'destination' ), 'return_format' => 'id' ) ),

		$field( 'sections_end', '', 'accordion', array( 'endpoint' => 1 ) ),

	);
	gj_add_field_group( array(

		'key' => 'group_gj_guide',

		'title' => 'Destination guide',

		'fields' => $fields,

		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'destination' ) ) ),

		'show_in_rest' => true

	) );
	gj_add_field_group( array(

		'key' => 'group_gj_city',

		'title' => 'City card destinations',

		'fields' => array(

			$field( 'city_sights', 'Destinations shown in this city', 'relationship', array( 'post_type' => array( 'destination' ), 'return_format' => 'id' ) )

		),

		'location' => array( array( array( 'param' => 'taxonomy', 'operator' => '==', 'value' => 'place_city' ) ) )

	) );
	gj_add_field_group( array(

		'key' => 'group_gj_options',

		'title' => 'Branding and homepage',

		'fields' => array(

			$field( 'site_logo', 'Light mode logo', 'image', array( 'return_format' => 'id', 'instructions' => 'Also used as the WordPress Customizer Site Logo.' ) ),

			$field( 'site_logo_dark', 'Dark mode logo', 'image', array( 'return_format' => 'id', 'instructions' => 'Used in the header and footer when dark mode is active.' ) ),

			$field( 'home_eyebrow', 'Homepage eyebrow' ),

			$field( 'home_title', 'Homepage headline' ),

			$field( 'home_intro', 'Homepage introduction', 'textarea' ),

			$field( 'home_cities', 'Homepage cities', 'taxonomy', array( 'taxonomy' => 'place_city', 'field_type' => 'multi_select', 'return_format' => 'id', 'multiple' => 1 ) ),

			$field( 'home_banners', 'Homepage banner destinations', 'relationship', array( 'post_type' => array( 'destination' ), 'return_format' => 'id' ) ),

			$field( 'home_cover', 'Homepage cover', 'image', array( 'return_format' => 'id' ) ),

			$field( 'seo_default_image', 'Default social sharing image', 'image', array( 'return_format' => 'id', 'instructions' => 'Used when a page has no sharing or featured image. Prefer a 1200 × 630 image.' ) ),

			$field( 'featured_destinations', 'Featured destinations', 'relationship', array( 'post_type' => array( 'destination' ), 'return_format' => 'id' ) ),

			$field( 'contact_recipient', 'Contact recipient', 'email' ),

			$field( 'social_youtube', 'YouTube URL', 'url' ),

			$field( 'social_tiktok', 'TikTok URL', 'url' ),

			$field( 'social_instagram', 'Instagram URL', 'url' ),

			$field( 'social_facebook', 'Facebook URL', 'url' ),

			$field( 'facebook_auto_share', 'Automatically share new English posts and destinations', 'true_false', array( 'default_value' => 0, 'ui' => 1, 'instructions' => 'Requires a Page ID and GJ_FACEBOOK_PAGE_TOKEN in wp-config.php. Existing posts, updates and Nepali translations are not auto-shared.' ) ),

			$field( 'facebook_page_id', 'Facebook Page ID', 'text', array( 'instructions' => 'Numeric ID of the Ghumna Jaun Facebook Page (not the page URL).' ) ),

			$field( 'facebook_graph_version', 'Facebook Graph API version', 'text', array( 'default_value' => 'v24.0', 'instructions' => 'Set to a supported API version for your Meta app, e.g. v24.0.' ) ),

			$field( 'explore_seo_title', 'Explore SEO title' ),

			$field( 'explore_seo_description', 'Explore meta description' ),

		),

		'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'gj-settings' ) ) )

	) );
	gj_add_field_group( array(

		'key' => 'group_gj_article_links',

		'title' => 'Internal links',

		'fields' => array(

			$field( 'linked_destinations', 'Destinations in this article', 'relationship', array(

				'post_type' => array( 'destination' ),

				'post_status' => array( 'publish' ),

				'return_format' => 'id',

				'instructions' => 'Choose additional relevant destination guides. Links already in the article are detected automatically. Linked translations are used on each language version.'

			) )

		),

		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ) )

	) );
	// Unlike destination guide bundles, each linked blog post owns its own FAQs.
	acf_add_local_field_group( array(
		'key' => 'group_gj_blog_faq',
		'title' => 'Frequently asked questions',
		'fields' => array(
			$field( 'blog_faq_heading', 'FAQ section heading', 'text', array( 'placeholder' => 'Frequently asked questions', 'instructions' => 'Optional. Edit this heading in the language of this article.' ) ),
			$row( 'blog_faqs', 'Article FAQs', array(
				$field( 'blog_faq_question', 'Question', 'text', array( 'required' => 1 ) ),
				$field( 'blog_faq_answer', 'Answer', 'wysiwyg', array( 'required' => 1, 'toolbar' => 'basic', 'media_upload' => 0 ) ),
			) ),
		),
		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ) ),
		'show_in_rest' => true,
	) );
	gj_add_field_group( array(

		'key' => 'group_gj_credits',

		'title' => 'Photo attribution',

		'fields' => array(

			$field( 'photo_author', 'Photographer / author' ),

			$field( 'photo_source', 'Source URL', 'url' ),

			$field( 'photo_license', 'License' )

		),

		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'attachment' ) ) )

	) );
	gj_add_field_group( array(

		'key' => 'group_gj_seo',

		'title' => 'Search appearance',

		'fields' => array(

			$field( 'seo_title', 'SEO title' ),

			$field( 'seo_description', 'Meta description', 'textarea', array( 'rows' => 2 ) ),

			$field( 'seo_image', 'Social sharing image', 'image', array( 'return_format' => 'id', 'instructions' => 'Optional. Falls back to the featured image, guide photo, then site default.' ) ),

			$field( 'seo_noindex', 'Hide from search engines', 'true_false' )

		),

		'location' => array(

			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'destination' ) ),

			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'page' ) ),

			array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) )

		)

	) );
} );

add_action( 'admin_head', function () {
	if ( ( $_GET['page'] ?? '' ) !== 'gj-settings' ) {
		return;
	}

	echo '<style>.acf-field[data-name="site_logo_dark"] .acf-image-uploader .image-wrap{background:#172720;padding:12px;border-radius:6px}.acf-field[data-name="site_logo_dark"] .acf-image-uploader img{display:block;background:transparent}</style>';
} );

// Extend only the destination visit-notes editors, not the main content editor.
add_action( 'acf/input/admin_enqueue_scripts', function () {
	$file = '/assets/visit-editor.js';
	wp_enqueue_script( 'gj-visit-editor', get_template_directory_uri() . $file, array( 'acf-input' ), hash_file( 'sha256', get_template_directory() . $file ), true );
} );
