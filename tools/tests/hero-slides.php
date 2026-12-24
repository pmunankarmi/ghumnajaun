<?php
/** Hero rows stay paired; existing hero/gallery/featured-image fallbacks remain intact. */
define('ABSPATH',__DIR__.'/');
$fields=array();$featured=0;$ne=false;$image_attrs=array();
function get_field($name,...$args){$value=$GLOBALS['fields'][$name]??false;if($name==='hero_slides'&&$GLOBALS['ne']&&is_array($value)){foreach($value as &$row){if(!empty($row['hero_slide_caption_ne'])){$row['hero_slide_caption']=$row['hero_slide_caption_ne'];}}unset($row);}return $value;}
function wp_attachment_is_image($id){return in_array($id,array(1,2,3,4),true);}
function has_post_thumbnail(...$args){return $GLOBALS['featured']>0;}
function get_post_thumbnail_id(...$args){return $GLOBALS['featured'];}
function wp_strip_all_tags($value){return strip_tags($value);}
function get_the_ID(){return 42;}
function gj_canonical_title($id){return 'Guide';}
function get_the_title(){return 'Guide';}
function the_title(){echo get_the_title();}
function esc_html($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
function esc_attr($value){return esc_html($value);}
function esc_url($value){return esc_html($value);}
function __($value,...$args){return $value;}
function esc_html_e($value,...$args){echo esc_html($value);}
function esc_attr_e($value,...$args){echo esc_attr($value);}
function gj_display_label($value){return $value;}
function gj_is_nepali(){return $GLOBALS['ne'];}
function gj_home_url($path){return $path;}
function gj_destination_view_count($id){return 26;}
function gj_destination_views_html(...$args){return '<span class="destination-views">26 views</span>';}
function apply_filters($name,$value){return $value;}
function get_the_content(){return 'Introduction';}
function get_template_part(...$args){}
function gj_destination_fact_url(...$args){return '';}
function wp_get_attachment_image($id,$size,$icon,$attrs){$GLOBALS['image_attrs'][]=$attrs;return '<img data-id="'.$id.'" alt="Photo">';}
function check($condition,$message){if(!$condition){throw new RuntimeException($message);}echo "PASS $message\n";}
$theme=dirname(__DIR__,2).'/wordpress/ghumnajaun';
require $theme.'/includes/destination-sections.php';
function render_hero(){ob_start();require $GLOBALS['theme'].'/template-parts/destination/hero.php';return ob_get_clean();}
$fields=array('hero_slides'=>array(array('hero_slide_image'=>2,'hero_slide_caption'=>'North side','hero_slide_caption_ne'=>'उत्तरपट्टि'),array('hero_slide_image'=>0,'hero_slide_caption'=>'No image'),array('hero_slide_image'=>1,'hero_slide_caption'=>'<strong>Sun & view</strong> "caption"')),'hero_image'=>3,'gallery'=>array(4));
$slides=gj_destination_hero_slides(42);
check(array_column($slides,'image')===array(2,1),'Repeater order wins over the existing hero and gallery; blank rows are skipped');
check($slides[1]['caption']==='Sun & view "caption"','Captions remain single-line text without markup');
$html=render_hero();
check(strpos($html,'data-id="2"')<strpos($html,'data-id="1"'),'Native images retain the configured row order');
check(str_contains($html,'data-hero-caption="Sun &amp; view &quot;caption&quot;"'),'Per-slide captions are safely escaped');
check(str_contains($html,'data-trip-hero-caption>North side</p>'),'The first image’s caption renders without JavaScript');
check($image_attrs[0]['loading']==='eager'&&$image_attrs[0]['fetchpriority']==='high'&&$image_attrs[1]['loading']==='lazy'&&$image_attrs[1]['fetchpriority']==='auto','Only the first slide is eager and high priority');
$ne=true;check(gj_destination_hero_slides(42)[0]['caption']==='उत्तरपट्टि','Nepali captions follow the same image rows');$ne=false;
$fields['hero_slides']=array(array('hero_slide_image'=>999));
check(array_column(gj_destination_hero_slides(42),'image')===array(3),'Invalid repeater images preserve the existing single hero');
$fields['hero_image']=0;$fields['gallery']=array(4,1,999);
check(array_column(gj_destination_hero_slides(42),'image')===array(4,1),'Existing gallery order remains the next fallback');
$fields['gallery']=array();$featured=2;
check(array_column(gj_destination_hero_slides(42),'image')===array(2),'Featured image remains the final image fallback');
check(str_contains(render_hero(),'data-trip-hero-caption hidden'),'Empty captions do not show an empty overlay');
$featured=0;check(str_contains(render_hero(),'trip-photo-placeholder'),'Destinations with no images keep the placeholder');
