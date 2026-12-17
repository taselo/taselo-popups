<?php
/**
 * The "Taselo Popups" widget of Elementor: which notice. How it looks is decided in its panel.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

final class Elementor_Widget extends Widget_Base {

	public function get_name(): string {
		return 'taselo-popups';
	}

	public function get_title(): string {
		return 'Taselo Popups';
	}

	public function get_icon(): string {
		return 'eicon-alert';
	}

	/** @return string[] */
	public function get_categories(): array {
		return array( 'taselo' );
	}

	/** @return string[] */
	public function get_keywords(): array {
		return array( 'taselo', 'notice', 'popup', 'announcement', 'banner', 'bar' );
	}

	/** @return string[] */
	public function get_script_depends(): array {
		return array( 'taselo-popups-view' );
	}

	/** @return string[] */
	public function get_style_depends(): array {
		return array( 'taselo-popups-base', 'taselo-popups-style' );
	}

	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/** Notices change in their own panel: the page must never keep an old copy. */
	protected function is_dynamic_content(): bool {
		return true;
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_notice', array( 'label' => __( 'Notice', 'taselo-popups' ) ) );
		$this->add_control(
			'collection',
			array(
				'label'       => __( 'Notice', 'taselo-popups' ),
				'type'        => Controls_Manager::SELECT2,
				'label_block' => true,
				'options'     => array( '' => __( 'Choose a notice', 'taselo-popups' ) ) + Plugin::instance()->store()->collections(),
				'default'     => '',
			)
		);
		$this->add_control(
			'where',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => '<a href="' . esc_url( admin_url( 'admin.php?page=taselo-popups' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Write and change the notices in Taselo Popups', 'taselo-popups' ) . '</a>',
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->end_controls_section();
	}

	protected function render(): void {
		$id = (string) $this->get_settings_for_display( 'collection' );
		if ( '' !== $id ) {
			Plugin::instance()->show( array( 'collection' => $id ) );
		} elseif ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			echo '<p class="tsl-empty">' . esc_html__( 'Choose a notice in the options of the widget.', 'taselo-popups' ) . '</p>';
		}
	}

	/** What stays in the page without Elementor: a shortcode, so the notice is still there. */
	public function render_plain_content(): void {
		$id = (string) $this->get_settings_for_display( 'collection' );
		echo '' !== $id ? '[taselo_popups collection="' . esc_attr( $id ) . '"]' : '';
	}
}
