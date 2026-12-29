<?php
/** Hangs like the sign of a shop door. @package Taselo\Popups */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Door sign', 'taselo-popups' ),
	'family' => __( 'Shop signs', 'taselo-popups' ), // its group in the list of layouts
	'text'   => __( 'Hangs from the top like the sign on a shop door, and swings', 'taselo-popups' ),
	'no_form' => true, // no room for the email form
	'looks'  => array( 'enamel', 'kraft', 'chalk' ), // its quick styles (Plugin::looks)
	'stops'  => true,
	'ask'    => __( 'Kind of sign', 'taselo-popups' ),
	'style'  => __( 'Words', 'taselo-popups' ), // its name among the styles of its layout
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'   => __( 'One or two words, as on a real sign: Open, Closed, Back soon.', 'taselo-popups' ),
	'guide'  => array(
		array( 'at' => 'control:title', 'title' => __( 'What the sign says', 'taselo-popups' ), 'text' => __( 'Open, Closed, Back soon: the shorter, the larger.', 'taselo-popups' ) ),
		array( 'at' => 'control:text', 'title' => __( 'The detail', 'taselo-popups' ), 'text' => __( 'Until what time, or the days you are closed.', 'taselo-popups' ) ),
		array( 'at' => 'control:hours_from', 'title' => __( 'Your hours', 'taselo-popups' ), 'text' => __( 'The sign shows only between these hours, on the days you choose above them.', 'taselo-popups' ) ),
		array( 'at' => 'control:again', 'title' => __( 'Once it is closed', 'taselo-popups' ), 'text' => __( 'It can wait as a small sign in the corner.', 'taselo-popups' ) ),
		array( 'at' => 'preview', 'title' => __( 'See it', 'taselo-popups' ), 'text' => __( 'This is how visitors see it. The buttons at the top show it on a tablet and on a phone.', 'taselo-popups' ) ),
	),
);
