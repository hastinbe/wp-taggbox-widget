<?php
/**
 * Plugin Name:       Tagbox Widget
 * Plugin URI:        https://taggbox.com/widget/
 * Description:       Display your social media content with the Tagbox Wordpress plugin - including hashtags and user content - in a beautiful and richly interactive view.
 * Version:           3.4.2
 * Author:            Tagbox
 * Author URI:        https://taggbox.com/widget/
 */

if (!defined('WPINC')) {
    die;
}

// Define plugin constants.
if (!defined('TAGGBOX_PLUGIN_VERSION')) {
    define('TAGGBOX_PLUGIN_VERSION', '3.4.2');
}
if (!defined('TAGGBOX_PLUGIN_DIR_PATH')) {
    define('TAGGBOX_PLUGIN_DIR_PATH', plugin_dir_path(__FILE__));
}
if (!defined('TAGGBOX_PLUGIN_URL')) {
    define('TAGGBOX_PLUGIN_URL', plugins_url() . '/taggbox-widget');
}
if (!defined('TAGGBOX_PLUGIN_REDIRECT_URL')) {
    define('TAGGBOX_PLUGIN_REDIRECT_URL', get_admin_url(null, 'admin.php?page='));
}
if (!defined('TAGGBOX_APP_URL')) {
    define('TAGGBOX_APP_URL', 'https://app.taggbox.com/widget/');
}
if (!defined('TAGGBOX_PLUGIN_API_URL')) {
    define('TAGGBOX_PLUGIN_API_URL', 'https://app.taggbox.com/web-admin/plugin/');
}
if (!defined('TAGGBOX_PLUGIN_SOCIAL_LOGIN_CALL_BACK_URL')) {
    define('TAGGBOX_PLUGIN_SOCIAL_LOGIN_CALL_BACK_URL', admin_url() . 'admin.php?page=taggbox');
}

// Include helper file.
include_once TAGGBOX_PLUGIN_DIR_PATH . 'helper/helper.php';

/**
 * Get the table prefix for Taggbox tables.
 * Uses WordPress table prefix, but maintains backward compatibility
 * for existing installations that may have used 'wp_' prefix.
 *
 * @return string Table prefix to use.
 */
function ___taggbox_get_table_prefix() {
    global $wpdb;
    static $prefix = null;

    // Cache the prefix to avoid repeated checks.
    if ($prefix !== null) {
        return $prefix;
    }

    $current_prefix = $wpdb->prefix;
    $legacy_prefix  = 'wp_';

    // If current prefix is 'wp_', use it (backward compatibility).
    if ($current_prefix === $legacy_prefix) {
        $prefix = $current_prefix;
        return $prefix;
    }

    // Check if legacy tables exist (for existing installations).
    $legacy_table = $legacy_prefix . 'taggbox_user';
    $table_exists  = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $legacy_table));

    // If legacy tables exist, use legacy prefix for backward compatibility.
    if ($table_exists) {
        $prefix = $legacy_prefix;
        return $prefix;
    }

    // Otherwise, use current WordPress prefix.
    $prefix = $current_prefix;
    return $prefix;
}

/**
 * Get table name with proper prefix.
 *
 * @param string $table_name Table name without prefix (e.g., 'taggbox_user').
 * @return string Full table name with prefix.
 */
function ___taggbox_get_table_name($table_name) {
    return ___taggbox_get_table_prefix() . $table_name;
}

/**
 * Add settings link to plugin actions.
 *
 * @param array $links Plugin action links.
 * @return array Modified plugin action links.
 */
function ___taggbox_SettingsLink($links) {
    array_unshift($links, '<a href="admin.php?page=taggbox">Settings</a>');
    return $links;
}
add_filter('plugin_action_links_' . plugin_basename(__FILE__), '___taggbox_SettingsLink');

/**
 * Enqueue plugin scripts and styles.
 */
