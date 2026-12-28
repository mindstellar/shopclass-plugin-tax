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
     * @param array<string,mixed> $invoice from the plugin's Invoice::build()
     * @param array<string,mixed> $context from Context::build()
     * @param mixed               $order   the order, passed on to `tax_gst_reverse_charge`
     *
     * @return array<string,mixed>
     */
    public static function apply(array $invoice, array $context, $order = null): array
    {
        if (!Split::applies($context)) {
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
        $intra = self::chargedIntra($invoice, $context);
        if ($intra !== null) {
            $extra[] = array(
                'label' => __('Supply', 'tax'),
                'value' => $intra ? __('Within the state (CGST and SGST)', 'tax') : __('Between states (IGST)', 'tax'),
            );
        }
        $rcm     = (bool) osc_apply_filter('tax_gst_reverse_charge', false, $order);
        $extra[] = array('label' => __('Reverse charge', 'tax'), 'value' => $rcm ? __('Yes', 'tax') : __('No', 'tax'));
        $buyer   = self::buyerStateCode($order);
        if ($buyer !== null) {
            $extra[] = array('label' => __('Buyer GSTIN state code', 'tax'), 'value' => $buyer . ' ' . States::gstinState($buyer));
        }
        $invoice['extra'] = $extra;

        return $invoice;
    }

    /**
     * The invoice without the rows apply() added that a `tax_invoice` listener also gives.
     *
     * @param array<string,mixed> $invoice after the filter
     * @param mixed               $own     the rows apply() left in `extra`
     *
     * @return array<string,mixed>
     */
    public static function withoutRepeats(array $invoice, $own): array
    {
        $extra = is_array($invoice['extra'] ?? null) ? $invoice['extra'] : array();
        $mine  = array();
        foreach (is_array($own) ? $own : array() as $row) {
            $at = array_search($row, array_diff_key($extra, $mine), true);
            if ($at !== false) {
                $mine[$at] = $row;
            }
        }
        $labels = array();
        foreach (array_merge(array_diff_key($extra, $mine), is_array($invoice['summary'] ?? null) ? $invoice['summary'] : array()) as $row) {
            $label = is_array($row) && is_string($row['label'] ?? null) ? mb_strtolower($row['label'], 'UTF-8') : '';
            // "Place of supply" is another fact than the kind of supply.
            $labels[] = str_replace(array('place of supply', mb_strtolower(__('Place of supply', 'tax'), 'UTF-8')), '', $label);
        }
        foreach ($mine as $at => $row) {
            $label = mb_strtolower((string) $row['label'], 'UTF-8');
            if (array_filter($labels, static fn (string $other): bool => str_contains($other, $label)) !== array()) {
                unset($extra[$at]);
            }
        }
        $invoice['extra'] = array_values($extra);

        return $invoice;
    }

    /**
     * Whether the sale was within the state, by the GST the order was charged; by its states when
     * the charge was not split, null when those do not tell.
     *
     * @param array<string,mixed> $invoice
     * @param array<string,mixed> $context
     */
    private static function chargedIntra(array $invoice, array $context): ?bool
    {
        $parts = array_column(is_array($invoice['rates'] ?? null) ? $invoice['rates'] : array(), 'part');
        $intra = array_intersect(array('cgst', 'sgst'), $parts) !== array();
        $inter = in_array('igst', $parts, true);

        return $intra === $inter ? Split::intraState($context) : $intra;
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
