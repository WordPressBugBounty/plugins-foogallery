<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the FooGallery plugin instance.
 *
 * @return FooGallery_Plugin The plugin instance.
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
$instance = FooGallery_Plugin::get_instance();

/**
 * Create an instance of the FooGallery Extensions API.
 *
 * @var FooGallery_Extensions_API $api The Extensions API instance.
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
$api = new FooGallery_Extensions_API();

/**
 * Filter extensions based on user selection (active, inactive, lightbox, premium).
 *
 * @var string $status_filter The selected status filter.
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound,WordPress.Security.NonceVerification.Recommended -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global. Read-only feature-list filtering, sorting or form display; extension changes are handled separately with nonce and capability checks.
$status_filter = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : 'all';


/**
 * Get all extensions for view.
 *
 * @var array $extensions An array of extensions data.
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
$extensions = $api->get_all_for_view();

/**
 * Flag indicating whether there are errors.
 *
 * @var bool $has_errors True if there are errors; otherwise, false.
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
$has_errors = false;

/**
 * Show message flag.
 *
 * @var string $show_message Flag to indicate if a message should be shown.
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
$show_message = safe_get_from_request( 'show_message' );

if ( 'yes' === $show_message ) {
	/**
	 * Result retrieved from a transient key.
	 *
	 * @var array|null $result The result retrieved from a transient key or null if not found.
	 */
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
	$result = get_transient( FOOGALLERY_EXTENSIONS_MESSAGE_TRANSIENT_KEY );

	if ( $result === false ) {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
		$result = null;
	}
}

/**
 * Total count of extensions.
 *
 * @var int $total_count The total count of extensions.
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
$total_count = count( $extensions );

/**
 * Count of active extensions.
 *
 * @var int $active_count The count of active extensions.
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
$active_count = count( array_filter( $extensions, function ( $extension ) {
	return isset( $extension['is_active'] ) && $extension['is_active'];
} ) );

/**
 * Count of inactive extensions.
 *
 * @var int $inactive_count The count of inactive extensions.
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
$inactive_count = count( array_filter( $extensions, function ( $extension ) {
	return isset( $extension['is_active'] ) && !$extension['is_active'];
} ) );

/**
 * Count of extensions with 'Premium' category.
 *
 * @var int $premium_count The count of extensions with 'Premium' category.
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
$premium_count = count( array_filter( $extensions, function ( $extension ) {
	return in_array( 'Premium', $extension['categories'] );
} ) );
?>

<style>
	.foogallery-text {
		font-size: 18px;
		margin: 10px 0;
	}
	/* Define the column widths */
	
	.column-name {
		width: 30%;
	}

	.column-description {
		width: 60%;
	}

	.dashicons {
    	font-size: 24px;
		vertical-align: middle;
	}
	.tablenav.top {
		display:none;
	}
</style>
<div class="wrap foogallery-features">
	<h2>
		<?php /* translators: %s: Value inserted at runtime. */ ?>
		<?php printf( esc_html__( '%s Features', 'foogallery' ), esc_html( foogallery_plugin_name() ) ); ?>
		<span class="spinner"></span>
	</h2>

	<?php
	if ( isset( $result ) ) { ?>
		<div class="foogallery-message-<?php echo esc_attr( $result['type'] ); ?>">
			<p><?php echo wp_kses_post( $result['message'] ); ?></p>
		</div>
	<?php } ?>
	<hr />
</div>

