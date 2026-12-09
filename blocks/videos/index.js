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

	// Set by PHP.
	var data = window.devenziVideoBlockData || { galleries: [], adminUrl: '', studio: '' };
	// Old shortcode names of renamed galleries: [ old => current ].
	var aliases = data.aliases || {};
	function current( slug ) {
		return Object.prototype.hasOwnProperty.call( aliases, slug ) ? aliases[ slug ] : slug;
	}

	// Full-screen iframe over the editor; the studio posts "saved" and "close" back.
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

	function remember( msg ) {
		if ( ! msg.slug ) {
			return;
		}
		// Renamed in the studio: the old name leaves the list and leads to the new one.
		if ( msg.renamed && msg.renamed !== msg.slug ) {
			data.galleries = data.galleries.filter( function ( g ) {
				return g.slug !== msg.renamed;
			} );
			aliases[ msg.renamed ] = msg.slug;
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

	// What a shortcode says, as block attributes. Sources typed into the shortcode itself (ids, channel, playlist)
	// and galleries this site does not have stay a shortcode: the block could not show them.
	function fromShortcode( text ) {
		var m = /\[(?:devenzi_video|vsfy_videos)\b([^\]]*)\]/.exec( text || '' );
		if ( ! m ) {
			return null;
		}
		var named = {};
		var re = /([a-z_]+)\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s"'\]]+))/gi;
		var a;
		while ( ( a = re.exec( m[ 1 ] ) ) ) {
			named[ a[ 1 ].toLowerCase() ] = undefined !== a[ 2 ] ? a[ 2 ] : ( undefined !== a[ 3 ] ? a[ 3 ] : a[ 4 ] );
		}
		return blockAttributes( named );
	}
	function blockAttributes( named ) {
		named = named || {};
		var slug = current( named.gallery || 'default' );
		var known = data.galleries.some( function ( g ) {
			return g.slug === slug;
		} );
		if ( named.ids || named.channel || named.playlist || ! known ) {
			return null;
		}
		var layouts = [ 'slider', 'playlist', 'grid', 'shorts', 'list', 'single' ];
		return {
			gallery: slug,
			layout: layouts.indexOf( named.layout ) >= 0 ? named.layout : '',
			count: Math.max( 0, parseInt( named.count, 10 ) || 0 )
		};
	}

	wp.blocks.registerBlockType( 'screenroom/videos', {
		transforms: {
			from: [
				// A shortcode pasted or typed into the editor becomes the block, with its preview.
				{
					type: 'shortcode',
					tag: [ 'devenzi_video', 'vsfy_videos' ],
					isMatch: function ( attrs ) {
						return !! blockAttributes( attrs && attrs.named );
					},
					attributes: {
						gallery: {
							type: 'string',
							shortcode: function ( attrs ) {
								return ( blockAttributes( attrs.named ) || {} ).gallery || 'default';
							}
						},
						layout: {
							type: 'string',
							shortcode: function ( attrs ) {
								return ( blockAttributes( attrs.named ) || {} ).layout || '';
							}
						},
						count: {
							type: 'number',
							shortcode: function ( attrs ) {
								return ( blockAttributes( attrs.named ) || {} ).count || 0;
							}
						}
					}
				},
				// A "Shortcode" block that is already on the page: "Transform to" offers Screenroom.
				{
					type: 'block',
					blocks: [ 'core/shortcode' ],
					isMatch: function ( attrs ) {
						return !! fromShortcode( attrs.text );
					},
					transform: function ( attrs ) {
						return wp.blocks.createBlock( 'screenroom/videos', fromShortcode( attrs.text ) );
					}
				}
			]
		},
		example: data.galleries.length ? { attributes: { gallery: data.galleries[ 0 ].slug } } : undefined,
		edit: function ( props ) {
			var a = props.attributes;
			var blockProps = useBlockProps();
			// Bumped when the studio closes so ServerSideRender fetches the gallery again.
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
			// A renamed gallery: the block takes its new name. A missing or deleted one falls back to the first.
			var known = galleryOptions.some( function ( o ) {
				return o.value === a.gallery;
			} );
			wp.element.useEffect( function () {
				if ( ! known && current( a.gallery ) !== a.gallery ) {
					props.setAttributes( { gallery: current( a.gallery ) } );
				} else if ( ! known && galleryOptions.length ) {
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
						help: __( 'Handy when the same gallery should be compact on the home page and complete on the video page. Single videos of the gallery come on top of this number.', 'screenroom' ),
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
