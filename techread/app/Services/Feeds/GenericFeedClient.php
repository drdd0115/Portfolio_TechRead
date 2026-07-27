<?php

namespace App\Services\Feeds;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SimpleXMLElement;

/**
 * RSS / Atom feedを汎用的に取得し、ArticleFeedItemへ変換するClient。
 *
 * 取得元ごとの差分を設定値に寄せ、複数のfeedを同じ処理で扱う。
 */
class GenericFeedClient implements ArticleFeedClient
{
    /**
     * @param  array<int, FeedSource>  $sources
     */
    public function __construct(
        private array $sources,
    ) {}

    /**
     * @return array<int, ArticleFeedItem>
     */
    public function fetch(): array
    {
        $items = [];

        foreach ($this->sources as $source) {
            // feed URLが未設定の取得元は、環境ごとの差分を許容してスキップする
            if ($source->feedUrl === '') {
                continue;
            }

            try {
                $xml = Http::timeout(10)
                    ->get($source->feedUrl)
                    ->throw()
                    ->body();

                $feed = simplexml_load_string($xml);

                // XMLとして解釈できないレスポンスは保存対象にしない
                if (! $feed instanceof SimpleXMLElement) {
                    continue;
                }

                $items = [
                    ...$items,
                    ...$this->parse($feed, $source),
                ];
            } catch (\Throwable $e) {
                // 1つのfeed取得失敗で全体の更新を止めないよう、警告ログに留める
                Log::warning('Feed fetch failed', [
                    'source' => $source->name,
                    'feed_url' => $source->feedUrl,
                    'message' => $e->getMessage(),
                ]);

                continue;
            }
        }

        return $items;
    }

    /**
     * feed形式を判別して記事へ変換する。
     *
     * @return array<int, ArticleFeedItem>
     */
    private function parse(SimpleXMLElement $feed, FeedSource $source): array
    {
        // RSSとAtomはXML構造が異なるため、代表的な要素の有無で判定する
        if (isset($feed->channel->item)) {
            return $this->parseRss($feed, $source);
        }

        if (isset($feed->entry)) {
            return $this->parseAtom($feed, $source);
        }

        return [];
    }

    /**
     * RSS形式の記事を変換する。
     *
     * @return array<int, ArticleFeedItem>
     */
    private function parseRss(SimpleXMLElement $feed, FeedSource $source): array
    {
        $items = [];

        foreach ($feed->channel->item as $rssItem) {
            $item = new ArticleFeedItem(
                title: trim((string) $rssItem->title),
                summary: $this->summary((string) ($rssItem->description ?? '')),
                url: trim((string) $rssItem->link),
                publishedAt: $this->parseDate((string) ($rssItem->pubDate ?? '')),
                sourceName: $source->name,
                sourceBaseUrl: $source->baseUrl,
                categories: $source->defaultCategories,
            );

            if ($item->title === '' || $item->url === '') {
                continue;
            }

            $items[] = $item;
        }

        return $items;
    }

    /**
     * Atom形式の記事を変換する。
     *
     * @return array<int, ArticleFeedItem>
     */
    private function parseAtom(SimpleXMLElement $feed, FeedSource $source): array
    {
        $items = [];

        foreach ($feed->entry as $entry) {
            $item = new ArticleFeedItem(
                title: trim((string) $entry->title),
                summary: $this->summary((string) ($entry->summary ?? $entry->content ?? '')),
                url: $this->atomLink($entry),
                publishedAt: $this->parseDate((string) ($entry->published ?? $entry->updated ?? '')),
                sourceName: $source->name,
                sourceBaseUrl: $source->baseUrl,
                categories: $source->defaultCategories,
            );

            if ($item->title === '' || $item->url === '') {
                continue;
            }

            $items[] = $item;
        }

        return $items;
    }

    private function atomLink(SimpleXMLElement $entry): string
    {
        // AtomではURLが属性に入るため、通常表示用のalternate linkを優先する
        foreach ($entry->link as $link) {
            $attributes = $link->attributes();

            if ((string) ($attributes['rel'] ?? 'alternate') === 'alternate') {
                return trim((string) $attributes['href']);
            }
        }

        return '';
    }

    private function summary(string $value): ?string
    {
        // feed本文にはHTMLが含まれることがあるため、一覧表示向けにテキストだけへ整える
        $text = trim(strip_tags($value));

        if ($text === '') {
            return null;
        }

        return mb_strimwidth($text, 0, 200, '...');
    }

    private function parseDate(string $value): ?CarbonImmutable
    {
        if (trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