<div style="display: flex; justify-content: space-between; align-items: center;">
	<div class="foogallery-status-tabs">
		<?php
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
		$status_tabs = array(
			'all' => __( 'All', 'foogallery' ),
			'active' => __( 'Active', 'foogallery' ),
			'inactive' => __( 'Inactive', 'foogallery' ),
			'premium' => __( 'Premium', 'foogallery' ),
		);

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
		foreach ( $status_tabs as $status_key => $status_label ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
			$is_current = $status_filter === $status_key ? 'current' : '';
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
			$text_color = $is_current ? 'color: black;' : 'color: blue;';
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
			$status_url = add_query_arg( array( 'status' => $status_key ), foogallery_admin_features_url() );

			echo "<a href='" . esc_url( $status_url ) . "' class='foogallery-status-tab " . esc_attr( $is_current ) . "' style='text-decoration: none; " . esc_attr( $text_color ) . "'>" . esc_html( $status_label ) . " (";
			if ( $status_key === 'all' ) {
				echo absint( $total_count );
			} elseif ( $status_key === 'active' ) {
				echo absint( $active_count );
			} elseif ( $status_key === 'inactive' ) {
				echo absint( $inactive_count );
			} elseif ( $status_key === 'premium' ) {
				echo absint( $premium_count );
			}
			echo ")</a>";
			if ( $status_key !== 'premium' ) {
				echo ' | ';
			}
		}
		?>
	</div>

	<form method="get">
		<input type="hidden" name="post_type" value="foogallery" />
		<input type="hidden" name="page" value="foogallery-features" />
		<div style="display:flex; justify-content:space-evenly; align-items:center;">

			<p>
				<label for="tag-filter"><?php esc_html_e( 'Filter by Tag:', 'foogallery' ); ?></label>
				<select id="tag-filter" name="tag">
					<option value="all"><?php esc_html_e( 'All Tags', 'foogallery' ); ?></option>
					<?php
					// Get all unique tags from extensions data.
					// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
					$all_tags = array();
					// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
					foreach ( $extensions as $extension ) {
						if ( isset( $extension['tags'] ) ) {
							foreach ( $extension['tags'] as $tag ) {
								if ( !in_array( $tag, $all_tags ) ) {
									// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
									$all_tags[] = $tag;
								}
							}
						}
					}

					// Output options for each tag.
					foreach ( $all_tags as $tag ) {
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound,WordPress.Security.NonceVerification.Recommended -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global. Read-only feature-list filtering, sorting or form display; extension changes are handled separately with nonce and capability checks.
						$selected = isset( $_GET['tag'] ) && $_GET['tag'] === $tag ? 'selected' : '';
						echo '<option value="' . esc_attr( $tag ) . '" " . esc_attr( $selected ) . ">' . esc_html( $tag ) . '</option>';
					}
					?>
				</select>
			</p>

			<p class="search-box">
				<label class="screen-reader-text" for="extension-search-input">
					<?php esc_html_e( 'Search Extensions', 'foogallery' ); ?>:</label>
				<input type="search" id="extension-search-input" placeholder="Search features..."
					name="s" value="<?php /* phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only feature-list filtering, sorting or form display; extension changes are handled separately with nonce and capability checks. Search text is displayed only through esc_attr() here; the filtering path separately uses sanitize_text_field(). */ echo esc_attr( isset( $_REQUEST['s'] ) ? $_REQUEST['s'] : '' ); ?>" />
			</p>
		</div>

	</form>

</div>

