<?php
function showElection($election_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'onevote_election';
    $election_id = $election_id['election_id'];
    $html = '';
    $query = "SELECT tbl_election.id, tbl_election.election_name, DATE_FORMAT(tbl_election.nomination_open, '%d-%b,%Y') AS nomination_open, DATE_FORMAT(tbl_election.nomination_close, '%d-%b,%Y') AS nomination_close, DATE_FORMAT(tbl_election.voting_start, '%d-%b,%Y') AS voting_start, DATE_FORMAT(tbl_election.voting_end, '%d-%b,%Y') AS voting_end, IF(tbl_election.is_active='Y', 'Yes', 'No') AS is_active 
        FROM $table_name AS tbl_election 
        WHERE tbl_election.id = ".$election_id;
    $election = $wpdb->get_row($query, ARRAY_A);

    if (!empty($election)) {
        $query1 = "SELECT * 
            FROM ".$wpdb->prefix."onevote_ballot 
            WHERE election_id = ".$election_id ;
        $election['ballot'] = $wpdb->get_results($query1, ARRAY_A);

        $html = '<table class="table" border=1 width="100%"><tr><th colspan="2">'.$election['election_name'].'</th><tr>';

        if (!empty($election['ballot'])) {
            foreach ($election['ballot'] as $key => $ballot) {
                $html .= '<tr><td>'.$ballot['ballot_title'].'</td>
                <td><a href="" class=""> Nominee </a></td></tr>';
            }
        }
        $html .= '</table>';
    }
    // echo "<pre>";
    // print_r($election);
    // exit;
    return $html;
}
add_shortcode( 'election', 'showElection' );
?>