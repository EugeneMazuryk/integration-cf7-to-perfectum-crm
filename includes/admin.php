<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ---------------------------------------------------------------------------
// Register admin menu
// ---------------------------------------------------------------------------
add_action( 'admin_menu', function () {
    global $wl_perfectum_page_hook, $admin_page_hooks;

    // Contact Form 7 >= 6.2 uses 'wpcf7-dashboard' as the top-level slug, older versions use 'wpcf7'.
    $parent = isset( $admin_page_hooks['wpcf7-dashboard'] ) ? 'wpcf7-dashboard' : 'wpcf7';

    $wl_perfectum_page_hook = add_submenu_page(
            $parent,
            __( 'Perfectum CRM — CF7 Sync', 'weblorem-sync-cf7-perfectum-crm' ),
            __( 'Sync with Perfectum CRM', 'weblorem-sync-cf7-perfectum-crm' ),
            'manage_options',
            'wl-perfectum-crm',
            'wl_perfectum_admin_page'
    );
}, 30 );

// ---------------------------------------------------------------------------
// "Settings" link on the Plugins screen
// ---------------------------------------------------------------------------
add_filter( 'plugin_action_links_' . plugin_basename( WL_PERFECTUM_PLUGIN_FILE ), function ( array $links ): array {
    $url = admin_url( 'admin.php?page=wl-perfectum-crm' );
    array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'weblorem-sync-cf7-perfectum-crm' ) . '</a>' );
    return $links;
} );

// ---------------------------------------------------------------------------
// Enqueue admin styles/scripts only on plugin page
// ---------------------------------------------------------------------------
add_action( 'admin_enqueue_scripts', function ( string $hook ) {
    global $wl_perfectum_page_hook;

    if ( empty( $wl_perfectum_page_hook ) || $wl_perfectum_page_hook !== $hook ) {
        return;
    }

    wp_enqueue_style(
            'wl-perfectum-admin',
            plugin_dir_url( dirname( __FILE__ ) ) . 'assets/admin.css',
            array(),
            WL_PERFECTUM_VERSION
    );
    wp_enqueue_script(
            'wl-perfectum-admin',
            plugin_dir_url( dirname( __FILE__ ) ) . 'assets/admin.js',
            array( 'jquery' ),
            WL_PERFECTUM_VERSION,
            true
    );
    wp_localize_script(
            'wl-perfectum-admin',
            'wlPerfectum',
            array(
                    'nonce'      => wp_create_nonce( 'wl_perfectum_admin' ),
                    'confirmDel' => __( 'Delete this form?', 'weblorem-sync-cf7-perfectum-crm' ),
                    'expand'     => __( '▸ Expand', 'weblorem-sync-cf7-perfectum-crm' ),
                    'collapse'   => __( '▾ Collapse', 'weblorem-sync-cf7-perfectum-crm' ),
                    'newForm'    => __( 'New form', 'weblorem-sync-cf7-perfectum-crm' ),
            )
    );
} );