<?php
if ( $status_filter !== 'all' ) {
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
	$extensions = array_filter( $extensions, function ( $extension ) use ( $status_filter ) {
		if ( $status_filter === 'premium' ) {
			return in_array( 'Premium', $extension['categories'] );
		} elseif ( $status_filter === 'active' ) {
			return isset( $extension['is_active'] ) && $extension['is_active'];
		} elseif ( $status_filter === 'inactive' ) {
			return isset( $extension['is_active'] ) && !$extension['is_active'];
		}
		return false;
	} );
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only feature-list filtering, sorting or form display; extension changes are handled separately with nonce and capability checks.
if ( isset( $_GET['tag'] ) && $_GET['tag'] !== 'all' ) {
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound,WordPress.Security.NonceVerification.Recommended -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global. Read-only feature-list filtering, sorting or form display; extension changes are handled separately with nonce and capability checks.
	$tag_to_filter = sanitize_text_field( $_GET['tag'] );
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
	$extensions = array_filter( $extensions, function ( $extension ) use ( $tag_to_filter ) {
		return in_array( $tag_to_filter, $extension['tags'] );
	} );
}


// Define sortable columns.
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
$sortable_columns = array( 
	'name' => 'Name',
);

if ( ! class_exists( 'FooGallery_Features_List_Table' ) ) {
/**
 * Class FooGallery_Features_List_Table
 *
 * Custom table class to display FooGallery features in the WordPress admin.
 */
class FooGallery_Features_List_Table extends WP_List_Table {

	/**
	 * @var array $extensions An array of extensions data.
	 */
	private $extensions;

	/**
	 * FooGallery_Features_List_Table constructor.
	 *
	 * @param array $extensions An array of extensions data.
	 */
	public function __construct( $extensions ) {
		parent::__construct( array(
			'singular' => 'extension',
			'plural'   => 'extensions',
			'ajax'     => false,
		) );

		$this->extensions = $extensions;
	}

	/**
	 * Prepare the items for the table to display.
	 */
	public function prepare_items() {
		$columns  = $this->get_columns();
		$hidden   = array();
		$sortable = $this->get_sortable_columns();

		$this->_column_headers = array( $columns, $hidden, $sortable );

		// Apply search filter
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only feature-list filtering, sorting or form display; extension changes are handled separately with nonce and capability checks.
		$search = isset( $_REQUEST['s'] ) ? sanitize_text_field( $_REQUEST['s'] ) : '';
		if ( ! empty( $search ) ) {
			$this->extensions = array_filter( $this->extensions, function ( $extension ) use ( $search ) {
				return stripos( $extension['title'], $search ) !== false || stripos( $extension['description'], $search ) !== false;
			} );
		}

		// Apply sorting
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only feature-list filtering, sorting or form display; extension changes are handled separately with nonce and capability checks.
		$orderby = isset( $_GET['orderby'] ) ? sanitize_text_field( $_GET['orderby'] ) : 'name';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only feature-list filtering, sorting or form display; extension changes are handled separately with nonce and capability checks. The value is checked against asc/desc and used only to choose the comparison direction in usort(), not stored or output.
		$order   = isset( $_GET['order'] ) && in_array( $_GET['order'], [ 'asc', 'desc' ] ) ? $_GET['order'] : 'asc';

		if ( $orderby === 'name' ) {
			usort( $this->extensions, function ( $a, $b ) use ( $order ) {
				$result = strcmp( $a['title'], $b['title'] );
				return $order === 'asc' ? $result : -$result;
			} );
		}

		$this->items = $this->extensions;
	}

	/**
	 * Define the columns for the table.
	 *
	 * @return array An array of column names and labels.
	 */
	public function get_columns() {
		return array(
			'name' => 'Name',
			'description' => 'Description',
		);
	}


	/**
 * Render the default column output.
 *
 * @param array  $item         The item being displayed.
 * @param string $column_name  The name of the current column.
 *
 * @return mixed The rendered column content.
 */
public function column_default( $item, $column_name ) {
    switch ( $column_name ) {
        case 'name':
			$upgrade 	 = isset( $item['source'] ) && 'upgrade' === $item['source'];
			$addon       = isset( $item['source'] ) && 'addon' === $item['source'];
            $downloaded  = isset( $item['downloaded'] ) && true === $item['downloaded'];
            $is_active   = isset( $item['is_active'] ) && true === $item['is_active'];
            $has_errors  = isset( $item['has_errors'] ) && true === $item['has_errors'];
            $actions     = '';
			if ( array_key_exists( 'actions_disabled', $item ) && $item['actions_disabled'] === true ) {
				//Do nothing - there should be no actions.
			} elseif ( $addon ) {
				$addon_url = isset( $item['addon_link_url'] ) ? $item['addon_link_url'] : foogallery_admin_addon_url();
				if ( ! is_string( $addon_url ) || '' === trim( $addon_url ) ) {
					$addon_url = foogallery_admin_addon_url();
				}
				$actions  .= '<a href="' . esc_url( $addon_url ) . '">' . esc_html__( 'View details', 'foogallery' ) . '</a>';
			} elseif ( $upgrade ) {
				// With promotions off the PRO row stays as information, without the trial link.
				if ( foogallery_can_show_promotions( 'features-page' ) ) {
					$checkout_url = foogallery_fs()->checkout_url( WP_FS__PERIOD_ANNUALLY, true );
					if ( ! is_string( $checkout_url ) || '' === trim( $checkout_url ) ) {
						$checkout_url = foogallery_admin_freetrial_url();
					}
					$actions .= '<a href="' . esc_url( $checkout_url ) . '">' . esc_html__( 'Start FREE Trial', 'foogallery' ) . '</a>';
				}
			} elseif ( !$downloaded && FooGallery_Admin_Extensions::can_manage_extension_action( 'download', $item['slug'] ) ) {
                $base_url     = add_query_arg( array( 'extension' => $item['slug'], '_wpnonce' => wp_create_nonce( 'foogallery_extension_action' ) ) );
                $download_url = add_query_arg( 'action', 'download', $base_url );
                $actions     .= '<a href="' . esc_url( $download_url ) . '">' . __( 'Download', 'foogallery' ) . '</a>';
			} elseif ( $is_active && FooGallery_Admin_Extensions::can_manage_extension_action( 'deactivate', $item['slug'] ) ) {
                $base_url         = add_query_arg( array( 'extension' => $item['slug'], '_wpnonce' => wp_create_nonce( 'foogallery_extension_action' ) ) );
                $deactivate_url   = add_query_arg( 'action', 'deactivate', $base_url );
                $actions         .= '<a href="' . esc_url( $deactivate_url ) . '">' . __( 'Deactivate', 'foogallery' ) . '</a>';
			} elseif ( $downloaded && !$is_active && FooGallery_Admin_Extensions::can_manage_extension_action( 'activate', $item['slug'] ) ) {
                $base_url     = add_query_arg( array( 'extension' => $item['slug'], '_wpnonce' => wp_create_nonce( 'foogallery_extension_action' ) ) );
                $activate_url = add_query_arg( 'action', 'activate', $base_url );
                $actions     .= '<a href="' . esc_url( $activate_url ) . '">' . __( 'Activate', 'foogallery' ) . '</a>';
            }

            // Include the icon
            $icon = foogallery_admin_icon( $item['dashicon'] . ' foogallery-feature-icon' );

            return $icon . ' <strong>' . $item['title'] . '</strong><br>' . ' <div style="margin-left: 35px;">' . $actions .'</div>';

			case 'description':
				$links = array();
				if ( ! empty( $item['external_link_url'] ) && ! empty( $item['external_link_text'] ) ) {
					$links[] = '<a href="' . esc_url( $item['external_link_url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $item['external_link_text'] ) . '</a>';
				}

				if ( ! empty( $item['documentation_link_url'] ) && ! empty( $item['documentation_link_text'] ) ) {
					$links[] = '<a href="' . esc_url( $item['documentation_link_url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $item['documentation_link_text'] ) . '</a>';
				}

				$feature_links = empty( $links ) ? '' : '<br>' . implode( ' | ', $links );

				return $item['description'] . $feature_links;

        default:
            return isset( $item[ $column_name ] ) ? $item[ $column_name ] : '';
    }
}


	/**
	 * Define sortable columns for the table.
	 *
	 * @return array An array of sortable column names.
	 */
	public function get_sortable_columns() {
		return array(
			'name' => array( 'name', true ),
		);
	}
}
} // The view can be loaded more than once in a request, for example in tests.

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Included by FooGallery_Admin_Menu::foogallery_features(); this variable is local to the rendering function, not a new global.
$extensions_table = new FooGallery_Features_List_Table( $extensions );
$extensions_table->prepare_items();
$extensions_table->display();
?>

<script>
	const searchInput = document.getElementById( 'extension-search-input' );
	const extensionsTable = document.querySelector( '.wp-list-table' );
	const tagFilter = document.getElementById( 'tag-filter' );

	searchInput.addEventListener( 'input', function () {
		const searchTerm = searchInput.value.toLowerCase();
		Array.from( extensionsTable.querySelectorAll( 'tbody tr' ) ).forEach( function ( row ) {
			const titleCell = row.querySelector( 'td.column-name' );
			if ( titleCell ) {
				const titleText = titleCell.textContent.toLowerCase();
				if ( titleText.includes( searchTerm ) ) {
					row.style.display = '';
				} else {
					row.style.display = 'none';
				}
			}
		} );
	} );	

	function reloadPageWithFilter() {
		const selectedTag = tagFilter.value;
		const currentUrl = window.location.href;
		const url = new URL( currentUrl );
		url.searchParams.set( 'tag', selectedTag );
		window.location.href = url.toString();
	}

	tagFilter.addEventListener( 'change', reloadPageWithFilter );
</script>
