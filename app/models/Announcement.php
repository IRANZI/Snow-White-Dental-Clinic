<?php

class Announcement
{
    /** Email one published announcement to the current subscriber list. */
    public static function emailSubscribers(int $postId): array
    {
        $post = DB::one('SELECT * FROM tbl_posts WHERE post_id = ?', [$postId]);
        if (!$post || !(int) $post['is_published']) {
            return ['eligible' => false, 'sent' => 0, 'total' => 0];
        }

        $publishAt = $post['published_at'] ?: $post['created_at'];
        if (strtotime($publishAt) > time()) {
            return ['eligible' => false, 'sent' => 0, 'total' => 0];
        }

        $subscribers = DB::all("SELECT email, token FROM tbl_subscribers WHERE status = 'active'");
        set_time_limit(0);
        $sent = 0;
        foreach ($subscribers as $subscriber) {
            $sent += Notifier::mail(
                $subscriber['email'],
                $post['title'],
                $post['body'],
                ['Read on our website', Notifier::absolute('news/' . $post['post_id'])],
                Notifier::absolute('unsubscribe/' . $subscriber['token'])
            ) ? 1 : 0;
        }

        DB::update('tbl_posts', [
            'emailed_at' => date('Y-m-d H:i:s'),
            'emailed_count' => $sent,
        ], 'post_id = ?', [$postId]);
        Audit::log('post_emailed', 'post', $postId, "$sent of " . count($subscribers));

        return ['eligible' => true, 'sent' => $sent, 'total' => count($subscribers)];
    }

    /** Send notifications for scheduled posts that have become public. */
    public static function emailDuePublications(): int
    {
        $now = date('Y-m-d H:i:s');
        $due = DB::all(
            "SELECT post_id FROM tbl_posts
             WHERE is_published = 1 AND emailed_at IS NULL
               AND COALESCE(published_at, created_at) <= ?
             ORDER BY published_at, post_id",
            [$now]
        );
        foreach ($due as $post) {
            self::emailSubscribers((int) $post['post_id']);
        }
        return count($due);
    }
}
