( function ( wp ) {
    var el = wp.element.createElement;
    var __ = wp.i18n.__;
    var InspectorControls = wp.blockEditor.InspectorControls;
    var PanelBody = wp.components.PanelBody;
    var ToggleControl = wp.components.ToggleControl;
    var RangeControl = wp.components.RangeControl;
    var SelectControl = wp.components.SelectControl;
    var TextControl = wp.components.TextControl;
    var Spinner = wp.components.Spinner;
    var useSelect = wp.data.useSelect;
    var ServerSideRender = wp.serverSideRender;

    wp.blocks.registerBlockType( 'grid-plus-dge/grid-post', {
        title: __( 'Grid Post (DGE)', 'grid-plus-dge' ),
        icon: 'screenoptions',
        category: 'widgets',
        attributes: {
            headingText: { type: 'string', default: '' },
            postType: { type: 'string', default: 'post' },
            taxonomy: { type: 'string', default: 'category' },
            terms: { type: 'array', default: [] },
            postsPerPage: { type: 'number', default: 9 },
            offset: { type: 'number', default: 0 },
            includeIds: { type: 'string', default: '' },
            excludeIds: { type: 'string', default: '' },
            stickyMode: { type: 'string', default: 'ignore' },
            order: { type: 'string', default: 'DESC' },
            orderBy: { type: 'string', default: 'date' },
            columns: { type: 'number', default: 3 },
            columnsTablet: { type: 'number', default: 2 },
            columnsMobile: { type: 'number', default: 1 },
            gap: { type: 'number', default: 16 },
            layoutStyle: { type: 'string', default: 'default' },
            cardStyle: { type: 'string', default: 'border' },
            equalHeight: { type: 'boolean', default: false },
            showImage: { type: 'boolean', default: true },
            imageSize: { type: 'string', default: 'medium' },
            imageLink: { type: 'boolean', default: true },
            imageRatio: { type: 'string', default: 'auto' },
            showTitle: { type: 'boolean', default: true },
            titleTag: { type: 'string', default: 'h3' },
            titleLink: { type: 'boolean', default: true },
            openNewTab: { type: 'boolean', default: false },
            showExcerpt: { type: 'boolean', default: true },
            excerptLength: { type: 'number', default: 22 },
            showDate: { type: 'boolean', default: false },
            showAuthor: { type: 'boolean', default: false },
            showCategories: { type: 'boolean', default: false },
            showTags: { type: 'boolean', default: false },
            showComments: { type: 'boolean', default: false },
            metaPosition: { type: 'string', default: 'top' },
            showCustomField: { type: 'boolean', default: false },
            customFieldKey: { type: 'string', default: '' },
            customFieldLabel: { type: 'string', default: '' },
            showReadMore: { type: 'boolean', default: false },
            readMoreText: { type: 'string', default: 'Leer más' },
            enablePaging: { type: 'boolean', default: false },
            queryVar: { type: 'string', default: 'gpdge_page' },
            paginationType: { type: 'string', default: 'numbers' },
            noResultsText: { type: 'string', default: '' }
        },
        edit: function ( props ) {
            var attrs = props.attributes;
            var setAttributes = props.setAttributes;

            var postTypes = useSelect( function ( select ) {
                var pts = select( 'core' ).getPostTypes( { per_page: -1 } );
                if ( ! pts ) return null;
                return pts
                    .filter( function ( pt ) { return pt.viewable; } )
                    .map( function ( pt ) { return { label: pt.labels.singular_name, value: pt.slug }; } );
            }, [] );

            var taxonomies = useSelect( function ( select ) {
                var txs = select( 'core' ).getTaxonomies( { per_page: -1 } );
                if ( ! txs ) return null;
                return txs
                    .filter( function ( tx ) { return tx.types && tx.types.indexOf( attrs.postType ) !== -1; } )
                    .map( function ( tx ) { return { label: tx.name, value: tx.slug }; } );
            }, [ attrs.postType ] );

            var terms = useSelect( function ( select ) {
                if ( ! attrs.taxonomy ) return null;
                return select( 'core' ).getEntityRecords( 'taxonomy', attrs.taxonomy, { per_page: 100 } );
            }, [ attrs.taxonomy ] );

            var termOptions = ( terms || [] ).map( function ( t ) {
                return { label: t.name, value: t.id };
            } );

            var inspector = el(
                InspectorControls,
                null,
                el(
                    PanelBody,
                    { title: __( 'Consulta', 'grid-plus-dge' ), initialOpen: true },
                    el( TextControl, {
                        label: __( 'Heading Text', 'grid-plus-dge' ),
                        value: attrs.headingText,
                        onChange: function ( v ) { setAttributes( { headingText: v } ); }
                    } ),
                    ! postTypes
                        ? el( Spinner, null )
                        : el( SelectControl, {
                            label: __( 'Post Type', 'grid-plus-dge' ),
                            value: attrs.postType,
                            options: postTypes,
                            onChange: function ( v ) { setAttributes( { postType: v, terms: [] } ); }
                        } ),
                    ! taxonomies
                        ? el( Spinner, null )
                        : el( SelectControl, {
                            label: __( 'Taxonomía', 'grid-plus-dge' ),
                            value: attrs.taxonomy,
                            options: taxonomies,
                            onChange: function ( v ) { setAttributes( { taxonomy: v, terms: [] } ); }
                        } ),
                    el( SelectControl, {
                        multiple: true,
                        label: __( 'Términos', 'grid-plus-dge' ),
                        value: attrs.terms,
                        options: termOptions,
                        onChange: function ( v ) {
                            var arr = Array.isArray( v ) ? v : [ v ];
                            setAttributes( { terms: arr.map( function ( n ) { return parseInt( n, 10 ); } ) } );
                        }
                    } ),
                    el( RangeControl, {
                        label: __( 'Posts por página', 'grid-plus-dge' ),
                        value: attrs.postsPerPage,
                        min: 1,
                        max: 50,
                        onChange: function ( v ) { setAttributes( { postsPerPage: v } ); }
                    } ),
                    el( RangeControl, {
                        label: __( 'Offset', 'grid-plus-dge' ),
                        value: attrs.offset,
                        min: 0,
                        max: 200,
                        onChange: function ( v ) { setAttributes( { offset: v } ); }
                    } ),
                    el( TextControl, {
                        label: __( 'Include IDs', 'grid-plus-dge' ),
                        help: __( 'Ej: 12,34,56 (deja vacío para no forzar)', 'grid-plus-dge' ),
                        value: attrs.includeIds,
                        onChange: function ( v ) { setAttributes( { includeIds: v } ); }
                    } ),
                    el( TextControl, {
                        label: __( 'Exclude IDs', 'grid-plus-dge' ),
                        help: __( 'Ej: 10,11,12', 'grid-plus-dge' ),
                        value: attrs.excludeIds,
                        onChange: function ( v ) { setAttributes( { excludeIds: v } ); }
                    } ),
                    el( SelectControl, {
                        label: __( 'Sticky posts', 'grid-plus-dge' ),
                        value: attrs.stickyMode,
                        options: [
                            { label: __( 'Ignore (default)', 'grid-plus-dge' ), value: 'ignore' },
                            { label: __( 'Include', 'grid-plus-dge' ), value: 'include' },
                            { label: __( 'Only sticky', 'grid-plus-dge' ), value: 'only' }
                        ],
                        onChange: function ( v ) { setAttributes( { stickyMode: v } ); }
                    } ),
                    el( SelectControl, {
                        label: __( 'Ordenar por', 'grid-plus-dge' ),
                        value: attrs.orderBy,
                        options: [
                            { label: 'date', value: 'date' },
                            { label: 'title', value: 'title' },
                            { label: 'modified', value: 'modified' },
                            { label: 'menu_order', value: 'menu_order' },
                            { label: 'rand', value: 'rand' }
                        ],
                        onChange: function ( v ) { setAttributes( { orderBy: v } ); }
                    } ),
                    el( SelectControl, {
                        label: __( 'Orden', 'grid-plus-dge' ),
                        value: attrs.order,
                        options: [
                            { label: 'DESC', value: 'DESC' },
                            { label: 'ASC', value: 'ASC' }
                        ],
                        onChange: function ( v ) { setAttributes( { order: v } ); }
                    } )
                ),
                el(
                    PanelBody,
                    { title: __( 'Diseño', 'grid-plus-dge' ), initialOpen: false },
                    el( SelectControl, {
                        label: __( 'Layout', 'grid-plus-dge' ),
                        value: attrs.layoutStyle,
                        options: [
                            { label: 'default', value: 'default' },
                            { label: 'editorial-datebar', value: 'editorial-datebar' },
                            { label: 'efemerides-destacado', value: 'efemerides-destacado' }
                        ],
                        onChange: function ( v ) { setAttributes( { layoutStyle: v } ); }
                    } ),
                    el( RangeControl, {
                        label: __( 'Columnas', 'grid-plus-dge' ),
                        value: attrs.columns,
                        min: 1,
                        max: 6,
                        onChange: function ( v ) { setAttributes( { columns: v } ); }
                    } ),
                    el( RangeControl, {
                        label: __( 'Columnas (Tablet)', 'grid-plus-dge' ),
                        value: attrs.columnsTablet,
                        min: 1,
                        max: 6,
                        onChange: function ( v ) { setAttributes( { columnsTablet: v } ); }
                    } ),
                    el( RangeControl, {
                        label: __( 'Columnas (Mobile)', 'grid-plus-dge' ),
                        value: attrs.columnsMobile,
                        min: 1,
                        max: 6,
                        onChange: function ( v ) { setAttributes( { columnsMobile: v } ); }
                    } ),
                    el( RangeControl, {
                        label: __( 'Gap (px)', 'grid-plus-dge' ),
                        value: attrs.gap,
                        min: 0,
                        max: 60,
                        onChange: function ( v ) { setAttributes( { gap: v } ); }
                    } ),
                    el( SelectControl, {
                        label: __( 'Card style', 'grid-plus-dge' ),
                        value: attrs.cardStyle,
                        options: [
                            { label: 'border', value: 'border' },
                            { label: 'boxed', value: 'boxed' },
                            { label: 'shadow', value: 'shadow' },
                            { label: 'none', value: 'none' }
                        ],
                        onChange: function ( v ) { setAttributes( { cardStyle: v } ); }
                    } ),
                    el( ToggleControl, {
                        label: __( 'Equal height cards', 'grid-plus-dge' ),
                        checked: attrs.equalHeight,
                        onChange: function ( v ) { setAttributes( { equalHeight: v } ); }
                    } ),
                    el( ToggleControl, {
                        label: __( 'Featured Image', 'grid-plus-dge' ),
                        checked: attrs.showImage,
                        onChange: function ( v ) { setAttributes( { showImage: v } ); }
                    } ),
                    attrs.showImage
                        ? el( SelectControl, {
                            label: __( 'Image Size', 'grid-plus-dge' ),
                            value: attrs.imageSize,
                            options: [
                                { label: 'thumbnail', value: 'thumbnail' },
                                { label: 'medium', value: 'medium' },
                                { label: 'large', value: 'large' },
                                { label: 'full', value: 'full' }
                            ],
                            onChange: function ( v ) { setAttributes( { imageSize: v } ); }
                        } )
                        : null,
                    attrs.showImage
                        ? el( SelectControl, {
                            label: __( 'Image Ratio', 'grid-plus-dge' ),
                            value: attrs.imageRatio,
                            options: [
                                { label: 'auto', value: 'auto' },
                                { label: '1:1', value: '1-1' },
                                { label: '4:3', value: '4-3' },
                                { label: '3:2', value: '3-2' },
                                { label: '16:9', value: '16-9' }
                            ],
                            onChange: function ( v ) { setAttributes( { imageRatio: v } ); }
                        } )
                        : null,
                    attrs.showImage
                        ? el( ToggleControl, {
                            label: __( 'Image link', 'grid-plus-dge' ),
                            checked: attrs.imageLink,
                            onChange: function ( v ) { setAttributes( { imageLink: v } ); }
                        } )
                        : null,
                    el( ToggleControl, {
                        label: __( 'Title', 'grid-plus-dge' ),
                        checked: attrs.showTitle,
                        onChange: function ( v ) { setAttributes( { showTitle: v } ); }
                    } ),
                    attrs.showTitle
                        ? el( SelectControl, {
                            label: __( 'Title Tag', 'grid-plus-dge' ),
                            value: attrs.titleTag,
                            options: [
                                { label: 'h2', value: 'h2' },
                                { label: 'h3', value: 'h3' },
                                { label: 'h4', value: 'h4' },
                                { label: 'p', value: 'p' }
                            ],
                            onChange: function ( v ) { setAttributes( { titleTag: v } ); }
                        } )
                        : null,
                    attrs.showTitle
                        ? el( ToggleControl, {
                            label: __( 'Title link', 'grid-plus-dge' ),
                            checked: attrs.titleLink,
                            onChange: function ( v ) { setAttributes( { titleLink: v } ); }
                        } )
                        : null,
                    el( ToggleControl, {
                        label: __( 'Open links in new tab', 'grid-plus-dge' ),
                        checked: attrs.openNewTab,
                        onChange: function ( v ) { setAttributes( { openNewTab: v } ); }
                    } ),
                    el( ToggleControl, {
                        label: __( 'Top Meta: Date', 'grid-plus-dge' ),
                        checked: attrs.showDate,
                        onChange: function ( v ) { setAttributes( { showDate: v } ); }
                    } ),
                    el( ToggleControl, {
                        label: __( 'Top Meta: Author', 'grid-plus-dge' ),
                        checked: attrs.showAuthor,
                        onChange: function ( v ) { setAttributes( { showAuthor: v } ); }
                    } ),
                    el( ToggleControl, {
                        label: __( 'Meta: Categories', 'grid-plus-dge' ),
                        checked: attrs.showCategories,
                        onChange: function ( v ) { setAttributes( { showCategories: v } ); }
                    } ),
                    el( ToggleControl, {
                        label: __( 'Meta: Tags', 'grid-plus-dge' ),
                        checked: attrs.showTags,
                        onChange: function ( v ) { setAttributes( { showTags: v } ); }
                    } ),
                    el( ToggleControl, {
                        label: __( 'Meta: Comments count', 'grid-plus-dge' ),
                        checked: attrs.showComments,
                        onChange: function ( v ) { setAttributes( { showComments: v } ); }
                    } ),
                    el( SelectControl, {
                        label: __( 'Meta position', 'grid-plus-dge' ),
                        value: attrs.metaPosition,
                        options: [
                            { label: __( 'Top', 'grid-plus-dge' ), value: 'top' },
                            { label: __( 'Bottom', 'grid-plus-dge' ), value: 'bottom' }
                        ],
                        onChange: function ( v ) { setAttributes( { metaPosition: v } ); }
                    } ),
                    el( ToggleControl, {
                        label: __( 'Custom Field', 'grid-plus-dge' ),
                        checked: attrs.showCustomField,
                        onChange: function ( v ) { setAttributes( { showCustomField: v } ); }
                    } ),
                    attrs.showCustomField
                        ? el( TextControl, {
                            label: __( 'Custom field key', 'grid-plus-dge' ),
                            value: attrs.customFieldKey,
                            onChange: function ( v ) { setAttributes( { customFieldKey: v } ); }
                        } )
                        : null,
                    attrs.showCustomField
                        ? el( TextControl, {
                            label: __( 'Custom field label (optional)', 'grid-plus-dge' ),
                            value: attrs.customFieldLabel,
                            onChange: function ( v ) { setAttributes( { customFieldLabel: v } ); }
                        } )
                        : null,
                    el( ToggleControl, {
                        label: __( 'Content', 'grid-plus-dge' ),
                        checked: attrs.showExcerpt,
                        onChange: function ( v ) { setAttributes( { showExcerpt: v } ); }
                    } ),
                    attrs.showExcerpt
                        ? el( RangeControl, {
                            label: __( 'Excerpt length (words)', 'grid-plus-dge' ),
                            value: attrs.excerptLength,
                            min: 0,
                            max: 80,
                            onChange: function ( v ) { setAttributes( { excerptLength: v } ); }
                        } )
                        : null,
                    el( ToggleControl, {
                        label: __( 'Read More', 'grid-plus-dge' ),
                        checked: attrs.showReadMore,
                        onChange: function ( v ) { setAttributes( { showReadMore: v } ); }
                    } ),
                    attrs.showReadMore
                        ? el( TextControl, {
                            label: __( 'Read More Text', 'grid-plus-dge' ),
                            value: attrs.readMoreText,
                            onChange: function ( v ) { setAttributes( { readMoreText: v } ); }
                        } )
                        : null,
                    el( ToggleControl, {
                        label: __( 'Pagination', 'grid-plus-dge' ),
                        checked: attrs.enablePaging,
                        onChange: function ( v ) { setAttributes( { enablePaging: v } ); }
                    } ),
                    attrs.enablePaging
                        ? el( TextControl, {
                            label: __( 'Pagination query var', 'grid-plus-dge' ),
                            help: __( 'Ej: gpdge_page (se usará como ?gpdge_page=2)', 'grid-plus-dge' ),
                            value: attrs.queryVar,
                            onChange: function ( v ) { setAttributes( { queryVar: v } ); }
                        } )
                        : null
                )
                ,
                el(
                    PanelBody,
                    { title: __( 'Pagination', 'grid-plus-dge' ), initialOpen: false },
                    el( SelectControl, {
                        label: __( 'Pagination type', 'grid-plus-dge' ),
                        value: attrs.paginationType,
                        options: [
                            { label: __( 'Numbers', 'grid-plus-dge' ), value: 'numbers' },
                            { label: __( 'Prev/Next', 'grid-plus-dge' ), value: 'prevnext' }
                        ],
                        onChange: function ( v ) { setAttributes( { paginationType: v } ); }
                    } )
                ),
                el(
                    PanelBody,
                    { title: __( 'Extra', 'grid-plus-dge' ), initialOpen: false },
                    el( TextControl, {
                        label: __( 'No results text', 'grid-plus-dge' ),
                        value: attrs.noResultsText,
                        onChange: function ( v ) { setAttributes( { noResultsText: v } ); }
                    } )
                )
            );

            var content = el( ServerSideRender, {
                block: 'grid-plus-dge/grid-post',
                attributes: attrs
            } );

            return el( 'div', null, inspector, content );
        },
        save: function () {
            return null;
        }
    } );
} )( window.wp );
