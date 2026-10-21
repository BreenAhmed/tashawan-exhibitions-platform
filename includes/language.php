<?php
session_start();

// Available languages
$available_languages = ['ku', 'en', 'ar'];
$lang = $_GET['lang'] ?? 'ku';
$lang = in_array($lang, $available_languages) ? $lang : 'ku';

// Load language file
$texts = include "languages/$lang.php";

// Preserve language parameter during search
if(isset($_GET['country']) || isset($_GET['category'])) {
    $current_lang = $_GET['lang'] ?? 'ku';
    $lang_param = "&lang=$current_lang";
} else {
    $lang_param = "";
}

// HTML direction based on language
$dir = $lang == 'ar' ? 'rtl' : ($lang == 'en' ? 'ltr' : 'rtl');