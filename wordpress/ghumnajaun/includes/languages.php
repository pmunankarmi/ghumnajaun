<?php

/**
 * Language-aware links, labels and Polylang integration.
 *
 * @package Ghumnajaun
 */

/** Paired editorial fields share one bilingual bundle across linked translations. */
defined( 'ABSPATH' ) || exit;

function gj_is_nepali() {
	return function_exists( 'pll_current_language' ) && pll_current_language( 'slug' ) === 'ne';
}
function gj_language_switcher() {
	if ( ! function_exists( 'pll_the_languages' ) ) {
		return;
	}

	$links = '';

	foreach ( (array) pll_the_languages( array( 'raw' => 1, 'hide_if_empty' => 1 ) ) as $language ) {
		if ( ! empty( $language['current_lang'] ) || empty( $language['url'] ) ) {
			continue;
		}

		$links .= '<a href="' . esc_url( $language['url'] ) . '" lang="' . esc_attr( $language['slug'] ) . '" hreflang="' . esc_attr( $language['slug'] ) . '">' . esc_html( $language['name'] ) . '</a>';
	}

	if ( $links ) {
		echo '<nav class="language-switcher" aria-label="' . esc_attr( gj_is_nepali() ? 'भाषा बदल्नुहोस्' : 'Change language' ) . '">' . $links . '</nav>';
	}
}
function gj_canonical_title( $id ) {
	$english = function_exists( 'pll_get_post' ) ? pll_get_post( $id, 'en' ) : 0;

	return get_post_field( 'post_title', $english ?: $id );
}
function gj_canonical_term_name( $term ) {
	$english = function_exists( 'pll_get_term' ) ? pll_get_term( $term->term_id, 'en' ) : 0;
	$source = $english ? get_term( $english, $term->taxonomy ) : $term;

	return $source && ! is_wp_error( $source ) ? $source->name : $term->name;
}
function gj_canonical_terms( $id, $taxonomy ) {
	return array_map( function ( $term ) use ( $taxonomy ) {
		$english = function_exists( 'pll_get_term' ) ? pll_get_term( $term->term_id, 'en' ) : 0;
		$source = $english ? get_term( $english, $taxonomy ) : $term;

		return $source && ! is_wp_error( $source ) ? $source->name : $term->name;
	}, wp_get_post_terms( $id, $taxonomy ) );
}
function gj_home_url( $path = '/' ) {
	if ( gj_is_nepali() ) {
		return $path === '/' ? pll_home_url( 'ne' ) : trailingslashit( PLL()->links_model->home_url( 'ne' ) ) . ltrim( $path, '/' );
	}

	return home_url( $path );
}

