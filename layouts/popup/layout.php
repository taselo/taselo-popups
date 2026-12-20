<?php
/** In the middle of the screen. @package Taselo\Popups */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Popup', 'taselo-popups' ),
	'family' => __( 'Classic', 'taselo-popups' ), // its group in the list of layouts
	'text'   => __( 'In the middle, the page goes dark behind it', 'taselo-popups' ),
	'looks'  => array( 'paper', 'ocean', 'blush' ), // its quick styles (Plugin::looks)
	'stops'  => true,
	'modal'  => true,
);
