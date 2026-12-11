<?php
defined( 'ABSPATH' ) || exit;

function shc_faq_items( $content ) {
	if ( ! preg_match( '#<h2[^>]*>\s*(Häufige Fragen|FAQ)[^<]*</h2>(.*?)(?=<h2|$)#su', $content, $m ) ) {
		return array();
	}
	$parts = preg_split( '#<h3[^>]*>(.*?)</h3>#su', $m[2], -1, PREG_SPLIT_DELIM_CAPTURE );
	$items = array();
	for ( $i = 1; $i + 1 < count( $parts ); $i += 2 ) {
		$q = trim( wp_strip_all_tags( $parts[ $i ] ) );
		$a = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( preg_replace( '/<!--.*?-->/s', '', $parts[ $i + 1 ] ) ) ) );
		if ( $q && $a ) {
			$items[] = array( $q, $a );
		}
	}
	return $items;
}

add_filter( 'wpseo_schema_webpage', function ( $data ) {
	if ( is_singular( array( 'post', 'page' ) ) ) {
		$items = shc_faq_items( get_post_field( 'post_content', get_queried_object_id() ) );
		if ( $items ) {
			$data['@type']      = array_values( array_unique( array_merge( (array) $data['@type'], array( 'FAQPage' ) ) ) );
			$data['mainEntity'] = array();
			foreach ( $items as $n => $item ) {
				$data['mainEntity'][] = array( '@id' => get_permalink() . '#faq-' . ( $n + 1 ) );
			}
		}
	}
	if ( is_page( 'ueber-mich' ) ) {
		$data['@type'] = array( 'WebPage', 'ProfilePage' );
	}
	return $data;
} );

add_filter( 'wpseo_schema_article', function ( $data ) {
	if ( is_singular( 'post' ) && has_category( array( 'entwicklung', 'performance', 'technisches-seo', 'wordpress' ) ) ) {
		$data['@type'] = 'TechArticle';
	}
	return $data;
} );

