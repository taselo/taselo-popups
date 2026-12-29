<?php
/** Comes up from the foot. @package Taselo\Popups */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Popup from the foot', 'taselo-popups' ),
	'family' => __( 'Moving', 'taselo-popups' ), // its group in the list of layouts
	'text'   => __( 'Comes up from the foot; pulled down, it goes', 'taselo-popups' ),
	'looks'  => array( 'paper', 'mint', 'blush' ), // its quick styles (Plugin::looks)
	'stops'  => true,
	'of'     => 'popup', // a style of that layout: chosen under it, not in the list of layouts
	'style'  => __( 'From the foot', 'taselo-popups' ), // its name among the styles of its layout
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'   => __( 'A heading, a few words, one button: it comes up near the thumb.', 'taselo-popups' ),
	'guide'  => array(
		array( 'at' => 'control:title', 'title' => __( 'The heading', 'taselo-popups' ), 'text' => __( 'Two or three words are enough: they are written large.', 'taselo-popups' ) ),
		array( 'at' => 'control:button', 'title' => __( 'One button', 'taselo-popups' ), 'text' => __( 'As wide as the sheet, easy to reach with the thumb.', 'taselo-popups' ) ),
		array( 'at' => 'control:on', 'title' => __( 'When it appears', 'taselo-popups' ), 'text' => __( 'As the page opens, after some scrolling, or when the visitor is about to leave.', 'taselo-popups' ) ),
		array( 'at' => 'preview', 'title' => __( 'See it', 'taselo-popups' ), 'text' => __( 'This is how visitors see it. The buttons at the top show it on a tablet and on a phone.', 'taselo-popups' ) ),
	),
);
