<?php
/*
* Plugin Name: OneVote
* Plugin URI: 
* Description: OneVote.
* Version: 1.0
* Author: technogoober
*/

/**
 * PART 1. Defining Custom Database Table
 * ============================================================================
 *
 * In this part you are going to define custom database table,
 * create it, update, and fill with some dummy data
 *
 *
 * In case your are developing and want to check plugin use:
 *
 * DROP TABLE IF EXISTS wp_cte;
 * DELETE FROM wp_options WHERE option_name = 'onevote_add_table_data';
 *
 * to drop table and option
 */

/**
 * $onevote_db_version - holds current database version
 * and used on plugin update to sync database tables
 */
global $onevote_db_version;
$onevote_db_version = '1.1'; // version changed from 1.0 to 1.1

/**
 * register_activation_hook implementation
 *
 * will be called when user activates plugin first time
 * must create needed database tables
 */
function onevote_add_table()
{
    global $wpdb;
    global $onevote_db_version;

    $table_name = $wpdb->prefix . 'onevote_election'; // do not forget about tables prefix

    // sql to create your table
    // NOTICE that:
    // 1. each field MUST be in separate line
    // 2. There must be two spaces between PRIMARY KEY and its name
    //    Like this: PRIMARY KEY[space][space](id)
    // otherwise dbDelta will not work
    $sql = "CREATE TABLE IF NOT EXISTS " . $table_name . " (
        id int(11) NOT NULL AUTO_INCREMENT,
        election_name VARCHAR(100) NOT NULL,
        description TEXT,
        nomination_open DATETIME,
        nomination_close DATETIME,
        notify_nominee ENUM('Y','N'),
        one_office_per_nominee ENUM('Y','N'),
        anonymous_nominations ENUM('Y','N') NOT NULL DEFAULT 'N',
        voting_start DATETIME,
        voting_end DATETIME,
        anonymous_voting ENUM('Y','N') NOT NULL DEFAULT 'N',
        allowed_groups TEXT,
        show_result ENUM('Y','N'),
        show_result_after_days int(11) NOT NULL,
        show_votes ENUM('Y','N'),
        notification_email VARCHAR(100) NOT NULL,
        voting_email VARCHAR(100) NOT NULL,
        is_active ENUM('Y','N'),
        PRIMARY KEY  (id)
    );";
    $sql1 = "CREATE TABLE IF NOT EXISTS ".$wpdb->prefix."onevote_ballot (
        id int NOT NULL AUTO_INCREMENT,
        election_id int NOT NULL,
        ballot_title varchar(100) NOT NULL,
        description text NOT NULL,
        ballot_type varchar(50) NOT NULL,
        votes_allowed int NOT NULL,
        allow_nominations enum('Yes','No') NOT NULL DEFAULT 'No',
        nominations_type int NOT NULL,
        created_by int NOT NULL,
        created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    );";
    $sql2 = "CREATE TABLE IF NOT EXISTS ".$wpdb->prefix."onevote_nominees (
        id int NOT NULL AUTO_INCREMENT,
        election_id int NOT NULL,
        ballot_id int NOT NULL,
        user_id int NOT NULL,
        firstname varchar(100) NOT NULL,
        lastname varchar(100) NOT NULL,
        email varchar(150) NOT NULL,
        created_by int NOT NULL,
        created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    );";

    // we do not execute sql directly
    // we are calling dbDelta which cant migrate database
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
    dbDelta($sql1);
    dbDelta($sql2);

    // save current database version for later use (on upgrade)
    add_option('onevote_db_version', $onevote_db_version);

    /**
     * [OPTIONAL] Example of updating to 1.1 version
     *
     * If you develop new version of plugin
     * just increment $onevote_db_version variable
     * and add following block of code
     *
     * must be repeated for each new version
     * in version 1.1 we change email field
     * to contain 200 chars rather 100 in version 1.0
     * and again we are not executing sql
     * we are using dbDelta to migrate table changes
     */
    $installed_ver = get_option('onevote_db_version');
    if ($installed_ver != $onevote_db_version) {
        $sql = "CREATE TABLE IF NOT EXISTS " . $table_name . " (
            id int(11) NOT NULL AUTO_INCREMENT,
            election_name VARCHAR(100) NOT NULL,
            description TEXT,
            nomination_open DATETIME,
            nomination_close DATETIME,
            notify_nominee ENUM('Y','N'),
            one_office_per_nominee ENUM('Y','N'),
            anonymous_nominations ENUM('Y','N'),
            voting_start DATETIME,
            voting_end DATETIME,
            anonymous_voting ENUM('Y','N'),
            allowed_groups TEXT,
            show_result ENUM('Y','N'),
            show_result_after_days int(11) NOT NULL,
            show_votes ENUM('Y','N'),
            notification_email VARCHAR(100) NOT NULL,
            voting_email VARCHAR(100) NOT NULL,
            is_active ENUM('Y','N'),
            PRIMARY KEY  (id)
        );";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);

        // notice that we are updating option, rather than adding it
        update_option('onevote_db_version', $onevote_db_version);
    }
}

