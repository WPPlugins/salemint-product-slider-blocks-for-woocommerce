/**
 * The `sliderId` of a slider block, shared by both blocks.
 */
import { store as blockEditorStore } from '@wordpress/block-editor';
import { useDispatch, useSelect } from '@wordpress/data';
import { useEffect } from '@wordpress/element';

/**
 * `ps-` + 8 random base36 characters (spec 01 §5, `sliderId`).
 *
 * @return {string} Slider id.
 */
export const generateSliderId = () =>
	'ps-' +
	Array.from( window.crypto.getRandomValues( new Uint8Array( 8 ) ), ( b ) =>
		( b % 36 ).toString( 36 )
	).join( '' );

/**
 * Give the block a stable `sliderId`: generate one when empty, and a new
 * one when an earlier block in the same post already uses it (duplicate).
 * Copy-paste into another post keeps the id.
 *
 * @param {Object}                  props               Block props.
 * @param {string}                  props.clientId      Block client id.
 * @param {string}                  props.name          Block name.
 * @param {string}                  props.sliderId      Current id.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 */
export default function useSliderId( {
	clientId,
	name,
	sliderId,
	setAttributes,
} ) {
	const isDuplicate = useSelect(
		( select ) => {
			if ( ! sliderId ) {
				return false;
			}
			const {
				getClientIdsWithDescendants,
				getBlockName,
				getBlockAttributes,
			} = select( blockEditorStore );
			for ( const id of getClientIdsWithDescendants() ) {
				if ( id === clientId ) {
					return false;
				}
				if (
					getBlockName( id ) === name &&
					getBlockAttributes( id )?.sliderId === sliderId
				) {
					return true;
				}
			}
			return false;
		},
		[ clientId, name, sliderId ]
	);

	const { __unstableMarkNextChangeAsNotPersistent: notPersistent } =
		useDispatch( blockEditorStore );

	useEffect( () => {
		if ( ! sliderId || isDuplicate ) {
			notPersistent?.();
			setAttributes( { sliderId: generateSliderId() } );
		}
	}, [ sliderId, isDuplicate ] ); // eslint-disable-line react-hooks/exhaustive-deps
}
