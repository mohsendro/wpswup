<?php
namespace WPSwup\Admin;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\\WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Shared WordPress-native list table used by WPSwup admin screens.
 */
final class WPListTable extends \WP_List_Table {
	private $source_items = array();
	private $columns = array();
	private $sortable = array();
	private $row_callback = null;
	private $table_id = '';
	private $extra_classes = array();
	private $per_page = 20;

	public function __construct( array $items, array $columns, array $sortable = array(), $row_callback = null, int $per_page = 20, string $singular = 'item', string $plural = 'items', string $table_id = '', array $extra_classes = array() ) {
		parent::__construct(
			array(
				'singular' => $singular,
				'plural'   => $plural,
				'ajax'     => false,
				'screen'   => 'settings_page_wpswup',
			)
		);
		$this->source_items = $items;
		$this->columns      = $columns;
		$this->sortable     = $sortable;
		$this->row_callback = is_callable( $row_callback ) ? $row_callback : null;
		$this->per_page     = max( 1, $per_page );
		$this->table_id     = sanitize_html_class( $table_id );
		$this->extra_classes = array_map( 'sanitize_html_class', $extra_classes );
		$this->prepare_items();
	}

	public static function per_page( string $option, int $default = 20 ): int {
		$per_page = (int) get_user_option( $option );
		if ( $per_page < 1 ) {
			$per_page = $default;
		}
		return (int) apply_filters( $option, $per_page );
	}

	public function get_columns() {
		return $this->columns;
	}

	protected function get_sortable_columns() {
		return $this->sortable;
	}

	public function prepare_items() {
		$items = $this->source_items;
		$orderby = isset( $_REQUEST['orderby'] ) && is_scalar( $_REQUEST['orderby'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['orderby'] ) ) : '';
		$order = isset( $_REQUEST['order'] ) && is_scalar( $_REQUEST['order'] ) && 'desc' === strtolower( sanitize_key( wp_unslash( (string) $_REQUEST['order'] ) ) ) ? 'desc' : 'asc';
		if ( $orderby && isset( $this->sortable[ $orderby ] ) ) {
			uasort(
				$items,
				static function ( $left, $right ) use ( $orderby, $order ) {
					$left_value = is_array( $left ) && isset( $left[ $orderby ] ) ? (string) $left[ $orderby ] : '';
					$right_value = is_array( $right ) && isset( $right[ $orderby ] ) ? (string) $right[ $orderby ] : '';
					$comparison = strnatcasecmp( $left_value, $right_value );
					return 'desc' === $order ? -$comparison : $comparison;
				}
			);
		}
		$total_items = count( $items );
		$per_page    = $this->per_page;
		$current     = max( 1, $this->get_pagenum() );
		$offset      = ( $current - 1 ) * $per_page;
		$this->items = array_slice( $items, $offset, $per_page, true );

		$this->set_pagination_args(
			array(
				'total_items' => $total_items,
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $total_items / $per_page ),
			)
		);
	}

	protected function column_default( $item, $column_name ) {
		if ( ! is_array( $item ) || ! array_key_exists( $column_name, $item ) ) {
			return '';
		}
		$value = $item[ $column_name ];
		return is_scalar( $value ) ? esc_html( (string) $value ) : '';
	}

	public function no_items() {
		esc_html_e( 'No items found.', 'wpswup' );
	}

	public function display_rows() {
		if ( $this->row_callback ) {
			foreach ( $this->items as $index => $item ) {
				call_user_func( $this->row_callback, $index, $item );
			}
			return;
		}
		parent::display_rows();
	}

	protected function get_table_classes() {
		return array_values(
			array_unique(
				array_merge(
					parent::get_table_classes(),
					array( 'wpswup-list-table' ),
					$this->extra_classes
				)
			)
		);
	}

	protected function display_tablenav( $which ) {
		if ( ! empty( $this->source_items ) ) {
			parent::display_tablenav( $which );
			return;
		}
		echo '<div class="tablenav ' . esc_attr( $which ) . '"><div class="alignleft actions"></div><div class="tablenav-pages"></div><br class="clear" /></div>';
	}

	public function display() {
		$this->display_tablenav( 'top' );
		if ( is_object( $this->screen ) && method_exists( $this->screen, 'render_screen_reader_content' ) ) {
			$this->screen->render_screen_reader_content( 'heading_list' );
		}
		$id = $this->table_id ? ' id="' . esc_attr( $this->table_id ) . '"' : '';
		$classes = array_merge( array( 'wp-list-table' ), $this->get_table_classes() );
		echo '<table' . $id . ' class="' . esc_attr( implode( ' ', $classes ) ) . '"><thead><tr>';
		$this->print_column_headers();
		echo '</tr></thead><tfoot><tr>';
		$this->print_column_headers( false );
		echo '</tr></tfoot><tbody>';
		$this->display_rows_or_placeholder();
		echo '</tbody></table>';
		$this->display_tablenav( 'bottom' );
	}
}
