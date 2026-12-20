<?php
/** A pill over the page. @package Taselo\Popups */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Floating', 'taselo-popups' ),
	'family' => __( 'Classic', 'taselo-popups' ), // its group in the list of layouts
	'text'   => __( 'A pill over the foot of the page: covers little', 'taselo-popups' ),
	'looks'  => array( 'amber', 'plum', 'paper' ), // its quick styles (Plugin::looks)
	'slim'   => true,
);
