<?php
/** A bar across the foot of the screen. @package Taselo\Popups */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Bottom bar', 'taselo-popups' ),
	'family' => __( 'Classic', 'taselo-popups' ), // its group in the list of layouts
	'text'   => __( 'A bar at the foot of the screen, near the thumb', 'taselo-popups' ),
	'looks'  => array( 'paper', 'mint', 'slate' ), // its quick styles (Plugin::looks)
	'slim'   => true,
	'push'   => 'bottom',
	'of'     => 'top', // a style of that layout: chosen under it, not in the list of layouts
	'style'  => __( 'At the foot', 'taselo-popups' ), // its name among the styles of its layout
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'   => __( 'One short line and a button, near the thumb.', 'taselo-popups' ),
	'guide'  => array(
		array( 'at' => 'control:title', 'title' => __( 'The words that count', 'taselo-popups' ), 'text' => __( 'Order by 2 pm, Book for tonight: short, they are written larger.', 'taselo-popups' ) ),
		array( 'at' => 'control:button', 'title' => __( 'One button', 'taselo-popups' ), 'text' => __( 'On a phone it is right under the thumb.', 'taselo-popups' ) ),
		array( 'at' => 'control:hours_from', 'title' => __( 'Only at some hours', 'taselo-popups' ), 'text' => __( 'For an offer of the morning: outside these hours the bar does not show.', 'taselo-popups' ) ),
		array( 'at' => 'preview', 'title' => __( 'See it', 'taselo-popups' ), 'text' => __( 'This is how visitors see it. The buttons at the top show it on a tablet and on a phone.', 'taselo-popups' ) ),
	),
);
