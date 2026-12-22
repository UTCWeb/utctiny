<?php
/*
Plugin Name: UTC Admin Username Search
Description: Adds username search and sorting to the admin shortcode list for users who can view all links. Requires Auth Manager Plus.
Version: 1.0
Author: UTC
*/

namespace UTC\AdminUsername;

if ( ! defined( 'YOURLS_ABSPATH' ) ) {
    exit;
}

yourls_add_filter( 'admin_params_possible_search', __NAMESPACE__ . '\add_username_field' );
yourls_add_filter( 'admin_params_possible_sort', __NAMESPACE__ . '\add_username_field' );
yourls_add_filter( 'admin_params_possible_translations', __NAMESPACE__ . '\add_username_label' );
yourls_add_filter( 'html_select_options', __NAMESPACE__ . '\add_username_option', 10, 2 );
yourls_add_filter( 'shunt_fetch_wrapper', __NAMESPACE__ . '\filter_admin_query', 10, 6 );
yourls_add_action( 'admin_page_after_table', __NAMESPACE__ . '\preserve_server_sort' );

function can_view_usernames(): bool {
    return function_exists( 'amp_have_capability' ) && amp_have_capability( \ampCap::ViewAll );
}

function add_username_field( array $fields ): array {
    if ( can_view_usernames() ) {
        $fields[] = 'user';
    }
    return $fields;
}

function add_username_label( array $labels ): array {
    if ( can_view_usernames() ) {
        $labels['user'] = yourls__( 'Username' );
    }
    return $labels;
}

function add_username_option( array $options, string $name ): array {
    if ( in_array( $name, ['search_in', 'sort_by'], true ) ) {
        return add_username_label( $options );
    }
    return $options;
}

function filter_admin_query( $result, string $method, string $sql, array $binds, ...$args ) {
    if ( $result !== yourls_shunt_default() || ! in_array( $method, ['fetchObject', 'fetchObjects'], true )
        || ! yourls_is_admin() || yourls_is_Ajax() || ! function_exists( 'amp_have_capability' ) ) {
        return $result;
    }

    $table = preg_quote( '`' . YOURLS_DB_TABLE_URL . '`', '~' );
    if ( ! preg_match( "~\bFROM\s+$table\s+WHERE\b~i", $sql ) ) {
        return $result;
    }

    $updated_sql = $sql;
    if ( isset( $binds['search'] ) ) {
        $updated_sql = update_search_clause( $updated_sql, $binds );
    }
    if ( $method === 'fetchObjects' && can_view_usernames() ) {
        $updated_sql = preg_replace(
            '~\bORDER\s+BY\s+`user`\s+(asc|desc)(?=\s+LIMIT\b)~i',
            'ORDER BY `user` COLLATE utf8mb4_unicode_ci $1, `keyword` ASC',
            $updated_sql
        );
    }

    if ( $updated_sql === $sql ) {
        return $result;
    }

    return yourls_get_db( 'read-admin_username' )->without_filters(
        fn( $db ) => $db->$method( $updated_sql, $binds, ...$args )
    );
}

function update_search_clause( string $sql, array &$binds ): string {
    // YOURLS builds search SQL inline. Match only its LIKE predicates, leaving other filters intact.
    $comparison = '`(?:keyword|url|title|ip|user)`(?:\s+COLLATE\s+\w+)?\s+LIKE\s+(?:\(:search\)|:search\b)(?:\s+COLLATE\s+\w+)?';
    $conditions = "$comparison(?:\s+OR\s+$comparison)*";

    return preg_replace_callback( "~\bAND\s+(?:\(($conditions)\)|($conditions))~i", function( $match ) use ( &$binds ) {
        $predicates = $match[1] ?: $match[2];
        $username_only = str_starts_with( $predicates, '`user`' );
        $all_fields = (bool) preg_match( '~\s+OR\s+~i', $predicates );
        if ( ! $username_only && ! $all_fields ) {
            return $match[0];
        }

        // Group All fields so date, click, and Auth Manager Plus ownership filters apply to every match.
        if ( ! can_view_usernames() ) {
            return "AND ($predicates)";
        }

        $search = (new \YOURLS\Views\AdminParams())->get_search();
        $pattern = strtr( htmlspecialchars_decode( $search, ENT_QUOTES ), ['!' => '!!', '%' => '!%', '_' => '!_', '*' => '%'] );
        $binds['utc_username_search'] = '%' . $pattern . '%';
        $username_predicate = "`user` COLLATE utf8mb4_unicode_ci LIKE :utc_username_search ESCAPE '!'";
        if ( $username_only ) {
            unset( $binds['search'] );
            return "AND ($username_predicate)";
        }

        return "AND ($predicates OR $username_predicate)";
    }, $sql, 1 );
}

function preserve_server_sort(): void {
    if ( ! can_view_usernames() ) {
        return;
    }
    ?>
    <script>
    if (document.getElementById('sort_by')?.value === 'user') {
        document.getElementById('main_table')?.setAttribute('data-sortlist', '[]');
    }
    document.getElementById('main_table_head_actions')?.setAttribute('data-sorter', 'false');
    </script>
    <?php
}
