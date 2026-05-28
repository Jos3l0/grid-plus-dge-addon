<?php
/**
 * Plugin Name: Grid Plus DGE (Addon)
 * Description: Bloque Gutenberg "Grid Post" estilo .
 * Version: 1.3.1
 * Author: Equipo Portal Educativo Gob. de Mendoza
 * License: GPL2+
 * Text Domain: grid-plus-dge
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Grid_Plus_DGE_Addon {
    const VERSION = '1.3.1';
    const BLOCK   = 'grid-plus-dge/grid-post';

    public function __construct() {
        add_action( 'plugins_loaded', array( $this, 'boot' ) );
    }

  public function boot() {
    add_action( 'init', array( $this, 'register_block' ) );
}

    public function register_block() {
        if ( ! function_exists( 'register_block_type' ) ) {
            return;
        }

        $editor_js  = plugin_dir_url( __FILE__ ) . 'assets/js/block-grid-post.js';
        $editor_css = plugin_dir_url( __FILE__ ) . 'assets/css/block-grid-post-editor.css';
        $front_css  = plugin_dir_url( __FILE__ ) . 'assets/css/block-grid-post.css';

        wp_register_script(
            'grid-plus-dge-addon-block',
            $editor_js,
            array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-data', 'wp-core-data', 'wp-i18n', 'wp-server-side-render' ),
            self::VERSION,
            true
        );

        wp_register_style(
            'grid-plus-dge-addon-editor',
            $editor_css,
            array(),
            self::VERSION
        );

        wp_register_style(
            'grid-plus-dge-addon-frontend',
            $front_css,
            array(),
            self::VERSION
        );

        register_block_type(
            self::BLOCK,
            array(
                'api_version'     => 2,
                'editor_script'   => 'grid-plus-dge-addon-block',
                'editor_style'    => 'grid-plus-dge-addon-editor',
                'style'           => 'grid-plus-dge-addon-frontend',
                'render_callback' => array( $this, 'render' ),
                'attributes'      => array(
                    'headingText'   => array( 'type' => 'string',  'default' => '' ),
                    'postType'      => array( 'type' => 'string',  'default' => 'post' ),
                    'taxonomy'      => array( 'type' => 'string',  'default' => 'category' ),
                    'terms'         => array( 'type' => 'array',   'default' => array(), 'items' => array( 'type' => 'number' ) ),
                    'postsPerPage'  => array( 'type' => 'number',  'default' => 9 ),
                    'offset'        => array( 'type' => 'number',  'default' => 0 ),
                    'includeIds'    => array( 'type' => 'string',  'default' => '' ),
                    'excludeIds'    => array( 'type' => 'string',  'default' => '' ),
                    'stickyMode'    => array( 'type' => 'string',  'default' => 'ignore' ),
                    'order'         => array( 'type' => 'string',  'default' => 'DESC' ),
                    'orderBy'       => array( 'type' => 'string',  'default' => 'date' ),
                    'columns'       => array( 'type' => 'number',  'default' => 3 ),
                    'columnsTablet' => array( 'type' => 'number',  'default' => 2 ),
                    'columnsMobile' => array( 'type' => 'number',  'default' => 1 ),
                    'gap'           => array( 'type' => 'number',  'default' => 16 ),
                    'layoutStyle'   => array( 'type' => 'string',  'default' => 'default' ),
                    'cardStyle'     => array( 'type' => 'string',  'default' => 'border' ),
                    'equalHeight'   => array( 'type' => 'boolean', 'default' => false ),
                    'showImage'     => array( 'type' => 'boolean', 'default' => true ),
                    'imageSize'     => array( 'type' => 'string',  'default' => 'medium' ),
                    'imageLink'     => array( 'type' => 'boolean', 'default' => true ),
                    'imageRatio'    => array( 'type' => 'string',  'default' => 'auto' ),
                    'showTitle'     => array( 'type' => 'boolean', 'default' => true ),
                    'titleTag'      => array( 'type' => 'string',  'default' => 'h3' ),
                    'titleLink'     => array( 'type' => 'boolean', 'default' => true ),
                    'openNewTab'    => array( 'type' => 'boolean', 'default' => false ),
                    'showExcerpt'   => array( 'type' => 'boolean', 'default' => true ),
                    'excerptLength' => array( 'type' => 'number',  'default' => 22 ),
                    'showDate'      => array( 'type' => 'boolean', 'default' => false ),
                    'showAuthor'    => array( 'type' => 'boolean', 'default' => false ),
                    'showCategories'=> array( 'type' => 'boolean', 'default' => false ),
                    'showTags'      => array( 'type' => 'boolean', 'default' => false ),
                    'showComments'  => array( 'type' => 'boolean', 'default' => false ),
                    'metaPosition'  => array( 'type' => 'string',  'default' => 'top' ),
                    'showCustomField' => array( 'type' => 'boolean', 'default' => false ),
                    'customFieldKey'  => array( 'type' => 'string',  'default' => '' ),
                    'customFieldLabel'=> array( 'type' => 'string',  'default' => '' ),
                    'showReadMore'  => array( 'type' => 'boolean', 'default' => false ),
                    'readMoreText'  => array( 'type' => 'string',  'default' => 'Leer más' ),
                    'enablePaging'  => array( 'type' => 'boolean', 'default' => false ),
                    'queryVar'      => array( 'type' => 'string',  'default' => 'gpdge_page' ),
                    'paginationType'=> array( 'type' => 'string',  'default' => 'numbers' ),
                    'noResultsText' => array( 'type' => 'string',  'default' => '' ),
                ),
            )
        );

        // Permite paginacion por query var propio (evita depender de ?paged=).
        add_filter( 'query_vars', array( $this, 'register_query_var' ) );
    }

    public function register_query_var( $vars ) {
        $vars[] = 'gpdge_page';
        return $vars;
    }

    public function render( $attributes ) {
        // Si es el layout de efemérides destacadas, usar el método especial
        $layout_style_check = isset( $attributes['layoutStyle'] ) ? sanitize_key( (string) $attributes['layoutStyle'] ) : 'default';
        if ( 'efemerides-destacado' === $layout_style_check ) {
            return $this->render_efemerides_layout_prepare( $attributes );
        }

        $heading = isset( $attributes['headingText'] ) ? sanitize_text_field( (string) $attributes['headingText'] ) : '';

        $post_type = isset( $attributes['postType'] ) ? sanitize_key( $attributes['postType'] ) : 'post';
        $taxonomy  = isset( $attributes['taxonomy'] ) ? sanitize_key( $attributes['taxonomy'] ) : 'category';

        $terms = array();
        if ( ! empty( $attributes['terms'] ) && is_array( $attributes['terms'] ) ) {
            $terms = array_values( array_filter( array_map( 'absint', $attributes['terms'] ) ) );
        }

        $ppp     = isset( $attributes['postsPerPage'] ) ? max( 1, min( 50, absint( $attributes['postsPerPage'] ) ) ) : 9;
        $offset  = isset( $attributes['offset'] ) ? max( 0, absint( $attributes['offset'] ) ) : 0;

        $include_ids = $this->csv_ids_to_array( isset( $attributes['includeIds'] ) ? (string) $attributes['includeIds'] : '' );
        $exclude_ids = $this->csv_ids_to_array( isset( $attributes['excludeIds'] ) ? (string) $attributes['excludeIds'] : '' );

        $sticky_mode = isset( $attributes['stickyMode'] ) ? sanitize_key( (string) $attributes['stickyMode'] ) : 'ignore';
        if ( ! in_array( $sticky_mode, array( 'ignore', 'include', 'only' ), true ) ) {
            $sticky_mode = 'ignore';
        }
        $order   = ( isset( $attributes['order'] ) && in_array( strtoupper( $attributes['order'] ), array( 'ASC', 'DESC' ), true ) ) ? strtoupper( $attributes['order'] ) : 'DESC';
        $orderby = isset( $attributes['orderBy'] ) ? sanitize_key( $attributes['orderBy'] ) : 'date';

        $layout_style   = isset( $attributes['layoutStyle'] ) ? sanitize_key( (string) $attributes['layoutStyle'] ) : 'default';
        if ( ! in_array( $layout_style, array( 'default', 'editorial-datebar', 'efemerides-destacado' ), true ) ) {
            $layout_style = 'default';
        }

        $columns        = isset( $attributes['columns'] ) ? max( 1, min( 6, absint( $attributes['columns'] ) ) ) : 3;
        $columns_tablet = isset( $attributes['columnsTablet'] ) ? max( 1, min( 6, absint( $attributes['columnsTablet'] ) ) ) : min( 2, $columns );
        $columns_mobile = isset( $attributes['columnsMobile'] ) ? max( 1, min( 6, absint( $attributes['columnsMobile'] ) ) ) : 1;
        $gap            = isset( $attributes['gap'] ) ? max( 0, min( 60, absint( $attributes['gap'] ) ) ) : 16;
        $card_style     = isset( $attributes['cardStyle'] ) ? sanitize_key( (string) $attributes['cardStyle'] ) : 'border';
        if ( ! in_array( $card_style, array( 'border', 'boxed', 'shadow', 'none' ), true ) ) {
            $card_style = 'border';
        }
        $equal_height = ! empty( $attributes['equalHeight'] );

        $show_image   = ! empty( $attributes['showImage'] );
        $image_size   = isset( $attributes['imageSize'] ) ? sanitize_key( $attributes['imageSize'] ) : 'medium';
        $image_link   = array_key_exists( 'imageLink', $attributes ) ? (bool) $attributes['imageLink'] : true;
        $image_ratio  = isset( $attributes['imageRatio'] ) ? sanitize_key( (string) $attributes['imageRatio'] ) : 'auto';
        if ( ! in_array( $image_ratio, array( 'auto', '1-1', '4-3', '3-2', '16-9' ), true ) ) {
            $image_ratio = 'auto';
        }

        $show_title = array_key_exists( 'showTitle', $attributes ) ? (bool) $attributes['showTitle'] : true;
        $title_link  = array_key_exists( 'titleLink', $attributes ) ? (bool) $attributes['titleLink'] : true;
        $open_newtab = ! empty( $attributes['openNewTab'] );
        $link_target = $open_newtab ? ' target="_blank" rel="noopener"' : '';
        $title_tag  = isset( $attributes['titleTag'] ) ? sanitize_key( $attributes['titleTag'] ) : 'h3';
        if ( ! in_array( $title_tag, array( 'h2', 'h3', 'h4', 'p' ), true ) ) {
            $title_tag = 'h3';
        }

        $show_excerpt = ! empty( $attributes['showExcerpt'] );
        $ex_len       = isset( $attributes['excerptLength'] ) ? max( 0, min( 80, absint( $attributes['excerptLength'] ) ) ) : 22;
        $show_date    = ! empty( $attributes['showDate'] );

        $show_author   = ! empty( $attributes['showAuthor'] );
        $show_categories = ! empty( $attributes['showCategories'] );
        $show_tags       = ! empty( $attributes['showTags'] );
        $show_comments   = ! empty( $attributes['showComments'] );
        $meta_position   = isset( $attributes['metaPosition'] ) ? sanitize_key( (string) $attributes['metaPosition'] ) : 'top';
        if ( ! in_array( $meta_position, array( 'top', 'bottom' ), true ) ) {
            $meta_position = 'top';
        }

        $show_custom_field = ! empty( $attributes['showCustomField'] );
        $custom_key        = isset( $attributes['customFieldKey'] ) ? sanitize_key( (string) $attributes['customFieldKey'] ) : '';
        $custom_label      = isset( $attributes['customFieldLabel'] ) ? sanitize_text_field( (string) $attributes['customFieldLabel'] ) : '';
        $show_readmore = ! empty( $attributes['showReadMore'] );
        $readmore_txt  = isset( $attributes['readMoreText'] ) ? sanitize_text_field( (string) $attributes['readMoreText'] ) : 'Leer más';

        $enable_paging = ! empty( $attributes['enablePaging'] );
        $pagination_type = isset( $attributes['paginationType'] ) ? sanitize_key( (string) $attributes['paginationType'] ) : 'numbers';
        if ( ! in_array( $pagination_type, array( 'numbers', 'prevnext' ), true ) ) {
            $pagination_type = 'numbers';
        }

        $no_results_text = isset( $attributes['noResultsText'] ) ? sanitize_text_field( (string) $attributes['noResultsText'] ) : '';
        $query_var = isset( $attributes['queryVar'] ) ? sanitize_key( (string) $attributes['queryVar'] ) : 'gpdge_page';
        if ( '' === $query_var ) {
            $query_var = 'gpdge_page';
        }
        $paged = 1;
        if ( $enable_paging && isset( $_GET[ $query_var ] ) ) {
            $paged = max( 1, absint( wp_unslash( $_GET[ $query_var ] ) ) );
        }

        $q = new WP_Query( $this->build_query_args( $attributes ) );

        if ( ! $q->have_posts() ) {
            $msg = '' !== $no_results_text ? $no_results_text : esc_html__( 'No hay publicaciones para mostrar.', 'grid-plus-dge' );
            return '<div class="gpdge-grid gpdge-grid--empty">' . esc_html( $msg ) . '</div>';
        }

        ob_start();
        ?>
        <div class="gpdge-wrap gpdge-style-<?php echo esc_attr( $card_style ); ?> gpdge-layout-<?php echo esc_attr( $layout_style ); ?><?php echo $equal_height ? ' gpdge-eqheight' : ''; ?>" style="--gpdge-gap: <?php echo esc_attr( (string) $gap ); ?>px; --gpdge-cols: <?php echo esc_attr( (string) $columns ); ?>; --gpdge-cols-t: <?php echo esc_attr( (string) $columns_tablet ); ?>; --gpdge-cols-m: <?php echo esc_attr( (string) $columns_mobile ); ?>;">
            <?php if ( '' !== $heading ) : ?>
                <div class="gpdge-heading"><?php echo esc_html( $heading ); ?></div>
            <?php endif; ?>

            <div class="gpdge-grid">
            <?php
            while ( $q->have_posts() ) {
                $q->the_post();
                $permalink = get_permalink();
                $title     = get_the_title();
                ?>
                <article class="gpdge-card">
                    <?php if ( 'editorial-datebar' === $layout_style ) : ?>
                        <?php if ( $show_image && has_post_thumbnail() ) : ?>
                            <?php if ( 'auto' !== $image_ratio ) : ?>
                                <div class="gpdge-card__media gpdge-ratio-<?php echo esc_attr( $image_ratio ); ?>">
                                    <?php if ( $image_link ) : ?>
                                        <a href="<?php echo esc_url( $permalink ); ?>"<?php echo $link_target; ?> class="gpdge-media-link">
                                            <?php echo wp_kses_post( get_the_post_thumbnail( get_the_ID(), $image_size, array( 'loading' => 'lazy' ) ) ); ?>
                                        </a>
                                    <?php else : ?>
                                        <?php echo wp_kses_post( get_the_post_thumbnail( get_the_ID(), $image_size, array( 'loading' => 'lazy' ) ) ); ?>
                                    <?php endif; ?>
                                </div>
                            <?php else : ?>
                                <div class="gpdge-card__media">
                                    <?php if ( $image_link ) : ?>
                                        <a href="<?php echo esc_url( $permalink ); ?>"<?php echo $link_target; ?> class="gpdge-media-link">
                                            <?php echo wp_kses_post( get_the_post_thumbnail( get_the_ID(), $image_size, array( 'loading' => 'lazy' ) ) ); ?>
                                        </a>
                                    <?php else : ?>
                                        <?php echo wp_kses_post( get_the_post_thumbnail( get_the_ID(), $image_size, array( 'loading' => 'lazy' ) ) ); ?>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <div class="gpdge-card__datebar">
                            <div class="gpdge-card__datebox" aria-hidden="true"><?php echo esc_html( get_the_date( 'j/n' ) ); ?></div>
                            <div class="gpdge-card__datebar-main">
                                <?php if ( $show_title ) : ?>
                                    <<?php echo tag_escape( $title_tag ); ?> class="gpdge-card__title gpdge-card__title--datebar">
                                        <?php if ( $title_link ) : ?>
                                            <a href="<?php echo esc_url( $permalink ); ?>"<?php echo $link_target; ?>><?php echo esc_html( $title ); ?></a>
                                        <?php else : ?>
                                            <?php echo esc_html( $title ); ?>
                                        <?php endif; ?>
                                    </<?php echo tag_escape( $title_tag ); ?>>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else : ?>
                        <?php if ( $show_image && has_post_thumbnail() ) : ?>
                            <?php if ( 'auto' !== $image_ratio ) : ?>
                                <div class="gpdge-card__media gpdge-ratio-<?php echo esc_attr( $image_ratio ); ?>">
                                    <?php if ( $image_link ) : ?>
                                        <a href="<?php echo esc_url( $permalink ); ?>"<?php echo $link_target; ?> class="gpdge-media-link">
                                            <?php echo wp_kses_post( get_the_post_thumbnail( get_the_ID(), $image_size, array( 'loading' => 'lazy' ) ) ); ?>
                                        </a>
                                    <?php else : ?>
                                        <?php echo wp_kses_post( get_the_post_thumbnail( get_the_ID(), $image_size, array( 'loading' => 'lazy' ) ) ); ?>
                                    <?php endif; ?>
                                </div>
                            <?php else : ?>
                                <div class="gpdge-card__media">
                                    <?php if ( $image_link ) : ?>
                                        <a href="<?php echo esc_url( $permalink ); ?>"<?php echo $link_target; ?> class="gpdge-media-link">
                                            <?php echo wp_kses_post( get_the_post_thumbnail( get_the_ID(), $image_size, array( 'loading' => 'lazy' ) ) ); ?>
                                        </a>
                                    <?php else : ?>
                                        <?php echo wp_kses_post( get_the_post_thumbnail( get_the_ID(), $image_size, array( 'loading' => 'lazy' ) ) ); ?>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <div class="gpdge-card__body">
                            <?php if ( 'top' === $meta_position ) : ?>
                                <?php echo $this->render_meta( $show_date, $show_author, $show_categories, $show_tags, $show_comments, $show_custom_field, $custom_key, $custom_label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            <?php endif; ?>

                            <?php if ( $show_title ) : ?>
                                <<?php echo tag_escape( $title_tag ); ?> class="gpdge-card__title">
                                    <?php if ( $title_link ) : ?>
                                        <a href="<?php echo esc_url( $permalink ); ?>"<?php echo $link_target; ?>><?php echo esc_html( $title ); ?></a>
                                    <?php else : ?>
                                        <?php echo esc_html( $title ); ?>
                                    <?php endif; ?>
                                </<?php echo tag_escape( $title_tag ); ?>>
                            <?php endif; ?>

                            <?php if ( $show_excerpt && $ex_len > 0 ) : ?>
                                <div class="gpdge-card__excerpt">
                                    <?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt() ), $ex_len, '…' ) ); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ( $show_readmore ) : ?>
                                <div class="gpdge-card__more">
                                    <a class="gpdge-card__more-link" href="<?php echo esc_url( $permalink ); ?>"<?php echo $link_target; ?>><?php echo esc_html( $readmore_txt ); ?></a>
                                </div>
                            <?php endif; ?>

                            <?php if ( 'bottom' === $meta_position ) : ?>
                                <?php echo $this->render_meta( $show_date, $show_author, $show_categories, $show_tags, $show_comments, $show_custom_field, $custom_key, $custom_label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </article>
                <?php
            }
            wp_reset_postdata();
            ?>
            </div>

            <?php if ( $enable_paging && $q->max_num_pages > 1 ) : ?>
                <nav class="gpdge-pagination" aria-label="<?php echo esc_attr__( 'Paginación', 'grid-plus-dge' ); ?>">
                    <?php
                    if ( 'prevnext' === $pagination_type ) {
                        echo '<div class="gpdge-prevnext">';
                        echo $paged > 1 ? '<a class="gpdge-prev" href="' . esc_url( add_query_arg( $query_var, (int) ( $paged - 1 ) ) ) . '">‹</a>' : '<span class="gpdge-prev gpdge-disabled">‹</span>';
                        echo $paged < (int) $q->max_num_pages ? '<a class="gpdge-next" href="' . esc_url( add_query_arg( $query_var, (int) ( $paged + 1 ) ) ) . '">›</a>' : '<span class="gpdge-next gpdge-disabled">›</span>';
                        echo '</div>';
                    } else {
                        echo wp_kses_post(
                            paginate_links(
                                array(
                                    'base'      => esc_url_raw( add_query_arg( $query_var, '%#%' ) ),
                                    'format'    => '',
                                    'current'   => max( 1, (int) $paged ),
                                    'total'     => (int) $q->max_num_pages,
                                    'mid_size'  => 1,
                                    'prev_text' => '‹',
                                    'next_text' => '›',
                                    'type'      => 'list',
                                )
                            )
                        );
                    }
                    ?>
                </nav>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    private function csv_ids_to_array( $csv ) {
        $csv = (string) $csv;
        if ( '' === trim( $csv ) ) {
            return array();
        }

        $parts = preg_split( '/[^0-9]+/', $csv );
        if ( ! is_array( $parts ) ) {
            return array();
        }

        $ids = array_values( array_filter( array_map( 'absint', $parts ) ) );
        return array_slice( array_unique( $ids ), 0, 500 );
    }

    /**
     * Construye los argumentos de WP_Query a partir de los atributos del bloque.
     *
     * @param array $attributes Atributos del bloque.
     * @return array Argumentos para WP_Query.
     */
    private function build_query_args( $attributes ) {
        $post_type = isset( $attributes['postType'] ) ? sanitize_key( $attributes['postType'] ) : 'post';
        $taxonomy  = isset( $attributes['taxonomy'] ) ? sanitize_key( $attributes['taxonomy'] ) : 'category';

        $terms = array();
        if ( ! empty( $attributes['terms'] ) && is_array( $attributes['terms'] ) ) {
            $terms = array_values( array_filter( array_map( 'absint', $attributes['terms'] ) ) );
        }

        $ppp    = isset( $attributes['postsPerPage'] ) ? max( 1, min( 50, absint( $attributes['postsPerPage'] ) ) ) : 9;
        $offset = isset( $attributes['offset'] ) ? max( 0, absint( $attributes['offset'] ) ) : 0;

        $include_ids = $this->csv_ids_to_array( isset( $attributes['includeIds'] ) ? (string) $attributes['includeIds'] : '' );
        $exclude_ids = $this->csv_ids_to_array( isset( $attributes['excludeIds'] ) ? (string) $attributes['excludeIds'] : '' );

        $sticky_mode = isset( $attributes['stickyMode'] ) ? sanitize_key( (string) $attributes['stickyMode'] ) : 'ignore';
        if ( ! in_array( $sticky_mode, array( 'ignore', 'include', 'only' ), true ) ) {
            $sticky_mode = 'ignore';
        }
        $order   = ( isset( $attributes['order'] ) && in_array( strtoupper( $attributes['order'] ), array( 'ASC', 'DESC' ), true ) ) ? strtoupper( $attributes['order'] ) : 'DESC';
        $orderby = isset( $attributes['orderBy'] ) ? sanitize_key( $attributes['orderBy'] ) : 'date';

        $enable_paging = ! empty( $attributes['enablePaging'] );
        $query_var     = isset( $attributes['queryVar'] ) ? sanitize_key( (string) $attributes['queryVar'] ) : 'gpdge_page';
        if ( '' === $query_var ) {
            $query_var = 'gpdge_page';
        }
        $paged = 1;
        if ( $enable_paging && isset( $_GET[ $query_var ] ) ) {
            $paged = max( 1, absint( wp_unslash( $_GET[ $query_var ] ) ) );
        }

        $args = array(
            'post_type'           => $post_type,
            'post_status'         => 'publish',
            'posts_per_page'      => $ppp,
            'ignore_sticky_posts' => ( 'ignore' === $sticky_mode ),
            'order'               => $order,
            'orderby'             => $orderby,
            'paged'               => $paged,
        );

        if ( $offset > 0 ) {
            $args['offset'] = $offset;
        }

        if ( ! empty( $include_ids ) ) {
            $args['post__in'] = $include_ids;
        }

        if ( ! empty( $exclude_ids ) ) {
            $args['post__not_in'] = $exclude_ids;
        }

        if ( 'only' === $sticky_mode ) {
            $sticky = get_option( 'sticky_posts' );
            $sticky = is_array( $sticky ) ? array_values( array_filter( array_map( 'absint', $sticky ) ) ) : array();
            $args['post__in']            = ! empty( $sticky ) ? $sticky : array( 0 );
            $args['ignore_sticky_posts'] = false;
        }

        if ( ! empty( $terms ) && taxonomy_exists( $taxonomy ) ) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => $taxonomy,
                    'field'    => 'term_id',
                    'terms'    => $terms,
                ),
            );
        }

        return $args;
    }

    private function render_meta( $show_date, $show_author, $show_categories, $show_tags, $show_comments, $show_custom_field, $custom_key, $custom_label ) {
        $parts = array();

        if ( $show_date ) {
            $parts[] = esc_html( get_the_date() );
        }
        if ( $show_author ) {
            $parts[] = esc_html( get_the_author() );
        }

        if ( $show_categories ) {
            $cats = get_the_category_list( ', ' );
            if ( $cats ) {
                $parts[] = $cats;
            }
        }

        if ( $show_tags ) {
            $tags = get_the_tag_list( '', ', ' );
            if ( $tags ) {
                $parts[] = $tags;
            }
        }

        if ( $show_comments ) {
            $count  = (int) get_comments_number();
            $parts[] = esc_html( (string) $count );
        }

        if ( $show_custom_field && '' !== $custom_key ) {
            $val = get_post_meta( get_the_ID(), $custom_key, true );
            if ( '' !== $val && null !== $val ) {
                $label = '' !== $custom_label ? $custom_label . ': ' : '';
                $parts[] = esc_html( $label . ( is_scalar( $val ) ? (string) $val : wp_json_encode( $val ) ) );
            }
        }

        if ( empty( $parts ) ) {
            return '';
        }

        return '<div class="gpdge-card__meta">' . wp_kses_post( implode( ' · ', $parts ) ) . '</div>';
    }

    /**
     * Prepara los parámetros y llama al render del layout efemérides.
     *
     * @param array $attributes Atributos del bloque.
     * @return string HTML del layout.
     */
    private function render_efemerides_layout_prepare( $attributes ) {
        // Parámetros de diseño (para efemérides usamos 3 columnas fijas)
        $card_style     = isset( $attributes['cardStyle'] ) ? sanitize_key( (string) $attributes['cardStyle'] ) : 'border';
        $gap            = isset( $attributes['gap'] ) ? max( 0, min( 60, absint( $attributes['gap'] ) ) ) : 16;
        $columns        = 3; // Siempre 3 para efemérides
        $columns_tablet = isset( $attributes['columnsTablet'] ) ? max( 1, min( 6, absint( $attributes['columnsTablet'] ) ) ) : 2;
        $columns_mobile = isset( $attributes['columnsMobile'] ) ? max( 1, min( 6, absint( $attributes['columnsMobile'] ) ) ) : 1;

        $show_image   = ! empty( $attributes['showImage'] );
        $image_size   = isset( $attributes['imageSize'] ) ? sanitize_key( $attributes['imageSize'] ) : 'medium';
        $image_link   = array_key_exists( 'imageLink', $attributes ) ? (bool) $attributes['imageLink'] : true;
        $image_ratio  = isset( $attributes['imageRatio'] ) ? sanitize_key( (string) $attributes['imageRatio'] ) : 'auto';

        $show_title = array_key_exists( 'showTitle', $attributes ) ? (bool) $attributes['showTitle'] : true;
        $title_link = array_key_exists( 'titleLink', $attributes ) ? (bool) $attributes['titleLink'] : true;
        $open_newtab = ! empty( $attributes['openNewTab'] );
        $link_target = $open_newtab ? ' target="_blank" rel="noopener"' : '';
        $title_tag   = isset( $attributes['titleTag'] ) ? sanitize_key( $attributes['titleTag'] ) : 'h3';

        $show_excerpt = ! empty( $attributes['showExcerpt'] );
        $ex_len       = isset( $attributes['excerptLength'] ) ? max( 0, min( 80, absint( $attributes['excerptLength'] ) ) ) : 22;
        $show_date    = ! empty( $attributes['showDate'] );

        $show_author   = ! empty( $attributes['showAuthor'] );
        $show_categories = ! empty( $attributes['showCategories'] );
        $show_tags       = ! empty( $attributes['showTags'] );
        $show_comments   = ! empty( $attributes['showComments'] );
        $meta_position   = isset( $attributes['metaPosition'] ) ? sanitize_key( (string) $attributes['metaPosition'] ) : 'top';

        $show_custom_field = ! empty( $attributes['showCustomField'] );
        $custom_key        = isset( $attributes['customFieldKey'] ) ? sanitize_key( (string) $attributes['customFieldKey'] ) : '';
        $custom_label      = isset( $attributes['customFieldLabel'] ) ? sanitize_text_field( (string) $attributes['customFieldLabel'] ) : '';
        $show_readmore = ! empty( $attributes['showReadMore'] );
        $readmore_txt  = isset( $attributes['readMoreText'] ) ? sanitize_text_field( (string) $attributes['readMoreText'] ) : 'Leer más';

        $enable_paging = ! empty( $attributes['enablePaging'] );
        $pagination_type = isset( $attributes['paginationType'] ) ? sanitize_key( (string) $attributes['paginationType'] ) : 'numbers';
        $no_results_text = isset( $attributes['noResultsText'] ) ? sanitize_text_field( (string) $attributes['noResultsText'] ) : '';
        $query_var = isset( $attributes['queryVar'] ) ? sanitize_key( (string) $attributes['queryVar'] ) : 'gpdge_page';
        $paged = 1;
        if ( $enable_paging && isset( $_GET[ $query_var ] ) ) {
            $paged = max( 1, absint( wp_unslash( $_GET[ $query_var ] ) ) );
        }

        $heading = isset( $attributes['headingText'] ) ? sanitize_text_field( (string) $attributes['headingText'] ) : '';

        $q = new WP_Query( $this->build_query_args( $attributes ) );

        return $this->render_efemerides_layout( 
            $q, $attributes, $heading, $card_style, $gap, $columns, $columns_tablet, 
            $columns_mobile, $show_image, $image_size, $image_link, $image_ratio,
            $show_title, $title_tag, $title_link, $link_target, $show_excerpt, $ex_len,
            $show_date, $show_author, $show_categories, $show_tags, $show_comments,
            $meta_position, $show_custom_field, $custom_key, $custom_label,
            $show_readmore, $readmore_txt, $enable_paging, $pagination_type, 
            $query_var, $paged, $no_results_text, $open_newtab
        );
    }

    private function render_efemerides_layout( 
        $q, $attributes, $heading, $card_style, $gap, $columns, $columns_tablet, 
        $columns_mobile, $show_image, $image_size, $image_link, $image_ratio,
        $show_title, $title_tag, $title_link, $link_target, $show_excerpt, $ex_len,
        $show_date, $show_author, $show_categories, $show_tags, $show_comments,
        $meta_position, $show_custom_field, $custom_key, $custom_label,
        $show_readmore, $readmore_txt, $enable_paging, $pagination_type, 
        $query_var, $paged, $no_results_text, $open_newtab
    ) {
        // Obtener todos los posts de la query actual (ya ordenados cronológicamente)
        $all_posts = $q->posts;
        
        if ( empty( $all_posts ) ) {
            $msg = '' !== $no_results_text ? $no_results_text : esc_html__( 'No hay publicaciones para mostrar.', 'grid-plus-dge' );
            return '<div class="gpdge-grid gpdge-grid--empty">' . esc_html( $msg ) . '</div>';
        }

        // Buscar el post destacado y su posición en el orden cronológico
        $featured_index = -1;
        foreach ( $all_posts as $index => $post ) {
            if ( function_exists( 'get_field' ) ) {
                $destacado = get_field( 'destacado', $post->ID );
                if ( ! empty( $destacado ) ) {
                    $featured_index = $index;
                    break;
                }
            }
        }

        // Si no hay ninguno marcado como destacado, usar el primero
        if ( -1 === $featured_index && ! empty( $all_posts ) ) {
            $featured_index = 0;
        }

        // Si no hay posts válidos
        if ( -1 === $featured_index ) {
            $msg = '' !== $no_results_text ? $no_results_text : esc_html__( 'No hay publicaciones para mostrar.', 'grid-plus-dge' );
            return '<div class="gpdge-grid gpdge-grid--empty">' . esc_html( $msg ) . '</div>';
        }

        // Construir el HTML - renderizar todos los posts en orden cronológico
        // El post en $featured_index será el destacado (2 columnas)
        ob_start();
        ?>
        <div class="gpdge-wrap gpdge-style-<?php echo esc_attr( $card_style ); ?> gpdge-layout-efemerides-destacado" 
             style="--gpdge-gap: <?php echo esc_attr( (string) $gap ); ?>px; 
                    --gpdge-cols: <?php echo esc_attr( (string) $columns ); ?>; 
                    --gpdge-cols-t: <?php echo esc_attr( (string) $columns_tablet ); ?>; 
                    --gpdge-cols-m: <?php echo esc_attr( (string) $columns_mobile ); ?>;">
            
            <?php if ( '' !== $heading ) : ?>
                <div class="gpdge-heading"><?php echo esc_html( $heading ); ?></div>
            <?php endif; ?>

            <div class="gpdge-grid gpdge-grid--efemerides">
                <?php
                // Renderizar TODOS los posts en orden cronológico
                $card_index = 0;
                foreach ( $all_posts as $post ) :
                    $is_featured = ( $card_index === $featured_index );

$featured_mod = $featured_index % 3;
$adjacent_index = -1;

/*
 * Grid de 3 columnas:
 * - si la destacada cae comenzando en columna 1 (mod 0), la vecina visual es la siguiente
 * - si cae comenzando en columna 2 (mod 1), la vecina visual es la anterior
 * - si mod 2, CSS Grid la empuja a la siguiente fila y la vecina visual vuelve a ser la siguiente
 */
if ( 1 === $featured_mod ) {
    $adjacent_index = $featured_index - 1;
} else {
    $adjacent_index = $featured_index + 1;
}

$is_next_to_featured = ( ! $is_featured && $card_index === $adjacent_index );

$card_class = 'gpdge-card';

if ( $is_featured ) {
    $card_class .= ' gpdge-card--featured';
} elseif ( $is_next_to_featured ) {
    $card_class .= ' gpdge-card--next-to-featured';
}
/**/
                    
                    setup_postdata( $post );
                    $post_permalink = get_permalink( $post->ID );
                    
                    // Obtener título del campo ACF "titulo-efemeride", o usar título del post
                    $efemeride_title = '';
                    if ( function_exists( 'get_field' ) ) {
                        $efemeride_title = get_field( 'titulo-efemeride', $post->ID );
                    }
                    $post_title = ! empty( $efemeride_title ) ? $efemeride_title : get_the_title( $post->ID );
                    
                    // Obtener fecha-efemeride para mostrar en el datebox
                    $fecha_efemeride = '';
                    if ( function_exists( 'get_field' ) ) {
                        $fecha_efemeride = get_field( 'fecha-efemeride', $post->ID );
                    }
                    // Formatear fecha para mostrar (j/n)
                    $date_display = '';
                    if ( ! empty( $fecha_efemeride ) ) {
                        $date_obj = DateTime::createFromFormat( 'Y-m-d', $fecha_efemeride );
                        if ( $date_obj ) {
                            $date_display = $date_obj->format( 'j/n' );
                        }
                    }
                    // Si no hay fecha-efemeride, usar fecha del post
                    if ( empty( $date_display ) ) {
                        $date_display = get_the_date( 'j/n', $post->ID );
                    }
                    ?>
                    <article class="<?php echo esc_attr( $card_class ); ?>">
                        <?php if ( $show_image && has_post_thumbnail( $post->ID ) ) : ?>
                            <?php if ( 'auto' !== $image_ratio ) : ?>
                                <div class="gpdge-card__media gpdge-ratio-<?php echo esc_attr( $image_ratio ); ?>">
                                    <?php if ( $image_link ) : ?>
                                        <a href="<?php echo esc_url( $post_permalink ); ?>"<?php echo $link_target; ?> class="gpdge-media-link">
                                            <?php echo wp_kses_post( get_the_post_thumbnail( $post->ID, $image_size, array( 'loading' => 'lazy' ) ) ); ?>
                                        </a>
                                    <?php else : ?>
                                        <?php echo wp_kses_post( get_the_post_thumbnail( $post->ID, $image_size, array( 'loading' => 'lazy' ) ) ); ?>
                                    <?php endif; ?>
                                </div>
                            <?php else : ?>
                                <div class="gpdge-card__media">
                                    <?php if ( $image_link ) : ?>
                                        <a href="<?php echo esc_url( $post_permalink ); ?>"<?php echo $link_target; ?> class="gpdge-media-link">
                                            <?php echo wp_kses_post( get_the_post_thumbnail( $post->ID, $image_size, array( 'loading' => 'lazy' ) ) ); ?>
                                        </a>
                                    <?php else : ?>
                                        <?php echo wp_kses_post( get_the_post_thumbnail( $post->ID, $image_size, array( 'loading' => 'lazy' ) ) ); ?>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <div class="gpdge-card__datebar">
                            <div class="gpdge-card__datebox" aria-hidden="true"><?php echo esc_html( $date_display ); ?></div>
                            <div class="gpdge-card__datebar-main">
                                <?php if ( $show_title ) : ?>
                                    <<?php echo tag_escape( $title_tag ); ?> class="gpdge-card__title gpdge-card__title--datebar<?php echo $is_featured ? ' gpdge-card__title--featured' : ''; ?>">
                                        <?php if ( $title_link ) : ?>
                                            <a href="<?php echo esc_url( $post_permalink ); ?>"<?php echo $link_target; ?>><?php echo esc_html( $post_title ); ?></a>
                                        <?php else : ?>
                                            <?php echo esc_html( $post_title ); ?>
                                        <?php endif; ?>
                                    </<?php echo tag_escape( $title_tag ); ?>>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                    <?php
                    $card_index++;
                endforeach;
                wp_reset_postdata();
                ?>
            </div>

            <?php
            // Paginación
            if ( $enable_paging && $q->max_num_pages > 1 ) :
                ?>
                <nav class="gpdge-pagination" aria-label="<?php echo esc_attr__( 'Paginación', 'grid-plus-dge' ); ?>">
                    <?php
                    if ( 'prevnext' === $pagination_type ) {
                        echo '<div class="gpdge-prevnext">';
                        echo $paged > 1 ? '<a class="gpdge-prev" href="' . esc_url( add_query_arg( $query_var, (int) ( $paged - 1 ) ) ) . '">‹</a>' : '<span class="gpdge-prev gpdge-disabled">‹</span>';
                        echo $paged < (int) $q->max_num_pages ? '<a class="gpdge-next" href="' . esc_url( add_query_arg( $query_var, (int) ( $paged + 1 ) ) ) . '">›</a>' : '<span class="gpdge-next gpdge-disabled">›</span>';
                        echo '</div>';
                    } else {
                        echo wp_kses_post(
                            paginate_links(
                                array(
                                    'base'      => esc_url_raw( add_query_arg( $query_var, '%#%' ) ),
                                    'format'    => '',
                                    'current'   => max( 1, (int) $paged ),
                                    'total'     => (int) $q->max_num_pages,
                                    'mid_size'  => 1,
                                    'prev_text' => '‹',
                                    'next_text' => '›',
                                    'type'      => 'list',
                                )
                            )
                        );
                    }
                    ?>
                </nav>
                <?php
            endif;
            ?>
        </div>
        <?php
        return ob_get_clean();
    }
}

new Grid_Plus_DGE_Addon();
