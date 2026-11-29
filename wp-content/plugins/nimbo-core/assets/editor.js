/**
 * Editor registration for Nimbo Core's server-rendered blocks.
 * Plain script (no build step): each block previews its live output.
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var SSR = wp.serverSideRender;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var __ = wp.i18n.__;

	var blocks = {
		'nimbo/services-list': { title: __( 'Nimbo services list' ), icon: 'list-view', description: __( 'Every published service, with icon, short description and From price.' ), supports: { html: false, align: [ 'wide', 'full' ] } },
		'nimbo/contact-form': { title: __( 'Nimbo enquiry form' ), icon: 'email', description: __( 'Saves enquiries under Leads and emails you.' ) },
		'nimbo/social-links': { title: __( 'Nimbo social icons' ), icon: 'share', description: __( 'WhatsApp, Instagram and Facebook from Settings → Nimbo.' ) },
		'nimbo/contact-details': { title: __( 'Nimbo contact details' ), icon: 'phone', description: __( 'Email, phone and profile links from Settings → Nimbo.' ) },
		'nimbo/service-price': { title: __( 'Service “From” price' ), icon: 'tag', description: __( 'Shows the From price set on this service.' ), usesContext: [ 'postId', 'postType' ] }
	};

	Object.keys( blocks ).forEach( function ( name ) {
		var cfg = blocks[ name ];
		wp.blocks.registerBlockType( name, {
			apiVersion: 3,
			title: cfg.title,
			icon: cfg.icon,
			category: 'widgets',
			description: cfg.description,
			supports: cfg.supports || { html: false },
			usesContext: cfg.usesContext || [],
			edit: function ( props ) {
				var blockProps = useBlockProps();
				return el(
					'div',
					blockProps,
					el( SSR, {
						block: name,
						attributes: props.attributes,
						urlQueryArgs: props.context && props.context.postId ? { post_id: props.context.postId } : {}
					} )
				);
			},
			save: function () {
				return null;
			}
		} );
	} );
} )( window.wp );
