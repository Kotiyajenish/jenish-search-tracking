<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin Class
 */
class JST_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );

		// CSV Download Action
		add_action( 'admin_post_download_csv', array( $this, 'download_csv' ) );
	}
	/**
	 * Register admin menu
	 */
	public function register_menu() {
		add_menu_page(
			__( 'Website Visitor Tracking', 'jenish-search-tracker' ),
			__( 'Visitor Tracking', 'jenish-search-tracker' ),
			'manage_options',
			'jst-search-tracker',
			array( $this, 'render_page' ),
			'dashicons-location',
			25
		);
	}

	/**
	 * Render admin page
	 */
	public function render_page() {
		global $wpdb;

		$table = $wpdb->prefix . 'jst_visitor_logs';

		$results = $wpdb->get_results(
			"SELECT 
				visitor_id,
				ip_address,
				country,
				region,
				city,
				COUNT(*) AS visit_count,
				MIN(visited_at) AS first_visit,
				MAX(visited_at) AS last_visit
			FROM {$table}
			GROUP BY visitor_id
			ORDER BY last_visit DESC"
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Website Visitor Tracking', 'jenish-search-tracker' ); ?></h1>
			<div class="new-header" style="display:flex;">
				<div class="download-csv" style="margin-bottom:15px;">
					<a class="button button-primary" href="<?php echo admin_url( 'admin-post.php?action=download_csv' ); ?>">Download CSV</a>
				</div>
				<div class="search-file">
					<input type="text" id="live-search" placeholder="Search...">
					<div id="search-results"></div>
				</div>		
			</div>	
			<table class="widefat striped">
				<thead>
					<tr>
						<th>Visitor ID</th>
						<th>IP Address</th>
						<th>Total Visits</th>
						<th>Country</th>
						<th>Region</th>
						<th>City</th>
						<th>First Visit</th>
						<th>Last Visit</th>
					</tr>
				</thead>
				<tbody id="visitor-table-body">
				<?php if ( $results ) : ?>
					<?php foreach ( $results as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $row->visitor_id ); ?></td>
							<td><?php echo esc_html( $row->ip_address ); ?></td>
							<td><?php echo esc_html( $row->visit_count ); ?></td>
							<td><?php echo esc_html( $row->country ?: '-' ); ?></td>
							<td><?php echo esc_html( $row->region ?: '-' ); ?></td>
							<td><?php echo esc_html( $row->city ?: '-' ); ?></td>
							<td><?php echo esc_html( $row->first_visit ); ?></td>
							<td><?php echo esc_html( $row->last_visit ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php else : ?>
					<tr>
						<td colspan="8">No visits yet.</td>
					</tr>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * CSV Download Function
	 */
	public function download_csv() {

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized access' );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'jst_visitor_logs';

		$results = $wpdb->get_results(
			"SELECT 
				visitor_id,
				ip_address,
				country,
				region,
				city,
				COUNT(*) AS visit_count,
				MIN(visited_at) AS first_visit,
				MAX(visited_at) AS last_visit
			FROM {$table}
			GROUP BY visitor_id
			ORDER BY last_visit DESC",
			ARRAY_A
		);
		// CSV headers
		header( 'Content-Type: text/csv' );
		header( 'Content-Disposition: attachment; filename=visitor-data.csv' );

		$output = fopen( 'php://output', 'w' );
		// Column headers
		fputcsv( $output, array(
			'Visitor ID',
			'IP Address',
			'Total Visits',
			'Country',
			'Region',
			'City',
			'First Visit',
			'Last Visit'
		) );

		// Data
		foreach ( $results as $row ) {
			fputcsv( $output, $row );
		}

		fclose( $output );
		exit;
	}
}

new JST_Admin();