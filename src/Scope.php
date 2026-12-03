<?php

declare(strict_types=1);

namespace TwitterViewer;

/**
 * What to read from a post link. Profile links always return recent posts.
 */
enum Scope: string
{
    /** The author's connected posts (server default). */
    case Thread = 'thread';

    /** Only the linked post. */
    case Post = 'post';

    /** The thread plus the first page of replies. */
    case Conversation = 'conversation';
}
