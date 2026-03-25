<?php

namespace App\Traits;

use App\Models\{
    ForumNormalPost,
    ForumOfflineEventPost,
    ForumOnlineEventPost,
    Poll,
    Services,
    Welcome,
    Kudo,
    Certificate,
    NewPosition,
    Education,
    WorkAnniversary
};

trait PostTypeResolver
{
    public function getOriginalPost($type, $id)
    {
        switch ($type) {
            case 'forum_normal_post':
                return ForumNormalPost::find($id);
            case 'forum_offline_event_post':
                return ForumOfflineEventPost::find($id);
            case 'forum_online_event_post':
                return ForumOnlineEventPost::find($id);
            case 'forum_poll_post':
            case 'polls':
                return Poll::find($id);
            case 'services':
                return Services::find($id);
            case 'welcomes':
                return Welcome::find($id);
            case 'kudos':
                return Kudo::find($id);
            case 'certificates':
                return Certificate::find($id);
            case 'new_positions':
                return NewPosition::find($id);
            case 'education':
                return Education::find($id);
            case 'workaniversary':
                return WorkAnniversary::find($id);
            default:
                return null;
        }
    }
}
