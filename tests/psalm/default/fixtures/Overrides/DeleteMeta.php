<?php // The delete_*_meta() functions take any int as the ID

namespace Overrides\DeleteMeta;

function clear( int $id ): void {
	delete_comment_meta( $id, '_shop_cache' );
	delete_post_meta( $id, '_shop_cache' );
	delete_term_meta( $id, '_shop_cache' );
	delete_user_meta( get_current_user_id(), '_shop_cache' );
}
