<?php
/**
 * Template: Export & Share — Dashboard Print Preview
 *
 * @package GeoIaWp
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// $georankopt_pdf_scope is always defined by the caller (maybe_render_pdf_export or
// handle_public_share), both of which validate the nonce/token before include.
// The template never reads $_GET directly.
$georankopt_scope  = isset( $georankopt_pdf_scope ) ? $georankopt_pdf_scope : 'posts';
$georankopt_is_woo = ( $georankopt_scope === 'woo' );

$georankopt_site_name = get_bloginfo( 'name' );
$georankopt_site_url  = get_bloginfo( 'url' );
$georankopt_date      = wp_date( 'd/m/Y H:i' );

// Posts stats
$georankopt_avg       = isset( $georankopt_stats['avg_score'] )        ? $georankopt_stats['avg_score']        : 0;
$georankopt_total     = isset( $georankopt_stats['total_posts'] )       ? $georankopt_stats['total_posts']       : 0;
$georankopt_analyzed  = isset( $georankopt_stats['analyzed'] )          ? $georankopt_stats['analyzed']          : 0;
$georankopt_excellent = isset( $georankopt_stats['excellent'] )         ? $georankopt_stats['excellent']         : 0;
$georankopt_good      = isset( $georankopt_stats['good'] )              ? $georankopt_stats['good']              : 0;
$georankopt_needs_imp = isset( $georankopt_stats['needs_improvement'] ) ? $georankopt_stats['needs_improvement'] : 0;
$georankopt_urgent    = isset( $georankopt_stats['urgent_posts'] )      ? $georankopt_stats['urgent_posts']      : [];
$georankopt_top       = isset( $georankopt_stats['top_posts'] )         ? $georankopt_stats['top_posts']         : [];

// WooCommerce stats override
if ( $georankopt_is_woo ) {
    if ( ! isset( $georankopt_woo_stats ) ) {
        require_once GEORANKOPT_INCLUDES_DIR . 'Admin/GeoIaWpAdmin.php';
        $georankopt_woo_stats = \GeoRankOpt\Admin\GeoIaWpAdmin::get_instance()->get_woo_dashboard_stats_public();
    }
    $georankopt_avg       = isset( $georankopt_woo_stats['avg_score'] )        ? $georankopt_woo_stats['avg_score']        : 0;
    $georankopt_total     = isset( $georankopt_woo_stats['total_products'] )    ? $georankopt_woo_stats['total_products']    : 0;
    $georankopt_analyzed  = isset( $georankopt_woo_stats['analyzed'] )          ? $georankopt_woo_stats['analyzed']          : 0;
    $georankopt_excellent = isset( $georankopt_woo_stats['excellent'] )         ? $georankopt_woo_stats['excellent']         : 0;
    $georankopt_good      = isset( $georankopt_woo_stats['good'] )              ? $georankopt_woo_stats['good']              : 0;
    $georankopt_needs_imp = isset( $georankopt_woo_stats['needs_improvement'] ) ? $georankopt_woo_stats['needs_improvement'] : 0;
    $georankopt_urgent    = isset( $georankopt_woo_stats['urgent_products'] )   ? $georankopt_woo_stats['urgent_products']   : [];
    $georankopt_top       = isset( $georankopt_woo_stats['top_products'] )      ? $georankopt_woo_stats['top_products']      : [];
}

$georankopt_score_color = $georankopt_avg >= 80 ? '#27ae60' : ( $georankopt_avg >= 50 ? '#e67e22' : '#e74c3c' );
$georankopt_vis_results = isset( $georankopt_vis_results ) ? $georankopt_vis_results : [];
$georankopt_vis_files   = isset( $georankopt_vis_files )   ? $georankopt_vis_files   : [];

$georankopt_status_label = [
    'found'   => __( 'Found',    'geo-rank-optimizer' ),
    'missing' => __( 'Not found','geo-rank-optimizer' ),
    'blocked' => __( 'Blocked',  'geo-rank-optimizer' ),
    'timeout' => __( 'Timeout',  'geo-rank-optimizer' ),
    'dns'     => __( 'DNS error','geo-rank-optimizer' ),
    'ssl'     => __( 'SSL error','geo-rank-optimizer' ),
    'unknown' => __( 'Unknown',  'geo-rank-optimizer' ),
];
$georankopt_status_icon = [
    'found'   => '&#x2705;',
    'missing' => '&#x2715;',
    'blocked' => '&#x1F512;',
    'timeout' => '&#x23F1;',
    'dns'     => '&#x2715;',
    'ssl'     => '&#x26A0;',
    'unknown' => '&mdash;',
];
?><!DOCTYPE html>
<html lang="<?php echo esc_attr( get_locale() ); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $georankopt_site_name ); ?> — GEO Rank Optimizer Dashboard</title>
<?php
// Enqueue print styles for this standalone page (admin_init context, before HTML output finalizes).
$georankopt_pdf_css_url = GEORANKOPT_PLUGIN_URL . 'assets/css/pdf-export.css';
wp_register_style( 'georankopt-pdf-export', $georankopt_pdf_css_url, [], GEORANKOPT_VERSION );
wp_enqueue_style( 'georankopt-pdf-export' );
wp_print_styles( [ 'georankopt-pdf-export' ] );
?>
</head>
<body>
<div class="page">

<div class="pdf-header">
    <div class="pdf-logo">
        <div>
            <div class="pdf-logo-img"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1101.92 156.32"><g><g><path fill="#424242" d="M228.17,101.03h7.33v33.3c-1.37,.58-4.04,1.31-8.03,2.21s-8.89,1.35-14.71,1.35c-4.89,0-9.41-.86-13.58-2.59-4.17-1.72-7.78-4.22-10.83-7.49-3.05-3.27-5.44-7.33-7.17-12.18-1.72-4.85-2.59-10.4-2.59-16.65s.93-11.8,2.8-16.65c1.87-4.85,4.4-8.91,7.6-12.18,3.2-3.27,6.91-5.77,11.15-7.49,4.24-1.72,8.76-2.59,13.58-2.59,5.53,0,10.09,.59,13.69,1.78,3.59,1.19,6.21,2.32,7.87,3.39l-2.48,6.25c-2.01-1.44-4.74-2.6-8.19-3.5-3.45-.9-7.19-1.35-11.21-1.35-3.74,0-7.26,.68-10.56,2.05-3.3,1.37-6.18,3.41-8.62,6.14-2.44,2.73-4.36,6.11-5.77,10.13-1.4,4.02-2.1,8.69-2.1,14.01,0,4.96,.57,9.43,1.72,13.42,1.15,3.99,2.89,7.4,5.23,10.24,2.33,2.84,5.23,5.01,8.68,6.52,3.45,1.51,7.44,2.26,11.96,2.26,3.66,0,6.74-.2,9.21-.59,2.48-.39,4.15-.77,5.01-1.13v-28.67Z"/><path fill="#424242" d="M249.83,136.38V61.7h43.11v6.36h-35.78v25.97h31.9v6.25h-31.9v29.74h38.58v6.36h-45.91Z"/><path fill="#424242" d="M372.14,98.99c0,6.4-.93,12.03-2.8,16.92-1.87,4.89-4.4,8.96-7.6,12.23-3.2,3.27-6.92,5.73-11.15,7.38-4.24,1.65-8.73,2.48-13.47,2.48s-9.23-.83-13.47-2.48c-4.24-1.65-7.96-4.11-11.15-7.38-3.2-3.27-5.73-7.34-7.6-12.23-1.87-4.88-2.8-10.52-2.8-16.92s.93-12.02,2.8-16.87c1.87-4.85,4.4-8.91,7.6-12.18,3.2-3.27,6.91-5.73,11.15-7.38,4.24-1.65,8.73-2.48,13.47-2.48s9.23,.83,13.47,2.48c4.24,1.65,7.96,4.11,11.15,7.38,3.2,3.27,5.73,7.33,7.6,12.18,1.87,4.85,2.8,10.47,2.8,16.87Zm-7.76,0c0-5.03-.65-9.54-1.94-13.52-1.29-3.99-3.12-7.38-5.5-10.18-2.37-2.8-5.23-4.94-8.57-6.41-3.34-1.47-7.1-2.21-11.26-2.21s-7.92,.74-11.26,2.21c-3.34,1.47-6.2,3.61-8.57,6.41-2.37,2.8-4.2,6.2-5.5,10.18s-1.94,8.5-1.94,13.52,.65,9.54,1.94,13.52,3.12,7.38,5.5,10.18c2.37,2.8,5.23,4.96,8.57,6.47s7.09,2.26,11.26,2.26,7.92-.75,11.26-2.26,6.2-3.66,8.57-6.47c2.37-2.8,4.2-6.2,5.5-10.18,1.29-3.99,1.94-8.5,1.94-13.52Z"/><path fill="#424242" d="M457.49,84.12c0,5.6-1.47,10.02-4.42,13.26-2.95,3.23-6.83,5.57-11.64,7,1.15,1.44,2.64,3.38,4.47,5.82,1.83,2.44,3.72,5.12,5.66,8.03,1.94,2.91,3.84,5.95,5.71,9.11,1.87,3.16,3.45,6.18,4.74,9.05h-7.87c-1.51-2.87-3.14-5.75-4.9-8.62-1.76-2.87-3.56-5.66-5.39-8.35s-3.61-5.19-5.33-7.49c-1.72-2.3-3.23-4.31-4.53-6.03-2.3,.22-4.6,.32-6.9,.32h-12.07v30.17h-7.33V63.1c2.59-.72,5.62-1.24,9.11-1.56,3.48-.32,6.7-.48,9.65-.48,10.27,0,18.01,1.94,23.22,5.82,5.21,3.88,7.81,9.63,7.81,17.24Zm-30.17-16.7c-2.73,0-5.12,.09-7.17,.27-2.05,.18-3.75,.34-5.12,.48v31.79h10.13c3.38,0,6.57-.16,9.59-.48s5.64-1.04,7.87-2.16c2.23-1.11,3.99-2.71,5.28-4.8,1.29-2.08,1.94-4.92,1.94-8.51,0-3.3-.65-6.04-1.94-8.19s-2.98-3.86-5.07-5.12c-2.08-1.26-4.47-2.12-7.17-2.59-2.69-.47-5.48-.7-8.35-.7Z"/><path fill="#424242" d="M488.1,79.37c3.66,0,6.77,.52,9.32,1.56,2.55,1.04,4.62,2.48,6.2,4.31,1.58,1.83,2.73,4.01,3.45,6.52,.72,2.52,1.08,5.25,1.08,8.19v35.13c-.72,.22-1.76,.45-3.12,.7-1.37,.25-2.95,.52-4.74,.81-1.8,.29-3.79,.52-5.98,.7-2.19,.18-4.44,.27-6.74,.27-2.95,0-5.66-.32-8.14-.97-2.48-.65-4.63-1.67-6.47-3.07s-3.27-3.2-4.31-5.39c-1.04-2.19-1.56-4.87-1.56-8.03s.57-5.6,1.72-7.76c1.15-2.16,2.76-3.93,4.85-5.33,2.08-1.4,4.56-2.42,7.44-3.07,2.87-.65,6-.97,9.38-.97,1,0,2.06,.05,3.18,.16,1.11,.11,2.19,.25,3.23,.43,1.04,.18,1.94,.36,2.69,.54,.75,.18,1.28,.34,1.56,.48v-3.45c0-1.94-.14-3.83-.43-5.66-.29-1.83-.92-3.48-1.89-4.96-.97-1.47-2.34-2.66-4.09-3.56-1.76-.9-4.08-1.35-6.95-1.35-4.1,0-7.15,.29-9.16,.86-2.01,.58-3.49,1.04-4.42,1.4l-.97-6.14c1.22-.57,3.11-1.11,5.66-1.62,2.55-.5,5.62-.75,9.21-.75Zm.65,51.94c2.73,0,5.12-.09,7.17-.27,2.05-.18,3.79-.41,5.23-.7v-19.61c-.79-.36-2.05-.74-3.77-1.13-1.72-.39-4.09-.59-7.11-.59-1.72,0-3.52,.13-5.39,.38-1.87,.25-3.59,.79-5.17,1.62-1.58,.83-2.87,1.96-3.88,3.39-1.01,1.44-1.51,3.34-1.51,5.71,0,2.08,.34,3.84,1.02,5.28,.68,1.44,1.65,2.59,2.91,3.45,1.26,.86,2.76,1.49,4.53,1.89,1.76,.4,3.75,.59,5.98,.59Z"/><path fill="#424242" d="M523.33,82.61c2.08-.57,4.88-1.22,8.41-1.94,3.52-.72,7.83-1.08,12.93-1.08,4.24,0,7.78,.61,10.62,1.83,2.84,1.22,5.1,2.96,6.79,5.23s2.89,4.98,3.61,8.14c.72,3.16,1.08,6.65,1.08,10.45v31.14h-7v-28.88c0-3.95-.27-7.29-.81-10.02-.54-2.73-1.44-4.96-2.69-6.68-1.26-1.72-2.91-2.96-4.96-3.72-2.05-.75-4.62-1.13-7.71-1.13-3.31,0-6.16,.18-8.57,.54-2.41,.36-3.97,.68-4.69,.97v48.93h-7.01v-53.78Z"/><path fill="#424242" d="M595.97,106.05c2.54,1.79,5.1,3.85,7.69,6.19,2.59,2.34,5.14,4.88,7.65,7.61,2.51,2.73,4.88,5.54,7.1,8.41s4.12,5.58,5.68,8.11h-8.42c-1.69-2.83-3.64-5.61-5.87-8.33-2.23-2.72-4.56-5.29-7.01-7.69-2.44-2.4-4.89-4.6-7.34-6.58-2.45-1.98-4.61-3.47-6.5-4.46v27.07h-7V54.05l7-1.29v51.91c1.5-1.28,3.37-3.03,5.6-5.25,2.24-2.22,4.52-4.45,6.84-6.69s4.51-4.42,6.57-6.52c2.06-2.1,3.79-3.95,5.19-5.54h8.56c-1.65,1.73-3.54,3.64-5.68,5.75-2.13,2.1-4.36,4.3-6.67,6.58-2.32,2.28-4.59,4.53-6.84,6.74s-4.43,4.32-6.57,6.32Z"/><path fill="#424242" d="M721.94,98.99c0,6.4-.93,12.03-2.8,16.92-1.87,4.89-4.4,8.96-7.6,12.23-3.2,3.27-6.92,5.73-11.15,7.38-4.24,1.65-8.73,2.48-13.47,2.48s-9.23-.83-13.47-2.48c-4.24-1.65-7.96-4.11-11.15-7.38-3.2-3.27-5.73-7.34-7.6-12.23-1.87-4.88-2.8-10.52-2.8-16.92s.93-12.02,2.8-16.87c1.87-4.85,4.4-8.91,7.6-12.18,3.2-3.27,6.91-5.73,11.15-7.38,4.24-1.65,8.73-2.48,13.47-2.48s9.23,.83,13.47,2.48c4.24,1.65,7.96,4.11,11.15,7.38,3.2,3.27,5.73,7.33,7.6,12.18,1.87,4.85,2.8,10.47,2.8,16.87Zm-7.76,0c0-5.03-.65-9.54-1.94-13.52s-3.12-7.38-5.5-10.18c-2.37-2.8-5.23-4.94-8.57-6.41-3.34-1.47-7.1-2.21-11.26-2.21s-7.92,.74-11.26,2.21c-3.34,1.47-6.2,3.61-8.57,6.41-2.37,2.8-4.2,6.2-5.5,10.18-1.29,3.99-1.94,8.5-1.94,13.52s.65,9.54,1.94,13.52c1.29,3.99,3.12,7.38,5.5,10.18,2.37,2.8,5.23,4.96,8.57,6.47,3.34,1.51,7.09,2.26,11.26,2.26s7.92-.75,11.26-2.26,6.2-3.66,8.57-6.47c2.37-2.8,4.2-6.2,5.5-10.18s1.94-8.5,1.94-13.52Z"/><path fill="#424242" d="M742.2,156.32h-7V82.61c2.08-.72,4.74-1.4,7.97-2.05,3.23-.65,7.33-.97,12.29-.97,4.09,0,7.81,.67,11.15,1.99,3.34,1.33,6.21,3.25,8.62,5.77,2.41,2.52,4.27,5.57,5.6,9.16,1.33,3.59,1.99,7.65,1.99,12.18,0,4.24-.56,8.14-1.67,11.69-1.12,3.56-2.75,6.61-4.9,9.16-2.16,2.55-4.8,4.54-7.92,5.98-3.13,1.44-6.7,2.16-10.72,2.16-3.66,0-6.84-.52-9.54-1.56-2.69-1.04-4.65-2.03-5.87-2.96v23.17Zm0-29.96c.65,.5,1.46,1.04,2.42,1.62,.97,.58,2.1,1.11,3.39,1.62,1.29,.5,2.69,.92,4.2,1.24s3.09,.48,4.74,.48c3.45,0,6.34-.59,8.68-1.78,2.33-1.19,4.22-2.8,5.66-4.85,1.44-2.05,2.48-4.45,3.13-7.22,.65-2.76,.97-5.69,.97-8.78,0-7.33-1.83-12.95-5.5-16.87-3.66-3.92-8.51-5.87-14.55-5.87-3.45,0-6.23,.16-8.35,.48-2.12,.32-3.72,.67-4.8,1.02v38.9Z"/><path fill="#424242" d="M801.9,80.67h22.2v5.93h-22.2v29.64c0,3.16,.27,5.73,.81,7.71,.54,1.98,1.31,3.5,2.32,4.58,1,1.08,2.23,1.8,3.66,2.16,1.44,.36,3.02,.54,4.74,.54,2.95,0,5.32-.34,7.11-1.02,1.79-.68,3.2-1.31,4.2-1.89l1.72,5.82c-1.01,.65-2.77,1.38-5.28,2.21-2.52,.82-5.25,1.24-8.19,1.24-3.45,0-6.34-.45-8.67-1.35-2.34-.9-4.2-2.26-5.6-4.1-1.4-1.83-2.39-4.11-2.96-6.84-.58-2.73-.86-5.96-.86-9.7v-51.3l7-1.29v17.67Z"/><path fill="#424242" d="M842.96,63.86c0,1.65-.5,2.96-1.51,3.93-1.01,.97-2.23,1.45-3.66,1.45s-2.66-.48-3.66-1.45c-1.01-.97-1.51-2.28-1.51-3.93s.5-2.96,1.51-3.93c1-.97,2.23-1.45,3.66-1.45s2.66,.48,3.66,1.45c1,.97,1.51,2.28,1.51,3.93Zm-1.62,72.53h-7v-55.71h7v55.71Z"/><path fill="#424242" d="M857.19,82.61c2.08-.57,4.8-1.22,8.14-1.94,3.34-.72,7.67-1.08,12.99-1.08,7.04,0,12.14,2.05,15.3,6.14,.36-.29,1.06-.77,2.1-1.46,1.04-.68,2.35-1.38,3.93-2.1,1.58-.72,3.43-1.33,5.55-1.83,2.12-.5,4.47-.75,7.06-.75,4.24,0,7.67,.63,10.29,1.89,2.62,1.26,4.65,3.02,6.09,5.28,1.44,2.26,2.41,4.98,2.91,8.14,.5,3.16,.75,6.61,.75,10.35v31.14h-7v-28.88c0-3.66-.16-6.84-.49-9.54-.32-2.69-.97-4.92-1.94-6.68-.97-1.76-2.35-3.09-4.15-3.99-1.8-.9-4.13-1.35-7-1.35-2.16,0-4.11,.2-5.87,.59-1.76,.4-3.29,.88-4.58,1.46-1.29,.58-2.35,1.15-3.18,1.72-.83,.58-1.42,1.01-1.78,1.29,.65,1.87,1.13,3.97,1.46,6.3,.32,2.34,.49,4.8,.49,7.38v31.68h-7v-28.88c0-3.66-.16-6.84-.49-9.54-.32-2.69-.99-4.92-1.99-6.68-1.01-1.76-2.42-3.09-4.26-3.99-1.83-.9-4.26-1.35-7.27-1.35-3.38,0-6.23,.18-8.57,.54-2.34,.36-3.83,.68-4.47,.97v48.93h-7v-53.78Z"/><path fill="#424242" d="M956.11,63.86c0,1.65-.5,2.96-1.51,3.93-1.01,.97-2.23,1.45-3.66,1.45s-2.66-.48-3.66-1.45c-1.01-.97-1.51-2.28-1.51-3.93s.5-2.96,1.51-3.93c1-.97,2.23-1.45,3.66-1.45s2.66,.48,3.66,1.45c1,.97,1.51,2.28,1.51,3.93Zm-1.62,72.53h-7v-55.71h7v55.71Z"/><path fill="#424242" d="M1004.93,86.38c-1.68,1.85-3.85,4.43-6.5,7.73-2.65,3.31-5.48,7-8.49,11.06-3.01,4.06-5.99,8.31-8.95,12.73-2.95,4.42-5.55,8.6-7.78,12.55h32.69v5.93h-40.74v-5.06c1.86-3.53,4.16-7.42,6.91-11.67,2.75-4.25,5.61-8.43,8.58-12.54,2.97-4.11,5.87-7.98,8.69-11.59,2.82-3.61,5.18-6.59,7.07-8.92h-29.64v-5.93h38.15v5.71Z"/><path fill="#424242" d="M1012.48,108.47c0-4.89,.7-9.14,2.1-12.77,1.4-3.63,3.23-6.66,5.5-9.11,2.26-2.44,4.85-4.26,7.76-5.44,2.91-1.19,5.91-1.78,9-1.78,6.82,0,12.27,2.23,16.33,6.68,4.06,4.46,6.09,11.32,6.09,20.58,0,.58-.02,1.15-.05,1.72-.04,.58-.09,1.11-.16,1.62h-39.12c.21,6.83,1.9,12.07,5.06,15.73,3.16,3.66,8.19,5.5,15.09,5.5,3.81,0,6.82-.36,9.05-1.08,2.23-.72,3.84-1.33,4.85-1.83l1.29,6.04c-1.01,.58-2.89,1.26-5.66,2.05-2.77,.79-6.02,1.19-9.75,1.19-4.89,0-9.05-.72-12.5-2.16-3.45-1.44-6.29-3.45-8.51-6.04-2.23-2.59-3.84-5.66-4.85-9.21-1.01-3.56-1.51-7.45-1.51-11.69Zm39.55-4.42c-.15-5.82-1.51-10.35-4.1-13.58-2.59-3.23-6.25-4.85-10.99-4.85-2.52,0-4.76,.5-6.74,1.51-1.98,1.01-3.7,2.35-5.17,4.04-1.47,1.69-2.62,3.65-3.45,5.87-.83,2.23-1.31,4.56-1.46,7h31.9Z"/><path fill="#424242" d="M1091.14,79.59c2.3,0,4.47,.18,6.52,.54,2.05,.36,3.46,.72,4.26,1.08l-1.4,6.04c-.58-.29-1.74-.59-3.5-.92-1.76-.32-4.08-.48-6.95-.48-3.02,0-5.44,.22-7.27,.65s-3.04,.79-3.61,1.08v48.82h-7v-53.13c1.79-.79,4.27-1.6,7.44-2.42,3.16-.83,7-1.24,11.53-1.24Z"/></g><g><path fill="#f7194e" d="M115.63,57.9H39.8c-9.94,0-18.1,8.11-18.1,18.1v55.21c0,9.94,8.11,18.1,18.1,18.1H115.68c9.94,0,18.1-8.11,18.1-18.1v-55.26c-.11-9.99-8.22-18.04-18.15-18.04ZM31.2,91.25c0-8,6.5-14.5,14.5-14.5s14.5,6.5,14.5,14.5-6.5,14.5-14.5,14.5-14.5-6.5-14.5-14.5Zm69.49,26.37c-5.05,7.95-13.64,12.73-23.09,12.73s-18.04-4.78-23.09-12.73c-.7-1.07-.38-2.52,.7-3.17,1.07-.7,2.52-.38,3.17,.7,4.19,6.66,11.39,10.63,19.23,10.63s15.04-3.97,19.17-10.58c.7-1.07,2.09-1.4,3.17-.7,1.13,.7,1.4,2.04,.75,3.11Zm8.86-11.87c-8,0-14.5-6.5-14.5-14.5s6.5-14.5,14.5-14.5,14.5,6.5,14.5,14.5-6.5,14.5-14.5,14.5Z"/><path fill="#f7194e" d="M155.31,94.53v18.1c0,6.23-5.1,11.28-11.28,11.28h-5.8v-40.65h5.8c6.23,0,11.28,5.05,11.28,11.28Z"/><path fill="#f7194e" d="M17.08,83.25v40.65h-5.8c-6.23,0-11.28-5.1-11.28-11.28v-18.1c0-6.23,5.1-11.28,11.28-11.28h5.8Z"/><circle fill="#f7194e" cx="113.45" cy="87.36" r="6.05"/><circle fill="#f7194e" cx="50.09" cy="87.36" r="6.05"/></g><path fill="#f7194e" fill-rule="evenodd" d="M102.38,0c3.81,0,7.25,1.58,9.7,4.12h0l2.44,2.43,2.44-2.44h0c2.45-2.54,5.89-4.11,9.7-4.11,7.45,0,13.49,6.04,13.49,13.49,0,3.81-1.58,7.25-4.12,9.7h0l-21.51,21.51-21.51-21.51h0c-2.54-2.45-4.12-5.89-4.12-9.7,0-7.45,6.04-13.49,13.49-13.49"/></g></svg></div>
            <div class="pdf-subtitle">
                <?php
                if ( $georankopt_is_woo ) {
                    esc_html_e( 'WooCommerce Dashboard Report', 'geo-rank-optimizer' );
                } else {
                    esc_html_e( 'Dashboard Report', 'geo-rank-optimizer' );
                }
                ?>
            </div>
        </div>
    </div>
    <div class="pdf-meta">
        <div class="site-name"><?php echo esc_html( $georankopt_site_name ); ?></div>
        <div class="site-url"><?php echo esc_html( $georankopt_site_url ); ?></div>
        <div class="date"><?php echo esc_html( $georankopt_date ); ?></div>
    </div>
</div>

<div class="export-title">
    <?php
    if ( $georankopt_is_woo ) {
        esc_html_e( 'Dashboard para Produtos (WooCommerce)', 'geo-rank-optimizer' );
    } else {
        esc_html_e( 'Dashboard para Posts', 'geo-rank-optimizer' );
    }
    ?>
</div>

<div class="score-hero">
    <div class="score-circle-wrap">
        <div class="score-circle">
            <div>
                <div class="score-number"><?php echo esc_html( $georankopt_avg ); ?></div>
                <div class="score-denom">/100</div>
            </div>
        </div>
        <div class="score-avg-label"><?php esc_html_e( 'Average Score', 'geo-rank-optimizer' ); ?></div>
    </div>
    <div class="score-stats">
        <div class="stat-block">
            <div class="val"><?php echo esc_html( $georankopt_total ); ?></div>
            <div class="lbl">
                <?php
                if ( $georankopt_is_woo ) {
                    esc_html_e( 'Total Products', 'geo-rank-optimizer' );
                } else {
                    esc_html_e( 'Total Posts', 'geo-rank-optimizer' );
                }
                ?>
            </div>
        </div>
        <div class="stat-block">
            <div class="val"><?php echo esc_html( $georankopt_analyzed ); ?></div>
            <div class="lbl"><?php esc_html_e( 'Analyzed', 'geo-rank-optimizer' ); ?></div>
        </div>
        <div class="stat-block">
            <div class="val"><?php echo intval( $georankopt_total - $georankopt_analyzed ); ?></div>
            <div class="lbl"><?php esc_html_e( 'Not Analyzed', 'geo-rank-optimizer' ); ?></div>
        </div>
    </div>
</div>

<div class="section-title"><?php esc_html_e( 'Score Distribution', 'geo-rank-optimizer' ); ?></div>
<div class="dist-row">
    <div class="dist-card excellent"><div class="dc-num"><?php echo esc_html( $georankopt_excellent ); ?></div><div class="dc-lbl"><?php esc_html_e( 'Excellent (80+)', 'geo-rank-optimizer' ); ?></div></div>
    <div class="dist-card good"><div class="dc-num"><?php echo esc_html( $georankopt_good ); ?></div><div class="dc-lbl"><?php esc_html_e( 'Good (50-79)', 'geo-rank-optimizer' ); ?></div></div>
    <div class="dist-card needs"><div class="dc-num"><?php echo esc_html( $georankopt_needs_imp ); ?></div><div class="dc-lbl"><?php esc_html_e( 'Needs Improvement (<60)', 'geo-rank-optimizer' ); ?></div></div>
</div>

<?php if ( ! $georankopt_is_woo && ! empty( $georankopt_vis_results ) && ! empty( $georankopt_vis_files ) ) : ?>
<div class="vis-section">
    <div class="section-title"><?php esc_html_e( 'AI Agent Visibility', 'geo-rank-optimizer' ); ?></div>
    <div class="vis-grid">
        <?php foreach ( $georankopt_vis_files as $georankopt_key => $georankopt_label ) :
            $georankopt_r      = $georankopt_vis_results[ $georankopt_key ] ?? [ 'status' => 'missing' ];
            $georankopt_status = $georankopt_r['status'] ?? 'missing';
            $georankopt_st_lbl = $georankopt_status_label[ $georankopt_status ] ?? $georankopt_status_label['unknown'];
            $georankopt_icon   = $georankopt_status_icon[ $georankopt_status ] ?? '&mdash;';
            $georankopt_badge  = $georankopt_badge_cls = '';
            if ( $georankopt_key === 'robots.txt' )    { $georankopt_badge = 'IA'; }
            if ( $georankopt_key === 'agent.json' )    { $georankopt_badge = 'ACP'; $georankopt_badge_cls = 'acp'; }
            if ( $georankopt_key === 'ucp' )           { $georankopt_badge = 'UCP'; $georankopt_badge_cls = 'ucp'; }
            if ( $georankopt_key === 'llms-shop.txt' ) { $georankopt_badge = 'WOO'; $georankopt_badge_cls = 'woo'; }
        ?>
        <div class="vis-card <?php echo esc_attr( $georankopt_status ); ?>">
            <div class="vis-icon"><?php echo wp_kses_post( $georankopt_icon ); ?></div>
            <div class="vis-info">
                <div class="vis-name"><?php echo esc_html( $georankopt_label ); ?><?php if ( $georankopt_badge ) : ?><span class="vis-badge <?php echo esc_attr( $georankopt_badge_cls ); ?>"><?php echo esc_html( $georankopt_badge ); ?></span><?php endif; ?></div>
                <div class="vis-status <?php echo esc_attr( $georankopt_status ); ?>"><?php echo esc_html( $georankopt_st_lbl ); ?></div>
                <?php if ( $georankopt_key === 'robots.txt' && ! empty( $georankopt_r['directives'] ) ) :
                    // directives: [ 'BotName' => ['status'=>'allowed'|'blocked', ...], ... ]
                    $georankopt_names_a = array_keys( array_filter( $georankopt_r['directives'], fn($georankopt_d) => $georankopt_d['status'] === 'allowed' ) );
                    $georankopt_names_b = array_keys( array_filter( $georankopt_r['directives'], fn($georankopt_d) => $georankopt_d['status'] === 'blocked' ) );
                ?><div class="vis-bots">
                    <?php if ( ! empty( $georankopt_names_a ) ) : ?><strong><?php echo count( $georankopt_names_a ); ?> <?php esc_html_e( 'allowed', 'geo-rank-optimizer' ); ?>:</strong> <?php echo esc_html( implode( ', ', $georankopt_names_a ) ); ?><?php endif; ?>
                    <?php if ( ! empty( $georankopt_names_b ) ) : ?><br><strong><?php echo count( $georankopt_names_b ); ?> <?php esc_html_e( 'blocked', 'geo-rank-optimizer' ); ?>:</strong> <?php echo esc_html( implode( ', ', $georankopt_names_b ) ); ?><?php endif; ?>
                </div><?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="two-col">
    <div class="col">
        <div class="section-title">
            <?php
            if ( $georankopt_is_woo ) {
                esc_html_e( 'Lowest Score Products', 'geo-rank-optimizer' );
            } else {
                esc_html_e( 'Lowest Score Posts', 'geo-rank-optimizer' );
            }
            ?>
        </div>
        <table class="post-table">
            <thead><tr><th><?php
            if ( $georankopt_is_woo ) {
                esc_html_e( 'Product', 'geo-rank-optimizer' );
            } else {
                esc_html_e( 'Post', 'geo-rank-optimizer' );
            }
            ?></th><th style="text-align:right"><?php esc_html_e( 'Score', 'geo-rank-optimizer' ); ?></th></tr></thead>
            <tbody>
            <?php foreach ( $georankopt_urgent as $georankopt_p ) : $georankopt_cls = $georankopt_p['score'] >= 50 ? 'high' : ( $georankopt_p['score'] >= 40 ? 'medium' : 'low' ); ?>
                <tr><td class="ptc"><?php echo esc_html( $georankopt_p['title'] ); ?></td><td class="sc <?php echo esc_attr( $georankopt_cls ); ?>"><?php echo esc_html( $georankopt_p['score'] ); ?></td></tr>
            <?php endforeach; ?>
            <?php if ( empty( $georankopt_urgent ) ) : ?><tr><td colspan="2" style="color:#aaa;text-align:center;padding:16px"><?php esc_html_e( 'No items to show.', 'geo-rank-optimizer' ); ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="col">
        <div class="section-title">
            <?php
            if ( $georankopt_is_woo ) {
                esc_html_e( 'Highest Score Products', 'geo-rank-optimizer' );
            } else {
                esc_html_e( 'Highest Score Posts', 'geo-rank-optimizer' );
            }
            ?>
        </div>
        <table class="post-table">
            <thead><tr><th><?php
            if ( $georankopt_is_woo ) {
                esc_html_e( 'Product', 'geo-rank-optimizer' );
            } else {
                esc_html_e( 'Post', 'geo-rank-optimizer' );
            }
            ?></th><th style="text-align:right"><?php esc_html_e( 'Score', 'geo-rank-optimizer' ); ?></th></tr></thead>
            <tbody>
            <?php foreach ( $georankopt_top as $georankopt_p ) : $georankopt_cls = $georankopt_p['score'] >= 80 ? 'high' : 'medium'; ?>
                <tr><td class="ptc"><?php echo esc_html( $georankopt_p['title'] ); ?></td><td class="sc <?php echo esc_attr( $georankopt_cls ); ?>"><?php echo esc_html( $georankopt_p['score'] ); ?></td></tr>
            <?php endforeach; ?>
            <?php if ( empty( $georankopt_top ) ) : ?><tr><td colspan="2" style="color:#aaa;text-align:center;padding:16px"><?php esc_html_e( 'No items to show.', 'geo-rank-optimizer' ); ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="print-btn-wrap no-print">
    <button class="print-btn" onclick="window.print()">&#x1F5A8; <?php esc_html_e( 'Print / Save as PDF', 'geo-rank-optimizer' ); ?></button>
</div>

<div class="pdf-footer">
    <span>GEO Rank Optimizer &mdash; Generative Engine Optimization for WordPress</span>
    <span><?php echo esc_html( $georankopt_date ); ?></span>
</div>

</div>
</body>
</html>
