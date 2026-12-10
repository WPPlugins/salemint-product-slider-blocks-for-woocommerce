/**
 * React mirror of templates/categories/*.php. The three Free templates share
 * their markup; Pro registers others with
 * `salemint.productSlider.editor.registerCategoryTemplatePreview()`.
 */
import { __, _n, sprintf } from '@wordpress/i18n';

const templatePreviews = new Map();

export const registerCategoryTemplatePreview = ( id, Component ) =>
	templatePreviews.set( id, Component );

export const editorApi = { registerCategoryTemplatePreview };

/**
 * Mirrors Categories::count_text().
 *
 * @param {number} count  Number of products.
 * @param {string} format `text` or `brackets`.
 * @return {string} Text.
 */
const countText = ( count, format ) =>
	format === 'brackets'
		? `(${ count.toLocaleString() })`
		: sprintf(
				/* translators: %s: number of products. */
				_n(
					'%s product',
					'%s products',
					count,
					'salemint-product-slider-blocks-for-woocommerce'
				),
				count.toLocaleString()
			);

/**
 * @param {Object} props          Props.
 * @param {Object} props.category Category data from the REST route.
 * @param {Object} props.config   Effective config.
 */
function CategoryCard( { category, config } ) {
	return (
		// Links in the preview don't navigate.
		<a
			className={ `salemint-ps__card salemint-ps__term salemint-ps__term--${ config.categoryTemplate }` }
			href="#category-preview"
		>
			{ config.showImage && (
				<span className="salemint-ps__media">
					<img
						className="salemint-ps__image"
						src={ category.image }
						alt=""
					/>
				</span>
			) }
			<span className="salemint-ps__body">
				<span
					className={ `salemint-ps__term-name${
						config.showName ? '' : ' is-hidden'
					}` }
				>
					{ category.name ||
						__(
							'(no name)',
							'salemint-product-slider-blocks-for-woocommerce'
						) }
				</span>
				{ config.showCount && (
					<span className="salemint-ps__term-count">
						{ countText( category.count, config.countFormat ) }
					</span>
				) }
				{ config.showDescription && category.description && (
					<span className="salemint-ps__term-description">
						{ category.description }
					</span>
				) }
			</span>
		</a>
	);
}

export const getCategoryTemplatePreview = ( id ) =>
	templatePreviews.get( id ) || CategoryCard;
