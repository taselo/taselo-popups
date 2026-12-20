<?php
/** Comes up from the foot. @package Taselo\Popups */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Sheet', 'taselo-popups' ),
	'family' => __( 'Moving', 'taselo-popups' ), // its group in the list of layouts
	'text'   => __( 'Comes up from the foot; pulled down, it goes', 'taselo-popups' ),
	'looks'  => array( 'paper', 'mint', 'blush' ), // its quick styles (Plugin::looks)
	'stops'  => true,
);