function ___taggbox_plugin_scripts_css() {
    if (is_admin()) {
        // CSS.
        wp_enqueue_style(
            'wp_taggbox-style',
            TAGGBOX_PLUGIN_URL . '/assets/css/style.css',
            '',
            TAGGBOX_PLUGIN_VERSION
        );

        // JavaScript.
        wp_enqueue_script('jquery');
        wp_enqueue_script(
            'wp_taggbox-jquery-validate',
            TAGGBOX_PLUGIN_URL . '/assets/js/jquery.validate.min.js',
            array('jquery'),
            TAGGBOX_PLUGIN_VERSION,
            true
        );
        wp_enqueue_script(
            'wp_taggbox-script',
            TAGGBOX_PLUGIN_URL . '/assets/js/script.js',
            array('jquery'),
            TAGGBOX_PLUGIN_VERSION,
            true
        );

        // Localize script with security nonce.
        $__taggbox__api_call_security_nones = wp_create_nonce('__taggbox__api_call_security_nones');
        wp_localize_script(
            'wp_taggbox-script',
            '__taggbox__api_call_security_nones_object',
            array('__taggbox__api_call_security_nones' => $__taggbox__api_call_security_nones)
        );

        wp_localize_script(
            'wp_taggbox-script',
            'taggboxAjaxurl',
            array('ajax_url' => admin_url('admin-ajax.php'))
        );

        // Gutenberg block support.
        if (function_exists('register_block_type')) {
            wp_register_script(
                'editor-js',
                TAGGBOX_PLUGIN_URL . '/assets/js/editor/editor.js',
                array('wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-data', 'wp-compose'),
                rand(1000, 9999)
            );
            register_block_type(
                'taggbox-block/taggbox',
                array(
                    'editor_script' => 'editor-js',
                    'editor_style'  => 'editor-css',
                    'style'         => 'editor-style-css',
                )
            );
        }
    }

    // Enqueue embed script for frontend.
    wp_enqueue_script(
        'wp_taggbox-embed',
        TAGGBOX_PLUGIN_URL . '/assets/js/embed-lite.min.js',
        array(),
        TAGGBOX_PLUGIN_VERSION,
        true
    );
}
add_action('init', '___taggbox_plugin_scripts_css');

/**
 * Add defer attribute to embed script.
 *
 * @param string $tag    Script tag HTML.
 * @param string $handle Script handle.
 * @return string Modified script tag.
 */
add_filter('script_loader_tag', function ($tag, $handle) {
    if ('embbedJs' !== $handle) {
        return $tag;
    }
    return str_replace(' src', ' defer src', $tag);
}, 10, 2);

/**
 * Add admin menu page.
 */
function ___taggbox_plugin_menus() {
    ob_start();
    ?>
    <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 141.4 141.4" width="200px" height="200px">
        <title>Tagbox Icon</title>
        <g id="Layer_2" data-name="Layer 2">
            <g id="Layer_1-2" data-name="Layer 1">
                <g id="Layer_2-2" data-name="Layer 2">
                    <path fill="#ccc" d="M70.7,141.4a70.7,70.7,0,1,1,70.7-70.7A70.82,70.82,0,0,1,70.7,141.4Zm0-135.7a65,65,0,1,0,65,65A65,65,0,0,0,70.7,5.7Z" />
                </g>
                <g id="Layer_3" data-name="Layer 3">
                    <path fill="#ccc" d="M133,70.7A62.4,62.4,0,1,1,70.6,8.3,62.42,62.42,0,0,1,133,70.7Z" />
                </g>
                <g id="Layer_4" data-name="Layer 4">
                    <polygon points="115.4 45.3 26 45.3 26 73.2 51.9 73.2 51.9 107.2 90.5 73.2 115.4 73.2 115.4 45.3" />
                </g>
            </g>
        </g>
    </svg>
    <?php
    $svg = ob_get_clean();
    add_menu_page(
        'Tagbox',
        'Tagbox Widget',
        'manage_options',
        'taggbox',
        '___taggbox_view',
        'data:image/svg+xml;base64,' . base64_encode($svg)
    );
}
add_action('admin_menu', '___taggbox_plugin_menus');

/**
 * Display plugin admin view.
 */
function ___taggbox_view() {
    if (!empty(___taggbox_user()->isLogin) && ___taggbox_user()->isLogin === 'yes') {
        include_once TAGGBOX_PLUGIN_DIR_PATH . 'views/widgetView.php';
    } else {
        include_once TAGGBOX_PLUGIN_DIR_PATH . 'views/loginView.php';
    }
}

/**
 * Start session if not already started.
 */
function start_session() {
    if (!session_id()) {
        session_start();
    }
}
add_action('init', 'start_session', 1);

/**
 * Generate CSRF token.
 *
 * @return string CSRF token.
 */
