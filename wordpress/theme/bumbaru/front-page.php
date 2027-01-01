<?php
/**
 * Početna strana: bira izgled po sezoni (inc/pocetna.php).
 */
defined( 'ABSPATH' ) || exit;
require __DIR__ . ( 'ng' === bu_pocetna_faza() ? '/delovi/pocetna-nova-godina.php' : '/delovi/pocetna.php' );
