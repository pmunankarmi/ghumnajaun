<?php
/**
 * Shared topic archives and an explicit, append-only bilingual tagging tool.
 * Neither theme setup nor theme updates create terms or edit content.
 *
 * @package Ghumnajaun
 */
defined( 'ABSPATH' ) || exit;

add_action( 'pre_get_posts', function ( $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->is_tag() ) {
		$query->set( 'post_type', array( 'post', 'destination' ) );
		$query->set( 'posts_per_page', 12 );
		// Imported guides may share dates. A unique secondary sort keeps page boundaries stable.
		$query->set( 'orderby', array( 'date' => 'DESC', 'ID' => 'DESC' ) );
	}
} );

add_action( 'admin_menu', function () {
	add_management_page( 'Travel tags', 'Travel tags', 'manage_options', 'gj-travel-tags', 'gj_travel_tags_admin' );
} );

/**
 * Validate an explicitly supplied plan without writing anything.
 * topics: [slug, English name, Nepali name]; pairs: [d|p, English ID, Nepali ID, topic indices...].
 */
function gj_travel_tags_validate( $raw ) {
	$fail = function ( $message ) { return new WP_Error( 'gj_travel_tags', $message ); };
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'manage_categories' ) ) {
		return $fail( 'Administrator access is required.' );
	}
	foreach ( array( 'pll_get_post', 'pll_get_post_language', 'pll_get_term_language', 'pll_get_term_translations', 'pll_set_term_language', 'pll_save_term_translations' ) as $function ) {
		if ( ! function_exists( $function ) ) {
			return $fail( 'Polylang must be active.' );
		}
	}
	if ( ! is_string( $raw ) || strlen( $raw ) > 65536 ) {
		return $fail( 'Invalid or oversized plan.' );
	}
	$plan = json_decode( $raw, true );
	if ( ! is_array( $plan ) || ! isset( $plan['topics'], $plan['pairs'] ) || ! is_array( $plan['topics'] ) || ! is_array( $plan['pairs'] ) || ! count( $plan['topics'] ) || count( $plan['topics'] ) > 50 || ! count( $plan['pairs'] ) || count( $plan['pairs'] ) > 150 ) {
		return $fail( 'Provide a plan with 1–50 topics and 1–150 translation pairs.' );
	}
	$topics = array();
	$seen_slugs = array();
	$seen_names = array();
	foreach ( array_values( $plan['topics'] ) as $index => $topic ) {
		if ( ! is_array( $topic ) || array_keys( $topic ) !== array( 0, 1, 2 ) || ! is_string( $topic[0] ) || ! preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $topic[0] ) || strlen( $topic[0] ) > 60 || substr( $topic[0], -3 ) === '-ne' || isset( $seen_slugs[$topic[0]] ) ) {
			return $fail( 'Invalid or duplicate topic slug at index ' . $index . '.' );
		}
		$seen_slugs[$topic[0]] = true;
		foreach ( array( 'en' => 1, 'ne' => 2 ) as $language => $position ) {
			$name = $topic[$position];
			$slug = $topic[0] . ( $language === 'ne' ? '-ne' : '' );
			if ( ! is_string( $name ) || $name === '' || strlen( $name ) > 200 || sanitize_text_field( $name ) !== $name || isset( $seen_names[$name] ) ) {
				return $fail( 'Invalid or duplicate topic name at index ' . $index . '.' );
			}
			$seen_names[$name] = true;
			$term = get_term_by( 'slug', $slug, 'post_tag' );
			$named = get_term_by( 'name', $name, 'post_tag' );
			if ( ( $named && ( ! $term || $named->term_id !== $term->term_id ) ) || ( $term && ( $term->name !== $name || pll_get_term_language( $term->term_id, 'slug' ) !== $language ) ) ) {
				return $fail( 'Existing tag conflicts with ' . $slug . '; no changes made.' );
			}
			$topics[$index][$language] = array( 'name' => $name, 'slug' => $slug, 'id' => $term ? (int) $term->term_id : 0 );
		}
		foreach ( $topics[$index] as $language => $term ) {
			if ( ! $term['id'] ) {
				continue;
			}
			$translations = pll_get_term_translations( $term['id'] );
			foreach ( $translations as $linked_language => $linked_id ) {
				if ( ! isset( $topics[$index][$linked_language] ) || (int) $linked_id !== $topics[$index][$linked_language]['id'] ) {
					return $fail( 'Existing translation link conflicts with ' . $term['slug'] . '; no changes made.' );
				}
			}
		}
	}
	$items = array();
	foreach ( $plan['pairs'] as $row ) {
		if ( ! is_array( $row ) || array_values( $row ) !== $row || count( $row ) < 4 || count( $row ) > 8 || ! in_array( $row[0], array( 'd', 'p' ), true ) || ! is_int( $row[1] ) || ! is_int( $row[2] ) || $row[1] <= 0 || $row[2] <= 0 ) {
			return $fail( 'Invalid translation pair.' );
		}
		$type = $row[0] === 'd' ? 'destination' : 'post';
		$indices = array_slice( $row, 3 );
		foreach ( $indices as $index ) {
			if ( ! is_int( $index ) || ! isset( $topics[$index] ) ) {
				return $fail( 'Unknown topic index.' );
			}
		}
		if ( count( array_unique( $indices ) ) !== count( $indices ) ) {
			return $fail( 'Duplicate topic in a translation pair.' );
		}
		foreach ( array( 'en' => $row[1], 'ne' => $row[2] ) as $language => $id ) {
			$post = get_post( $id );
			if ( isset( $items[$id] ) || ! $post || $post->post_type !== $type || $post->post_status !== 'publish' || ! current_user_can( 'edit_post', $id ) || pll_get_post_language( $id, 'slug' ) !== $language ) {
				return $fail( 'Unavailable, duplicate or mismatched published post: ' . $id . '.' );
			}
			$items[$id] = array( 'language' => $language, 'indices' => $indices, 'title' => $post->post_title );
		}
		if ( (int) pll_get_post( $row[1], 'ne' ) !== $row[2] || (int) pll_get_post( $row[2], 'en' ) !== $row[1] ) {
			return $fail( 'Posts are not linked translations: ' . $row[1] . ' and ' . $row[2] . '.' );
		}
	}
	return array( 'topics' => $topics, 'items' => $items );
}

