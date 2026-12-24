<?php
/**
 * Plugin Name:       Quiddo ID Finder
 * Description:       Instantly see the ID of any post, page, custom post type, media item, taxonomy term or user. Adds an ID column, a copy-to-clipboard badge, an editor panel and an admin bar item.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Avijit Das
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       quiddo-id-finder
 *
 * @package Quiddo_ID_Finder
 */

defined( 'ABSPATH' ) || exit;

define( 'AVI_QUIDDO_VERSION', '1.0.0' );
define( 'AVI_QUIDDO_FILE', __FILE__ );
define( 'AVI_QUIDDO_URL', plugin_dir_url( __FILE__ ) );

/**
 * Main plugin class.
 */
final class Avi_Quiddo_ID_Finder {

	const OPTION = 'avi_quiddo_options';
	const SLUG   = 'quiddo-id-finder';

	/**
	 * Singleton instance.
	 *
	 * @var Avi_Quiddo_ID_Finder|null
	 */
	private static $instance = null;

	/**
	 * Cached options.
	 *
	 * @var array|null
	 */
	private $options = null;

	/**
	 * Settings page hook suffix.
	 *
	 * @var string
	 */
	private $settings_hook = '';

	/**
	 * Get the instance.
	 *
	 * @return Avi_Quiddo_ID_Finder
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'register_admin_hooks' ) );
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( AVI_QUIDDO_FILE ), array( $this, 'action_links' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_node' ), 100 );
	}

	/* ---------------------------------------------------------------------
	 * Options
	 * ------------------------------------------------------------------ */

	/**
	 * Default options.
	 *
	 * @return array
	 */
	private function get_defaults() {
		return array(
			'post_types'       => array_values( get_post_types( array( 'public' => true, 'show_ui' => true ), 'names' ) ),
			'taxonomies'       => array_values( get_taxonomies( array( 'public' => true, 'show_ui' => true ), 'names' ) ),
			'users'            => 1,
			'show_column'      => 1,
			'show_row_action'  => 0,
			'show_publish_box' => 1,
			'show_editor'      => 1,
			'show_admin_bar'   => 1,
		);
	}

	/**
	 * Get saved options merged with defaults.
	 *
	 * @return array
	 */
	private function get_options() {
		if ( null === $this->options ) {
			$saved         = get_option( self::OPTION, null );
			$this->options = is_array( $saved ) ? wp_parse_args( $saved, $this->get_defaults() ) : $this->get_defaults();
		}
		return $this->options;
	}

	/**
	 * Post types that can be selected in settings.
	 *
	 * @return WP_Post_Type[]
	 */
	private function get_selectable_post_types() {
		return get_post_types( array( 'show_ui' => true ), 'objects' );
	}

	/**
	 * Taxonomies that can be selected in settings.
	 *
	 * @return WP_Taxonomy[]
	 */
	private function get_selectable_taxonomies() {
		return get_taxonomies( array( 'show_ui' => true ), 'objects' );
	}

	/**
	 * Capability required to see IDs on the front end.
	 *
	 * @return string
	 */
	private function get_view_capability() {
		return (string) apply_filters( 'avi_quiddo_capability', 'edit_posts' );
	}

	/* ---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------ */

