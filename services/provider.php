<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  System.socialmeta
 *
 * @copyright   Copyright (C) 2026 ORKA CS. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;
use OrkaCS\Plugin\System\SocialMeta\Extension\SocialMeta;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            static function (Container $container) {
                $plugin = new SocialMeta(
                    $container->get(DispatcherInterface::class),
                    (array) PluginHelper::getPlugin('system', 'socialmeta')
                );

                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            }
        );
    }
};