function ___taggbox_generate_csrf_token() {
    if (empty($_SESSION['___taggbox_csrf'])) {
        $_SESSION['___taggbox_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['___taggbox_csrf'];
}

/**
 * Handle AJAX requests.
 */
add_action('wp_ajax_data', '___taggbox_data_ajax_handler');
function ___taggbox_data_ajax_handler() {
    if (!current_user_can('manage_options')) {
        return ___taggbox_exit_with_danger('You do not have sufficient permissions to access this page.');
    }

    if (empty($_REQUEST['param'])) {
        return false;
    }

    $data = ___tagbox__sanitize_request_data($_REQUEST);
    $data = (object) $data;

    // Verify nonce for AJAX security.
    $__taggbox__apiCallSecurityNones = isset($data->__taggbox__api_call_security_nones)
        ? sanitize_text_field($data->__taggbox__api_call_security_nones)
        : '';

    if (!wp_verify_nonce($__taggbox__apiCallSecurityNones, '__taggbox__api_call_security_nones')) {
        return ___taggbox_exit_with_danger('Something went wrong please try after sometime');
    }

    // Sanitize all input.
    foreach ($data as $key => $value) {
        if (!in_array($key, array('email', 'password'), true)) {
            ___taggbox_input_sanitize($value);
        }
    }

    global $wpdb;
    $action = $data->param;
    $param  = array();

    switch ($action) {
        case 'taggboxLogin':
            if (empty($data->email) || empty($data->password)) {
                return ___taggbox_exit_with_danger('Something went wrong please try after sometime');
            }

            $param['email']    = sanitize_email($data->email);
            $param['password'] = $data->password;

            $response = ___taggbox_wp_api_call(TAGGBOX_PLUGIN_API_URL . 'api/login', $param, array());
            unset($param);
            $response = ___taggbox_manage_api_response($response);

            if (___taggbox_login($response->data) === true) {
                return ___taggbox_exit_with_success(
                    array('redirectUrl' => TAGGBOX_PLUGIN_REDIRECT_URL . 'taggbox')
                );
            } else {
                return ___taggbox_exit_with_danger();
            }

        case 'taggboxLogout':
            if (___taggbox_logout() === true) {
                return ___taggbox_exit_with_success(
                    array('redirectUrl' => TAGGBOX_PLUGIN_REDIRECT_URL . 'taggbox')
                );
            }
            return ___taggbox_exit_with_danger();

        case 'updateWidgetAccordingUser':
            $userDetails = ___taggbox_user();
            $email       = sanitize_email($userDetails->email);
            $userId      = sanitize_key($_REQUEST['userid']);

            if (___taggbox_manage_active_widgets_user($userId) !== true) {
                return ___taggbox_exit_with_danger();
            }

            if ($userDetails->userId === $userId) {
                ___taggbox_manage_widget($email);
            } else {
                ___taggbox_manage_widget($email, $userId);
            }

            return ___taggbox_exit_with_success();

        case 'taggboxRefresh':
            $user   = ___taggbox_user();
            $email  = sanitize_email($user->email);
            $userId = sanitize_key($user->userId);

            ___taggbox_manage_widget($email);
            $response = ___taggbox_wp_api_call(
                TAGGBOX_PLUGIN_API_URL . 'api/collaborator',
                array('user_id' => $userId),
                'Authorization:' . $user->accessToken
            );
            $response = ___taggbox_manage_api_response($response);

            if (___taggbox_login($response->data) === true) {
                ___taggbox_manage_collaborator($response->collaborators, $userId);
            }

            foreach ($response->collaborators as $res) {
                ___taggbox_manage_widget($email, $res->id);
            }

            ___taggbox_manage_active_widgets_user($userId);
            return ___taggbox_exit_with_success();

        default:
            return ___taggbox_exit_with_danger();
    }
}

/**
 * Handle social login callback.
 */
if (isset($_GET['code']) && $_GET['code'] == 200 && isset($_GET['csrf'])) {
    if (!session_id()) {
        session_start();
    }

    // Verify CSRF token.
    $___taggbox_csrf            = sanitize_text_field($_GET['csrf']);
    $___taggbox_sessionCsrfToken = $_SESSION['___taggbox_csrf'];
    unset($_SESSION['___taggbox_csrf']);

    if (!hash_equals($___taggbox_sessionCsrfToken, $___taggbox_csrf)) {
        header('Location: ' . TAGGBOX_PLUGIN_REDIRECT_URL . 'taggbox&error=s-w-r');
        exit();
    }

    if (isset($_POST['response'])) {
        // Security fix for CVE-2023-52225: Prevent PHP Object Injection.
        // Validate and decode the response data securely.
        $decoded_data = base64_decode($_POST['response'], true);

        if ($decoded_data === false) {
            header('Location: ' . TAGGBOX_PLUGIN_REDIRECT_URL . 'taggbox&error=social-login-error');
            exit();
        }

        // Use json_decode only - NEVER use unserialize() on user input.
        $response = json_decode($decoded_data, true);

        // Validate that json_decode succeeded and returned an array.
        if ($response === null || json_last_error() !== JSON_ERROR_NONE || !is_array($response)) {
            header('Location: ' . TAGGBOX_PLUGIN_REDIRECT_URL . 'taggbox&error=social-login-error');
            exit();
        }

        // Validate required fields exist before accessing them.
        if (!isset($response['user_id']) || !isset($response['emailId']) ||
            !isset($response['name']) || !isset($response['accessToken'])) {
            header('Location: ' . TAGGBOX_PLUGIN_REDIRECT_URL . 'taggbox&error=social-login-error');
            exit();
        }

        // Sanitize all input fields.
        $response['user_id']       = sanitize_key($response['user_id']);
        $response['owner']         = isset($response['owner']) ? sanitize_key($response['owner']) : '';
        $response['name']          = sanitize_text_field($response['name']);
        $response['firstName']     = isset($response['firstName']) ? sanitize_text_field($response['firstName']) : '';
        $response['lastName']     = isset($response['lastName']) ? sanitize_text_field($response['lastName']) : '';
        $response['emailId']      = sanitize_email($response['emailId']);
        $response['activeProduct'] = isset($response['activeProduct']) ? sanitize_key($response['activeProduct']) : '';
        $response['accessToken']   = sanitize_text_field($response['accessToken']);
        $response['collaboratorlist'] = isset($response['collaboratorlist']) ? $response['collaboratorlist'] : array();

        // Additional validation: ensure collaboratorlist is an array if present.
        if (!empty($response['collaboratorlist']) && !is_array($response['collaboratorlist'])) {
            header('Location: ' . TAGGBOX_PLUGIN_REDIRECT_URL . 'taggbox&error=social-login-error');
            exit();
        }

        $response = (object) $response;

        if (___taggbox_login($response) === true) {
            header('Location: ' . TAGGBOX_PLUGIN_REDIRECT_URL . 'taggbox');
            exit();
        }
    } else {
        header('Location: ' . TAGGBOX_PLUGIN_REDIRECT_URL . 'taggbox&error=social-login-error');
        exit();
    }
} elseif (isset($_GET['code']) && $_GET['code'] == 400 && isset($_GET['csrf'])) {
    header('Location: ' . TAGGBOX_PLUGIN_REDIRECT_URL . 'taggbox&error=social-login-error');
    exit();
}

/**
 * Handle user login.
 *
 * @param object $response Login response data.
 * @return bool True on success, false on failure.
 */
function ___taggbox_login($response) {
    global $wpdb;
    $return = false;
    $user   = ___taggbox_user($response->emailId);

    $table_name = ___taggbox_get_table_name('taggbox_user');

    if (empty($user->email)) {
        if ($wpdb->query(
            $wpdb->prepare(
                "INSERT INTO {$table_name} (userId, name, email, accessToken, isLogin) VALUES (%d, %s, %s, %s, %s)",
                $response->user_id,
                $response->name,
                $response->emailId,
                $response->accessToken,
                'yes'
            )
        )) {
            $return = true;
        }
    } else {
        if ($wpdb->query(
            $wpdb->prepare(
                "UPDATE {$table_name} SET userId = %d, name = %s, email = %s, accessToken = %s, isLogin = %s WHERE email = %s",
                $response->user_id,
                $response->name,
                $response->emailId,
                $response->accessToken,
                'yes',
                $response->emailId
            )
        )) {
            $return = true;
        }
    }

    if ($return === true) {
        ___taggbox_manage_widget($response->emailId);

        if (count(array($response->collaboratorlist))) {
            ___taggbox_manage_collaborator($response->collaboratorlist, $response->user_id);

            foreach ($response->collaboratorlist as $collaborator) {
                ___taggbox_manage_widget($response->emailId, $collaborator->id);
            }
        }

        ___taggbox_manage_active_widgets_user($response->user_id);
    }

    return $return;
}

/**
 * Handle user logout.
 *
 * @return bool True on success, false on failure.
 */
function ___taggbox_logout() {
    global $wpdb;
    $return = false;

    $table_name = ___taggbox_get_table_name('taggbox_user');
    if ($wpdb->query($wpdb->prepare("UPDATE {$table_name} SET isLogin = %s WHERE isLogin = %s", 'no', 'yes'))) {
        $return = true;
    }

    return $return;
}

/**
 * Get user details.
 *
 * @param string|null $email User email address.
 * @return object|string User object or empty string.
 */
function ___taggbox_user($email = null) {
    $user = '';
    global $wpdb;

    $table_name = ___taggbox_get_table_name('taggbox_user');
    if ($email === null) {
        $user = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table_name} WHERE (isLogin = '%s')", 'yes'));
    } else {
        $user = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table_name} WHERE (email = '%s')", $email));
    }

    $user = (!empty($user)) ? $user[0] : '';

    return $user;
}