// ---------------------------------------------------------------------------
// Save handler
// ---------------------------------------------------------------------------
add_action( 'admin_init', function () {
    if ( ! isset( $_POST['wl_perfectum_save'] ) && ! isset( $_POST['wl_perfectum_clear_log'] ) ) {
        return;
    }
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Access denied.', 'weblorem-sync-cf7-perfectum-crm' ) );
    }
    check_admin_referer( 'wl_perfectum_save_action', 'wl_perfectum_nonce' );

    if ( isset( $_POST['wl_perfectum_clear_log'] ) ) {
        delete_option( WL_PERFECTUM_OPTION_LOG );
        add_settings_error( 'wl_perfectum_messages', 'wl_perfectum_log_cleared', __( 'Error log cleared.', 'weblorem-sync-cf7-perfectum-crm' ), 'updated' );
        return;
    }

    // --- Global settings ---
    $old_settings = get_option( WL_PERFECTUM_OPTION_SETTINGS, array() );
    $api_url_raw  = isset( $_POST['api_url'] ) ? sanitize_text_field( wp_unslash( $_POST['api_url'] ) ) : '';
    $api_key_raw  = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';
    $api_url      = esc_url_raw( $api_url_raw, array( 'https', 'http' ) );

    // The key is never printed back into the form: an empty field keeps the stored key.
    if ( '' === $api_key_raw && ! empty( $old_settings['api_key'] ) ) {
        $api_key_raw = $old_settings['api_key'];
    }

    update_option(
            WL_PERFECTUM_OPTION_SETTINGS,
            array(
                    'api_url' => $api_url,
                    'api_key' => $api_key_raw,
            )
    );

    if ( '' !== $api_url && 0 === strpos( $api_url, 'http://' ) ) {
        add_settings_error(
                'wl_perfectum_messages',
                'wl_perfectum_http',
                __( 'The API URL uses http://. The API key is sent unencrypted — use https:// if possible.', 'weblorem-sync-cf7-perfectum-crm' ),
                'warning'
        );
    }

    // --- Forms ---
    $forms        = array();
    $form_ids     = isset( $_POST['form_id'] ) ? wp_unslash( $_POST['form_id'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per item below.
    $form_labels  = isset( $_POST['form_label'] ) ? wp_unslash( $_POST['form_label'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $form_enabled = isset( $_POST['form_enabled'] ) ? wp_unslash( $_POST['form_enabled'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $endpoints    = isset( $_POST['endpoint'] ) ? wp_unslash( $_POST['endpoint'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $dn_prefixes  = isset( $_POST['display_name_prefix'] ) ? wp_unslash( $_POST['display_name_prefix'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $source_vals  = isset( $_POST['static_source'] ) ? wp_unslash( $_POST['static_source'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $status_vals  = isset( $_POST['static_status'] ) ? wp_unslash( $_POST['static_status'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $cf7_entities = isset( $_POST['custom_field_entity'] ) ? wp_unslash( $_POST['custom_field_entity'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

    $cf7_fields_all = isset( $_POST['cf7_field'] ) ? wp_unslash( $_POST['cf7_field'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $crm_fields_all = isset( $_POST['crm_field'] ) ? wp_unslash( $_POST['crm_field'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
    $is_custom_all  = isset( $_POST['is_custom'] ) ? wp_unslash( $_POST['is_custom'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

    if ( ! is_array( $form_ids ) ) {
        $form_ids = array();
    }

    foreach ( $form_ids as $i => $form_id ) {
        $form_id = absint( $form_id );
        if ( $form_id <= 0 ) {
            continue;
        }

        $field_map   = array();
        $cf7_rows    = is_array( $cf7_fields_all[ $i ] ?? null ) ? $cf7_fields_all[ $i ] : array();
        $crm_rows    = is_array( $crm_fields_all[ $i ] ?? null ) ? $crm_fields_all[ $i ] : array();
        $custom_rows = is_array( $is_custom_all[ $i ] ?? null ) ? $is_custom_all[ $i ] : array();

        foreach ( $cf7_rows as $j => $cf7_field ) {
            $crm_field = sanitize_key( $crm_rows[ $j ] ?? '' );
            if ( empty( $crm_field ) ) {
                continue;
            }
            $field_map[] = array(
                    'cf7_field' => sanitize_text_field( $cf7_field ),
                    'crm_field' => $crm_field,
                    'is_custom' => isset( $custom_rows[ $j ] ) ? 1 : 0,
            );
        }

        $forms[] = array(
                'form_id'             => $form_id,
                'form_label'          => sanitize_text_field( $form_labels[ $i ] ?? '' ),
                'enabled'             => isset( $form_enabled[ $i ] ) ? 1 : 0,
                'endpoint'            => wl_perfectum_sanitize_endpoint( is_string( $endpoints[ $i ] ?? null ) ? sanitize_text_field( $endpoints[ $i ] ) : '' ),
                'display_name_prefix' => sanitize_text_field( $dn_prefixes[ $i ] ?? '' ),
                'custom_field_entity' => sanitize_key( $cf7_entities[ $i ] ?? 'leads' ),
                'field_map'           => $field_map,
                'static_fields'       => array(
                        'source' => sanitize_text_field( $source_vals[ $i ] ?? '' ),
                        'status' => sanitize_text_field( $status_vals[ $i ] ?? '' ),
                ),
        );
    }

    update_option( WL_PERFECTUM_OPTION_FORMS, $forms );

    $seen_ids = array();
    foreach ( $forms as $saved_form ) {
        $label = $saved_form['form_label'] ?: ( '#' . $saved_form['form_id'] );
        if ( ! empty( $saved_form['enabled'] ) && ( '' === $saved_form['static_fields']['source'] || '' === $saved_form['static_fields']['status'] ) ) {
            add_settings_error(
                    'wl_perfectum_messages',
                    'wl_perfectum_missing_' . $saved_form['form_id'],
                    sprintf(
                    /* translators: %s: form label */
                            __( 'Form "%s" is active, but Lead Source or Lead Status is empty. Perfectum CRM may reject such leads.', 'weblorem-sync-cf7-perfectum-crm' ),
                            $label
                    ),
                    'warning'
            );
        }
        if ( isset( $seen_ids[ $saved_form['form_id'] ] ) ) {
            add_settings_error(
                    'wl_perfectum_messages',
                    'wl_perfectum_dup_' . $saved_form['form_id'],
                    sprintf(
                    /* translators: %s: form label */
                            __( 'Form "%s" is configured more than once. Only the first active configuration is used.', 'weblorem-sync-cf7-perfectum-crm' ),
                            $label
                    ),
                    'warning'
            );
        }
        $seen_ids[ $saved_form['form_id'] ] = true;
    }

    add_settings_error(
            'wl_perfectum_messages',
            'wl_perfectum_saved',
            __( 'Settings saved.', 'weblorem-sync-cf7-perfectum-crm' ),
            'updated'
    );
} );

// ---------------------------------------------------------------------------
// Helper: get all CF7 forms for dropdown
// ---------------------------------------------------------------------------
function wl_perfectum_get_cf7_forms(): array {
    $result = array();

    $cf7_posts = get_posts(
            array(
                    'post_type'      => 'wpcf7_contact_form',
                    'posts_per_page' => - 1,
                    'post_status'    => 'publish',
                    'orderby'        => 'title',
                    'order'          => 'ASC',
            )
    );

    if ( ! empty( $cf7_posts ) ) {
        foreach ( $cf7_posts as $post ) {
            $result[ $post->ID ] = $post->post_title;
        }
    }

    return $result;
}

// ---------------------------------------------------------------------------
// Admin page renderer
// ---------------------------------------------------------------------------
function wl_perfectum_admin_page(): void {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    settings_errors( 'wl_perfectum_messages' );

    $settings  = get_option( WL_PERFECTUM_OPTION_SETTINGS, array() );
    $forms     = get_option( WL_PERFECTUM_OPTION_FORMS, array() );
    $cf7_forms = wl_perfectum_get_cf7_forms();

    $api_url = $settings['api_url'] ?? '';
    $api_key = $settings['api_key'] ?? '';

    $const_url_defined = defined( 'PERFECTUM_API_URL' );
    $const_key_defined = defined( 'PERFECTUM_API_KEY' );
    ?>
    <div class="wrap wl-perfectum-wrap">
        <h1>
            <span class="dashicons dashicons-rest-api"></span>
            <?php esc_html_e( 'Create Leads in Perfectum CRM from Contact Form 7', 'weblorem-sync-cf7-perfectum-crm' ); ?>
        </h1>

        <form method="post" action="" id="wl-perfectum-form">
            <?php wp_nonce_field( 'wl_perfectum_save_action', 'wl_perfectum_nonce' ); ?>

            <?php /* ====== GLOBAL SETTINGS ====== */ ?>
            <div class="wl-card">
                <h2>
                    <?php esc_html_e( 'Global API Settings', 'weblorem-sync-cf7-perfectum-crm' ); ?>
                </h2>
                <?php if ( $const_url_defined || $const_key_defined ) : ?>
                    <div class="notice notice-info inline">
                        <p>
                            <?php if ( $const_url_defined ) : ?>
                                <?php
                                echo wp_kses_post(
                                        sprintf(
                                        /* translators: %s: constant name */
                                                __( '<strong>%s</strong> is defined in <code>wp-config.php</code> — the URL field is ignored.<br>', 'weblorem-sync-cf7-perfectum-crm' ),
                                                'PERFECTUM_API_URL'
                                        )
                                );
                                ?>
                            <?php endif; ?>
                            <?php if ( $const_key_defined ) : ?>
                                <?php
                                echo wp_kses_post(
                                        sprintf(
                                        /* translators: %s: constant name */
                                                __( '<strong>%s</strong> is defined in <code>wp-config.php</code> — the Key field is ignored.', 'weblorem-sync-cf7-perfectum-crm' ),
                                                'PERFECTUM_API_KEY'
                                        )
                                );
                                ?>
                            <?php endif; ?>
                        </p>
                    </div>
                <?php endif; ?>
                <table class="form-table">
                    <tr>
                        <th>
                            <label for="api_url"><?php esc_html_e( 'API URL', 'weblorem-sync-cf7-perfectum-crm' ); ?></label>
                        </th>
                        <td>
                            <input type="url" id="api_url" name="api_url"
                                   value="<?php echo esc_attr( $api_url ); ?>"
                                   class="regular-text"
                                    <?php echo $const_url_defined ? 'disabled' : ''; ?>>
                            <p class="description">
                                <?php
                                echo wp_kses_post(
                                        __( 'Base URL of the Perfectum CRM API, e.g. <code>https://perfectum.crm/api</code>', 'weblorem-sync-cf7-perfectum-crm' )
                                );
                                ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th>
                            <label for="api_key"><?php esc_html_e( 'API Key', 'weblorem-sync-cf7-perfectum-crm' ); ?></label>
                        </th>
                        <td>
                            <input type="password" id="api_key" name="api_key" value=""
                                   autocomplete="new-password"
                                   placeholder="<?php echo '' !== $api_key ? esc_attr( '••••••••' ) : ''; ?>"
                                   class="regular-text"
                                    <?php echo $const_key_defined ? 'disabled' : ''; ?>>
                            <p class="description">
                                <?php esc_html_e( 'API key (create it in Settings → System → API Keys)', 'weblorem-sync-cf7-perfectum-crm' ); ?>
                                <?php if ( '' !== $api_key ) : ?>
                                    <br><?php esc_html_e( 'A key is saved. Leave this field empty to keep it.', 'weblorem-sync-cf7-perfectum-crm' ); ?>
                                <?php endif; ?>
                            </p>
                        </td>
                    </tr>
                </table>
            </div>

            <?php /* ====== FORMS LIST ====== */ ?>
            <div class="wl-card">
                <h2><?php esc_html_e( 'Contact Form 7 Forms', 'weblorem-sync-cf7-perfectum-crm' ); ?></h2>
                <p class="description">
                    <?php
                    echo wp_kses_post(
                            __( 'Configure field mapping for each form. CF7 fields are the <code>name</code> attribute of the form input.', 'weblorem-sync-cf7-perfectum-crm' )
                    );
                    ?>
                </p>

                <div id="wl-forms-list">
                    <?php foreach ( $forms as $i => $form_config ) : ?>
                        <?php wl_perfectum_render_form_block( $i, $form_config, $cf7_forms ); ?>
                    <?php endforeach; ?>
                </div>

                <button type="button" id="wl-add-form" class="button button-secondary" style="margin-top:12px">
                    <?php esc_html_e( '+ Add form', 'weblorem-sync-cf7-perfectum-crm' ); ?>
                </button>
            </div>

            <?php /* ====== ERROR LOG ====== */ ?>
            <?php $log = get_option( WL_PERFECTUM_OPTION_LOG, array() ); ?>
            <?php if ( ! empty( $log ) && is_array( $log ) ) : ?>
                <div class="wl-card">
                    <h2><?php esc_html_e( 'Recent sync errors', 'weblorem-sync-cf7-perfectum-crm' ); ?></h2>
                    <table class="widefat striped">
                        <thead>
                        <tr>
                            <th><?php esc_html_e( 'Time', 'weblorem-sync-cf7-perfectum-crm' ); ?></th>
                            <th><?php esc_html_e( 'Endpoint', 'weblorem-sync-cf7-perfectum-crm' ); ?></th>
                            <th><?php esc_html_e( 'Error', 'weblorem-sync-cf7-perfectum-crm' ); ?></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ( $log as $entry ) : ?>
                            <tr>
                                <td><?php echo esc_html( wp_date( 'Y-m-d H:i:s', (int) ( $entry['time'] ?? 0 ) ) ); ?></td>
                                <td><code><?php echo esc_html( $entry['endpoint'] ?? '' ); ?></code></td>
                                <td><?php echo esc_html( $entry['message'] ?? '' ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <p>
                        <button type="submit" name="wl_perfectum_clear_log" value="1" class="button button-secondary">
                            <?php esc_html_e( 'Clear log', 'weblorem-sync-cf7-perfectum-crm' ); ?>
                        </button>
                    </p>
                </div>
            <?php endif; ?>

            <?php /* ====== SUBMIT ====== */ ?>
            <p class="submit">
                <button type="submit" name="wl_perfectum_save" class="button button-primary button-large">
                    <?php esc_html_e( 'Save settings', 'weblorem-sync-cf7-perfectum-crm' ); ?>
                </button>
            </p>
        </form>
    </div>

    <?php /* Hidden template for JS cloning */ ?>
    <script type="text/template" id="wl-form-template">
        <?php wl_perfectum_render_form_block( '__INDEX__', array(), $cf7_forms ); ?>
    </script>

    <?php /* Hidden template for a field row */ ?>
    <script type="text/template" id="wl-field-row-template">
        <?php wl_perfectum_render_field_row( '__INDEX__', '__ROW__', array() ); ?>
    </script>
    <?php
}

// ---------------------------------------------------------------------------
// Render one form configuration block
// ---------------------------------------------------------------------------
function wl_perfectum_render_form_block( $index, array $config, array $cf7_forms ): void {
    $form_id             = (int) ( $config['form_id'] ?? 0 );
    $form_label          = $config['form_label'] ?? '';
    $enabled             = ! empty( $config['enabled'] );
    $endpoint            = $config['endpoint'] ?? '/leads';
    $display_name_prefix = $config['display_name_prefix'] ?? '';
    $static_source       = $config['static_fields']['source'] ?? '';
    $static_status       = $config['static_fields']['status'] ?? '';
    $custom_entity       = $config['custom_field_entity'] ?? 'leads';
    $field_map           = $config['field_map'] ?? array();

    $selected_title = '';
    if ( $form_id && isset( $cf7_forms[ $form_id ] ) ) {
        $selected_title = $cf7_forms[ $form_id ];
    } elseif ( $form_id ) {
        $selected_title = sprintf(
        /* translators: %s: form ID */
                __( 'ID: %s (not found)', 'weblorem-sync-cf7-perfectum-crm' ),
                $form_id
        );
    } else {
        $selected_title = __( 'New form', 'weblorem-sync-cf7-perfectum-crm' );
    }
    ?>
    <div class="wl-form-block is-collapsed" data-index="<?php echo esc_attr( $index ); ?>">
        <div class="wl-form-block__header">
			<span class="wl-form-block__title dashicons-before dashicons-feedback">
				<?php echo esc_html( $selected_title ?: __( 'New form', 'weblorem-sync-cf7-perfectum-crm' ) ); ?>
			</span>
            <label class="wl-toggle">
                <input type="checkbox" name="form_enabled[<?php echo esc_attr( $index ); ?>]"
                       value="1" <?php checked( $enabled ); ?>>
                <span><?php esc_html_e( 'Active', 'weblorem-sync-cf7-perfectum-crm' ); ?></span>
            </label>
            <button type="button" class="button button-link-delete wl-remove-form">
                <?php esc_html_e( '✕ Delete', 'weblorem-sync-cf7-perfectum-crm' ); ?>
            </button>
            <button type="button" class="button button-link wl-toggle-form" aria-expanded="false">
                <?php esc_html_e( '▸ Expand', 'weblorem-sync-cf7-perfectum-crm' ); ?>
            </button>
        </div>

        <div class="wl-form-block__body">

            <table class="form-table">
                <tr>
                    <th>
                        <?php esc_html_e( 'Contact Form 7', 'weblorem-sync-cf7-perfectum-crm' ); ?>
                    </th>
                    <td>
                        <select name="form_id[<?php echo esc_attr( $index ); ?>]"
                                class="wl-select-form-id" required>
                            <option value=""><?php esc_html_e( '— select a contact form —', 'weblorem-sync-cf7-perfectum-crm' ); ?></option>
                            <?php foreach ( $cf7_forms as $fid => $ftitle ) : ?>
                                <option value="<?php echo esc_attr( $fid ); ?>"
                                        <?php selected( $form_id, $fid ); ?>>
                                    <?php echo esc_html( $ftitle ); ?> (ID: <?php echo esc_html( (string) $fid ); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th>
                        <label><?php esc_html_e( 'Label (for admin)', 'weblorem-sync-cf7-perfectum-crm' ); ?></label>
                    </th>
                    <td>
                        <input type="text" name="form_label[<?php echo esc_attr( $index ); ?>]"
                               value="<?php echo esc_attr( $form_label ); ?>" class="regular-text"
                               placeholder="<?php esc_attr_e( 'E.g.: General feedback form', 'weblorem-sync-cf7-perfectum-crm' ); ?>">
                    </td>
                </tr>
                <tr>
                    <th><label><?php esc_html_e( 'Prefix to lead name', 'weblorem-sync-cf7-perfectum-crm' ); ?></label></th>
                    <td>
                        <input type="text" name="display_name_prefix[<?php echo esc_attr( $index ); ?>]"
                               value="<?php echo esc_attr( $display_name_prefix ); ?>" class="regular-text"
                               placeholder="<?php esc_attr_e( 'Form from page', 'weblorem-sync-cf7-perfectum-crm' ); ?>">
                        <p class="description">
                            <?php
                            echo wp_kses_post(
                                    __( 'The page title from the form (<code>page_title</code>) will be automatically appended to this text.', 'weblorem-sync-cf7-perfectum-crm' )
                            );
                            ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Lead Source (Source ID)', 'weblorem-sync-cf7-perfectum-crm' ); ?></th>
                    <td>
                        <input type="text" name="static_source[<?php echo esc_attr( $index ); ?>]"
                               value="<?php echo esc_attr( $static_source ); ?>" class="small-text">
                        <p class="description">
                            <?php
                            echo wp_kses_post(
                                    __( 'ID of the lead source value <code>source</code>.<br><b>(required)</b>', 'weblorem-sync-cf7-perfectum-crm' )
                            );
                            ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Lead Status (Status ID)', 'weblorem-sync-cf7-perfectum-crm' ); ?></th>
                    <td>
                        <input type="text" name="static_status[<?php echo esc_attr( $index ); ?>]"
                               value="<?php echo esc_attr( $static_status ); ?>" class="small-text">
                        <p class="description">
                            <?php
                            echo wp_kses_post(
                                    __( 'ID of the lead status value <code>status</code>.<br><b>(required)</b>', 'weblorem-sync-cf7-perfectum-crm' )
                            );
                            ?>
                        </p>
                    </td>
                </tr>
            </table>

            <?php /* Field mapping table */ ?>
            <h3><?php esc_html_e( 'Field mapping', 'weblorem-sync-cf7-perfectum-crm' ); ?></h3>
            <table class="wl-field-map widefat" data-index="<?php echo esc_attr( $index ); ?>">
                <thead>
                <tr>
                    <th><?php echo wp_kses_post( __( 'CF7 field <small>(name="")</small>', 'weblorem-sync-cf7-perfectum-crm' ) ); ?></th>
                    <th><?php esc_html_e( 'CRM field', 'weblorem-sync-cf7-perfectum-crm' ); ?></th>
                    <th title="<?php esc_attr_e( 'Send to custom_fields', 'weblorem-sync-cf7-perfectum-crm' ); ?>">
                        <?php esc_html_e( 'Custom?', 'weblorem-sync-cf7-perfectum-crm' ); ?>
                    </th>
                    <th></th>
                </tr>
                </thead>
                <tbody class="wl-field-rows">
                <?php if ( empty( $field_map ) ) : ?>
                    <?php wl_perfectum_render_field_row( $index, 0, array() ); ?>
                <?php else : ?>
                    <?php foreach ( $field_map as $j => $row ) : ?>
                        <?php wl_perfectum_render_field_row( $index, $j, $row ); ?>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
                <tfoot>
                <tr>
                    <td colspan="4">
                        <button type="button" class="button button-secondary wl-add-field">
                            <?php esc_html_e( '+ Add field', 'weblorem-sync-cf7-perfectum-crm' ); ?>
                        </button>
                    </td>
                </tr>
                </tfoot>
            </table>

        </div><!-- /.wl-form-block__body -->
    </div><!-- /.wl-form-block -->
    <?php
}

// ---------------------------------------------------------------------------
// Render one field mapping row
// ---------------------------------------------------------------------------
function wl_perfectum_render_field_row( $form_index, $row_index, array $row ): void {
    $cf7_field = $row['cf7_field'] ?? '';
    $crm_field = $row['crm_field'] ?? '';
    $is_custom = ! empty( $row['is_custom'] );
    ?>
    <tr class="wl-field-row">
        <td>
            <input type="text"
                   name="cf7_field[<?php echo esc_attr( $form_index ); ?>][<?php echo esc_attr( $row_index ); ?>]"
                   value="<?php echo esc_attr( $cf7_field ); ?>"
                   placeholder="your-name"
                   class="regular-text">
        </td>
        <td>
            <input type="text"
                   name="crm_field[<?php echo esc_attr( $form_index ); ?>][<?php echo esc_attr( $row_index ); ?>]"
                   value="<?php echo esc_attr( $crm_field ); ?>"
                   placeholder="name"
                   class="regular-text">
        </td>
        <td style="text-align:center">
            <input type="checkbox"
                   name="is_custom[<?php echo esc_attr( $form_index ); ?>][<?php echo esc_attr( $row_index ); ?>]"
                   value="1" <?php checked( $is_custom ); ?>>
        </td>
        <td>
            <button type="button" class="button button-link-delete wl-remove-field" title="<?php esc_attr_e( 'Remove row', 'weblorem-sync-cf7-perfectum-crm' ); ?>">✕</button>
        </td>
    </tr>
    <?php
}
