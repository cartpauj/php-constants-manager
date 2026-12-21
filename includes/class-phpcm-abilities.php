<?php
/**
 * WordPress Abilities API (6.9+) abilities for PHP Constants Manager.
 *
 * Lets AI agents and other clients (for example through the MCP Adapter plugin)
 * list, read, add, change and delete managed constants. There is no settings
 * screen: abilities are registered when the Abilities API exists and are gated
 * by the same capability as the admin screens.
 *
 * Every ability goes through the same PHPCM_DB layer and helpers the admin UI
 * and WP-CLI use, so behavior matches exactly.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Registers the plugin's abilities.
 */
final class PHPCM_Abilities {

    /**
     * Ability category slug.
     */
    const CATEGORY = 'php-constants-manager';

    /**
     * Ability name prefix (`php-constants-manager/<ability>`).
     */
    const PREFIX = 'php-constants-manager/';

    /**
     * Hook everything up. The Abilities API actions only fire on WordPress 6.9+,
     * so older sites never register anything.
     */
    public static function boot() {
        add_action('wp_abilities_api_categories_init', array(__CLASS__, 'register_category'));
        add_action('wp_abilities_api_init', array(__CLASS__, 'register_abilities'));
    }

    /**
     * Register the ability category.
     */
    public static function register_category() {
        wp_register_ability_category(
            self::CATEGORY,
            array(
                'label'       => __('PHP Constants Manager', 'php-constants-manager'),
                'description' => __('Manage PHP constants (defines) stored by PHP Constants Manager.', 'php-constants-manager'),
            )
        );
    }