/**
 * Get collaborator details.
 *
 * @param int $userId User ID.
 * @return array Collaborator list.
 */
function ___taggbox_collaborator($userId) {
    global $wpdb;
    $table_name = ___taggbox_get_table_name('taggbox_collaborator');
    return $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table_name} WHERE (userId = '%d')", $userId));
}

/**
 * Manage collaborators.
 *
 * @param array $collaboratorList List of collaborators.
 * @param int   $userId          User ID.
 * @return bool True on success.
 */
function ___taggbox_manage_collaborator($collaboratorList, $userId) {
    global $wpdb;

    $prevCollaboratorList = ___taggbox_convert_object_to_array(___taggbox_collaborator($userId));
    $collaboratorList     = ___taggbox_convert_object_to_array($collaboratorList);
    $collaboratorListIds  = array();

    if (is_array($collaboratorList)) {
        $collaboratorListIds = array_column($collaboratorList, 'id');
    }

    if (is_array($prevCollaboratorList)) {
        $prevCollaboratorListIds = array_column($prevCollaboratorList, 'collaboratorId');
        $commonCollaboratorIds   = array_intersect($prevCollaboratorListIds, $collaboratorListIds);
        $prevCollaboratorListIds = array_diff($prevCollaboratorListIds, $commonCollaboratorIds); // Delete.
        $collaboratorListIds      = array_diff($collaboratorListIds, $commonCollaboratorIds); // Insert.
    } else {
        $prevCollaboratorListIds = array();
    }

    $collaborator_table = ___taggbox_get_table_name('taggbox_collaborator');
    $widget_table       = ___taggbox_get_table_name('taggbox_widget');

    // Delete removed collaborators.
    if (count($prevCollaboratorListIds)) {
        foreach ($prevCollaboratorListIds as $delId) {
            if ($wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$collaborator_table} WHERE collaboratorId = %d AND userId = %d",
                    $delId,
                    $userId
                )
            )) {
                $wpdb->query($wpdb->prepare("DELETE FROM {$widget_table} WHERE userId = %d", $delId));
            }
        }
    }

    // Insert or update collaborators.
    foreach ($collaboratorList as $key => $collaborator) {
        if (in_array($collaborator['id'], $collaboratorListIds, true)) {
            // Insert.
            $wpdb->query(
                $wpdb->prepare(
                    "INSERT INTO {$collaborator_table} (userId, collaboratorId, name) VALUES (%d, %d, %s)",
                    $userId,
                    $collaboratorList[$key]['id'],
                    $collaboratorList[$key]['name']
                )
            );
        } elseif (in_array($collaborator['id'], $commonCollaboratorIds, true)) {
            // Update.
            $wpdb->query(
                $wpdb->prepare(
                    "UPDATE {$collaborator_table} SET userId = %d, name = %s WHERE collaboratorId = %d AND userId = %d",
                    $userId,
                    $collaboratorList[$key]['name'],
                    $collaborator['id'],
                    $userId
                )
            );
        }
    }

    return true;
}