register_activation_hook(__FILE__, 'onevote_add_table');

/**
 * PART 2. Defining Custom Table List
 * ============================================================================
 *
 * In this part you are going to define custom table list class,
 * that will display your database records in nice looking table
 *
 * http://codex.wordpress.org/Class_Reference/WP_List_Table
 * http://wordpress.org/extend/plugins/custom-list-table-example/
 */

if (!class_exists('WP_List_Table')) {
    require_once(ABSPATH . 'wp-admin/includes/class-wp-list-table.php');
}

require_once( WP_PLUGIN_DIR .'/onevote/classes.php' );

/**
 * PART 3. Admin page
 * ============================================================================
 *
 * In this part you are going to add admin page for custom table
 *
 * http://codex.wordpress.org/Administration_Menus
 */

/**
 * admin_menu hook implementation, will add pages to list persons and to add new one
 */
function onevote_admin_menu()
{
    add_menu_page(__('One Vote'), __('One Vote'), 'activate_plugins', 'onevote', 'render_onevote_election_list');
    add_submenu_page('onevote', __('Election List'), __('Election List'), 'activate_plugins', 'onevote', 'render_onevote_election_list');
    // add new will be described in next part
    add_submenu_page('onevote', __('Add new election'), __('Add new election'), 'activate_plugins', 'onevote_election', 'render_onevote_election_add');
    add_submenu_page('', __('Add ballot'), __('Add ballot'), 'activate_plugins', 'onevote_add_election_ballot', 'render_onevote_add_election_ballot');
    add_submenu_page('', __('Ballot Items'), __('Ballot Items'), 'activate_plugins', 'onevote_election_ballot_items', 'render_onevote_election_ballot_items');
    add_submenu_page('', __('Ballot Nominee'), __('Ballot Nominee'), 'activate_plugins', 'onevote_add_ballot_nominee', 'render_onevote_add_ballot_nominee');
    add_submenu_page('', __('Nominee List'), __('Nominee List'), 'activate_plugins', 'onevote_ballot_nominees', 'render_onevote_ballot_nominees');

}

add_action('admin_menu', 'onevote_admin_menu');

/**
 * List page handler
 *
 * This function renders our custom table
 * Notice how we display message about successfull deletion
 * Actualy this is very easy, and you can add as many features
 * as you want.
 *
 * Look into /wp-admin/includes/class-wp-*-list-table.php for examples
 */
function render_onevote_election_list()
{
    global $wpdb;

    $table = new OneVote_Election_Table();
    $table->prepare_items();

    $message = '';
    if ('delete' === $table->current_action()) {
        $message = '<div class="updated below-h2" id="message"><p>' . sprintf(__('Items deleted: %d', 'onevote'), count($_REQUEST['id'])) . '</p></div>';
    }
    if (isset($_REQUEST['mode']) && $_REQUEST['mode'] == 'delete') {
        $wpdb->query("DELETE FROM ".$wpdb->prefix."onevote_nominees WHERE election_id = ".$_REQUEST['election_id']);
        $wpdb->query("DELETE FROM ".$wpdb->prefix."onevote_ballot WHERE election_id = ".$_REQUEST['election_id']);
        $wpdb->query("DELETE FROM ".$wpdb->prefix."onevote_election WHERE id = ".$_REQUEST['election_id']);
        wp_redirect("/wp-admin/admin.php?page=onevote");
        exit;
    }
    ?>
<div class="wrap">

    <div class="icon32 icon32-posts-post" id="icon-edit"><br></div>
    <h2><?php _e('Election List')?></h2>
    <a class="add-new-h2" href="<?php echo get_admin_url(get_current_blog_id(), 'admin.php?page=onevote_election');?>"><?php _e('Add new election')?></a>
    <?php echo $message; ?>

    <form id="persons-table" method="GET">
        <input type="hidden" name="page" value="<?php echo $_REQUEST['page'] ?>"/>
        <?php $table->display() ?>
    </form>

</div>
<?php
}

/**
 * PART 4. Form for adding andor editing row
 * ============================================================================
 *
 * In this part you are going to add admin page for adding andor editing items
 * You cant put all form into this function, but in this example form will
 * be placed into meta box, and if you want you can split your form into
 * as many meta boxes as you want
 *
 * http://codex.wordpress.org/Data_Validation
 * http://codex.wordpress.org/Function_Reference/selected
 */

/**
 * Form page handler checks is there some data posted and tries to save it
 * Also it renders basic wrapper in which we are callin meta box render
 */