    /**
     * Register every ability.
     */
    public static function register_abilities() {
        $name_prop = array(
            'type'        => 'string',
            'description' => __('Constant name, e.g. "WP_DEBUG". Uppercase letters, digits and underscores, starting with a letter.', 'php-constants-manager'),
        );
        $type_prop = array(
            'type'        => 'string',
            'enum'        => phpcm_allowed_types(),
            'description' => __('Value type. Booleans accept true/false/1/0/yes/no/on/off; null ignores the value.', 'php-constants-manager'),
        );
        $value_prop = array(
            'type'        => array('string', 'number', 'boolean', 'null'),
            'description' => __('Value. Checked against the type.', 'php-constants-manager'),
        );

        $definitions = array(
            'list-constants'         => self::args(
                __('List constants', 'php-constants-manager'),
                __('List the constants this plugin manages, with value, type, active state and description. Active constants are defined on every page load. Filter by active state, type or a search term (matches name, value or description).', 'php-constants-manager'),
                self::object_schema(array(
                    'active' => array(
                        'type'        => 'boolean',
                        'description' => __('true for only active constants, false for only inactive. Omit for both.', 'php-constants-manager'),
                    ),
                    'type'   => $type_prop,
                    'search' => array(
                        'type'        => 'string',
                        'description' => __('Search term.', 'php-constants-manager'),
                    ),
                )),
                array(__CLASS__, 'list_constants'),
                true
            ),
            'get-constant'           => self::args(
                __('Get constant', 'php-constants-manager'),
                __('Get one managed constant, plus whether it is actually defined right now and who defined it. A constant already defined elsewhere (e.g. wp-config.php) wins over this plugin\'s value.', 'php-constants-manager'),
                self::object_schema(array('name' => $name_prop), array('name')),
                array(__CLASS__, 'get_constant'),
                true
            ),
            'check-constant'         => self::args(
                __('Check constant', 'php-constants-manager'),
                __('Check whether any PHP constant is defined, its current value, and whether it came from this plugin or somewhere else. Works for constants this plugin does not manage too.', 'php-constants-manager'),
                self::object_schema(array('name' => array(
                    'type'        => 'string',
                    'description' => __('Constant name, e.g. "WP_DEBUG".', 'php-constants-manager'),
                )), array('name')),
                array(__CLASS__, 'check_constant'),
                true
            ),
            'list-defined-constants' => self::args(
                __('List defined constants', 'php-constants-manager'),
                __('List PHP constants currently defined on the site, not just managed ones. Defaults to user-defined constants (WordPress, plugins, wp-config.php); set include_builtin for PHP and extension constants too.', 'php-constants-manager'),
                self::object_schema(array(
                    'search'          => array(
                        'type'        => 'string',
                        'description' => __('Only names containing this text (case-insensitive).', 'php-constants-manager'),
                    ),
                    'include_builtin' => array(
                        'type'        => 'boolean',
                        'description' => __('Include PHP core and extension constants. Default false.', 'php-constants-manager'),
                    ),
                )),
                array(__CLASS__, 'list_defined_constants'),
                true
            ),
            'get-status'             => self::args(
                __('Get status', 'php-constants-manager'),
                __('Plugin status: version, whether its table exists, constant counts, and whether early loading (a must-use plugin that defines constants before other plugins load) is on.', 'php-constants-manager'),
                self::object_schema(array()),
                array(__CLASS__, 'get_status'),
                true
            ),
            'create-constant'        => self::args(
                __('Create constant', 'php-constants-manager'),
                __('Add a new managed constant. It is defined from the next page load when active. Fails if the name is already managed; use update-constant for that.', 'php-constants-manager'),
                self::object_schema(array(
                    'name'        => $name_prop,
                    'value'       => $value_prop,
                    'type'        => $type_prop,
                    'description' => array(
                        'type'        => 'string',
                        'description' => __('Optional note about what the constant is for.', 'php-constants-manager'),
                    ),
                    'active'      => array(
                        'type'        => 'boolean',
                        'description' => __('Whether to define it. Default true.', 'php-constants-manager'),
                    ),
                ), array('name')),
                array(__CLASS__, 'create_constant'),
                false
            ),
            'update-constant'        => self::args(
                __('Update constant', 'php-constants-manager'),
                __('Change a managed constant\'s value, type, description or active state. Only the fields you send are changed. Set active to false to stop defining it without deleting it.', 'php-constants-manager'),
                self::object_schema(array(
                    'name'        => $name_prop,
                    'value'       => $value_prop,
                    'type'        => $type_prop,
                    'description' => array(
                        'type'        => 'string',
                        'description' => __('New description.', 'php-constants-manager'),
                    ),
                    'active'      => array(
                        'type'        => 'boolean',
                        'description' => __('Whether to define it.', 'php-constants-manager'),
                    ),
                ), array('name')),
                array(__CLASS__, 'update_constant'),
                false
            ),
            'delete-constant'        => self::args(
                __('Delete constant', 'php-constants-manager'),
                __('Permanently delete a managed constant. It stops being defined from the next page load. To pause it instead, use update-constant with active false.', 'php-constants-manager'),
                self::object_schema(array('name' => $name_prop), array('name')),
                array(__CLASS__, 'delete_constant'),
                false,
                true
            ),
            'set-early-loading'      => self::args(
                __('Set early loading', 'php-constants-manager'),
                __('Turn early loading on or off. On writes a must-use plugin so managed constants are defined before regular plugins load; off removes it.', 'php-constants-manager'),
                self::object_schema(array('enabled' => array(
                    'type'        => 'boolean',
                    'description' => __('true to turn on, false to turn off.', 'php-constants-manager'),
                )), array('enabled')),
                array(__CLASS__, 'set_early_loading'),
                false
            ),
        );

        foreach ($definitions as $name => $args) {
            wp_register_ability(self::PREFIX . $name, $args);
        }
    }

    /**
     * Build ability args with the plugin's defaults.
     *
     * @param string   $label       Short label.
     * @param string   $description What it does, written for an AI agent.
     * @param array    $schema      Input JSON schema.
     * @param callable $execute     Receives the input array.
     * @param bool     $readonly    Whether it only reads.
     * @param bool     $destructive Whether it deletes data.
     * @return array
     */
    private static function args($label, $description, array $schema, callable $execute, $readonly, $destructive = false) {
        return array(
            'label'               => $label,
            'description'         => $description,
            'category'            => self::CATEGORY,
            'input_schema'        => $schema,
            'execute_callback'    => static function ($input = null) use ($execute) {
                return call_user_func($execute, is_array($input) ? $input : array());
            },
            'permission_callback' => static function () {
                return current_user_can('manage_options');
            },
            'meta'                => array(
                'annotations'  => array(
                    'readonly'    => (bool) $readonly,
                    'destructive' => (bool) $destructive,
                    'idempotent'  => (bool) $readonly,
                ),
                'show_in_rest' => true,
                'mcp'          => array('public' => true),
            ),
        );
    }

