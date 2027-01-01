import { count, matches, plain } from './matching.js';

const calm = matchMedia( '(prefers-reduced-motion: reduce)' );
let grids = 0;

class FilterGrid extends HTMLElement {
	connectedCallback() {
		if ( this.form ) return;
		this.form = this.querySelector( 'form' );
		this.status = this.querySelector( '[role="status"]' );
		this.reset = this.querySelector( '[data-reset]' );
		this.empty = this.querySelector( '.filter-grid__empty' );
		this.boxes = [ ...this.form.querySelectorAll( '[type="checkbox"]' ) ];
		const grid = ++grids;
		this.items = [ ...this.querySelectorAll( 'li[data-terms]' ) ].map( ( node, index ) => {
			node.style.viewTransitionName = `filter-grid-${ grid }-${ index }`;
			return { node, text: node.dataset.search, terms: JSON.parse( node.dataset.terms ) };
		} );

		this.form.addEventListener( 'input', ( event ) => {
			const typing = event.target.type === 'search';
			this.update( { move: ! typing } );
			this.saveAddress( typing );
		} );
		this.form.addEventListener( 'submit', ( event ) => this.submit( event ) );
		this.reset.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			this.fill( new URLSearchParams() );
			this.update( { move: true } );
			this.saveAddress();
			this.form.elements.fg_search.focus();
		} );
		addEventListener( 'popstate', () => this.readAddress() );

		// A cached page may not reflect the address, so read it again.
		this.readAddress();
		this.dataset.ready = '';
	}

	choices() {
		const chosen = {};
		this.boxes.forEach( ( box ) => {
			chosen[ this.group( box ) ] ??= [];
			if ( box.checked ) chosen[ this.group( box ) ].push( box.value );
		} );
		return { chosen, search: plain( this.form.elements.fg_search.value ) };
	}

	group( box ) {
		return box.name.slice( 3, -2 );
	}

	update( { move = false } = {} ) {
		const { chosen, search } = this.choices();
		const shown = this.items.filter( ( item ) => matches( item, chosen, search ) );
		const filtered = search !== '' || Object.values( chosen ).some( ( slugs ) => slugs.length );

		this.boxes.forEach( ( box ) => {
			box.parentElement.querySelector( '.filter-grid__count' ).textContent = count( this.items, chosen, search, this.group( box ), box.value );
		} );
		this.status.textContent = this.status.dataset.text.replace( '%1$d', shown.length ).replace( '%2$d', this.items.length );
		this.reset.hidden = ! filtered;

		const draw = () => {
			this.items.forEach( ( item ) => { item.node.hidden = ! shown.includes( item ); } );
			this.empty.hidden = shown.length > 0;
		};
		if ( move && document.startViewTransition && ! calm.matches ) {
			// The browser cancels the movement if the window is resized. The list still updates.
			document.startViewTransition( draw ).ready.catch( () => {} );
		} else {
			draw();
		}
		return shown;
	}

	submit( event ) {
		event.preventDefault();
		const shown = this.update( { move: true } );
		this.saveAddress();
		// A browser AI agent that used the form as a WebMCP tool gets the results back as data.
		if ( event.agentInvoked ) {
			event.respondWith( Promise.resolve( {
				total: shown.length,
				results: shown.map( ( { node } ) => ( {
					title: node.querySelector( 'h3' ).textContent,
					summary: node.querySelector( 'p' ).textContent,
					url: node.querySelector( 'h3 a' )?.href,
				} ) ),
			} ) );
		}
	}

	// Each choice is a step the Back button can undo. Typing is not.
	saveAddress( replace = false ) {
		const url = new URL( location );
		[ ...url.searchParams.keys() ].filter( ( key ) => this.owns( key ) ).forEach( ( key ) => url.searchParams.delete( key ) );
		new FormData( this.form ).forEach( ( value, key ) => {
			if ( this.owns( key ) && value !== '' ) url.searchParams.append( key, value );
		} );
		if ( url.href !== location.href ) history[ replace ? 'replaceState' : 'pushState' ]( null, '', url );
	}

	owns( key ) {
		return key === 'fg_search' || this.boxes.some( ( box ) => box.name === key );
	}

	readAddress() {
		this.fill( new URLSearchParams( location.search ) );
		this.update();
	}

	fill( params ) {
		this.form.elements.fg_search.value = params.get( 'fg_search' ) ?? '';
		this.boxes.forEach( ( box ) => { box.checked = params.getAll( box.name ).includes( box.value ); } );
	}
}

customElements.define( 'filter-grid', FilterGrid );