function render_onevote_election_add()
{
    global $wpdb, $wp_roles;
    $table_name = $wpdb->prefix . 'onevote_election'; // do not forget about tables prefix

    $message = '';
    $notice = '';

    if ( ! isset( $wp_roles ) )
        $wp_roles = new WP_Roles();

    $roles = $wp_roles->get_names();
    // this is default $item which will be used for new records
    $default = array(
        'id' => 0,
        'election_name' => '',
        'description' => '',
        'nomination_open' => '',
        'nomination_close' => '',
        'notify_nominee' => '',
        'one_office_per_nominee' => '',
        'anonymous_nominations' => '',
        'voting_start' => '',
        'voting_end' => '',
        'anonymous_voting' => '',
        'allowed_groups' => [],
        'show_result' => '',
        'show_result_after_days' => '',
        'show_votes' => '',
        'notification_email' => '',
        'voting_email' => '',
        'is_active' => '',
    );

    // here we are verifying does this request is post back and have correct nonce
    if ( isset($_REQUEST['submit'])) {
        // combine our default item with request params
        $_REQUEST['description'] = trim($_REQUEST['description']);
        $_REQUEST['allowed_groups'] = implode(',', $_REQUEST['allowed_groups']);
        $item = shortcode_atts($default, $_REQUEST);
        // echo "<pre>";
        // print_r($item);
        // exit;
        
        if ($item['id'] == 0) {
            $result = $wpdb->insert($table_name, $item);
            $item['id'] = $wpdb->insert_id;
            if ($result) {
                $message = __('New election was created successfully saved');
            } else {
                $notice = __('There was an error while creating election item');
            }
        } else {
            $result = $wpdb->update($table_name, $item, array('id' => $item['id']));
            if ($result) {
                $message = __('Item was successfully updated');
                $item['allowed_groups'] = explode(',', $item['allowed_groups']);
            } else {
                $notice = __('There was an error while updating item');
            }
        }
        // wp_redirect("/wp-admin/admin.php?page=onevote");
        // exit;
    }
    else {
        // if this is not post back we load item to edit or give new one to create
        $item = $default;
        // $action = 'New Election';
        if (isset($_REQUEST['election_id'])) {
            $item = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $_REQUEST['election_id']), ARRAY_A);
            if (!$item) {
                $item = $default;
                $notice = __('Item not found', 'onevote');
            } else {
                $item['allowed_groups'] = explode(',', $item['allowed_groups']);
            }
            // $action = 'Edit Election';
        }
    }
    // here we adding our custom meta box
    add_meta_box('onevote', 'New Election' , 'create_new_election_handler', 'onevote', 'normal', 'default');

    ?>
<div class="wrap">
    <div class="icon32 icon32-posts-post" id="icon-edit"><br></div>
    <h2><?php _e('Election')?> 
        <a class="add-new-h2" href="<?php echo get_admin_url(get_current_blog_id(), 'admin.php?page=onevote');?>"><?php _e('back to list')?></a>
        <?php if (isset($_REQUEST['election_id']) && $_REQUEST['election_id'] > 0) { ?>
        <a class="add-new-h2" href="<?php echo get_admin_url(get_current_blog_id(), 'admin.php?page=onevote_add_election_ballot&election_id='.$item['id']);?>"><?php _e('Add Election Ballot')?></a>
        <?php } ?>
    </h2>
    <?php if (!empty($notice)): ?>
    <div id="notice" class="error"><p><?php echo $notice ?></p></div>
    <?php endif;?>
    <?php if (!empty($message)): ?>
    <div id="message" class="updated"><p><?php echo $message ?></p></div>
    <?php endif;?>

    <form id="form" method="POST">
        <input type="hidden" name="id" value="<?php echo $item['id'] ?>"/>

        <div class="metabox-holder" id="poststuff">
            <div id="post-body">
                <div id="post-body-content">
                    <?php /* And here we call our custom meta box */ ?>
                    <?php do_meta_boxes('onevote', 'normal', ['item' => $item, 'roles' => $roles]); ?>
                    
                    <input type="submit" value="<?php _e('Save', 'onevote')?>" id="submit" class="button-primary" name="submit">
                </div>
            </div>
        </div>
    </form>
</div>
<script src= "//ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script> 
<link rel="stylesheet" href="//cdnjs.cloudflare.com/ajax/libs/jquery-datetimepicker/2.5.20/jquery.datetimepicker.min.css"/> 
<script src="//cdnjs.cloudflare.com/ajax/libs/jquery-datetimepicker/2.5.20/jquery.datetimepicker.full.min.js"></script> 
<script>
$(function () {
    $(".datetimepicker").each(function () { 
        $(this).datetimepicker(); 
    }); 
});
</script>
</script>
<?php
}

/**
 * This function renders our custom meta box
 * $item is row
 *
 * @param $item
 */
