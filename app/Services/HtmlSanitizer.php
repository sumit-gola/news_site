<?php

namespace App\Services;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Thin wrapper around HTMLPurifier for sanitising rich-text editor output
 * before it is persisted to the database.
 *
 * Usage:
 *   use App\Services\HtmlSanitizer;
 *   $clean = HtmlSanitizer::clean($request->input('content'));
 */
class HtmlSanitizer
{
    private static ?HTMLPurifier $instance = null;

    /**
     * Sanitise an HTML string and return safe HTML.
     */
    public static function clean(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        return static::purifier()->purify($html);
    }

    private static function purifier(): HTMLPurifier
    {
        if (static::$instance === null) {
            $config = HTMLPurifier_Config::createDefault();

            // Continue sanitizing when the definition cache is unavailable.
            $cacheDir = storage_path('app/htmlpurifier');
            if (!is_dir($cacheDir) && !@mkdir($cacheDir, 0755, true) && !is_dir($cacheDir)) {
                $config->set('Cache.DefinitionImpl', null);
            } else {
                $config->set('Cache.SerializerPath', $cacheDir);
                foreach (['CSS', 'HTML', 'URI'] as $definition) {
                    $directory = $cacheDir . DIRECTORY_SEPARATOR . $definition;
                    if (!is_writable(is_dir($directory) ? $directory : $cacheDir)) {
                        $config->set('Cache.DefinitionImpl', null);
                        break;
                    }
                }
            }

            // Register custom HTML5 elements not bundled in default definitions.
            $config->set('HTML.DefinitionID', 'newsportal-html5');
            $config->set('HTML.DefinitionRev', 3);

            // Allow a rich subset suitable for a news article editor
            $config->set('HTML.Allowed',
                'p,br,strong,b,em,i,u,s,del,ins,' .
                'h1,h2,h3,h4,h5,h6,' .
                'ul,ol,li,' .
                'blockquote,pre,code,' .
                'a[href|title|target|rel],' .
                'img[src|alt|title|width|height|style],' .
                'table[style],caption,thead,tbody,tfoot,tr,colgroup,col[style],th[scope|colspan|rowspan|style],td[colspan|rowspan|style],' .
                'figure[class|style],figcaption,' .
                'div[class],span[class]'
            );
            $config->set('CSS.AllowedProperties', [
                'background-color', 'border', 'border-color', 'border-style', 'border-width',
                'border-top', 'border-right', 'border-bottom', 'border-left',
                'float', 'height', 'width', 'padding', 'text-align', 'vertical-align',
            ]);

            // Force rel="noopener noreferrer" on external links
            $config->set('HTML.TargetBlank', true);
            $config->set('HTML.TargetNoreferrer', true);

            $config->getCSSDefinition()->info['aspect-ratio'] = new ImageAspectRatio();

            if ($def = $config->maybeGetRawHTMLDefinition()) {
                $def->addElement('figure', 'Block', 'Flow', 'Common');
                $def->addElement('figcaption', 'Block', 'Flow', 'Common');
            }

            static::$instance = new HTMLPurifier($config);
        }

        return static::$instance;
    }
}
