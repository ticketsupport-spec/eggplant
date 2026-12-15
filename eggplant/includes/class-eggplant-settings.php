<?php

/**
 * Settings helper – single place for reading/writing plugin options.
 *
 * @since 1.0.0
 * @package Eggplant
 */

class Eggplant_Settings {

  /**
   * Return all settings, merged with defaults so keys are always present.
   *
   * @return array<string,mixed>
   */
  public static function get_all(): array {
    $defaults = array(
      'portal_title'      => 'Event Center',
      'portal_title_font' => 'georgia',
      'home_title_size'        => 120,
      'hero_image_max_height'  => 0,
      'home_tagline'      => 'Live events & private bookings',
      'home_intro'        => 'Find your next night out, or make the space yours.',
      'bg_color'          => '#000000',
      'primary_color'     => '#e63946',
      'secondary_color'   => '#457b9d',
      'text_color'        => '#f1faee',
      'available_color'   => '#2a9d8f',
      'booked_color'      => '#e63946',
      'held_color'        => '#f4a261',
      'private_color'     => '#7b2cbf',
      'public_color'      => '#1d7ed8',
      'blocked_color'     => '#4a4a4a',
      'floor_1_name'      => 'Main Floor',
      'floor_2_name'      => 'Upper Floor',
      'header_image_url'  => '',
      'about_info'        => '',
      'custom_css'        => '',
      'front_page_info'   => '',
      'contact_email'     => get_option( 'admin_email' ),
      'show_booking_form' => 1,
      'staff_tasks_url'   => '',
      'staff_clock_url'   => '',
      'box_office_url'    => '',
      'ticket_scanner_url'=> '',
    );
    $saved = get_option( 'eggplant_settings', array() );
    return wp_parse_args( (array) $saved, $defaults );
  }

  /**
   * Fonts available for the portal name and homepage title.
   *
   * @return array<string,array{label:string,css:string}>
   */
  public static function portal_title_font_options(): array {
    return array(
      'georgia'  => array(
        'label' => __( 'Georgia (Serif)', 'eggplant' ),
        'css'   => "Georgia, 'Times New Roman', serif",
      ),
      'palatino' => array(
        'label' => __( 'Palatino (Serif)', 'eggplant' ),
        'css'   => "'Palatino Linotype', 'Book Antiqua', Palatino, serif",
      ),
      'arial'    => array(
        'label' => __( 'Arial (Sans Serif)', 'eggplant' ),
        'css'   => 'Arial, Helvetica, sans-serif',
      ),
      'system'   => array(
        'label' => __( 'System Sans Serif', 'eggplant' ),
        'css'   => 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
      ),
    );
  }

  /**
   * Return a single setting value.
   *
   * @param string $key
   * @param mixed  $default
   * @return mixed
   */
  public static function get( string $key, $default = null ) {
    $all = self::get_all();
    return isset( $all[ $key ] ) ? $all[ $key ] : $default;
  }

  /**
   * Update settings (merges supplied array over existing values).
   *
   * @param array<string,mixed> $data
   */
  public static function update( array $data ): void {
    $current = get_option( 'eggplant_settings', array() );
    update_option( 'eggplant_settings', array_merge( (array) $current, $data ) );
  }
}
