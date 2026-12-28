<?php

/*
 * This file is part of the Tax plugin for Shopclass.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 *
 * Distributed under the GNU General Public License v3.0 or later. See LICENSE.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace mindstellar\tax\India;

/**
 * What GST adds to the invoice: the number is called GSTIN, tax codes are HSN
 * codes, the place of supply reads 27-Maharashtra, and rows for the kind of supply and reverse charge.
 */
final class Invoice
{
    /**
     * An order whose tax was not split keeps its plain invoice.
     *
     * @param array<string,mixed> $invoice from the plugin's Invoice::build()
     * @param array<string,mixed> $context from Context::build()
     * @param mixed               $order   the order, passed on to `tax_gst_reverse_charge`
     *
     * @return array<string,mixed>
     */
    public static function apply(array $invoice, array $context, $order = null): array
    {
        $intra = Split::intraState($context);
        if ($intra === null || !self::isSplit($invoice)) {
            return $invoice;
        }
        $label = trim((string) ($invoice['tax_id_label'] ?? ''));
        if ($label === '' || $label === __('Tax number', 'tax')) {
            $invoice['tax_id_label'] = 'GSTIN';
        }
        $invoice['code_label'] = 'HSN';

        $extra = is_array($invoice['extra'] ?? null) ? $invoice['extra'] : array();
        $code  = States::code((string) ($context['state'] ?? ''));
        if ($code !== null) {
            $invoice['place_of_supply'] = $code . '-' . States::NAMES[$code];
        }
        $extra[] = array(
            'label' => __('Supply', 'tax'),
            'value' => $intra ? __('Within the state (CGST and SGST)', 'tax') : __('Between states (IGST)', 'tax'),
        );
        $rcm     = (bool) osc_apply_filter('tax_gst_reverse_charge', false, $order);
        $extra[] = array('label' => __('Reverse charge', 'tax'), 'value' => $rcm ? __('Yes', 'tax') : __('No', 'tax'));
        $buyer   = self::buyerStateCode($order);
        if ($buyer !== null) {
            $extra[] = array('label' => __('Buyer GSTIN state code', 'tax'), 'value' => $buyer . ' ' . States::NAMES[$buyer]);
        }
        $invoice['extra'] = $extra;

        return $invoice;
    }

    /**
     * Whether the order was charged CGST, SGST or IGST.
     *
     * @param array<string,mixed> $invoice
     */
    private static function isSplit(array $invoice): bool
    {
        $rates = is_array($invoice['rates'] ?? null) ? $invoice['rates'] : array();

        return array_intersect(array('cgst', 'sgst', 'igst'), array_column($rates, 'part')) !== array();
    }

    /**
     * The state code inside the GSTIN the buyer gave at checkout, if the order has one.
     *
     * @param mixed $order
     */
    private static function buyerStateCode($order): ?string
    {
        if (!is_object($order) || !method_exists($order, 'meta')) {
            return null;
        }
        $fields = $order->meta('_fields', array());
        $value  = is_array($fields) && is_array($fields['tax_id'] ?? null) ? Gstin::normalise((string) ($fields['tax_id']['value'] ?? '')) : '';

        return $value === '' ? null : Gstin::stateCode($value);
    }
}