function create_new_election_handler($data)
{
    $item = $data['item'];
    $roles = $data['roles'];
    ?>
<style>
.election-form-tbl {
    width: 100%;
    text-align: left;
    line-height: 3rem !important;
}
.election-form-tbl th {
/*    width: 15%;*/
    line-height: 1.5rem;
}
.election-form-tbl td {
    vertical-align: top;
    width: 35%;
}
.datetimepicker {
    width: 50% !important;
}
input[type="number"] {
    width: 16% !important;
}
.allowed_groups_tr {
/*    vertical-align: middle;*/
}
.roles-ul {
    border: 1px solid;
    padding-left: 30px;
}
</style>
<table class="election-form-tbl">
    <tbody>
    <tr class="form-field">
        <th valign="top" scope="row">
            <label for="election_name"><?php _e('Election Name')?></label>
        </th>
        <td>
            <input id="election_name" name="election_name" type="text" value="<?php echo esc_attr($item['election_name'])?>"
                    class="code" placeholder="<?php _e('Election name')?>" required>
        </td>
    
        <th valign="top" scope="row">
            <label for="description"><?php _e('Description/Details')?></label>
        </th>
        <td>
            <textarea id="description" name="description">
                <?php echo esc_attr($item['description'])?>
            </textarea>
        </td>
    </tr>
    <tr class="form-field">
        <th valign="top" scope="row">
            <label for="nomination_open"><?php _e('Nominations Open')?></label>
        </th>
        <td>
            <input id="nomination_open" name="nomination_open" type="text" value="<?php echo esc_attr($item['nomination_open'])?>" class="code datetimepicker" required>
        </td>
    
        <th valign="top" scope="row">
            <label for="nomination_close"><?php _e('Nominations Close')?></label>
        </th>
        <td>
            <input id="nomination_close" name="nomination_close" type="text" value="<?php echo esc_attr($item['nomination_close'])?>" class="code datetimepicker" required>
        </td>
    </tr>
    <tr class="form-field">
        <th valign="top" scope="row">
            <label for="notify_nominee"><?php _e('Notify new nominees')?></label>
        </th>
        <td>
            <input id="notify_nominee" name="notify_nominee" type="checkbox" value="Y" class="code" <?php echo ($item['notify_nominee'] == 'Y') ? 'checked' : ''; ?>>
        </td>
    
        <th valign="top" scope="row">
            <label for="one_office_per_nominee"><?php _e('One Office Per Nominee')?></label>
        </th>
        <td>
            <input id="one_office_per_nominee" name="one_office_per_nominee" type="checkbox" value="Y" class="code" <?php echo ($item['one_office_per_nominee'] == 'Y') ? 'checked' : ''; ?>>
        </td>
    </tr>
    <tr class="form-field">
        <th valign="top" scope="row">
            <label for="anonymous_nominations"><?php _e('Anonymous Nominations?')?></label>
        </th>
        <td>
            <select id="anonymous_nominations" name="anonymous_nominations" class="code">
                <option value="N" selected <?php echo ($item['anonymous_nominations'] == 'N') ? 'selected' : ''; ?>>No</option>
                <option value="Y" <?php echo ($item['anonymous_nominations'] == 'Y') ? 'selected' : ''; ?>>Yes</option>
            </select>
        </td>
    
        <th valign="top" scope="row">
            <label for="voting_start"><?php _e('Voting Starts')?></label>
        </th>
        <td>
            <input id="voting_start" name="voting_start" type="text" value="<?php echo esc_attr($item['voting_start'])?>" class="code datetimepicker" required>
        </td>
    </tr>
    <tr class="form-field">
        <th valign="top" scope="row">
            <label for="voting_end"><?php _e('Voting Ends')?></label>
        </th>
        <td>
            <input id="voting_end" name="voting_end" type="text" value="<?php echo esc_attr($item['voting_end'])?>" class="code datetimepicker" required>
        </td>
   
        <th valign="top" scope="row">
            <label for="anonymous_voting"><?php _e('Anonymous Voting?')?></label>
        </th>
        <td>
            <select id="anonymous_voting" name="anonymous_voting" class="code">
                <option value="N" selected <?php echo ($item['anonymous_voting'] == 'N') ? 'selected' : ''; ?>>No</option>
                <option value="Y" <?php echo ($item['anonymous_voting'] == 'Y') ? 'selected' : ''; ?>>Yes</option>
            </select>
        </td>
    </tr>
    <tr class="form-field">
        <th valign="top" scope="row">
            <label for="show_result"><?php _e('Show Result')?></label>
        </th>
        <td>
            <input id="show_result" name="show_result" type="checkbox" value="Y" class="code" <?php echo ($item['show_result'] == 'Y') ? 'checked' : ''; ?>>
            <label>after </label>
            <input type="number" name="show_result_after_days" id="show_result_after_days" value="<?php echo ($item['show_result_after_days'] == 'Y') ? $item['show_result_after_days'] : 10; ?>">
            <span>votes cast.</span>
        </td>
    
        <th valign="top" scope="row">
            <label for="show_votes"><?php _e('Show Total Votes')?></label>
        </th>
        <td>
            <input id="show_votes" name="show_votes" type="checkbox" value="Y" class="code" <?php echo ($item['show_votes'] == 'Y') ? 'checked' : ''; ?>>
        </td>
    </tr>
    <tr class="form-field">
        <th valign="top" scope="row">
            <label for="notification_email"><?php _e('Email Nominations To')?></label>
        </th>
        <td>
            <input id="notification_email" name="notification_email" type="text" value="<?php echo esc_attr($item['notification_email'])?>" class="code" required>
        </td>
   
        <th valign="top" scope="row">
            <label for="voting_email"><?php _e('Email Votes To')?></label>
        </th>
        <td>
            <input id="voting_email" name="voting_email" type="text" value="<?php echo esc_attr($item['voting_email'])?>" class="code" required>
        </td>
    </tr>
    <tr class="form-field">
        <th valign="top" scope="row">
            <label for="is_active"><?php _e('Active?')?></label>
        </th>
        <td>
            <input id="is_active" name="is_active" type="checkbox" value="Y" class="code" <?php echo ($item['is_active'] == 'Y') ? 'checked' : ''; ?>>
        </td>
    </tr>
    <tr>
        <th valign="top" scope="row" class="allowed_groups_tr">
            <label for="allowed_groups"><?php _e('Allowed Groups:')?></label>
            <span> Members of checked groups can participate in the election</span>
        </th>
        <td colspan="3">
        <?php foreach ($roles as $key => $role) { ?>
            <input type="checkbox" name="allowed_groups[]" value="<?php echo $key; ?>" <?php echo (in_array($key, $item['allowed_groups'])) ? 'checked' : ''; ?>>
            <label><?php echo $role; ?></label>
        <?php } ?>
        </td>
    </tr>
    </tbody>
</table>
<?php
}

