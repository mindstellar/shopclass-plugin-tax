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
 * Which GST applies to a sale: CGST and SGST halves inside the seller's state, IGST to
 * another state.
 */
final class Split
{
    /**
     * Whether GST rules cover the sale: India to India, with the seller's state set.
     *
     * @param array<string,mixed> $context from Context::build()
     */
    public static function applies(array $context): bool
    {
        return strtoupper((string) ($context['seller_country'] ?? '')) === 'IN'
            && strtoupper((string) ($context['country'] ?? '')) === 'IN'
            && trim((string) ($context['seller_state'] ?? '')) !== '';
    }

    /**
     * True for a sale inside the seller's state, false for another state, null when GST does not
     * apply or a state name is unknown, so nobody can tell.
     *
     * @param array<string,mixed> $context from Context::build()
     */
    public static function intraState(array $context): ?bool
    {
        if (!self::applies($context)) {
            return null;
        }
        $seller = States::code((string) $context['seller_state']);
        $buyer  = States::code((string) ($context['state'] ?? ''));
        if ($seller !== null && $buyer !== null) {
            return $seller === $buyer;
        }

        return empty($context['same_state']) ? null : true;
    }

    /**
     * CGST and SGST, or IGST; the given parts when intraState() cannot tell.
     *
     * @param array<int,array{id:string,label:string,share:int}> $parts
     * @param array<string,mixed>                                $context
     *
     * @return array<int,array{id:string,label:string,share:int}>
     */
    public static function parts(array $parts, array $context): array
    {
        $intra = self::intraState($context);
        if ($intra === null) {
            return $parts;
        }

        return $intra
            ? array(
                array('id' => 'cgst', 'label' => 'CGST', 'share' => 5000),
                array('id' => 'sgst', 'label' => 'SGST', 'share' => 5000),
            )
            : array(array('id' => 'igst', 'label' => 'IGST', 'share' => 10000));
    }
}
