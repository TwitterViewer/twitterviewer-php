<?php

declare(strict_types=1);

namespace TwitterViewer\Tests;

final class Fixtures
{
    /** @return array<string, mixed> */
    public static function userLite(): array
    {
        return [
            'id' => '11348282', 'handle' => 'NASA', 'name' => 'NASA', 'avatarUrl' => null,
            'verified' => true, 'verifiedType' => 'government', 'protected' => false,
        ];
    }

    /** @return array<string, mixed> */
    public static function user(): array
    {
        return self::userLite() + [
            'bannerUrl' => null, 'bio' => 'Exploring', 'location' => 'Earth', 'website' => 'https://nasa.gov',
            'followers' => 90000000, 'following' => 100, 'postsCount' => 70000, 'likesCount' => null,
            'mediaCount' => 25000, 'createdAt' => '2007-12-19T20:20:32.000Z', 'pinnedTweetIds' => ['1'],
        ];
    }

    /** @return array<string, mixed> */
    public static function tweet(bool $quoting = true): array
    {
        return [
            'id' => '20', 'url' => 'https://x.com/NASA/status/20', 'author' => self::userLite(), 'text' => 'Hello',
            'lang' => 'en', 'createdAt' => '2026-11-30T10:00:00.000Z', 'replyCount' => 1, 'repostCount' => 2,
            'likeCount' => 3, 'quoteCount' => 0, 'bookmarkCount' => null, 'viewCount' => 100,
            'media' => [[
                'id' => 'm1', 'kind' => 'video', 'url' => 'https://pbs.twimg.com/c.jpg', 'width' => 1280,
                'height' => 720, 'altText' => null, 'durationMs' => 1500,
                'variants' => [[
                    'url' => 'https://video.twimg.com/v.mp4', 'contentType' => 'video/mp4', 'bitrate' => 832000,
                    'width' => 640, 'height' => 360,
                ]],
            ]],
            'quoted' => $quoting ? self::tweet(false) : null,
            'repostedBy' => null, 'inReplyTo' => ['tweetId' => '19', 'handle' => 'NASA'], 'conversationId' => '19',
            'pinned' => false,
            'article' => ['id' => 'a1', 'title' => 'T', 'markdown' => '# T', 'coverUrl' => null, 'url' => 'https://x.com/a'],
            'poll' => [
                'options' => [['label' => 'Yes', 'votes' => 5]], 'totalVotes' => 5,
                'endsAt' => '2026-12-02T00:00:00Z', 'ended' => false,
            ],
            'card' => [
                'url' => 'https://example.com', 'title' => 'Example', 'description' => null, 'domain' => 'example.com',
                'imageUrl' => null,
            ],
            'someFutureField' => true,
        ];
    }

    /** @return array<string, mixed> */
    public static function convertResult(): array
    {
        return [
            'kind' => 'thread', 'title' => 'Hello', 'sourceUrl' => 'https://x.com/NASA/status/20',
            'author' => self::user(), 'markdown' => '# Hello', 'text' => 'Hello', 'posts' => [self::tweet()],
            'replies' => [], 'postsReturned' => 2, 'wordCount' => 1, 'credits' => ['charged' => 2, 'remaining' => 48],
        ];
    }

    /** @return array<string, mixed> */
    public static function repliesResult(): array
    {
        return [
            'sourceUrl' => 'https://x.com/NASA/status/20', 'replies' => [self::tweet(false)], 'postsReturned' => 1,
            'credits' => ['charged' => 1, 'remaining' => 45],
        ];
    }

    /** @return array<string, mixed> */
    public static function creditBalance(): array
    {
        return [
            'total' => 3045, 'unlimited' => false,
            'plan' => ['remaining' => 3000, 'granted' => 3000, 'expiresAt' => '2027-01-01T00:00:00Z'],
            'purchased' => ['remaining' => 45],
        ];
    }
}