function render_onevote_election_ballot_items()
{
    global $wpdb;

    $table = new OneVote_Election_Table();
    $table->prepare_ballot_items();

    $message = '';
    if ('delete' === $table->current_action()) {
        $message = '<div class="updated below-h2" id="message"><p>' . sprintf(__('Items deleted: %d', 'onevote'), count($_REQUEST['id'])) . '</p></div>';
    }
    ?>
<div class="wrap">

    <div class="icon32 icon32-posts-post" id="icon-edit"><br></div>
    <h2><?php _e('Ballot Items')?> </h2>
    <?php if (isset($_REQUEST['election_id']) && $_REQUEST['election_id'] != '') { ?>
    <a class="add-new-h2" href="<?php echo get_admin_url(get_current_blog_id(), 'admin.php?page=onevote');?>"><?php _e('Back to election list')?></a>
    <a class="add-new-h2" href="<?php echo get_admin_url(get_current_blog_id(), 'admin.php?page=onevote_add_election_ballot&election_id='.$_REQUEST['election_id']);?>"><?php _e('Add ballot item')?></a>
    <?php } ?>
    <?php echo $message; ?>

    <form id="ballot-item-table" method="GET">
        <input type="hidden" name="page" value="<?php echo $_REQUEST['page'] ?>"/>
        <?php $table->display() ?>
    </form>

</div>
<?php
}

