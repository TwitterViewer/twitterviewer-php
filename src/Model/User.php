<?php

declare(strict_types=1);

namespace TwitterViewer\Model;

/**
 * The full profile of an X account.
 */
final class User extends UserLite
{
    /**
     * @param list<string> $pinnedTweetIds
     */
    public function __construct(
        string $id,
        string $handle,
        string $name,
        ?string $avatarUrl,
        bool $verified,
        ?string $verifiedType,
        bool $protected,
        public readonly ?string $bannerUrl,
        public readonly string $bio,
        public readonly ?string $location,
        public readonly ?string $website,
        public readonly ?int $followers,
        public readonly ?int $following,
        public readonly ?int $postsCount,
        public readonly ?int $likesCount,
        public readonly ?int $mediaCount,
        public readonly ?\DateTimeImmutable $createdAt,
        public readonly array $pinnedTweetIds,
    ) {
        parent::__construct($id, $handle, $name, $avatarUrl, $verified, $verifiedType, $protected);
    }

    /** @internal */
    public static function fromReader(Reader $r): self
    {
        return new self(
            id: $r->string('id'),
            handle: $r->string('handle'),
            name: $r->string('name'),
            avatarUrl: $r->nullableString('avatarUrl'),
            verified: $r->bool('verified'),
            verifiedType: $r->nullableString('verifiedType'),
            protected: $r->bool('protected'),
            bannerUrl: $r->nullableString('bannerUrl'),
            bio: $r->string('bio'),
            location: $r->nullableString('location'),
            website: $r->nullableString('website'),
            followers: $r->nullableInt('followers'),
            following: $r->nullableInt('following'),
            postsCount: $r->nullableInt('postsCount'),
            likesCount: $r->nullableInt('likesCount'),
            mediaCount: $r->nullableInt('mediaCount'),
            createdAt: $r->nullableTime('createdAt'),
            pinnedTweetIds: $r->strings('pinnedTweetIds'),
        );
    }
}
