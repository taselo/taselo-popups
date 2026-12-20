<?php
/** The words run across a bar. @package Taselo\Popups */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Ticker', 'taselo-popups' ),
	'family' => __( 'Moving', 'taselo-popups' ), // its group in the list of layouts
	'text'   => __( 'The words run across a bar; visitors can stop them', 'taselo-popups' ),
	'looks'  => array( 'amber', 'sale', 'chalk' ), // its quick styles (Plugin::looks)
	'slim'   => true,
	'push'   => 'top',
);