add_filter( 'theme_mod_nav_menu_locations', function ( $locations ) {
	if ( is_admin() || ! function_exists( 'pll_current_language' ) ) {
		return $locations;
	}

	$language = pll_current_language( 'slug' );
	$menus = PLL()->options['nav_menus'][get_stylesheet()] ?? array();

	foreach ( array( 'primary', 'footer' ) as $location ) {
		if ( ! empty( $menus[$location][$language] ) ) {
			$locations[$location] = (int) $menus[$location][$language];
		}
	}

	return $locations;
}, 30 );
add_filter( 'option_blogname', fn ( $value ) => gj_is_nepali() ? 'घुम्न जाऔँ' : $value );
add_filter( 'option_blogdescription', fn ( $value ) => gj_is_nepali() ? gj_translate_label( $value ) : $value );
add_filter( 'the_content', function ( $content ) {
	if ( ! gj_is_nepali() || is_admin() ) {
		return $content;
	}

	return preg_replace_callback( '~href=("|\x27)(https?://[^"\x27]+)\1~', function ( $m ) {
		$url = html_entity_decode( $m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		if ( wp_parse_url( $url, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
			return $m[0];
		}

		$id = url_to_postid( $url );
		$target = $id ? pll_get_post( $id, 'ne' ) : 0;
		$destination = $target ? get_permalink( $target ) : '';

		// Archives do not resolve to a post ID, including the configured blog page.
		if ( ! $destination ) {
			foreach ( array( 'explore', 'blog' ) as $archive ) {
				if ( untrailingslashit( wp_parse_url( $url, PHP_URL_PATH ) ) === untrailingslashit( wp_parse_url( home_url( '/' . $archive . '/' ), PHP_URL_PATH ) ) ) {
					$destination = gj_home_url( '/' . $archive . '/' );
				}
			}
		}

		if ( ! $destination ) {
			return $m[0];
		}

		$query = wp_parse_url( $url, PHP_URL_QUERY );
		$fragment = wp_parse_url( $url, PHP_URL_FRAGMENT );

		return 'href=' . $m[1] . esc_url( $destination . ( $query ? '?' . $query : '' ) . ( $fragment ? '#' . $fragment : '' ) ) . $m[1];
	}, $content );
}, 15 );
/** Read the standard WordPress gettext catalog, including contextual paragraphs. */
function gj_ne_catalog( $context = '' ) {
	static $catalog;

	if ( $catalog === null ) {
		$catalog = array();
		$translations = new MO();

		if ( $translations->import_from_file( get_template_directory() . '/languages/ne_NP.mo' ) ) {
			foreach ( $translations->entries as $entry ) {
				$catalog[$entry->context ?: ''][$entry->singular] = $entry->translations[0] ?? $entry->singular;
			}
		}
	}

	return $catalog[$context] ?? array();
}
function gj_ne_dictionary() {
	return gj_ne_catalog();
}
function gj_translate_label( $text ) {
	$dictionary = gj_ne_dictionary();
	$key = trim( html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	$translated = $dictionary[$key] ?? null;

	if ( $translated === null && str_contains( $key, ' · ' ) ) {
		$translated = implode( ' · ', array_map( fn ( $part ) => $dictionary[$part] ?? $part, explode( ' · ', $key ) ) );
	}

	if ( $translated === null && preg_match( '/^(\d+) (places to see|place to see|places|place)$/', $key, $m ) ) {
		$translated = str_contains( $m[2], 'to see' ) ? 'हेर्न मिल्ने ' . $m[1] . ' ठाउँ' : $m[1] . ' ठाउँ';
	}

	if ( $translated === null ) {
		return $text;
	}

	preg_match( '/^\s*/u', $text, $leading );
	preg_match( '/\s*$/u', $text, $trailing );

	return $leading[0] . $translated . $trailing[0];
}
function gj_ne_paragraphs( $html ) {
	$templates = gj_ne_catalog( 'editorial-paragraph' );

	return preg_replace_callback( '~(<p\b[^>]*>)(.*?)(</p>)~s', function ( $m ) use ( $templates ) {
		$key = preg_replace( '/\s+/u', ' ', trim( html_entity_decode( wp_strip_all_tags( $m[2] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );

		if ( ! isset( $templates[$key] ) ) {
			return $m[0];
		}

		preg_match_all( '~<a\b[^>]*>.*?</a>~s', $m[2], $matches );
		$replacements = array();

		foreach ( $matches[0] as $i => $anchor ) {
			$replacements['{{' . $i . '}}'] = preg_replace_callback( '~>([^<]+)<~', fn ( $text ) => '>' . esc_html( gj_translate_label( $text[1] ) ) . '<', $anchor );
		}

		return $m[1] . strtr( $templates[$key], $replacements ) . $m[3];
	}, $html );
}
function gj_translate_html( $html ) {
	$html = gj_ne_paragraphs( $html );
	// An option without value submits its label; keep the English protocol value.
	$html = preg_replace_callback( '~<option\b([^>]*)>([^<]*)</option>~s', fn ( $m ) => '<option' . $m[1] . ( preg_match( '/\bvalue\s*=/i', $m[1] ) ? '' : ' value="' . esc_attr( html_entity_decode( $m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) . '"' ) . '>' . $m[2] . '</option>', $html );
	$parts = preg_split( '~(<!--.*?-->|<[^>]+>)~s', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	$skip = false;

	foreach ( $parts as $i => $part ) {
		if ( str_starts_with( $part, '<' ) ) {
			if ( preg_match( '~^<(script|style)\b~i', $part ) ) {
				$skip = true;
			}

			if ( preg_match( '~^</(script|style)\b~i', $part ) ) {
				$skip = false;
			}

			if ( ! $skip ) {
				$parts[$i] = preg_replace_callback( '~\b(alt|title|placeholder|aria-label)=("|\x27)(.*?)\2~s', fn ( $m ) => $m[1] . '=' . $m[2] . esc_attr( gj_translate_label( $m[3] ) ) . $m[2], $part );
			}
		} elseif ( ! $skip ) {
			$translated = gj_translate_label( $part );

			if ( $translated !== $part ) {
				$parts[$i] = esc_html( $translated );
			}
		}
	}

	return implode( '', $parts );
}
add_action( 'wp_enqueue_scripts', function () {
	if ( ! gj_is_nepali() ) {
		return;
	}

	$file = get_template_directory() . '/assets/nepali.js';
	wp_enqueue_script( 'gj-nepali', get_template_directory_uri() . '/assets/nepali.js', array( 'gj-runtime' ), hash_file( 'sha256', $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}, 20 );

function gj_bilingual_fields( $fields ) {
	$out = array();

	foreach ( $fields as $field ) {
		if ( isset( $field['sub_fields'] ) ) {
			$field['sub_fields'] = gj_bilingual_fields( $field['sub_fields'] );
		}

		if ( in_array( $field['type'], array( 'text', 'textarea', 'wysiwyg' ), true ) && ! in_array( $field['name'], array( 'photo_author', 'photo_license' ), true ) ) {
			$ne = $field;
			$field['label'] .= ' — English';
			$field['wrapper']['width'] = '50';
			$ne['key'] .= '_ne';
			$ne['name'] .= '_ne';
			$ne['label'] .= ' — नेपाली';
			$ne['wrapper']['width'] = '50';
			$ne['required'] = 0;
			$ne['instructions'] = 'Nepali translation. Leave empty to use English.';
			$out[] = $field;
			$out[] = $ne;
		} else {
			$out[] = $field;
		}
	}

	return $out;
}

// Expand before ACF builds its local field store, including nested repeater rows.
function gj_add_field_group( $group ) {
	$group['fields'] = gj_bilingual_fields( $group['fields'] ?? array() );
	acf_add_local_field_group( $group );
}

function gj_localized_values( $values ) {
	if ( ! is_array( $values ) ) {
		return $values;
	}

	foreach ( $values as $key => $value ) {
		if ( is_array( $value ) ) {
			$values[$key] = gj_localized_values( $value );
		}

		if ( is_string( $key ) && ! str_ends_with( $key, '_ne' ) && isset( $values[$key . '_ne'] ) && $values[$key . '_ne'] !== '' ) {
			$values[$key] = $values[$key . '_ne'];
		}
	}

	return $values;
}

// Format for display only: admin editing and raw reads always retain both languages.
add_filter( 'acf/format_value', function ( $value, $post_id, $field ) {
	if ( is_admin() || ! function_exists( 'pll_current_language' ) || pll_current_language( 'slug' ) !== 'ne' || ! str_starts_with( $field['key'] ?? '', 'field_gj_' ) ) {
		return $value;
	}

	if ( is_array( $value ) ) {
		return gj_localized_values( $value );
	}

	if ( in_array( $field['type'], array( 'text', 'textarea', 'wysiwyg' ), true ) && ! str_ends_with( $field['name'], '_ne' ) ) {
		$translation = get_field( $field['name'] . '_ne', $post_id );

		if ( $translation !== false && $translation !== null && $translation !== '' ) {
			return $translation;
		}
	}

	return $value;
}, 20, 3 );

/** Blog FAQs are editorial content of the individual translated post, not a shared bundle. */
function gj_is_independent_blog_faq_meta( $key ) {
	return str_starts_with( ltrim( $key, '_' ), 'blog_faq' );
}

/** Include only this theme's ACF metadata, including reference keys and repeater children. */
add_filter( 'pll_copy_post_metas', function ( $metas, $sync, $from ) {
	foreach ( get_post_meta( $from ) as $key => $values ) {
		if ( ! gj_is_independent_blog_faq_meta( $key ) && str_starts_with( $key, '_' ) && str_starts_with( (string) ( $values[0] ?? '' ), 'field_gj_' ) ) {
			$metas[] = $key;
			$metas[] = substr( $key, 1 );
		}
	}

	return array_values( array_unique( array_filter( $metas, fn ( $key ) => ! gj_is_independent_blog_faq_meta( $key ) ) ) );
}, 10, 3 );

// Run after ACF has saved, independent of Polylang's global custom-fields setting.
function gj_sync_bilingual_fields( $post_id, $only_fields = array() ) {
	static $syncing = false;

	if ( $syncing || ! is_numeric( $post_id ) || wp_is_post_revision( $post_id ) || ! function_exists( 'pll_get_post_translations' ) ) {
		return;
	}

	$syncing = true;
	$source = array();
	$in_scope = function ( $key ) use ( $only_fields ) {
		if ( gj_is_independent_blog_faq_meta( $key ) ) {
			return false;
		}
		if ( ! $only_fields ) {
			return true;
		}
		$name = ltrim( $key, '_' );

		foreach ( $only_fields as $field ) {
			if ( $name === $field || str_starts_with( $name, $field . '_' ) ) {
				return true;
			}
		}

		return false;
	};

	foreach ( get_post_meta( $post_id ) as $key => $values ) {
		if ( $in_scope( $key ) && str_starts_with( $key, '_' ) && str_starts_with( (string) ( $values[0] ?? '' ), 'field_gj_' ) ) {
			$source[$key] = true;
			$source[substr( $key, 1 )] = true;
		}
	}

	foreach ( pll_get_post_translations( (int) $post_id ) as $target ) {
		if ( (int) $target === (int) $post_id ) {
			continue;
		}

		// Remove obsolete rows and cleared fields before copying the saved bundle.
		foreach ( get_post_meta( $target ) as $key => $values ) {
			if ( $in_scope( $key ) && str_starts_with( $key, '_' ) && str_starts_with( (string) ( $values[0] ?? '' ), 'field_gj_' ) && ! isset( $source[$key] ) ) {
				delete_post_meta( $target, $key );
				delete_post_meta( $target, substr( $key, 1 ) );
			}
		}

		foreach ( array_keys( $source ) as $key ) {
			update_post_meta( $target, $key, get_post_meta( $post_id, $key, true ) );
		}

		if ( function_exists( 'acf_get_store' ) ) {
			acf_get_store( 'values' )->reset();
		}
	}

	$syncing = false;
}
add_action( 'acf/save_post', 'gj_sync_bilingual_fields', 30 );

/** Translate visible labels only when rendering the Nepali version. */
function gj_display_label( $text ) {
	return gj_is_nepali() ? gj_translate_label( $text ) : $text;
}

// Keep editable policy copy accurate for the language-specific map providers.
add_filter( 'the_content', function ( $content ) {
	if ( is_page( 'privacy-policy' ) ) {
		$content = str_replace( array( 'OpenStreetMap maps', 'OpenStreetMap का नक्सा' ), array( 'Google Maps or OpenStreetMap maps', 'Google Maps वा OpenStreetMap का नक्सा' ), $content );
	}

	return $content;
}, 40 );

/** Language-specific photo descriptions, shared by originals and responsive sizes. */
function gj_photo_alt_key( $source ) {
	$name = basename( (string) wp_parse_url( $source, PHP_URL_PATH ) );
	$name = preg_replace( '/-gj-\d+(?=\.)/', '', $name );
	$name = preg_replace( '/-\d+x\d+(?=\.)/', '', $name );
	$name = preg_replace( '/-(scaled|rotated)(?=\.)/', '', $name );

	return strtolower( pathinfo( $name, PATHINFO_FILENAME ) );
}
function gj_localized_photo_alt( $source ) {
	static $descriptions = array(
		'tribhuvan-park' => array( 'Stone monument and pond beneath trees at Tribhuvan Park in Thankot', 'थानकोटको त्रिभुवन पार्कमा रूखमुनि रहेको ढुङ्गाको स्मारक र पोखरी' ),
		'mohini_jharana_04' => array( 'Mohini Jharna waterfall near Chitlang and Kulekhani, Nepal', 'चित्लाङ र कुलेखानी नजिकैको मोहिनी झरना' ),
		'swayambhunath' => array( 'Swayambhunath stupa in Kathmandu', 'काठमाडौँको स्वयम्भूनाथ स्तूप' ),
		'changu-narayan-temple' => array( 'Changu Narayan Temple in Bhaktapur', 'भक्तपुरको चाँगुनारायण मन्दिर' ),
		'matsya-narayan-temple' => array( 'Matsya Narayan Temple in Machhegaun', 'मच्छेगाउँको मत्स्यनारायण मन्दिर' ),
		'patan-durbar-square' => array( 'Patan Durbar Square illuminated at night', 'राति उज्यालोमा देखिएको पाटन दरबार क्षेत्र' ),
		'bijeshwari-temple' => array( 'Bijeshwari Temple in Kathmandu', 'काठमाडौँको बिजेश्वरी मन्दिर' ),
		'dhulikhel' => array( 'Mountain ranges from Dhulikhel', 'धुलिखेलबाट देखिने हिमशृङ्खला' ),
		'shikali-temple' => array( 'Shikali Temple in Khokana', 'खोकनाको सिकाली मन्दिर' ),
		'kathmandu-fun-valley' => array( 'Wave pool and waterslides at Kathmandu Fun Valley in Palanse', 'पलाँसेको काठमाडौँ फन भ्यालीमा रहेको छाल पोखरी र पानीका चिप्लेटी' ),
		'rato-machhindranath-temple' => array( 'Red-painted shrine of Rato Machhindranath in Bungamati', 'बुङ्गमतीमा रातो रङले सजाइएको रातो मच्छिन्द्रनाथको मन्दिर' ),
		'godawari-botanical-garden' => array( 'Flowering shrubs at Godawari Botanical Garden', 'गोदावरीको राष्ट्रिय वनस्पति उद्यानमा फुलेका झाडी' ),
		'banepa' => array( 'Chandeshwori Temple in Banepa', 'बनेपाको चण्डेश्वरी मन्दिर' ),
		'chandeshwori-temple-courtyard' => array( 'Chandeshwori Temple and its courtyard in Banepa', 'बनेपाको चण्डेश्वरी मन्दिर र आँगन' ),
		'budhanilkantha' => array( 'The sleeping Vishnu at Budhanilkantha', 'बूढानीलकण्ठमा शयन गरिरहेका विष्णुको मूर्ति' ),
		'four-binayak-ganesh-temples' => array( 'Devotees at Jal Binayak Temple in Chobhar', 'चोभारको जलविनायक मन्दिरमा भक्तजन' ),
		'whoopee-land' => array( 'Colorful waterslides at Whoopee Land in Chobhar', 'चोभारको हुप्पी ल्यान्डमा रहेका रङ्गीन पानीका चिप्लेटी' ),
		'ichangu-narayan-temple' => array( 'Ichangu Narayan Temple courtyard beneath a large tree in Nagarjun', 'नागार्जुनको इचङ्गु नारायण मन्दिरको आँगनमा रहेको ठूलो रूख' ),
		'chandragiri-hills' => array( 'Himalayan range seen from Chandragiri', 'चन्द्रागिरिबाट देखिने हिमशृङ्खला' ),
		'nagarkot' => array( 'Morning clouds over the hills at Nagarkot', 'नगरकोटका डाँडामाथि बिहानको बादल' ),
		'mhepi-ajima-temple' => array( 'Mhepi Ajima Temple in Kathmandu', 'काठमाडौँको म्हेपी अजिमा मन्दिर' ),
		'bhaktapur-durbar-square-palace-view' => array( 'The 55-Window Palace and royal square in Bhaktapur', 'भक्तपुरको पचपन्न झ्याले दरबार र दरबार क्षेत्र' ),
		'bhaktapur-golden-gate' => array( 'Gilded carvings above the Golden Gate in Bhaktapur Durbar Square', 'भक्तपुर दरबार क्षेत्रको सुनको ढोकामाथिका सुनौला नक्काशी' ),
		'bhaktapur-durbar-square' => array( 'Temple and open courtyard in Bhaktapur Durbar Square', 'भक्तपुर दरबार क्षेत्रको मन्दिर र खुला आँगन' ),
		'bhaktapur-durbar-square-panorama' => array( 'Panoramic view of temples and brick buildings in Bhaktapur Durbar Square', 'भक्तपुर दरबार क्षेत्रका मन्दिर र इँटाका भवनको विस्तृत दृश्य' ),
		'nyatapola-temple-taumadhi' => array( 'Nyatapola Temple in Taumadhi Square, Bhaktapur', 'भक्तपुरको टौमढीमा रहेको न्यातपोल मन्दिर' ),
		'pottery-square-bhaktapur' => array( 'Pottery Square in Bhaktapur', 'भक्तपुरको कुमाले टोल' ),
		'chandeshwori-temple-aerial-view' => array( 'Aerial view of the Chandeshwori Temple area in Banepa against a wooded hillside', 'वनले ढाकेको पहाडको फेदमा रहेको बनेपाको चण्डेश्वरी मन्दिर क्षेत्रको हवाई दृश्य' ),
		'chandeshwori-temple' => array( 'Stone guardian figures at Chandeshwori Temple in Banepa', 'बनेपाको चण्डेश्वरी मन्दिरमा रहेका ढुङ्गाका द्वारपाल मूर्ति' ),
		'surya-binayak-temple' => array( 'Devotee beside the carved entrance to Surya Binayak Temple in Bhaktapur', 'भक्तपुरको सूर्यविनायक मन्दिरको नक्काशीयुक्त प्रवेशद्वारछेउमा भक्तजन' ),
		'simulation-science-center' => array( 'Rocket model outside the Simulation Science Center in Chobhar', 'चोभारको सिमुलेसन साइन्स सेन्टरबाहिर रहेको रकेटको नमुना' ),
		'jump-ktm-jhamsikhel' => array( 'Jump Jhamsikhel sign inside the indoor trampoline park', 'झम्सिखेलको भित्री ट्राम्पोलिन पार्कमा रहेको जम्प झम्सिखेलको साइनबोर्ड' ),
		'nagarkot-view-tower' => array( 'Nagarkot View Tower', 'नगरकोटको दृश्यावलोकन टावर' ),
		'kakani' => array( 'Terraced hillsides and scattered houses in Kakani', 'ककनीका सिँढीदार पाखा र छरिएका घर' ),
		'manjushree-park' => array( 'Chobhar Gorge at Manjushree Park', 'मञ्जुश्री पार्कमा रहेको चोभार गल्छी' ),
		'nil-barahi-temple' => array( 'Brick buildings and steps on the wooded grounds of Nil Barahi Temple', 'नीलबाराही मन्दिरको वन क्षेत्रमा रहेका इँटाका भवन र सिँढी' ),
		'pharping' => array( 'Fields and houses below Vajrayogini Temple in Pharping', 'फर्पिङको वज्रयोगिनी मन्दिरमुनिका खेत र घर' ),
		'dakshinkali-temple' => array( 'Dakshinkali Temple in Nepal', 'दक्षिणकाली मन्दिर' ),
		'chitlang' => array( 'Fields and houses beneath a misty wooded hillside in Chitlang', 'चित्लाङमा कुहिरो लागेको वनयुक्त पहाडमुनिका खेत र घर' ),
		'kulekhani' => array( 'Indra Sarowar reservoir at Markhu, Kulekhani', 'कुलेखानीको मार्खुमा रहेको इन्द्रसरोवर जलाशय' ),
		'3716aacc1bb574fd8.27122584-2048x1536-1' => array( 'Rolling green hills and pasture at Bheda Farm in Chitlang', 'चित्लाङको भेडा फार्मका हरिया डाँडा र चरन क्षेत्र' ),
		'goat_cheese' => array( 'Rounds of locally made goat cheese in Chitlang, Makwanpur', 'मकवानपुरको चित्लाङमा स्थानीय रूपमा बनाइएका बाख्राको दूधका गोलाकार चिज' ),
		'god_shiva_and_seven_tap' => array( 'Seven stone waterspouts and Shiva shrine at Satdhara in Chitlang', 'चित्लाङको सातधाराका सात ढुङ्गेधारा र शिवको मन्दिर' ),
		'bajra-barahi-temple' => array( 'Carved stone relief at Bajra Barahi Temple in Chapagaon', 'चापागाउँको बज्रबाराही मन्दिरमा रहेको ढुङ्गाको नक्काशी' ),
		'balaju-baisdhara-park' => array( 'Pond at Balaju Baisdhara Park', 'बालाजु बाइसधारा उद्यानको पोखरी' ),
		'sankhu-bajrayogini' => array( 'Carved wooden roof struts at Bajrayogini Temple in Sankhu', 'साँखुको बज्रयोगिनी मन्दिरका नक्काशीदार काठका टुँडाल' ),
		'namo-buddha' => array( 'Thrangu Tashi Yangtse Monastery at Namo Buddha', 'नमोबुद्धको ठ्राङ्गु टासी याङ्त्से गुम्बा' ),
		'panauti' => array( 'Indreshwor Temple in Panauti', 'पनौतीको इन्द्रेश्वर मन्दिर' ),
		'natural-history-museum' => array( 'Exhibits inside the Natural History Museum in Swayambhu', 'स्वयम्भूस्थित प्राकृतिक विज्ञान सङ्ग्रहालयभित्रका प्रदर्शनी सामग्री' ),
		'central-zoo' => array( 'Gharials at the Central Zoo in Jawalakhel', 'जावलाखेलको सदर चिडियाखानामा रहेका घडियाल' ),
		'bajrayogini-temple-view' => array( 'Shrine and prayer flags at Bajrayogini Temple above Sankhu', 'साँखुमाथिको बज्रयोगिनी मन्दिर परिसरमा रहेको मन्दिर र प्रार्थना ध्वजा' ),
		'kathmandu-fun-park' => array( 'Ferris wheel at Kathmandu Fun Park in Bhrikutimandap', 'भृकुटीमण्डपको काठमाडौँ फन पार्कमा रहेको रोटे पिङ' ),
		'bhrikutimandap-fun-park-view' => array( 'View across Kathmandu Fun Park at Bhrikutimandap', 'भृकुटीमण्डपको काठमाडौँ फन पार्कको दृश्य' ),
		'adinath-lokeshwar-temple' => array( 'Adinath Lokeshwar Temple courtyard with a central stupa in Chobhar', 'चोभारको आदिनाथ लोकेश्वर मन्दिरको आँगनमा रहेको स्तूप' ),
		'1000-steps-dhulikhel' => array( 'Kalidevi Temple above Dhulikhel', 'धुलिखेलमाथिको कालीदेवी मन्दिर' ),
		'sangdaha-picnic-spot' => array( 'Roofed picnic shelter in the woods at Sangdaha Picnic Spot', 'साङदह पिकनिक स्थलको वनमा रहेको छानायुक्त पिकनिक टहरा' ),
		'national-museum-of-nepal' => array( 'National Museum of Nepal in Chhauni', 'छाउनीस्थित नेपालको राष्ट्रिय सङ्ग्रहालय' ),
		'mahalaxmi-temple-telkot' => array( 'Shree Pancha Laxmi temple grounds on a hillside near Telkot', 'तेलकोट नजिकैको डाँडामा रहेको श्री पञ्चलक्ष्मी मन्दिर परिसर' ),
		'godawari-garden-view' => array( 'Open lawn surrounded by wooded hills at Godawari Botanical Garden', 'गोदावरीको राष्ट्रिय वनस्पति उद्यानमा वनयुक्त डाँडाले घेरिएको खुला चौर' ),
		'godawari-hillside' => array( 'Visitors picnicking on a grassy lawn at Godawari Botanical Garden', 'गोदावरीको राष्ट्रिय वनस्पति उद्यानको चौरमा पिकनिक मनाइरहेका आगन्तुक' ),
		'godawari-garden-stream' => array( 'Stream at Godawari Botanical Garden', 'गोदावरीको राष्ट्रिय वनस्पति उद्यानभित्रको खोला' ),
		'godawari-fountain-pond' => array( 'Fenced fountain pond at Godawari Botanical Garden', 'गोदावरीको राष्ट्रिय वनस्पति उद्यानमा बारले घेरिएको फोहरायुक्त पोखरी' ),
		'ashapuri-mahadev-temple' => array( 'Gold-roofed shrine at Ashapuri Mahadev Temple in Suryabinayak', 'सूर्यविनायकको आशापुरी महादेव मन्दिरमा रहेको सुनौलो छानायुक्त मन्दिर' ),
		'doleshwor-mahadev-temple-courtyard' => array( 'Doleshwor Mahadev Temple courtyard with a Nandi statue and the wooded hillside behind it', 'नन्दीको मूर्ति रहेको डोलेश्वर महादेव मन्दिरको आँगन र पछाडिको वनले ढाकेको पहाड' ),
		'chonga-ganesh-temple' => array( 'Metal roof and finial of Chonga Ganesh Temple in Sallaghari, Bhaktapur', 'भक्तपुरको सल्लाघारीस्थित चोङ्गा गणेश मन्दिरको धातुको छाना र गजुर' ),
		'white-gumba' => array( 'Golden Buddhist statues at Seto Gumba in Nagarjun', 'नागार्जुनको सेतो गुम्बामा रहेका सुनौला बौद्ध मूर्ति' ),
		'rudrayani-temple' => array( 'Rudrayani Temple in Khokana', 'खोकनाको रुद्रायणी मन्दिर' ),
		'indrayani-temple-luti-ajima' => array( 'Shrine with a silver arch and oil lamps at Indrayani Temple in Kathmandu', 'काठमाडौँको इन्द्रायणी मन्दिरमा चाँदीको तोरण र तेलका दियासहितको मन्दिर' ),
		'bagh-bhairab-temple' => array( 'Bagh Bhairab Temple in Kirtipur', 'कीर्तिपुरको बाघभैरव मन्दिर' ),
		'karya-binayak-temple' => array( 'Karya Binayak Temple in Bungamati', 'बुङ्गमतीको कार्यविनायक मन्दिर' ),
		'kirtipur' => array( 'Circular panoramic view of the historic buildings of Kirtipur', 'कीर्तिपुरका ऐतिहासिक भवनको गोलाकार विस्तृत दृश्य' ),
		'santaneshwor-mahadev-temple' => array( 'Shiva lingam beneath a circular canopy at Santaneshwor Mahadev Temple', 'सन्तानेश्वर महादेव मन्दिरमा गोलाकार छत्रमुनि रहेको शिवलिङ्ग' ),
		'doleshwor-mahadev-temple-nandi' => array( 'Gold-colored Nandi statue at Doleshwor Mahadev Temple in Sipadol', 'सिपाडोलको डोलेश्वर महादेव मन्दिरमा रहेको सुनौलो नन्दीको मूर्ति' ),
		'doleshwor-mahadev-temple' => array( 'Covered shrine at Doleshwor Mahadev Temple in Sipadol, Bhaktapur', 'भक्तपुरको सिपाडोलस्थित डोलेश्वर महादेव मन्दिरमा छानामुनि रहेको मन्दिर' ),
		'kathmandu-durbar-square' => array( 'Kathmandu Durbar Square', 'काठमाडौँ दरबार क्षेत्र' ),
	);
	$pair = $descriptions[gj_photo_alt_key( $source )] ?? null;

	return $pair ? $pair[gj_is_nepali() ? 1 : 0] : null;
}
// A shared attachment must retain English and Nepali descriptions independently.
add_filter( 'get_post_metadata', function ( $value, $id, $key, $single ) {
	if ( $key !== '_wp_attachment_image_alt' || is_admin() || $value !== null ) {
		return $value;
	}
	$alt = gj_localized_photo_alt( get_attached_file( $id ) ?: '' );

	return $alt === null ? $value : ( $single ? $alt : array( $alt ) );
}, 20, 4 );
// Classic-editor figures have saved HTML, so update their alt text at rendering too.
add_filter( 'the_content', function ( $content ) {
	if ( is_admin() || ! is_singular( array( 'post', 'destination' ) ) ) {
		return $content;
	}
	$processor = new WP_HTML_Tag_Processor( $content );
	while ( $processor->next_tag( 'IMG' ) ) {
		$alt = gj_localized_photo_alt( (string) $processor->get_attribute( 'src' ) );

		if ( $alt !== null && $processor->get_attribute( 'role' ) !== 'presentation' && $processor->get_attribute( 'aria-hidden' ) !== 'true' ) {
			$processor->set_attribute( 'alt', $alt );
		}
	}

	return $processor->get_updated_html();
}, 50 );
