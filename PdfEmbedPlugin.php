<?php
/**
 * @package PdfEmbed
 * @copyright Copyright 2014, John Flatness
 * @license http://www.gnu.org/licenses/gpl-3.0.txt GPLv3 or any later version
 */

class PdfEmbedPlugin extends Omeka_Plugin_AbstractPlugin
{
    const OPTION_NAME = 'pdf_embed_settings';

    private static $types = array('application/pdf', 'application/x-pdf');
    private static $exts = array('pdf');
    private static $defaultSettings = array(
        'height' => 500,
        'pdf_embed_type' => 'object',
        'color_scheme' => 'auto',
        'zoom' => 'auto',
    );
    private static $settings = array();

    protected $_hooks = array('initialize',
        'config', 'config_form', 'install', 'uninstall'
    );

    public function hookInstall()
    {
        self::_setSettings(self::$defaultSettings);
    }

    public function hookUninstall()
    {
        delete_option(self::OPTION_NAME);
    }

    public function hookInitialize()
    {
        add_translation_source(dirname(__FILE__) . '/languages');

        add_file_display_callback(
            array(
                'mimeTypes' => self::$types,
                'fileExtensions' => self::$exts
            ),
            'PdfEmbedPlugin::embedPdf',
            self::_getSettings()
        );
    }

    public function hookConfigForm()
    {
        $settings = self::_getSettings();
        include 'config-form.php';
    }

    public function hookConfig()
    {
        $settings['height'] = (int) $_POST['height'];
        $settings['pdf_embed_type'] = $_POST['pdf_embed_type'];
        $settings['color_scheme'] = $_POST['color_scheme'];
        $settings['zoom'] = $_POST['zoom'];

        self::_setSettings($settings);
    }

    public static function embedPdf($file, $options)
    {
        switch ($options['pdf_embed_type']) {
            case 'pdf_js':
                return self::embedPdfJs($file, $options);
            case 'object':
            default:
                return self::embedPdfObject($file, $options);
        }
    }

    public static function embedPdfObject($file, $options)
    {
        $pdfPath = $file->getWebPath('original') . self::getFragment($options);
        $attrs['data'] = $pdfPath;
        $attrs['type'] = 'application/pdf';
        $attrs['style'] = self::getStyle($options);
        $attrs['title'] = $file->getAltText() ?: $file->getProperty('display_title');
        $attrString = tag_attributes($attrs);
        $fallback = '<a href="' . html_escape($pdfPath) . '">' . metadata($file, 'display_title') . '</a>';

        return "<object {$attrString}>{$fallback}</object>";
    }

    public static function embedPdfJs($file, $options)
    {
        $pdfJsViewer = web_path_to('pdf-embed-js/web/viewer.html');
        $attrs['src'] = $pdfJsViewer
            . '?file=' . rawurlencode($file->getWebPath('original'))
            . self::getFragment($options);
        $attrs['style'] = self::getStyle($options);
        $attrs['title'] = $file->getAltText() ?: $file->getProperty('display_title');
        $attrString = tag_attributes($attrs);

        return "<iframe {$attrString}></iframe>";
    }

    public static function getStyle($options)
    {
        $height = (int) $options['height'];
        $style = "width: 100%; height: {$height}px; border: 1px solid black";
        if (in_array($options['color_scheme'], ['light', 'dark'])) {
            $style .= "; color-scheme: {$options['color_scheme']}";
        }
        return $style;
    }

    public static function getFragment($options)
    {
        if (in_array($options['zoom'], ['Fit', 'FitV', 'FitH'])) {
            return "#view={$options['zoom']}&zoom={$options['zoom']}";
        }
        return '';
    }

    public static function _getSettings()
    {
        if (!self::$settings) {
            $settings = json_decode(get_option(self::OPTION_NAME), true);
            self::$settings = $settings ? $settings + self::$defaultSettings : self::$defaultSettings;
        }
        return self::$settings;
    }

    public static function _setSettings($settings)
    {
        set_option(self::OPTION_NAME, json_encode($settings));
    }
}
