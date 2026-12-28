<?php
/*
 * This file is part of the Tax plugin for Shopclass.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * A half-done upload: without src/India/, or with a part of it, the plugin loads and charges one
 * tax line. Each case runs in a process of its own.
 */

if (!isset($argv[1])) {
    require __DIR__ . '/lib/harness.php';
    $dir = sys_get_temp_dir() . '/tax-half-' . getmypid();
    register_shutdown_function(static function () use ($dir): void {
        exec('rm -rf ' . escapeshellarg($dir));
    });
    mkdir($dir, 0700);
    foreach (array('index.php', 'settings.php', 'src') as $entry) {
        exec('cp -R ' . escapeshellarg(dirname(__DIR__) . '/' . $entry) . ' ' . escapeshellarg($dir . '/'));
    }
    $run = static function () use ($dir): string {
        exec(escapeshellarg(PHP_BINARY) . ' -d display_errors=1 ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg($dir) . ' 2>&1', $out);

        return implode("\n", $out);
    };
    harness_section('files missing');
    $off = '["tax.gst.18"] Tax number true';
    pin('all there: split', '["tax.igst.18"] GSTIN false', $run());
    foreach (array('Invoice', 'Gstin', 'Split', 'States', 'Gst') as $class) {
        rename("$dir/src/India/$class.php", "$dir/$class.php");
        pin("no $class: the India rules are off", $off, $run());
        rename("$dir/$class.php", "$dir/src/India/$class.php");
    }
    exec('rm -rf ' . escapeshellarg($dir . '/src/India'));
    pin('no India folder', $off, $run());
    exit(harness_result());
}

define('TAX_DIR', $argv[1]);
require __DIR__ . '/lib/bootstrap.php';

use mindstellar\tax\BuyerId;
use mindstellar\tax\Config;
use mindstellar\tax\Plugin;
use mindstellar\tax\Rates;

eval('namespace mindstellar\billing; final class CartPricer { public const PROBLEM_POINTERS = array(); }');
eval('namespace mindstellar\billing\event; final class CartTaxLines {}');
function osc_register_plugin($path, $fn)
{
}
function osc_plugin_path($file)
{
    return 'tax/index.php';
}
function osc_add_hook($hook, $fn, $priority = 5)
{
}
function osc_register_settings_page($id, $spec)
{
}
function osc_db_select($sql, $params = array())
{
    return array();
}
require TAX_DIR . '/index.php';

$cart  = array('currency' => 'INR', 'address' => array('country' => 'IN', 'state' => 'Goa'), 'lines' => array(array('line' => 0, 'item_id' => 1, 'qty' => 1, 'amount' => m(118))));
$lines = Plugin::lines(array(), $cart, new Config(true, new Rates(1800), 'GST', false, 'IN', 'Delhi'), static fn () => array());
$check = BuyerId::check('ABCD1234', ctx('Delhi', 'Goa'), 'Tax number');
echo json_encode(array_column($lines, 'id')) . ' ' . $check['label'] . ' ' . json_encode($check['valid']);
