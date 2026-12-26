<?php
/**
 * taselo.popups: popups people don't mind.
 *
 * A notice is its words (a heading, a message, a picture or a video, two buttons, a form, a countdown), a layout
 * for each screen (see Layouts), how it looks, and its rules: where, when, for whom, from which day to which,
 * and what happens once it is closed. The site decides the page; the visitor's browser decides the rest, so a
 * page kept in a cache still shows the right notice at the right time (see Site and tsl-popups.js).
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

defined( 'ABSPATH' ) || exit;

final class Plugin extends Framework\Plugin {

	private ?Notice_Store $notices = null;
	/** Forms of other plugins in the notices written on this page, by slot: they go in after the notices are filtered, as their plugin wrote them. @var array<string, string> */
	private array $forms = array();
	private bool $hold = false;

	/** Who makes the notices: chosen in the Settings of the panel. Administrators always can. */
	private ?Site $site = null;

	public function capability(): string {
		return Settings::who();
	}

	public function store(): Notice_Store {
		return $this->notices ??= new Notice_Store( $this );
	}

	public function config(): array {
		return array(
			'slug'           => 'taselo-popups',
			'name'           => 'Taselo Popups',
			'short'          => 'popups',
			'short_name'     => 'Popups',
			'description'    => fn() => __( 'Popups people don\'t mind: the right shape for each screen, shown when you choose.', 'taselo-popups' ),
			'version'        => TASELO_POPUPS_VERSION,
			'file'           => TASELO_POPUPS_FILE,
			'color'          => '#F59E0B',
			'color_text'     => '#B45309',
			'schema'         => 'taselo/popups@1',
			'collections'    => fn() => array(
				'singular' => __( 'notice', 'taselo-popups' ),
				'plural'   => __( 'Notices', 'taselo-popups' ),
				'new'      => __( 'New notice', 'taselo-popups' ),
				'name'     => __( 'Name of this notice', 'taselo-popups' ),
			),
			'hub'            => fn() => ( new Editor( $this ) )->summary(),
			'editor'         => true,
			'strict'         => true,
			'rest'           => false, // Its own routes: see Editor.
			'inline_options' => false,
			'capability'     => 'edit_pages',
			'defaults'       => array(
				'places' => array(), // the pages and categories chosen in Rules: [ { kind: post|term, id, label } ]
			),
			'options'        => fn() => self::all_options(),
			'block_texts'    => fn() => array(
				'Edit the gallery'             => __( 'Edit the notice', 'taselo-popups' ),
				'Back to the gallery settings' => __( 'Back to the notice settings', 'taselo-popups' ),
				/* translators: %s: the value the notice has, used when this setting is not changed here. */
				'As in the gallery: %s'        => __( 'As in the notice: %s', 'taselo-popups' ),
			),
		);
	}

	/**
	 * Every option, in its tab (panel): Layout and Design, Message, Rules, Use it. The options of Design follow the
	 * standard order of Taselo: the scene, movement, texts and buttons, on the page.
	 */
	private static function all_options(): array {
		$layouts = Layouts::labels() + array( 'none' => __( 'Not shown', 'taselo-popups' ) );
		$layout  = __( 'Layout', 'taselo-popups' );
		$scene   = __( 'The scene', 'taselo-popups' );
		$moving  = __( 'Movement', 'taselo-popups' );
		$texts   = __( 'Texts and buttons', 'taselo-popups' );
		$page    = __( 'On the page', 'taselo-popups' );
		$message = __( 'Message', 'taselo-popups' );
		$rules   = __( 'Rules', 'taselo-popups' );
		$use     = __( 'Use it', 'taselo-popups' );
		$with    = static fn( string ...$keys ): array => array( 'any', array_map( static fn( string $screen ): array => array( $screen, $keys ), array( 'layout', 'layout_tablet', 'layout_phone' ) ) );
		return (array) apply_filters(
			'taselo_popups_options',
			array(
				array( 'key' => 'layout', 'type' => 'select', 'label' => __( 'Layout', 'taselo-popups' ), 'panel' => $layout, 'choices' => $layouts, 'default' => 'popup' ),
				array( 'key' => 'per_screen', 'type' => 'toggle', 'label' => __( 'A different layout on each screen', 'taselo-popups' ), 'panel' => $layout, 'default' => false ),
				array( 'key' => 'layout_tablet', 'type' => 'select', 'label' => __( 'On a tablet', 'taselo-popups' ), 'panel' => $layout, 'choices' => $layouts, 'default' => 'popup' ),
				array( 'key' => 'layout_phone', 'type' => 'select', 'label' => __( 'On a phone', 'taselo-popups' ), 'panel' => $layout, 'choices' => $layouts, 'default' => 'popup' ),
				array( 'key' => 'side', 'type' => 'segmented', 'label' => __( 'Side', 'taselo-popups' ), 'panel' => $layout, 'choices' => array( 'start' => __( 'Left', 'taselo-popups' ), 'end' => __( 'Right', 'taselo-popups' ) ), 'default' => 'end', 'show_if' => $with( 'corner', 'drawer' ) ),
				array( 'key' => 'hint_at', 'type' => 'text', 'label' => __( 'The part it points at', 'taselo-popups' ), 'panel' => $layout, 'default' => '', 'placeholder' => '#gift-cards', 'show_if' => $with( 'hint' ), 'help' => __( 'An id or class, such as #gift-cards.', 'taselo-popups' ) ),
				array( 'key' => 'picture_place', 'type' => 'segmented', 'label' => __( 'Picture', 'taselo-popups' ), 'panel' => $layout, 'choices' => array( 'above' => __( 'Above the words', 'taselo-popups' ), 'beside' => __( 'Beside them', 'taselo-popups' ) ), 'default' => 'above', 'show_if' => array( 'all', array( array( 'picture', array( '!' ) ), $with( 'popup' ) ) ), 'help' => __( 'On a phone it stays above.', 'taselo-popups' ) ),
				array( 'key' => 'place', 'type' => 'segmented', 'label' => __( 'Position', 'taselo-popups' ), 'panel' => $layout, 'choices' => array( 'start' => __( 'Left', 'taselo-popups' ), 'center' => __( 'Middle', 'taselo-popups' ), 'end' => __( 'Right', 'taselo-popups' ) ), 'default' => 'center', 'show_if' => $with( 'floating', 'door' ) ),
				array( 'key' => 'words_at', 'type' => 'segmented', 'label' => __( 'Words', 'taselo-popups' ), 'panel' => $layout, 'choices' => array( 'start' => __( 'On the left', 'taselo-popups' ), 'center' => __( 'In the middle', 'taselo-popups' ) ), 'default' => 'center', 'show_if' => $with( 'top', 'bottom' ) ),
				array( 'key' => 'edge', 'type' => 'segmented', 'label' => __( 'Top or bottom', 'taselo-popups' ), 'panel' => $layout, 'choices' => array( 'bottom' => __( 'Bottom', 'taselo-popups' ), 'top' => __( 'Top', 'taselo-popups' ) ), 'default' => 'bottom', 'show_if' => $with( 'corner' ) ),
				array( 'key' => 'shape', 'type' => 'segmented', 'label' => __( 'Shape', 'taselo-popups' ), 'panel' => $layout, 'choices' => array( 'soft' => __( 'Rounded', 'taselo-popups' ), 'leaf' => __( 'Leaf', 'taselo-popups' ), 'ticket' => __( 'Ticket', 'taselo-popups' ), 'cloud' => __( 'Cloud', 'taselo-popups' ) ), 'default' => 'soft', 'show_if' => $with( 'popup', 'corner', 'door' ) ),
				array( 'key' => 'shape_bar', 'type' => 'segmented', 'label' => __( 'Shape', 'taselo-popups' ), 'panel' => $layout, 'choices' => array( 'soft' => __( 'Rounded', 'taselo-popups' ), 'pill' => __( 'Pill', 'taselo-popups' ), 'ticket' => __( 'Ticket', 'taselo-popups' ) ), 'default' => 'soft', 'show_if' => $with( 'floating', 'hint' ) ),
				array( 'key' => 'shape_edge', 'type' => 'segmented', 'label' => __( 'Shape', 'taselo-popups' ), 'panel' => $layout, 'choices' => array( 'straight' => __( 'Straight', 'taselo-popups' ), 'rounded' => __( 'Rounded', 'taselo-popups' ), 'awning' => __( 'Awning', 'taselo-popups' ) ), 'default' => 'straight', 'show_if' => $with( 'top', 'bottom', 'ticker' ), 'help' => __( 'Awning: a scalloped edge, like the awning of a shop.', 'taselo-popups' ) ),
				array( 'key' => 'shape_side', 'type' => 'segmented', 'label' => __( 'Shape', 'taselo-popups' ), 'panel' => $layout, 'choices' => array( 'straight' => __( 'Straight', 'taselo-popups' ), 'rounded' => __( 'Rounded', 'taselo-popups' ), 'awning' => __( 'Awning', 'taselo-popups' ) ), 'default' => 'rounded', 'show_if' => $with( 'sheet', 'drawer' ), 'help' => __( 'Awning: a scalloped edge, like the awning of a shop.', 'taselo-popups' ) ),

				array( 'key' => 'bg', 'type' => 'color', 'label' => __( 'Background', 'taselo-popups' ), 'panel' => $scene, 'default' => '#0a0a0a' ),
				array( 'key' => 'ink', 'type' => 'color', 'label' => __( 'Text', 'taselo-popups' ), 'panel' => $scene, 'default' => '', 'help' => __( 'Automatic: white or black, whichever reads better.', 'taselo-popups' ) ),
				array( 'key' => 'accent', 'type' => 'color', 'label' => __( 'Buttons', 'taselo-popups' ), 'panel' => $scene, 'default' => '#f59e0b' ),
				array( 'key' => 'veil', 'type' => 'toggle', 'label' => __( 'The page goes dark behind it', 'taselo-popups' ), 'panel' => $scene, 'default' => true, 'show_if' => $with( 'popup', 'drawer' ) ),
				array( 'key' => 'shadow', 'type' => 'toggle', 'label' => __( 'Shadow', 'taselo-popups' ), 'panel' => $scene, 'default' => true ),

				array( 'key' => 'motion', 'type' => 'segmented', 'label' => __( 'How it comes in', 'taselo-popups' ), 'panel' => $moving, 'choices' => array( 'gentle' => __( 'Gentle', 'taselo-popups' ), 'lively' => __( 'Lively', 'taselo-popups' ), 'still' => __( 'Still', 'taselo-popups' ) ), 'default' => 'gentle', 'help' => __( 'Still: it only fades in.', 'taselo-popups' ) ),
				array( 'key' => 'speed', 'type' => 'segmented', 'label' => __( 'Speed of the words', 'taselo-popups' ), 'panel' => $moving, 'choices' => array( 'slow' => __( 'Slow', 'taselo-popups' ), 'normal' => __( 'Normal', 'taselo-popups' ), 'fast' => __( 'Fast', 'taselo-popups' ) ), 'default' => 'normal', 'show_if' => $with( 'ticker' ) ),

				array( 'key' => 'size', 'type' => 'range', 'label' => __( 'Text size', 'taselo-popups' ), 'panel' => $texts, 'min' => 12, 'max' => 24, 'unit' => 'px', 'default' => null, 'nullable' => true ),
				array( 'key' => 'buttons', 'type' => 'segmented', 'label' => __( 'Shape of the buttons', 'taselo-popups' ), 'panel' => $texts, 'choices' => array( 'round' => __( 'Round', 'taselo-popups' ), 'soft' => __( 'Soft', 'taselo-popups' ), 'square' => __( 'Square', 'taselo-popups' ) ), 'default' => 'round' ),

				array( 'key' => 'radius', 'type' => 'range', 'label' => __( 'Round corners', 'taselo-popups' ), 'panel' => $page, 'min' => 0, 'max' => 32, 'unit' => 'px', 'default' => 16 ),
				array( 'key' => 'width_fit', 'type' => 'segmented', 'label' => __( 'Width', 'taselo-popups' ), 'panel' => $page, 'choices' => array( 'auto' => __( 'Automatic', 'taselo-popups' ), 'own' => __( 'Custom', 'taselo-popups' ) ), 'default' => 'auto', 'help' => __( 'Bars are always as wide as the screen.', 'taselo-popups' ) ),
				array( 'key' => 'max_width', 'type' => 'range', 'label' => __( 'Largest width', 'taselo-popups' ), 'panel' => $page, 'min' => 240, 'max' => 1200, 'step' => 10, 'unit' => 'px', 'default' => 460, 'show_if' => array( 'width_fit', array( 'own' ) ) ),
				array( 'key' => 'height_fit', 'type' => 'segmented', 'label' => __( 'Height', 'taselo-popups' ), 'panel' => $page, 'choices' => array( 'auto' => __( 'Automatic', 'taselo-popups' ), 'own' => __( 'Custom', 'taselo-popups' ) ), 'default' => 'auto' ),
				array( 'key' => 'max_height', 'type' => 'range', 'label' => __( 'Largest height', 'taselo-popups' ), 'panel' => $page, 'min' => 160, 'max' => 1200, 'step' => 10, 'unit' => 'px', 'default' => 600, 'show_if' => array( 'height_fit', array( 'own' ) ) ),

				array( 'key' => 'title', 'type' => 'text', 'label' => __( 'Heading', 'taselo-popups' ), 'panel' => $message, 'default' => '', 'placeholder' => __( 'Your heading', 'taselo-popups' ) ),
				array( 'key' => 'text', 'type' => 'text', 'ui' => 'area', 'label' => __( 'Message', 'taselo-popups' ), 'panel' => $message, 'default' => '', 'placeholder' => __( 'A few words for your visitors.', 'taselo-popups' ), 'help' => __( 'Bars show the first paragraph only.', 'taselo-popups' ) ),
				array( 'key' => 'picture', 'type' => 'media', 'label' => __( 'Picture', 'taselo-popups' ), 'panel' => $message, 'default' => '', 'media_types' => array( 'image' ), 'help' => __( 'Bars and Hint do not show it.', 'taselo-popups' ) ),
				array( 'key' => 'picture_alt', 'type' => 'text', 'label' => __( 'What the picture shows', 'taselo-popups' ), 'panel' => $message, 'default' => '', 'show_if' => array( 'picture', array( '!' ) ), 'help' => __( 'For who cannot see it. Empty if it is only decoration.', 'taselo-popups' ) ),
				array( 'key' => 'video', 'type' => 'url', 'label' => __( 'Video from YouTube', 'taselo-popups' ), 'panel' => $message, 'default' => '', 'placeholder' => 'https://www.youtube.com/watch?v=…' ),
				array( 'key' => 'button', 'type' => 'text', 'label' => __( 'Button', 'taselo-popups' ), 'panel' => $message, 'default' => '', 'placeholder' => __( 'Shop the sale', 'taselo-popups' ) ),
				array( 'key' => 'link', 'type' => 'url', 'label' => __( 'Where it goes', 'taselo-popups' ), 'panel' => $message, 'default' => '', 'show_if' => array( 'button', array( '!' ) ), 'help' => __( 'Empty: the button closes the notice.', 'taselo-popups' ) ),
				array( 'key' => 'button2', 'type' => 'text', 'label' => __( 'Second button', 'taselo-popups' ), 'panel' => $message, 'default' => '', 'show_if' => array( 'button', array( '!' ) ) ),
				array( 'key' => 'link2', 'type' => 'url', 'label' => __( 'Where the second goes', 'taselo-popups' ), 'panel' => $message, 'default' => '', 'show_if' => array( 'all', array( array( 'button', array( '!' ) ), array( 'button2', array( '!' ) ) ) ), 'help' => __( 'Empty: it closes the notice.', 'taselo-popups' ) ),
				array( 'key' => 'form', 'type' => 'text', 'label' => __( 'A form of your site', 'taselo-popups' ), 'panel' => $message, 'default' => '', 'placeholder' => '[contact-form-7 id="…"]', 'help' => __( 'Its shortcode, from Contact Form 7, WPForms or another plugin.', 'taselo-popups' ) ),
				array( 'key' => 'code', 'type' => 'text', 'label' => __( 'Discount code', 'taselo-popups' ), 'panel' => $message, 'default' => '', 'placeholder' => 'WELCOME10', 'help' => __( 'Create it in your shop first: the notice only shows it.', 'taselo-popups' ) ),
				array( 'key' => 'code_words', 'type' => 'text', 'label' => __( 'Words before it', 'taselo-popups' ), 'panel' => $message, 'default' => '', 'placeholder' => __( 'Your code', 'taselo-popups' ), 'show_if' => array( 'code', array( '!' ) ) ),
				array( 'key' => 'signup', 'type' => 'toggle', 'label' => __( 'Ask for an email address', 'taselo-popups' ), 'panel' => $message, 'default' => false, 'help' => __( 'The addresses stay on your site, in Sign-ups.', 'taselo-popups' ) ),
				array( 'key' => 'signup_name', 'type' => 'toggle', 'label' => __( 'Ask for the name too', 'taselo-popups' ), 'panel' => $message, 'default' => false, 'show_if' => array( 'signup', array( 'true' ) ) ),
				array( 'key' => 'signup_button', 'type' => 'text', 'label' => __( 'Its button', 'taselo-popups' ), 'panel' => $message, 'default' => '', 'placeholder' => __( 'Sign up', 'taselo-popups' ), 'show_if' => array( 'signup', array( 'true' ) ) ),
				array( 'key' => 'signup_consent', 'type' => 'text', 'label' => __( 'What they agree to', 'taselo-popups' ), 'panel' => $message, 'default' => '', 'placeholder' => __( 'I agree to get emails with news and offers. I can stop them at any time.', 'taselo-popups' ), 'show_if' => array( 'signup', array( 'true' ) ), 'help' => __( 'Nobody is signed up without ticking it. Your privacy policy is linked after it.', 'taselo-popups' ) ),
				array( 'key' => 'signup_thanks', 'type' => 'text', 'label' => __( 'Once signed up', 'taselo-popups' ), 'panel' => $message, 'default' => '', 'placeholder' => __( 'Thank you: you are on the list.', 'taselo-popups' ), 'show_if' => array( 'signup', array( 'true' ) ), 'help' => __( 'Who has signed up does not see this notice again.', 'taselo-popups' ) ),
				array( 'key' => 'until', 'type' => 'date', 'label' => __( 'Countdown to', 'taselo-popups' ), 'panel' => $message, 'default' => '', 'help' => __( 'A day and time of your site.', 'taselo-popups' ) ),
				array( 'key' => 'until_time', 'type' => 'text', 'ui' => 'time', 'label' => __( 'At', 'taselo-popups' ), 'panel' => $message, 'default' => '00:00', 'show_if' => array( 'until', array( '!' ) ) ),
				array( 'key' => 'until_words', 'type' => 'text', 'label' => __( 'Words before it', 'taselo-popups' ), 'panel' => $message, 'default' => '', 'placeholder' => __( 'Ends in', 'taselo-popups' ), 'show_if' => array( 'until', array( '!' ) ) ),

				array( 'key' => 'on', 'type' => 'select', 'label' => __( 'It appears', 'taselo-popups' ), 'panel' => $rules, 'choices' => array(
					'load'    => __( 'When the page opens', 'taselo-popups' ),
					'scroll'  => __( 'After scrolling down the page', 'taselo-popups' ),
					'reach'   => __( 'When a part of the page is reached', 'taselo-popups' ),
					'idle'    => __( 'When the visitor stops for a while', 'taselo-popups' ),
					'leave'   => __( 'When the visitor is about to leave', 'taselo-popups' ),
					'click'   => __( 'Only with a click on a button or link', 'taselo-popups' ),
				), 'default' => 'load' ),
				array( 'key' => 'delay', 'type' => 'range', 'label' => __( 'After', 'taselo-popups' ), 'panel' => $rules, 'min' => 0, 'max' => 60, 'unit' => 's', 'default' => 2, 'show_if' => array( 'on', array( 'load' ) ) ),
				array( 'key' => 'scroll', 'type' => 'range', 'label' => __( 'How far down', 'taselo-popups' ), 'panel' => $rules, 'min' => 10, 'max' => 100, 'step' => 5, 'unit' => '%', 'default' => 50, 'show_if' => array( 'on', array( 'scroll' ) ) ),
				array( 'key' => 'idle', 'type' => 'range', 'label' => __( 'Still for', 'taselo-popups' ), 'panel' => $rules, 'min' => 5, 'max' => 120, 'step' => 5, 'unit' => 's', 'default' => 30, 'show_if' => array( 'on', array( 'idle' ) ) ),
				array( 'key' => 'target', 'type' => 'text', 'label' => __( 'Which part', 'taselo-popups' ), 'panel' => $rules, 'default' => '', 'placeholder' => '#prices', 'show_if' => array( 'on', array( 'reach', 'click' ) ), 'help' => __( 'An id or class, such as #prices.', 'taselo-popups' ) ),
				array( 'key' => 'where', 'type' => 'segmented', 'label' => __( 'Where', 'taselo-popups' ), 'panel' => $rules, 'choices' => array( 'all' => __( 'Everywhere', 'taselo-popups' ), 'home' => __( 'Home page', 'taselo-popups' ), 'only' => __( 'Only on', 'taselo-popups' ), 'not' => __( 'Not on', 'taselo-popups' ) ), 'default' => 'all' ),
				array( 'key' => 'who', 'type' => 'segmented', 'label' => __( 'For whom', 'taselo-popups' ), 'panel' => $rules, 'choices' => array( 'all' => __( 'Everyone', 'taselo-popups' ), 'out' => __( 'Visitors', 'taselo-popups' ), 'in' => __( 'Logged in', 'taselo-popups' ) ), 'default' => 'all', 'help' => __( 'Visitors: not logged in.', 'taselo-popups' ) ),
				array( 'key' => 'from', 'type' => 'date', 'label' => __( 'From', 'taselo-popups' ), 'panel' => $rules, 'default' => '', 'help' => __( 'Empty: from now.', 'taselo-popups' ) ),
				array( 'key' => 'to', 'type' => 'date', 'label' => __( 'To', 'taselo-popups' ), 'panel' => $rules, 'default' => '', 'help' => __( 'Empty: until you turn it off.', 'taselo-popups' ) ),
				array( 'key' => 'weekdays', 'type' => 'text', 'label' => __( 'Days of the week', 'taselo-popups' ), 'panel' => $rules, 'default' => '' ),
				array( 'key' => 'hours_from', 'type' => 'text', 'ui' => 'time', 'label' => __( 'From the hour', 'taselo-popups' ), 'panel' => $rules, 'default' => '', 'help' => __( 'Empty: all day.', 'taselo-popups' ) ),
				array( 'key' => 'hours_to', 'type' => 'text', 'ui' => 'time', 'label' => __( 'To the hour', 'taselo-popups' ), 'panel' => $rules, 'default' => '', 'help' => __( 'Past midnight works too: 22:00 to 02:00.', 'taselo-popups' ) ),
				array( 'key' => 'again', 'type' => 'select', 'label' => __( 'Once it is closed', 'taselo-popups' ), 'panel' => $rules, 'choices' => array(
					'sign'  => __( 'It waits in a small sign in the corner', 'taselo-popups' ),
					'page'  => __( 'It comes back on the next page', 'taselo-popups' ),
					'day'   => __( 'It comes back the next day', 'taselo-popups' ),
					'week'  => __( 'It comes back after a week', 'taselo-popups' ),
					'never' => __( 'It does not come back', 'taselo-popups' ),
				), 'default' => 'day' ),

				array( 'key' => 'active', 'type' => 'toggle', 'label' => __( 'On the site', 'taselo-popups' ), 'panel' => $use, 'default' => true, 'help' => __( 'Off: it waits here until you turn it on.', 'taselo-popups' ) ),
			),
			array(
				'layout'  => $layout,
				'scene'   => $scene,
				'moving'  => $moving,
				'texts'   => $texts,
				'page'    => $page,
				'message' => $message,
				'rules'   => $rules,
				'use'     => $use,
			)
		);
	}

	/** The options that are a design: what a style keeps. @return string[] */
	public static function style_keys(): array {
		return array( 'bg', 'ink', 'accent', 'veil', 'shadow', 'size', 'buttons', 'radius' );
	}

	/**
	 * Quick styles: looks made of options that exist, three for each layout (layout.php: looks). A look is for the whole
	 * notice, on every screen; the panel offers those of the layout of the screen shown.
	 *
	 * @return array<string, array{label: string, values: array<string, mixed>}>
	 */
	public static function looks(): array {
		return (array) apply_filters(
			'taselo_popups_looks',
			array(
				'paper' => array( 'label' => __( 'Paper', 'taselo-popups' ), 'values' => array( 'bg' => '#ffffff', 'accent' => '#0a0a0a', 'radius' => 12, 'buttons' => 'soft' ) ),
				'amber' => array( 'label' => __( 'Amber', 'taselo-popups' ), 'values' => array( 'bg' => '#f59e0b', 'accent' => '#0a0a0a', 'radius' => 16 ) ),
				'sale'  => array( 'label' => __( 'Sale', 'taselo-popups' ), 'values' => array( 'bg' => '#dc2626', 'accent' => '#ffffff', 'radius' => 4, 'buttons' => 'square' ) ),
				'slate' => array( 'label' => __( 'Slate', 'taselo-popups' ), 'values' => array( 'bg' => '#334155', 'accent' => '#38bdf8', 'radius' => 8, 'buttons' => 'soft' ) ),
				'mint'  => array( 'label' => __( 'Mint', 'taselo-popups' ), 'values' => array( 'bg' => '#ecfdf5', 'ink' => '#064e3b', 'accent' => '#059669', 'radius' => 14 ) ),
				'ocean' => array( 'label' => __( 'Ocean', 'taselo-popups' ), 'values' => array( 'bg' => '#1e3a8a', 'accent' => '#fbbf24', 'radius' => 12 ) ),
				'blush' => array( 'label' => __( 'Blush', 'taselo-popups' ), 'values' => array( 'bg' => '#fdf2f8', 'ink' => '#831843', 'accent' => '#db2777', 'radius' => 20 ) ),
				'plum'  => array( 'label' => __( 'Plum', 'taselo-popups' ), 'values' => array( 'bg' => '#3b0764', 'accent' => '#f0abfc', 'radius' => 20 ) ),
				'cafe'  => array( 'label' => __( 'Café', 'taselo-popups' ), 'values' => array( 'bg' => '#fdf6ec', 'ink' => '#4b3a28', 'accent' => '#b45309', 'radius' => 10, 'buttons' => 'soft' ) ),
				'chalk' => array( 'label' => __( 'Chalkboard', 'taselo-popups' ), 'values' => array( 'bg' => '#1f2937', 'accent' => '#ffffff', 'radius' => 0, 'buttons' => 'square', 'shadow' => false ) ),
				'kraft' => array( 'label' => __( 'Kraft', 'taselo-popups' ), 'values' => array( 'bg' => '#d6b98c', 'ink' => '#3f2d16', 'accent' => '#3f2d16', 'radius' => 6, 'buttons' => 'soft' ) ),
			)
		);
	}

	/** The quick styles of a layout, as the panel offers them. @return array<int, array{key: string, label: string, values: object}> */
	public static function looks_of( array $layout ): array {
		$all  = self::looks();
		$keys = self::style_keys();
		$out  = array();
		foreach ( (array) ( $layout['looks'] ?? array() ) as $key ) {
			if ( is_string( $key ) && isset( $all[ $key ]['values'] ) ) {
				$out[] = array(
					'key'    => $key,
					'label'  => (string) $all[ $key ]['label'],
					'values' => (object) array_intersect_key( (array) $all[ $key ]['values'], array_flip( $keys ) ),
				);
			}
		}
		return $out;
	}

	public function sanitize( array $data, array $before = array() ): array {
		return $this->clean( $data );
	}

	/** The data of a notice, cleaned. Saves nothing. */
	public function clean( array $data ): array {
		$out = self::one_layout( Framework\Options::resolve( $this->options(), array(), Framework\Screens::before( $data ) ) );
		// The message keeps its lines, and a few marks: bold, italic, links.
		$out['text'] = mb_substr( trim( wp_kses( str_replace( "\r", '', (string) ( $data['text'] ?? '' ) ), self::marks() ) ), 0, 3000 );
		foreach ( array( 'title' => 120, 'button' => 60, 'button2' => 60, 'picture_alt' => 200, 'until_words' => 60, 'target' => 120, 'hint_at' => 120, 'form' => 300, 'code' => 40, 'code_words' => 60, 'signup_button' => 40, 'signup_consent' => 300, 'signup_thanks' => 160 ) as $key => $most ) {
			$out[ $key ] = mb_substr( (string) $out[ $key ], 0, $most );
		}
		$out['code']       = (string) preg_replace( '~\s+~', '', $out['code'] ); // a code has no spaces
		$days              = array_unique( str_split( (string) preg_replace( '~[^1-7]~', '', (string) $out['weekdays'] ) ) );
		sort( $days );
		$out['weekdays']   = 7 === count( $days ) ? '' : implode( '', $days ); // all seven: every day, as none
		foreach ( array( 'hours_from', 'hours_to' ) as $key ) {
			$out[ $key ] = preg_match( '~^([01]\d|2[0-3]):[0-5]\d$~', (string) $out[ $key ] ) ? $out[ $key ] : '';
		}
		$out['until_time'] = preg_match( '~^([01]\d|2[0-3]):[0-5]\d$~', (string) $out['until_time'] ) ? $out['until_time'] : '00:00';
		$out['target']     = (string) preg_replace( '~[^\w\s#.,:>\[\]="\'-]~u', '', $out['target'] ); // a CSS selector, no more
		$out['hint_at']    = (string) preg_replace( '~[^\w\s#.,:>\[\]="\'-]~u', '', $out['hint_at'] );
		$out['form']       = preg_match( '~^\[[a-z0-9_-]+(\s[^\[\]]*)?\]$~i', trim( $out['form'] ) ) ? trim( $out['form'] ) : ''; // one shortcode
		$out['video']      = '' !== self::youtube( (string) $out['video'] ) ? $out['video'] : '';
		$places            = array();
		foreach ( array_slice( (array) ( $data['places'] ?? array() ), 0, 100 ) as $place ) {
			$kind = is_array( $place ) && in_array( $place['kind'] ?? '', array( 'post', 'term' ), true ) ? $place['kind'] : '';
			$id   = is_array( $place ) ? absint( $place['id'] ?? 0 ) : 0;
			if ( '' !== $kind && $id ) {
				$places[ $kind . $id ] = array( 'kind' => $kind, 'id' => $id, 'label' => mb_substr( sanitize_text_field( (string) ( $place['label'] ?? '' ) ), 0, 120 ) );
			}
		}
		$out['places'] = array_values( $places );
		return $out;
	}

	/** The marks a message may have. */
	private static function marks(): array {
		return array(
			'a'      => array( 'href' => true ),
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'br'     => array(),
		);
	}

	/** The id of a YouTube video from its address; empty when it is not one. */
	public static function youtube( string $url ): string {
		return preg_match( '~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([\w-]{11})~', $url, $m ) ? $m[1] : '';
	}

	protected function register(): void {
		add_action( 'init', array( Notice_Store::class, 'types' ), 1 );
		add_filter( 'map_meta_cap', array( Notice_Store::class, 'caps' ), 10, 4 );
		( new Editor( $this ) )->register();
		$this->site = new Site( $this );
		$this->site->register();
		( new Visitors( $this ) )->register();
		People::register();
		Logo::register();
		add_action( 'elementor/widgets/register', fn( $widgets ) => $widgets->register( new Elementor_Widget() ) );
		add_action(
			'elementor/elements/categories_registered',
			static fn( $elements ) => $elements->add_category( 'taselo', array( 'title' => 'Taselo' ) )
		);
		Cover::register();
		Uses::register();
		// A notice needs nothing of the shared files of Taselo: not the engine of the blocks, nor their base styles.
		// The block and the shortcode still load the base themselves.
		add_action(
			'init',
			static function (): void {
				foreach ( array( wp_scripts()->query( 'taselo-popups-view' ), wp_styles()->query( 'taselo-popups-style' ) ) as $file ) {
					if ( $file instanceof \_WP_Dependency ) {
						$file->deps = array();
					}
				}
			},
			99
		);
		// The block only chooses the notice: how it looks is chosen in the panel.
		add_filter( 'taselo_block_editor_options', static fn( array $options, string $slug ): array => 'taselo-popups' === $slug ? array() : $options, 10, 2 );
	}

	/**
	 * The layout a notice has on each screen, as visitors see it. A popup that opens at once on a phone comes up
	 * as a sheet: it covers less, and Google prefers it.
	 *
	 * @return array{computer: string, tablet: string, phone: string}
	 */
	public static function screens( array $o ): array {
		$o     = self::one_layout( $o );
		$phone = (string) $o['layout_phone'];
		return array(
			'computer' => (string) $o['layout'],
			'tablet'   => (string) $o['layout_tablet'],
			'phone'    => 'popup' === $phone && 'load' === ( $o['on'] ?? 'load' ) ? 'sheet' : $phone,
		);
	}

	/**
	 * The layout of each screen (Framework\Screens): one for every screen, fitting itself to each, unless the notice
	 * has "A different layout on each screen". A screen can leave it out ('none').
	 */
	public static function one_layout( array $o ): array {
		return Framework\Screens::apply( $o, Layouts::all(), 'popup', true );
	}

	/**
	 * What the options of an add-on's layouts tell the notice, as data-o-<key>: the add-on reads them on the page.
	 *
	 * @param array<string, mixed> $o The options of the notice.
	 */
	private static function more( array $o ): string {
		$out = '';
		foreach ( (array) apply_filters( 'taselo_popups_notice_data', array(), $o ) as $key => $value ) {
			if ( is_scalar( $value ) && '' !== sanitize_key( (string) $key ) ) {
				$out .= ' data-o-' . sanitize_key( (string) $key ) . '="' . esc_attr( (string) $value ) . '"';
			}
		}
		return $out;
	}

	/** White or ink, whichever reads better on a colour. */
	public static function ink_on( string $hex ): string {
		[ $r, $g, $b ] = array_map(
			static function ( string $two ): float {
				$c = hexdec( $two ) / 255;
				return $c <= 0.03928 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
			},
			str_split( substr( $hex, 1 ), 2 )
		);
		$light = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
		return 1.05 / ( $light + 0.05 ) >= 4.5 ? '#ffffff' : '#0a0a0a';
	}

	public static function hex( string $value ): string {
		$hex = (string) sanitize_hex_color( $value );
		return 4 === strlen( $hex ) ? '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex;
	}

	/** The script of the page needs only to know which notice it is: the notice itself is in the HTML. */
	public function inline_envelope( array $envelope ): array {
		return array( 'collection' => $envelope['collection'] );
	}

	/** Placed in a page with the block or the shortcode: the notice as a card in the text, open. */
	public function render_html( array $data, array $opts = array() ): string {
		if ( ! array_filter( array_intersect_key( $data, array_flip( array( 'title', 'text', 'button', 'picture', 'video', 'form', 'code', 'signup', 'until' ) ) ) ) ) {
			return current_user_can( $this->capability() ) ? '<p class="tsl-empty">' . esc_html__( 'This notice is not published yet. Open it in Taselo Popups and choose Publish. Visitors do not see this message.', 'taselo-popups' ) . '</p>' : '';
		}
		$this->site?->words(); // its form is sent from here too
		return $this->notice( $data, (string) ( $opts['_collection'] ?? '' ), 'here' );
	}

	/**
	 * A notice in HTML.
	 *
	 * @param string $id    Its id: for the links that open it, and to remember that a visitor closed it.
	 * @param string $place 'site': over the page, shown by its rules; 'here': a card in the text.
	 */
	/** Notices written from here on keep each form out, in a slot; forms() then fills the slots of the filtered HTML. */
	public function hold_forms(): void {
		$this->hold  = true;
		$this->forms = array();
	}

	/** Fills the slots of hold_forms() with their forms, and stops holding. */
	public function forms( string $html ): string {
		foreach ( $this->forms as $slot => $form ) {
			$html = str_replace( '<span data-slot="' . $slot . '"></span>', $form, $html );
		}
		$this->hold  = false;
		$this->forms = array();
		return $html;
	}

	public function notice( array $data, string $id, string $place = 'site' ): string {
		$o      = array_replace( Framework\Options::resolve( $this->options(), array(), array() ), Framework\Screens::before( $data ) );
		$bg     = self::hex( (string) $o['bg'] ) ?: '#0a0a0a';
		$ink    = self::hex( (string) $o['ink'] ) ?: self::ink_on( $bg );
		$accent = self::hex( (string) $o['accent'] ) ?: '#f59e0b';
		$style  = '--ntc-bg:' . $bg . ';--ntc-ink:' . $ink . ';--ntc-accent:' . $accent . ';--ntc-on:' . self::ink_on( $accent );
		$style .= ';--ntc-radius:' . (int) $o['radius'] . 'px;--ntc-btn:' . ( array( 'soft' => '10px', 'square' => '0px' )[ $o['buttons'] ] ?? '999px' );
		$style .= null !== $o['size'] ? ';--ntc-size:' . (float) $o['size'] . 'px' : '';
		$style .= 'own' === $o['width_fit'] ? ';--ntc-width:' . (int) $o['max_width'] . 'px' : '';
		$style .= 'own' === $o['height_fit'] ? ';--ntc-high:' . (int) $o['max_height'] . 'px' : '';
		$style .= ';--ntc-speed:' . ( array( 'slow' => '36s', 'fast' => '14s' )[ $o['speed'] ] ?? '24s' );
		$dom    = 'tsl-ntc-' . ( '' !== $id ? $id : wp_unique_id() ) . ( 'here' === $place ? '-' . wp_unique_id() : '' );
		$safe   = static fn( string $say ): string => str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), esc_html( $say ) ); // never a shortcode
		$title  = (string) $o['title'];
		$label  = '' !== $title ? $title : wp_strip_all_tags( (string) $o['text'] );
		$label  = mb_substr( '' !== $label ? $label : __( 'Notice', 'taselo-popups' ), 0, 80 );

		$words = '' !== $title ? '<p class="tsl-ntc__title" id="' . $dom . '-t">' . $safe( $title ) . '</p>' : '';
		if ( '' !== trim( (string) $o['text'] ) ) {
			$words .= '<div class="tsl-ntc__text">' . str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), wp_kses( wpautop( (string) $o['text'] ), self::marks() + array( 'p' => array() ) ) ) . '</div>';
		}
		if ( '' !== (string) $o['until'] ) {
			$at     = get_gmt_from_date( $o['until'] . ' ' . $o['until_time'] . ':00', 'c' ); // the time of the site, as everyone's
			$words .= '<p class="tsl-ntc__clock" data-until="' . esc_attr( $at ) . '">' . ( '' !== $o['until_words'] ? '<span>' . $safe( (string) $o['until_words'] ) . '</span> ' : '' ) . '<b></b></p>';
		}
		if ( '' !== (string) $o['code'] ) {
			$code   = (string) $o['code'];
			$words .= '<p class="tsl-ntc__code">' . ( '' !== $o['code_words'] ? '<span>' . $safe( (string) $o['code_words'] ) . '</span> ' : '' )
				/* translators: %s: a discount code, such as WELCOME10. */
				. '<button type="button" class="tsl-ntc__copy" data-copy="' . esc_attr( $code ) . '" aria-label="' . esc_attr( sprintf( __( 'Copy the code %s', 'taselo-popups' ), $code ) ) . '"><b>' . $safe( $code ) . '</b><span class="tsl-ntc__copied" aria-hidden="true">' . esc_html__( 'Copy', 'taselo-popups' ) . '</span></button>'
				. '<span class="tsl-ntc__said" role="status"></span></p>';
		}
		if ( $o['signup'] ) {
			$words .= $this->join_form( $o, $id, $dom, $safe );
		}
		if ( '' !== (string) $o['form'] ) {
			$form = do_shortcode( (string) $o['form'] ); // the form plugin escapes its own
			if ( $this->hold ) {
				$slot                 = 'tsl-form-' . count( $this->forms );
				$this->forms[ $slot ] = $form;
				$form                 = '<span data-slot="' . $slot . '"></span>';
			}
			$words .= '<div class="tsl-ntc__form">' . $form . '</div>';
		}
		$go = '';
		foreach ( array( array( 'button', 'link', '' ), array( 'button2', 'link2', ' is-second' ) ) as [ $b, $l, $class ] ) {
			if ( '' === (string) $o[ $b ] || ( ' is-second' === $class && '' === (string) $o['button'] ) ) {
				continue;
			}
			$go .= '' !== (string) $o[ $l ]
				? '<a class="tsl-ntc__btn' . $class . '" href="' . esc_url( (string) $o[ $l ] ) . '" data-go>' . $safe( (string) $o[ $b ] ) . '</a>'
				: '<button type="button" class="tsl-ntc__btn' . $class . '" data-close>' . $safe( (string) $o[ $b ] ) . '</button>';
		}
		$words .= '' !== $go ? '<p class="tsl-ntc__go">' . $go . '</p>' : '';

		$media = '';
		if ( '' !== (string) $o['picture'] ) {
			$media = '<figure class="tsl-ntc__pic"><img src="' . esc_url( (string) $o['picture'] ) . '" alt="' . esc_attr( (string) $o['picture_alt'] ) . '" loading="lazy" decoding="async"></figure>';
		} elseif ( '' !== self::youtube( (string) $o['video'] ) ) {
			$media = '<div class="tsl-ntc__video" data-video="' . esc_attr( 'https://www.youtube-nocookie.com/embed/' . self::youtube( (string) $o['video'] ) . '?rel=0' ) . '" data-title="' . esc_attr( $label ) . '"></div>';
		}
		// For Ticker: the words again, twice, running.
		$line = trim( $title . ( '' !== $title && '' !== (string) $o['text'] ? ' · ' : '' ) . wp_strip_all_tags( (string) strtok( str_replace( "\n\n", "\x1e", (string) $o['text'] ), "\x1e" ) ) );
		$run  = '' !== $line ? '<div class="tsl-ntc__run" aria-hidden="true"><div class="tsl-ntc__track"><span>' . $safe( $line ) . '</span><span>' . $safe( $line ) . '</span></div></div><button type="button" class="tsl-ntc__pause" aria-pressed="false" aria-label="' . esc_attr__( 'Stop the words', 'taselo-popups' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6v12M15 6v12"/></svg></button>' : '';
		$x    = '<button type="button" class="tsl-ntc__x" data-close aria-label="' . esc_attr__( 'Close', 'taselo-popups' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>';
		$box  = '<div class="tsl-ntc__box" role="region" aria-label="' . esc_attr( $label ) . '"' . ( '' !== $title ? ' aria-labelledby="' . $dom . '-t"' : '' ) . ' tabindex="-1">' . $x . $run . $media . '<div class="tsl-ntc__words">' . $words . '</div></div>';

		$shown = self::screens( $o );
		$attrs = ' data-computer="' . esc_attr( $shown['computer'] ) . '" data-tablet="' . esc_attr( $shown['tablet'] ) . '" data-phone="' . esc_attr( $shown['phone'] ) . '"'
			. ' data-side="' . esc_attr( (string) $o['side'] ) . '" data-place="' . esc_attr( (string) $o['place'] ) . '" data-words="' . esc_attr( (string) $o['words_at'] ) . '" data-edge="' . esc_attr( (string) $o['edge'] ) . '" data-shape="' . esc_attr( (string) $o['shape'] ) . '" data-shape-bar="' . esc_attr( (string) $o['shape_bar'] ) . '" data-shape-edge="' . esc_attr( (string) $o['shape_edge'] ) . '" data-shape-side="' . esc_attr( (string) $o['shape_side'] ) . '" data-motion="' . esc_attr( (string) $o['motion'] ) . '" data-pic="' . esc_attr( '' !== (string) $o['picture'] ? (string) $o['picture_place'] : 'none' ) . '"'
			. ( '' !== (string) $o['hint_at'] ? ' data-at="' . esc_attr( (string) $o['hint_at'] ) . '"' : '' ) . self::more( $o ) . ( $o['veil'] ? '' : ' data-clear=""' ) . ( $o['shadow'] ? '' : ' data-flat=""' );
		if ( 'here' === $place ) {
			return '<div class="tsl-ntc tsl-ntc--here" id="' . esc_attr( $dom ) . '" style="' . esc_attr( $style ) . '"' . $attrs . '>' . $box . '</div>';
		}
		$rules = array(
			'id'    => $id,
			'on'    => (string) $o['on'],
			'delay' => (int) $o['delay'],
			'scroll' => (int) $o['scroll'],
			'idle'  => (int) $o['idle'],
			'target' => (string) $o['target'],
			'who'   => (string) $o['who'],
			'from'  => (string) $o['from'],
			'to'    => (string) $o['to'],
			'again' => (string) $o['again'],
			'days'  => (string) $o['weekdays'],
			'hours' => array( (string) $o['hours_from'], (string) $o['hours_to'] ),
			'stops' => array_values( array_intersect( array_values( $shown ), Layouts::stops() ) ),
		);
		$sign = 'sign' === $o['again'] ? '<button type="button" class="tsl-ntc__sign" hidden style="' . esc_attr( $style ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: the heading or the first words of a notice. */ __( 'Open again: %s', 'taselo-popups' ), $label ) ) . '" title="' . esc_attr( $label ) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg></button>' : '';
		return '<div class="tsl-ntc" id="' . esc_attr( $dom ) . '" hidden style="' . esc_attr( $style ) . '"' . $attrs . ' data-rules="' . esc_attr( (string) wp_json_encode( $rules ) ) . '"><div class="tsl-ntc__veil" data-close></div>' . $box . '</div>' . $sign;
	}

	/**
	 * The form that asks for an email address: the address, the name if asked, and the box to tick. It is sent to the
	 * site (Visitors::join), and the address is kept there, in Sign-ups.
	 *
	 * @param callable $safe Words as text, never a shortcode.
	 */
	private function join_form( array $o, string $id, string $dom, callable $safe ): string {
		$consent = '' !== (string) $o['signup_consent'] ? (string) $o['signup_consent'] : __( 'I agree to get emails with news and offers. I can stop them at any time.', 'taselo-popups' );
		$button  = '' !== (string) $o['signup_button'] ? (string) $o['signup_button'] : __( 'Sign up', 'taselo-popups' );
		$thanks  = '' !== (string) $o['signup_thanks'] ? (string) $o['signup_thanks'] : __( 'Thank you: you are on the list.', 'taselo-popups' );
		$policy  = get_privacy_policy_url();
		$field   = static fn( string $name, string $type, string $label, string $auto, int $most, bool $needed ): string => '<label class="tsl-ntc__field"><span class="tsl-ntc__hide">' . esc_html( $label ) . '</span><input type="' . $type . '" name="' . $name . '" placeholder="' . esc_attr( $label ) . '" autocomplete="' . $auto . '" maxlength="' . $most . '"' . ( $needed ? ' required aria-required="true"' : '' ) . '></label>';
		return '<form class="tsl-ntc__join" data-join="' . esc_attr( '' !== $id ? $id : 'preview' ) . '" novalidate>'
			. '<div class="tsl-ntc__fields">'
			. ( $o['signup_name'] ? $field( 'name', 'text', __( 'Your name', 'taselo-popups' ), 'given-name', 80, false ) : '' )
			. $field( 'email', 'email', __( 'Your email address', 'taselo-popups' ), 'email', 190, true )
			. '<button type="submit" class="tsl-ntc__btn">' . $safe( $button ) . '</button>'
			. '</div>'
			. '<label class="tsl-ntc__agree"><input type="checkbox" name="agree" value="1" required aria-required="true"><span>' . $safe( $consent ) . '</span></label>'
			. ( $policy ? '<p class="tsl-ntc__policy"><a href="' . esc_url( $policy ) . '" target="_blank" rel="noopener">' . esc_html__( 'Privacy policy', 'taselo-popups' ) . '</a></p>' : '' )
			. '<label class="tsl-ntc__trap" aria-hidden="true">' . esc_html__( 'Leave this empty', 'taselo-popups' ) . '<input type="text" name="website" tabindex="-1" autocomplete="off"></label>' // only machines fill it
			. '<p class="tsl-ntc__said" role="status" id="' . esc_attr( $dom ) . '-said"></p>'
			. '<p class="tsl-ntc__thanks" hidden>' . $safe( $thanks ) . '</p>'
			. '</form>';
	}

	public function editor_data( string $collection ): array {
		return ( new Editor( $this ) )->data( $collection );
	}
}
