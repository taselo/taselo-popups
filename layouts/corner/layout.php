<?php
/** A small card in a corner. @package Taselo\Popups */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Corner', 'taselo-popups' ),
	'family' => __( 'Classic', 'taselo-popups' ), // its group in the list of layouts
	'text'   => __( 'A small card in the corner, for a message that can wait', 'taselo-popups' ),
	'looks'  => array( 'paper', 'cafe', 'ocean' ), // its quick styles (Plugin::looks)
	'stops'  => true,
	'ask'    => __( 'Kind of card', 'taselo-popups' ),
	'style'  => __( 'It stays', 'taselo-popups' ), // its name among the styles of its layout
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'   => __( 'A small card: a heading, one sentence, a button. A picture on top if you like.', 'taselo-popups' ),
	'guide'  => array(
		array( 'at' => 'control:title', 'title' => __( 'The heading', 'taselo-popups' ), 'text' => __( 'Just in, New classes: short, the card is small.', 'taselo-popups' ) ),
		array( 'at' => 'control:picture', 'title' => __( 'A picture', 'taselo-popups' ), 'text' => __( 'It stands on top of the card, as wide as it is.', 'taselo-popups' ) ),
		array( 'at' => 'control:side', 'title' => __( 'Which corner', 'taselo-popups' ), 'text' => __( 'Left or right, at the bottom or at the top.', 'taselo-popups' ) ),
		array( 'at' => 'control:on', 'title' => __( 'When it appears', 'taselo-popups' ), 'text' => __( 'As the page opens, after some scrolling, or when the visitor is about to leave.', 'taselo-popups' ) ),
		array( 'at' => 'preview', 'title' => __( 'See it', 'taselo-popups' ), 'text' => __( 'This is how visitors see it. The buttons at the top show it on a tablet and on a phone.', 'taselo-popups' ) ),
	),
);