/**
 * Get widget details.
 *
 * @param int $userId User ID.
 * @return array Widget list.
 */
function ___taggbox_widget($userId) {
    global $wpdb;
    $table_name = ___taggbox_get_table_name('taggbox_widget');
    return $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table_name} WHERE(userId = '%s')", $userId));
}

/**
 * Get active widget user.
 *
 * @return int Active user ID or 0.
 */
function ___taggbox_active_widget_user() {
    global $wpdb;
    $table_name  = ___taggbox_get_table_name('taggbox_active_widget_user');
    $activeUsers = $wpdb->get_results("SELECT * FROM {$table_name}");
    return empty($activeUsers) ? 0 : $activeUsers[0]->userId;
}

/**
 * Manage active widget user.
 *
 * @param int $userId User ID.
 * @return bool True on success.
 */
function ___taggbox_manage_active_widgets_user($userId) {
    global $wpdb;
    $return            = false;
    $activeWidgetUserId = ___taggbox_active_widget_user();

    if ($activeWidgetUserId === $userId) {
        $return = true;
    } else {
        $table_name = ___taggbox_get_table_name('taggbox_active_widget_user');
        if ($activeWidgetUserId === '') {
            if ($wpdb->query($wpdb->prepare("INSERT INTO {$table_name} (userId) VALUES (%d)", $userId))) {
                $return = true;
            }
        } else {
            if ($wpdb->query($wpdb->prepare("UPDATE {$table_name} SET userId = %d WHERE id = %d", $userId, 1))) {
                $return = true;
            }
        }
    }

    return $return;
}

