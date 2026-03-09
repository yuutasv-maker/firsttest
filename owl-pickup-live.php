<?php
/**
 * Plugin Name: OWL Pick Up Live Shortcode
 * Description: The Events Calendarの注目イベント（Featured Events）を取得して表示するための無料版向けカスタムショートコード `[owl_pickup_live]` を追加します。
 * Version: 1.0
 * Author: Antigravity
 */

if (!defined('ABSPATH')) {
    exit;
}

function owl_pickup_live_shortcode($atts) {
    // 属性のデフォルト値を設定（表示件数など）
    $a = shortcode_atts(array(
        'limit' => 3, // デフォルト3件表示
    ), $atts);

    // limitの値を取得・数値化（もし-1など全件表示指定があればそれも許容するためintvalのまま）
    $posts_per_page = intval($a['limit']);

    // wp_queryを使って The Events Calendar のFeaturedイベントを取得
    $args = array(
        'post_type'      => 'tribe_events',
        'posts_per_page' => $posts_per_page,
        'post_status'    => 'publish',
        'meta_query'     => array(
            'relation' => 'AND',
            array(
                'key'     => '_tribe_featured', // The Events CalendarのFeaturedフラグ
                'value'   => '1',
                'compare' => '='
            ),
            array(
                'key'     => '_EventStartDate', // 終了したイベントを出さないために日付でフィルタ
                'value'   => date('Y-m-d H:i:s'),
                'compare' => '>=',
                'type'    => 'DATETIME'
            )
        ),
        'meta_key'       => '_EventStartDate',
        'orderby'        => 'meta_value',
        'order'          => 'ASC', // 今から近い順に表示
    );

    $query = new WP_Query($args);

    ob_start();
    
    // イベントがある場合
    if ($query->have_posts()) {
        echo '<div class="owl-pickup-events">';
        
        while ($query->have_posts()) {
            $query->the_post();
            
            // イベント情報取得
            $event_id    = get_the_ID();
            $event_title = get_the_title();
            $event_url   = get_permalink();
            
            // The Events Calendarの関数を使って成形された日付を取得
            $event_date  = tribe_get_start_date($event_id, false, 'Y年m月d日');
            
            // アイキャッチ画像（フライヤー）の取得
            if (has_post_thumbnail()) {
                // 'medium' はWPの標準サイズ, テーマなどに合わせて要調整
                $thumbnail = get_the_post_thumbnail($event_id, 'medium', array('class' => 'pickup-event-image', 'style' => 'max-width: 100%; height: auto;')); 
            } else {
                // 画像がない場合のプレースホルダー（必要に応じて）
                $thumbnail = '<div class="pickup-no-image" style="background:#eee; padding:20px; text-align:center;">No Image</div>';
            }
            
            // HTMLの出力組み立て
            ?>
            <div class="pickup-event-item" style="margin-bottom: 30px;">
                <a href="<?php echo esc_url($event_url); ?>" style="text-decoration: none; color: inherit;">
                    <div class="pickup-image-wrapper">
                        <?php echo $thumbnail; ?>
                    </div>
                    <div class="pickup-title-wrapper" style="margin-top: 10px; font-weight: bold;">
                        <?php echo esc_html($event_date); ?><br>
                        <?php echo esc_html($event_title); ?>
                    </div>
                </a>
            </div>
            <?php
        }
        
        echo '</div>';
    } else {
        echo '<p>現在、注目のPick Up Live!はありません。</p>';
    }

    wp_reset_postdata();

    return ob_get_clean();
}

/**
 * [owl_pickup_live limit="3"] でショートコードを登録
 */
add_shortcode('owl_pickup_live', 'owl_pickup_live_shortcode');
