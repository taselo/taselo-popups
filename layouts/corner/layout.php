<?php
/** A small card in a corner. @package Taselo\Popups */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Corner', 'taselo-popups' ),
	'family' => __( 'Classic', 'taselo-popups' ), // its group in the list of layouts
	'text'   => __( 'A small card in the corner, for a message that can wait', 'taselo-popups' ),
	'looks'  => array( 'paper', 'cafe', 'ocean' ), // its quick styles (Plugin::looks)
	'stops'  => true,
);