/**
 * Manage widgets.
 *
 * @param string $userEmailId   User email ID.
 * @param int    $collaboratorId Collaborator ID (optional).
 * @return bool True on success.
 */
function ___taggbox_manage_widget($userEmailId, $collaboratorId = null) {
    $user = ___taggbox_user($userEmailId);

    if ($user) {
        $userId   = $user->userId;
        $response = ___taggbox_wp_api_call(
            TAGGBOX_PLUGIN_API_URL . 'api/get_wall',
            array('user_id' => $userId, 'collaborator_id' => $collaboratorId),
            'Authorization:' . $user->accessToken
        );

        if ($response->code === 200) {
            if ($collaboratorId !== null && $collaboratorId !== '') {
                $userId = $collaboratorId;
            }

            global $wpdb;
            $widgetData      = ___taggbox_convert_object_to_array($response->data);
            $widgetList      = array_column($widgetData, 'walls');
            $prevWidgetList  = ___taggbox_convert_object_to_array(___taggbox_widget($userId));
            $widgetListIds   = array();

            if (is_array($widgetList)) {
                $widgetListIds = array_column($widgetList, 'id');
            }

            if (is_array($prevWidgetList)) {
                $prevWidgetListIds = array_column($prevWidgetList, 'widgetId');
                $commonWidgetIds   = array_intersect($prevWidgetListIds, $widgetListIds);
                $prevWidgetListIds = array_diff($prevWidgetListIds, $commonWidgetIds); // Delete.
                $widgetListIds     = array_diff($widgetListIds, $commonWidgetIds); // Insert.
            } else {
                $prevWidgetListIds = array();
            }

            $widget_table = ___taggbox_get_table_name('taggbox_widget');

            // Delete removed widgets.
            if (count($prevWidgetListIds)) {
                foreach ($prevWidgetListIds as $delId) {
                    $wpdb->query(
                        $wpdb->prepare(
                            "DELETE FROM {$widget_table} WHERE widgetId = %d AND userId = %d",
                            $delId,
                            $userId
                        )
                    );
                }
            }

            // Insert or update widgets.
            foreach ($widgetList as $key => $widget) {
                if (in_array($widget['id'], $widgetListIds, true)) {
                    // Insert.
                    $wpdb->query(
                        $wpdb->prepare(
                            "INSERT INTO {$widget_table} (userId, widgetId, name, widgetUrl, feedCount, networkCount, status) VALUES (%d, %d, %s, %s, %d, %d, %d)",
                            $userId,
                            $widgetList[$key]['id'],
                            $widgetList[$key]['name'],
                            $widgetList[$key]['url'],
                            $widgetData[$key]['feed_count'],
                            $widgetData[$key]['network_count'],
                            $widgetList[$key]['status']
                        )
                    );
                } elseif (in_array($widget['id'], $commonWidgetIds, true)) {
                    // Update.
                    $wpdb->query(
                        $wpdb->prepare(
                            "UPDATE {$widget_table} SET userId = %d, name = %s, widgetUrl = %s, feedCount = %d, networkCount = %d, status = %d WHERE widgetId = %d",
                            $userId,
                            $widgetList[$key]['name'],
                            $widgetList[$key]['url'],
                            $widgetData[$key]['feed_count'],
                            $widgetData[$key]['network_count'],
                            $widgetList[$key]['status'],
                            $widget['id']
                        )
                    );
                }
            }
        }
    }

    return true;
}