function render_onevote_add_election_ballot()
{
    global $wpdb;
    $table_name = $wpdb->prefix . 'onevote_ballot'; // do not forget about tables prefix

    $message = '';
    $notice = '';

    // this is default $item which will be used for new records
    $default = array(
        'id' => 0,
        'election_id' => '',
        'ballot_title' => '',
        'description' => '',
        'ballot_type' => '',
        'votes_allowed' => '',
        'allow_nominations' => '',
        'nominations_type' => '',
    );

    // here we are verifying does this request is post back and have correct nonce
    if ( isset($_REQUEST['submit'])) {
        // combine our default item with request params
        $_REQUEST['description'] = trim($_REQUEST['description']);
        // echo "<pre>";
        // print_r($_REQUEST);
        // exit;
        $item = shortcode_atts($default, $_REQUEST);
        $item['created_by'] = get_current_user_id();
        if ($item['id'] == 0) {
            $result = $wpdb->insert($table_name, $item);
            $item['id'] = $wpdb->insert_id;
            if ($result) {
                $message = __('New ballot item was created successfully saved');
            } else {
                $notice = __('There was an error while creating ballot item');
            }
        } else {
            $result = $wpdb->update($table_name, $item, array('id' => $item['id']));
            if ($result) {
                $message = __('Ballot item was successfully updated');
            } else {
                $notice = __('There was an error while updating ballot item');
            }
        }
    }
    else {
        // if this is not post back we load item to edit or give new one to create
        $item = $default;
        if (isset($_REQUEST['ballot_id'])) {
            $item = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $_REQUEST['ballot_id']), ARRAY_A);
            if (!$item) {
                $item = $default;
                $notice = __('Item not found');
            }
        }
    }
    // here we adding our custom meta box
    add_meta_box('onevote', 'Add Election Ballot Item', 'create_new_election_ballot_handler', 'onevote', 'normal', 'default');

    ?>
    <div class="wrap">
        <div class="icon32 icon32-posts-post" id="icon-edit"><br></div>
        <h2><?php _e('Election Ballot Item')?> 
            <a class="add-new-h2" href="<?php echo get_admin_url(get_current_blog_id(), 'admin.php?page=onevote_election_ballot_items&election_id='.$_REQUEST['election_id']);?>"><?php _e('back to list')?></a>
        </h2>
        <?php if (!empty($notice)): ?>
        <div id="notice" class="error"><p><?php echo $notice ?></p></div>
        <?php endif;?>
        <?php if (!empty($message)): ?>
        <div id="message" class="updated"><p><?php echo $message ?></p></div>
        <?php endif;?>

        <form id="form" method="POST">
            <input type="hidden" name="id" value="<?php echo $item['id'] ?>"/>
            <input type="hidden" name="election_id" value="<?php echo $_REQUEST['election_id'] ?>"/>

            <div class="metabox-holder" id="poststuff">
                <div id="post-body">
                    <div id="post-body-content">
                        <?php do_meta_boxes('onevote', 'normal', $item); ?>
                        <input type="submit" value="<?php _e('Add Ballot Item')?>" id="submit" class="button-primary" name="submit">
                    </div>
                </div>
            </div>
        </form>
    </div>
<?php
}

function create_new_election_ballot_handler($item)
{
    ?>
    <style>
    .election-ballot-form-tbl {
        width: 100%;
        text-align: left;
        line-height: 3rem !important;
    }
    .election-ballot-form-tbl th {
    /*    width: 15%;*/
        line-height: 1.5rem;
    }
    .election-ballot-form-tbl td {
        vertical-align: top;
        width: 35%;
    }
    </style>
    <table class="election-ballot-form-tbl">
        <tbody>
        <tr class="form-field">
            <th valign="top" scope="row">
                <label for="ballot_title"><?php _e('Ballot Title')?></label>
            </th>
            <td>
                <input id="ballot_title" name="ballot_title" type="text" value="<?php echo esc_attr($item['ballot_title'])?>"
                        class="code" placeholder="<?php _e('Ballot Title')?>" required>
            </td>
        
            <th valign="top" scope="row">
                <label for="description"><?php _e('Description/Details')?></label>
            </th>
            <td>
                <textarea id="description" name="description">
                    <?php echo esc_attr($item['description'])?>
                </textarea>
            </td>
        </tr>
        <tr class="form-field">
            <th valign="top" scope="row">
                <label for="ballot_type"><?php _e('Type')?></label>
            </th>
            <td>
                <select id="ballot_type" name="ballot_type" class="code">
                    <option value="election" selected <?php echo ($item['ballot_type'] == 'election') ? 'selected' : ''; ?>>Election</option>
                    <option value="question" <?php echo ($item['ballot_type'] == 'question') ? 'selected' : ''; ?>>Question</option>
                </select>
            </td>
            <th valign="top" scope="row">
                <label for="votes_allowed"><?php _e('Votes Allowed')?></label>
            </th>
            <td>
                <select id="votes_allowed" name="votes_allowed" class="code">
                    <option value="1" selected <?php echo ($item['votes_allowed'] == 1) ? 'selected' : ''; ?>>1</option>
                </select>
            </td>
        </tr>
        <tr class="form-field">
            <th valign="top" scope="row">
                <label for="allow_nominations"><?php _e('Allow Nominations')?></label>
            </th>
            <td>
                <select id="allow_nominations" name="allow_nominations" class="code">
                    <option value="Yes" selected <?php echo ($item['allow_nominations'] == 'Yes') ? 'selected' : ''; ?>>Yes</option>
                    <option value="No" <?php echo ($item['allow_nominations'] == 'No') ? 'selected' : ''; ?>>No</option>
                </select>
            </td>
            <th valign="top" scope="row">
                <label for="nominations_type"><?php _e('Nominations')?></label>
            </th>
            <td>
                <select id="nominations_type" name="nominations_type" class="code">
                    <option value="0" selected <?php echo ($item['nominations_type'] == 0) ? 'selected' : ''; ?>>Members may "write in" nominations</option>
                    <option value="1" selected <?php echo ($item['nominations_type'] == 1) ? 'selected' : ''; ?>>Only eligible voters may be nominated.</option>
                </select>
            </td>
        </tr>
        </tbody>
    </table>
<?php                    
}