	/**
	 * Register the setting.
	 */
	public function register_settings() {
		register_setting(
			'avi_quiddo_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_options' ),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitize options.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public function sanitize_options( $input ) {
		$input = is_array( $input ) ? $input : array();

		$output = array(
			'post_types' => $this->sanitize_slug_list(
				isset( $input['post_types'] ) ? $input['post_types'] : array(),
				array_keys( $this->get_selectable_post_types() )
			),
			'taxonomies' => $this->sanitize_slug_list(
				isset( $input['taxonomies'] ) ? $input['taxonomies'] : array(),
				array_keys( $this->get_selectable_taxonomies() )
			),
		);

		foreach ( array( 'users', 'show_column', 'show_row_action', 'show_publish_box', 'show_editor', 'show_admin_bar' ) as $key ) {
			$output[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
		}

		$this->options = null;
		return $output;
	}

	/**
	 * Keep only valid slugs.
	 *
	 * @param mixed $value Submitted value.
	 * @param array $valid Allowed slugs.
	 * @return array
	 */
	private function sanitize_slug_list( $value, array $valid ) {
		$value = array_map( 'sanitize_key', (array) $value );
		return array_values( array_intersect( $value, $valid ) );
	}

	/**
	 * Add the settings page.
	 */
	public function add_settings_page() {
		$this->settings_hook = add_options_page(
			__( 'Quiddo ID Finder', 'quiddo-id-finder' ),
			__( 'Quiddo ID Finder', 'quiddo-id-finder' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Add a Settings link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		$url = admin_url( 'options-general.php?page=' . self::SLUG );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'quiddo-id-finder' ) . '</a>' );
		return $links;
	}

	/**
	 * Render the settings page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$opts  = $this->get_options();
		$name  = self::OPTION;
		$where = array(
			'show_column'      => __( 'ID column in list tables (sortable)', 'quiddo-id-finder' ),
			'show_row_action'  => __( 'ID in row actions (under the title)', 'quiddo-id-finder' ),
			'show_publish_box' => __( 'ID in the Publish box (Classic Editor)', 'quiddo-id-finder' ),
			'show_editor'      => __( 'ID in the block editor document panel', 'quiddo-id-finder' ),
			'show_admin_bar'   => __( 'ID in the admin bar on the front end', 'quiddo-id-finder' ),
		);
		?>
		<div class="wrap avi-quiddo-settings">
			<h1><?php esc_html_e( 'Quiddo ID Finder', 'quiddo-id-finder' ); ?></h1>
			<p><?php esc_html_e( 'Choose where IDs should be displayed. Click any ID badge to copy it.', 'quiddo-id-finder' ); ?></p>

			<form method="post" action="options.php">
				<?php settings_fields( 'avi_quiddo_group' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Post types', 'quiddo-id-finder' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Post types', 'quiddo-id-finder' ); ?></legend>
								<?php foreach ( $this->get_selectable_post_types() as $slug => $obj ) : ?>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[post_types][]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( $slug, $opts['post_types'], true ) ); ?> />
										<?php echo esc_html( $obj->labels->name ); ?>
										<code><?php echo esc_html( $slug ); ?></code>
									</label><br />
								<?php endforeach; ?>
								<p class="description"><?php esc_html_e( 'Includes posts, pages, media and every custom post type with an admin screen.', 'quiddo-id-finder' ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Taxonomies', 'quiddo-id-finder' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Taxonomies', 'quiddo-id-finder' ); ?></legend>
								<?php foreach ( $this->get_selectable_taxonomies() as $slug => $obj ) : ?>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[taxonomies][]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( $slug, $opts['taxonomies'], true ) ); ?> />
										<?php echo esc_html( $obj->labels->name ); ?>
										<code><?php echo esc_html( $slug ); ?></code>
									</label><br />
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Users', 'quiddo-id-finder' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[users]" value="1" <?php checked( ! empty( $opts['users'] ) ); ?> />
								<?php esc_html_e( 'Show user IDs on the Users screen', 'quiddo-id-finder' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Where to show IDs', 'quiddo-id-finder' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Where to show IDs', 'quiddo-id-finder' ); ?></legend>
								<?php foreach ( $where as $key => $label ) : ?>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $opts[ $key ] ) ); ?> />
										<?php echo esc_html( $label ); ?>
									</label><br />
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * Admin hooks (columns, row actions, publish box)
	 * ------------------------------------------------------------------ */

	/**
	 * Register list table, row action and publish box hooks.
	 */
	public function register_admin_hooks() {
		$opts = $this->get_options();

		foreach ( $opts['post_types'] as $post_type ) {
			if ( ! post_type_exists( $post_type ) ) {
				continue;
			}

			if ( 'attachment' === $post_type ) {
				if ( $opts['show_column'] ) {
					add_filter( 'manage_media_columns', array( $this, 'add_column' ) );
					add_action( 'manage_media_custom_column', array( $this, 'render_post_column' ), 10, 2 );
					add_filter( 'manage_upload_sortable_columns', array( $this, 'add_sortable_column' ) );
				}
				continue;
			}

			if ( $opts['show_column'] ) {
				add_filter( "manage_{$post_type}_posts_columns", array( $this, 'add_column' ) );
				add_action( "manage_{$post_type}_posts_custom_column", array( $this, 'render_post_column' ), 10, 2 );
				add_filter( "manage_edit-{$post_type}_sortable_columns", array( $this, 'add_sortable_column' ) );
			}
		}

		foreach ( $opts['taxonomies'] as $taxonomy ) {
			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}
			if ( $opts['show_column'] ) {
				add_filter( "manage_edit-{$taxonomy}_columns", array( $this, 'add_column' ) );
				add_filter( "manage_{$taxonomy}_custom_column", array( $this, 'render_term_column' ), 10, 3 );
				add_filter( "manage_edit-{$taxonomy}_sortable_columns", array( $this, 'add_sortable_term_column' ) );
			}
			if ( $opts['show_row_action'] ) {
				add_filter( "{$taxonomy}_row_actions", array( $this, 'term_row_action' ), 10, 2 );
			}
		}

		if ( $opts['users'] ) {
			if ( $opts['show_column'] ) {
				add_filter( 'manage_users_columns', array( $this, 'add_column' ) );
				add_filter( 'manage_users_custom_column', array( $this, 'render_user_column' ), 10, 3 );
				add_filter( 'manage_users_sortable_columns', array( $this, 'add_sortable_column' ) );
			}
			if ( $opts['show_row_action'] ) {
				add_filter( 'user_row_actions', array( $this, 'user_row_action' ), 10, 2 );
			}
		}

		if ( $opts['show_row_action'] ) {
			add_filter( 'post_row_actions', array( $this, 'post_row_action' ), 10, 2 );
			add_filter( 'page_row_actions', array( $this, 'post_row_action' ), 10, 2 );
			add_filter( 'media_row_actions', array( $this, 'post_row_action' ), 10, 2 );
		}

		if ( $opts['show_publish_box'] ) {
			add_action( 'post_submitbox_misc_actions', array( $this, 'render_publish_box' ) );
		}
	}

	/**
	 * Allowed HTML for the ID badge.
	 *
	 * @return array
	 */
	private function allowed_html() {
		return array(
			'button' => array(
				'type'        => true,
				'class'       => true,
				'data-avi-id' => true,
				'title'       => true,
				'aria-label'  => true,
			),
		);
	}

	/**
	 * Build the copy badge markup.
	 *
	 * @param int $id Object ID.
	 * @return string
	 */
	private function get_badge( $id ) {
		$id = absint( $id );
		return sprintf(
			'<button type="button" class="avi-quiddo__copy" data-avi-id="%1$d" title="%2$s" aria-label="%3$s">%1$d</button>',
			$id,
			esc_attr__( 'Click to copy', 'quiddo-id-finder' ),
			/* translators: %d: object ID. */
			esc_attr( sprintf( __( 'Copy ID %d', 'quiddo-id-finder' ), $id ) )
		);
	}

	/**
	 * Insert the ID column after the main title column.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function add_column( $columns ) {
		$label    = __( 'ID', 'quiddo-id-finder' );
		$inserted = array();
		$done     = false;

		foreach ( $columns as $key => $title ) {
			$inserted[ $key ] = $title;
			if ( ! $done && in_array( $key, array( 'title', 'name', 'username', 'author' ), true ) ) {
				$inserted['avi_id'] = $label;
				$done               = true;
			}
		}

		if ( ! $done ) {
			$inserted['avi_id'] = $label;
		}

		return $inserted;
	}

	/**
	 * Make the column sortable (posts, media, users).
	 *
	 * @param array $columns Sortable columns.
	 * @return array
	 */
	public function add_sortable_column( $columns ) {
		$columns['avi_id'] = 'ID';
		return $columns;
	}

	/**
	 * Make the column sortable (terms).
	 *
	 * @param array $columns Sortable columns.
	 * @return array
	 */
	public function add_sortable_term_column( $columns ) {
		$columns['avi_id'] = 'id';
		return $columns;
	}

	/**
	 * Render the ID column for posts and media.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public function render_post_column( $column, $post_id ) {
		if ( 'avi_id' === $column ) {
			echo wp_kses( $this->get_badge( $post_id ), $this->allowed_html() );
		}
	}

	/**
	 * Render the ID column for terms.
	 *
	 * @param string $content     Existing content.
	 * @param string $column_name Column key.
	 * @param int    $term_id     Term ID.
	 * @return string
	 */
	public function render_term_column( $content, $column_name, $term_id ) {
		if ( 'avi_id' === $column_name ) {
			$content .= wp_kses( $this->get_badge( $term_id ), $this->allowed_html() );
		}
		return $content;
	}

	/**
	 * Render the ID column for users.
	 *
	 * @param string $value       Existing value.
	 * @param string $column_name Column key.
	 * @param int    $user_id     User ID.
	 * @return string
	 */
	public function render_user_column( $value, $column_name, $user_id ) {
		if ( 'avi_id' === $column_name ) {
			return wp_kses( $this->get_badge( $user_id ), $this->allowed_html() );
		}
		return $value;
	}

	/**
	 * Add ID to post/page/media row actions.
	 *
	 * @param array   $actions Row actions.
	 * @param WP_Post $post    Post object.
	 * @return array
	 */
	public function post_row_action( $actions, $post ) {
		$opts = $this->get_options();
		if ( $post instanceof WP_Post && in_array( $post->post_type, $opts['post_types'], true ) ) {
			$actions['avi_id'] = $this->row_action_markup( $post->ID );
		}
		return $actions;
	}

	/**
	 * Add ID to term row actions.
	 *
	 * @param array   $actions Row actions.
	 * @param WP_Term $term    Term object.
	 * @return array
	 */
	public function term_row_action( $actions, $term ) {
		if ( $term instanceof WP_Term ) {
			$actions['avi_id'] = $this->row_action_markup( $term->term_id );
		}
		return $actions;
	}

	/**
	 * Add ID to user row actions.
	 *
	 * @param array   $actions Row actions.
	 * @param WP_User $user    User object.
	 * @return array
	 */
	public function user_row_action( $actions, $user ) {
		if ( $user instanceof WP_User ) {
			$actions['avi_id'] = $this->row_action_markup( $user->ID );
		}
		return $actions;
	}

	/**
	 * Row action markup.
	 *
	 * @param int $id Object ID.
	 * @return string
	 */
	private function row_action_markup( $id ) {
		/* translators: %d: object ID. */
		return '<span class="avi-quiddo__row">' . esc_html( sprintf( __( 'ID: %d', 'quiddo-id-finder' ), absint( $id ) ) ) . '</span>';
	}

	/**
	 * Render the ID in the Classic Editor publish box.
	 *
	 * @param WP_Post $post Post object.
	 */
	public function render_publish_box( $post ) {
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		$opts = $this->get_options();
		if ( ! in_array( $post->post_type, $opts['post_types'], true ) || ! $post->ID ) {
			return;
		}
		?>
		<div class="misc-pub-section avi-quiddo-publish">
			<span class="dashicons dashicons-tag" aria-hidden="true"></span>
			<?php esc_html_e( 'ID:', 'quiddo-id-finder' ); ?>
			<?php echo wp_kses( $this->get_badge( $post->ID ), $this->allowed_html() ); ?>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * Assets
	 * ------------------------------------------------------------------ */

	/**
	 * Register shared assets.
	 */
	private function enqueue_shared_assets() {
		wp_enqueue_style( 'avi-quiddo', AVI_QUIDDO_URL . 'assets/css/admin.css', array(), AVI_QUIDDO_VERSION );
		wp_enqueue_script( 'avi-quiddo', AVI_QUIDDO_URL . 'assets/js/admin.js', array(), AVI_QUIDDO_VERSION, true );
		wp_localize_script(
			'avi-quiddo',
			'aviQuiddo',
			array(
				'copied' => __( 'Copied!', 'quiddo-id-finder' ),
			)
		);
	}

	/**
	 * Enqueue admin assets on relevant screens.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		$screens = array( 'edit.php', 'upload.php', 'edit-tags.php', 'users.php', 'post.php', 'post-new.php', $this->settings_hook );
		if ( in_array( $hook_suffix, $screens, true ) ) {
			$this->enqueue_shared_assets();
		}
	}

	/**
	 * Enqueue the block editor panel script.
	 */
	public function enqueue_editor_assets() {
		$opts = $this->get_options();
		if ( empty( $opts['show_editor'] ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || empty( $screen->post_type ) || ! in_array( $screen->post_type, $opts['post_types'], true ) ) {
			return;
		}

		wp_enqueue_style( 'avi-quiddo', AVI_QUIDDO_URL . 'assets/css/admin.css', array(), AVI_QUIDDO_VERSION );
		wp_enqueue_script(
			'avi-quiddo-editor',
			AVI_QUIDDO_URL . 'assets/js/editor.js',
			array( 'wp-plugins', 'wp-element', 'wp-data', 'wp-editor', 'wp-edit-post' ),
			AVI_QUIDDO_VERSION,
			true
		);
		wp_localize_script(
			'avi-quiddo-editor',
			'aviQuiddoEditor',
			array(
				'label'  => __( 'ID', 'quiddo-id-finder' ),
				'copy'   => __( 'Click to copy', 'quiddo-id-finder' ),
				'copied' => __( 'Copied!', 'quiddo-id-finder' ),
			)
		);
	}

	/**
	 * Enqueue front end assets for the admin bar item.
	 */
	public function enqueue_frontend_assets() {
		$opts = $this->get_options();
		if ( empty( $opts['show_admin_bar'] ) || ! is_admin_bar_showing() || ! current_user_can( $this->get_view_capability() ) ) {
			return;
		}
		$this->enqueue_shared_assets();
	}

	/* ---------------------------------------------------------------------
	 * Front end admin bar
	 * ------------------------------------------------------------------ */

	/**
	 * Identify the currently queried object.
	 *
	 * @return array|null Array of ID and label, or null.
	 */
	private function get_queried_item() {
		$opts = $this->get_options();
		$obj  = get_queried_object();

		if ( $obj instanceof WP_Post ) {
			if ( ! in_array( $obj->post_type, $opts['post_types'], true ) ) {
				return null;
			}
			$type = get_post_type_object( $obj->post_type );
			return array( (int) $obj->ID, $type ? $type->labels->singular_name : __( 'Post', 'quiddo-id-finder' ) );
		}

		if ( $obj instanceof WP_Term ) {
			if ( ! in_array( $obj->taxonomy, $opts['taxonomies'], true ) ) {
				return null;
			}
			$tax = get_taxonomy( $obj->taxonomy );
			return array( (int) $obj->term_id, $tax ? $tax->labels->singular_name : __( 'Term', 'quiddo-id-finder' ) );
		}

		if ( $obj instanceof WP_User && ! empty( $opts['users'] ) ) {
			return array( (int) $obj->ID, __( 'User', 'quiddo-id-finder' ) );
		}

		return null;
	}

	/**
	 * Add the ID node to the admin bar.
	 *
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar object.
	 */
	public function add_admin_bar_node( $wp_admin_bar ) {
		$opts = $this->get_options();
		if ( is_admin() || empty( $opts['show_admin_bar'] ) || ! current_user_can( $this->get_view_capability() ) ) {
			return;
		}

		$item = $this->get_queried_item();
		if ( ! $item ) {
			return;
		}

		list( $id, $label ) = $item;

		/* translators: 1: object type label, 2: object ID. */
		$text = sprintf( __( '%1$s ID: %2$d', 'quiddo-id-finder' ), $label, $id );

		$wp_admin_bar->add_node(
			array(
				'id'    => 'avi-quiddo',
				'title' => '<span class="ab-label" data-avi-id="' . absint( $id ) . '">' . esc_html( $text ) . '</span>',
				'href'  => '#',
				'meta'  => array(
					'class' => 'avi-quiddo-adminbar',
					'title' => __( 'Click to copy', 'quiddo-id-finder' ),
				),
			)
		);
	}
}

Avi_Quiddo_ID_Finder::instance();
