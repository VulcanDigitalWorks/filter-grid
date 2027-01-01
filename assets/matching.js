// The same rules as includes/matching.php. tests/cases.json checks both.

export const plain = ( text ) => text.trim().normalize( 'NFD' ).replace( /\p{M}/gu, '' ).toLowerCase();

// Any choice within a group, and every group.
export function matches( item, chosen, search ) {
	return Object.entries( chosen ).every( ( [ group, slugs ] ) =>
		! slugs.length || slugs.some( ( slug ) => item.terms[ group ]?.includes( slug ) )
	) && search.split( /\s+/ ).every( ( word ) => item.text.includes( word ) );
}

// How many results a choice leads to, given the choices already made in the other groups.
export const count = ( items, chosen, search, group, slug ) =>
	items.filter( ( item ) => matches( item, { ...chosen, [ group ]: [ slug ] }, search ) ).length;
