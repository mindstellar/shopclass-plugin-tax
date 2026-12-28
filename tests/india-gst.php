<?php
/*
 * This file is part of the Tax plugin for Shopclass.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * India's GST in the cart lines, the buyer's number and the admin notice, before the plugin's own
 * filters, and unchanged beside a Tax GST plugin that hands over.
 */

require __DIR__ . '/lib/bootstrap.php';

use mindstellar\tax\BuyerId;
use mindstellar\tax\Config;
use mindstellar\tax\India\Gst;
use mindstellar\tax\Plugin;
use mindstellar\tax\Rates;

$GLOBALS['settings'] = array();
function osc_settings_value($page, $name)
{
    return $GLOBALS['settings'][$name] ?? '';
}

$config = static fn (bool $inclusive = true, string $country = 'IN', string $state = 'Delhi'): Config => new Config($inclusive, new Rates(1800), 'GST', true, $country, $state);
$cart   = static fn (array $address, array $over = array()): array => $over + array(
    'lines'          => array(
        array('line' => 0, 'item_id' => 1, 'qty' => 3, 'amount' => m(499.99)),
        array('line' => 1, 'item_id' => 2, 'qty' => 1, 'amount' => m(0.99)),
    ),
    'address'        => $address,
    'currency'       => 'INR',
    'shipping_lines' => array(array('id' => 'shipping.standard', 'label' => 'Standard', 'amount' => m(49.5))),
    'discount_lines' => array(array('amount' => -m(33.33))),
);
$none  = static fn (array $ids): array => array();
$lines = static fn (array $address, Config $config, array $over = array(), int $room = 20): array => Plugin::lines(array(), $cart($address, $over), $config, $none, $room);
$ids   = static fn (array $lines): array => array_column($lines, 'id');
$sum   = static fn (array $lines): int => (int) array_sum(array_column($lines, 'amount'));
$delhi = array('country' => 'IN', 'state' => 'NCT of Delhi');
$goa   = array('country' => 'IN', 'state' => 'Goa');

harness_section('the cart lines');
foreach (array('included' => true, 'on top' => false) as $name => $inclusive) {
    $c     = $config($inclusive);
    $whole = $sum($lines($goa, $config($inclusive, 'IN', '')));
    pin("$name: same state is CGST and SGST", array('tax.cgst.9', 'tax.sgst.9'), $ids($lines($delhi, $c)));
    pin("$name: another state is IGST", array('tax.igst.18'), $ids($lines($goa, $c)));
    pin("$name: no address yet counts as the seller's state", array('tax.cgst.9', 'tax.sgst.9'), $ids($lines(array(), $c)));
    pin("$name: the tax is the unsplit tax to the paisa", array($whole, $whole), array($sum($lines($delhi, $c)), $sum($lines($goa, $c))));
}
pin('no seller state: one line', array('tax.gst.18'), $ids($lines($delhi, $config(true, 'IN', ''))));
pin('a buyer\'s state nobody knows: one line, the same tax', array(array('tax.gst.18'), $sum($lines($goa, $config()))), array($ids($lines(array('country' => 'IN', 'state' => 'Dilli'), $config())), $sum($lines(array('country' => 'IN', 'state' => 'Dilli'), $config()))));
pin('a buyer abroad: one line', array('tax.gst.18'), $ids($lines(array('country' => 'DE', 'state' => 'Goa'), $config())));
pin('a seller abroad: one line, wherever the buyer is', array(array('tax.gst.18'), array('tax.gst.18'), array('tax.gst.18')), array(
    $ids($lines($delhi, $config(true, 'DE', 'Delhi'))), $ids($lines(array(), $config(true, 'DE', 'Delhi'))), $ids($lines(array('country' => 'DE', 'state' => 'Delhi'), $config(true, 'DE', 'Delhi'))),
));

