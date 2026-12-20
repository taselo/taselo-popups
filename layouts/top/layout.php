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
);
