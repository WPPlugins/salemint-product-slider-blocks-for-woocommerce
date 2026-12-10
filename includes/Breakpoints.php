<?php
/**
 * Responsive breakpoints.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * The tablet and mobile breakpoints (spec 10), in pixels of the slider's own
 * width. The stylesheet has the default values; when the filter changes them,
 * the roots get the CUSTOM_CLASS class, which turns the stylesheet's
 * breakpoint rules off, and css() provides them at the new widths (container
 * query thresholds can't be custom properties).
 */
class Breakpoints {

	/**
	 * Default widths: below `tablet` is tablet, below `mobile` is mobile.
	 *
	 * @since 1.0.0
	 */
	const DEFAULTS = array(
		'tablet' => 1024,
		'mobile' => 600,
	);

	/**
	 * Root class of sliders on a site with custom breakpoints.
	 *
	 * @since 1.0.0
	 */
	const CUSTOM_CLASS = 'salemint-ps--bp-custom';

	/**
	 * Current breakpoints. Values that aren't positive, or a mobile width
	 * that isn't below the tablet one, give the defaults.
	 *
	 * @since 1.0.0
	 *
	 * @return array `tablet` and `mobile` widths.
	 */
	public static function get() {
		/**
		 * Filters the breakpoints, in pixels of the slider's width. Add the
		 * filter before `init`. Free reads `tablet` and `mobile`.
		 *
		 * @param array $breakpoints `tablet` and `mobile` widths.
		 *
		 * @since 1.0.0
		 */
		$filtered = (array) apply_filters( 'salemint_product_slider_breakpoints', self::DEFAULTS );

		$tablet = (int) ( $filtered['tablet'] ?? 0 );
		$mobile = (int) ( $filtered['mobile'] ?? 0 );

		if ( $mobile <= 0 || $tablet <= $mobile ) {
			return self::DEFAULTS;
		}

		return array(
			'tablet' => $tablet,
			'mobile' => $mobile,
		);
	}

	/**
	 * Whether the widths differ from the stylesheet's.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function is_custom() {
		return self::get() !== self::DEFAULTS;
	}

	/**
	 * The stylesheet's breakpoint rules at custom widths. style.scss has the
	 * same rules for the default widths; keep them in step.
	 *
	 * @since 1.0.0
	 *
	 * @return string Empty with the default widths.
	 */
	public static function css() {
		if ( ! self::is_custom() ) {
			return '';
		}

		$widths = self::get();
		$tablet = $widths['tablet'];
		$mobile = $widths['mobile'];

		$root       = '.' . self::CUSTOM_CLASS;
		$cells      = ':where(' . $root . ') :where(.salemint-ps__track,.salemint-ps__grid)';
		$tablet_max = ( $tablet - 0.02 ) . 'px';
		$mobile_max = ( $mobile - 0.02 ) . 'px';

		$ranges = array(
			't' => $cells . '{--salemint-ps-columns:var(--salemint-ps-cols-t,2);--salemint-ps-gap-size:var(--salemint-ps-gap-t,16px);--salemint-ps-peek-size:var(--salemint-ps-peek-t,0)}',
			'm' => $cells . '{--salemint-ps-columns:var(--salemint-ps-cols-m,1);--salemint-ps-gap-size:var(--salemint-ps-gap-m,12px);--salemint-ps-peek-size:var(--salemint-ps-peek-m,0)}',
		);

		$columns = '(max-width:' . $tablet_max . '){' . $ranges['t'] . '}';
		$phones  = '(max-width:' . $mobile_max . '){' . $ranges['m'] . '}';

		$css = '@container ' . $columns . '@container ' . $phones
			. '@supports not (container-type:inline-size){@media ' . $columns . '@media ' . $phones . '}';

		// Navigation space of sliders that fit at a width (before JS).
		$queries = array(
			'd' => '(min-width:' . $tablet . 'px)',
			't' => '(min-width:' . $mobile . 'px) and (max-width:' . $tablet_max . ')',
			'm' => '(max-width:' . $mobile_max . ')',
		);

		foreach ( $queries as $device => $query ) {
			$fits = $root . '.salemint-ps--fits-' . $device . ':not(.is-ready)';
			$css .= '@container ' . $query . '{'
				. $fits . ' :is(.salemint-ps__dots,.salemint-ps__toggle.salemint-ps__toggle){display:none}'
				. $fits . ' .salemint-ps__viewport{margin-block:0}}';
		}

		// Outside arrows move out from the tablet width up (spec 09).
		$outside = $root . '.salemint-ps--arrows-sides-outside:not(.is-tight,.alignfull)';
		$offset  = '{inset-inline-%s:calc(-1 * var(--salemint-ps-arrow-width) - 8px)}';

		return $css . '@container ' . $queries['d'] . '{'
			. $outside . ' .salemint-ps__arrow--prev' . sprintf( $offset, 'start' )
			. $outside . ' .salemint-ps__arrow--next' . sprintf( $offset, 'end' )
			. '}';
	}
}