harness_section('a split that does not fit');
$many = array('lines' => array(), 'discount_lines' => array(), 'shipping_lines' => array());
for ($i = 0; $i < 11; $i++) {
    $many['lines'][] = array('line' => $i, 'item_id' => $i + 1, 'qty' => 1, 'amount' => m(100));
}
osc_add_filter('tax_line_rate', static fn ($rate, $line) => array('bp' => 100 * $line['item_id'], 'code' => null));
pin('11 rates would need 22 lines: they stay whole, so no tax is lost', array(11, m(66)), array(count($lines($delhi, $config(false), $many)), $sum($lines($delhi, $config(false), $many))));
array_pop($many['lines']);
pin('10 rates fit', array(20, m(55)), array(count($lines($delhi, $config(false), $many)), $sum($lines($delhi, $config(false), $many))));
pin('but not when another plugin took a place', 10, count($lines($delhi, $config(false), $many, 19)));
reset_filters();

harness_section('the filters come after');
$seen = null;
osc_add_filter('tax_parts', static function ($parts) use (&$seen) {
    $seen = array_column($parts, 'id');

    return array(array('id' => 'cgst', 'label' => 'CGST', 'share' => 5000), array('id' => 'utgst', 'label' => 'UTGST', 'share' => 5000));
});
pin('a tax_parts listener wins', array('tax.cgst.9', 'tax.utgst.9'), $ids($lines($delhi, $config())));
pin('and is given the GST parts', array('cgst', 'sgst'), $seen);
reset_filters();
osc_add_filter('tax_parts', static fn () => 'nonsense');
pin('a bad answer keeps the GST parts', array('tax.igst.18'), $ids($lines($goa, $config())));
reset_filters();

harness_section('the buyer\'s number');
$in = ctx('Delhi', 'Goa');
pin('is a GSTIN', array('valid' => true, 'value' => '27AAPFU0939F1ZV', 'message' => '', 'label' => 'GSTIN', 'ask' => true), BuyerId::check(' 27aapfu-0939f1zv', $in, 'Tax number'));
$bad = BuyerId::check('ABCD1234', $in, 'Tax number');
pin('another number is refused by name', array(false, true), array($bad['valid'], str_contains($bad['message'], 'GSTIN')));
pin('the general format elsewhere', array(true, 'Tax number'), array(BuyerId::check('ABCD1234', ctx('Bavaria', 'Goa', 'DE'), 'Tax number')['valid'], BuyerId::check('ABCD1234', ctx('Bavaria', 'Goa', 'DE'), 'Tax number')['label']));

harness_section('the admin notice');
$needs = static function (string $country, string $state): bool {
    $GLOBALS['settings'] = array('seller_country' => $country, 'seller_state' => $state);

    return Gst::needsSellerState();
};
pin('for an Indian seller with no state or an unknown one', array(true, true, false), array($needs('IN', ''), $needs('in', 'Narnia'), $needs('IN', 'Delhi')));
pin('never for a seller elsewhere', false, $needs('DE', ''));
$GLOBALS['checks'] = array();
function osc_settings_page_url($id)
{
    return 'settings/' . $id;
}
function osc_admin_base_url($with_index = false)
{
    return 'index.php';
}
function osc_add_admin_check($id, $type, $text, $when, $options = array())
{
    $GLOBALS['checks'][$id] = array($type, $text(), $when(), $options['link']);
}
Gst::registerNotices();
pin('registered with core as a check', array('tax:seller_state', array('warning', false, 'settings/tax')), array(array_key_first($GLOBALS['checks']), array($GLOBALS['checks']['tax:seller_state'][0], $GLOBALS['checks']['tax:seller_state'][2], $GLOBALS['checks']['tax:seller_state'][3])));

harness_section('beside a Tax GST that hands over');
eval('namespace mindstellar\taxgst; final class Plugin { public const HANDS_OVER = true; }');
pin('the rules still run here', array(true, array('tax.igst.18')), array(Gst::active(), $ids($lines($goa, $config()))));
$GLOBALS['checks'] = array();
Gst::registerNotices();
pin('and that plugin gives the notice, not this one', false, $GLOBALS['checks']['tax:old_tax_gst'][2]);

exit(harness_result());
