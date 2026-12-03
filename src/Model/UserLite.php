<?php

declare(strict_types=1);

namespace TwitterViewer\Model;

/**
 * The short form of an X account.
 */
class UserLite
{
    /**
     * @param string      $handle       Username without @.
     * @param string|null $verifiedType blue, business, government or null.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $handle,
        public readonly string $name,
        public readonly ?string $avatarUrl,
        public readonly bool $verified,
        public readonly ?string $verifiedType,
        public readonly bool $protected,
    ) {
    }

    /**
     * Returns a User when the object carries the full profile.
     *
     * @internal
     */
    public static function fromReader(Reader $r): self
    {
        if ($r->has('followers') && $r->has('bio')) {
            return User::fromReader($r);
        }

        return new self(
            id: $r->string('id'),
            handle: $r->string('handle'),
            name: $r->string('name'),
            avatarUrl: $r->nullableString('avatarUrl'),
            verified: $r->bool('verified'),
            verifiedType: $r->nullableString('verifiedType'),
            protected: $r->bool('protected'),
        );
    }
}
