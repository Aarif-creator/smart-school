<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Theme extends CI_Controller
{
    public function css()
    {
        header("Content-Type: text/css");

        $theme_setting = $this->customlib->getCurrentThemeSetting();

        $theme_color = !empty($theme_setting['theme_color']) ? trim($theme_setting['theme_color']) : '#7367f0';
        $theme_font_color = !empty($theme_setting['theme_font_color']) ? trim($theme_setting['theme_font_color']) : '#ffffff';

        // Ensure valid hex colors
        if (!preg_match('/^#[0-9a-fA-F]{3,8}$/', $theme_color)) {
            $theme_color = '#7367f0';
        }
        if (!preg_match('/^#[0-9a-fA-F]{3,8}$/', $theme_font_color)) {
            $theme_font_color = '#ffffff';
        }

        // Compute relative luminance to prevent white-on-white hover text when theme_color is light/white
        $luminance = $this->get_hex_luminance($theme_color);
        if ($luminance > 0.55) {
            $hover_color    = '#3c8dbc';
            $contrast_color = '#1f2937';
        } else {
            $hover_color    = $theme_color;
            $contrast_color = ($this->get_hex_luminance($theme_font_color) > 0.55) ? '#ffffff' : $theme_font_color;
        }

        echo "
            :root {
                --bs-primary: {$theme_color};
                --bs-btn-border-color: {$theme_color};
                --bs-primary-hover: {$hover_color};
                --bs-hover-color: {$hover_color};
                --bs-alert-bg: {$theme_color};
                --custom-hover-theme: {$hover_color};
                --bs-primary-contrast: {$contrast_color};
            }
            body .btn-default:hover,
            body .btn-default:active,
            body .btn-default.hover {
                color: var(--bs-primary-contrast) !important;
            }
        ";
    }

    /**
     * Calculate relative luminance (0 = black, 1 = white) for a 3 or 6 digit hex color.
     *
     * @param string $hex
     * @return float
     */
    protected function get_hex_luminance($hex)
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (strlen($hex) < 6) {
            return 0.0;
        }
        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;
        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
