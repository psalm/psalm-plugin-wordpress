<?php // WP_Comment_Query::$comments is read directly

namespace WpQuery\Comments;

function read( \WP_Comment_Query $query ): int {
	foreach ( $query->comments as $comment ) {
		echo $comment instanceof \WP_Comment ? $comment->comment_content : $comment;
	}
	return count( $query->comments );
}

// the values can be IDs
function show( \WP_Comment_Query $query ): void {
	foreach ( $query->comments as $comment ) {
		echo $comment->comment_content; // error: PossiblyInvalidPropertyFetch
	}
}
