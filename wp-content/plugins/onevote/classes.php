<?php
/**
 * OneVote_Election_Table class that will display our custom table
 * records in nice table
 */
class OneVote_Election_Table extends WP_List_Table
{
    /**
     * [REQUIRED] You must declare constructor and give some basic params
     */
    function __construct()
    {
        global $status, $page;

        parent::__construct(array(
            'singular' => 'person',
            'plural' => 'persons',
        ));
    }

    /**
     * [REQUIRED] this is a default column renderer
     *
     * @param $item - row (key, value array)
     * @param $column_name - string (key)
     * @return HTML
     */
    function column_default($item, $column_name)
    {
        return $item[$column_name];
    }

    /**
     * [OPTIONAL] this is example, how to render specific column
     *
     * method name must be like this: "column_[column_name]"
     *
     * @param $item - row (key, value array)
     * @return HTML
     */
    function column_age($item)
    {
        return '<em>' . $item['age'] . '</em>';
    }

    /**
     * [OPTIONAL] this is example, how to render column with actions,
     * when you hover row "Edit | Delete" links showed
     *
     * @param $item - row (key, value array)
     * @return HTML
     */
    function column_name($item)
    {
        // links going to /admin.php?page=[your_plugin_page][&other_params]
        // notice how we used $_REQUEST['page'], so action will be done on curren page
        // also notice how we use $this->_args['singular'] so in this example it will
        // be something like &person=2
        $actions = array(
            'edit' => sprintf('<a href="?page=persons_form&id=%s">%s</a>', $item['id'], __('Edit', 'cltd_example')),
            'delete' => sprintf('<a href="?page=%s&action=delete&id=%s">%s</a>', $_REQUEST['page'], $item['id'], __('Delete', 'cltd_example')),
        );

        return sprintf('%s %s',
            $item['name'],
            $this->row_actions($actions)
        );
    }

    /**
     * [REQUIRED] this is how checkbox column renders
     *
     * @param $item - row (key, value array)
     * @return HTML
     */
    function column_cb($item)
    {
        return sprintf(
            '<input type="checkbox" name="id[]" value="%s" />',
            $item['id']
        );
    }

    /**
     * [REQUIRED] This method return columns to display in table
     * you can skip columns that you do not want to show
     * like content, or description
     *
     * @return array
     */
    function get_columns()
    {
        $columns = array(
            'election_name'     => 'Election Name',
            'nomination_open'   => 'Nominee Open',
            'nomination_close'  => 'Nominee Close',
            'voting_start'      => 'Voting Open',
            'voting_end'        => 'Voting Close',
            'is_active'         => 'Active',
            'action'            => 'Action',
        );
        return $columns;
    }

    function get_ballot_columns()
    {
        $columns = array(
            // 'election_id'       => 'Election Id',
            'ballot_title'      => 'Ballot Title',
            'ballot_type'       => 'Type',
            'allow_nominations' => 'Nomination Allowed',
            'nominations_type'  => 'Nomination Members?',
            'action'            => 'Action',
        );
        return $columns;
    }

    function get_nominees_columns()
    {
        $columns = array(
            'firstname' => 'First Name',
            'lastname'  => 'Last Name',
            'email'     => 'Email',
            'action'    => 'Action'
        );
        return $columns;
    }

    /**
     * [OPTIONAL] This method return columns that may be used to sort table
     * all strings in array - is column names
     * notice that true on name column means that its default sort
     *
     * @return array
     */
    function get_sortable_columns()
    {
        $sortable_columns = array(
            'election_name'     => array('election_name', true),
            'nomination_open'   => array('nomination_open', false),
            'voting_start'      => array('voting_start', false),
            'is_active'         => array('is_active', false),
        );
        return $sortable_columns;
    }

    /**
     * [OPTIONAL] Return array of bult actions if has any
     *
     * @return array
     */
    function get_bulk_actions()
    {
        $actions = array(
            'delete' => 'Delete'
        );
        return $actions;
    }

