<?php
/**
 * Side panel: as tall as the screen, it comes in from one side; the page goes dark behind it. For a form or
 * longer words. It stops the visitor, as a popup does.
 *
 * @package Taselo\Popups
 */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Side panel', 'taselo-popups' ),
	'family' => __( 'Classic', 'taselo-popups' ), // its group in the list of layouts
	'text'   => __( 'As tall as the screen, from one side: room for a form', 'taselo-popups' ),
	'looks'  => array( 'paper', 'mint', 'ocean' ), // its quick styles (Plugin::looks)
	'stops'  => true,
	'modal'  => true,
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'   => __( 'The tallest: room for a longer text, or for the email form.', 'taselo-popups' ),
	'guide'  => array(
		array( 'at' => 'control:title', 'title' => __( 'The heading', 'taselo-popups' ), 'text' => __( 'What the visitor gets: Join our letter, 10% off your first order.', 'taselo-popups' ) ),
		array( 'at' => 'control:signup', 'title' => __( 'Ask for the email', 'taselo-popups' ), 'text' => __( 'Turn it on, and the form is in the panel. The addresses stay on your site.', 'taselo-popups' ) ),
		array( 'at' => 'control:side', 'title' => __( 'Which side', 'taselo-popups' ), 'text' => __( 'It opens from the left or from the right.', 'taselo-popups' ) ),
		array( 'at' => 'control:on', 'title' => __( 'When it appears', 'taselo-popups' ), 'text' => __( 'As the page opens, after some scrolling, or when the visitor is about to leave.', 'taselo-popups' ) ),
		array( 'at' => 'preview', 'title' => __( 'See it', 'taselo-popups' ), 'text' => __( 'This is how visitors see it. The buttons at the top show it on a tablet and on a phone.', 'taselo-popups' ) ),
	),
);
