<?php
/*
 * This file is part of the Tax plugin for Shopclass.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

require __DIR__ . '/lib/bootstrap.php';

use mindstellar\tax\India\Split;

$default = array(array('id' => 'gst', 'label' => 'GST', 'share' => 10000));
$ids     = static fn ($parts): array => array_column($parts, 'id');
$shares  = static fn ($parts): int => (int) array_sum(array_column($parts, 'share'));

harness_section('which supply');
pin('same state', true, Split::intraState(ctx('Delhi', 'Delhi')));
pin('another state', false, Split::intraState(ctx('Delhi', 'Maharashtra')));
pin('spelled differently, still the same state', true, Split::intraState(ctx('Delhi', 'NCT of Delhi')));
pin('names we do not know: equal texts are one state, others cannot be told', array(true, null), array(
    Split::intraState(ctx('Narnia', 'narnia')), Split::intraState(ctx('Narnia', 'Oz')),
));
pin('one known and one unknown name cannot be told either', array(null, null), array(Split::intraState(ctx('Narnia', 'Delhi')), Split::intraState(ctx('Delhi', 'Dilli'))));
pin('two-letter codes are states', array(true, false, false, true), array(
    Split::intraState(ctx('DL', 'Delhi')), Split::intraState(ctx('DL', 'Maharashtra')), Split::intraState(ctx('DL', 'MH')), Split::intraState(ctx('Uttarakhand', 'UK')),
));
pin('seller state not set: GST does not apply', null, Split::intraState(ctx('', 'Delhi')));
pin('buyer abroad: GST does not apply', null, Split::intraState(ctx('Delhi', 'Bavaria', 'IN', 'DE')));
pin('seller abroad: GST does not apply', null, Split::intraState(ctx('Bavaria', 'Delhi', 'DE', 'IN')));

harness_section('the parts');
$intra = Split::parts($default, ctx('Delhi', 'Delhi'));
pin('same state: CGST and SGST', array('cgst', 'sgst'), $ids($intra));
pin('in halves', array(5000, 5000), array_column($intra, 'share'));
pin('that sum to the whole', 10000, $shares($intra));
$inter = Split::parts($default, ctx('Delhi', 'Maharashtra'));
pin('other state: IGST alone', array('igst'), $ids($inter));
pin('at the full share', 10000, $shares($inter));
pin('states nobody can tell apart keep the one tax', $default, Split::parts($default, ctx('Delhi', 'Dilli')));
pin('GST not applying leaves the default parts alone', $default, Split::parts($default, ctx('Delhi', 'Bavaria', 'IN', 'DE')));

exit(harness_result());
