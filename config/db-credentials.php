<?php
/**
 * StyleStudioByMKB — Database Configuration
 *
 * FOR HOSTINGER:
 * 1. In Hostinger hPanel -> Databases -> Management, create a MySQL database & user.
 * 2. Replace the 4 values below with your Hostinger Database Name, Username, and Password.
 *
 * (If left as default on Hostinger before setting up MySQL, the site will automatically
 *  run using built-in SQLite so your storefront works immediately!)
 */

return [
    'host' => '127.0.0.1',         // On Hostinger, keep 'localhost' or '127.0.0.1'
    'name' => 'stylestudiobymkb',  // Replace with Hostinger DB Name (e.g. u123456789_mkb)
    'user' => 'root',              // Replace with Hostinger DB Username (e.g. u123456789_admin)
    'pass' => '',                  // Replace with Hostinger DB Password
];
