<?php

namespace Xpressengine\Seo\Importers;

/** Schema.org metadata without changing the legacy importer contract. */
class StructuredDataImporter extends AbstractImporter
{
    public function exec(array $data)
    {
        $siteName = (string) ($data['siteName'] ?? '');
        $document = [
            '@context' => 'https://schema.org',
            '@type' => ($data['type'] ?? null) === 'article' ? 'Article' : 'WebPage',
            'inLanguage' => app()->getLocale(),
            'name' => (string) ($data['pageTitle'] ?? $data['title'] ?? $siteName),
            'description' => $data['description'] ?? null,
            'url' => $data['url'] ?? $this->request->url(),
            'isPartOf' => [
                '@type' => 'WebSite',
                'name' => $siteName,
                'url' => static::$urlGenerator->to(''),
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => config('app.name', $siteName),
                'url' => config('app.url', static::$urlGenerator->to('')),
            ],
        ];
        $json = json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $this->frontend->html('structured-data')
            ->content('<script type="application/ld+json">'.$json.'</script>')
            ->appendTo('head')->load();
    }
}
