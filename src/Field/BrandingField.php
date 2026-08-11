<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  System.socialmeta
 *
 * @copyright   Copyright (C) 2026 ORKA CS. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace OrkaCS\Plugin\System\SocialMeta\Field;

defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

final class BrandingField extends FormField
{
    protected $type = 'Branding';

    protected function getInput(): string
    {
        $logo = rtrim(Uri::root(true), '/') . '/media/plg_system_socialmeta/images/orka-logo.png';
        $url  = 'https://orkacs.com';

        return '<div class="card mb-4" style="max-width:680px">'
            . '<div class="card-body d-flex flex-column flex-md-row align-items-md-center gap-4">'
            . '<div style="flex:0 0 auto">'
            . '<img src="' . htmlspecialchars($logo, ENT_QUOTES, 'UTF-8') . '" alt="ORKA CS" width="255" height="80" style="max-width:220px;height:auto">'
            . '</div>'
            . '<div>'
            . '<h3 class="h5 mb-2">' . Text::_('PLG_SYSTEM_SOCIALMETA_BRANDING_TITLE') . '</h3>'
            . '<p class="mb-2">' . Text::_('PLG_SYSTEM_SOCIALMETA_BRANDING_DESCRIPTION') . '</p>'
            . '<a href="' . $url . '" target="_blank" rel="noopener noreferrer">'
            . Text::_('PLG_SYSTEM_SOCIALMETA_BRANDING_LINK')
            . '</a>'
            . '</div>'
            . '</div>'
            . '</div>';
    }
}