/** Called only from the authenticated Tools screen after preview and nonce verification. */
function gj_travel_tags_apply( $raw ) {
	$plan = gj_travel_tags_validate( $raw );
	if ( is_wp_error( $plan ) ) {
		return $plan;
	}
	$topics = $plan['topics'];
	$created = 0;
	$verified = 0;
	foreach ( $topics as &$topic ) {
		$ids = array();
		foreach ( $topic as $language => &$term ) {
			if ( ! $term['id'] ) {
				$result = wp_insert_term( $term['name'], 'post_tag', array( 'slug' => $term['slug'] ) );
				if ( is_wp_error( $result ) ) {
					return $result;
				}
				$term['id'] = (int) $result['term_id'];
				pll_set_term_language( $term['id'], $language );
				++$created;
			}
			if ( pll_get_term_language( $term['id'], 'slug' ) !== $language ) {
				return new WP_Error( 'gj_travel_tags', 'Could not verify term language: ' . $term['slug'] );
			}
			$ids[$language] = $term['id'];
		}
		unset( $term );
		pll_save_term_translations( $ids );
		foreach ( $ids as $id ) {
			$linked = pll_get_term_translations( $id );
			if ( (int) ( $linked['en'] ?? 0 ) !== $ids['en'] || (int) ( $linked['ne'] ?? 0 ) !== $ids['ne'] ) {
				return new WP_Error( 'gj_travel_tags', 'Could not verify a topic translation link.' );
			}
		}
	}
	unset( $topic );
	foreach ( $plan['items'] as $id => $item ) {
		$ids = array_map( function ( $index ) use ( $topics, $item ) {
			return $topics[$index][$item['language']]['id'];
		}, $item['indices'] );
		$before = wp_get_post_terms( $id, 'post_tag', array( 'fields' => 'ids' ) );
		if ( is_wp_error( $before ) ) {
			return $before;
		}
		if ( ! array_diff( $ids, $before ) ) {
			++$verified;
			continue;
		}
		$result = wp_set_post_terms( $id, $ids, 'post_tag', true );
		$after = wp_get_post_terms( $id, 'post_tag', array( 'fields' => 'ids' ) );
		if ( is_wp_error( $result ) || is_wp_error( $after ) || array_diff( array_merge( $before, $ids ), $after ) ) {
			return new WP_Error( 'gj_travel_tags', 'Could not verify tags for post ' . $id . '. Previously verified posts: ' . $verified . '. The plan can be safely previewed again.' );
		}
		++$verified;
	}
	return array( 'created' => $created, 'topics' => count( $topics ), 'verified' => $verified );
}

