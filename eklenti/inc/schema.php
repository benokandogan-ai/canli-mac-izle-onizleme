<?php
/**
 * Yapısal veri. Yoast varsa onun grafiğine eklenir (çift şema oluşmaz):
 *  - sayfa içeriğindeki eski FAQ bloğundan gelen Question düğümleri çıkarılır,
 *  - görünen SSS ile birebir aynı Question düğümleri eklenir,
 *  - özetler için ItemList + VideoObject eklenir.
 * Yoast yoksa aynı veri ayrı bir JSON-LD olarak basılır.
 */
defined( 'ABSPATH' ) || exit;

function ssp_cmi_schema_nodes( $page_url ) {
	$questions = array();
	foreach ( ssp_cmi_faq() as $n => $qa ) {
		$questions[] = array(
			'@type'          => 'Question',
			'@id'            => $page_url . '#sss-' . ( $n + 1 ),
			'position'       => $n + 1,
			'name'           => wp_strip_all_tags( $qa[0] ),
			'answerCount'    => 1,
			'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_strip_all_tags( $qa[1] ) ),
			'inLanguage'     => 'tr',
		);
	}
	$d      = ssp_cmi_view_data();
	$videos = array();
	foreach ( $d['highlights'] as $n => $v ) {
		$desc     = strtok( $v['desc'], "\n" );
		$videos[] = array(
			'@type'    => 'ListItem',
			'position' => $n + 1,
			'item'     => array(
				'@type'        => 'VideoObject',
				'name'         => $v['title'],
				'description'  => $desc ? mb_substr( $desc, 0, 300 ) : $v['title'],
				'thumbnailUrl' => 'https://i.ytimg.com/vi/' . $v['id'] . '/hqdefault.jpg',
				'uploadDate'   => $v['published'],
				'embedUrl'     => 'https://www.youtube-nocookie.com/embed/' . $v['id'],
				'url'          => 'https://www.youtube.com/watch?v=' . $v['id'],
			),
		);
	}
	$list = $videos ? array(
		'@type'           => 'ItemList',
		'@id'             => $page_url . '#ozetler',
		'name'            => 'Maç özetleri',
		'itemListElement' => $videos,
	) : null;
	return array( $questions, $list );
}

add_filter( 'wpseo_schema_graph', function ( $graph ) {
	if ( ! ssp_cmi_is_page() || ! is_array( $graph ) ) {
		return $graph;
	}
	$url = get_permalink();
	list( $questions, $list ) = ssp_cmi_schema_nodes( $url );

	$graph = array_values( array_filter( $graph, function ( $node ) {
		$t = isset( $node['@type'] ) ? (array) $node['@type'] : array();
		return ! in_array( 'Question', $t, true );
	} ) );
	foreach ( $graph as &$node ) {
		$t = isset( $node['@type'] ) ? (array) $node['@type'] : array();
		if ( in_array( 'WebPage', $t, true ) ) {
			$node['@type']      = array_values( array_unique( array_merge( $t, array( 'FAQPage' ) ) ) );
			$node['mainEntity'] = array_map( function ( $q ) {
				return array( '@id' => $q['@id'] );
			}, $questions );
		}
	}
	unset( $node );
	$graph = array_merge( $graph, $questions );
	if ( $list ) {
		$graph[] = $list;
	}
	return $graph;
}, 20 );

add_action( 'wp_head', function () {
	if ( ! ssp_cmi_is_page() || defined( 'WPSEO_VERSION' ) ) {
		return;
	}
	$url = get_permalink();
	list( $questions, $list ) = ssp_cmi_schema_nodes( $url );
	$graph = array_merge(
		array( array( '@type' => array( 'WebPage', 'FAQPage' ), '@id' => $url, 'url' => $url, 'inLanguage' => 'tr', 'mainEntity' => array_map( function ( $q ) {
			return array( '@id' => $q['@id'] );
		}, $questions ) ) ),
		$questions,
		$list ? array( $list ) : array()
	);
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n";
} );
