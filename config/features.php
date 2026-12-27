<?php

return [
    'news_comment' => filter_var(env('NEWS_COMMENT_ENABLED', true), FILTER_VALIDATE_BOOL),
    'contact_message' => filter_var(env('CONTACT_MESSAGE_ENABLED', true), FILTER_VALIDATE_BOOL),
];
