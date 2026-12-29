<?php
/** A bar across the top. @package Taselo\Popups */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Top bar', 'taselo-popups' ),
	'family' => __( 'Classic', 'taselo-popups' ), // its group in the list of layouts
	'text'   => __( 'A bar across the top of the page', 'taselo-popups' ),
	'looks'  => array( 'amber', 'sale', 'slate' ), // its quick styles (Plugin::looks)
	'slim'   => true,
	'push'   => 'top',
	'group'  => __( 'Bar', 'taselo-popups' ), // the layout, with its styles, in the list
	'ask'    => __( 'Kind of bar', 'taselo-popups' ),
	'style'  => __( 'At the top', 'taselo-popups' ), // its name among the styles of its layout
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'   => __( 'One short line and a button. The page moves down to make room.', 'taselo-popups' ),
	'guide'  => array(
		array( 'at' => 'control:title', 'title' => __( 'The words that count', 'taselo-popups' ), 'text' => __( 'Free delivery, Sale until Sunday: short, they are written larger.', 'taselo-popups' ) ),
		array( 'at' => 'control:text', 'title' => __( 'The rest of the line', 'taselo-popups' ), 'text' => __( 'One sentence. A bar shows the first paragraph only.', 'taselo-popups' ) ),
		array( 'at' => 'control:where', 'title' => __( 'On which pages', 'taselo-popups' ), 'text' => __( 'Everywhere, or only on the pages you choose.', 'taselo-popups' ) ),
		array( 'at' => 'preview', 'title' => __( 'See it', 'taselo-popups' ), 'text' => __( 'This is how visitors see it. The buttons at the top show it on a tablet and on a phone.', 'taselo-popups' ) ),
	),
);
