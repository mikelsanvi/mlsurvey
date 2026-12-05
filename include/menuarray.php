<?php
include_once 'ifaces/view.php';

const ML_MENU_LOCATION = "location";
const ML_MENU_ENTRY = "entry";
const ML_MENU_GROUP = "group";
/* Opcional: la entrada se muestra en la barra como este icono (include/icons.php),
   a la derecha del menú, en lugar de como texto. */
const ML_MENU_ICON = "icon";
/* Opcional, solo con ML_MENU_ICON: el icono va a la derecha del todo,
   después del selector de tema. */
const ML_MENU_ICON_LAST = "icon_last";

const ML_MENU_GROUP_ADMIN = "admin";
const ML_MENU_GROUP_SURVEYS = "surveys";
const ML_MENU_GROUP_ENDED_SURVEYS = "ended_surveys";
const ML_MENU_GROUP_REGISTER = "register";
const ML_MENU_GROUP_FAQ = "faq";
$menuarray = [
    [ML_MENU_LOCATION => "index", ML_MENU_ENTRY => "Inicio", ML_MENU_GROUP => View::MENU_GROUP_NONE],
    [ML_MENU_LOCATION => "admin", ML_MENU_ENTRY => "Administración", ML_MENU_GROUP => ML_MENU_GROUP_ADMIN,
        ML_MENU_ICON => "settings"],
    [ML_MENU_LOCATION => "ended_surveys", ML_MENU_ENTRY => "Consultas finalizadas", ML_MENU_GROUP => ML_MENU_GROUP_ENDED_SURVEYS],
    [ML_MENU_LOCATION => "static_page?page=faq", ML_MENU_ENTRY => "Preguntas frecuentes", ML_MENU_GROUP => ML_MENU_GROUP_FAQ,
        ML_MENU_ICON => "question", ML_MENU_ICON_LAST => true],
    [ML_MENU_LOCATION => "register", ML_MENU_ENTRY => "Regístrate", ML_MENU_GROUP => ML_MENU_GROUP_REGISTER],
];
