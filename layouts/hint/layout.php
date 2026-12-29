<?php
/**
 * Hint: a small speech bubble beside a part of the page, its tip towards it ("New: gift cards"). It follows the
 * part as the page scrolls; where the page does not have that part, it stands in the corner.
 *
 * @package Taselo\Popups
 */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Hint', 'taselo-popups' ),
	'family' => __( 'Classic', 'taselo-popups' ), // its group in the list of layouts
	'text'   => __( 'A small bubble that points at a part of the page', 'taselo-popups' ),
	'no_form' => true, // no room for the email form
	'looks'  => array( 'paper', 'ocean', 'blush' ), // its quick styles (Plugin::looks)
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'   => __( 'A few words that point at a part of your page.', 'taselo-popups' ),
	'guide'  => array(
		array( 'at' => 'control:hint_at', 'title' => __( 'What it points at', 'taselo-popups' ), 'text' => __( 'Choose it on the page: click the part, and the bubble points at it.', 'taselo-popups' ) ),
		array( 'at' => 'control:title', 'title' => __( 'A few words', 'taselo-popups' ), 'text' => __( 'What is new there: Gift cards are here.', 'taselo-popups' ) ),
		array( 'at' => 'control:where', 'title' => __( 'On which page', 'taselo-popups' ), 'text' => __( 'Choose the page that has that part.', 'taselo-popups' ) ),
		array( 'at' => 'preview', 'title' => __( 'See it', 'taselo-popups' ), 'text' => __( 'This is how visitors see it. The buttons at the top show it on a tablet and on a phone.', 'taselo-popups' ) ),
	),
);
