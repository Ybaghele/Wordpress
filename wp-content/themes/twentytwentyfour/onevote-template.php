<?php 
/**
 *Template Name: Onevote Template
 *
 * @package Onevote
 */
$warp = require(__DIR__.'/warp.php');
// load main theme file, located in /layouts/theme.php
//echo $warp['template']->render('login');
$page_id = get_the_ID();
switch($page_id)
{
	case 4797:
		echo $warp['template']->render('event_screening_template');
		break;
}

?>