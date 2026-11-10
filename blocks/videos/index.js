( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var BlockControls = wp.blockEditor.BlockControls;
	var ToolbarGroup = wp.components.ToolbarGroup;
	var ToolbarButton = wp.components.ToolbarButton;
	var Button = wp.components.Button;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var RangeControl = wp.components.RangeControl;
	var Placeholder = wp.components.Placeholder;
	var ExternalLink = wp.components.ExternalLink;
	var ServerSideRender = wp.serverSideRender;

	// Provided by PHP: galleries, the settings URL and the studio.
	var data = window.devenziVideoBlockData || { galleries: [], adminUrl: '', studio: '' };

	// The studio as a full-screen layer over the block editor; it reports "saved" and "close".
	function openStudio( slug, onMessage ) {
		var box = document.createElement( 'div' );
		box.setAttribute( 'style', 'position:fixed;inset:0;z-index:100001;background:#eceef2' );
		var frame = document.createElement( 'iframe' );
		frame.title = __( 'Screenroom Studio', 'screenroom' );
		frame.src = data.studio + '&gallery=' + encodeURIComponent( slug || '' ) + '&embed=1';
		frame.setAttribute( 'style', 'display:block;width:100%;height:100%;border:0' );
		box.appendChild( frame );
		function listen( e ) {
			if ( e.origin !== window.location.origin || e.source !== frame.contentWindow || ! e.data || 'devenzi-video-studio' !== e.data.type ) {
				return;
			}
			onMessage( e.data );
			if ( 'close' === e.data.action ) {
				window.removeEventListener( 'message', listen );
				box.remove();
				document.body.style.overflow = '';
			}
		}
		window.addEventListener( 'message', listen );
		document.body.appendChild( box );
		document.body.style.overflow = 'hidden';
		frame.focus();
	}

	// A gallery the studio saved: new ones join the list, renamed ones change their name.
	function remember( msg ) {
		if ( ! msg.slug ) {
			return;
		}
		var known = data.galleries.filter( function ( g ) {
			return g.slug === msg.slug;
		} )[ 0 ];
		if ( known ) {
			known.name = msg.name || known.name;
		} else {
			data.galleries.push( { slug: msg.slug, name: msg.name || msg.slug } );
		}
	}

	wp.blocks.registerBlockType( 'screenroom/videos', {
		// The inserter shows the first gallery as it looks on the page.
		example: data.galleries.length ? { attributes: { gallery: data.galleries[ 0 ].slug } } : undefined,
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = useBlockProps();
			// Counts up when the studio closes, so the gallery is drawn anew.
			var drawn = wp.element.useState( 0 );

			function studio( slug ) {
				openStudio( slug, function ( msg ) {
					remember( msg );
					if ( 'saved' === msg.action && msg.slug && msg.slug !== a.gallery ) {
						props.setAttributes( { gallery: msg.slug } );
					}
					if ( 'close' === msg.action ) {
						drawn[ 1 ]( drawn[ 0 ] + 1 );
					}
				} );
			}

			var galleryOptions = data.galleries.map( function ( g ) {
				return { label: g.name, value: g.slug };
			} );
			// A new block takes the first gallery when there is none called "default".
			var known = galleryOptions.some( function ( o ) {
				return o.value === a.gallery;
			} );
			wp.element.useEffect( function () {
				if ( ! known && galleryOptions.length ) {
					props.setAttributes( { gallery: galleryOptions[ 0 ].value } );
				}
			}, [ known ] );

			var layoutOptions = [
				{ label: __( 'As set in the gallery', 'screenroom' ), value: '' },
				{ label: __( 'Slider', 'screenroom' ), value: 'slider' },
				{ label: __( 'Player with playlist', 'screenroom' ), value: 'playlist' },
				{ label: __( 'Grid', 'screenroom' ), value: 'grid' },
				{ label: __( 'Shorts wall', 'screenroom' ), value: 'shorts' },
				{ label: __( 'Compact list', 'screenroom' ), value: 'list' },
				{ label: __( 'Single video', 'screenroom' ), value: 'single' }
			];

			var inspector = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Videos', 'screenroom' ), initialOpen: true },
					el( SelectControl, {
						label: __( 'Gallery', 'screenroom' ),
						help: __( 'The videos come from this gallery and update themselves.', 'screenroom' ),
						value: a.gallery,
						options: galleryOptions,
						onChange: function ( v ) { props.setAttributes( { gallery: v } ); }
					} ),
					data.studio ? el( 'div', { style: { display: 'flex', flexWrap: 'wrap', gap: '8px' } },
						known ? el( Button, { variant: 'secondary', icon: 'edit', onClick: function () { studio( a.gallery ); } }, __( 'Edit in the studio', 'screenroom' ) ) : null,
						el( Button, { variant: 'tertiary', icon: 'plus', onClick: function () { studio( '' ); } }, __( 'New gallery', 'screenroom' ) )
					) : null,
					! data.studio && data.adminUrl ? el( ExternalLink, { href: data.adminUrl + '&gallery=' + encodeURIComponent( a.gallery ) }, __( 'Edit this gallery', 'screenroom' ) ) : null
				),
				el(
					PanelBody,
					{ title: __( 'Only for this spot', 'screenroom' ), initialOpen: false },
					el( SelectControl, {
						label: __( 'Layout', 'screenroom' ),
						value: a.layout,
						options: layoutOptions,
						onChange: function ( v ) { props.setAttributes( { layout: v } ); }
					} ),
					el( RangeControl, {
						label: __( 'Number of videos (0 = as set in the gallery)', 'screenroom' ),
						help: __( 'Handy when the same gallery should be compact on the home page and complete on the video page.', 'screenroom' ),
						value: a.count,
						min: 0,
						max: 15,
						onChange: function ( v ) { props.setAttributes( { count: v || 0 } ); }
					} )
				)
			);

			var body = galleryOptions.length
				? el( ServerSideRender, { key: drawn[ 0 ], block: 'screenroom/videos', attributes: a } )
				: el( Placeholder, {
					icon: 'video-alt3',
					label: __( 'Screenroom', 'screenroom' ),
					instructions: data.studio ? __( 'No gallery yet – create the first one right here.', 'screenroom' ) : __( 'Create a gallery under “Screenroom” in the admin menu first.', 'screenroom' )
				}, data.studio ? el( Button, { variant: 'primary', onClick: function () { studio( '' ); } }, __( 'Create a gallery', 'screenroom' ) ) : null );

			var toolbar = data.studio && known ? el( BlockControls, null,
				el( ToolbarGroup, null,
					el( ToolbarButton, { icon: 'edit', label: __( 'Edit in the studio', 'screenroom' ), onClick: function () { studio( a.gallery ); } } )
				)
			) : null;

			return el( 'div', blockProps, toolbar, inspector, body );
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
