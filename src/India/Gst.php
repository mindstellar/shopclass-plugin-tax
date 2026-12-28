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

use mindstellar\tax\Plugin;

/**
 * India's GST rules as the plugin calls them, before its own filters. They stay out while an
 * older Tax GST plugin, which runs the same rules on those filters, is active.
 */
final class Gst
{
    /**
     * Whether this copy of the rules runs. Asked on each call, so plugin load order does not matter.
     */
    public static function active(): bool
    {
        return !class_exists('mindstellar\\taxgst\\Plugin') || defined('mindstellar\\taxgst\\Plugin::HANDS_OVER');
    }

    /**
     * @param array<int,array{id:string,label:string,share:int}> $parts
     * @param array<string,mixed>                                $context from Context::build()
     *
     * @return array<int,array{id:string,label:string,share:int}>
     */
    public static function parts(array $parts, array $context): array
    {
        return self::active() ? Split::parts($parts, $context) : $parts;
    }

    /**
     * @param array<string,mixed> $invoice from Invoice::build()
     * @param array<string,mixed> $context
     * @param mixed               $order
     *
     * @return array<string,mixed>
     */
    public static function invoice(array $invoice, array $context, $order = null): array
    {
        return self::active() ? Invoice::apply($invoice, $context, $order) : $invoice;
    }

    /**
     * When GST applies, the buyer's number is a GSTIN, normalised and format-checked.
     *
     * @param array{valid:bool,value:string,message:string,label:string,ask:bool} $check
     * @param array<string,mixed>                                                 $context
     *
     * @return array{valid:bool,value:string,message:string,label:string,ask:bool}
     */
    public static function buyerId(array $check, string $raw, array $context): array
    {
        if (!self::active() || Split::intraState($context) === null) {
            return $check;
        }
        $value          = Gstin::normalise($raw);
        $check['label'] = 'GSTIN';
        if ($value === '') {
            return $check;
        }
        $valid = Gstin::isValid($value);

        return array(
            'valid'   => $valid,
            'value'   => $value,
            'message' => $valid ? '' : __('Enter a valid 15-character GSTIN, such as 27AAPFU0939F1ZV.', 'tax'),
        ) + $check;
    }

    /**
     * Whether an Indian seller's state is missing or not one of India's.
     */
    public static function needsSellerState(): bool
    {
        return self::active()
            && strtoupper(trim((string) osc_settings_value(Plugin::PAGE, 'seller_country'))) === 'IN'
            && States::code((string) osc_settings_value(Plugin::PAGE, 'seller_state')) === null;
    }

    /**
     * Two admin checks: the seller's state GST needs, and an older Tax GST plugin that is still on.
     */
    public static function registerNotices(): void
    {
        if (!function_exists('osc_add_admin_check')) {
            return;
        }
        $base = array('menu' => 'plugins', 'submenu' => 'settings-page-tax', 'source' => 'Tax');
        osc_add_admin_check(
            'tax:seller_state',
            'warning',
            static fn (): string => __('Set the seller state to one of India\'s states, so GST can be split into CGST and SGST.', 'tax'),
            array(self::class, 'needsSellerState'),
            array('link' => osc_settings_page_url(Plugin::PAGE), 'link_label' => __('Tax settings', 'tax')) + $base
        );
        osc_add_admin_check(
            'tax:old_tax_gst',
            'info',
            static fn (): string => __('Tax GST is no longer needed: Tax has India GST built in. You can uninstall Tax GST.', 'tax'),
            static fn (): bool => !self::active(),
            array('link' => osc_admin_base_url(true) . '?page=plugins', 'link_label' => __('Plugins', 'tax')) + $base
        );
    }
}