function render_onevote_ballot_nominees()
{
    global $wpdb;

    $table = new OneVote_Election_Table();
    $table->prepare_ballot_nominees();

    $message = '';
    if ('delete' === $table->current_action()) {
        $message = '<div class="updated below-h2" id="message"><p>' . sprintf(__('Items deleted: %d', 'onevote'), count($_REQUEST['id'])) . '</p></div>';
    }
    ?>
<div class="wrap">

    <div class="icon32 icon32-posts-post" id="icon-edit"><br></div>
    <h2><?php _e('Nominee List')?> </h2>
    <?php if (isset($_REQUEST['election_id']) && $_REQUEST['election_id'] != '') { ?>
    <a class="add-new-h2" href="<?php echo get_admin_url(get_current_blog_id(), 'admin.php?page=onevote_election_ballot_items&election_id='.$_REQUEST['election_id']);?>"><?php _e('Back to ballot list')?></a>
    <a class="add-new-h2" href="<?php echo get_admin_url(get_current_blog_id(), 'admin.php?page=onevote_add_ballot_nominee&election_id='.$_REQUEST['election_id'].'&ballot_id='.$_REQUEST['ballot_id']);?>"><?php _e('Add nominee')?></a>
    <?php } ?>
    <?php echo $message; ?>

    <form id="ballot-item-table" method="GET">
        <input type="hidden" name="page" value="<?php echo $_REQUEST['page'] ?>"/>
        <?php $table->display() ?>
    </form>

</div>
<?php
}

function render_onevote_add_ballot_nominee()
{
    global $wpdb;
    $table_name = $wpdb->prefix . 'onevote_nominees'; // do not forget about tables prefix

    $message = '';
    $notice = '';

    // this is default $item which will be used for new records
    $default = array(
        'id'            => 0,
        'election_id'   => '',
        'ballot_id'     => '',
        'user_id'       => 0,
        'firstname'     => '',
        'lastname'      => '',
        'email'         => '',
    );

    // here we are verifying does this request is post back and have correct nonce
    if ( isset($_REQUEST['submit'])) {
        if ($_REQUEST['nominee_type'] == 'existing') {
            $user = $wpdb->get_row($wpdb->prepare("SELECT user_email FROM wp_users WHERE ID = ".$_REQUEST['user_id']), ARRAY_A);
            $_REQUEST['email'] = $user['user_email'];
            $_REQUEST['firstname'] = get_user_meta( $_REQUEST['user_id'], 'first_name' , true );
            $_REQUEST['lastname'] = get_user_meta( $_REQUEST['user_id'], 'last_name' , true );
        }
        $item = shortcode_atts($default, $_REQUEST);
        $item['created_by'] = get_current_user_id();
        // echo "<pre>";
        // print_r($item);
        // exit;
        if ($item['id'] == 0) {
            $result = $wpdb->insert($table_name, $item);
            $item['id'] = $wpdb->insert_id;
            if ($result) {
                $message = __('New nominee successfully saved');
            } else {
                $notice = __('There was an error while adding nominee');
            }
        } else {
            $result = $wpdb->update($table_name, $item, array('id' => $item['id']));
            if ($result) {
                $message = __('Nominee was successfully updated');
            } else {
                $notice = __('There was an error while updating nominee');
            }
        }
    }
    else {
        // if this is not post back we load item to edit or give new one to create
        $item = $default;
        $action = 'Add Nominee';
        if (isset($_REQUEST['nominee_id'])) {
            $item = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $_REQUEST['nominee_id']), ARRAY_A);
            if (!$item) {
                $item = $default;
                $notice = __('Item not found');
            }
            $action = 'Edit Nominee';
        } else {
            $users = get_users();
            foreach ($users as $key => $user) {
                $item['users'][$key]['ID'] = $user->ID;
                $firstname = get_user_meta( $user->ID, 'first_name' , true );
                $lastname = get_user_meta( $user->ID, 'last_name' , true );
                $item['users'][$key]['name'] = $firstname.' '.$lastname;
            }
        }
        // echo "<pre>";
        // print_r($item);
        // exit;
    }
    // here we adding our custom meta box
    add_meta_box('onevote', 'Add Nominee', 'create_add_ballot_nominee_handler', 'onevote', 'normal', 'default');

    ?>
    <div class="wrap">
        <div class="icon32 icon32-posts-post" id="icon-edit"><br></div>
        <h2><?php _e($action)?></h2>
        <a class="add-new-h2" href="<?php echo get_admin_url(get_current_blog_id(), 'admin.php?page=onevote_election_ballot_items&election_id='.$_REQUEST['election_id']);?>"><?php _e('back to list')?></a>
        <?php if (!empty($notice)): ?>
        <div id="notice" class="error"><p><?php echo $notice ?></p></div>
        <?php endif;?>
        <?php if (!empty($message)): ?>
        <div id="message" class="updated"><p><?php echo $message ?></p></div>
        <?php endif;?>

        <form id="form" method="POST">
            <input type="hidden" name="id" value="<?php echo $item['id'] ?>"/>
            <input type="hidden" name="election_id" value="<?php echo $_REQUEST['election_id'] ?>"/>
            <input type="hidden" name="ballot_id" value="<?php echo $_REQUEST['ballot_id'] ?>"/>

            <div class="metabox-holder" id="poststuff">
                <div id="post-body">
                    <div id="post-body-content">
                        <?php do_meta_boxes('onevote', 'normal', $item); ?>
                        <input type="submit" value="<?php _e('Save')?>" id="submit" class="button-primary" name="submit">
                    </div>
                </div>
            </div>
        </form>
    </div>