add_filter( 'wpseo_schema_graph', function ( $graph ) {
	if ( is_singular( array( 'post', 'page' ) ) ) {
		$url = get_permalink();
		foreach ( shc_faq_items( get_post_field( 'post_content', get_queried_object_id() ) ) as $n => $item ) {
			$graph[] = array(
				'@type'          => 'Question',
				'@id'            => $url . '#faq-' . ( $n + 1 ),
				'position'       => $n + 1,
				'name'           => $item[0],
				'inLanguage'     => 'de',
				'acceptedAnswer' => array(
					'@type'      => 'Answer',
					'text'       => $item[1],
					'inLanguage' => 'de',
				),
			);
		}
	}

	$person = null;
	foreach ( $graph as $node ) {
		if ( in_array( 'Person', (array) ( $node['@type'] ?? array() ), true ) ) {
			$person = array( '@id' => $node['@id'] );
		}
	}
	if ( $person && is_page( 'ueber-mich' ) ) {
		foreach ( $graph as &$node ) {
			if ( in_array( 'ProfilePage', (array) ( $node['@type'] ?? array() ), true ) ) {
				$node['mainEntity'] = $person;
			}
		}
		unset( $node );
	}

	if ( is_page( 'ki-bot-checker' ) ) {
		$graph[] = array(
			'@type'               => 'WebApplication',
			'@id'                 => get_permalink() . '#app',
			'name'                => 'KI-Bot-Checker',
			'url'                 => get_permalink(),
			'description'         => 'Prüft die robots.txt einer Domain auf Regeln für KI-Crawler wie GPTBot, ClaudeBot, Google-Extended und PerplexityBot und zeigt, ob eine llms.txt vorhanden ist.',
			'applicationCategory' => 'DeveloperApplication',
			'operatingSystem'     => 'Web',
			'isAccessibleForFree' => true,
			'inLanguage'          => 'de',
			'offers'              => array( '@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR' ),
			'creator'             => $person,
		);
	}

	if ( is_page( 'bildgroessen-check' ) ) {
		$graph[] = array(
			'@type'               => 'WebApplication',
			'@id'                 => get_permalink() . '#app',
			'name'                => 'Bildgrößen-Check',
			'url'                 => get_permalink(),
			'description'         => 'Bookmarklet, das auf jeder Website zeigt, welche Bilder größer geladen werden als ihre Anzeigebreite und Pixeldichte verlangen, mit sizes-Wert pro Bild.',
			'applicationCategory' => 'DeveloperApplication',
			'operatingSystem'     => 'Web',
			'isAccessibleForFree' => true,
			'inLanguage'          => 'de',
			'offers'              => array( '@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR' ),
			'creator'             => $person,
		);
	}

	if ( is_single( 'core-web-vitals-studie' ) ) {
		$date = get_option( 'shc_cwv_latest' );
		$set  = array(
			'@type'               => 'Dataset',
			'@id'                 => get_permalink() . '#dataset',
			'name'                => 'Core Web Vitals der 1.000 größten .de-, .at- und .ch-Domains (Chrome UX Report)',
			'description'         => 'Monatliche Auswertung des Chrome UX Report für die 1.000 populärsten Domains mit .de, .at und .ch aus der Tranco-Liste: LCP, INP, CLS, TTFB und FCP als 75. Perzentil, getrennt nach Smartphone und Desktop.',
			'url'                 => get_permalink(),
			'license'             => 'https://creativecommons.org/licenses/by/4.0/',
			'isAccessibleForFree' => true,
			'inLanguage'          => 'de',
			'creator'             => $person,
			'keywords'            => array( 'Core Web Vitals', 'Chrome UX Report', 'LCP', 'INP', 'CLS', 'Web-Performance' ),
			'spatialCoverage'     => 'Deutschland, Österreich, Schweiz',
		);
		if ( $date ) {
			$set['dateModified'] = $date;
			$set['distribution'] = array(
				array(
					'@type'          => 'DataDownload',
					'encodingFormat' => 'text/csv',
					'contentUrl'     => content_url( 'uploads/cwv-studie/crux-' . $date . '.csv' ),
				),
			);
		}
		$graph[] = $set;
	}

	if ( is_page( 'ki-crawler-monitor' ) ) {
		$date = get_option( 'shc_kicm_latest' );
		$repo = 'https://github.com/stephde123/ki-crawler-monitor';
		$set  = array(
			'@type'               => 'Dataset',
			'@id'                 => get_permalink() . '#dataset',
			'name'                => 'KI-Crawler-Monitor: robots.txt-Regeln für KI-Crawler der 1.000 größten .de-, .at- und .ch-Domains',
			'description'         => 'Monatliche Messung, wie die laut Tranco-Liste 1.000 populärsten Domains mit den Endungen .de, .at und .ch KI-Crawler wie GPTBot, ClaudeBot, Google-Extended und PerplexityBot in ihrer robots.txt behandeln und ob sie eine llms.txt anbieten.',
			'url'                 => get_permalink(),
			'sameAs'              => $repo,
			'license'             => 'https://creativecommons.org/licenses/by/4.0/',
			'isAccessibleForFree' => true,
			'inLanguage'          => 'de',
			'keywords'            => array( 'robots.txt', 'KI-Crawler', 'GPTBot', 'ClaudeBot', 'llms.txt', 'Tranco' ),
			'creator'             => $person,
			'isBasedOn'           => 'https://tranco-list.eu/',
			'measurementTechnique' => 'Abruf und Auswertung der robots.txt nach RFC 9309',
		);
		if ( $date ) {
			$set['dateModified']     = $date;
			$set['temporalCoverage'] = $date;
			$set['distribution']     = array(
				array(
					'@type'          => 'DataDownload',
					'encodingFormat' => 'text/csv',
					'contentUrl'     => "https://raw.githubusercontent.com/stephde123/ki-crawler-monitor/main/data/domains-$date.csv",
				),
				array(
					'@type'          => 'DataDownload',
					'encodingFormat' => 'application/json',
					'contentUrl'     => "https://raw.githubusercontent.com/stephde123/ki-crawler-monitor/main/data/summary-$date.json",
				),
			);
		}
		$graph[] = $set;
	}

	return $graph;
} );

add_filter( 'wpseo_schema_person', function ( $data ) {
	$data['knowsAbout'] = array( 'WordPress', 'Technisches SEO', 'Web-Performance', 'PHP', 'Webentwicklung' );
	return $data;
}, 20 );
