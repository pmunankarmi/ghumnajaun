<?php

/** Exact compatibility replacements for retired publisher URLs found in the link audit. */
defined( 'ABSPATH' ) || exit;
function gj_public_link_repairs( $value ) {
	// Preserve the bibliographic citation when the publisher removed its PDF.
	$value = preg_replace_callback( '~<a\b[^>]*href=([\"\'])(.*?)\1[^>]*>(.*?)</a>~is', static function ( $match ) {
		return html_entity_decode( $match[2], ENT_QUOTES, 'UTF-8' ) === 'https://bhaktapurmun.gov.np/sites/bhaktapurmun.gov.np/files/documents/51%20khwopa%20pau%20with%20photo.pdf' ? $match[3] : $match[0];
	}, $value );

	return strtr( $value, array(
		'A municipal description also identifies Karya Binayak among the Valley&#8217;s Four Binayak.' => 'The Karyabinayak temple heritage guide also identifies Karya Binayak among the Valley’s Four Binayak.',
		'Karyabinayak Municipality: Karya Binayak&#8217;s place in another Four Binayak description' => 'Karyabinayak temple heritage guide: another Four Binayak grouping',
		'Dhulikhel Municipality&#8217;s Kalidevi and 1,000 Steps listing' => 'Nepal Tourism Board: Dhulikhel and mountain viewpoints',
		'https://law.kathmandu.gov.np/wp-content/uploads/2025/01/%E0%A4%95%E0%A4%BE%E0%A4%A0%E0%A4%AE%E0%A4%BE%E0%A4%A1%E0%A5%8C%E0%A4%82_%E0%A4%AE%E0%A4%B9%E0%A4%BE%E0%A4%A8%E0%A4%97%E0%A4%B0%E0%A4%AA%E0%A4%BE%E0%A4%B2%E0%A4%BF%E0%A4%95%E0%A4%BE%E0%A4%95%E0%A5%8B_%E0%A4%86%E0%A4%B0%E0%A5%8D%E0%A4%A5%E0%A4%BF%E0%A4%95_%E0%A4%90%E0%A4%A8_%E0%A5%A8%E0%A5%A6%E0%A5%AD%E0%A5%AB.pdf' => 'https://metronews.kathmandu.gov.np/department/-parks-and-greenery-promotion-project',
		'A municipal description also identifies Karya Binayak among the Valley’s Four Binayak.' => 'The Karyabinayak temple heritage guide also identifies Karya Binayak among the Valley’s Four Binayak.',
		'Karyabinayak Municipality: Karya Binayak’s place in another Four Binayak description' => 'Karyabinayak temple heritage guide: another Four Binayak grouping',
		'अर्को नगरपालिकाको परिचयमा कार्यविनायकलाई पनि उपत्यकाका चार विनायकमध्ये भनिएको छ।' => 'कार्यविनायक मन्दिरको सम्पदा परिचयमा पनि कार्यविनायकलाई उपत्यकाका चार विनायकमध्ये भनिएको छ।',
		'https://www.nea.org.np/admin/assets/uploads/supportive_docs/69894782.pdf' => 'https://www.jica.go.jp/Resource/english/our_work/evaluation/oda_loan/post/2004/pdf/2-45_full.pdf',
		'काठमाडौं महानगरपालिकाले यहाँ पिकनिकका लागि तोकिएका ठाउँ उल्लेख गरेको छ।' => 'पार्कमा पिकनिकका लागि तोकिएका ठाउँ प्रयोग गर्नुहोस्।',
		'कार्यविनायक नगरपालिका: चार विनायकसम्बन्धी अर्को विवरणमा कार्यविनायक' => 'कार्यविनायक मन्दिरको सम्पदा परिचय: चार विनायकको अर्को समूह',
		'The Department of Tourism lists places to sit and eat in the park.' => 'Take a break in the park and ask which seating and snack areas are open.',
		'पर्यटन विभागको विवरणमा पार्कभित्र बस्ने र खाने ठाउँ भएको उल्लेख छ।' => 'पार्कमा विश्राम गर्नुहोस् र बस्ने तथा खाजा खाने कुन ठाउँ खुला छन् भन्ने बुझ्नुहोस्।',
		'Kathmandu Metropolitan City lists designated picnic spaces here.' => 'Use the park’s designated picnic spaces.',
		'धुलिखेल नगरपालिकाले दिएको कालीदेवी र हजार सिँढीसम्बन्धी जानकारी' => 'नेपाल पर्यटन बोर्ड: धुलिखेल र हिमालका दृश्यावलोकन स्थल',
		'Dhulikhel Municipality’s Kalidevi and 1,000 Steps listing' => 'Nepal Tourism Board: Dhulikhel and mountain viewpoints',
		'https://www.tourismnpl.gov.np/LandmarkDetail/226/report' => 'https://www.google.com/maps/search/?api=1&query=Kathmandu%20Fun%20Park%2C%20Bhrikutimandap%2C%20Nepal',
		'Kathmandu Metropolitan City schedule of picnic shelters' => 'Kathmandu Metropolitan City parks department',
		'प्राकृतिक विज्ञान सङ्ग्रहालयको भ्रमणसम्बन्धी जानकारी' => 'प्राकृतिक विज्ञान सङ्ग्रहालयको आधिकारिक वेबसाइट',
		'https://nbg.gov.np/content/19/park-opening-hours/' => 'https://www.nbg.gov.np/content/19/park-opening-hours/',
		'https://nbg.gov.np/pages/entrance-and-other-fees/' => 'https://www.nbg.gov.np/pages/entrance-and-other-fees/',
		'काठमाडौं महानगरपालिकाको पिकनिक टहरासम्बन्धी विवरण' => 'काठमाडौं महानगरपालिकाको उद्यान तथा हरियाली प्रवर्धन आयोजना',
		'काठमाडौं महानगरपालिकाको पार्कसम्बन्धी जानकारी' => 'काठमाडौं महानगरपालिका: बालाजु उद्यानसम्बन्धी विवरण',
		'https://www.karyabinayakmun.gov.np/ne/node/3' => 'https://saarang.com.np/story/karyabinayak-temple/',
		'Kathmandu Metropolitan City park information' => 'Kathmandu Metropolitan City: Balaju Park report',
		'Natural History Museum visitor information' => 'Natural History Museum official website',
		'Nepal Electricity Authority project review' => 'JICA Kulekhani project evaluation',
		'https://onlineticketing.kathmandu.gov.np/' => 'https://metronews.kathmandu.gov.np/news/detail/0905731231',
		'नेपाल विद्युत् प्राधिकरणको आयोजना समीक्षा' => 'जाइकाको कुलेखानी आयोजना मूल्याङ्कन',
		'https://nhmnepal.edu.np/plan-your-visit/' => 'https://nhm.tu.edu.np/',
		'https://dhulikhelmun.gov.np/en/node/796' => 'https://ntb.gov.np/things-to-do/mountain-viewing',
		'https://nbg.gov.np/services-list/' => 'https://www.nbg.gov.np/services-list/',
		'https://nbg.gov.np/pages/rules/' => 'https://www.nbg.gov.np/pages/rules/',
		'Department of Tourism listing' => 'Kathmandu Fun Park location (Google Maps)',
		'पर्यटन विभागको विवरण' => 'काठमाडौँ फन पार्कको स्थान (Google Maps)',
		'https://banepamun.gov.np/ne/node/3' => 'https://banepamun.gov.np/local-level-profile/',
		'https://banepamun.gov.np/sites/banepamun.gov.np/files/RoadMap1.pdf' => 'https://www.google.com/maps/search/?api=1&query=Banepa%2C%20Nepal',
		'https://www.bhaktapurmun.gov.np/en/node/4' => 'https://ntb.gov.np/en/bhaktapur',
		'https://www.mccy.gov.sg/-/media/Mccy-Ca/Feature/Resources/Conference-Papers/5th-Asian-Museums-National-Museums-Association-Conference-Publication/ANMA-Publication.pdf' => 'https://www.nara.accu.or.jp/img/thematictraining/2015.pdf',
		'Banepa Municipality map' => 'Banepa map (Google Maps)',
		'बनेपा नगरपालिकाको नक्सा' => 'बनेपाको नक्सा (Google Maps)',
		'Bhaktapur Municipality guide to the squares' => 'Nepal Tourism Board guide to Bhaktapur',
		'भक्तपुर नगरपालिकाले दिएको दरबार क्षेत्रसम्बन्धी जानकारी' => 'नेपाल पर्यटन बोर्डको भक्तपुरसम्बन्धी जानकारी',
		'National Museum conference contribution' => 'National Museum country report (2015)',
		'राष्ट्रिय सङ्ग्रहालयसम्बन्धी सम्मेलनमा प्रस्तुत सामग्री' => 'राष्ट्रिय सङ्ग्रहालयको देशगत प्रतिवेदन (२०१५)',
	) );
}