    /**
     * [OPTIONAL] This method processes bulk actions
     * it can be outside of class
     * it can not use wp_redirect coz there is output already
     * in this example we are processing delete action
     * message about successful deletion will be shown on page in next part
     */
    function process_bulk_action()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'onevote_election'; // do not forget about tables prefix

        if ('delete' === $this->current_action()) {

            $ids = isset($_REQUEST['id']) ? $_REQUEST['id'] : array();
            if (is_array($ids)) $ids = implode(',', $ids);

            if (!empty($ids)) {
                $wpdb->query("DELETE FROM $table_name WHERE id IN($ids)");
            }
        }
    }

    /**
     * [REQUIRED] This is the most important method
     *
     * It will get rows from database and prepare them to be showed in table
     */
    function prepare_items()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'onevote_election'; // do not forget about tables prefix

        $per_page = 5; // constant, how much records will be shown per page

        $columns = $this->get_columns();
        $hidden = array();
        $sortable = $this->get_sortable_columns();

        // here we configure table headers, defined in our methods
        $this->_column_headers = array($columns, $hidden, $sortable);

        // [OPTIONAL] process bulk action if any
        $this->process_bulk_action();

        // will be used in pagination settings
        $total_items = $wpdb->get_var("SELECT COUNT(id) FROM $table_name");

        // prepare query params, as usual current page, order by and order direction
        $paged = isset($_REQUEST['paged']) ? max(0, intval($_REQUEST['paged'] - 1) * $per_page) : 0;
        $orderby = (isset($_REQUEST['orderby']) && in_array($_REQUEST['orderby'], array_keys($this->get_sortable_columns()))) ? $_REQUEST['orderby'] : 'election_name';
        $order = (isset($_REQUEST['order']) && in_array($_REQUEST['order'], array('asc', 'desc'))) ? $_REQUEST['order'] : 'asc';

        // [REQUIRED] define $items array
        // notice that last argument is ARRAY_A, so we will retrieve array
        $query = "SELECT id, election_name, DATE_FORMAT(nomination_open, '%Y-%m-%d') AS nomination_open, DATE_FORMAT(nomination_close, '%Y-%m-%d') AS nomination_close, DATE_FORMAT(voting_start, '%Y-%m-%d') AS voting_start, DATE_FORMAT(voting_end, '%Y-%m-%d') AS voting_end, IF(is_active='Y', 'Yes', 'No') AS is_active 
            FROM $table_name 
            ORDER BY $orderby $order 
            LIMIT ".$paged.", ".$per_page;
        // $data = $wpdb->get_results($wpdb->prepare($query, $per_page, $paged), ARRAY_A);
        $data = $wpdb->get_results($query, ARRAY_A);
        foreach ($data as $key => $value) {
            $data[$key]['action'] = '<a href="admin.php?page=onevote_election&election_id='.$value['id'].'">Edit</a> 
            | <a href="admin.php?page=onevote_election_ballot_items&election_id='.$value['id'].'">Ballots</a>
            | <a href="admin.php?page=onevote&mode=delete&election_id='.$value['id'].'" onclick="return confirm(\'Are you sure, want to delete ?\')">Delete</a>';
        }
        $this->items = $data;

        // [REQUIRED] configure pagination
        $this->set_pagination_args(array(
            'total_items' => $total_items, // total items defined above
            'per_page' => $per_page, // per page constant defined at top of method
            'total_pages' => ceil($total_items / $per_page) // calculate pages count
        ));
    }

    function prepare_ballot_items()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'onevote_ballot'; // do not forget about tables prefix

        $per_page = 5; // constant, how much records will be shown per page

        $columns = $this->get_ballot_columns();
        $hidden = array();
        $sortable = $this->get_sortable_columns();

        // here we configure table headers, defined in our methods
        $this->_column_headers = array($columns, $hidden, $sortable);

        // [OPTIONAL] process bulk action if any
        $this->process_bulk_action();

        // will be used in pagination settings
        $total_items = $wpdb->get_var("SELECT COUNT(id) FROM $table_name WHERE election_id = ".$_REQUEST['election_id']);

        // prepare query params, as usual current page, order by and order direction
        $paged = isset($_REQUEST['paged']) ? max(0, intval($_REQUEST['paged'] - 1) * $per_page) : 0;
        $orderby = (isset($_REQUEST['orderby']) && in_array($_REQUEST['orderby'], array_keys($this->get_sortable_columns()))) ? $_REQUEST['orderby'] : 'created_at';
        $order = (isset($_REQUEST['order']) && in_array($_REQUEST['order'], array('asc', 'desc'))) ? $_REQUEST['order'] : 'asc';

        // [REQUIRED] define $items array
        // notice that last argument is ARRAY_A, so we will retrieve array
        $query = "SELECT id, election_id, ballot_title, ballot_type, allow_nominations, IF(nominations_type=1, 'Yes', 'No') AS nominations_type 
            FROM $table_name 
            WHERE election_id = ".$_REQUEST['election_id']."
            ORDER BY $orderby $order 
            LIMIT ".$paged.", ".$per_page;
        // $data = $wpdb->get_results($wpdb->prepare($query, $per_page, $paged), ARRAY_A);
        $data = $wpdb->get_results($query, ARRAY_A);
        foreach ($data as $key => $value) {
            $data[$key]['action'] = '<a href="admin.php?page=onevote_add_election_ballot&election_id='.$value['election_id'].'&ballot_id='.$value['id'].'">Edit</a>
            | <a href="admin.php?page=onevote_ballot_nominees&election_id='.$value['election_id'].'&ballot_id='.$value['id'].'">Nominees</a>';
        }
        $this->items = $data;

        // [REQUIRED] configure pagination
        $this->set_pagination_args(array(
            'total_items' => $total_items, // total items defined above
            'per_page' => $per_page, // per page constant defined at top of method
            'total_pages' => ceil($total_items / $per_page) // calculate pages count
        ));
    }

    function prepare_ballot_nominees()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'onevote_nominees'; // do not forget about tables prefix

        $per_page = 5; // constant, how much records will be shown per page

        $columns = $this->get_nominees_columns();
        $hidden = array();
        $sortable = $this->get_sortable_columns();

        // here we configure table headers, defined in our methods
        $this->_column_headers = array($columns, $hidden, $sortable);

        // [OPTIONAL] process bulk action if any
        $this->process_bulk_action();

        // will be used in pagination settings
        $total_items = $wpdb->get_var("SELECT COUNT(id) FROM $table_name WHERE election_id = ".$_REQUEST['election_id']." AND ballot_id = ".$_REQUEST['ballot_id']);

        // prepare query params, as usual current page, order by and order direction
        $paged = isset($_REQUEST['paged']) ? max(0, intval($_REQUEST['paged'] - 1) * $per_page) : 0;
        $orderby = (isset($_REQUEST['orderby']) && in_array($_REQUEST['orderby'], array_keys($this->get_sortable_columns()))) ? $_REQUEST['orderby'] : 'created_at';
        $order = (isset($_REQUEST['order']) && in_array($_REQUEST['order'], array('asc', 'desc'))) ? $_REQUEST['order'] : 'asc';

        // [REQUIRED] define $items array
        // notice that last argument is ARRAY_A, so we will retrieve array
        $query = "SELECT id, election_id, ballot_id, firstname, lastname, email 
            FROM $table_name 
            WHERE election_id = ".$_REQUEST['election_id']." AND ballot_id = ".$_REQUEST['ballot_id']."
            ORDER BY $orderby $order 
            LIMIT ".$paged.", ".$per_page;
        // $data = $wpdb->get_results($wpdb->prepare($query, $per_page, $paged), ARRAY_A);
        $data = $wpdb->get_results($query, ARRAY_A);
        foreach ($data as $key => $value) {
            $data[$key]['action'] = '<a href="admin.php?page=onevote_add_election_ballot&election_id='.$value['election_id'].'&ballot_id='.$value['id'].'">Edit</a>';
        }
        $this->items = $data;

        // [REQUIRED] configure pagination
        $this->set_pagination_args(array(
            'total_items' => $total_items, // total items defined above
            'per_page' => $per_page, // per page constant defined at top of method
            'total_pages' => ceil($total_items / $per_page) // calculate pages count
        ));
    }
}
?>