<?php
// This file is generated. Do not modify it manually.
return array(
	'book-rating' => array(
		'apiVersion' => 3,
		'name' => 'child/book-rating',
		'title' => 'Buchanzeige',
		'category' => 'widgets',
		'icon' => 'book-alt',
		'description' => 'Ein Block zur Anzeige von Büchern',
		'supports' => array(
			'html' => false
		),
		'attributes' => array(
			'bookTitle' => array(
				'type' => 'string',
				'default' => ''
			),
			'author' => array(
				'type' => 'string',
				'default' => ''
			),
			'coverUrl' => array(
				'type' => 'string',
				'default' => ''
			),
			'shopUrl' => array(
				'type' => 'string',
				'default' => ''
			)
		),
		'textdomain' => 'child',
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css'
	),
	'internet-time' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'child/internet-time',
		'title' => 'Internet-Zeit',
		'category' => 'widgets',
		'icon' => 'clock',
		'description' => 'Zeigt die Swatch Internet Time (.beats): den Veröffentlichungszeitpunkt eines Beitrags oder die aktuelle Zeit live.',
		'keywords' => array(
			'swatch',
			'beats',
			'internet time',
			'uhr',
			'zeit'
		),
		'attributes' => array(
			'mode' => array(
				'type' => 'string',
				'enum' => array(
					'post',
					'live'
				),
				'default' => 'post'
			),
			'showCentibeats' => array(
				'type' => 'boolean',
				'default' => false
			),
			'label' => array(
				'type' => 'string',
				'default' => ''
			)
		),
		'usesContext' => array(
			'postId',
			'postType'
		),
		'supports' => array(
			'html' => false,
			'color' => array(
				'text' => true,
				'background' => true
			),
			'spacing' => array(
				'margin' => true,
				'padding' => true
			),
			'typography' => array(
				'fontSize' => true,
				'lineHeight' => true,
				'__experimentalFontFamily' => true,
				'__experimentalFontWeight' => true,
				'textAlign' => true
			)
		),
		'textdomain' => 'child',
		'editorScript' => 'file:./index.js',
		'viewScript' => 'file:./view.js',
		'style' => 'file:./style-index.css'
	),
	'magic-cards' => array(
		'apiVersion' => 3,
		'name' => 'child/magic-cards',
		'title' => 'Magic-Karten',
		'category' => 'widgets',
		'icon' => 'images-alt2',
		'description' => 'Zeigt Magic:-The-Gathering-Karten oder eingebettete Moxfield-Decks an.',
		'supports' => array(
			'html' => false
		),
		'attributes' => array(
			'displayType' => array(
				'type' => 'string',
				'default' => 'single',
				'enum' => array(
					'single',
					'moxfield'
				)
			),
			'moxfieldUrl' => array(
				'type' => 'string',
				'default' => ''
			),
			'cardName' => array(
				'type' => 'string',
				'default' => ''
			),
			'cardImageUrl' => array(
				'type' => 'string',
				'default' => ''
			),
			'selectedPrint' => array(
				'type' => 'object',
				'default' => array(
					
				)
			),
			'scryfallId' => array(
				'type' => 'string',
				'default' => ''
			)
		),
		'textdomain' => 'child',
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css'
	),
	'media-cover-grid' => array(
		'apiVersion' => 3,
		'name' => 'child/media-cover-grid',
		'title' => 'Medien-Cover-Grid',
		'category' => 'widgets',
		'icon' => 'screenoptions',
		'description' => 'Zeigt automatisch Cover aus Buch-, Film/Serien-, Videospiel- und Musik-Blöcken in veröffentlichten Beiträgen.',
		'supports' => array(
			'html' => false,
			'align' => array(
				'wide',
				'full'
			)
		),
		'attributes' => array(
			'mediaTypes' => array(
				'type' => 'array',
				'default' => array(
					'book',
					'movie',
					'tv',
					'game',
					'music'
				)
			),
			'linkTo' => array(
				'type' => 'string',
				'default' => 'post'
			),
			'sortOrder' => array(
				'type' => 'string',
				'default' => 'newest'
			),
			'showTitle' => array(
				'type' => 'boolean',
				'default' => true
			),
			'showMeta' => array(
				'type' => 'boolean',
				'default' => true
			),
			'showType' => array(
				'type' => 'boolean',
				'default' => true
			),
			'allowDuplicates' => array(
				'type' => 'boolean',
				'default' => false
			)
		),
		'textdomain' => 'child',
		'editorScript' => 'file:./index.js',
		'viewScript' => 'file:./view.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css'
	),
	'media-recommendation' => array(
		'apiVersion' => 3,
		'name' => 'child/media-recommendation',
		'title' => 'Film/Serie',
		'category' => 'widgets',
		'icon' => 'video-alt2',
		'description' => 'Ein Block zur Anzeige von Filmen und TV-Serien',
		'supports' => array(
			'html' => false
		),
		'attributes' => array(
			'mediaTitle' => array(
				'type' => 'string',
				'default' => ''
			),
			'mediaType' => array(
				'type' => 'string',
				'default' => 'movie'
			),
			'posterUrl' => array(
				'type' => 'string',
				'default' => ''
			),
			'releaseYear' => array(
				'type' => 'string',
				'default' => ''
			),
			'tmdbId' => array(
				'type' => 'number',
				'default' => 0
			),
			'serviceUrl' => array(
				'type' => 'string',
				'default' => ''
			)
		),
		'textdomain' => 'child',
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css'
	),
	'music-recommendation' => array(
		'apiVersion' => 3,
		'name' => 'child/music-recommendation',
		'title' => 'Musik',
		'category' => 'widgets',
		'icon' => 'format-audio',
		'description' => 'Ein Block zur Anzeige von Alben und Songs mit legaler Hörprobe.',
		'supports' => array(
			'html' => false
		),
		'attributes' => array(
			'musicType' => array(
				'type' => 'string',
				'default' => 'song'
			),
			'title' => array(
				'type' => 'string',
				'default' => ''
			),
			'artist' => array(
				'type' => 'string',
				'default' => ''
			),
			'albumTitle' => array(
				'type' => 'string',
				'default' => ''
			),
			'releaseYear' => array(
				'type' => 'string',
				'default' => ''
			),
			'coverUrl' => array(
				'type' => 'string',
				'default' => ''
			),
			'provider' => array(
				'type' => 'string',
				'default' => 'Apple/iTunes'
			),
			'providerId' => array(
				'type' => 'string',
				'default' => ''
			),
			'providerUrl' => array(
				'type' => 'string',
				'default' => ''
			),
			'previewUrl' => array(
				'type' => 'string',
				'default' => ''
			)
		),
		'textdomain' => 'child',
		'editorScript' => 'file:./index.js',
		'viewScript' => 'file:./view.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css'
	),
	'pixelfed-feed' => array(
		'apiVersion' => 3,
		'name' => 'child/pixelfed-feed',
		'title' => 'Pixelfed-Feed',
		'category' => 'widgets',
		'icon' => 'format-gallery',
		'description' => 'Zeigt die neuesten Bilder aus einem Pixelfed-RSS-Feed.',
		'supports' => array(
			'html' => false
		),
		'attributes' => array(
			'feedUrl' => array(
				'type' => 'string',
				'default' => ''
			),
			'itemsToShow' => array(
				'type' => 'number',
				'default' => 9
			)
		),
		'textdomain' => 'child',
		'editorScript' => 'file:./index.js',
		'viewScript' => 'file:./view.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css'
	),
	'popular-posts' => array(
		'apiVersion' => 3,
		'name' => 'child/popular-posts',
		'title' => 'Beliebte Beiträge',
		'category' => 'widgets',
		'icon' => 'star-filled',
		'description' => 'Zeigt ausgewählte Beiträge an.',
		'attributes' => array(
			'selectedPosts' => array(
				'type' => 'array',
				'default' => array(
					
				)
			),
			'title' => array(
				'type' => 'string',
				'default' => 'Ein paar Favoriten zum Einstieg'
			),
			'emoji' => array(
				'type' => 'string',
				'default' => '✨'
			)
		),
		'supports' => array(
			'html' => false
		),
		'textdomain' => 'child',
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css'
	),
	'post-likes' => array(
		'apiVersion' => 3,
		'name' => 'child/post-likes',
		'title' => 'Beitrags-Likes',
		'category' => 'widgets',
		'icon' => 'heart',
		'description' => 'Anonyme Gefällt-mir-Schaltfläche mit serverseitig gespeicherter Anzahl.',
		'attributes' => array(
			'buttonBackground' => array(
				'type' => 'string',
				'default' => '#14060f'
			),
			'buttonBorder' => array(
				'type' => 'string',
				'default' => '#4f1630'
			),
			'buttonText' => array(
				'type' => 'string',
				'default' => '#ff5a8b'
			),
			'buttonHoverBorder' => array(
				'type' => 'string',
				'default' => '#ff5a8b'
			),
			'buttonSize' => array(
				'type' => 'string',
				'default' => 'md'
			),
			'buttonAlign' => array(
				'type' => 'string',
				'default' => 'left'
			),
			'buttonLikedBackground' => array(
				'type' => 'string',
				'default' => '#2a0a1b'
			),
			'buttonFocusOutline' => array(
				'type' => 'string',
				'default' => '#ff5a8b'
			),
			'buttonErrorBorder' => array(
				'type' => 'string',
				'default' => '#ff9ab6'
			),
			'ctaText' => array(
				'type' => 'string',
				'default' => 'Do you like this?'
			),
			'reactionEmoji' => array(
				'type' => 'string',
				'default' => '❤️'
			)
		),
		'supports' => array(
			'html' => false
		),
		'textdomain' => 'child',
		'editorScript' => 'file:./index.js',
		'viewScript' => 'file:./view.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css'
	),
	'videogame-recommendation' => array(
		'apiVersion' => 3,
		'name' => 'child/videogame-recommendation',
		'title' => 'Videospiel',
		'category' => 'widgets',
		'icon' => 'games',
		'description' => 'Ein Block zur Anzeige von Videospielen',
		'supports' => array(
			'html' => false
		),
		'attributes' => array(
			'gameTitle' => array(
				'type' => 'string',
				'default' => ''
			),
			'coverUrl' => array(
				'type' => 'string',
				'default' => ''
			),
			'coverFormat' => array(
				'type' => 'string',
				'default' => 'landscape'
			),
			'coverVariants' => array(
				'type' => 'array',
				'default' => array(
					
				)
			),
			'releaseYear' => array(
				'type' => 'string',
				'default' => ''
			),
			'releaseDate' => array(
				'type' => 'string',
				'default' => ''
			),
			'platforms' => array(
				'type' => 'array',
				'default' => array(
					
				)
			),
			'genres' => array(
				'type' => 'array',
				'default' => array(
					
				)
			),
			'igdbId' => array(
				'type' => 'number',
				'default' => 0
			),
			'rawgId' => array(
				'type' => 'number',
				'default' => 0
			),
			'shopUrl' => array(
				'type' => 'string',
				'default' => ''
			)
		),
		'textdomain' => 'child',
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css'
	),
	'visual-link-preview' => array(
		'apiVersion' => 3,
		'name' => 'child/visual-link-preview',
		'textdomain' => 'child',
		'title' => 'Linkvorschau',
		'category' => 'embed',
		'icon' => 'admin-links',
		'description' => 'Zeigt eine angereicherte Vorschau für eine URL an.',
		'attributes' => array(
			'url' => array(
				'type' => 'string',
				'default' => ''
			)
		),
		'supports' => array(
			'html' => false
		),
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css'
	)
);
