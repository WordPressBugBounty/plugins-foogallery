( function () {
	'use strict';
	window.FOOGALLERY = window.FOOGALLERY || {};
	/* Clone only server templates; unknown tokens stay legacy classes. */
	window.FOOGALLERY.adminIcon = function ( classes, tag = 'span' ) {
		const tokens =
			typeof classes === 'string' ? classes.trim().split( /\s+/ ) : [];
		const icons = tokens.filter( ( token ) =>
			/^dashicons-[a-z0-9-]+$/.test( token )
		);
		const template =
			icons.length === 1
				? document.getElementById( 'foogallery-icon-' + icons[ 0 ] )
				: null;
		let icon =
			template && template.content.firstElementChild
				? template.content.firstElementChild.cloneNode( true )
				: document.createElement( 'span' );
		if ( tag === 'i' || tag === 'div' ) {
			const wrapper = document.createElement( tag );
			wrapper.className = icon.className;
			wrapper.append( ...icon.childNodes );
			icon = wrapper;
		}
		icon.classList.add( 'dashicons' );
		tokens
			.filter( Boolean )
			.forEach( ( token ) => icon.classList.add( token ) );
		icon.setAttribute( 'aria-hidden', 'true' );
		return icon;
	};
	/* React boundary: attach a trusted clone without interpreting HTML. */
	window.FOOGALLERY.adminIconProps = function ( classes ) {
		const icon = window.FOOGALLERY.adminIcon( classes );
		return {
			className: icon.className,
			'aria-hidden': true,
			ref( node ) {
				if ( node ) {
					node.replaceChildren(
						...Array.from( icon.childNodes, ( child ) =>
							child.cloneNode( true )
						)
					);
				}
			},
		};
	};
} )();
