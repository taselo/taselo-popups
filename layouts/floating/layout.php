<?php
/** A pill over the page. @package Taselo\Popups */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Floating bar', 'taselo-popups' ),
	'family' => __( 'Classic', 'taselo-popups' ), // its group in the list of layouts
	'text'   => __( 'A pill over the foot of the page: covers little', 'taselo-popups' ),
	'no_form' => true, // no room for the email form
	'looks'  => array( 'amber', 'plum', 'paper' ), // its quick styles (Plugin::looks)
	'slim'   => true,
	'of'     => 'top', // a style of that layout: chosen under it, not in the list of layouts
	'style'  => __( 'Floating', 'taselo-popups' ), // its name among the styles of its layout
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'   => __( 'A few words and a button: it covers little of the page.', 'taselo-popups' ),
	'guide'  => array(
		array( 'at' => 'control:title', 'title' => __( 'A few words', 'taselo-popups' ), 'text' => __( 'Need a hand?, Book a table: on a phone only these and the button show.', 'taselo-popups' ) ),
		array( 'at' => 'control:button', 'title' => __( 'The button', 'taselo-popups' ), 'text' => __( 'The page it opens: your contacts, your bookings.', 'taselo-popups' ) ),
		array( 'at' => 'control:place', 'title' => __( 'Where it stands', 'taselo-popups' ), 'text' => __( 'On the left, in the middle or on the right.', 'taselo-popups' ) ),
		array( 'at' => 'preview', 'title' => __( 'See it', 'taselo-popups' ), 'text' => __( 'This is how visitors see it. The buttons at the top show it on a tablet and on a phone.', 'taselo-popups' ) ),
	),
);