    /**
     * Object input schema. With no required properties, the empty-array default
     * lets clients call the ability with no input at all.
     *
     * An empty property map is left out: PHP JSON-encodes an empty array as [],
     * which strict MCP clients (Cursor, OpenCode) reject, hiding every tool. A
     * stdClass instead would fatal in WordPress's schema validation when a
     * caller sends any input key.
     *
     * @param array    $properties Property schemas.
     * @param string[] $required   Required property names.
     * @return array
     */
    private static function object_schema(array $properties, array $required = array()) {
        $schema = array(
            'type'    => 'object',
            'default' => array(),
        );

        if ($properties) {
            $schema['properties'] = $properties;
        }

        if ($required) {
            $schema['required'] = $required;
            unset($schema['default']);
        }

        return $schema;
    }

    /* ------------------------------------------------------------------
     * Callbacks
     * ------------------------------------------------------------------ */

    /**
     * List managed constants.
     */
    public static function list_constants(array $input) {
        $query = array();
        if (isset($input['active'])) {
            $query['is_active'] = (bool) $input['active'];
        }
        if (!empty($input['type'])) {
            $query['type'] = (string) $input['type'];
        }
        if (isset($input['search']) && '' !== (string) $input['search']) {
            $query['search'] = (string) $input['search'];
        }

        $rows = array();
        foreach (self::db()->get_constants($query) as $row) {
            $rows[] = self::row_to_array($row);
        }

        return array(
            'count'     => count($rows),
            'constants' => $rows,
        );
    }

    /**
     * Get one managed constant with its live state.
     */
    public static function get_constant(array $input) {
        $row = self::find($input);
        if (is_wp_error($row)) {
            return $row;
        }

        return array_merge(self::row_to_array($row), self::live_state($row->name));
    }

    /**
     * Check any constant, managed or not.
     */
    public static function check_constant(array $input) {
        $name = isset($input['name']) ? trim((string) $input['name']) : '';
        if ('' === $name) {
            return new WP_Error('phpcm_missing_name', __('Send a constant name.', 'php-constants-manager'));
        }

        $row = self::db()->get_constant_by_name($name);

        return array_merge(
            array(
                'name'    => $name,
                'managed' => (bool) $row,
                'managed_active' => $row ? (bool) $row->is_active : null,
            ),
            self::live_state($name)
        );
    }

    /**
     * List every currently defined constant.
     */
    public static function list_defined_constants(array $input) {
        $search  = isset($input['search']) ? strtolower((string) $input['search']) : '';
        $builtin = !empty($input['include_builtin']);

        $rows = array();
        foreach (get_defined_constants(true) as $category => $constants) {
            if (!$builtin && 'user' !== $category) {
                continue;
            }
            foreach ($constants as $name => $value) {
                if ('' !== $search && false === strpos(strtolower($name), $search)) {
                    continue;
                }
                $rows[] = array(
                    'name'     => $name,
                    'value'    => self::export_value($value),
                    'category' => $category,
                );
            }
        }

        usort($rows, static function ($a, $b) {
            return strcmp($a['name'], $b['name']);
        });

        return array(
            'count'     => count($rows),
            'constants' => $rows,
        );
    }

    /**
     * Plugin health.
     */
    public static function get_status() {
        $db     = self::db();
        $exists = $db->table_exists();
        $total  = $exists ? (int) $db->count_constants() : 0;
        $active = $exists ? (int) $db->count_constants(array('is_active' => true)) : 0;

        return array(
            'version'            => defined('PHPCM_VERSION') ? PHPCM_VERSION : '',
            'table_exists'       => $exists,
            'constants_total'    => $total,
            'constants_active'   => $active,
            'constants_inactive' => $total - $active,
            'early_loading'      => (bool) get_option('phpcm_early_loading_enabled', false),
            'early_loader_file'  => file_exists(WPMU_PLUGIN_DIR . '/0001-php-constants-manager-early.php'),
        );
    }

