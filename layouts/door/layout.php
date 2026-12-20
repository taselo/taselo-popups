<?php
/** Hangs like the sign of a shop door. @package Taselo\Popups */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Door sign', 'taselo-popups' ),
	'family' => __( 'Shop signs', 'taselo-popups' ), // its group in the list of layouts
	'text'   => __( 'Hangs from the top like the sign on a shop door, and swings', 'taselo-popups' ),
	'looks'  => array( 'kraft', 'chalk', 'cafe' ), // its quick styles (Plugin::looks)
	'stops'  => true,
);
