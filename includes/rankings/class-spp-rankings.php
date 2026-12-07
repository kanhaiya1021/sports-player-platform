<?php
/**
 * Shared rankings data service.
 *
 * @package Sports_Player_Platform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SPP_Rankings {

	private static ?self $instance = null;

	public static function get_instance(): self {
		return self::$instance ??= new self();
	}

	private function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
	}

	public static function allowed_per_page_values(): array {
		return array( 10, 25, 50, 100 );
	}

	public static function normalize_per_page( int $per_page ): int {
		$allowed = self::allowed_per_page_values();
		if ( in_array( $per_page, $allowed, true ) ) {
			return $per_page;
		}
		return 25;
	}

	public function register_rest_routes(): void {
		register_rest_route(
			'spp/v1',
			'/rankings',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'rest_get_rankings' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'category' => array( 'sanitize_callback' => 'absint', 'default' => 0 ),
					'q'        => array( 'sanitize_callback' => 'sanitize_text_field', 'default' => '' ),
					'sport'    => array( 'sanitize_callback' => 'sanitize_text_field', 'default' => '' ),
					'sort'     => array( 'sanitize_callback' => 'sanitize_key', 'default' => 'rank' ),
					'page'     => array( 'sanitize_callback' => 'absint', 'default' => 1 ),
					'per_page' => array( 'sanitize_callback' => 'absint', 'default' => 25 ),
				),
			)
		);
	}

	public function rest_get_rankings( WP_REST_Request $request ): WP_REST_Response {
		$result = self::query(
			array(
				'category' => $request->get_param( 'category' ),
				'q'        => $request->get_param( 'q' ),
				'sport'    => $request->get_param( 'sport' ),
				'sort'     => $request->get_param( 'sort' ),
				'page'     => $request->get_param( 'page' ),
				'per_page' => $request->get_param( 'per_page' ),
			)
		);

		$result['html'] = self::render_results_html( $result, absint( $request->get_param( 'category' ) ) );
		$response = rest_ensure_response( $result );
		$response->header( 'X-WP-Total', (string) $result['total'] );
		$response->header( 'X-WP-TotalPages', (string) $result['pages'] );
		return $response;
	}

	public static function categories(): array {
		global $wpdb;
		return $wpdb->get_results(
			"SELECT id,name,description FROM {$wpdb->prefix}spp_ranking_categories WHERE is_active=1 ORDER BY name ASC",
			ARRAY_A
		);
	}

	public static function render_results_html( array $data, int $category_id = 0 ): string {
		$categories = self::categories();
		$category = array_column( $categories, null, 'id' )[ $category_id ] ?? null;
		$title = $category ? sprintf( __( 'Rankings for %s', 'sports-player-platform' ), $category['name'] ) : __( 'Player Rankings', 'sports-player-platform' );

		$output = '<div class="spp-rankings-heading"><div><p class="spp-rankings-eyebrow">' . esc_html__( 'Official standings', 'sports-player-platform' ) . '</p><h2>' . esc_html( $title ) . '</h2></div><span class="spp-rankings-count">' . esc_html( sprintf( _n( '%d player', '%d players', $data['total'], 'sports-player-platform' ), $data['total'] ) ) . '</span></div>';
		if ( empty( $data['items'] ) ) {
			return $output . '<div class="spp-rankings-empty" role="status"><h3>' . esc_html__( 'No matching players found.', 'sports-player-platform' ) . '</h3><p>' . esc_html__( 'Try changing the category, search term, or filters.', 'sports-player-platform' ) . '</p><button type="button" class="spp-rankings-clear-empty">' . esc_html__( 'Clear filters', 'sports-player-platform' ) . '</button></div>';
		}

		$output .= '<div class="spp-rankings-table-wrap"><table class="spp-rankings-table"><thead><tr><th scope="col">' . esc_html__( 'Rank', 'sports-player-platform' ) . '</th><th scope="col">' . esc_html__( 'Player', 'sports-player-platform' ) . '</th><th scope="col">' . esc_html__( 'Position', 'sports-player-platform' ) . '</th><th scope="col">' . esc_html__( 'School', 'sports-player-platform' ) . '</th><th scope="col">' . esc_html__( 'Graduation', 'sports-player-platform' ) . '</th></tr></thead><tbody>';
		foreach ( $data['items'] as $ranking ) {
			$output .= '<tr class="spp-ranking-row"><td data-label="' . esc_attr__( 'Rank', 'sports-player-platform' ) . '"><span class="spp-rank-badge">' . esc_html( (string) $ranking['ranking_position'] ) . '</span></td>';
			$output .= '<td data-label="' . esc_attr__( 'Player', 'sports-player-platform' ) . '" class="spp-rank-player-cell"><a href="' . esc_url( $ranking['player_url'] ) . '" class="spp-player-link">' . esc_html( $ranking['player_name'] ) . '</a></td>';
			$output .= '<td data-label="' . esc_attr__( 'Position', 'sports-player-platform' ) . '">' . esc_html( $ranking['position'] ?: '-' ) . '</td>';
			$output .= '<td data-label="' . esc_attr__( 'School', 'sports-player-platform' ) . '">' . esc_html( $ranking['school'] ?: '-' ) . '</td>';
			$output .= '<td data-label="' . esc_attr__( 'Graduation', 'sports-player-platform' ) . '">' . esc_html( $ranking['graduation_year'] ?: '-' ) . '</td></tr>';
		}
		$output .= '</tbody></table></div>';

		if ( $data['pages'] > 1 ) {
			$from        = max( 0, (int) ( $data['from'] ?? 0 ) );
			$to          = max( 0, (int) ( $data['to'] ?? 0 ) );
			$total       = max( 0, (int) $data['total'] );
			$page        = max( 1, (int) $data['page'] );
			$pages       = max( 1, (int) $data['pages'] );
			$prev_page   = max( 1, $page - 1 );
			$next_page   = min( $pages, $page + 1 );
			$window_min  = max( 1, $page - 1 );
			$window_max  = min( $pages, $page + 1 );
			$page_window = array();

			$page_window[] = 1;
			if ( $window_min > 2 ) {
				$page_window[] = '…';
			}
			for ( $i = $window_min; $i <= $window_max; $i++ ) {
				$page_window[] = $i;
			}
			if ( $window_max < $pages - 1 ) {
				$page_window[] = '…';
			}
			if ( $pages > 1 ) {
				$page_window[] = $pages;
			}
			$page_window = array_values( array_unique( $page_window, SORT_REGULAR ) );

			$output .= '<div class="spp-rankings-pagination-wrap">';
			$output .= '<p class="spp-rankings-pagination-meta">' . esc_html(
				sprintf(
					/* translators: 1: first row index, 2: last row index, 3: total rows. */
					__( 'Showing %1$d–%2$d of %3$d players', 'sports-player-platform' ),
					$from,
					$to,
					$total
				)
			) . '</p>';
			$output .= '<nav class="spp-rankings-pagination" aria-label="' . esc_attr__( 'Rankings pages', 'sports-player-platform' ) . '" data-pages="' . esc_attr( (string) $pages ) . '" data-page="' . esc_attr( (string) $page ) . '">';
			$output .= '<button type="button" class="spp-rankings-page-button is-nav is-first" data-spp-rankings-page="1"' . ( 1 === $page ? ' disabled aria-disabled="true"' : '' ) . '>' . esc_html__( 'First', 'sports-player-platform' ) . '</button>';
			$output .= '<button type="button" class="spp-rankings-page-button is-nav is-prev" data-spp-rankings-page="' . esc_attr( (string) $prev_page ) . '"' . ( 1 === $page ? ' disabled aria-disabled="true"' : '' ) . '>' . esc_html__( 'Previous', 'sports-player-platform' ) . '</button>';

			foreach ( $page_window as $entry ) {
				if ( '…' === $entry ) {
					$output .= '<span class="spp-rankings-pagination-ellipsis" aria-hidden="true">…</span>';
					continue;
				}
				$page_number = (int) $entry;
				$output     .= '<button type="button" class="spp-rankings-page-button" data-spp-rankings-page="' . esc_attr( (string) $page_number ) . '"' . ( $page_number === $page ? ' aria-current="page"' : '' ) . '>' . esc_html( (string) $page_number ) . '</button>';
			}
			$output .= '<button type="button" class="spp-rankings-page-button is-nav is-next" data-spp-rankings-page="' . esc_attr( (string) $next_page ) . '"' . ( $page === $pages ? ' disabled aria-disabled="true"' : '' ) . '>' . esc_html__( 'Next', 'sports-player-platform' ) . '</button>';
			$output .= '<button type="button" class="spp-rankings-page-button is-nav is-last" data-spp-rankings-page="' . esc_attr( (string) $pages ) . '"' . ( $page === $pages ? ' disabled aria-disabled="true"' : '' ) . '>' . esc_html__( 'Last', 'sports-player-platform' ) . '</button>';
			$output .= '</nav>';
			$output .= '</div>';
		}
		return $output;
	}

	public static function query( array $params ): array {
		global $wpdb;

		$category = absint( $params['category'] ?? 0 );
		$q        = sanitize_text_field( (string) ( $params['q'] ?? '' ) );
		$sport    = sanitize_text_field( (string) ( $params['sport'] ?? '' ) );
		$sort     = sanitize_key( (string) ( $params['sort'] ?? 'rank' ) );
		$page     = max( 1, absint( $params['page'] ?? 1 ) );
		$per_page = self::normalize_per_page( absint( $params['per_page'] ?? 25 ) );

		$where  = array(
			"p.post_type = 'player'",
			"p.post_status = 'publish'",
			"p.post_password = ''",
		);
		$args   = array();

		if ( $category > 0 ) {
			$where[] = 'r.ranking_category_id = %d';
			$args[]  = $category;
		}
		if ( '' !== $q ) {
			$where[] = '(p.post_title LIKE %s OR pm_school.meta_value LIKE %s OR pm_position.meta_value LIKE %s)';
			$like    = '%' . $wpdb->esc_like( $q ) . '%';
			$args[]  = $like;
			$args[]  = $like;
			$args[]  = $like;
		}
		if ( '' !== $sport ) {
			$where[] = 'pm_sport.meta_value = %s';
			$args[]  = $sport;
		}

		$joins = "
			FROM {$wpdb->prefix}spp_rankings r
			INNER JOIN {$wpdb->posts} p ON p.ID=r.player_id
			LEFT JOIN {$wpdb->postmeta} pm_position ON pm_position.post_id=p.ID AND pm_position.meta_key='playing_position'
			LEFT JOIN {$wpdb->postmeta} pm_grad ON pm_grad.post_id=p.ID AND pm_grad.meta_key='graduation_year'
			LEFT JOIN {$wpdb->postmeta} pm_school ON pm_school.post_id=p.ID AND pm_school.meta_key='school'
			LEFT JOIN {$wpdb->postmeta} pm_sport ON pm_sport.post_id=p.ID AND pm_sport.meta_key='sport'
		";
		$where_sql = implode( ' AND ', $where );

		$count_sql = 'SELECT COUNT(DISTINCT r.id) ' . $joins . ' WHERE ' . $where_sql;
		$total     = (int) $wpdb->get_var( empty( $args ) ? $count_sql : $wpdb->prepare( $count_sql, $args ) );
		$pages     = $total > 0 ? (int) ceil( $total / $per_page ) : 0;
		if ( $pages > 0 && $page > $pages ) {
			$page = $pages;
		}
		if ( 0 === $pages ) {
			$page = 1;
		}
		$offset = ( $page - 1 ) * $per_page;

		$order_by = 'r.ranking_position ASC, p.post_title ASC';
		if ( 'name' === $sort ) {
			$order_by = 'p.post_title ASC, r.ranking_position ASC';
		} elseif ( 'position' === $sort ) {
			$order_by = 'pm_position.meta_value ASC, r.ranking_position ASC';
		} elseif ( 'graduation' === $sort ) {
			$order_by = 'pm_grad.meta_value DESC, r.ranking_position ASC';
		}

		$data_sql = "
			SELECT r.id,r.player_id,r.ranking_category_id,r.ranking_position,r.notes,r.effective_date,
				p.post_title AS player_name,
				pm_position.meta_value AS position,
				pm_grad.meta_value AS graduation_year,
				pm_school.meta_value AS school,
				pm_sport.meta_value AS sport
			{$joins}
			WHERE {$where_sql}
			GROUP BY r.id
			ORDER BY {$order_by}
			LIMIT %d OFFSET %d
		";
		$data_args = array_merge( $args, array( $per_page, $offset ) );
		$rows      = $wpdb->get_results( $wpdb->prepare( $data_sql, $data_args ), ARRAY_A );

		foreach ( $rows as &$row ) {
			$row['ranking_position'] = (int) $row['ranking_position'];
			$row['player_url']       = get_permalink( (int) $row['player_id'] );
			$row['avatar_url']       = get_the_post_thumbnail_url( (int) $row['player_id'], 'thumbnail' );
		}
		unset( $row );

		$from = 0;
		$to   = 0;
		if ( $total > 0 && ! empty( $rows ) ) {
			$from = $offset + 1;
			$to   = min( $offset + count( $rows ), $total );
		}

		return array(
			'items'    => $rows,
			'total'    => $total,
			'page'     => $page,
			'pages'    => $pages,
			'per_page' => $per_page,
			'from'     => $from,
			'to'       => $to,
		);
	}
}