    /**
     * Add a constant.
     */
    public static function create_constant(array $input) {
        $name = isset($input['name']) ? trim((string) $input['name']) : '';
        if (!phpcm_validate_constant_name($name)) {
            return self::invalid_name_error();
        }

        $db = self::db();
        if ($db->get_constant_by_name($name)) {
            return new WP_Error(
                'phpcm_exists',
                /* translators: %s: constant name */
                sprintf(__('"%s" is already managed. Use update-constant to change it.', 'php-constants-manager'), $name)
            );
        }

        $type  = isset($input['type']) ? (string) $input['type'] : 'string';
        $value = self::checked_value(array_key_exists('value', $input) ? $input['value'] : '', $type);
        if (is_wp_error($value)) {
            return $value;
        }

        $result = $db->insert_constant(array(
            'name'        => $name,
            'value'       => $value,
            'type'        => $type,
            'is_active'   => isset($input['active']) ? (bool) $input['active'] : true,
            'description' => isset($input['description']) ? sanitize_textarea_field((string) $input['description']) : '',
        ));
        if (false === $result) {
            return new WP_Error('phpcm_save_failed', __('Could not save the constant.', 'php-constants-manager'));
        }

        return self::saved_result($name);
    }

    /**
     * Change a constant.
     */
    public static function update_constant(array $input) {
        $row = self::find($input);
        if (is_wp_error($row)) {
            return $row;
        }

        $update = array();
        $type   = isset($input['type']) ? (string) $input['type'] : $row->type;

        if (isset($input['type'])) {
            if (!in_array($type, phpcm_allowed_types(), true)) {
                return self::invalid_type_error($type);
            }
            $update['type'] = $type;
        }

        if (array_key_exists('value', $input) || isset($update['type'])) {
            // A type change without a new value re-checks the stored value, so
            // the row never ends up with a value that doesn't fit its type.
            $raw   = array_key_exists('value', $input) ? $input['value'] : $row->value;
            $value = self::checked_value($raw, $type);
            if (is_wp_error($value)) {
                return $value;
            }
            $update['value'] = $value;
        }

        if (isset($input['description'])) {
            $update['description'] = sanitize_textarea_field((string) $input['description']);
        }

        if (isset($input['active'])) {
            $update['is_active'] = (bool) $input['active'];
        }

        if (!$update) {
            return new WP_Error('phpcm_nothing_to_update', __('Nothing to change. Send value, type, description or active.', 'php-constants-manager'));
        }

        if (false === self::db()->update_constant($row->id, $update)) {
            return new WP_Error('phpcm_save_failed', __('Could not save the constant.', 'php-constants-manager'));
        }

        return self::saved_result($row->name);
    }

    /**
     * Delete a constant.
     */
    public static function delete_constant(array $input) {
        $row = self::find($input);
        if (is_wp_error($row)) {
            return $row;
        }

        if (false === self::db()->delete_constant($row->id)) {
            return new WP_Error('phpcm_delete_failed', __('Could not delete the constant.', 'php-constants-manager'));
        }

        return array(
            'deleted' => true,
            'name'    => $row->name,
            'note'    => __('It stops being defined from the next page load, unless something else (e.g. wp-config.php) defines it.', 'php-constants-manager'),
        );
    }

