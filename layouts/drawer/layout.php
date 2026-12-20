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
);