function gj_travel_tags_admin() {
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'manage_categories' ) ) {
		wp_die( 'Administrator access is required.' );
	}
	$raw = isset( $_POST['gj_tag_plan'] ) && is_string( $_POST['gj_tag_plan'] ) ? str_replace( array( "\r\n", "\r" ), "\n", wp_unslash( $_POST['gj_tag_plan'] ) ) : '';
	$preview = null;
	$result = null;
	if ( isset( $_POST['gj_apply'] ) ) {
		check_admin_referer( 'gj_apply_travel_tags_' . hash( 'sha256', $raw ) );
		$result = gj_travel_tags_apply( $raw );
	} elseif ( isset( $_POST['gj_preview'] ) ) {
		check_admin_referer( 'gj_preview_travel_tags' );
		$preview = gj_travel_tags_validate( $raw );
	}
	?>
	<div class="wrap">
		<h1>Travel tags</h1>
		<p>Preview a bilingual tag plan, then append the reviewed tags to published articles and destinations. Existing tags and editorial content are preserved.</p>
		<?php if ( is_wp_error( $preview ) || is_wp_error( $result ) ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( ( is_wp_error( $preview ) ? $preview : $result )->get_error_message() ); ?></p></div>
		<?php elseif ( is_array( $result ) ) : ?>
			<div class="notice notice-success"><p><?php echo esc_html( sprintf( 'Verified %d published posts across %d bilingual topics. Created %d new tags.', $result['verified'], $result['topics'], $result['created'] ) ); ?></p></div>
		<?php endif; ?>
		<form method="post">
			<?php wp_nonce_field( 'gj_preview_travel_tags' ); ?>
			<label for="gj-tag-plan">Tag plan (JSON)</label>
			<textarea class="large-text code" id="gj-tag-plan" name="gj_tag_plan" rows="9" required><?php echo esc_textarea( $raw ); ?></textarea>
			<?php submit_button( 'Preview tag plan', 'secondary', 'gj_preview' ); ?>
		</form>
		<?php if ( is_array( $preview ) ) : ?>
			<h2>Review before applying</h2>
			<p><?php echo esc_html( sprintf( '%d bilingual topics (%d tags) for %d published posts.', count( $preview['topics'] ), 2 * count( $preview['topics'] ), count( $preview['items'] ) ) ); ?></p>
			<details><summary>Topics and assignments</summary>
				<ul><?php foreach ( $preview['topics'] as $topic ) : ?><li><?php echo esc_html( $topic['en']['name'] . ' / ' . $topic['ne']['name'] ); ?></li><?php endforeach; ?></ul>
				<table class="widefat striped"><thead><tr><th>Post</th><th>Tags to append</th></tr></thead><tbody>
				<?php foreach ( $preview['items'] as $id => $item ) : ?>
					<tr><td><?php echo esc_html( $id . ': ' . $item['title'] ); ?></td><td><?php echo esc_html( implode( ', ', array_map( function ( $index ) use ( $preview, $item ) { return $preview['topics'][$index][$item['language']]['name']; }, $item['indices'] ) ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody></table>
			</details>
			<form method="post">
				<?php wp_nonce_field( 'gj_apply_travel_tags_' . hash( 'sha256', $raw ) ); ?>
				<input type="hidden" name="gj_tag_plan" value="<?php echo esc_attr( $raw ); ?>">
				<?php submit_button( 'Apply reviewed tags', 'primary', 'gj_apply' ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}
