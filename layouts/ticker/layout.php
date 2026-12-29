<?php
/** The words run across a bar. @package Taselo\Popups */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Running words', 'taselo-popups' ),
	'family' => __( 'Moving', 'taselo-popups' ), // its group in the list of layouts
	'text'   => __( 'The words run across a bar; visitors can stop them', 'taselo-popups' ),
	'no_form' => true, // no room for the email form
	'looks'  => array( 'amber', 'sale', 'chalk' ), // its quick styles (Plugin::looks)
	'slim'   => true,
	'push'   => 'top',
	'of'     => 'top', // a style of that layout: chosen under it, not in the list of layouts
	'style'  => __( 'Running', 'taselo-popups' ), // its name among the styles of its layout
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'   => __( 'Two or three short pieces of news, with · between them.', 'taselo-popups' ),
	'guide'  => array(
		array( 'at' => 'control:text', 'title' => __( 'The news', 'taselo-popups' ), 'text' => __( 'Write them on one line, with · between them. They run one after the other.', 'taselo-popups' ) ),
		array( 'at' => 'control:speed', 'title' => __( 'How fast', 'taselo-popups' ), 'text' => __( 'Slow is easier to read. Visitors can stop the words.', 'taselo-popups' ) ),
		array( 'at' => 'preview', 'title' => __( 'See it', 'taselo-popups' ), 'text' => __( 'This is how visitors see it. The buttons at the top show it on a tablet and on a phone.', 'taselo-popups' ) ),
	),
);
