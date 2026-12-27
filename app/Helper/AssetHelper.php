<?php

namespace Kanboard\Helper;

use Kanboard\Core\Base;

/**
 * Asset Helper
 *
 * @package helper
 * @author  Frederic Guillot
 */
class AssetHelper extends Base
{
    /**
     * Add a Javascript asset
     *
     * @param  string $filename Filename
     * @param  bool   $async
     * @return string
     */
    public function js($filename, $async = false)
    {
        return '<script '.($async ? 'async' : '').' defer type="text/javascript" src="'.$this->getEscapedUrl($filename).'"></script>';
    }

    /**
     * Add a stylesheet asset
     *
     * @param  string   $filename   Filename
     * @param  boolean  $is_file    Add file timestamp
     * @param  string   $media      Media
     * @return string
     */
    public function css($filename, $is_file = true, $media = 'screen')
    {
        return '<link rel="stylesheet" href="'.$this->getEscapedUrl($filename, $is_file).'" media="'.$media.'">';
    }

    private function getEscapedUrl(string $filename, bool $isFile = true): string
    {
        $url = $this->helper->url->dir().$filename;
        if ($isFile) {
            $url .= '?'.filemtime(dirname(__DIR__, 2).'/'.$filename);
        }

        return htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Get custom css
     *
     * @access public
     * @return string
     */
    public function customCss()
    {
        $css = $this->configModel->get('application_stylesheet');

        if ($css) {
            // Only "</style" followed by one of these characters closes the element, and "\/" is a CSS escape for "/"
            // https://html.spec.whatwg.org/multipage/syntax.html#cdata-rcdata-restrictions
            return '<style>'.preg_replace('~</(?=style[\t\n\f\r />])~i', '<\/', $css).'</style>';
        }

        return '';
    }

    /**
     * Get CSS for task colors
     *
     * @access public
     * @return string
     */
    public function colorCss()
    {
        return '<style>'.$this->colorModel->getCss().'</style>';
    }
}
