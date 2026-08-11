<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  System.socialmeta
 *
 * @copyright   Copyright (C) 2026 ORKA CS. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace OrkaCS\Plugin\System\SocialMeta\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Event\Application\BeforeCompileHeadEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\SubscriberInterface;

final class SocialMeta extends CMSPlugin implements SubscriberInterface
{
    protected $autoloadLanguage = true;

    public static function getSubscribedEvents(): array
    {
        return [
            'onBeforeCompileHead' => 'onBeforeCompileHead',
        ];
    }

    public function onBeforeCompileHead(BeforeCompileHeadEvent $event): void
    {
        $app = $this->getApplication();

        if (!$app->isClient('site')) {
            return;
        }

        $document = $event->getDocument();

        if (!$document instanceof HtmlDocument) {
            return;
        }

        $input = $app->getInput();

        if ($input->getCmd('option') !== 'com_content' || $input->getCmd('view') !== 'article') {
            return;
        }

        $articleId = $input->getInt('id');

        if ($articleId <= 0) {
            return;
        }

        $article = $this->loadArticle($articleId);

        if (!$article) {
            return;
        }

        $title       = trim((string) $article->title);
        $description = $this->resolveDescription($article);
        $image       = $this->resolveImage((string) $article->images);
        $url         = Uri::current();
        $siteName    = trim((string) $app->get('sitename', ''));
        $locale      = $this->toOpenGraphLocale((string) $article->language);

        if ((int) $this->params->get('enable_open_graph', 1) === 1) {
            $this->addPropertyMeta($document, 'og:type', 'article');
            $this->addPropertyMeta($document, 'og:title', $title);
            $this->addPropertyMeta($document, 'og:url', $url);

            if ($siteName !== '') {
                $this->addPropertyMeta($document, 'og:site_name', $siteName);
            }

            if ($description !== '') {
                $this->addPropertyMeta($document, 'og:description', $description);
            }

            if ($image !== '') {
                $this->addPropertyMeta($document, 'og:image', $image);
            }

            if ($locale !== '') {
                $this->addPropertyMeta($document, 'og:locale', $locale);
            }
        }

        if ((int) $this->params->get('enable_x', 1) === 1) {
            $this->addNameMeta($document, 'twitter:card', $image !== '' ? 'summary_large_image' : 'summary');
            $this->addNameMeta($document, 'twitter:title', $title);

            if ($description !== '') {
                $this->addNameMeta($document, 'twitter:description', $description);
            }

            if ($image !== '') {
                $this->addNameMeta($document, 'twitter:image', $image);
            }
        }
    }

    private function loadArticle(int $articleId): ?object
    {
        /** @var DatabaseInterface $db */
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('id'),
                $db->quoteName('title'),
                $db->quoteName('introtext'),
                $db->quoteName('fulltext'),
                $db->quoteName('metadesc'),
                $db->quoteName('images'),
                $db->quoteName('language'),
            ])
            ->from($db->quoteName('#__content'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $articleId, \Joomla\Database\ParameterType::INTEGER);

        $db->setQuery($query);

        return $db->loadObject() ?: null;
    }

    private function resolveDescription(object $article): string
    {
        $description = trim((string) $article->metadesc);

        if ($description === '') {
            $text = (string) $article->introtext;

            if (trim(strip_tags($text)) === '') {
                $text = (string) $article->fulltext;
            }

            $description = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $description = preg_replace('/\s+/u', ' ', $description) ?? '';
            $description = trim($description);
        }

        $maxLength = max(80, min(300, (int) $this->params->get('description_length', 200)));

        if (mb_strlen($description) > $maxLength) {
            $description = rtrim(mb_substr($description, 0, $maxLength - 1));
            $description = preg_replace('/\s+\S*$/u', '', $description) ?: $description;
            $description .= '…';
        }

        return $description;
    }

    private function resolveImage(string $imagesJson): string
    {
        $images = json_decode($imagesJson, true);
        $path   = '';

        if (is_array($images)) {
            $path = trim((string) ($images['image_intro'] ?? ''));

            if ($path === '') {
                $path = trim((string) ($images['image_fulltext'] ?? ''));
            }
        }

        if ($path === '') {
            $path = trim((string) $this->params->get('fallback_image', ''));
        }

        if ($path === '') {
            return '';
        }

        // Joomla media fields may append a fragment containing image dimensions.
        $path = preg_replace('/#joomlaImage.*$/', '', $path) ?? $path;

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return rtrim(Uri::root(), '/') . '/' . ltrim($path, '/');
    }

    private function toOpenGraphLocale(string $language): string
    {
        if ($language === '' || $language === '*') {
            $language = (string) $this->getApplication()->getLanguage()->getTag();
        }

        return str_replace('-', '_', $language);
    }

    private function addPropertyMeta(HtmlDocument $document, string $property, string $content): void
    {
        if ($content === '') {
            return;
        }

        $document->addCustomTag(
            '<meta property="' . htmlspecialchars($property, ENT_QUOTES, 'UTF-8') . '" content="'
            . htmlspecialchars($content, ENT_QUOTES, 'UTF-8') . '">'
        );
    }

    private function addNameMeta(HtmlDocument $document, string $name, string $content): void
    {
        if ($content === '') {
            return;
        }

        $document->addCustomTag(
            '<meta name="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '" content="'
            . htmlspecialchars($content, ENT_QUOTES, 'UTF-8') . '">'
        );
    }
}
