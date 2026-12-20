<?php
/**
 * Hint: a small speech bubble beside a part of the page, its tip towards it ("New: gift cards"). It follows the
 * part as the page scrolls; where the page does not have that part, it stands in the corner.
 *
 * @package Taselo\Popups
 */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Hint', 'taselo-popups' ),
	'family' => __( 'Classic', 'taselo-popups' ), // its group in the list of layouts
	'text'   => __( 'A small bubble that points at a part of the page', 'taselo-popups' ),
	'looks'  => array( 'paper', 'ocean', 'blush' ), // its quick styles (Plugin::looks)
);
