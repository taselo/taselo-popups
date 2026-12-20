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
);
