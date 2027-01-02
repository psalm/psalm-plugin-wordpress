<?php // a call of a method that is newer than the minimum version is reported

namespace MinimumVersion\Methods;

function check(\WP_Error $error, \wpdb $wpdb): void
{
    if ($error->has_errors()) { // error: RequiresNewerWordPress "The method WP_Error::has_errors() needs WordPress 5.1, but the minimum version in "
        $error->add('price', 'The price is missing');
    }

    $wpdb->quote_identifier('price'); // error: RequiresNewerWordPress "The method wpdb::quote_identifier() needs WordPress 6.2"
    \WP_Post_Type::reset_default_labels(); // error: RequiresNewerWordPress "The method WP_Post_Type::reset_default_labels() needs WordPress 6.0"
}

final class ProductsTable extends \WP_List_Table
{
    #[\Override]
    public function prepare_items(): void
    {
        $this->get_views_links([]); // error: RequiresNewerWordPress "The method WP_List_Table::get_views_links() needs WordPress 6.1"
    }
}

final class OrdersTable extends \WP_List_Table
{
    #[\Override]
    public function prepare_items(): void
    {
        $this->get_views_links([]);
    }

    #[\Override]
    protected function get_views_links($link_data = [])
    {
        return [];
    }
}
