<?php
/*
Plugin Name: NMH Convert
Description: A class-based plugin to convert CSV files to TXT.
Version: 1.0
Author: NMH Convert
*/
ini_set('display_errors', 1);
require_once( WP_PLUGIN_DIR .'/nmh-convert/classes.php' );

function add_menu() {
    add_menu_page('NMH Convert', 'NMH Convert', 'manage_options', 'nmh_convert_csv', 'render_nmh_convert_csv');
    // add_submenu_page('', '', 'manage_options', 'convert_csv_to_txt', 'render_convert_csv_to_txt');
}
add_action('admin_menu', 'add_menu');

function enqueue_assets() {
    if (!session_id()) {
        session_start();
    }
    wp_enqueue_style('my-custom-plugin-styles', plugin_dir_url(__FILE__) . 'css/styles.css');
}
add_action('admin_enqueue_scripts', 'enqueue_assets');

function check_and_create_folder() {
    $upload_dir = wp_upload_dir();
    $target_dir = $upload_dir['basedir'] . '/nmhdata/';
    
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
}
add_action( 'admin_init', 'check_and_create_folder' );

function render_nmh_convert_csv() {
    $objConvertCsv = new NMH_Convert_CSV();
    if (isset($_POST['nmh_csv_convert']) && isset($_FILES['data_file'])) {
        $objConvertCsv->render_convert_csv_to_txt();
    }
    if (isset($_SESSION['csv_to_text'])) {
        $session_data = $_SESSION['csv_to_text'];
        unset($_SESSION['csv_to_text']);
    }
    ?>
    <div class="wrap">
        <hr class="wp-header-end">
        <h1 class="wp-heading-inline"><?php esc_html_e( 'NMH Convert CSV', 'mnh-convert' ); ?></h1>
        <form method="post" name="nmhConvertCsvForm" enctype="multipart/form-data" action="<?php echo admin_url('admin.php?page=nmh_convert_csv'); ?>">
            <input type="hidden" name="action" value="convert_csv_to_txt">
            <div class="col width-50">
                <fieldset class="adminform">
                    <legend>Details</legend>
                    <table class="admintable">
                        <tbody>
                            <tr>
                                <td width="20%" class="key">
                                    <label for="dataFile">Data File:</label>
                                </td>
                                <td width="60%">
                                    <input class="inputbox" type="file" name="data_file" id="data_file" required>
                                </td>
                                <td width="20%">
                                    <input type="submit" name="nmh_csv_convert" value="Submit" class="button button-primary">
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </fieldset>
            </div>
        </form>
        <?php if (isset($session_data)){ 
            if ($session_data['status'] == 1) {
                echo '<div class="custom-alert custom-alert-error">
                    <p>'.$session_data['message'].'</p>
                </div>';
            } else {
                echo '<div class="custom-alert custom-alert-success">
                    <p>Please go through the link to download the file : <a target="_blank" href="'.$session_data['message'].'">'.$session_data['message'].'</a></p>
                </div>';
            }
        } ?>
    </div>
    <?php
}
?>