/**
 * Create database tables on plugin activation.
 */
function ___taggbox_create_database_table_for_plugin() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    // Determine which prefix to use (with backward compatibility).
    $prefix = ___taggbox_get_table_prefix();

    $wpdb->query(
        "CREATE TABLE IF NOT EXISTS `{$prefix}taggbox_user` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `userId` varchar(100) NOT NULL,
            `name` varchar(100) NOT NULL,
            `email` varchar(100) NOT NULL,
            `accessToken` varchar(255) NOT NULL,
            `isLogin` enum('no', 'yes') NOT NULL,
            PRIMARY KEY(`id`)
        ) ENGINE = InnoDB DEFAULT CHARSET = latin1"
    );

    $wpdb->query(
        "CREATE TABLE IF NOT EXISTS `{$prefix}taggbox_collaborator` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `userId` varchar(100) NOT NULL,
            `collaboratorId` varchar(100) NOT NULL,
            `name` varchar(100) NOT NULL,
            PRIMARY KEY(`id`)
        ) ENGINE = InnoDB DEFAULT CHARSET = latin1"
    );

    $wpdb->query(
        "CREATE TABLE IF NOT EXISTS `{$prefix}taggbox_widget` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `widgetId` varchar(100) NOT NULL,
            `userId` varchar(100) NOT NULL,
            `name` varchar(100) NOT NULL,
            `widgetUrl` varchar(100) NOT NULL,
            `feedCount` varchar(100) NULL,
            `networkCount` varchar(100) NULL,
            `status` int(1) NULL,
            PRIMARY KEY(`id`)
        ) ENGINE = InnoDB DEFAULT CHARSET = latin1"
    );

    $wpdb->query(
        "CREATE TABLE IF NOT EXISTS `{$prefix}taggbox_active_widget_user` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `userId` varchar(100) NOT NULL,
            PRIMARY KEY(`id`)
        ) ENGINE = InnoDB DEFAULT CHARSET = latin1"
    );
}
register_activation_hook(__FILE__, '___taggbox_create_database_table_for_plugin');

/**
 * Drop database tables on plugin uninstall/deactivation.
 */
function ___taggbox_drop_database_tables_for_plugin() {
    global $wpdb;
    $prefix = ___taggbox_get_table_prefix();
    $wpdb->query("DROP table IF EXISTS {$prefix}taggbox_user");
    $wpdb->query("DROP table IF EXISTS {$prefix}taggbox_collaborator");
    $wpdb->query("DROP table IF EXISTS {$prefix}taggbox_widget");
    $wpdb->query("DROP table IF EXISTS {$prefix}taggbox_active_widget_user");
}
register_uninstall_hook(__FILE__, '___taggbox_drop_database_tables_for_plugin');
register_deactivation_hook(__FILE__, '___taggbox_drop_database_tables_for_plugin');

/**
 * Shortcode handler for taggbox widget.
 *
 * @param array $attr Shortcode attributes.
 * @return string Shortcode output.
 */
add_shortcode('taggbox', 'taggboxPluginShortCode');
function taggboxPluginShortCode($attr) {
    extract(shortcode_atts(array('height' => '100%', 'width' => '100%'), $attr));
    $widgetId = isset($attr['widgetid']) ? $attr['widgetid'] : '';

    if (!empty($widgetId) && is_numeric($widgetId) &&
        (($width === '' || preg_match('/^\d+(px|%|)$/', $width)) &&
        ($height === '' || preg_match('/^\d+(px|%|)$/', $height)))) {
        $code  = '';
        $code .= '<div class="taggbox" data-widget-id="' . esc_attr($widgetId) . '"></div>';
        $code .= '<script type="text/javascript" src="https://widget.taggbox.com/embed-lite.min.js"></script>';
    } else {
        $code = '<span style="display: block;text-align: center;border: 1px solid #eee;padding: 5px 15px;background-color: #fafafa;">Invalid Parameters Provided In The Tagbox Shortcode.</span>';
    }

    return $code;
}
