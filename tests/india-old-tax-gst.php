<?php
/*
 * This file is part of the Tax plugin for Shopclass.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * Beside a Tax GST older than 0.3, which has no hand-over mark, the built-in rules stay out.
 */

require __DIR__ . '/lib/bootstrap.php';

use mindstellar\tax\BuyerId;
use mindstellar\tax\Config;
use mindstellar\tax\India\Gst;
use mindstellar\tax\Plugin;
use mindstellar\tax\Rates;

function osc_settings_value($page, $name)
{
    return array('seller_country' => 'IN')[$name] ?? '';
}
$parts   = array(array('id' => 'gst', 'label' => 'GST', 'share' => 10000));
$invoice = array('rates' => array(array('part' => 'igst')), 'extra' => array());
pin('without it they run', true, Gst::active());

harness_section('an older Tax GST is on');
eval('namespace mindstellar\taxgst; final class Plugin {}');
pin('the rules are off, though it loaded later', false, Gst::active());
pin('no split', $parts, Gst::parts($parts, ctx('Delhi', 'Goa')));
$cart = array('currency' => 'INR', 'lines' => array(array('line' => 0, 'item_id' => 1, 'qty' => 1, 'amount' => m(118))));
pin('so its filter gets the plain part', array('tax.gst.18'), array_column(Plugin::lines(array(), $cart, new Config(true, new Rates(1800), 'GST', false, 'IN', 'Delhi'), static fn () => array()), 'id'));
pin('no invoice rows', $invoice, Gst::invoice($invoice, ctx('Delhi', 'Goa')));
pin('no GSTIN check', array(true, 'Tax number'), array(BuyerId::check('ABCD1234', ctx('Delhi', 'Goa'), 'Tax number')['valid'], BuyerId::check('', ctx('Delhi', 'Goa'), 'Tax number')['label']));
pin('no second notice', false, Gst::needsSellerState());

exit(harness_result());
