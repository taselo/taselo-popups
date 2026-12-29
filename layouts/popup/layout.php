<?php
/** In the middle of the screen. @package Taselo\Popups */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Popup', 'taselo-popups' ),
	'family' => __( 'Classic', 'taselo-popups' ), // its group in the list of layouts
	'text'   => __( 'In the middle, the page goes dark behind it', 'taselo-popups' ),
	'looks'  => array( 'paper', 'ocean', 'blush' ), // its quick styles (Plugin::looks)
	'stops'  => true,
	'modal'  => true,
	'arrives' => 'sheet', // on a phone, when it opens with the page
	'ask'    => __( 'Where it opens', 'taselo-popups' ),
	'style'  => __( 'In the middle', 'taselo-popups' ), // its name among the styles of its layout
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'   => __( 'A large heading, a few words, one button. A picture fills it.', 'taselo-popups' ),
	'guide'  => array(
		array( 'at' => 'control:title', 'title' => __( 'The heading', 'taselo-popups' ), 'text' => __( 'Two or three words are enough: they are written large.', 'taselo-popups' ) ),
		array( 'at' => 'control:button', 'title' => __( 'One button', 'taselo-popups' ), 'text' => __( 'Say what happens: Shop the sale, Book a place. Under it, the page it opens.', 'taselo-popups' ) ),
		array( 'at' => 'control:picture', 'title' => __( 'A picture', 'taselo-popups' ), 'text' => __( 'It fills the popup, with the words over it. Without one, a full colour.', 'taselo-popups' ) ),
		array( 'at' => 'control:on', 'title' => __( 'When it appears', 'taselo-popups' ), 'text' => __( 'As the page opens, after some scrolling, or when the visitor is about to leave.', 'taselo-popups' ) ),
		array( 'at' => 'preview', 'title' => __( 'See it', 'taselo-popups' ), 'text' => __( 'This is how visitors see it. The buttons at the top show it on a tablet and on a phone.', 'taselo-popups' ) ),
	),
);