<?php
}

function create_add_ballot_nominee_handler($item)
{
    ?>
    <style>
    .ballot-nominee-form-tbl {
        width: 50%;
        text-align: left;
        line-height: 3rem !important;
    }
    .ballot-nominee-form-tbl th {
        line-height: 1.5rem;
    }
    .ballot-nominee-form-tbl td {
        vertical-align: top;
    }
    .manual-tr {
        display: none;
    }
    </style>
    <table class="ballot-nominee-form-tbl">
        <tbody>
        <tr>
            <th valign="form-field">
            </th>
            <th valign="form-field">
                <input type="radio" name="nominee_type" value="existing" checked>
                <label for="existing_members"><?php _e('Existing Members')?></label>
                <input type="radio" name="nominee_type" value="manually">
                <label for="manually"><?php _e('Manually')?></label>
            </th>
        </tr>
        <tr class="form-field existing-tr">
            <th valign="top" scope="row">
                <label for="existing"><?php _e('Select Nominee')?></label>
            </th>
            <td>
                <select name="user_id" id="user_id" class="code" required style="width: 100%;">
                    <option value="">Select Member</option>
                    <?php foreach ($item['users'] as $user) {?>
                        <option value="<?php echo $user['ID']; ?>"><?php echo $user['name']; ?></option>
                    <?php } ?>
                </select>
            </td>
        </tr>
        <tr class="form-field manual-tr">
            <th valign="top" scope="row">
                <label for="firstname"><?php _e('First Name')?></label>
            </th>
            <td>
                <input id="firstname" name="firstname" type="text" value="<?php echo esc_attr($item['firstname'])?>"
                        class="code" placeholder="<?php _e('First Name')?>" required>
            </td>
        </tr>
        <tr class="form-field manual-tr">
            <th valign="top" scope="row">
                <label for="lastname"><?php _e('Last Name')?></label>
            </th>
            <td>
                <input id="lastname" name="lastname" type="text" value="<?php echo esc_attr($item['lastname'])?>"
                        class="code" placeholder="<?php _e('Last Name')?>" required>
            </td>
        </tr>
        <tr class="form-field manual-tr">
            <th valign="top" scope="row">
                <label for="email"><?php _e('Email Address')?></label>
            </th>
            <td>
                <input id="email" name="email" type="text" value="<?php echo esc_attr($item['email'])?>"
                        class="code" placeholder="<?php _e('Email Address')?>" required>
            </td>
        </tr>
        </tbody>
    </table>
    <script>
        jQuery( document ).ready(function() {
            jQuery(':text').attr('required', false);
        });
        jQuery('input[name=nominee_type]').change( function() {
            var nominee_type = jQuery(this).val();
            if (nominee_type == 'existing') {
                jQuery('.manual-tr').hide();
                jQuery('.existing-tr').show();
                jQuery(':text').attr('required', false);
                jQuery('#user_id').attr('required', true);
            } else if (nominee_type == 'manually') {
                jQuery('.existing-tr').hide();
                jQuery('.manual-tr').show();
                jQuery('#user_id').attr('required', false);
                jQuery(':text').attr('required', true);
            }
        });
    </script>
<?php                    
}
/**
 * Simple function that validates data and retrieve bool on success
 * and error message(s) on error
 *
 * @param $item
 * @return bool|string
 */

/**
 * Do not forget about translating your plugin, use __('english string', 'your_uniq_plugin_name') to retrieve translated string
 * and _e('english string', 'your_uniq_plugin_name') to echo it
 * in this example plugin your_uniq_plugin_name == onevote
 *
 * to create translation file, use poedit FileNew catalog...
 * Fill name of project, add "." to path (ENSURE that it was added - must be in list)
 * and on last tab add "__" and "_e"
 *
 * Name your file like this: [my_plugin]-[ru_RU].po
 */
function onevote_languages()
{
    load_plugin_textdomain('onevote', false, dirname(plugin_basename(__FILE__)));
}

add_action('init', 'onevote_languages');
