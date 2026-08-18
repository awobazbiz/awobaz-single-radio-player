<?php
/**
 * Plugin Name: AWOBAZ Single Radio Player
 * Plugin URI: https://awobazdts.com/awobaz-single-radio-player/
 * Description: A clean, customizable single-station radio player for WordPress with Now Playing metadata, responsive controls, and live preview.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: AWOBAZ DTS
 * Author URI: https://awobazdts.com/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: awobaz-single-radio
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class AWOBAZ_Single_Radio_Player {
    const VERSION = '1.0.0';
    const OPTION  = 'asrp_settings';
    const REST_NS = 'awobaz-single-radio/v1';

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
        add_action( 'rest_api_init', array( $this, 'register_rest' ) );
        add_shortcode( 'awobaz_single_radio', array( $this, 'shortcode' ) );
    }

    public function defaults() {
        return array(
            'station_name' => '',
            'stream_url' => '',
            'logo_url' => '',
            'metadata_url' => '',
            'provider' => 'auto',
            'frequency' => '',
            'location' => '',
            'website' => '',
            'accent' => '#2563eb',
            'background' => '#ffffff',
            'surface' => '#f4f6f8',
            'text_color' => '#101828',
            'muted_color' => '#667085',
            'live_color' => '#e11d48',
            'border_color' => '#e4e7ec',
            'radius' => '24',
            'player_style' => 'modern',
            'artwork_shape' => 'rounded',
            'autoplay' => '0',
            'sticky' => '0',
            'show_share' => '1',
            'show_volume' => '1',
            'show_wave' => '1',
            'show_live_badge' => '1',
            'show_credit' => '0',
        );
    }

    private function settings() {
        return wp_parse_args( (array) get_option( self::OPTION, array() ), $this->defaults() );
    }

    public function admin_menu() {
        add_menu_page(
            __( 'Radio Player', 'awobaz-single-radio' ),
            __( 'Radio Player', 'awobaz-single-radio' ),
            'manage_options',
            'awobaz-single-radio',
            array( $this, 'settings_page' ),
            'dashicons-format-audio',
            58
        );
    }

    public function register_settings() {
        register_setting(
            'asrp_group',
            self::OPTION,
            array(
                'sanitize_callback' => array( $this, 'sanitize_settings' ),
                'default' => $this->defaults(),
            )
        );
    }

    public function sanitize_settings( $input ) {
        $d = $this->defaults();
        $input = is_array( $input ) ? $input : array();

        return array(
            'station_name' => sanitize_text_field( $input['station_name'] ?? '' ),
            'stream_url' => esc_url_raw( $input['stream_url'] ?? '' ),
            'logo_url' => esc_url_raw( $input['logo_url'] ?? '' ),
            'metadata_url' => esc_url_raw( $input['metadata_url'] ?? '' ),
            'provider' => in_array( $input['provider'] ?? 'auto', array( 'auto', 'azuracast', 'icecast', 'shoutcast', 'generic' ), true ) ? $input['provider'] : 'auto',
            'frequency' => sanitize_text_field( $input['frequency'] ?? '' ),
            'location' => sanitize_text_field( $input['location'] ?? '' ),
            'website' => esc_url_raw( $input['website'] ?? '' ),
            'accent' => sanitize_hex_color( $input['accent'] ?? $d['accent'] ) ?: $d['accent'],
            'background' => sanitize_hex_color( $input['background'] ?? $d['background'] ) ?: $d['background'],
            'surface' => sanitize_hex_color( $input['surface'] ?? $d['surface'] ) ?: $d['surface'],
            'text_color' => sanitize_hex_color( $input['text_color'] ?? $d['text_color'] ) ?: $d['text_color'],
            'muted_color' => sanitize_hex_color( $input['muted_color'] ?? $d['muted_color'] ) ?: $d['muted_color'],
            'live_color' => sanitize_hex_color( $input['live_color'] ?? $d['live_color'] ) ?: $d['live_color'],
            'border_color' => sanitize_hex_color( $input['border_color'] ?? $d['border_color'] ) ?: $d['border_color'],
            'radius' => (string) max( 8, min( 40, absint( $input['radius'] ?? 24 ) ) ),
            'player_style' => in_array( $input['player_style'] ?? 'modern', array( 'modern', 'minimal', 'dark-glass' ), true ) ? $input['player_style'] : 'modern',
            'artwork_shape' => in_array( $input['artwork_shape'] ?? 'rounded', array( 'rounded', 'square', 'circle' ), true ) ? $input['artwork_shape'] : 'rounded',
            'autoplay' => empty( $input['autoplay'] ) ? '0' : '1',
            'sticky' => empty( $input['sticky'] ) ? '0' : '1',
            'show_share' => empty( $input['show_share'] ) ? '0' : '1',
            'show_volume' => empty( $input['show_volume'] ) ? '0' : '1',
            'show_wave' => empty( $input['show_wave'] ) ? '0' : '1',
            'show_live_badge' => empty( $input['show_live_badge'] ) ? '0' : '1',
            'show_credit' => empty( $input['show_credit'] ) ? '0' : '1',
        );
    }

    public function admin_assets( $hook ) {
        if ( 'toplevel_page_awobaz-single-radio' !== $hook ) {
            return;
        }
        wp_enqueue_media();
        wp_enqueue_style( 'asrp-admin', plugins_url( 'assets/css/admin.css', __FILE__ ), array(), self::VERSION );
        wp_enqueue_script( 'asrp-admin', plugins_url( 'assets/js/admin.js', __FILE__ ), array(), self::VERSION, true );
    }

    public function settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $s = $this->settings();
        ?>
        <div class="wrap asrp-admin">
            <div class="asrp-admin-hero">
                <div>
                    <span class="asrp-admin-kicker"><?php esc_html_e( 'AWOBAZ DTS', 'awobaz-single-radio' ); ?></span>
                    <h1><?php esc_html_e( 'Single Radio Player', 'awobaz-single-radio' ); ?></h1>
                    <p><?php esc_html_e( 'Configure one station, customize the design, and preview the player before publishing it.', 'awobaz-single-radio' ); ?></p>
                </div>
                <div class="asrp-version">v<?php echo esc_html( self::VERSION ); ?></div>
            </div>

            <?php settings_errors(); ?>

            <form method="post" action="options.php" class="asrp-admin-layout">
                <?php settings_fields( 'asrp_group' ); ?>

                <main class="asrp-admin-main">
                    <section class="asrp-panel">
                        <div class="asrp-panel-head">
                            <div><h2><?php esc_html_e( 'Station setup', 'awobaz-single-radio' ); ?></h2><p><?php esc_html_e( 'Nothing is pre-filled. Add only your own station information.', 'awobaz-single-radio' ); ?></p></div>
                            <span class="dashicons dashicons-controls-volumeon"></span>
                        </div>
                        <div class="asrp-fields-grid">
                            <?php $this->field( 'station_name', __( 'Station name', 'awobaz-single-radio' ), 'text', $s, __( 'My Radio Station', 'awobaz-single-radio' ) ); ?>
                            <?php $this->field( 'stream_url', __( 'Stream URL', 'awobaz-single-radio' ), 'url', $s, 'https://stream.example.com/radio.mp3', true ); ?>
                            <div class="asrp-field asrp-field-wide">
                                <label for="asrp_logo_url"><?php esc_html_e( 'Station logo', 'awobaz-single-radio' ); ?></label>
                                <div class="asrp-media-row">
                                    <input id="asrp_logo_url" class="regular-text" name="<?php echo esc_attr( self::OPTION ); ?>[logo_url]" type="url" value="<?php echo esc_attr( $s['logo_url'] ); ?>" placeholder="https://example.com/logo.png">
                                    <button type="button" class="button asrp-media-button"><?php esc_html_e( 'Choose image', 'awobaz-single-radio' ); ?></button>
                                    <button type="button" class="button-link-delete asrp-media-remove"><?php esc_html_e( 'Remove', 'awobaz-single-radio' ); ?></button>
                                </div>
                            </div>
                            <?php $this->field( 'metadata_url', __( 'Now Playing API URL', 'awobaz-single-radio' ), 'url', $s, 'https://radio.example.com/api/nowplaying/station', true ); ?>
                            <div class="asrp-field">
                                <label for="asrp_provider"><?php esc_html_e( 'Metadata provider', 'awobaz-single-radio' ); ?></label>
                                <select id="asrp_provider" name="<?php echo esc_attr( self::OPTION ); ?>[provider]">
                                    <?php
                                    $providers = array(
                                        'auto' => __( 'Auto detect', 'awobaz-single-radio' ),
                                        'azuracast' => 'AzuraCast',
                                        'icecast' => 'Icecast',
                                        'shoutcast' => 'SHOUTcast',
                                        'generic' => __( 'Generic JSON', 'awobaz-single-radio' ),
                                    );
                                    foreach ( $providers as $value => $label ) {
                                        printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $s['provider'], $value, false ), esc_html( $label ) );
                                    }
                                    ?>
                                </select>
                            </div>
                            <?php $this->field( 'frequency', __( 'Frequency', 'awobaz-single-radio' ), 'text', $s, '99.5 FM' ); ?>
                            <?php $this->field( 'location', __( 'Location', 'awobaz-single-radio' ), 'text', $s, __( 'City, Country', 'awobaz-single-radio' ) ); ?>
                            <?php $this->field( 'website', __( 'Station website', 'awobaz-single-radio' ), 'url', $s, 'https://example.com' ); ?>
                        </div>
                    </section>

                    <section class="asrp-panel">
                        <div class="asrp-panel-head">
                            <div><h2><?php esc_html_e( 'Player design', 'awobaz-single-radio' ); ?></h2><p><?php esc_html_e( 'Use presets as a starting point, then fine-tune every color.', 'awobaz-single-radio' ); ?></p></div>
                            <span class="dashicons dashicons-art"></span>
                        </div>

                        <div class="asrp-style-pickers">
                            <?php $this->select_card( 'player_style', 'modern', __( 'Modern', 'awobaz-single-radio' ), __( 'Balanced card', 'awobaz-single-radio' ), $s ); ?>
                            <?php $this->select_card( 'player_style', 'minimal', __( 'Minimal', 'awobaz-single-radio' ), __( 'Flat and simple', 'awobaz-single-radio' ), $s ); ?>
                            <?php $this->select_card( 'player_style', 'dark-glass', __( 'Dark Glass', 'awobaz-single-radio' ), __( 'Bold dark look', 'awobaz-single-radio' ), $s ); ?>
                        </div>

                        <h3 class="asrp-subheading"><?php esc_html_e( 'Brand colors', 'awobaz-single-radio' ); ?></h3>
                        <div class="asrp-color-grid">
                            <?php $this->color_field( 'accent', __( 'Accent', 'awobaz-single-radio' ), $s ); ?>
                            <?php $this->color_field( 'background', __( 'Background', 'awobaz-single-radio' ), $s ); ?>
                            <?php $this->color_field( 'surface', __( 'Control surface', 'awobaz-single-radio' ), $s ); ?>
                            <?php $this->color_field( 'text_color', __( 'Main text', 'awobaz-single-radio' ), $s ); ?>
                            <?php $this->color_field( 'muted_color', __( 'Muted text', 'awobaz-single-radio' ), $s ); ?>
                            <?php $this->color_field( 'live_color', __( 'LIVE badge', 'awobaz-single-radio' ), $s ); ?>
                            <?php $this->color_field( 'border_color', __( 'Border', 'awobaz-single-radio' ), $s ); ?>
                        </div>

                        <div class="asrp-design-row">
                            <div class="asrp-field">
                                <label for="asrp_radius"><?php esc_html_e( 'Corner radius', 'awobaz-single-radio' ); ?> <strong data-radius-value><?php echo esc_html( $s['radius'] ); ?>px</strong></label>
                                <input id="asrp_radius" name="<?php echo esc_attr( self::OPTION ); ?>[radius]" type="range" min="8" max="40" value="<?php echo esc_attr( $s['radius'] ); ?>">
                            </div>
                            <div class="asrp-field">
                                <label for="asrp_artwork_shape"><?php esc_html_e( 'Artwork shape', 'awobaz-single-radio' ); ?></label>
                                <select id="asrp_artwork_shape" name="<?php echo esc_attr( self::OPTION ); ?>[artwork_shape]">
                                    <option value="rounded" <?php selected( $s['artwork_shape'], 'rounded' ); ?>><?php esc_html_e( 'Rounded', 'awobaz-single-radio' ); ?></option>
                                    <option value="square" <?php selected( $s['artwork_shape'], 'square' ); ?>><?php esc_html_e( 'Square', 'awobaz-single-radio' ); ?></option>
                                    <option value="circle" <?php selected( $s['artwork_shape'], 'circle' ); ?>><?php esc_html_e( 'Circle', 'awobaz-single-radio' ); ?></option>
                                </select>
                            </div>
                        </div>
                    </section>

                    <section class="asrp-panel">
                        <div class="asrp-panel-head"><div><h2><?php esc_html_e( 'Player options', 'awobaz-single-radio' ); ?></h2><p><?php esc_html_e( 'Choose what your visitors see and how playback behaves.', 'awobaz-single-radio' ); ?></p></div><span class="dashicons dashicons-admin-generic"></span></div>
                        <div class="asrp-toggle-grid">
                            <?php $this->toggle( 'show_volume', __( 'Volume control', 'awobaz-single-radio' ), __( 'Let listeners adjust volume.', 'awobaz-single-radio' ), $s ); ?>
                            <?php $this->toggle( 'show_share', __( 'Share button', 'awobaz-single-radio' ), __( 'Allow sharing the station page.', 'awobaz-single-radio' ), $s ); ?>
                            <?php $this->toggle( 'show_wave', __( 'Animated waveform', 'awobaz-single-radio' ), __( 'Animate bars while audio is playing.', 'awobaz-single-radio' ), $s ); ?>
                            <?php $this->toggle( 'show_live_badge', __( 'LIVE badge', 'awobaz-single-radio' ), __( 'Show a live status badge.', 'awobaz-single-radio' ), $s ); ?>
                            <?php $this->toggle( 'autoplay', __( 'Autoplay attempt', 'awobaz-single-radio' ), __( 'Browsers may still require interaction.', 'awobaz-single-radio' ), $s ); ?>
                            <?php $this->toggle( 'sticky', __( 'Sticky player', 'awobaz-single-radio' ), __( 'Keep the player visible while scrolling.', 'awobaz-single-radio' ), $s ); ?>
                            <?php $this->toggle( 'show_credit', __( 'AWOBAZ credit', 'awobaz-single-radio' ), __( 'Show “Powered by AWOBAZ DTS Inc” below the player.', 'awobaz-single-radio' ), $s ); ?>
                        </div>
                    </section>
                </main>

                <aside class="asrp-admin-side">
                    <div class="asrp-panel asrp-preview-panel">
                        <div class="asrp-preview-head"><strong><?php esc_html_e( 'Live preview', 'awobaz-single-radio' ); ?></strong><span><?php esc_html_e( 'Design only', 'awobaz-single-radio' ); ?></span></div>
                        <?php echo $this->preview_markup( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </div>
                    <div class="asrp-panel asrp-shortcode-panel">
                        <span class="asrp-admin-kicker"><?php esc_html_e( 'SHORTCODE', 'awobaz-single-radio' ); ?></span>
                        <code>[awobaz_single_radio]</code>
                        <button type="button" class="button button-secondary asrp-copy-shortcode" data-shortcode="[awobaz_single_radio]"><?php esc_html_e( 'Copy shortcode', 'awobaz-single-radio' ); ?></button>
                    </div>
                    <div class="asrp-save-card">
                        <?php submit_button( __( 'Save player settings', 'awobaz-single-radio' ), 'primary large', 'submit', false ); ?>
                        <p><?php esc_html_e( 'Your station and design settings are stored only on this WordPress site.', 'awobaz-single-radio' ); ?></p>
                    </div>
                </aside>
            </form>
        </div>
        <?php
    }

    private function field( $key, $label, $type, $s, $placeholder = '', $wide = false ) {
        $class = $wide ? 'asrp-field asrp-field-wide' : 'asrp-field';
        printf(
            '<div class="%1$s"><label for="asrp_%2$s">%3$s</label><input id="asrp_%2$s" name="%4$s[%2$s]" type="%5$s" value="%6$s" placeholder="%7$s"></div>',
            esc_attr( $class ),
            esc_attr( $key ),
            esc_html( $label ),
            esc_attr( self::OPTION ),
            esc_attr( $type ),
            esc_attr( $s[ $key ] ?? '' ),
            esc_attr( $placeholder )
        );
    }

    private function color_field( $key, $label, $s ) {
        printf(
            '<label class="asrp-color-field" for="asrp_%1$s"><span>%2$s</span><span class="asrp-color-control"><input id="asrp_%1$s" name="%3$s[%1$s]" type="color" value="%4$s"><code data-color-code>%4$s</code></span></label>',
            esc_attr( $key ),
            esc_html( $label ),
            esc_attr( self::OPTION ),
            esc_attr( $s[ $key ] ?? '#000000' )
        );
    }

    private function toggle( $key, $label, $description, $s ) {
        printf(
            '<label class="asrp-toggle-card"><span><strong>%1$s</strong><small>%2$s</small></span><span class="asrp-switch"><input type="checkbox" name="%3$s[%4$s]" value="1" %5$s><i></i></span></label>',
            esc_html( $label ),
            esc_html( $description ),
            esc_attr( self::OPTION ),
            esc_attr( $key ),
            checked( $s[ $key ], '1', false )
        );
    }

    private function select_card( $name, $value, $label, $description, $s ) {
        printf(
            '<label class="asrp-style-card"><input type="radio" name="%1$s[%2$s]" value="%3$s" %4$s><span class="asrp-style-swatch asrp-style-%3$s"><i></i><b></b><em></em></span><strong>%5$s</strong><small>%6$s</small></label>',
            esc_attr( self::OPTION ),
            esc_attr( $name ),
            esc_attr( $value ),
            checked( $s[ $name ], $value, false ),
            esc_html( $label ),
            esc_html( $description )
        );
    }

    private function preview_markup( $s ) {
        $name = $s['station_name'] ?: __( 'Your station', 'awobaz-single-radio' );
        $sub = trim( implode( ' · ', array_filter( array( $s['frequency'], $s['location'] ) ) ) );
        if ( ! $sub ) {
            $sub = __( 'Live radio', 'awobaz-single-radio' );
        }
        ob_start();
        ?>
        <div class="asrp-admin-preview asrp-style-<?php echo esc_attr( $s['player_style'] ); ?>" data-admin-preview style="--preview-accent:<?php echo esc_attr( $s['accent'] ); ?>;--preview-bg:<?php echo esc_attr( $s['background'] ); ?>;--preview-surface:<?php echo esc_attr( $s['surface'] ); ?>;--preview-text:<?php echo esc_attr( $s['text_color'] ); ?>;--preview-muted:<?php echo esc_attr( $s['muted_color'] ); ?>;--preview-live:<?php echo esc_attr( $s['live_color'] ); ?>;--preview-border:<?php echo esc_attr( $s['border_color'] ); ?>;--preview-radius:<?php echo esc_attr( $s['radius'] ); ?>px">
            <div class="asrp-preview-art shape-<?php echo esc_attr( $s['artwork_shape'] ); ?>" data-preview-art>
                <?php if ( $s['logo_url'] ) : ?><img src="<?php echo esc_url( $s['logo_url'] ); ?>" alt=""><?php else : ?><span>♪</span><?php endif; ?>
            </div>
            <div class="asrp-preview-copy">
                <div class="asrp-preview-title-row"><strong data-preview-name><?php echo esc_html( $name ); ?></strong><span class="asrp-preview-live" data-preview-live><i></i>LIVE</span></div>
                <small data-preview-sub><?php echo esc_html( $sub ); ?></small>
                <span class="asrp-preview-now"><?php esc_html_e( 'Now Playing', 'awobaz-single-radio' ); ?> · <?php esc_html_e( 'Artist — Song title', 'awobaz-single-radio' ); ?></span>
                <div class="asrp-preview-wave" data-preview-wave><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
            </div>
            <button type="button" class="asrp-preview-play" aria-label="<?php esc_attr_e( 'Preview play button', 'awobaz-single-radio' ); ?>"><span></span></button>
        </div>
        <?php
        return ob_get_clean();
    }

    public function register_assets() {
        wp_register_style( 'asrp-player', plugins_url( 'assets/css/player.css', __FILE__ ), array(), self::VERSION );
        wp_register_script( 'asrp-player', plugins_url( 'assets/js/player.js', __FILE__ ), array(), self::VERSION, true );
    }

    private function enqueue_assets() {
        wp_enqueue_style( 'asrp-player' );
        wp_enqueue_script( 'asrp-player' );
        wp_localize_script(
            'asrp-player',
            'ASRP',
            array(
                'rest' => esc_url_raw( rest_url( self::REST_NS . '/now-playing' ) ),
                'labels' => array(
                    'ready' => __( 'Tap play to listen', 'awobaz-single-radio' ),
                    'pause' => __( 'Pause radio', 'awobaz-single-radio' ),
                    'play' => __( 'Play radio', 'awobaz-single-radio' ),
                    'unavailable' => __( 'Stream unavailable', 'awobaz-single-radio' ),
                    'copied' => __( 'Link copied', 'awobaz-single-radio' ),
                ),
            )
        );
    }

    public function register_rest() {
        register_rest_route(
            self::REST_NS,
            '/now-playing',
            array(
                'methods' => 'GET',
                'callback' => array( $this, 'rest_now_playing' ),
                'permission_callback' => '__return_true',
            )
        );
    }

    public function rest_now_playing() {
        $s = $this->settings();
        if ( empty( $s['metadata_url'] ) ) {
            return rest_ensure_response( $this->empty_metadata() );
        }

        $cache_key = 'asrp_now_' . md5( $s['metadata_url'] . $s['provider'] );
        $cache = get_transient( $cache_key );
        if ( is_array( $cache ) ) {
            return rest_ensure_response( $cache );
        }

        $res = wp_safe_remote_get(
            $s['metadata_url'],
            array(
                'timeout' => 6,
                'redirection' => 3,
                'limit_response_size' => 524288,
                'headers' => array(
                    'Accept' => 'application/json',
                    'User-Agent' => 'AWOBAZ-Single-Radio/' . self::VERSION,
                ),
            )
        );

        $code = is_wp_error( $res ) ? 0 : wp_remote_retrieve_response_code( $res );
        if ( is_wp_error( $res ) || $code < 200 || $code >= 300 ) {
            return rest_ensure_response( $this->empty_metadata() );
        }

        $json = json_decode( wp_remote_retrieve_body( $res ), true );
        if ( ! is_array( $json ) ) {
            return rest_ensure_response( $this->empty_metadata() );
        }

        $data = $this->parse_metadata( $json, $s['provider'] );
        set_transient( $cache_key, $data, 10 );
        return rest_ensure_response( $data );
    }

    private function parse_metadata( array $json, $provider ) {
        $artist = '';
        $title = '';
        $text = '';
        $art = '';
        $listeners = null;

        if ( 'azuracast' === $provider || ( 'auto' === $provider && isset( $json['now_playing']['song'] ) ) ) {
            $artist = (string) ( $json['now_playing']['song']['artist'] ?? '' );
            $title = (string) ( $json['now_playing']['song']['title'] ?? '' );
            $text = (string) ( $json['now_playing']['song']['text'] ?? '' );
            $art = (string) ( $json['now_playing']['song']['art'] ?? '' );
            $listeners = isset( $json['listeners']['current'] ) ? (int) $json['listeners']['current'] : null;
        } elseif ( 'icecast' === $provider || ( 'auto' === $provider && isset( $json['icestats'] ) ) ) {
            $source = $json['icestats']['source'] ?? array();
            if ( isset( $source[0] ) && is_array( $source[0] ) ) {
                $source = $source[0];
            }
            if ( is_array( $source ) ) {
                $text = (string) ( $source['title'] ?? '' );
                $listeners = isset( $source['listeners'] ) ? (int) $source['listeners'] : null;
            }
        } elseif ( 'shoutcast' === $provider ) {
            $text = (string) ( $json['songtitle'] ?? $json['song'] ?? $json['title'] ?? '' );
            $listeners = isset( $json['currentlisteners'] ) ? (int) $json['currentlisteners'] : null;
        } else {
            $artist = (string) ( $json['artist'] ?? '' );
            $title = (string) ( $json['title'] ?? '' );
            $text = (string) ( $json['song'] ?? $json['text'] ?? '' );
            $art = (string) ( $json['art'] ?? $json['artwork'] ?? $json['cover'] ?? '' );
        }

        if ( ! $text ) {
            $text = trim( $artist && $title ? $artist . ' — ' . $title : ( $title ?: $artist ) );
        }
        if ( ( ! $artist || ! $title ) && false !== strpos( $text, ' - ' ) ) {
            list( $a, $t ) = array_map( 'trim', explode( ' - ', $text, 2 ) );
            $artist = $artist ?: $a;
            $title = $title ?: $t;
        }

        return array(
            'available' => (bool) ( $text || $artist || $title ),
            'artist' => sanitize_text_field( $artist ),
            'title' => sanitize_text_field( $title ),
            'text' => sanitize_text_field( $text ),
            'art' => esc_url_raw( $art ),
            'listeners' => $listeners,
            'updated_at' => time(),
        );
    }

    private function empty_metadata() {
        return array(
            'available' => false,
            'artist' => '',
            'title' => '',
            'text' => '',
            'art' => '',
            'listeners' => null,
            'updated_at' => time(),
        );
    }

    public function shortcode() {
        $s = $this->settings();
        if ( empty( $s['stream_url'] ) ) {
            return current_user_can( 'manage_options' )
                ? '<div class="asrp-setup-note"><strong>' . esc_html__( 'AWOBAZ Radio Player:', 'awobaz-single-radio' ) . '</strong> ' . esc_html__( 'Add your stream URL in Radio Player settings.', 'awobaz-single-radio' ) . '</div>'
                : '';
        }

        $this->enqueue_assets();
        $name = $s['station_name'] ?: __( 'Live Radio', 'awobaz-single-radio' );
        $payload = array(
            'name' => $name,
            'stream' => $s['stream_url'],
            'logo' => $s['logo_url'],
            'website' => $s['website'],
            'autoplay' => '1' === $s['autoplay'],
        );
        $sub = trim( implode( ' · ', array_filter( array( $s['frequency'], $s['location'] ) ) ) );

        ob_start();
        ?>
        <div class="asrp-wrap asrp-style-<?php echo esc_attr( $s['player_style'] ); ?><?php echo '1' === $s['sticky'] ? ' is-sticky' : ''; ?>" data-asrp data-config="<?php echo esc_attr( wp_json_encode( $payload ) ); ?>" style="--asrp-accent:<?php echo esc_attr( $s['accent'] ); ?>;--asrp-bg:<?php echo esc_attr( $s['background'] ); ?>;--asrp-surface:<?php echo esc_attr( $s['surface'] ); ?>;--asrp-text:<?php echo esc_attr( $s['text_color'] ); ?>;--asrp-muted:<?php echo esc_attr( $s['muted_color'] ); ?>;--asrp-live:<?php echo esc_attr( $s['live_color'] ); ?>;--asrp-border:<?php echo esc_attr( $s['border_color'] ); ?>;--asrp-radius:<?php echo esc_attr( $s['radius'] ); ?>px">
            <audio data-asrp-audio preload="none"></audio>
            <div class="asrp-card">
                <div class="asrp-art shape-<?php echo esc_attr( $s['artwork_shape'] ); ?>" data-asrp-art>
                    <?php if ( $s['logo_url'] ) : ?><img src="<?php echo esc_url( $s['logo_url'] ); ?>" alt="<?php echo esc_attr( $name ); ?>"><?php else : ?><span aria-hidden="true">♪</span><?php endif; ?>
                    <span class="asrp-art-live-ring" aria-hidden="true"></span>
                </div>

                <div class="asrp-copy">
                    <div class="asrp-title-row">
                        <strong class="asrp-station-name"><?php echo esc_html( $name ); ?></strong>
                        <?php if ( '1' === $s['show_live_badge'] ) : ?><span class="asrp-live"><i></i><?php esc_html_e( 'LIVE', 'awobaz-single-radio' ); ?></span><?php endif; ?>
                    </div>
                    <?php if ( $sub ) : ?><div class="asrp-sub"><?php echo esc_html( $sub ); ?></div><?php endif; ?>
                    <div class="asrp-now-block">
                        <span class="asrp-now-label"><?php esc_html_e( 'NOW PLAYING', 'awobaz-single-radio' ); ?></span>
                        <div class="asrp-now" data-asrp-now><?php esc_html_e( 'Tap play to listen', 'awobaz-single-radio' ); ?></div>
                    </div>
                    <?php if ( '1' === $s['show_wave'] ) : ?>
                    <div class="asrp-wave" aria-hidden="true"><?php for ( $i = 0; $i < 22; $i++ ) : ?><i></i><?php endfor; ?></div>
                    <?php endif; ?>
                </div>

                <div class="asrp-controls">
                    <button class="asrp-play" type="button" data-asrp-toggle aria-label="<?php esc_attr_e( 'Play radio', 'awobaz-single-radio' ); ?>">
                        <svg class="asrp-icon-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                        <svg class="asrp-icon-pause" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h4v14H7zm6 0h4v14h-4z"/></svg>
                    </button>
                    <div class="asrp-secondary-controls">
                        <?php if ( '1' === $s['show_volume'] ) : ?>
                        <button class="asrp-icon-btn" type="button" data-asrp-mute aria-label="<?php esc_attr_e( 'Mute', 'awobaz-single-radio' ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9H4zm11.5 3a3.5 3.5 0 0 0-1.5-2.9v5.8a3.5 3.5 0 0 0 1.5-2.9z"/></svg></button>
                        <input class="asrp-volume" data-asrp-volume type="range" min="0" max="1" step="0.05" value="0.85" aria-label="<?php esc_attr_e( 'Volume', 'awobaz-single-radio' ); ?>">
                        <?php endif; ?>
                        <?php if ( '1' === $s['show_share'] ) : ?>
                        <button class="asrp-icon-btn" type="button" data-asrp-share aria-label="<?php esc_attr_e( 'Share', 'awobaz-single-radio' ); ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 16a3 3 0 0 0-2.4 1.2l-7-4.1a3.4 3.4 0 0 0 0-2.2l7-4.1A3 3 0 1 0 15 5a3 3 0 0 0 .1.7l-7 4.1a3 3 0 1 0 0 4.4l7 4.1A3 3 0 1 0 18 16z"/></svg></button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php if ( '1' === $s['show_credit'] ) : ?>
                <div class="asrp-credit">
                    <span><?php esc_html_e( 'Powered by', 'awobaz-single-radio' ); ?></span>
                    <a href="https://awobazdts.com/" target="_blank" rel="noopener noreferrer">AWOBAZ DTS Inc</a>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}

new AWOBAZ_Single_Radio_Player();