    /**
     * Turn early loading on or off.
     */
    public static function set_early_loading(array $input) {
        $enabled = !empty($input['enabled']);
        $result  = PHP_Constants_Manager::get_instance()->set_early_loading($enabled);
        if (is_wp_error($result)) {
            return $result;
        }

        return array('early_loading' => $enabled);
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ------------------------------------------------------------------ */

    /**
     * @return PHPCM_DB
     */
    private static function db() {
        return PHP_Constants_Manager::get_instance()->get_db();
    }

    /**
     * Find a managed constant from the input's name.
     *
     * @return object|WP_Error
     */
    private static function find(array $input) {
        $name = isset($input['name']) ? trim((string) $input['name']) : '';
        $row  = '' !== $name ? self::db()->get_constant_by_name($name) : null;

        if (!$row) {
            return new WP_Error(
                'phpcm_not_found',
                /* translators: %s: constant name */
                sprintf(__('"%s" is not managed by PHP Constants Manager. Use list-constants to see managed constants.', 'php-constants-manager'), $name)
            );
        }

        return $row;
    }

    /**
     * Turn an incoming value into the stored string for a type, or an error.
     *
     * @param mixed  $value Raw value (string, number, bool or null).
     * @param string $type  Type.
     * @return string|WP_Error
     */
    private static function checked_value($value, $type) {
        if (!in_array($type, phpcm_allowed_types(), true)) {
            return self::invalid_type_error($type);
        }

        if (is_bool($value)) {
            $value = $value ? 'true' : 'false';
        } elseif (null === $value) {
            $value = '';
        } elseif (is_scalar($value)) {
            $value = sanitize_textarea_field((string) $value);
        } else {
            return new WP_Error('phpcm_invalid_value', __('The value must be a string, number, boolean or null.', 'php-constants-manager'));
        }

        $check = phpcm_validate_constant_value($value, $type);
        if ($check['error']) {
            return new WP_Error('phpcm_invalid_value', wp_strip_all_tags(html_entity_decode($check['message'], ENT_QUOTES)));
        }

        return $check['value'];
    }

    /**
     * Result after a save: the row plus a warning when something else already
     * defines the constant, so this plugin's value won't take effect.
     */
    private static function saved_result($name) {
        $row    = self::db()->get_constant_by_name($name);
        $result = array_merge(array('saved' => true), $row ? self::row_to_array($row) : array('name' => $name));

        $plugin = PHP_Constants_Manager::get_instance();
        if ($row && $row->is_active && 'elsewhere' === $plugin->get_constant_source($name)) {
            $result['warning'] = sprintf(
                /* translators: 1: constant name, 2: existing value */
                __('"%1$s" is already defined elsewhere (e.g. wp-config.php) as %2$s. This plugin\'s value only takes effect once that definition is removed.', 'php-constants-manager'),
                $name,
                wp_json_encode(self::export_value(constant($name)))
            );
        }

        return $result;
    }

    /**
     * Whether a constant is defined now, by whom, and its value.
     */
    private static function live_state($name) {
        $source  = PHP_Constants_Manager::get_instance()->get_constant_source($name);
        $defined = null !== $source;

        return array(
            'defined'       => $defined,
            // early-load, plugin, elsewhere, or null when not defined.
            'defined_by'    => $source,
            'current_value' => $defined ? self::export_value(constant($name)) : null,
        );
    }

    /**
     * A PHP value as plain JSON data (no HTML escaping, unlike the display helper).
     */
    private static function export_value($value) {
        if (is_scalar($value) || null === $value) {
            return $value;
        }
        if (is_array($value)) {
            return 'Array(' . count($value) . ')';
        }
        if (is_object($value)) {
            return 'Object(' . get_class($value) . ')';
        }
        return (string) $value;
    }

    /**
     * DB row as an array.
     */
    private static function row_to_array($row) {
        return array(
            'id'          => (int) $row->id,
            'name'        => $row->name,
            'value'       => $row->value,
            'type'        => $row->type,
            'typed_value' => self::export_value(phpcm_cast_value($row->value, $row->type)),
            'active'      => (bool) $row->is_active,
            'description' => (string) $row->description,
            'created_at'  => $row->created_at,
            'updated_at'  => $row->updated_at,
        );
    }

    private static function invalid_name_error() {
        return new WP_Error('phpcm_invalid_name', __('Invalid constant name. It must start with an uppercase letter and contain only uppercase letters, digits and underscores.', 'php-constants-manager'));
    }

    private static function invalid_type_error($type) {
        return new WP_Error(
            'phpcm_invalid_type',
            /* translators: 1: given type, 2: allowed types */
            sprintf(__('Invalid type "%1$s". Use one of: %2$s.', 'php-constants-manager'), $type, implode(', ', phpcm_allowed_types()))
        );
    }
}
