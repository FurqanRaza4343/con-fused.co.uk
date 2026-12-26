<?php
/**
 * Accessible nav walker: link + separate toggle button for sub menus.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }

class CF_Walker_Nav extends Walker_Nav_Menu {
    public function start_lvl(&$output, $depth = 0, $args = null) {
        $output .= '<ul class="sub-menu">';
    }
    public function end_lvl(&$output, $depth = 0, $args = null) {
        $output .= '</ul>';
    }
    public function start_el(&$output, $data_object, $depth = 0, $args = null, $current_object_id = 0) {
        $item = $data_object;
        $cls = 'menu-item depth-' . (int) $depth;
        if ($this->has_children) { $cls .= ' has-children'; }
        if (!empty($item->current) || !empty($item->current_item_ancestor) || !empty($item->current_item_parent)) { $cls .= ' is-current'; }
        $output .= '<li class="' . esc_attr($cls) . '">';
        $output .= '<a href="' . esc_url($item->url) . '"' . (!empty($item->current) ? ' aria-current="page"' : '') . '>' . esc_html($item->title) . '</a>';
        if ($this->has_children) {
            $output .= '<button type="button" class="sub-toggle" aria-expanded="false" aria-label="' . esc_attr('Show ' . $item->title . ' links') . '">' . cf_icon('chevron') . '</button>';
        }
    }
    public function end_el(&$output, $data_object, $depth = 0, $args = null) {
        $output .= '</li>';
    }
}
